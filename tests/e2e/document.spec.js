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

// 2026-11-30, như Notion: kéo nút 6 chấm của một khối đang chọn thì cả nhóm đi theo và vẫn được chọn
test('Page: kéo nút 6 chấm của nhóm đang chọn thì cả nhóm đổi chỗ, Ctrl+Z trả lại', async ({ page }) => {
    await page.goto('/my-tasks?view=documents');
    await page.getByRole('button', { name: 'Upload, add a link or a page' }).click();
    await page.getByRole('button', { name: /^New page/ }).click();
    const editor = page.getByRole('textbox', { name: 'Page text' });
    await editor.click();
    const [a, b, c, d, e] = ['Một', 'Hai', 'Ba', 'Bốn', 'Năm'].map((t) => uniq(t));
    // đoạn a; chấm b, c; đoạn d; số e
    await editor.pressSequentially(a);
    await editor.press('Enter');
    await editor.pressSequentially('- ' + b);
    await editor.press('Enter');
    await editor.pressSequentially(c);
    await editor.press('Enter');
    await editor.press('Enter');
    await editor.pressSequentially(d);
    await editor.press('Enter');
    await editor.pressSequentially('1. ' + e);

    const box = await editor.boundingBox();
    const rect = (t) => editor.getByText(t).boundingBox();
    const mid = async (t) => { const r = await rect(t); return r.y + r.height / 2; };
    const order = async () => (await editor.evaluate((el, ts) => ts.map((t) => [t.split(' ')[0], el.innerText.indexOf(t)]), [a, b, c, d, e])).sort((x, y) => x[1] - y[1]).map((x) => x[0]).join(' ');
    const pick = async (from, to) => {
        await page.mouse.move(box.x - 70, await mid(from));
        await page.mouse.down();
        await page.mouse.move(box.x + 60, await mid(to), { steps: 10 });
        await page.mouse.up();
    };
    // kéo thật bằng chuột nút 6 chấm của khối chứa from, thả ở y
    const drag = async (from, y, shown) => {
        await page.mouse.move(box.x + 30, await mid(from), { steps: 3 });
        const h = await page.locator('.rte-page > .rte-handle').boundingBox();
        await page.mouse.move(h.x + h.width / 2, h.y + h.height / 2, { steps: 3 });
        await page.mouse.down();
        await page.mouse.move(box.x + 40, y - 6, { steps: 8 });
        await page.mouse.move(box.x + 40, y, { steps: 3 });
        if (shown) { // hình mờ các khối đang kéo đi theo con trỏ, không màu chọn
            await expect(ghost).toHaveText(shown.join(''));
            await expect(ghost.locator('.is-picked')).toHaveCount(0);
            const g = await ghost.boundingBox();
            const r = await rect(from);
            expect(Math.abs(g.y + g.height / 2 - r.y - r.height / 2)).toBeGreaterThan(20);
        }
        await page.mouse.up();
        await expect(ghost).toHaveCount(0);
    };
    const ghost = page.locator('.rte-ghost');
    const picked = editor.locator('.is-picked');

    // đoạn a và mục b xuống cuối trang: mục vẫn là mục, vẫn chọn ở chỗ mới
    await pick(a, b);
    await expect(picked).toHaveCount(2);
    let r = await rect(e);
    await drag(a, r.y + r.height + 3, [a, b]);
    await expect.poll(order).toBe('Ba Bốn Năm Một Hai');
    await expect(picked).toHaveCount(2);
    await expect(editor.locator('ul li', { hasText: b })).toBeVisible();
    await expect(editor.locator('ul li', { hasText: c })).toBeVisible();
    await page.keyboard.press('Control+z');
    await expect.poll(order).toBe('Một Hai Ba Bốn Năm');

    // thả lại trong nhóm thì không đổi gì; kéo khối ngoài nhóm thì chỉ khối đó đi
    await pick(a, b);
    await drag(a, await mid(b));
    await expect.poll(order).toBe('Một Hai Ba Bốn Năm');
    r = await rect(a);
    await drag(d, r.y + 3, [d]);
    await expect.poll(order).toBe('Bốn Một Hai Ba Năm');
    await page.keyboard.press('Control+z');
    await expect.poll(order).toBe('Một Hai Ba Bốn Năm');

    // toàn mục cùng loại: thả giữa các mục của danh sách số (b, c vào trước e)
    await pick(b, c);
    await expect(picked).toHaveCount(2);
    r = await rect(e);
    await drag(c, r.y + 2);
    await expect.poll(order).toBe('Một Bốn Hai Ba Năm');
    await expect(editor.locator('ol > li')).toHaveCount(3);
    await expect(editor.locator('ul')).toHaveCount(0);
    await page.keyboard.press('Control+z');

    // xóa vắt qua hai danh sách khác loại: phần còn lại giữ loại của nó
    await pick(c, d);
    await page.keyboard.press('Delete');
    await expect(editor.locator('ul > li')).toHaveText([b]);
    await expect(editor.locator('ol > li')).toHaveText([e]);
});

// 2026-11-30: kéo quanh tiêu đề thu gọn: phần ẩn đi cùng tiêu đề, thả sau tiêu đề là sau phần ẩn, tiêu đề khác không bị gập theo
test('Page: kéo nhóm có tiêu đề thu gọn', async ({ page }) => {
    await page.goto('/my-tasks?view=documents');
    await page.getByRole('button', { name: 'Upload, add a link or a page' }).click();
    await page.getByRole('button', { name: /^New page/ }).click();
    const editor = page.getByRole('textbox', { name: 'Page text' });
    await editor.click();
    const [h, x, h2, y] = ['Đầu', 'Ẩn', 'Kế', 'Cuối'].map((t) => uniq(t));
    await editor.pressSequentially('# ' + h);
    await editor.press('Enter');
    await editor.pressSequentially(x);
    await editor.press('Enter');
    await editor.pressSequentially('# ' + h2);
    await editor.press('Enter');
    await editor.pressSequentially(y);

    const box = await editor.boundingBox();
    const rect = (t) => editor.getByText(t).boundingBox();
    const order = async () => (await editor.evaluate((el, ts) => ts.map((t) => [t.split(' ')[0], el.textContent.indexOf(t)]), [h, x, h2, y])).sort((a, b) => a[1] - b[1]).map((a) => a[0]).join(' ');
    const over = async (t) => {
        const r = await rect(t);
        await page.mouse.move(box.x + 30, r.y + r.height / 2, { steps: 3 });
    };
    const drag = async (from, to) => {
        await over(from);
        const b = await page.locator('.rte-page > .rte-handle').boundingBox();
        await page.mouse.move(b.x + b.width / 2, b.y + b.height / 2, { steps: 3 });
        await page.mouse.down();
        await page.mouse.move(box.x + 40, to - 6, { steps: 8 });
        await page.mouse.move(box.x + 40, to, { steps: 3 });
        await page.mouse.up();
    };
    await over(h);
    await page.locator('.rte-page > .rte-fold').click();
    await expect(editor.getByText(x)).toBeHidden();

    // y thả dưới tiêu đề thu gọn: sau phần ẩn, tiêu đề vẫn gập
    let r = await rect(h);
    await drag(y, r.y + r.height - 3);
    await expect.poll(order).toBe('Đầu Ẩn Cuối Kế');
    await page.keyboard.press('Control+z');
    await expect.poll(order).toBe('Đầu Ẩn Kế Cuối');

    // khung qua tiêu đề thu gọn lấy cả phần ẩn; kéo đi thì tiêu đề kế không bị gập
    r = await rect(h);
    await page.mouse.move(box.x - 70, r.y + r.height / 2);
    await page.mouse.down();
    await page.mouse.move(box.x + 60, r.y + r.height / 2, { steps: 10 });
    await page.mouse.up();
    r = await rect(y);
    await drag(h, r.y + r.height + 3);
    await expect.poll(order).toBe('Kế Cuối Đầu Ẩn');
    await expect(editor.getByText(y)).toBeVisible();
});
