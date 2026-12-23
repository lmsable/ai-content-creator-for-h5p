// Retakes the WordPress.org screenshots into ./shots (copy them to .wordpress-org/).
// Usage: BASE=http://127.0.0.1:9410 node shots.js  (after test.js has installed the H5P libraries)
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');

const BASE = process.env.BASE || 'http://127.0.0.1:9410';
const OUT = path.join(__dirname, 'shots');
const FIX = path.join(__dirname, 'fixtures');

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || undefined });
  const page = await (await browser.newContext({ viewport: { width: 1280, height: 900 } })).newPage();
  await page.goto(`${BASE}/wp-admin/`, { waitUntil: 'domcontentloaded', timeout: 120000 });
  await page.goto(`${BASE}/wp-admin/admin.php?page=accfh-creator`, { waitUntil: 'networkidle', timeout: 120000 });

  // The sticky admin bar would overlap element screenshots.
  await page.addStyleTag({ content: '#wpadminbar{display:none!important}' });

  // 1. Brief and generated prompt.
  await page.selectOption('#accfh-type', 'dialog-cards');
  await page.selectOption('#accfh-lang', 'en');
  await page.fill('#accfh-topic', 'Secure passwords at work');
  await page.fill('#accfh-audience', 'Office staff, no technical knowledge');
  await page.selectOption('#accfh-level', { index: 1 });
  await page.fill('#accfh-goal', 'Learner creates a strong password and recognizes weak ones');
  await page.fill('#accfh-count', '5');
  await page.click('#accfh-gen');
  await page.waitForSelector('#accfh-prompt-box:not([hidden])');
  await page.locator('.accfh-card').nth(0).screenshot({ path: path.join(OUT, 'screenshot-1.png') });

  // 2. Pasted JSON and the created content.
  await page.fill('#accfh-payload', fs.readFileSync(path.join(FIX, 'dialog-cards.json'), 'utf8'));
  await page.click('#accfh-create');
  await page.waitForSelector('#accfh-result:not([hidden]) > div', { timeout: 60000 });
  await page.evaluate(() => { document.getElementById('accfh-payload').scrollTop = 0; });
  await page.locator('.accfh-card').nth(1).screenshot({ path: path.join(OUT, 'screenshot-2.png') });
  const id = /\(ID (\d+)\)/.exec(await page.locator('#accfh-result').innerText())[1];

  // 3. The flashcards on the front end.
  await page.goto(`${BASE}/accfh-tests/make-post.php?id=${id}`, { waitUntil: 'networkidle', timeout: 120000 });
  await page.waitForTimeout(2000);
  await page.screenshot({ path: path.join(OUT, 'screenshot-3.png') });
  await browser.close();
  console.log('shots: 3, content id ' + id);
})().catch((e) => { console.error(e); process.exit(1); });
