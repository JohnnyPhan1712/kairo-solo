import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { authFile } from './env.js';
import { dragHtml5, uniq } from './helpers.js';

test.use({ storageState: authFile('owner') });

// BR03.07: soạn bài ở trang riêng, tự lưu nháp, thêm mục nổi bật, đăng; đăng xong mở hộp đọc bài.
test('soạn bài cập nhật trạng thái ở trang riêng, tự lưu nháp, kéo mục nổi bật, đăng', async ({ page }) => {
    const title = uniq('E2E status');
    await page.goto('/projects/1');
    await page.getByTitle('Set status').click();
    await page.getByRole('menuitem', { name: 'Off track' }).click();
    await page.waitForURL(/\/status-drafts\/\d+$/);

    await page.getByRole('textbox', { name: 'Title' }).fill(title);
    const summary = page.getByRole('textbox', { name: 'Summary' });
    await summary.click();
    const saved = page.waitForResponse((r) => r.request().method() === 'PATCH' && /\/status-drafts\/\d+$/.test(r.url()) && r.request().postData().includes('Behind plan'));
    await page.keyboard.type('Behind plan');
    expect((await saved).ok()).toBeTruthy();

    await page.reload();
    await expect(summary).toHaveText('Behind plan');
    await page.getByRole('tab', { name: 'Highlights' }).click();
    await dragHtml5(page.getByRole('region', { name: 'Incomplete tasks by assignee' }), page.locator('#sd-summary'));
    await expect(page.getByRole('heading', { name: 'Incomplete tasks by assignee' })).toBeVisible();

    const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    expect(violations.map((v) => `${v.id}: ${v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | ')}`)).toEqual([]);

    await page.getByRole('button', { name: 'Post', exact: true }).click();
    await page.waitForURL(/\/projects\/1\?status=\d+/);
    const read = page.getByRole('dialog', { name: /^Status of/ });
    await expect(read.getByRole('heading', { name: title })).toBeVisible();
    await expect(read).toContainText('Behind plan');
    await expect(read.getByRole('heading', { name: 'Incomplete tasks by assignee' })).toBeVisible();
    await expect(page.getByTitle('Set status')).toContainText('Off track');
});
