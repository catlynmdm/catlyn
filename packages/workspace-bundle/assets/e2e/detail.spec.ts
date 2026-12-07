import { expect, test, type Page } from '@playwright/test';
import { base, login } from './session';

async function openFirst(page: Page, className: string, nth = 0) {
  await page.goto(`${base}/classes/${className}`);
  await page.locator('.body-row a.cell-link').nth(nth).click();
  await expect(page.locator('.detail-header h1')).toBeVisible();
}

test('associations show as tabs and link to the related object', async ({ page }) => {
  await login(page);
  await openFirst(page, 'Product');
  const section = page.locator('#section-associations');
  test.skip(!(await section.count()), 'demo data without associations');

  const tabs = section.getByRole('tab');
  await expect(tabs.first()).toHaveAttribute('aria-selected', 'true');
  await tabs.nth(1).click();
  await expect(tabs.nth(1)).toHaveAttribute('aria-selected', 'true');
  await tabs.nth(1).press('ArrowLeft');
  await expect(tabs.first()).toBeFocused();

  const link = section.getByRole('tabpanel').getByRole('link').first();
  const name = (await link.textContent()) ?? '';
  await link.click();
  await expect(page.locator('.detail-header h1')).toHaveText(name);
});

test('a workflow comment shows as the review note', async ({ page }) => {
  await login(page);
  await openFirst(page, 'Product', 5);
  const workflow = page.getByRole('button', { name: 'Workflow' });
  test.skip(!(await workflow.count()), 'no workflow for this class');

  const card = page.locator('#section-_history');
  const note = `Checked the specs ${Date.now()}`;
  await workflow.click();
  const submit = page.getByRole('menuitem', { name: /Submit for review/ });
  test.skip(!(await submit.count()), 'object is not in draft');
  await submit.click();
  await page.getByRole('dialog').getByRole('textbox').fill(note);
  await page.getByRole('dialog').getByRole('button', { name: /Submit for review/ }).click();
  await expect(card.getByText(note)).toBeVisible();
  await expect(card.locator('.stepper [aria-current="step"]')).toContainText('In review');

  // back to draft, so the test can run again
  await page.getByRole('button', { name: 'Workflow' }).click();
  await page.getByRole('menuitem', { name: /Reject/ }).click();
  await page.getByRole('dialog').getByRole('textbox').fill('Back to draft after the e2e run');
  await page.getByRole('dialog').getByRole('button', { name: /Reject/ }).click();
  await expect(card.locator('.stepper [aria-current="step"]')).toContainText('Draft');
});

test('versions open their changes, missing fields jump to the field', async ({ page }) => {
  await login(page);
  await openFirst(page, 'Product');

  const history = page.locator('#section-_history');
  const compare = history.getByRole('button', { name: 'Changes' });
  if (await compare.count()) {
    await compare.first().click();
    await expect(history.locator('.diff')).toBeVisible();
  }

  const missing = page.locator('#section-_completeness .chip-missing').first();
  if (await missing.count()) {
    const label = (await missing.textContent()) ?? '';
    await missing.click();
    await expect(page.locator('.field-row.is-flash')).toContainText(label);
  }
});

test('classification groups collapse with their counter', async ({ page }) => {
  await login(page);
  await openFirst(page, 'Device');
  const toggle = page.locator('.item-toggle').first();
  test.skip(!(await toggle.count()), 'no classification store data');

  await expect(toggle).toHaveAttribute('aria-expanded', 'true');
  await expect(toggle.locator('.item-counter')).toHaveText(/\d+ \/ \d+/);
  await toggle.click();
  await expect(toggle).toHaveAttribute('aria-expanded', 'false');
});
