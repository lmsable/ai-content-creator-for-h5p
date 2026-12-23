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

  // Payloads that must be rejected with a clear message.
  const rejects = [
    ['invalid JSON', path.join(FIX, 'invalid.json'), /Failed to parse JSON/],
    ['unsupported type', path.join(FIX, 'unsupported-type.json'), /must be one of: multichoice, truefalse, blanks, dialog-cards, accordion/],
    ['missing fields', path.join(FIX, 'missing-fields.json'), /too few items/],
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
