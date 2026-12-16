/**
 * Browser QA farmasi (Chrome headless via puppeteer-core).
 *
 * Jalankan terhadap server berisi akun owner farmasi:
 *   QA_BASE=http://127.0.0.1:8790 \
 *   QA_EMAIL=pharmacy.qa@pos-retail.test QA_PASSWORD=password \
 *   QA_SHOTS=C:/temp/shots \
 *   node tests/Browser/pharmacy-qa.js
 *
 * Memeriksa desktop + mobile: status HTTP, console/page error, judul,
 * bahasa, viewport meta, accessible name tombol/link, alt gambar,
 * kontrol form punya name/aria-label, overflow horizontal, dan screenshot.
 */
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
import path from 'node:path';

const BASE = (process.env.QA_BASE || 'http://127.0.0.1:8790').replace(/\/$/, '');
const EMAIL = process.env.QA_EMAIL || 'pharmacy.qa@pos-retail.test';
const PASSWORD = process.env.QA_PASSWORD || 'password';
const CHROME = process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const SHOTS = process.env.QA_SHOTS || path.resolve('tests/Browser/shots');
fs.mkdirSync(SHOTS, { recursive: true });

const PAGES = [
  ['dashboard', '/app/pharmacy'],
  ['pos', '/app/pharmacy/pos'],
  ['medicines', '/app/pharmacy/medicines'],
  ['inventory', '/app/pharmacy/inventory'],
  ['batches', '/app/pharmacy/batches'],
  ['expiration', '/app/pharmacy/expiration'],
  ['purchases', '/app/pharmacy/purchases'],
  ['prescriptions', '/app/pharmacy/prescriptions'],
  ['compounding', '/app/pharmacy/compounding'],
  ['returns', '/app/pharmacy/returns'],
  ['returns-create', '/app/pharmacy/returns/baru'],
  ['finance', '/app/pharmacy/finance'],
  ['reports', '/app/pharmacy/reports'],
  ['branches', '/app/pharmacy/branches'],
  ['settings', '/app/pharmacy/settings'],
];

const VIEWPORTS = [
  ['desktop', { width: 1366, height: 900, isMobile: false, hasTouch: false }],
  ['mobile', { width: 390, height: 844, isMobile: true, hasTouch: true }],
];

const results = [];
let failures = 0;

const browser = await puppeteer.launch({
  executablePath: CHROME,
  headless: 'new',
  args: ['--no-sandbox', '--disable-dev-shm-usage'],
});

async function login(page) {
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle0' });
  // Halaman baru dalam konteks browser yang sama bisa sudah membawa sesi login.
  if (!page.url().includes('/login')) return;
  await page.waitForSelector('input[name=email]');
  await page.type('input[name=email]', EMAIL);
  await page.type('input[name=password]', PASSWORD);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle0' }),
    page.click('button[type=submit]'),
  ]);
  if (page.url().includes('/login')) {
    throw new Error('Login QA gagal; periksa QA_EMAIL/QA_PASSWORD dan database.');
  }
}

async function auditPage(page, viewportName, slug, url) {
  const errors = [];
  const onPageError = (e) => errors.push('pageerror: ' + String(e && e.message ? e.message : e).slice(0, 200));
  const onConsole = (m) => { if (m.type() === 'error') errors.push('console: ' + m.text().slice(0, 200)); };
  const onFail = (r) => { if (!r.url().startsWith('data:')) errors.push('reqfail: ' + r.url().slice(0, 140)); };
  page.on('pageerror', onPageError);
  page.on('console', onConsole);
  page.on('requestfailed', onFail);

  try {
    const resp = await page.goto(`${BASE}${url}`, { waitUntil: 'networkidle0', timeout: 30000 });
    if (!resp || resp.status() >= 400) {
      throw new Error('HTTP ' + (resp ? resp.status() : 'no-response'));
    }
    if (page.url().includes('/login')) throw new Error('Dialihkan ke login');

    const a11y = await page.evaluate(() => {
      const issues = [];
      if (!document.title || !document.title.trim()) issues.push('title kosong');
      if ((document.documentElement.lang || '').trim() === '') issues.push('html lang kosong');
      if (!document.querySelector('meta[name="viewport"]')) issues.push('viewport meta hilang');

      const nameOf = (el) => (el.getAttribute('aria-label') || el.getAttribute('title') || el.innerText || el.textContent || '').trim();
      document.querySelectorAll('button').forEach((el) => {
        if (!nameOf(el)) issues.push('tombol tanpa nama aksesibel');
      });
      document.querySelectorAll('a').forEach((el) => {
        if (!nameOf(el) && !el.querySelector('img[alt]')) issues.push('link tanpa nama aksesibel');
      });
      document.querySelectorAll('img').forEach((el) => {
        if (!el.hasAttribute('alt')) issues.push('img tanpa alt');
      });
      document.querySelectorAll('input:not([type=hidden]), select, textarea').forEach((el) => {
        if (!el.name && !el.getAttribute('aria-label') && !el.id) issues.push('kontrol form tanpa name/aria-label/id');
      });

      const overflow = document.documentElement.scrollWidth - window.innerWidth;
      if (overflow > 2) issues.push('overflow horizontal ' + overflow + 'px');

      return { issues: Array.from(new Set(issues)).slice(0, 12), overflow };
    });

    if (errors.length) a11y.issues.push(...errors.slice(0, 6));
    const ok = a11y.issues.length === 0;
    if (!ok) failures += 1;
    await page.screenshot({ path: path.join(SHOTS, `pharmacy-${viewportName}-${slug}.png`), fullPage: false });
    results.push({ viewport: viewportName, page: slug, url, ok, issues: a11y.issues });
    console.log(`${ok ? 'ok' : 'FAIL'} [${viewportName}] ${url}${ok ? '' : ' :: ' + a11y.issues.join('; ')}`);
  } catch (e) {
    failures += 1;
    results.push({ viewport: viewportName, page: slug, url, ok: false, issues: [String(e.message || e)] });
    console.log(`FAIL [${viewportName}] ${url} :: ${e.message || e}`);
    try { await page.screenshot({ path: path.join(SHOTS, `pharmacy-${viewportName}-${slug}-fail.png`), fullPage: false }); } catch {}
  } finally {
    page.off('pageerror', onPageError);
    page.off('console', onConsole);
    page.off('requestfailed', onFail);
  }
}

try {
  for (const [vpName, vp] of VIEWPORTS) {
    const page = await browser.newPage();
    await page.setViewport(vp);
    await login(page);
    for (const [slug, url] of PAGES) {
      await auditPage(page, vpName, slug, url);
    }
    await page.close();
  }
} finally {
  await browser.close();
}

const summary = {
  base: BASE,
  viewports: VIEWPORTS.map((v) => v[0]),
  pages: PAGES.length,
  total: results.length,
  passed: results.filter((r) => r.ok).length,
  failed: results.filter((r) => !r.ok).length,
};
console.log(JSON.stringify({ summary, failures: results.filter((r) => !r.ok) }, null, 2));
process.exit(failures === 0 ? 0 : 1);
