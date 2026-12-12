import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

// Ghi giờ (UC07.01, BR07.01) và khối Time của Dashboard (UC08.01, BR08.01). Dự án 1 của seeder: owner, editor, viewer.
test.use({ storageState: authFile('owner') });

const sent = (page, method, path) => page.waitForResponse((r) => r.request().method() === method && path.test(r.url()));
const axe = async (page, part) => {
    const { violations } = await new AxeBuilder({ page }).include(part).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    expect(violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(' | ')}`)).toEqual([]);
};

async function setTracking(page, on) {
    await page.getByRole('button', { name: 'Project actions' }).click();
    await page.getByRole('menuitem', { name: 'Edit project settings' }).click();
    await page.getByRole('button', { name: 'Time & budget' }).click();
    const sw = page.getByRole('switch', { name: 'Time tracking' });
    if ((await sw.isChecked()) !== on) {
        const saved = sent(page, 'PATCH', /\/projects\/1$/);
        await sw.setChecked(on);
        expect((await saved).ok()).toBeTruthy();
    }
    await page.getByRole('button', { name: 'Close', exact: true }).locator('visible=true').click();
}

test('nhân viên ghi, sửa, xóa, Undo giờ; sếp thấy ở List và Dashboard; viewer chỉ xem; tắt thì khối biến mất', async ({ page, browser }) => {
    test.setTimeout(180_000); // chạy cả bộ trên máy chậm (CI) mất gần 90 giây, 90 giây từng làm hết giờ ở bước cuối
    const title = uniq('E2E ghi giờ');
    await page.goto('/projects/1');
    await setTracking(page, true);
    await page.getByRole('button', { name: 'Add task to To do' }).click();
    const name = page.getByRole('textbox', { name: 'Task name' });
    await name.fill(title);
    const created = sent(page, 'POST', /\/tasks$/);
    await name.press('Enter');
    expect((await created).ok()).toBeTruthy();

    const editor = await browser.newContext({ storageState: authFile('editor') });
    const viewer = await browser.newContext({ storageState: authFile('viewer') });
    try {
        const ep = await editor.newPage();
        await ep.goto('/projects/1');
        const row = ep.getByRole('row').filter({ hasText: title });
        const cell = row.getByRole('button', { name: 'Actual time' });
        const dialog = ep.getByRole('dialog', { name: 'Actual time' });
        await cell.click(); // chưa có lần ghi: mở thẳng form Add time (như Asana)
        await dialog.getByLabel('Time spent, for example 1h 30m').fill('1h 30m');
        const logged = sent(ep, 'POST', /\/tasks\/\d+\/time$/);
        await dialog.getByRole('button', { name: 'Add time' }).click();
        expect((await logged).status()).toBe(201);
        await expect(dialog).toBeHidden(); // thêm xong popup đóng
        await expect(cell).toContainText('1h 30m');
        await cell.click();
        await expect(dialog.getByRole('button', { name: 'Start timer' })).toBeVisible();
        await ep.mouse.move(0, 0); // bỏ rê chuột, nút hết chuyển màu
        await ep.waitForTimeout(300);
        await axe(ep, '[role=dialog][aria-label="Actual time"]');

        await dialog.getByRole('button', { name: /^Edit 1h 30m/ }).click();
        await dialog.getByLabel('Time spent, for example 1h 30m').fill('2h');
        const edited = sent(ep, 'PATCH', /\/time\/\d+$/);
        await dialog.getByRole('button', { name: 'Save' }).click();
        expect((await edited).ok()).toBeTruthy();
        await expect(dialog).toBeHidden(); // sửa xong popup đóng
        await expect(cell).toContainText('2h 00m');

        await cell.click();
        const deleted = sent(ep, 'DELETE', /\/time\/\d+$/);
        await dialog.getByRole('button', { name: /^Delete 2h 00m/ }).click();
        expect((await deleted).ok()).toBeTruthy();
        await expect(cell).not.toContainText('2h');
        const undone = sent(ep, 'POST', /\/undo\/[\w-]+$/);
        await ep.locator('[role=status][aria-live=polite].fixed').getByRole('button', { name: /Undo/ }).click();
        expect((await undone).ok()).toBeTruthy();
        await ep.reload();
        await expect(cell).toContainText('2h 00m');

        // Đồng hồ (BR07.02): ▷ ở ô, thẻ dưới góc phải, dừng dưới 1 phút thì không lưu
        await row.hover();
        const started = sent(ep, 'POST', /\/tasks\/\d+\/timer$/);
        await row.getByRole('button', { name: 'Start timer for ' + title }).click();
        expect((await started).ok()).toBeTruthy();
        await expect(ep.getByRole('button', { name: /^Timer:/ })).toContainText(title);
        const stopped = sent(ep, 'DELETE', /\/timer\?task=\d+$/);
        await ep.getByRole('button', { name: 'Stop timer', exact: true }).click();
        expect((await stopped).ok()).toBeTruthy();
        await expect(ep.getByText('Less than a minute, so no time was recorded')).toBeVisible();
        await expect(ep.getByRole('button', { name: /^Timer:/ })).toBeHidden();

        // Viewer thấy giờ, không có ô ghi, nút sửa
        const vp = await viewer.newPage();
        await vp.goto('/projects/1');
        await vp.getByRole('row').filter({ hasText: title }).getByRole('button', { name: 'Actual time' }).click();
        const seen = vp.getByRole('dialog', { name: 'Actual time' });
        await expect(seen.getByTitle('Quan Tran')).toBeVisible();
        await expect(seen.getByRole('button', { name: /Add time|Start timer/ })).toHaveCount(0);
        await expect(seen.getByRole('button', { name: /^(Edit|Delete)/ })).toHaveCount(0);
    } finally {
        await editor.close();
        await viewer.close();
    }

    await page.goto('/projects/1?view=dashboard');
    const time = page.getByRole('region', { name: 'Time by member' });
    await expect(time.getByRole('row').filter({ hasText: 'Quan Tran' })).toContainText('2h');
    await expect(page.getByRole('region', { name: 'Hours per week' }).locator('.dash-grow').last()).toBeVisible();
    await time.getByRole('button', { name: 'This week' }).click();
    await expect(time.getByRole('columnheader', { name: 'Estimated', exact: true })).toBeHidden();
    await expect(time.getByRole('row').filter({ hasText: 'Quan Tran' })).toContainText('2h');
    await axe(page, 'main');

    await setTracking(page, false);
    await expect(time).toBeHidden(); // không cần tải lại trang
    await expect(page.getByRole('heading', { name: 'Contribution' })).toBeVisible();
});

test('bốn số của Dashboard mở đúng danh sách; 375px không cuộn ngang', async ({ page }) => {
    await page.goto('/projects/1?view=dashboard');
    for (const [label, heading] of [['Progress', 'Completed tasks'], ['Incomplete', 'Incomplete tasks'], ['Overdue', 'Overdue tasks'], ['Due in 7 days', 'Due in 7 days']]) {
        const card = page.getByRole('button', { name: new RegExp('^' + label + '.*Show these tasks$', 's') });
        await card.click();
        await expect(page.getByRole('heading', { name: heading })).toBeVisible();
        await page.locator('button.btn-sm', { hasText: 'Dashboard' }).click();
        await expect(card).toBeVisible();
    }
    await page.setViewportSize({ width: 375, height: 800 });
    await expect.poll(() => page.locator('main').evaluate((m) => Math.max(0, ...[...m.querySelectorAll('section')].map((s) => s.getBoundingClientRect().right)))).toBeLessThanOrEqual(375);
});
