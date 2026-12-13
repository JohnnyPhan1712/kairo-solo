import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

// Kế hoạch 2026-12-05: thanh chọn nhiều Selected tasks (chuẩn Asana), menu chuột phải Task trên 4 view (List, Board, Calendar, Gantt)
// kèm đa chọn & Create follow-up task, và menu chuột phải Dự án ở Sidebar Starred theo vai trò.
test.use({ storageState: authFile('owner') });
test.setTimeout(90_000);

const toast = (page) => page.locator('[role=status][aria-live=polite].fixed');
const sent = (page, method, path) => page.waitForResponse((r) => r.request().method() === method && path.test(r.url()));
const rowOf = (page, title) => page.locator('[role=row][data-row]').filter({ hasText: title });
const bar = (page) => page.getByRole('toolbar', { name: 'Selected tasks' });

async function addTasks(page, titles, url = '/projects/1') {
    await page.goto(url);
    for (const title of titles) {
        await page.getByRole('button', { name: 'Add task to To do' }).first().click();
        const name = page.getByRole('textbox', { name: 'Task name' }).locator('visible=true');
        await name.fill(title);
        const created = sent(page, 'POST', /\/tasks$/);
        await name.press('Enter');
        expect((await created).ok()).toBeTruthy();
        await name.press('Escape');
    }
}

async function ctrlSelect(page, titles) {
    for (const title of titles) {
        await rowOf(page, title).click({ modifiers: ['Control'], position: { x: 240, y: 18 } });
    }
}

test('Selected tasks: thứ tự nút Asana, Move group, Edit fields + SUM + tạo option, Add collaborators, Mark complete/incomplete, Convert to, Create dependency', async ({ page }) => {
    const [t1, t2, parentTitle] = [uniq('bulk A'), uniq('bulk B'), uniq('bulk parent')];
    const optName = uniq('Urgent');
    await addTasks(page, [parentTitle, t1, t2]);

    // Bật tạm cột Story points (bản nháp, không bấm Save view) để kiểm tra SUM cột số trên thanh nổi
    await page.getByRole('button', { name: 'Options', exact: true }).click();
    const opts = page.locator('#view-options');
    await opts.getByRole('button', { name: /Show\/hide columns/ }).click();
    await opts.getByRole('switch', { name: 'Show Story points' }).click();
    await page.keyboard.press('Escape');

    await ctrlSelect(page, [t1, t2]);
    await expect(bar(page)).toBeVisible();
    await expect(bar(page)).toContainText('2 tasks selected');

    // Thứ tự nút chuẩn Asana: Move group (⇅) < Move project < Assign < Due date < Delete < More actions
    const xs = [];
    for (const name of ['Move tasks between groups', 'Move to project', 'Assign', 'Set due date', 'Delete', 'More actions']) {
        const box = await bar(page).getByRole('button', { name }).boundingBox();
        expect(box, `nút ${name} phải hiển thị`).toBeTruthy();
        xs.push(box.x);
    }
    for (let i = 1; i < xs.length; i++) expect(xs[i]).toBeGreaterThan(xs[i - 1]);

    // 1. Move tasks between groups (Section To do -> In progress) + Undo
    await bar(page).getByRole('button', { name: 'Move tasks between groups' }).click();
    const movedIn = sent(page, 'PATCH', /\/tasks\/\d+$/);
    await bar(page).getByRole('menu', { name: 'Groups' }).getByRole('menuitem', { name: 'In progress' }).click();
    expect((await movedIn).ok()).toBeTruthy();
    await expect(page.locator('section[role=rowgroup][aria-label="In progress"]')).toContainText(t1);
    await expect(page.locator('section[role=rowgroup][aria-label="In progress"]')).toContainText(t2);
    const undoMove = sent(page, 'PATCH', /\/tasks\/\d+$/);
    await toast(page).getByRole('button', { name: /Undo/ }).click();
    expect((await undoMove).ok()).toBeTruthy();
    await expect(page.locator('section[role=rowgroup][aria-label="To do"]')).toContainText(t1);

    // 2. Edit fields: Story points (SUM trên thanh nổi) + Single-select tạo nhanh option + Undo
    await bar(page).getByRole('button', { name: 'More actions' }).click();
    await bar(page).getByRole('menuitem', { name: 'Edit fields' }).click();
    const ef = bar(page).getByRole('dialog', { name: 'Edit fields' });
    await expect(ef).toBeVisible();

    const ptsInput = ef.getByRole('textbox', { name: 'Edit Story points' });
    const patchPts = page.waitForResponse((r) => r.request().method() === 'PATCH' && /\/tasks\/\d+$/.test(r.url()) && (r.request().postData() || '').includes(':5'));
    await ptsInput.fill('5');
    await ptsInput.press('Enter');
    expect((await patchPts).ok()).toBeTruthy();
    await expect(bar(page)).toContainText('Story points (SUM): 10');

    // Tạo nhanh option mới trong Effort ngay trong Edit fields
    await ef.getByRole('button', { name: 'Edit Effort' }).click();
    const optAdd = ef.getByRole('textbox', { name: 'Add an option' });
    await optAdd.fill(optName);
    const addOptReq = sent(page, 'POST', /\/fields\/\d+\/options$/);
    await optAdd.press('Enter');
    expect((await addOptReq).ok()).toBeTruthy();
    await expect(ef.getByRole('button', { name: 'Edit Effort' })).toContainText(optName);
    await ef.getByRole('button', { name: 'Close Edit fields' }).click();
    await expect(ef).toBeHidden();

    // 3. Add collaborators (popover gọn neo trên thanh nổi)
    await bar(page).getByRole('button', { name: 'More actions' }).click();
    await bar(page).getByRole('menuitem', { name: 'Add collaborators' }).click();
    const col = bar(page).getByRole('dialog', { name: 'Add collaborators' });
    await expect(col).toBeVisible();
    const addCollabReq = sent(page, 'POST', /\/tasks\/\d+\/collaborators$/);
    await col.getByRole('option', { name: 'Quan Tran' }).click();
    expect((await addCollabReq).ok()).toBeTruthy();
    await expect(col.getByRole('button', { name: 'Remove Quan Tran' })).toBeVisible();
    await col.getByRole('button', { name: 'Close Collaborators' }).click();

    // 4. Mark complete -> tự đổi nhãn sang Mark incomplete -> mở lại
    await bar(page).getByRole('button', { name: 'More actions' }).click();
    const doneReq = sent(page, 'PATCH', /\/tasks\/\d+\/status$/);
    await bar(page).getByRole('menuitem', { name: 'Mark complete' }).click();
    expect((await doneReq).ok()).toBeTruthy();
    await bar(page).getByRole('button', { name: 'More actions' }).click();
    await expect(bar(page).getByRole('menuitem', { name: 'Mark incomplete' })).toBeVisible();
    const reopenReq = sent(page, 'PATCH', /\/tasks\/\d+\/status$/);
    await bar(page).getByRole('menuitem', { name: 'Mark incomplete' }).click();
    expect((await reopenReq).ok()).toBeTruthy();

    // 5. Create dependency ngay trên List (không chỉ Gantt)
    await bar(page).getByRole('button', { name: 'More actions' }).click();
    const depReq = sent(page, 'POST', /\/tasks\/\d+\/dependencies$/);
    await bar(page).getByRole('menuitem', { name: 'Create dependency' }).click();
    expect((await depReq).ok()).toBeTruthy();
    await expect(toast(page)).toContainText('1 dependency created');

    // 6. Convert to > Milestone -> Task -> Subtask (dùng hộp parentPicker chung lúc panel đóng) -> Undo
    await bar(page).getByRole('button', { name: 'More actions' }).click();
    await bar(page).getByRole('menuitem', { name: 'Convert to' }).hover();
    const msReq = sent(page, 'PATCH', /\/tasks\/\d+$/);
    await bar(page).getByRole('menuitem', { name: 'Milestone' }).click();
    expect((await msReq).ok()).toBeTruthy();
    await expect(toast(page)).toContainText('2 tasks converted to milestones');

    await bar(page).getByRole('button', { name: 'More actions' }).click();
    await bar(page).getByRole('menuitem', { name: 'Convert to' }).hover();
    const backTaskReq = sent(page, 'PATCH', /\/tasks\/\d+$/);
    await bar(page).getByRole('menuitem', { name: 'Task', exact: true }).click();
    expect((await backTaskReq).ok()).toBeTruthy();

    await bar(page).getByRole('button', { name: 'More actions' }).click();
    await bar(page).getByRole('menuitem', { name: 'Convert to' }).hover();
    await bar(page).getByRole('menuitem', { name: 'Subtask' }).click();
    const ppDlg = page.getByRole('dialog', { name: /Make 2 tasks subtasks/ });
    await expect(ppDlg).toBeVisible();
    await ppDlg.getByRole('combobox', { name: 'Find the parent task' }).fill(parentTitle);
    const parentReq = sent(page, 'PATCH', /\/tasks\/\d+\/parent$/);
    await ppDlg.getByRole('option', { name: new RegExp(parentTitle) }).first().click();
    expect((await parentReq).ok()).toBeTruthy();
    await expect(toast(page)).toContainText(`2 tasks are now subtasks of “${parentTitle}”`);

    const undoSub = sent(page, 'POST', /\/undo\/[^/]+$/);
    await toast(page).getByRole('button', { name: /Undo/ }).click();
    expect((await undoSub).ok()).toBeTruthy();
    await expect(rowOf(page, t1)).toBeVisible();
});

test('Edit fields tôn trọng Field access lock (Editor thấy ổ khóa, không sửa được)', async ({ page, browser }) => {
    await page.goto('/projects/1');
    const effortId = await page.evaluate(() => window.taskState.fields.find((f) => f.name === 'Effort')?.id);
    expect(effortId).toBeTruthy();
    const csrf = await page.locator('meta[name=csrf-token]').getAttribute('content');

    // Khóa field Effort chỉ Chủ dự án sửa được
    const lockRes = await page.request.put(`/fields/${effortId}/access`, {
        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        data: { edit_access: 'owner', editor_ids: [] },
    });
    expect(lockRes.ok()).toBeTruthy();

    const ectx = await browser.newContext({ storageState: authFile('editor') });
    try {
        const ep = await ectx.newPage();
        await ep.goto('/projects/1');
        const rows = ep.locator('[role=row][data-row]');
        await rows.nth(0).click({ modifiers: ['Control'], position: { x: 240, y: 18 } });
        await rows.nth(1).click({ modifiers: ['Control'], position: { x: 240, y: 18 } });
        await bar(ep).getByRole('button', { name: 'More actions' }).click();
        await bar(ep).getByRole('menuitem', { name: 'Edit fields' }).click();
        const ef = bar(ep).getByRole('dialog', { name: 'Edit fields' });
        await expect(ef).toBeVisible();
        await expect(ef).toContainText('Effort');
        // Bị khóa: không có nút Edit Effort, có nhãn khóa
        await expect(ef.getByRole('button', { name: 'Edit Effort' })).toHaveCount(0);
        await expect(ef.locator('[title*="project owner"]')).toHaveCount(1);
    } finally {
        await ectx.close();
        // Mở khóa lại để không ảnh hưởng bộ test khác
        await page.request.put(`/fields/${effortId}/access`, {
            headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            data: { edit_access: 'all', editor_ids: [] },
        });
    }
});

test('Menu chuột phải Task thống nhất 4 view (List, Board, Calendar, Gantt), đa chọn giữ nhóm, Create follow-up task & quyền Viewer', async ({ page, browser }) => {
    const [t1, t2, t3] = [uniq('ctx 1'), uniq('ctx 2'), uniq('ctx 3')];
    await addTasks(page, [t1, t2, t3]);

    // 1. Chuột phải 1 việc trên List -> đủ mục chuẩn Asana
    await rowOf(page, t1).click({ button: 'right', position: { x: 240, y: 18 } });
    const menu1 = page.getByRole('menu', { name: `Actions for ${t1}` });
    await expect(menu1).toBeVisible();
    for (const label of ['Duplicate task', 'Create follow-up task', 'Mark complete', 'Add subtask', 'Convert to', 'Open task details', 'Open in new tab', 'Copy task link', 'Delete task']) {
        await expect(menu1.getByRole('menuitem', { name: label })).toBeVisible();
    }

    // 2. Create follow-up task -> mở chính hộp + Create › Task điền sẵn tiêu đề + link mô tả
    await menu1.getByRole('menuitem', { name: 'Create follow-up task' }).click();
    const dlg = page.getByRole('dialog', { name: 'Create follow-up task' });
    await expect(dlg).toBeVisible();
    await expect(dlg.getByLabel('Title')).toHaveValue(`Follow up on "${t1}"`);
    await expect(dlg.getByLabel('Description')).toHaveValue(/\?task=\d+/);
    const fuReq = sent(page, 'POST', /\/tasks$/);
    await dlg.getByRole('button', { name: 'Create task' }).click();
    const fuRes = await fuReq;
    expect(fuRes.ok()).toBeTruthy();
    const fuBody = await fuRes.json();
    expect(fuBody.description).toContain('<a href=');
    await expect(dlg).toBeHidden();

    // 3. Đa chọn (t1, t2): chuột phải vào t1 (trong nhóm) giữ nhóm chọn & mở đúng 4 mục Asana
    await ctrlSelect(page, [t1, t2]);
    await expect(bar(page)).toContainText('2 tasks selected');
    await rowOf(page, t1).click({ button: 'right', position: { x: 240, y: 18 } });
    const multiMenu = page.getByRole('menu', { name: 'Actions for selected tasks' });
    await expect(multiMenu).toBeVisible();
    await expect(bar(page)).toContainText('2 tasks selected');
    for (const label of ['Mark complete', 'Convert to', 'Copy task links', 'Delete tasks']) {
        await expect(multiMenu.getByRole('menuitem', { name: label })).toBeVisible();
    }
    await expect(multiMenu.getByRole('menuitem', { name: 'Duplicate task' })).toHaveCount(0);

    // Chuột phải vào t3 (chưa chọn, bên trái menu đang mở ở x: 240) -> bỏ nhóm chọn và mở menu 1 việc của t3
    await rowOf(page, t3).click({ button: 'right', position: { x: 140, y: 18 } });
    await expect(bar(page)).toBeHidden();
    await expect(page.getByRole('menu', { name: `Actions for ${t3}` })).toBeVisible();
    await page.keyboard.press('Escape');

    // 4. Board: chuột phải thẻ mở menu 1 việc
    const viewsNav = page.getByRole('navigation', { name: 'Views' });
    const visTask = (title) => page.locator('[data-task-item]:visible').filter({ hasText: title }).first();
    await viewsNav.getByRole('button', { name: 'Board', exact: true }).click();
    const boardCard = visTask(t1);
    await expect(boardCard).toBeVisible();
    await boardCard.click({ button: 'right' });
    await expect(page.getByRole('menu', { name: `Actions for ${t1}` })).toBeVisible();
    await expect(page.getByRole('menu', { name: `Actions for ${t1}` }).getByRole('menuitem', { name: 'Add subtask' })).toBeVisible();
    await page.keyboard.press('Escape');

    // 5. Calendar: chuột phải việc có hạn & việc trong khay No date (ẩn Add subtask như Asana)
    await viewsNav.getByRole('button', { name: 'Calendar', exact: true }).click();
    const calItem = visTask('Review report chapter 2'); // hạn hôm nay: luôn nằm trong tuần đang xem, kể cả Chủ nhật
    await expect(calItem).toBeVisible();
    await calItem.click({ button: 'right' });
    const calMenu = page.getByRole('menu', { name: 'Actions for Review report chapter 2' });
    await expect(calMenu).toBeVisible();
    await expect(calMenu.getByRole('menuitem', { name: 'Create follow-up task' })).toBeVisible();
    await expect(calMenu.getByRole('menuitem', { name: 'Add subtask' })).toBeHidden();
    await page.keyboard.press('Escape');

    // Mở khay No date và chuột phải vào t1 (vừa tạo, chưa có hạn)
    await page.getByRole('button', { name: /No date/ }).click();
    const noDateItem = visTask(t1);
    await expect(noDateItem).toBeVisible();
    await noDateItem.click({ button: 'right' });
    await expect(page.getByRole('menu', { name: `Actions for ${t1}` })).toBeVisible();
    await page.keyboard.press('Escape');

    // 6. Gantt: chuột phải hàng/thanh việc có ngày mở menu chung kèm Clear dates
    await viewsNav.getByRole('button', { name: 'Gantt', exact: true }).click();
    const ganttItem = visTask('Implement Schedule view');
    await expect(ganttItem).toBeVisible();
    await ganttItem.click({ button: 'right' });
    const ganttMenu = page.getByRole('menu', { name: 'Actions for Implement Schedule view' });
    await expect(ganttMenu).toBeVisible();
    await expect(ganttMenu.getByRole('menuitem', { name: 'Clear dates' })).toBeVisible();
    await expect(ganttMenu.getByRole('menuitem', { name: 'Duplicate task' })).toBeVisible();
    await page.keyboard.press('Escape');

    // 7. Viewer: chuột phải chỉ thấy nhóm xem/chép/follow-up, ẩn các thao tác sửa/xóa
    const vctx = await browser.newContext({ storageState: authFile('viewer') });
    try {
        const vp = await vctx.newPage();
        await vp.goto('/projects/1');
        await rowOf(vp, 'Implement Schedule view').click({ button: 'right', position: { x: 240, y: 18 } });
        const vmenu = vp.getByRole('menu', { name: 'Actions for Implement Schedule view' });
        await expect(vmenu).toBeVisible();
        await expect(vmenu.getByRole('menuitem', { name: 'Create follow-up task' })).toBeVisible();
        await expect(vmenu.getByRole('menuitem', { name: 'Open task details' })).toBeVisible();
        await expect(vmenu.getByRole('menuitem', { name: 'Open in new tab' })).toBeVisible();
        await expect(vmenu.getByRole('menuitem', { name: 'Copy task link' })).toBeVisible();
        await expect(vmenu.getByRole('menuitem', { name: 'Duplicate task' })).toBeHidden();
        await expect(vmenu.getByRole('menuitem', { name: 'Delete task' })).toBeHidden();
        await expect(vmenu.getByRole('menuitem', { name: 'Mark complete' })).toBeHidden();
    } finally {
        await vctx.close();
    }
});

test('Menu chuột phải Dự án ở Sidebar Starred: Chủ dự án đủ 6 mục + đồng bộ 2 chiều, Biên tập chỉ 4 mục', async ({ page, browser }) => {
    const pName = uniq('StarCtx');
    await page.goto('/projects');
    const csrf = await page.locator('meta[name=csrf-token]').getAttribute('content');

    // Tạo dự án tạm để thử đổi màu, bỏ sao, lưu trữ mà không đụng dự án 1
    const mk = await page.request.post('/projects', {
        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        data: { name: pName, template: 'blank', color: 1 },
    });
    expect(mk.ok()).toBeTruthy();
    const proj = await mk.json();
    const starRes = await page.request.patch(`/projects/${proj.id}/star`, {
        headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
    });
    expect(starRes.ok()).toBeTruthy();

    await page.goto(`/projects/${proj.id}`);
    const navLink = page.locator('aside a.nav-item').filter({ hasText: pName }).first();
    await expect(navLink).toBeVisible();

    // Chủ dự án: đủ 6 mục chuẩn Asana, không có Rename / Add to portfolio
    await navLink.click({ button: 'right' });
    const pMenu = page.getByRole('menu', { name: `Actions for ${pName}` });
    await expect(pMenu).toBeVisible();
    for (const label of ['Share project', 'Open in new tab', 'Copy link', 'Set color', 'Remove from starred', 'Archive project']) {
        await expect(pMenu.getByRole('menuitem', { name: label })).toBeVisible();
    }
    await expect(pMenu.getByRole('menuitem', { name: 'Rename' })).toHaveCount(0);

    // Share project ngay trên trang dự án -> mở hộp Share tại chỗ
    await pMenu.getByRole('menuitem', { name: 'Share project' }).click();
    await expect(page.getByRole('dialog', { name: /Share/ })).toBeVisible();
    await page.keyboard.press('Escape');

    // Set color > đổi sang màu khác -> cập nhật tức thì cả sidebar lẫn đầu trang
    await navLink.click({ button: 'right' });
    await pMenu.getByRole('menuitem', { name: 'Set color' }).hover();
    const colorReq = sent(page, 'PATCH', new RegExp(`/projects/${proj.id}$`));
    await pMenu.getByRole('menu', { name: 'Project color' }).locator('button.route-5').click();
    expect((await colorReq).ok()).toBeTruthy();
    await expect(navLink).toHaveAttribute('data-route', '5');
    await expect(page.locator(`div[data-route="5"]`).filter({ hasText: pName }).first()).toBeVisible();

    // Remove from starred -> biến khỏi Sidebar & đồng bộ nút sao đầu trang -> gắn lại để thử Archive
    await navLink.click({ button: 'right' });
    const unstarReq = sent(page, 'PATCH', new RegExp(`/projects/${proj.id}/star$`));
    await pMenu.getByRole('menuitem', { name: 'Remove from starred' }).click();
    expect((await unstarReq).ok()).toBeTruthy();
    await expect(navLink).toHaveCount(0);
    const reStarReq = sent(page, 'PATCH', new RegExp(`/projects/${proj.id}/star$`));
    await page.getByRole('button', { name: 'Add to starred', exact: true }).click();
    expect((await reStarReq).ok()).toBeTruthy();
    await expect(navLink).toBeVisible();

    // Archive project -> lưu trữ & biến khỏi Sidebar Starred
    await navLink.click({ button: 'right' });
    const archReq = sent(page, 'PATCH', new RegExp(`/projects/${proj.id}$`));
    await pMenu.getByRole('menuitem', { name: 'Archive project' }).click();
    expect((await archReq).ok()).toBeTruthy();
    await expect(navLink).toHaveCount(0);

    // Editor: gắn sao dự án 1, chuột phải chỉ thấy 4 mục (ẩn Set color & Archive project), rồi gỡ sao trả lại
    const ectx = await browser.newContext({ storageState: authFile('editor') });
    try {
        const ep = await ectx.newPage();
        await ep.goto('/projects/1');
        const eCsrf = await ep.locator('meta[name=csrf-token]').getAttribute('content');
        const eNav = ep.locator('aside a.nav-item').filter({ hasText: 'IS207 Course project' }).first();
        if ((await eNav.count()) === 0) {
            await ep.request.patch('/projects/1/star', { headers: { 'X-CSRF-TOKEN': eCsrf, Accept: 'application/json' } });
            await ep.reload();
        }
        await expect(eNav).toBeVisible();
        await eNav.click({ button: 'right' });
        const eMenu = ep.getByRole('menu', { name: 'Actions for IS207 Course project' });
        await expect(eMenu).toBeVisible();
        await expect(eMenu.getByRole('menuitem', { name: 'Share project' })).toBeVisible();
        await expect(eMenu.getByRole('menuitem', { name: 'Open in new tab' })).toBeVisible();
        await expect(eMenu.getByRole('menuitem', { name: 'Copy link' })).toBeVisible();
        await expect(eMenu.getByRole('menuitem', { name: 'Remove from starred' })).toBeVisible();
        await expect(eMenu.getByRole('menuitem', { name: 'Set color' })).toBeHidden();
        await expect(eMenu.getByRole('menuitem', { name: 'Archive project' })).toBeHidden();
        await eMenu.getByRole('menuitem', { name: 'Remove from starred' }).click();
        await expect(eNav).toHaveCount(0);
    } finally {
        await ectx.close();
    }
});
