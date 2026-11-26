import { test, expect } from '@playwright/test';
import { authFile } from './env.js';

// 2026-11-26, Meeting: biên bản mẫu của seeder (Sprint planning, dự án IS207) và luồng duyệt việc gợi ý (Add, Dismiss).
// Không gọi Google, Gemini: dữ liệu đã có sẵn trong DB E2E.
test.use({ storageState: authFile('owner') });

test('biên bản hiện ở view Meetings, Add một gợi ý thành việc của dự án, Dismiss gợi ý còn lại', async ({ page }) => {
    // My tasks gom meeting của mọi dự án mình tham gia (tab Previous meetings)
    await page.goto('/my-tasks?view=meetings');
    await expect(page.getByRole('link', { name: /Sprint planning/ })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Upcoming meetings' })).toBeVisible(); // như Home của Asana
    await page.getByRole('button', { name: 'Meeting settings' }).click();
    await expect(page.getByText('not Vietnamese', { exact: false })).toBeVisible();
    await page.keyboard.press('Escape');
    await page.getByRole('button', { name: 'Actions for Sprint planning' }).click();
    await expect(page.getByRole('menuitem', { name: 'Open' })).toBeVisible();
    await page.keyboard.press('Escape');

    await page.goto('/projects/1?view=meetings');
    await page.getByRole('link', { name: /Sprint planning/ }).click();
    await expect(page.locator('main a[href="/projects/1?view=meetings"]')).toBeVisible(); // nút quay lại về view của dự án

    await expect(page.getByRole('heading', { name: 'Sprint planning' })).toBeVisible();
    await expect(page.getByText('AI summary')).toBeVisible();
    await expect(page.getByText('Finish the ERD before Friday')).toBeVisible(); // mục Decisions của biên bản

    const first = page.getByRole('listitem').filter({ has: page.getByRole('textbox', { name: 'Task name' }) }).first();
    await first.getByRole('textbox', { name: 'Task name' }).fill('Finish the ERD (v2)');
    await first.getByRole('button', { name: 'Add', exact: true }).click();
    await expect(page.getByRole('link', { name: 'Finish the ERD (v2)' })).toBeVisible();

    await page.getByRole('button', { name: 'Dismiss Review the use cases' }).click();
    await expect(page.getByRole('textbox', { name: 'Task name' })).toHaveCount(0);

    // Việc mới nằm trong dự án và mở đúng panel
    await page.getByRole('link', { name: 'Finish the ERD (v2)' }).click();
    await expect(page).toHaveURL(/\/projects\/1/); // ?task= mở panel rồi taskView ghi lại địa chỉ, nên kiểm panel
    await expect(page.getByRole('complementary', { name: 'Task details' }).getByRole('textbox', { name: 'Task title' })).toHaveValue('Finish the ERD (v2)');

    // Show transcript: bản chép lời chỉ đọc, thu gọn mặc định
    await page.goto('/meetings/1');
    await page.getByRole('button', { name: 'Show transcript' }).click();
    await expect(page.getByText("Let's plan this sprint.", { exact: false })).toBeVisible();
});
