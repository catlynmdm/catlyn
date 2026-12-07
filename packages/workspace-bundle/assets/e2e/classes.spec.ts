import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { base, login } from './session';

const name = `E2eGadget${Date.now().toString(36).slice(-5)}`;

// remove classes this spec created, also after a failed run, so other specs see only real classes
test.afterEach(async ({ page }) => {
  const token = /"csrfToken":"([^"]+)"/.exec(await page.content())?.[1];
  const list = await page.request.get(`${base}/api/v1/class-editor/classes`);
  if (!token || !list.ok()) return;
  for (const c of ((await list.json()) as { classes: { id: string; name: string }[] }).classes.filter((x) => x.name.startsWith('E2eGadget'))) {
    await page.request.delete(`${base}/api/v1/class-editor/classes/${c.id}`, { data: { confirm: c.name }, headers: { 'x-catlyn-csrf-token': token } });
  }
});

test('create a class, add a field, see it in the grid, then delete the class', async ({ page }) => {
  await login(page);
  await page.goto(`${base}/class-editor`);
  await page.getByRole('button', { name: 'New class' }).click();
  const create = page.getByRole('dialog');
  await create.getByLabel(/^Name/).fill(name);
  await create.getByLabel('Title').fill('E2E gadget');
  await create.getByRole('button', { name: 'Create class' }).click();
  await expect(page.getByRole('heading', { level: 1 })).toContainText(name);

  // a panel at the root, then a text field inside it
  const palette = page.getByRole('region', { name: 'Add' });
  await palette.getByRole('button', { name: 'Panel', exact: true }).click();
  await palette.getByRole('button', { name: 'Text', exact: true }).click();
  const settings = page.getByRole('region', { name: 'Settings' });
  await settings.getByLabel(/^Name/).fill('sku');
  await settings.getByLabel('Title', { exact: true }).fill('SKU');
  await expect(page.getByRole('tree')).toContainText('sku');

  const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa']).exclude('.sf-toolbar').exclude('[id^=sfMiniToolbar]').analyze();
  expect(result.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).slice(0, 3).join(' | ')}`)).toEqual([]);

  await page.getByRole('button', { name: 'Review & save' }).click();
  const review = page.getByRole('dialog');
  await expect(review).toContainText('New fields');
  await expect(review).toContainText('sku');
  await review.getByRole('button', { name: 'Save class' }).click();
  await expect(page.getByText(`Class ${name} saved.`)).toBeVisible();

  // an object of the new class, with the new field, shows up in its grid
  await page.goto(`${base}/classes/${name}/new`);
  await page.getByLabel('Object key').fill('e2e-gadget-1');
  await page.getByLabel('SKU').fill('GAD-001');
  await page.getByRole('button', { name: 'Create', exact: true }).click();
  await expect(page).not.toHaveURL(/\/new$/);
  await page.goto(`${base}/classes/${name}`);
  await expect(page.getByRole('columnheader', { name: /SKU/ })).toBeVisible();
  await expect(page.getByRole('grid')).toContainText('GAD-001');

  // remove it again
  await page.goto(`${base}/class-editor`);
  await page.getByRole('link', { name }).click();
  await page.getByRole('button', { name: 'Delete class' }).click();
  await page.getByRole('dialog').getByLabel('Class name').fill(name);
  await page.getByRole('dialog').getByRole('button', { name: 'Delete class' }).click();
  await expect(page).toHaveURL(new RegExp(`${base}/class-editor$`));
  await expect(page.getByRole('link', { name })).toHaveCount(0);
});

test('a removed field needs its data loss confirmed', async ({ page }) => {
  await login(page);
  await page.goto(`${base}/class-editor`);
  await page.getByRole('link', { name: 'Device', exact: true }).click();
  await expect(page.getByRole('heading', { level: 1 })).toContainText('Device');

  // delete the first saved field: a confirmation first, then the review asks again
  const firstField = page.locator('.ce-row').filter({ has: page.locator('.ce-row-name') }).first();
  const field = (await firstField.locator('.ce-row-name').textContent())!;
  await firstField.click();
  await firstField.getByRole('button', { name: /^Delete:/ }).click();
  await expect(page.getByRole('alertdialog').or(page.getByRole('dialog'))).toContainText(field);
  await page.getByRole('dialog').getByRole('button', { name: 'Delete' }).click();

  await page.getByRole('button', { name: 'Review & save' }).click();
  const review = page.getByRole('dialog');
  await expect(review.getByRole('button', { name: 'Save class' })).toBeDisabled();
  await expect(review.getByLabel(`Drop the values of ${field}`)).toBeVisible();
  await review.getByRole('button', { name: 'Cancel' }).click();
  await page.getByRole('button', { name: 'Discard changes' }).click();
  await expect(page.getByRole('tree')).toContainText(field);
});
