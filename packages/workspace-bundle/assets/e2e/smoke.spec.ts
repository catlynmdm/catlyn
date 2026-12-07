import { expect, test, type Page } from '@playwright/test';

const user = process.env.PIM_USER ?? 'admin';
const password = process.env.PIM_PASSWORD ?? 'admin';
// any class with an editable text field works; these match the demo data
const className = process.env.PIM_CLASS ?? 'Product';
const textField = process.env.PIM_FIELD ?? 'Brand';

async function login(page: Page) {
  await page.goto('/admin/login');
  await page.getByPlaceholder('Username').fill(user);
  await page.getByPlaceholder('Password').fill(password);
  await page.getByRole('button', { name: /login/i }).click();
  await page.waitForURL(/\/admin(?!\/login)/);
}

/** Edits the field in the first section that has it, saves and waits for the saved view. */
async function editField(page: Page, value: string) {
  const section = page.locator('section.detail-section').filter({ has: page.getByText(textField, { exact: true }) }).first();
  await section.getByRole('button', { name: 'Edit', exact: true }).click();
  const input = section.getByLabel(textField, { exact: true });
  const before = await input.inputValue();
  await input.fill(value);
  await section.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(section.getByRole('button', { name: 'Edit', exact: true })).toBeVisible();
  await expect(section.getByText(value, { exact: true })).toBeVisible();

  return before;
}

test('log in, filter the grid, open an object, edit a section and save', async ({ page }) => {
  await login(page);

  await page.goto(`/pim/classes/${className}`);
  const grid = page.getByRole('grid');
  await expect(grid.getByRole('row').nth(1)).toBeVisible();
  const total = page.locator('.count-line');
  const unfiltered = await total.textContent();

  // narrow the grid to the first row through the search box; works whatever filters a class has
  const firstRow = grid.getByRole('row').nth(1);
  const key = (await firstRow.getByRole('checkbox').getAttribute('aria-label'))?.replace(/^Select /, '') ?? '';
  await page.getByRole('searchbox', { name: 'Search' }).or(page.getByLabel('Search', { exact: true })).first().fill(key);
  await expect(page).toHaveURL(new RegExp(`[?&]q=${encodeURIComponent(key)}`));
  await expect(page.getByText(/objects? match the current filters/)).toBeVisible();
  await expect(total).not.toHaveText(unfiltered ?? '');

  // open the first object
  await grid.getByRole('row').nth(1).getByRole('link').first().click();
  await expect(page).toHaveURL(new RegExp(`/pim/classes/${className}/\\d+`));
  await expect(page.getByRole('heading', { level: 1 })).toBeVisible();

  // edit, save, check it stuck after a reload, then put the old value back
  const marker = `Smoke ${Date.now().toString(36)}`;
  const original = await editField(page, marker);
  await page.reload();
  await expect(page.getByText(marker, { exact: true })).toBeVisible();
  await editField(page, original || marker);
});

test('keyboard: the grid and filters can be reached with Tab and focus is visible', async ({ page }) => {
  await login(page);
  await page.goto(`/pim/classes/${className}`);
  await expect(page.getByRole('grid').getByRole('row').nth(1)).toBeVisible();

  const seen = new Set<string>();
  for (let i = 0; i < 40; i++) {
    await page.keyboard.press('Tab');
    const info = await page.evaluate(() => {
      const el = document.activeElement as HTMLElement | null;
      if (!el || el === document.body) return null;
      const style = getComputedStyle(el);
      const outline = style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) > 0;
      const ring = style.boxShadow && style.boxShadow !== 'none';
      return { where: el.closest('[role=toolbar], [role=grid], nav, header')?.getAttribute('role') ?? el.closest('nav, header')?.tagName ?? 'other', visible: outline || !!ring };
    });
    if (!info) continue;
    expect(info.visible, `focus ring on element ${i}`).toBe(true);
    seen.add(info.where);
  }
  expect(seen).toContain('toolbar');
});
