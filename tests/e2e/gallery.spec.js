import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

test.use({ storageState: authFile('owner') });

const axe = async (page) => {
    const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    expect(violations.map((v) => `${v.id}: ${v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | ')}`)).toEqual([]);
};

// BR03.10: Template gallery toàn trang; dự án trống đi qua tên, màu, mời người, chọn tab; dự án từ mẫu.
test('tạo dự án trống qua các bước thiết lập, rồi tạo dự án từ mẫu', async ({ page }) => {
    test.setTimeout(90_000);
    const name = uniq('E2E gallery');
    await page.goto('/projects');
    await page.getByRole('link', { name: 'New project' }).click();
    await page.getByRole('button', { name: 'Create blank project' }).click();
    await page.getByRole('button', { name: 'Continue' }).click();
    await expect(page.getByText('Project name is required.')).toBeVisible();
    await axe(page);
    await page.getByLabel('Project name').fill(name);
    await page.getByRole('button', { name: 'Color' }).click();
    await page.getByRole('menuitemradio', { name: 'Magenta' }).click();
    await page.getByLabel('Share with (optional)').fill('editor@kairo.test');
    await page.getByRole('button', { name: 'Continue' }).click();
    await page.getByRole('checkbox', { name: /^Meetings/ }).uncheck({ force: true });
    await page.getByLabel('Open the project on').selectOption('Board');
    await axe(page);
    await page.getByRole('button', { name: 'Create project' }).click();
    await page.waitForURL(/\/projects\/\d+$/);
    await expect(page.getByText('Added Quan Tran')).toBeVisible();
    const views = page.getByRole('navigation', { name: 'Views' });
    await expect(views.getByRole('button', { name: 'Board', exact: true })).toHaveAttribute('aria-current', 'page');
    await expect(views.getByRole('button', { name: 'Meetings' })).toHaveCount(0);

    await page.goto('/projects/new');
    await page.getByRole('button', { name: /Course project/ }).click();
    await axe(page);
    await page.getByRole('button', { name: 'Use template' }).click();
    await page.getByLabel('Project name').fill(name + ' 2');
    await page.getByRole('button', { name: 'Create project' }).click();
    await page.waitForURL(/\/projects\/\d+$/);
    await page.goto('/projects/new');
    await expect(page.getByRole('button', { name: /Course project/ })).toContainText('Used today');
});
