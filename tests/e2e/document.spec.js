import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { dragHtml5, uniq } from './helpers.js';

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

// 2026-12-05: chuột phải Documents (ẩn nút ⋯ trên desktop), Delete page không bị ẩn khi rời chuột và tự reset xác nhận khi đóng menu
test('Documents: chuột phải Delete page không bị ẩn khi rời chuột, ẩn nút ⋯ trên desktop, đóng menu tự reset xác nhận', async ({ page }) => {
    const title = uniq('DelConfirm');
    await page.goto('/my-tasks?view=documents');
    const created = page.waitForResponse((r) => r.request().method() === 'POST' && /\/pages$/.test(r.url()));
    await page.getByRole('button', { name: 'Upload, add a link or a page' }).click();
    await page.getByRole('button', { name: /^New page/ }).click();
    expect((await created).ok()).toBeTruthy();

    const saved = page.waitForResponse(savedWith(title));
    await page.getByRole('textbox', { name: 'Page title' }).fill(title);
    expect((await saved).ok()).toBeTruthy();

    // Kiểm tra nút ⋯ ở đầu trang Page vẫn hiện bình thường và Delete page không ẩn khi rời chuột
    await page.getByRole('button', { name: 'More actions for this page' }).click();
    const headMenu = page.getByRole('menu', { name: 'Page actions' });
    await headMenu.getByRole('menuitem', { name: 'Delete page' }).click();
    await page.mouse.move(5, 5);
    await expect(headMenu.getByText(/Delete this page\?/)).toBeVisible();
    await page.keyboard.press('Escape');

    await page.getByRole('button', { name: 'Back to Documents' }).click();
    const card = page.locator('li[data-doc-item]').filter({ hasText: title });
    await expect(card).toBeVisible();

    // Trên desktop nút ⋯ trên thẻ bị ẩn (chỉ hiện trên cảm ứng pointer-coarse)
    await card.hover();
    await expect(card.getByRole('button', { name: 'More actions for this page' })).toBeHidden();

    // Chuột phải lên thẻ mở menu ngữ cảnh, bấm Delete page rồi kéo chuột hẳn ra góc trống
    await card.click({ button: 'right' });
    const menu = page.getByRole('menu', { name: `Actions for ${title}` });
    await expect(menu).toBeVisible();
    await menu.getByRole('menuitem', { name: 'Delete page' }).click();
    await page.mouse.move(5, 5);

    const confirmText = menu.getByText(/Delete this page\?/);
    await expect(confirmText).toBeVisible();
    const opacity = await confirmText.evaluate((el) => {
        let cur = el;
        let min = 1;
        while (cur && cur !== document.body) {
            min = Math.min(min, parseFloat(getComputedStyle(cur).opacity));
            cur = cur.parentElement;
        }
        return min;
    });
    expect(opacity).toBe(1);

    // Bấm ra ngoài đóng menu, mở lại bằng chuột phải phải về menu thường (không kẹt màn xác nhận)
    await page.mouse.click(5, 5);
    await expect(menu).toBeHidden();
    await card.click({ button: 'right' });
    await expect(menu.getByRole('menuitem', { name: 'Delete page' })).toBeVisible();

    // Xác nhận xóa rồi Undo
    const deleted = page.waitForResponse((r) => r.request().method() === 'DELETE' && /\/pages\/\d+$/.test(r.url()));
    await menu.getByRole('menuitem', { name: 'Delete page' }).click();
    await menu.getByRole('button', { name: 'Delete', exact: true }).click();
    expect((await deleted).ok()).toBeTruthy();
    await expect(card).toHaveCount(0);

    const toast = page.locator('[role=status][aria-live=polite].fixed');
    const undone = page.waitForResponse((r) => r.request().method() === 'POST' && /\/undo\//.test(r.url()));
    await toast.getByRole('button', { name: /Undo/ }).click();
    expect((await undone).ok()).toBeTruthy();
    await expect(card).toBeVisible();
});

// 2026-12-05: chọn nhiều tài liệu ở Documents bằng Ctrl/Shift+Click (List & Cards), thanh nổi Move to / Category / Delete (+ xác nhận Page, Tab+Delete) / Copy links / ⋯ 1 mục, kéo thả đổi Category, quyền Viewer
test('Documents: chọn nhiều và thao tác hàng loạt ở List và Cards, kéo thả Category, Undo, Tab+Delete và quyền Viewer', async ({ page, browser }) => {
    test.setTimeout(60_000);
    const toast = () => page.locator('[role=status][aria-live=polite].fixed');
    const bar = () => page.getByRole('toolbar', { name: 'Selected documents' });
    const [link1, link2, pgTitle, catName] = [uniq('BulkLinkA'), uniq('BulkLinkB'), uniq('BulkPage'), uniq('BulkCat')];

    await page.goto('/projects/1?view=documents');

    // Tạo 2 link và 1 page trong dự án 1
    for (const [name, url] of [[link1, 'https://example.com/a'], [link2, 'https://example.com/b']]) {
        await page.getByRole('button', { name: 'Upload, add a link or a page' }).click();
        await page.getByRole('textbox', { name: 'Link address' }).fill(url);
        await page.getByRole('textbox', { name: 'Link title' }).fill(name);
        const added = page.waitForResponse((r) => r.request().method() === 'POST' && /\/documents$/.test(r.url()));
        await page.getByRole('button', { name: 'Add link' }).click();
        expect((await added).ok()).toBeTruthy();
    }
    const created = page.waitForResponse((r) => r.request().method() === 'POST' && /\/pages$/.test(r.url()));
    await page.getByRole('button', { name: 'Upload, add a link or a page' }).click();
    await page.getByRole('button', { name: /^New page/ }).click();
    expect((await created).ok()).toBeTruthy();
    const saved = page.waitForResponse(savedWith(pgTitle));
    await page.getByRole('textbox', { name: 'Page title' }).fill(pgTitle);
    expect((await saved).ok()).toBeTruthy();
    await page.getByRole('button', { name: 'Back to Documents' }).click();

    // Chuyển sang List
    await page.getByRole('button', { name: 'Show as a list' }).click();
    const row = (name) => page.locator('[data-doc-item][role=row]').filter({ hasText: name });
    await expect(row(link1)).toBeVisible();
    await expect(row(link2)).toBeVisible();
    await expect(row(pgTitle)).toBeVisible();

    // Bấm thường vào vùng trống KHÔNG chọn (đồng bộ với Task); Ctrl+Click mới chọn và hiện thanh nổi kèm nút Rename trực tiếp (không bọc ⋯) và Delete nằm cuối cùng trước Clear selection
    await row(link1).getByText('Link', { exact: true }).click();
    await expect(bar()).toBeHidden();

    await row(link1).getByText('Link', { exact: true }).click({ modifiers: ['Control'] });
    await expect(bar()).toBeVisible();
    await expect(bar()).toContainText('1 item selected');
    await expect(bar().getByRole('button', { name: 'Rename' })).toBeVisible();
    await expect(bar().getByRole('button', { name: 'More actions' })).toBeHidden();
    const visibleLabels = await bar().locator('button:visible').evaluateAll((els) => els.map((e) => e.getAttribute('aria-label')));
    expect(visibleLabels.slice(-2)).toEqual(['Delete', 'Clear selection']);

    // Chọn thêm mục 2 bằng Ctrl+Click: nút Rename tự ẩn; chuột phải vào mục đang chọn giữ nguyên nhóm và mở menu nhóm
    await row(link2).getByText('Link', { exact: true }).click({ modifiers: ['Control'] });
    await expect(bar()).toContainText('2 items selected');
    await expect(bar().getByRole('button', { name: 'Rename' })).toBeHidden();
    await expect(bar().getByRole('button', { name: 'More actions' })).toBeHidden();
    await expect(row(link1).getByRole('button', { name: `More actions for ${link1}` })).toBeHidden();

    await row(link1).getByText('Link', { exact: true }).click({ button: 'right' });
    const multiCtx = page.getByRole('menu', { name: 'Actions for selected documents' });
    await expect(multiCtx).toBeVisible();
    await expect(multiCtx.getByRole('menuitem', { name: 'Delete 2 items' })).toBeVisible();
    await expect(bar()).toContainText('2 items selected');
    await page.keyboard.press('Escape');
    await expect(multiCtx).toBeHidden();
    await expect(bar()).toContainText('2 items selected');

    // Chuột phải vào mục CHƯA chọn (pgTitle): bỏ nhóm chọn cũ và mở menu 1 mục cho pgTitle
    await row(pgTitle).getByText('Page', { exact: true }).click({ button: 'right' });
    const singleCtx = page.getByRole('menu', { name: `Actions for ${pgTitle}` });
    await expect(singleCtx).toBeVisible();
    await expect(bar()).toBeHidden();
    await expect(singleCtx.getByRole('menuitem', { name: 'Duplicate page' })).toBeVisible();
    await page.keyboard.press('Escape');

    // Chọn lại 2 link để thử Category hàng loạt + Undo (giữ nguyên vùng chọn sau khi bấm Undo trên toast)
    await row(link1).getByText('Link', { exact: true }).click({ modifiers: ['Control'] });
    await row(link2).getByText('Link', { exact: true }).click({ modifiers: ['Control'] });
    await bar().getByRole('button', { name: 'Set category' }).click();
    const catAdded = page.waitForResponse((r) => r.request().method() === 'POST' && /\/doc-categories$/.test(r.url()));
    await bar().getByRole('textbox', { name: 'Add an option' }).fill(catName);
    await bar().getByRole('textbox', { name: 'Add an option' }).press('Enter');
    expect((await catAdded).ok()).toBeTruthy();
    await expect(row(link1).getByRole('button', { name: `Category of ${link1}` })).toContainText(catName);
    await expect(row(link2).getByRole('button', { name: `Category of ${link2}` })).toContainText(catName);
    await toast().getByRole('button', { name: /Undo/ }).click();
    await expect(row(link1).getByRole('button', { name: `Category of ${link1}` })).not.toContainText(catName);

    // Tab+Delete với chỉ tệp/link: xóa ngay không hỏi xác nhận, không báo skipped, rồi Undo
    const delA = page.waitForResponse((r) => r.request().method() === 'DELETE' && /\/attachments\/\d+$/.test(r.url()));
    await page.keyboard.down('Tab');
    await page.keyboard.press('Delete');
    await page.keyboard.up('Tab');
    expect((await delA).ok()).toBeTruthy();
    await expect(row(link1)).toHaveCount(0);
    await expect(row(link2)).toHaveCount(0);
    await expect(bar()).toBeHidden();
    await expect(toast()).toContainText('2 items deleted');
    await expect(toast()).not.toContainText('skipped');

    const undoDone = page.waitForResponse((r) => r.request().method() === 'POST' && /\/undo\//.test(r.url()));
    await toast().getByRole('button', { name: /Undo/ }).click();
    expect((await undoDone).ok()).toBeTruthy();
    await expect(row(link1)).toBeVisible();
    await expect(row(link2)).toBeVisible();

    // Chọn lẫn link + Page bằng Ctrl+Click -> bấm Delete mở hộp xác nhận gọn -> Delete -> Undo
    await row(link1).getByText('Link', { exact: true }).click({ modifiers: ['Control'] });
    await row(pgTitle).getByText('Page', { exact: true }).click({ modifiers: ['Control'] });
    await expect(bar()).toContainText('2 items selected');
    await bar().getByRole('button', { name: 'Delete' }).click();
    const confirmDlg = bar().getByRole('dialog', { name: 'Confirm delete' });
    await expect(confirmDlg).toBeVisible();
    await expect(confirmDlg).toContainText('1 page');
    const delPg = page.waitForResponse((r) => r.request().method() === 'DELETE' && /\/pages\/\d+$/.test(r.url()));
    await confirmDlg.getByRole('button', { name: 'Delete', exact: true }).click();
    expect((await delPg).ok()).toBeTruthy();
    await expect(row(link1)).toHaveCount(0);
    await expect(row(pgTitle)).toHaveCount(0);

    const undoMix = page.waitForResponse((r) => r.request().method() === 'POST' && /\/undo\//.test(r.url()));
    await toast().getByRole('button', { name: /Undo/ }).click();
    expect((await undoMix).ok()).toBeTruthy();
    await expect(row(link1)).toBeVisible();
    await expect(row(pgTitle)).toBeVisible();

    // Move to hàng loạt sang My files -> Undo
    await row(link1).getByText('Link', { exact: true }).click({ modifiers: ['Control'] });
    await row(pgTitle).getByText('Page', { exact: true }).click({ modifiers: ['Control'] });
    await bar().getByRole('button', { name: 'Move to' }).click();
    const movedPg = page.waitForResponse((r) => r.request().method() === 'POST' && /\/pages\/\d+\/move$/.test(r.url()));
    await bar().getByRole('menuitem', { name: 'My files' }).click();
    expect((await movedPg).ok()).toBeTruthy();
    await expect(row(link1)).toHaveCount(0);
    await expect(row(pgTitle)).toHaveCount(0);

    const undoMove = page.waitForResponse((r) => r.request().method() === 'POST' && /\/undo\//.test(r.url()));
    await toast().getByRole('button', { name: /Undo/ }).click();
    expect((await undoMove).ok()).toBeTruthy();
    await expect(row(link1)).toBeVisible();
    await expect(row(pgTitle)).toBeVisible();

    // Kéo thả đổi nhóm Category (không cần migration): đặt catName cho link1, Group by Category, kéo link2 sang nhóm catName -> Undo
    await row(link1).getByText('Link', { exact: true }).click({ modifiers: ['Control'] });
    await bar().getByRole('button', { name: 'Set category' }).click();
    const setCat1 = page.waitForResponse((r) => r.request().method() === 'PATCH' && /\/attachments\/\d+$/.test(r.url()));
    await bar().getByRole('option', { name: catName }).click();
    expect((await setCat1).ok()).toBeTruthy();
    await bar().getByRole('button', { name: 'Clear selection' }).click();

    await page.getByRole('button', { name: 'Group' }).click();
    await page.getByRole('menu', { name: 'Group by' }).getByRole('menuitem', { name: 'Category' }).click();
    const catSec = page.locator(`section[aria-label="${catName}"]`);
    await expect(catSec).toBeVisible();
    const movedCat = page.waitForResponse((r) => r.request().method() === 'PATCH' && /\/attachments\/\d+$/.test(r.url()));
    await dragHtml5(row(link2), catSec);
    expect((await movedCat).ok()).toBeTruthy();
    await expect(catSec).toContainText(link2);
    await toast().getByRole('button', { name: /Undo/ }).click();
    await expect(catSec).not.toContainText(link2);

    // Chuyển sang Cards: Ctrl+Click thẳng vào thẻ (kể cả vùng preview) -> hiện thanh nổi (Delete đứng trước ⋯ như Asana) + ⋯ 1 mục cho Page -> nút ✕
    await page.getByRole('button', { name: 'Show as cards' }).click();
    const card = (name) => page.locator('li[data-doc-item]').filter({ hasText: name });
    await card(pgTitle).locator('a').click({ modifiers: ['Control'] });
    await expect(bar()).toContainText('1 item selected');
    const delBox = await bar().getByRole('button', { name: 'Delete' }).boundingBox();
    const moreBox = await bar().getByRole('button', { name: 'More actions' }).boundingBox();
    expect(delBox && moreBox && delBox.x < moreBox.x).toBeTruthy();
    await bar().getByRole('button', { name: 'More actions' }).click();
    await expect(bar().getByRole('menuitem', { name: 'Attach to' })).toBeVisible();
    await expect(bar().getByRole('menuitem', { name: 'Duplicate page' })).toBeVisible();
    await bar().getByRole('button', { name: 'More actions' }).click();

    await card(link1).locator('p', { hasText: link1 }).click({ modifiers: ['Control'] });
    await expect(bar()).toContainText('2 items selected');
    await bar().getByRole('button', { name: 'Clear selection' }).click();
    await expect(bar()).toBeHidden();

    // Viewer: Ctrl+Click chọn thẻ -> chỉ thấy Copy links và Clear selection, không thấy Move to / Category / Delete
    const vctx = await browser.newContext({ storageState: authFile('viewer') });
    try {
        const vp = await vctx.newPage();
        await vp.goto('/projects/1?view=documents');
        const vcard = vp.locator('li[data-doc-item]').first();
        await expect(vcard).toBeVisible();
        await vcard.click({ modifiers: ['Control'] });
        const vbar = vp.getByRole('toolbar', { name: 'Selected documents' });
        await expect(vbar).toBeVisible();
        await expect(vbar.getByRole('button', { name: 'Copy links' })).toBeVisible();
        await expect(vbar.getByRole('button', { name: 'Move to' })).toBeHidden();
        await expect(vbar.getByRole('button', { name: 'Set category' })).toBeHidden();
        await expect(vbar.getByRole('button', { name: 'Delete' })).toBeHidden();
    } finally {
        await vctx.close();
    }
});

// 2026-12-05: Modal Version History chuẩn Asana (2 cột: Rich Text chỉ đọc bên trái, nhóm ngày + badge Current bên phải, Restore ngay ở đáy)
test('Page: modal Version History chuẩn Asana xem Rich Text bản cũ, khôi phục ngay và chỉ đọc cho Viewer', async ({ page, browser }) => {
    const v1Title = uniq('Spec V1');
    const v1Heading = uniq('Heading V1');
    const v1Body = uniq('Body V1');
    const v2Title = uniq('Spec V2');
    const v2Body = uniq('Body V2');

    // 1. Owner tạo page ở dự án 1 có Heading + đoạn văn
    await page.goto('/projects/1?view=documents');
    const created = page.waitForResponse((r) => r.request().method() === 'POST' && /\/pages$/.test(r.url()));
    await page.getByRole('button', { name: 'Upload, add a link or a page' }).click();
    await page.getByRole('button', { name: /^New page/ }).click();
    const { page: createdPage } = await (await created).json();

    await page.getByRole('textbox', { name: 'Page title' }).fill(v1Title);
    const editor = page.getByRole('textbox', { name: 'Page text' });
    await editor.click();
    const saved1 = page.waitForResponse(savedWith(v1Body));
    await editor.pressSequentially(`# ${v1Heading}`);
    await editor.press('Enter');
    await editor.pressSequentially(v1Body);
    expect((await saved1).ok()).toBeTruthy();

    // 2. Editor sửa cùng page -> tách thành phiên bản thứ 2 (khác tác giả)
    const ectx = await browser.newContext({ storageState: authFile('editor') });
    try {
        const ep = await ectx.newPage();
        await ep.goto(`/projects/1?view=documents&page=${createdPage.id}`);
        await expect(ep.getByRole('textbox', { name: 'Page title' })).toHaveValue(v1Title);
        await ep.getByRole('textbox', { name: 'Page title' }).fill(v2Title);
        const eEd = ep.getByRole('textbox', { name: 'Page text' });
        await eEd.click();
        await ep.keyboard.press('Control+a');
        const saved2 = ep.waitForResponse(savedWith(v2Body));
        await eEd.pressSequentially(v2Body);
        expect((await saved2).ok()).toBeTruthy();
    } finally {
        await ectx.close();
    }

    // 3. Owner tải lại và mở Version History modal
    await page.goto(`/projects/1?view=documents&page=${createdPage.id}`);
    await expect(page.getByRole('textbox', { name: 'Page title' })).toHaveValue(v2Title);
    await page.getByRole('button', { name: 'Version history' }).click();

    const dlg = page.locator('#page-history-modal [role="dialog"]');
    await expect(dlg).toBeVisible();
    await expect(dlg.getByText('Saved automatically every 30 minutes.')).toBeVisible();
    await expect(dlg.locator('#page-vh-title')).toHaveText(v2Title);

    const list = dlg.getByLabel('Version history list').locator('ul button');
    await expect(list).toHaveCount(2);
    await expect(list.first()).toContainText('Current');
    const restoreBtn = dlg.getByRole('button', { name: 'Restore this version' });
    await expect(restoreBtn).toBeDisabled();

    // Chọn bản cũ (bản của Owner): tải lười Rich Text đầy đủ Heading + tiêu đề cũ, nút Restore bật sáng
    const loadedOld = page.waitForResponse((r) => r.request().method() === 'GET' && /\/pages\/\d+\/versions\/\d+$/.test(r.url()));
    await list.nth(1).click();
    expect((await loadedOld).ok()).toBeTruthy();
    await expect(dlg.locator('#page-vh-title')).toHaveText(v1Title);
    await expect(dlg.locator('[data-vh-mount]').getByRole('heading', { level: 1, name: v1Heading })).toBeVisible();
    await expect(dlg.locator('[data-vh-mount]').getByText(v1Body)).toBeVisible();
    await expect(restoreBtn).toBeEnabled();

    // Bấm Restore this version -> khôi phục ngay, đóng modal, cập nhật editor + tiêu đề, không mất bản V2
    const restored = page.waitForResponse((r) => r.request().method() === 'POST' && /\/pages\/\d+\/versions\/\d+\/restore$/.test(r.url()));
    await restoreBtn.click();
    expect((await restored).ok()).toBeTruthy();
    await expect(dlg).toBeHidden();
    await expect(page.getByRole('textbox', { name: 'Page title' })).toHaveValue(v1Title);
    await expect(page.getByRole('textbox', { name: 'Page text' }).getByRole('heading', { level: 1, name: v1Heading })).toBeVisible();
    await expect(page.getByRole('status').filter({ hasText: /Page restored to the version from/ })).toBeVisible();

    // Mở lại: giờ có 3 mốc (bản vừa restore + bản V2 của Editor + bản V1 ban đầu)
    await page.getByRole('button', { name: 'Version history' }).click();
    await expect(list).toHaveCount(3);
    await page.keyboard.press('Escape');
    await expect(dlg).toBeHidden();

    // 4. Viewer mở Version History: xem được Rich Text bản cũ, không có nút Restore
    const vctx = await browser.newContext({ storageState: authFile('viewer') });
    try {
        const vp = await vctx.newPage();
        await vp.goto(`/projects/1?view=documents&page=${createdPage.id}`);
        await vp.getByRole('button', { name: 'Version history' }).click();
        const vdlg = vp.locator('#page-history-modal [role="dialog"]');
        await expect(vdlg).toBeVisible();
        await expect(vdlg.getByRole('button', { name: 'Restore this version' })).toBeHidden();
        await expect(vdlg.getByText(/Read-only/)).toBeVisible();
        await vdlg.getByLabel('Version history list').locator('ul button').nth(1).click();
        await expect(vdlg.locator('#page-vh-title')).toHaveText(v2Title);
        await expect(vdlg.locator('[data-vh-mount]').getByText(v2Body)).toBeVisible();
    } finally {
        await vctx.close();
    }
});
