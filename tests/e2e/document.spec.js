import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

test.use({ storageState: authFile('owner') });

const savedWith = (text) => (r) => r.request().method() === 'PATCH' && /\/pages\/\d+$/.test(r.url()) && (r.request().postData() || '').includes(text);

// "/documents" chỉ trả JSON; giao diện Documents là tab của My tasks.
test('Documents: tạo Page, gõ tiêu đề và đoạn văn trong Tiptap, tự lưu, reload vẫn còn', async ({ page }) => {
    const title = uniq('E2E page');
    const heading = uniq('Tiêu đề');
    const paragraph = uniq('Đoạn văn');

    await page.goto('/my-tasks?view=documents');
    const created = page.waitForResponse((r) => r.request().method() === 'POST' && /\/pages$/.test(r.url()));
    await page.getByRole('button', { name: 'Upload, add a link or a page' }).click();
    await page.getByRole('button', { name: /^New page/ }).click();
    expect((await created).ok()).toBeTruthy();

    await page.getByRole('textbox', { name: 'Page title' }).fill(title);
    const editor = page.getByRole('textbox', { name: 'Page text' });
    await editor.click();
    const saved = page.waitForResponse(savedWith(paragraph)); // đăng ký trước khi gõ: tự lưu chạy ~300ms sau phím cuối
    await editor.pressSequentially(`# ${heading}`); // quy tắc nhập Markdown của Tiptap: "# " thành heading 1
    await editor.press('Enter');
    await editor.pressSequentially(paragraph);
    expect((await saved).ok()).toBeTruthy();
    await expect(editor.getByRole('heading', { level: 1, name: heading })).toBeVisible();

    await page.reload(); // địa chỉ có ?page=<id> nên trang mở lại đúng Page, nội dung đọc từ máy chủ
    await expect(page.getByRole('textbox', { name: 'Page title' })).toHaveValue(title);
    const reopened = page.getByRole('textbox', { name: 'Page text' });
    await expect(reopened.getByRole('heading', { level: 1, name: heading })).toBeVisible();
    await expect(reopened.getByText(paragraph)).toBeVisible();
});
