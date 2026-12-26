// End-to-end test of AI Content Creator for H5P on WordPress Playground (see README.md).
// Usage: BASE=http://127.0.0.1:9410 node test.js
// Optional: CHROME_PATH=<chromium binary>, EXTRA_REJECT=<file1,file2> (more payloads that must be rejected).
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');

const BASE = process.env.BASE || 'http://127.0.0.1:9410';
const OUT = path.join(__dirname, 'shots');
const FIX = path.join(__dirname, 'fixtures');
const results = [];
const log = (name, ok, info) => { results.push({ name, ok: !!ok, info: info || '' }); };

// Type slug -> selector that exists once the H5P library has rendered the content.
const TYPES = {
  multichoice: '.h5p-multichoice .h5p-answer',
  truefalse: '.h5p-true-false-answer',
  blanks: '.h5p-blanks .h5p-text-input',
  'dialog-cards': '.h5p-dialogcards-card-content',
  accordion: '.h5p-accordion .h5p-panel-title',
};

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || undefined });
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
  const page = await ctx.newPage();
  let errors = [];
  page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text().slice(0, 300)); });
  page.on('pageerror', (e) => errors.push('pageerror: ' + e.message.slice(0, 300)));
  const take = () => { const e = errors; errors = []; return e; };

  await page.goto(`${BASE}/wp-admin/`, { waitUntil: 'domcontentloaded', timeout: 120000 });
  log('logged in', /wp-admin/.test(page.url()) && !/wp-login/.test(page.url()), page.url());
  await page.request.get(`${BASE}/accfh-tests/debuglog.php?clear=1`);

  // Installs the H5P library packages from ./libs (idempotent: H5P skips libraries it already has).
  await page.goto(`${BASE}/accfh-tests/install-libs.php`, { waitUntil: 'load', timeout: 300000 });
  const libs = await page.locator('body').innerText();
  log('H5P libraries installed', /H5P\.Accordion/.test(libs) && /H5P\.MultiChoice/.test(libs), libs.slice(0, 400));

  const openCreator = async () => {
    await page.goto(`${BASE}/wp-admin/admin.php?page=accfh-creator`, { waitUntil: 'networkidle', timeout: 120000 });
  };
  await openCreator();
  log('creator screen opens', await page.locator('#accfh-gen').count() === 1, await page.title());
  const menu = await page.locator('#toplevel_page_h5p a[href*="accfh-creator"]').count();
  log('menu entry under H5P', menu === 1, 'count=' + menu);
  log('creator screen: 0 JS errors', true, '');
  let e0 = take();
  results[results.length - 1].ok = e0.length === 0; results[results.length - 1].info = JSON.stringify(e0);

  const create = async (payload, lang) => {
    await page.fill('#accfh-payload', payload);
    if (lang) { await page.selectOption('#accfh-lang', lang); }
    await page.click('#accfh-create');
    await page.waitForSelector('#accfh-result:not([hidden]) > div', { timeout: 60000 });
    return page.locator('#accfh-result').innerText();
  };

  // Frame (H5P iframe embed) or page that holds the rendered content.
  const rendered = async (selector) => {
    for (let i = 0; i < 40; i++) {
      for (const f of page.frames()) {
        const n = await f.locator(selector).count().catch(() => 0);
        if (n > 0) { return { n, frame: f }; }
      }
      await page.waitForTimeout(500);
    }
    return { n: 0, frame: null };
  };

  const created = {};
  for (const [type, selector] of Object.entries(TYPES)) {
    await openCreator();
    take();
    await page.selectOption('#accfh-type', type);
    await page.selectOption('#accfh-lang', 'en');
    await page.fill('#accfh-topic', 'Secure passwords at work');
    await page.fill('#accfh-audience', 'Office staff');
    await page.click('#accfh-gen');
    await page.waitForSelector('#accfh-prompt-box:not([hidden])', { timeout: 30000 });
    const prompt = await page.inputValue('#accfh-prompt');
    log(`${type}: prompt generated`, prompt.includes('"schema": "h5p-ai/v1"') && prompt.includes(`"type": "${type}"`) && prompt.includes('Secure passwords at work'), prompt.length + ' chars');
    if (type === 'multichoice') { await page.screenshot({ path: path.join(OUT, 'creator-prompt.png'), fullPage: true }); }

    const text = await create(fs.readFileSync(path.join(FIX, type + '.json'), 'utf8'));
    const m = /\(ID (\d+)\)/.exec(text);
    log(`${type}: content created`, !!m, text.replace(/\s+/g, ' ').slice(0, 160));
    if (type === 'accordion') { await page.screenshot({ path: path.join(OUT, 'creator-created.png'), fullPage: true }); }
    const creatorErrors = take();
    log(`${type}: creator 0 JS errors`, creatorErrors.length === 0, JSON.stringify(creatorErrors));
    if (!m) { continue; }
    const id = m[1];
    created[type] = id;

    await page.goto(`${BASE}/wp-admin/admin.php?page=h5p&task=show&id=${id}`, { waitUntil: 'networkidle', timeout: 120000 });
    let r = await rendered(selector);
    const adminErrors = take();
    log(`${type}: renders in H5P admin preview`, r.n > 0, `${selector} x${r.n}`);
    log(`${type}: admin preview 0 JS errors`, adminErrors.length === 0, JSON.stringify(adminErrors));

    await page.goto(`${BASE}/accfh-tests/make-post.php?id=${id}`, { waitUntil: 'networkidle', timeout: 120000 });
    r = await rendered(selector);
    const frontErrors = take();
    log(`${type}: renders on the front end ([h5p id="${id}"])`, r.n > 0, `${page.url()} ${selector} x${r.n}`);
    log(`${type}: front end 0 JS errors`, frontErrors.length === 0, JSON.stringify(frontErrors));
    if (type === 'dialog-cards' || type === 'multichoice') {
      await page.waitForTimeout(1500);
      await page.screenshot({ path: path.join(OUT, `front-${type}.png`), fullPage: false });
    }
  }

  // Content language: a True/False in Polish gets the Polish H5P button labels from the library translation.
  await openCreator();
  take();
  const plText = await create(fs.readFileSync(path.join(FIX, 'truefalse.json'), 'utf8'), 'pl');
  const pm = /\(ID (\d+)\)/.exec(plText);
  if (pm) {
    await page.goto(`${BASE}/wp-admin/admin.php?page=h5p&task=show&id=${pm[1]}`, { waitUntil: 'networkidle', timeout: 120000 });
    const r = await rendered(TYPES.truefalse);
    const body = r.frame ? await r.frame.locator('body').innerText() : '';
    log('content language pl: H5P labels in Polish ("Prawda"/"Sprawdź")', /Prawda/.test(body) && /Sprawd/.test(body), body.replace(/\s+/g, ' ').slice(0, 120));
    take();
  } else {
    log('content language pl: created', false, plText);
  }

  const helper = async (q) => JSON.parse(await (await page.request.get(`${BASE}/accfh-tests/helper.php?${q}`)).text());
  const createdId = (text) => { const m = /\(ID (\d+)\)/.exec(text); return m ? m[1] : null; };

  // "<" in text that is not a tag is kept (MultiChoice question/answers, Accordion content).
  for (const [type, file, expected] of [
    ['multichoice', 'lt-multichoice.json', ['Which password length is weak: < 8 characters?', 'Anything with length < 8']],
    ['accordion', 'lt-accordion.json', ['Values < 10 are weak; x<5 is worse.', 'Short passwords (< 8)', '12 > 8']],
  ]) {
    await openCreator();
    take();
    const id = createdId(await create(fs.readFileSync(path.join(FIX, file), 'utf8'), 'en'));
    if (!id) { log(`"<" kept: ${type} created`, false, ''); continue; }
    await page.goto(`${BASE}/accfh-tests/make-post.php?id=${id}`, { waitUntil: 'networkidle', timeout: 120000 });
    const r = await rendered(TYPES[type]);
    const body = r.frame ? (await r.frame.locator('body').textContent()).replace(/\s+/g, ' ') : '';
    const missing = expected.filter((t) => !body.includes(t));
    log(`"<" kept: ${type} text saved and rendered intact`, r.n > 0 && missing.length === 0, missing.length ? 'missing: ' + JSON.stringify(missing) : expected.join(' | '));
    const errs = take();
    log(`"<" kept: ${type} front end 0 JS errors`, errs.length === 0, JSON.stringify(errs));
  }

  // "correct": "false" (string) is saved as false.
  await openCreator();
  take();
  const sfId = createdId(await create(fs.readFileSync(path.join(FIX, 'truefalse-string-false.json'), 'utf8'), 'en'));
  const sf = sfId ? await helper(`content=${sfId}`) : {};
  log('truefalse "correct": "false" saved as false', sf.params && sf.params.correct === 'false', JSON.stringify(sf.params ? sf.params.correct : sf));

  // Restricted content type: refused for an editor (edit_h5p_contents only), allowed for the admin.
  const setup = await helper('user=1&lib=H5P.TrueFalse&restricted=1');
  log('restricted: editor has edit_h5p_contents but not manage_h5p_libraries', setup.editor_caps && setup.editor_caps.edit_h5p_contents && !setup.editor_caps.manage_h5p_libraries, JSON.stringify(setup));
  const ectx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
  await ectx.addCookies([{ name: 'playground_auto_login_already_happened', value: '1', url: BASE }]);
  const ep = await ectx.newPage();
  const eErrors = [];
  ep.on('pageerror', (e) => eErrors.push(e.message));
  await ep.goto(`${BASE}/wp-login.php`, { waitUntil: 'domcontentloaded', timeout: 120000 });
  await ep.fill('#user_login', 'accfh_editor');
  await ep.fill('#user_pass', 'accfh-editor-pass');
  await Promise.all([ep.waitForNavigation({ timeout: 120000 }), ep.click('#wp-submit')]);
  await ep.goto(`${BASE}/wp-admin/admin.php?page=accfh-creator`, { waitUntil: 'networkidle', timeout: 120000 });
  log('restricted: editor can open the creator', await ep.locator('#accfh-create').count() === 1, ep.url());
  if (await ep.locator('#accfh-create').count()) {
    await ep.fill('#accfh-payload', fs.readFileSync(path.join(FIX, 'truefalse.json'), 'utf8'));
    await ep.click('#accfh-create');
    await ep.waitForSelector('#accfh-result:not([hidden]) > div', { timeout: 60000 });
    const et = await ep.locator('#accfh-result').innerText();
    log('restricted: refused for the editor with a clear message', (await ep.locator('#accfh-result .accfh-err').count()) === 1 && /restricted/.test(et), et.replace(/\s+/g, ' '));
  }
  await ectx.close();
  await openCreator();
  take();
  const adminRestricted = await create(fs.readFileSync(path.join(FIX, 'truefalse.json'), 'utf8'), 'en');
  log('restricted: allowed for the admin', !!createdId(adminRestricted), adminRestricted.replace(/\s+/g, ' ').slice(0, 120));
  await helper('lib=H5P.TrueFalse&restricted=0');
  take();

  // Payloads that must be rejected with a clear message.
  const rejects = [
    ['invalid JSON', path.join(FIX, 'invalid.json'), /Failed to parse JSON/],
    ['unsupported type', path.join(FIX, 'unsupported-type.json'), /must be one of: multichoice, truefalse, blanks, dialog-cards, accordion/],
    ['missing fields', path.join(FIX, 'missing-fields.json'), /too few items/],
    ['"correct": "maybe"', path.join(FIX, 'truefalse-maybe.json'), /"correct" must be true or false/],
    ['"**" in a text with blanks', path.join(FIX, 'blanks-double-asterisk.json'), /double asterisks/],
  ];
  for (const extra of (process.env.EXTRA_REJECT || '').split(',').filter(Boolean)) {
    rejects.push(['extra: ' + path.basename(extra), extra, /must be one of: multichoice, truefalse, blanks, dialog-cards, accordion/]);
  }
  for (const [name, file, re] of rejects) {
    await openCreator();
    take();
    const text = await create(fs.readFileSync(file, 'utf8'));
    const isErr = await page.locator('#accfh-result .accfh-err').count();
    log(`rejected: ${name}`, isErr === 1 && re.test(text), text.replace(/\s+/g, ' ').slice(0, 220));
    if (name === 'missing fields') { await page.screenshot({ path: path.join(OUT, 'creator-validation-error.png'), fullPage: true }); }
    take();
  }

  const debugLog = await (await page.request.get(`${BASE}/accfh-tests/debuglog.php`)).text();
  const lines = debugLog.split('\n').filter((l) => l.trim());
  const ours = lines.filter((l) => /ai-content-creator-for-h5p/.test(l));
  log('debug.log: no PHP warnings/notices from this plugin', ours.length === 0, JSON.stringify(ours.slice(0, 5)));
  log('debug.log: total lines (any source)', true, lines.length + ' ' + JSON.stringify(lines.slice(0, 5)));

  await browser.close();
  const passed = results.filter((r) => r.ok).length;
  for (const r of results) { console.log(`${r.ok ? 'PASS' : 'FAIL'}  ${r.name}  ${r.info}`); }
  console.log(JSON.stringify({ passed, total: results.length, created }));
  process.exit(passed === results.length ? 0 : 1);
})().catch((e) => { console.error(e); process.exit(2); });
