import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

// Kế hoạch phím tắt nhóm 2 bước 7: con trỏ hàng, Enter, Ctrl+↓, Tab+N ở List; J/K/E/D/U ở Inbox. Dùng phím thật.
test.use({ storageState: authFile('owner') });
test.setTimeout(60_000); // mỗi test tự tạo việc qua giao diện nên lâu hơn mặc định

const toast = (page) => page.locator('[role=status][aria-live=polite].fixed');
const sent = (page, method, path) => page.waitForResponse((r) => r.request().method() === method && path.test(r.url()));
const rowOf = (page, title) => page.locator('[role=row][data-row]').filter({ hasText: title });
const current = (page) => page.locator('[role=row][data-row][aria-current=true]');
const panelTitle = (page) => page.getByRole('textbox', { name: 'Task title' });

// Tạo việc ở cuối section To do của dự án 1 bằng ô Add task, chờ máy chủ lưu
async function addTasks(page, titles) {
    await page.goto('/projects/1');
    for (const title of titles) {
        await page.getByRole('button', { name: 'Add task to To do' }).first().click();
        const name = page.getByRole('textbox', { name: 'Task name' }).locator('visible=true');
        await name.fill(title);
        const created = sent(page, 'POST', /\/tasks$/);
        await name.press('Enter');
        expect((await created).ok()).toBeTruthy();
        await name.press('Escape');
    }
    await page.reload();
}

// Bấm vào chỗ trống của hàng (không phải tên, nút, ô) để chọn hàng; panel mở theo, Esc đóng nhưng giữ hàng đang chọn
async function selectRow(page, title) {
    await rowOf(page, title).click({ position: { x: 235, y: 18 } });
    await expect(panelTitle(page)).toHaveValue(title);
    await page.keyboard.press('Escape');
    await expect(panelTitle(page)).toHaveCount(0);
    await expect(rowOf(page, title)).toHaveAttribute('aria-current', 'true');
}

// Giữ Tab rồi bấm phím, như Asana
async function tabKey(page, key) {
    await page.keyboard.down('Tab');
    await page.keyboard.press(key);
    await page.keyboard.up('Tab');
}

test('con trỏ hàng: ↓ đi tiếp, Tab+Enter mở panel, ↓ làm panel chạy theo, Esc đóng mà giữ con trỏ', async ({ page }) => {
    const [a, b, c] = [uniq('kb a'), uniq('kb b'), uniq('kb c')];
    await addTasks(page, [a, b, c]);
    await selectRow(page, a);

    await page.keyboard.press('ArrowDown');
    await expect(rowOf(page, b)).toHaveAttribute('aria-current', 'true');
    await expect(current(page)).toHaveCount(1);

    await tabKey(page, 'Enter');
    await expect(panelTitle(page)).toHaveValue(b);

    // Tab+Enter trả focus về trang (Tab đã chuyển ô), nên ↓ đi hàng và panel chạy theo
    await page.keyboard.press('ArrowDown');
    await expect(panelTitle(page)).toHaveValue(c);
    await expect(rowOf(page, c)).toHaveAttribute('aria-current', 'true');

    await page.keyboard.press('Escape');
    await expect(panelTitle(page)).toHaveCount(0);
    await expect(rowOf(page, c)).toHaveAttribute('aria-current', 'true');
});

test('Enter sửa tên hàng, Enter trong ô tên mở ô việc mới ngay dưới, tải lại việc mới đứng liền dưới', async ({ page }) => {
    const [a, b] = [uniq('kb en a'), uniq('kb en b')];
    const made = uniq('kb en new');
    await addTasks(page, [a, b]);
    await selectRow(page, a);

    await page.keyboard.press('Enter');
    const rename = rowOf(page, a).locator('input[data-title-input]');
    await expect(rename).toBeVisible();
    await expect(rename).toHaveValue(a);

    await page.keyboard.press('Enter');
    const add = page.locator('[data-add-at]').locator('visible=true');
    await expect(add).toBeVisible();
    await add.fill(made);
    const created = sent(page, 'POST', /\/tasks$/);
    const placed = sent(page, 'PATCH', /\/tasks\/\d+$/); // chỗ đứng (position) gửi riêng ngay sau khi tạo
    await page.keyboard.press('Enter');
    expect((await created).ok()).toBeTruthy();
    expect((await placed).ok()).toBeTruthy();
    await page.keyboard.press('Escape');

    await page.reload();
    const rows = page.locator('[role=row][data-row]');
    const i = await rows.evaluateAll((els, t) => els.findIndex((el) => el.textContent.includes(t)), a);
    expect(i).toBeGreaterThanOrEqual(0);
    await expect(rows.nth(i + 1)).toContainText(made);
    await expect(rows.nth(i + 2)).toContainText(b);
});

test('Ctrl+↓ ở việc cuối section sang đầu section kế, có toast Undo; Undo đưa về', async ({ page }) => {
    const title = uniq('kb move');
    await addTasks(page, [title]);
    const sections = page.locator('section[role=rowgroup]');
    const second = await sections.nth(1).getAttribute('aria-label');
    const inSecond = () => page.locator(`section[role=rowgroup][aria-label="${second}"]`);
    await expect(sections.nth(0).locator('[role=row][data-row]').last()).toContainText(title);
    await selectRow(page, title);

    const moved = sent(page, 'PATCH', /\/tasks\/\d+$/);
    await page.keyboard.press('Control+ArrowDown');
    expect((await moved).ok()).toBeTruthy();
    await expect(toast(page)).toContainText('moved to ' + second);
    await expect(inSecond().locator('[role=row][data-row]').first()).toContainText(title);

    // Undo: về cuối section cũ (undoable gửi lại giá trị cũ bằng PATCH)
    const undone = sent(page, 'PATCH', /\/tasks\/\d+$/);
    await toast(page).getByRole('button', { name: /Undo/ }).click();
    expect((await undone).ok()).toBeTruthy();
    await expect(toast(page)).toContainText('Undone');
    await expect(sections.nth(0).locator('[role=row][data-row]').last()).toContainText(title);

    // làm lại rồi tải lại: vẫn ở đầu section kế
    const again = sent(page, 'PATCH', /\/tasks\/\d+$/);
    await page.keyboard.press('Control+ArrowDown');
    expect((await again).ok()).toBeTruthy();
    await page.reload();
    await expect(inSecond().locator('[role=row][data-row]').first()).toContainText(title);
});

test('Tab+N mở ô section mới ngay sau section của hàng đang chọn; tải lại section đứng đúng chỗ', async ({ page }) => {
    const title = uniq('kb sec t');
    const section = uniq('E2E kb sec');
    await addTasks(page, [title]);
    await selectRow(page, title);

    await tabKey(page, 'n');
    const input = page.getByRole('textbox', { name: 'New section name' }).locator('visible=true');
    await expect(input).toBeFocused();
    await input.fill(section);
    const created = page.waitForResponse((r) => r.request().method() !== 'GET' && /\/fields\/\d+\/options/.test(r.url()));
    await page.keyboard.press('Enter');
    expect((await created).ok()).toBeTruthy();

    await page.reload();
    const sections = page.locator('section[role=rowgroup]');
    await expect(sections.nth(0).locator('[role=row][data-row]').filter({ hasText: title })).toHaveCount(1);
    await expect(sections.nth(1)).toHaveAttribute('aria-label', section);

    // dọn: xóa section vừa tạo
    await sections.nth(1).getByRole('button', { name: 'More section actions' }).click({ force: true });
    await page.getByRole('menuitem', { name: 'Delete section' }).click();
    const dialog = page.getByRole('dialog');
    if (await dialog.count()) await dialog.getByRole('button', { name: /Delete/ }).click();
    await expect(page.locator(`section[role=rowgroup][aria-label="${section}"]`)).toHaveCount(0);
});

test('Inbox: J chọn dòng đầu, E archive, D sang tab Archive, J rồi U đưa về', async ({ page, browser }) => {
    const title = uniq('E2E kb inbox');
    await page.goto('/projects/1');
    await page.getByRole('button', { name: 'Add task to To do' }).first().click();
    const name = page.getByRole('textbox', { name: 'Task name' }).locator('visible=true');
    await name.fill(title);
    const created = sent(page, 'POST', /\/tasks$/);
    await name.press('Enter');
    expect((await created).ok()).toBeTruthy();
    const row = rowOf(page, title);
    await row.getByRole('button', { name: 'Assignee' }).click();
    const assigned = sent(page, 'PATCH', /\/tasks\/\d+$/);
    await page.getByRole('option', { name: /Quan Tran/ }).click();
    expect((await assigned).ok()).toBeTruthy();

    const ctx = await browser.newContext({ storageState: authFile('editor') });
    try {
        const ep = await ctx.newPage();
        await ep.goto('/inbox');
        const item = ep.getByRole('list', { name: 'Notifications' }).getByRole('listitem').filter({ hasText: title });
        await expect(item).toHaveCount(1);

        await ep.keyboard.press('j');
        await expect(ep.locator('[role=listitem][aria-current=true]')).toHaveCount(1);
        await expect(ep.locator('[role=listitem][aria-current=true]').first()).toContainText(title); // mới nhất đứng đầu

        const archived = sent(ep, 'PATCH', /\/inbox\/notifications\/\d+$/);
        await ep.keyboard.press('e');
        expect((await archived).ok()).toBeTruthy();
        await expect(item).toHaveCount(0);

        await ep.keyboard.press('d');
        await expect(ep.getByRole('tab', { name: 'Archive' })).toHaveAttribute('aria-selected', 'true');
        await expect(item).toHaveCount(1);

        await ep.keyboard.press('j');
        await expect(item).toHaveAttribute('aria-current', 'true');
        const back = sent(ep, 'PATCH', /\/inbox\/notifications\/\d+$/);
        await ep.keyboard.press('u');
        expect((await back).ok()).toBeTruthy();
        await expect(item).toHaveCount(0);

        await ep.keyboard.press('a');
        await expect(ep.getByRole('tab', { name: 'Activity' })).toHaveAttribute('aria-selected', 'true');
        await expect(item).toHaveCount(1);
    } finally {
        await ctx.close();
    }
});
