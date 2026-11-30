import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

// Timesheets (UC07.04, BR07.05). Dự án 1 của seeder: owner, editor. Dùng tuần trước để cả bảy ngày đều ghi được.
const PROJECT = 'IS207 Course project';
test.use({ storageState: authFile('owner') });

const sent = (page, method, path) => page.waitForResponse((r) => r.request().method() === method && path.test(r.url()));
const axe = async (page) => {
    await page.mouse.move(0, 0);
    await page.waitForTimeout(300); // nút hết chuyển màu
    const { violations } = await new AxeBuilder({ page }).include('main').withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    expect(violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(' | ')}`)).toEqual([]);
};

test('nhân viên thêm dòng, ghi giờ, nộp, thu hồi; sếp duyệt, thu hồi duyệt, từ chối; 375px không tràn trang', async ({ page, browser }) => {
    test.setTimeout(150_000);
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

    const cell = (p, day, row = title) => p.getByRole('button', { name: new RegExp(`, ${row}, ${day}, `) });
    const pop = (p) => p.getByRole('dialog', { name: 'Time entries' });
    const len = (p) => pop(p).getByLabel('Time spent, for example 1h 30m');
    const row = (p) => p.getByRole('row').filter({ hasText: title });
    const total = (p) => row(p).locator('td').last();
    const log = async (p, day, text, where = title) => {
        await cell(p, day, where).click();
        await len(p).fill(text);
        const saved = sent(p, 'POST', /\/(tasks|projects)\/\d+\/time$/);
        await pop(p).getByRole('button', { name: 'Add time' }).click();
        expect((await saved).status()).toBe(201);
        await expect(pop(p)).toHaveCount(0); // thêm xong popup đóng
    };

    const editor = await browser.newContext({ storageState: authFile('editor') });
    try {
        const ep = await editor.newPage();
        const main = ep.locator('main');
        await ep.goto('/my-tasks');
        await ep.getByRole('complementary', { name: 'Primary' }).getByRole('link', { name: 'Timesheets' }).click();
        await ep.getByRole('button', { name: 'Previous week' }).click();

        // Clear timesheet bỏ mọi dòng; + Add project, rồi + Add task của nhóm đó
        const cleared = sent(ep, 'POST', /\/timesheets\/[\d-]+\/clear$/);
        await ep.getByRole('button', { name: 'More options' }).click();
        await ep.getByRole('menuitem', { name: 'Clear timesheet' }).click();
        expect((await cleared).ok()).toBeTruthy();
        await expect(ep.getByText('No time this week')).toBeVisible();
        await main.getByRole('button', { name: 'Add project' }).click();
        const added = sent(ep, 'POST', /\/timesheets\/[\d-]+\/rows$/);
        await ep.getByRole('dialog', { name: 'Add a project to this week' }).getByRole('button', { name: PROJECT }).click();
        expect((await added).ok()).toBeTruthy();
        await main.getByRole('button', { name: 'Add task' }).click();
        await ep.getByRole('searchbox', { name: 'Find a task' }).fill(title);
        await ep.getByRole('dialog', { name: `Add a task of ${PROJECT}` }).getByRole('button', { name: title }).click();
        await expect(row(ep)).toBeVisible();

        // ô trống mở thẳng form: Billing, Description; chữ sai thì báo và popup còn mở
        await cell(ep, 'Mon').click();
        await expect(len(ep)).toBeFocused();
        await len(ep).fill('nope');
        await pop(ep).getByRole('button', { name: 'Add time' }).click();
        await expect(ep.getByText('Type a time between 1m and 24h')).toBeVisible();
        await len(ep).fill('90');
        await pop(ep).getByLabel('Billing').selectOption('Billable');
        await pop(ep).getByLabel('Description').fill('First draft');
        const logged = sent(ep, 'POST', /\/tasks\/\d+\/time$/);
        await pop(ep).getByRole('button', { name: 'Add time' }).click();
        expect((await logged).status()).toBe(201);
        await expect(cell(ep, 'Mon')).toHaveText('1h 30m');
        await log(ep, 'Tue', '2h');
        await expect(total(ep)).toHaveText('3h 30m');
        await expect(row(ep).locator('td').nth(-2)).toHaveText('1h 30m'); // Billable time
        await log(ep, 'Wed', '30m', 'General work on project');
        await expect(ep.locator('main tfoot td').last()).toHaveText('4h 00m');

        // ô có giờ mở danh sách lần ghi: sửa, xóa rồi Undo
        await cell(ep, 'Mon').click();
        await expect(pop(ep).getByText('First draft')).toBeVisible();
        await expect(pop(ep).getByText('Billable', { exact: true })).toBeVisible();
        await pop(ep).getByRole('button', { name: 'Edit 1h 30m' }).click();
        await len(ep).fill('1h');
        const edited = sent(ep, 'PATCH', /\/time\/\d+$/);
        await pop(ep).getByRole('button', { name: 'Save changes' }).click();
        expect((await edited).ok()).toBeTruthy();
        await expect(total(ep)).toHaveText('3h 00m');
        await cell(ep, 'Tue').click();
        const gone = sent(ep, 'DELETE', /\/time\/\d+$/);
        await pop(ep).getByRole('button', { name: 'Delete 2h 00m' }).click();
        expect((await gone).ok()).toBeTruthy();
        await expect(total(ep)).toHaveText('1h 00m');
        await ep.locator('[role=status][aria-live=polite].fixed').getByRole('button', { name: /Undo/ }).click();
        await expect(total(ep)).toHaveText('3h 00m');
        await axe(ep);

        // Copy tasks: tuần này lấy dòng của tuần trước
        await ep.getByRole('button', { name: 'Next week' }).click();
        await expect(row(ep)).toHaveCount(0);
        await main.getByRole('button', { name: 'Add project' }).click();
        await ep.getByRole('button', { name: 'Copy tasks' }).click();
        await expect(row(ep)).toBeVisible();

        // tuần sau: ngày tương lai cũng ghi được; kéo từ trong popup ra ngoài không đóng popup
        await ep.getByRole('button', { name: 'Next week' }).click();
        await main.getByRole('button', { name: 'Add project' }).click();
        await ep.getByRole('button', { name: 'Copy tasks' }).click();
        await cell(ep, 'Fri').click();
        await len(ep).fill('1h');
        const box = await pop(ep).boundingBox();
        await ep.mouse.move(box.x + 100, box.y + box.height - 4);
        await ep.mouse.down();
        await ep.mouse.move(box.x - 60, box.y + 40, { steps: 4 });
        await ep.mouse.up();
        await expect(pop(ep)).toBeVisible();
        const early = sent(ep, 'POST', /\/tasks\/\d+\/time$/);
        await pop(ep).getByRole('button', { name: 'Add time' }).click();
        expect((await early).status()).toBe(201);
        await expect(cell(ep, 'Fri')).toHaveText('1h 00m');

        // tên việc mở panel ngay tại Timesheets
        const at = ep.url();
        await row(ep).getByRole('link', { name: title, exact: true }).click();
        await expect(ep.getByRole('complementary', { name: 'Task details' })).toBeVisible();
        expect(ep.url()).toBe(at);
        await ep.keyboard.press('Escape');
        await ep.getByRole('button', { name: 'Previous week' }).click();
        await ep.getByRole('button', { name: 'Previous week' }).click();

        // nộp kèm ghi chú: lưới và popup Actual time của List đều khóa
        await ep.getByRole('button', { name: 'Submit', exact: true }).click();
        const form = ep.getByRole('dialog', { name: 'Submit timesheet' });
        await expect(form).toContainText('3h 30m'); // Total time
        await form.getByLabel('Note (optional)').fill('All done');
        const submitted = sent(ep, 'POST', /\/timesheets\/[\d-]+$/);
        await form.getByRole('button', { name: 'Submit', exact: true }).click();
        expect((await submitted).ok()).toBeTruthy();
        await expect(ep.getByText('In review', { exact: true })).toBeVisible();
        await expect(ep.getByText('Recall the submission to change your time.')).toBeVisible();
        await expect(ep.getByText('Note: All done')).toBeVisible();
        await expect(main.getByRole('button', { name: /^Add (project|task)$/ })).toHaveCount(0);
        await expect(cell(ep, 'Thu')).toBeDisabled();
        await cell(ep, 'Mon').click();
        await expect(pop(ep).getByRole('button', { name: /^(Edit|Delete|Add time)/ })).toHaveCount(0);
        await ep.keyboard.press('Escape');
        await axe(ep);
        const url = ep.url();
        await ep.goto('/projects/1');
        await ep.getByRole('row').filter({ hasText: title }).getByRole('button', { name: 'Actual time' }).click();
        const list = ep.getByRole('dialog', { name: 'Actual time' });
        await expect(list.getByRole('list', { name: 'Recorded time' }).getByRole('listitem')).toHaveCount(3);
        await expect(list.getByRole('button', { name: /^Edit/ })).toHaveCount(1); // chỉ lần ghi ở tuần chưa nộp

        // sếp: cột Timesheet của Dashboard mở tuần của nhân viên, sửa được giờ khi đang In review
        await page.goto('/projects/1?view=dashboard');
        await page.getByRole('link', { name: /timesheet of Quan Tran/ }).click();
        await expect(page).toHaveURL(/\/timesheets\?week=[\d-]+&user=\d+/);
        const week = new URL(url).searchParams.get('week');
        await page.goto(page.url().replace(/week=[\d-]+/, `week=${week}`));
        await expect(page.getByRole('button', { name: 'To review' })).toBeVisible();
        await cell(page, 'Mon').click();
        await pop(page).getByRole('button', { name: 'Edit 1h 00m' }).click();
        await len(page).fill('45m');
        const fixed = sent(page, 'PATCH', /\/time\/\d+$/);
        await pop(page).getByRole('button', { name: 'Save changes' }).click();
        expect((await fixed).ok()).toBeTruthy();
        await expect(total(page)).toHaveText('2h 45m');
        await expect(page.getByRole('button', { name: 'Recall submission' })).toHaveCount(0);

        // Time review: thẻ từng người, duyệt thì không ai sửa được
        const card = page.getByRole('region', { name: 'Timesheet of Quan Tran' });
        const decide = async (from, action, note) => {
            await card.getByRole('button', { name: from }).click();
            await card.getByRole('menuitem', { name: action }).click();
            if (note) {
                await card.getByLabel('Note (optional)').fill(note);
                await card.getByRole('button', { name: 'Reject', exact: true }).click();
            }
        };
        await page.getByRole('tab', { name: 'Time review' }).click();
        await expect(card.getByText('Note from Quan Tran: All done')).toBeVisible();
        await expect(card.locator('tfoot td').last()).toHaveText('3h 15m');
        await axe(page);
        // Options như Asana: panel bên phải; Show weekends, thẻ mở sẵn, Sorts (trang con), Esc đóng
        await page.getByRole('button', { name: 'Options', exact: true }).click();
        const panel = page.getByRole('complementary', { name: 'Time review options' });
        await panel.getByLabel('Show weekends').check();
        await expect(card.getByRole('columnheader', { name: /^Sun/ })).toBeVisible();
        await panel.getByLabel('Show weekends').uncheck();
        await panel.getByLabel('Open timesheet cards by default').uncheck();
        await expect(card.locator('tfoot')).toBeHidden();
        await panel.getByLabel('Open timesheet cards by default').check();
        await axe(page);
        await panel.getByRole('button', { name: 'Sorts' }).click();
        await panel.getByRole('menuitemradio', { name: 'Total time' }).click();
        await page.keyboard.press('Escape');
        await expect(panel).toBeHidden();
        await expect(page.getByRole('button', { name: 'Sort: Total time' })).toBeVisible();
        await decide('To review', 'Approve');
        await expect(card.getByRole('button', { name: 'Approved' })).toBeVisible();
        await card.getByRole('button', { name: 'View timesheet' }).click();
        await expect(page.getByRole('button', { name: 'Back to my timesheet' })).toBeVisible();
        await cell(page, 'Mon').click();
        await expect(pop(page).getByRole('button', { name: /^(Edit|Delete)/ })).toHaveCount(0);
        await page.keyboard.press('Escape');
        await ep.goto(url);
        await expect(ep.getByText(/^Approved by .*No one can change this week/)).toBeVisible();
        await expect(ep.getByRole('button', { name: /^(Submit|Recall submission)$/ })).toHaveCount(0);
        await axe(ep);

        // Recall approval, rồi từ chối kèm lời: người nộp sửa được, nộp lại, thu hồi; màn hình hẹp chỉ cuộn trong bảng
        await page.getByRole('tab', { name: 'Time review' }).click();
        await decide('Approved', 'Recall approval');
        await decide('To review', 'Reject…', 'Split the meeting time');
        await expect(card.getByRole('button', { name: 'Rejected' })).toBeVisible();
        await ep.goto(url);
        await expect(ep.getByText('Note: Split the meeting time')).toBeVisible();
        await log(ep, 'Thu', '15m');
        await expect(total(ep)).toHaveText('3h 00m');
        await axe(ep);
        await ep.getByRole('button', { name: 'Submit', exact: true }).click();
        await form.getByRole('button', { name: 'Submit', exact: true }).click();
        const recalled = sent(ep, 'DELETE', /\/timesheets\/[\d-]+$/);
        await ep.getByRole('button', { name: 'Recall submission' }).click();
        expect((await recalled).ok()).toBeTruthy();
        await expect(ep.getByRole('button', { name: 'Submit', exact: true })).toBeVisible();
        await ep.setViewportSize({ width: 375, height: 800 });
        await expect.poll(() => ep.locator('main').evaluate((m) => m.scrollWidth - m.clientWidth)).toBe(0);
        await axe(ep);
    } finally {
        await editor.close();
    }
});
