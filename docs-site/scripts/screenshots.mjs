// Captures the workspace screenshots used on the site, from a running install with the demo data
// (bin/console catlyn:workspace:demo and catlyn:workspace:demo:devices).
//
//   WORKSPACE_URL=http://127.0.0.1:8090/app node scripts/screenshots.mjs
//
// Playwright comes from the workspace bundle (npm ci in packages/workspace-bundle/assets). Set
// PLAYWRIGHT_DIR to another folder with it installed, and CHROME to a browser binary if
// Playwright's own Chromium isn't installed. The PNGs are converted to WebP with cwebp.

import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, rmSync, statSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const site = fileURLToPath(new URL('..', import.meta.url));
const from = process.env.PLAYWRIGHT_DIR || join(site, '../packages/workspace-bundle/assets');
const { chromium } = createRequire(join(from, 'package.json'))('playwright');

const base = (process.env.WORKSPACE_URL || 'http://127.0.0.1:8090/app').replace(/\/$/, '');
const user = process.env.WORKSPACE_USER || 'admin';
const password = process.env.WORKSPACE_PASSWORD || 'admin';
const out = join(site, 'static/img/screenshots');
const tmp = mkdtempSync(join(tmpdir(), 'catlyn-shots-'));
mkdirSync(out, { recursive: true });

const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const desktop = { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2, locale: 'en-GB' };
// the Symfony debug toolbar of a dev install stays out of the pictures
async function open(options) {
  const context = await browser.newContext(options);
  // TIMEOUT_MS: raise it for a remote install on a slow connection
  context.setDefaultTimeout(Number(process.env.TIMEOUT_MS || 30000));
  context.setDefaultNavigationTimeout(Number(process.env.TIMEOUT_MS || 30000));
  await context.addInitScript(() => {
    document.addEventListener('DOMContentLoaded', () => {
      const style = document.createElement('style');
      style.textContent = '.sf-toolbar, .sf-minitoolbar, [id^=sfwdt] { display: none !important; }';
      document.head.append(style);
    });
  });
  return context;
}
const settle = (page, ms = 1500) => page.waitForLoadState('networkidle').then(() => page.waitForTimeout(ms));

async function save(page, name, options = {}) {
  const png = join(tmp, `${name}.png`);
  await page.screenshot({ path: png, ...options });
  const webp = join(out, `${name}.webp`);
  execFileSync('cwebp', ['-quiet', '-q', '80', '-m', '6', '-resize', String(options.width ?? 1800), '0', png, '-o', webp]);
  console.log(`${name}.webp`, Math.round(statSync(webp).size / 1024), 'KB');
}

async function signIn(page) {
  await page.goto(`${base}/login`);
  await page.getByLabel('Username').fill(user);
  await page.getByLabel('Password', { exact: true }).fill(password);
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await page.waitForURL((u) => !u.pathname.endsWith('/login'));
}

// signed out
{
  const guest = await open(desktop);
  const page = await guest.newPage();
  await page.goto(`${base}/login`);
  await settle(page, 500);
  await save(page, 'login');
  await guest.close();
}

const context = await open(desktop);
const page = await context.newPage();
await signIn(page);

await page.goto(`${base}/`);
await settle(page, 2500);
await save(page, 'dashboard');

await page.goto(`${base}/classes/Product`);
await settle(page);
await save(page, 'product-list');

// one filter open: the first one that opens a popover
await page.getByRole('group', { name: /filters/i }).locator('button.fselect').first().click();
await page.waitForTimeout(800);
await save(page, 'filters');
await page.keyboard.press('Escape');

// Ctrl+K over every class, assets and documents
await page.keyboard.press('Control+k');
await page.keyboard.type('arcwave');
await page.waitForTimeout(1500);
await save(page, 'quick-search');
await page.keyboard.press('Escape');

// selection band and bulk edit
const boxes = page.locator('.body-row input[type=checkbox]');
for (const i of [0, 1, 2]) await boxes.nth(i).check();
await page.waitForTimeout(400);
await save(page, 'bulk-selection', { clip: { x: 0, y: 0, width: 1440, height: 520 } });
await page.getByRole('button', { name: /Edit fields/ }).click();
const dialog = page.getByRole('dialog');
await dialog.getByLabel('Add field').selectOption({ label: 'Brand' });
await dialog.locator('input[type=text]').first().fill('Arcwave');
await dialog.getByLabel('Add field').selectOption({ label: 'Price (EUR)' });
await dialog.locator('input[type=number]').first().fill('1299');
await dialog.getByPlaceholder(/Version note/).fill('New season prices');
await page.waitForTimeout(800);
await save(page, 'bulk-edit');
await page.keyboard.press('Escape');

// detail page of a product with an image, then its workflow and completeness cards
await page.goto(`${base}/classes/Product`);
await settle(page);
await page.locator('.body-row a.cell-link').nth(3).click();
await settle(page);
await save(page, 'product-detail');
await page.locator('#section-_history').evaluate((el) => el.scrollIntoView());
await settle(page, 800);
await save(page, 'product-workflow');

// the Device list only exists with catlyn:workspace:demo:devices
if (await page.locator('a[href$="/classes/Device"]').count()) {
  await page.goto(`${base}/classes/Device`);
  await settle(page);
  await save(page, 'device-list');
}

await page.goto(`${base}/settings/classes/Product`);
await settle(page);
await save(page, 'class-settings');

// assets, reports, data model, access and settings
await page.goto(`${base}/assets`);
await settle(page);
await save(page, 'assets');

await page.goto(`${base}/reports`);
await settle(page);
await page.locator('.rep-list a, .rep-item, [role=listitem] a').first().click().catch(() => {});
await settle(page, 1200);
await save(page, 'reports');

await page.goto(`${base}/class-editor`);
await settle(page);
await save(page, 'class-list');
await page.getByRole('link', { name: 'Product', exact: true }).first().click();
await settle(page);
await save(page, 'class-editor');

await page.goto(`${base}/users`);
await settle(page);
await save(page, 'users');

await page.goto(`${base}/roles`);
await settle(page);
await save(page, 'roles');

await page.goto(`${base}/settings?tab=appearance`);
await settle(page);
await save(page, 'settings-appearance');

await page.goto(`${base}/account`);
await settle(page);
await save(page, 'account');

// collapsed sidebar, then back so the next run starts the same way
await page.goto(`${base}/classes/Product`);
await settle(page);
await page.locator('.nav-toggle').click();
await page.waitForTimeout(600);
await save(page, 'sidebar-collapsed');
await page.locator('.nav-toggle').click();
await context.close();

// phone
{
  const phone = await open({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 3, isMobile: true, hasTouch: true });
  const p = await phone.newPage();
  await signIn(p);
  await p.goto(`${base}/classes/Product`);
  await settle(p);
  await p.getByRole('button', { name: 'Open menu' }).click();
  await p.waitForTimeout(600);
  await save(p, 'mobile', { width: 780 });
  await phone.close();
}

await browser.close();
rmSync(tmp, { recursive: true, force: true });
