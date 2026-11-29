import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

// Timesheets (UC70, BR108). Dự án 1 của seeder: owner, editor. Dùng tuần trước để cả bảy ngày đều gõ được.
test.use({ storageState: authFile('owner') });

const sent = (page, method, path) => page.waitForResponse((r) => r.request().method() === method && path.test(r.url()));
const axe = async (page) => {
    await page.mouse.move(0, 0);
    await page.waitForTimeout(300); // nút hết chuyển màu
    const { violations } = await new AxeBuilder({ page }).include('main').withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    expect(violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(' | ')}`)).toEqual([]);
};

test('nhân viên nhập lưới, nộp, khóa, thu hồi; sếp xem, sửa sau khi nộp; 375px không tràn trang', async ({ page, browser }) => {
    test.setTimeout(120_000);
    const title = uniq('E2E timesheet');
    await page.goto('/projects/1');
    await page.getByRole('button', { name: 'Project actions' }).click();
    await page.getByRole('menuitem', { name: 'Edit project settings' }).click();
    await page.getByRole('button', { name: 'Time & budget' }).click();
    const tracking = page.getByRole('switch', { name: 'Time tracking' });
    if (!(await tracking.isChecked())) {
        const on = sent(page, 'PATCH', /\/projects\/1$/);
        await tracking.setChecked(true);
        expect((await on).ok()).toBeTruthy();
    }
    await page.getByRole('button', { name: 'Close', exact: true }).locator('visible=true').click();
    await page.getByRole('button', { name: 'Add task to To do' }).click();
    const created = sent(page, 'POST', /\/tasks$/);
    await page.getByRole('textbox', { name: 'Task name' }).fill(title);
    await page.getByRole('textbox', { name: 'Task name' }).press('Enter');
    expect((await created).ok()).toBeTruthy();

    const editor = await browser.newContext({ storageState: authFile('editor') });
    try {
        const ep = await editor.newPage();
        await ep.goto('/my-tasks');
        await ep.getByRole('complementary', { name: 'Primary' }).getByRole('link', { name: 'Timesheets' }).click();
        await ep.getByRole('button', { name: 'Previous week' }).click();
        await expect(ep.getByText('Draft', { exact: true })).toBeVisible();

        // thêm việc ngoài danh sách sẵn, gõ giờ hai ngày; chữ sai thì báo và ô về như cũ
        await ep.locator('main').getByRole('button', { name: 'Add task' }).click();
        await ep.getByRole('searchbox', { name: 'Find a task' }).fill(title);
        await ep.getByRole('dialog', { name: 'Add a task to this week' }).getByRole('button', { name: title }).click();
        const cell = (p, day) => p.getByRole('textbox', { name: new RegExp(`^${title}, ${day} `) });
        await expect(cell(ep, 'Mon')).toBeFocused();
        const logged = sent(ep, 'POST', /\/tasks\/\d+\/time$/);
        await cell(ep, 'Mon').fill('90');
        await cell(ep, 'Mon').press('Tab');
        expect((await logged).status()).toBe(201);
        await expect(cell(ep, 'Mon')).toHaveValue('1h 30m');
        await cell(ep, 'Tue').fill('nope');
        await cell(ep, 'Tue').press('Enter');
        await expect(cell(ep, 'Tue')).toHaveValue('');
        const more = sent(ep, 'POST', /\/tasks\/\d+\/time$/);
        await cell(ep, 'Tue').fill('2h');
        await cell(ep, 'Tue').press('Enter');
        expect((await more).status()).toBe(201);
        const row = (p) => p.getByRole('row').filter({ hasText: title });
        await expect(row(ep).locator('td').last()).toHaveText('3h 30m');

        // xóa trắng rồi Undo
        const gone = sent(ep, 'DELETE', /\/time\/\d+$/);
        await cell(ep, 'Tue').fill('');
        await cell(ep, 'Tue').press('Enter');
        expect((await gone).ok()).toBeTruthy();
        await expect(row(ep).locator('td').last()).toHaveText('1h 30m');
        await ep.locator('[role=status][aria-live=polite].fixed').getByRole('button', { name: /Undo/ }).click();
        await expect(row(ep).locator('td').last()).toHaveText('3h 30m');
        await axe(ep);

        // nộp thì lưới và popup Actual time của List đều khóa
        await cell(ep, 'Wed').fill('30m'); // đang gõ mà bấm Submit: ô được lưu trước
        const submitted = sent(ep, 'POST', /\/timesheets\/[\d-]+$/);
        await ep.getByRole('button', { name: 'Submit', exact: true }).click();
        expect((await submitted).ok()).toBeTruthy();
        await expect(ep.getByText('This week is locked.')).toBeVisible();
        await expect(row(ep).getByRole('textbox')).toHaveCount(0);
        await expect(row(ep).locator('td').last()).toHaveText('4h');
        await axe(ep);
        const url = ep.url();
        await ep.goto('/projects/1');
        await ep.getByRole('row').filter({ hasText: title }).getByRole('button', { name: 'Actual time' }).click();
        const list = ep.getByRole('dialog', { name: 'Actual time' });
        await expect(list.getByRole('list', { name: 'Recorded time' }).getByRole('listitem')).toHaveCount(3);
        await expect(list.getByRole('button', { name: /^Edit/ })).toHaveCount(0);

        // sếp: cột Timesheet của Dashboard mở tuần của nhân viên, sửa được giờ dù đã nộp
        await page.goto('/projects/1?view=dashboard');
        await page.getByRole('link', { name: /timesheet of Quan Tran/ }).click();
        await expect(page).toHaveURL(/\/timesheets\?week=[\d-]+&user=\d+/);
        const week = new URL(url).searchParams.get('week');
        await page.goto(page.url().replace(/week=[\d-]+/, `week=${week}`));
        await expect(page.getByText('Submitted', { exact: true })).toBeVisible();
        const edited = sent(page, 'PATCH', /\/time\/\d+$/);
        await cell(page, 'Mon').fill('1h');
        await cell(page, 'Mon').press('Enter');
        expect((await edited).ok()).toBeTruthy();
        await expect(row(page).locator('td').last()).toHaveText('3h 30m');
        await expect(page.getByRole('button', { name: 'Recall' })).toBeHidden();

        // Time review: thẻ từng người ở dự án mình làm chủ, View timesheet về tuần của người đó
        await page.getByRole('tab', { name: 'Time review' }).click();
        const card = page.getByRole('region', { name: 'Timesheet of Quan Tran' });
        await expect(card.getByText('Submitted', { exact: true })).toBeVisible();
        await expect(card.locator('tfoot td').last()).toHaveText(/\d/);
        await axe(page);
        await card.getByRole('button', { name: 'View timesheet' }).click();
        await expect(page.getByRole('button', { name: 'Back to my timesheet' })).toBeVisible();

        // thu hồi thì sửa lại được; màn hình hẹp chỉ cuộn trong bảng
        await ep.goto(url);
        await ep.getByRole('button', { name: 'Recall' }).click();
        await expect(cell(ep, 'Mon')).toHaveValue('1h');
        await ep.setViewportSize({ width: 375, height: 800 });
        await expect.poll(() => ep.locator('main').evaluate((m) => m.scrollWidth - m.clientWidth)).toBe(0);
        await axe(ep);
    } finally {
        await editor.close();
    }
});
