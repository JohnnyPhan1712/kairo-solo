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

// 2026-11-30, như Notion: giữ chuột ở lề trống rồi kéo khung chọn nhiều khối (mục danh sách tính từng mục), Delete xóa, Ctrl+Z trả lại
test('Page: kéo khung từ chỗ trống chọn nhiều khối, Delete xóa, Esc bỏ chọn', async ({ page }) => {
    await page.goto('/my-tasks?view=documents');
    await page.getByRole('button', { name: 'Upload, add a link or a page' }).click();
    await page.getByRole('button', { name: /^New page/ }).click();
    const editor = page.getByRole('textbox', { name: 'Page text' });
    await editor.click();
    const [a, b, c, d] = [uniq('Một'), uniq('Hai'), uniq('Ba'), uniq('Bốn')];
    await editor.pressSequentially(a);
    await editor.press('Enter');
    await editor.pressSequentially('- ' + b); // "- " thành danh sách
    await editor.press('Enter');
    await editor.pressSequentially(c);
    await editor.press('Enter');
    await editor.press('Enter'); // ra khỏi danh sách
    await editor.pressSequentially(d);

    const box = await editor.boundingBox();
    const mid = async (t) => { const r = await editor.getByText(t).boundingBox(); return r.y + r.height / 2; };
    // từ lề trái (ngoài chữ) dòng đầu, kéo xuống mục thứ hai của danh sách, vào trong cột chữ
    await page.mouse.move(box.x - 70, await mid(a));
    await page.mouse.down();
    await page.mouse.move(box.x + 60, await mid(b), { steps: 5 });
    await page.mouse.move(box.x + 80, await mid(b), { steps: 5 });
    await page.mouse.up();
    await expect(editor.locator('.is-picked')).toHaveCount(2); // đoạn đầu và mục thứ nhất, chưa tới mục thứ hai
    await expect(page.locator('.rte-box')).toBeHidden();

    await page.keyboard.press('Escape');
    await expect(editor.locator('.is-picked')).toHaveCount(0);

    await page.mouse.move(box.x - 70, await mid(a));
    await page.mouse.down();
    await page.mouse.move(box.x + 60, await mid(c), { steps: 10 });
    await page.mouse.up();
    await expect(editor.locator('.is-picked')).toHaveCount(3);
    await page.keyboard.press('Delete');
    await expect(editor.getByText(a)).toHaveCount(0);
    await expect(editor.getByText(b)).toHaveCount(0);
    await expect(editor.getByText(c)).toHaveCount(0);
    await expect(editor.getByText(d)).toBeVisible();

    await page.keyboard.press('Control+z');
    await expect(editor.getByText(a)).toBeVisible();
    await expect(editor.getByText(c)).toBeVisible();

    // chỉ một phần danh sách: đoạn đầu và mục thứ nhất; mục còn lại vẫn là mục danh sách
    await page.mouse.move(box.x - 70, await mid(a));
    await page.mouse.down();
    await page.mouse.move(box.x + 60, await mid(b), { steps: 10 });
    await page.mouse.up();
    await expect(editor.locator('.is-picked')).toHaveCount(2);
    await page.keyboard.press('Backspace');
    await expect(editor.getByText(a)).toHaveCount(0);
    await expect(editor.getByText(b)).toHaveCount(0);
    await expect(editor.locator('li', { hasText: c })).toBeVisible();
});
