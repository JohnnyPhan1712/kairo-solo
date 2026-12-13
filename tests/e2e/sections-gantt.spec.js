import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { dragHtml5, uniq } from './helpers.js';

// Workstream 1 & 3: sắp xếp section bằng kéo thả + menu, ẩn section theo view (`hiddenGroups`) & `Hide empty groups`,
// và kéo thả 2 chiều (dọc đổi section/thứ tự + ngang đổi ngày) trực tiếp trên thanh Gantt không phát PATCH giữa chừng.
test.use({ storageState: authFile('owner') });
test.setTimeout(90_000);

const sent = (page, method, path) => page.waitForResponse((r) => r.request().method() === method && path.test(r.url()));
const toast = (page) => page.locator('[role=status][aria-live=polite].fixed');

test('Section reorder (List & Board), Hide in this view + Hidden (N), và Hide empty groups', async ({ page }) => {
    await page.goto('/projects/1');
    await expect(page.locator('section[role=rowgroup]').first()).toBeVisible();

    const sectionOrder = () => page.locator('section[role=rowgroup][aria-label]').evaluateAll((els) => els.map((e) => e.getAttribute('aria-label')));
    const initial = await sectionOrder();
    expect(initial.length).toBeGreaterThanOrEqual(3);
    const [s0, s1] = [initial[0], initial[1]];

    // 1. Kéo thả đổi thứ tự section trực tiếp trên List (gửi PUT /fields/{id}/options/order)
    const heads = page.locator('[role=table] [data-sec-head]');
    const reordered = sent(page, 'PUT', /\/fields\/\d+\/options\/order$/);
    await dragHtml5(heads.nth(0), heads.nth(1));
    expect((await reordered).ok()).toBeTruthy();
    await expect.poll(sectionOrder).toEqual([s1, s0, ...initial.slice(2)]);

    // Tải lại trang xác nhận thứ tự section đã lưu bền vững
    await page.reload();
    await expect.poll(sectionOrder).toEqual([s1, s0, ...initial.slice(2)]);

    // 2. Sang Board: kiểm tra Move left ở menu section trả về thứ tự ban đầu
    await page.getByRole('button', { name: 'Board', exact: true }).click();
    const boardHeads = page.locator('section > header[data-sec-head]');
    await expect(boardHeads.nth(0)).toContainText(s1);
    const restored = sent(page, 'PUT', /\/fields\/\d+\/options\/order$/);
    await boardHeads.nth(1).hover();
    await boardHeads.nth(1).getByRole('button', { name: 'More section actions' }).click();
    await page.getByRole('menuitem', { name: 'Move left' }).click();
    expect((await restored).ok()).toBeTruthy();
    await expect(boardHeads.nth(0)).toContainText(s0);

    // 3. Ẩn 1 cột riêng trong Board view (`Hide in this view`) + khôi phục bằng `Hidden (1)`
    await boardHeads.nth(2).hover();
    const hiddenLabel = await boardHeads.nth(2).locator('h2').textContent();
    await boardHeads.nth(2).getByRole('button', { name: /Hide .* in this view/ }).click();
    await expect(page.getByRole('button', { name: 'Hidden (1)' })).toBeVisible();
    await expect(boardHeads.filter({ hasText: hiddenLabel.trim() })).toHaveCount(0);

    await page.getByRole('button', { name: 'Hidden (1)' }).click();
    const dialog = page.getByRole('dialog', { name: 'Hidden groups' });
    await expect(dialog).toContainText(hiddenLabel.trim());
    await dialog.getByRole('button', { name: 'Show', exact: true }).click();
    await expect(page.getByRole('button', { name: /Hidden \(/ })).toHaveCount(0);
    await expect(boardHeads.filter({ hasText: hiddenLabel.trim() })).toHaveCount(1);

    // 4. Lọc Incomplete tasks -> thanh công cụ không hiện nút `Hide empty groups` rời; bật công tắc trong Options › Group
    await page.getByRole('button', { name: 'Filter', exact: true }).click();
    await page.getByRole('button', { name: 'Incomplete tasks' }).click();
    await page.keyboard.press('Escape');
    await expect(page.getByRole('button', { name: 'Hide empty groups' })).toHaveCount(0);

    await page.getByRole('button', { name: 'Options', exact: true }).click();
    const optsPanel = page.getByRole('complementary', { name: 'View options' });
    await optsPanel.getByRole('button', { name: /^Groups\b/ }).click();
    const hideEmptySwitch = optsPanel.getByRole('switch', { name: 'Hide empty groups' });
    await expect(hideEmptySwitch).toBeVisible();
    await hideEmptySwitch.check();
    await expect(hideEmptySwitch).toBeChecked();
});

test('Gantt 2D bar drag: kéo ngang không PATCH giữa chừng, kéo dọc đổi section + thứ tự, và kéo chéo 1 Undo', async ({ page }) => {
    await page.goto('/projects/1?view=timeline');
    await expect(page.locator('[data-bar]').first()).toBeVisible();

    // Tạo 2 việc mới trong section đầu tiên kèm ngày hạn để thử nghiệm cô lập, sạch sẽ
    const titleA = uniq('GanttDragA');
    const titleB = uniq('GanttDragB');
    const created = await page.evaluate(async ([a, b]) => {
        const csrf = document.querySelector('meta[name=csrf-token]').content;
        const view = Alpine.$data(document.querySelector('[x-data^="taskView("]'));
        const secField = view.sectionField;
        const sec0 = secField.options[0].id;
        const sec1 = secField.options[1].id;
        const today = view.tlToday;
        const post = async (title, start, due) => {
            const r = await fetch('/tasks', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ title, project_id: 1, start_date: start, due, field_values: { [secField.id]: sec0 } }),
            });
            return r.json();
        };
        const tA = await post(a, today, today);
        const tB = await post(b, today, today);
        return { tA, tB, sec0, sec1, secFieldId: String(secField.id) };
    }, [titleA, titleB]);

    await page.reload();
    const barA = page.locator(`[data-bar="${created.tA.id}"]`);
    const barB = page.locator(`[data-bar="${created.tB.id}"]`);
    await expect(barA).toBeVisible();
    await expect(barB).toBeVisible();

    // Đảm bảo đang ở zoom Days (40px/ngày) để tọa độ chính xác
    await page.getByRole('button', { name: /^Zoom:/ }).click();
    await page.getByRole('menuitemradio', { name: 'Days' }).click();
    await page.getByRole('button', { name: 'Today', exact: true }).click();
    await expect(barA).toBeVisible();
    await barA.scrollIntoViewIfNeeded();
    // Chờ cuộn mượt của nút Today và tlRecenter ổn định để thanh nằm gọn trong khung nhìn theo cả X lẫn Y
    await expect.poll(async () => {
        await barA.scrollIntoViewIfNeeded().catch(() => {});
        const b = await barA.boundingBox();
        return !!b && b.x > 300 && b.x + b.width < 1180 && b.y > 120 && b.y < 720;
    }).toBe(true);
    await page.waitForTimeout(250);

    // 1. Kéo ngang thanh A (+80px = +2 ngày), giữ chuột 650ms giữa lúc kéo để chứng minh KHÔNG có PATCH giữa chừng
    let midDragPatches = 0;
    let draggingNow = false;
    page.on('request', (req) => {
        if (draggingNow && req.method() === 'PATCH' && req.url().includes(`/tasks/${created.tA.id}`)) midDragPatches++;
    });

    const boxA = await barA.boundingBox();
    expect(boxA).toBeTruthy();
    const beforeDueA = await page.evaluate((id) => Alpine.store('tasks').get(id).due, created.tA.id);

    await page.mouse.move(boxA.x + boxA.width / 2, boxA.y + boxA.height / 2);
    await page.mouse.down();
    draggingNow = true;
    await page.mouse.move(boxA.x + boxA.width / 2 + 80, boxA.y + boxA.height / 2, { steps: 6 });
    await page.waitForTimeout(650);
    expect(midDragPatches, 'Không được gửi PATCH khi đang giữ chuột kéo thanh Gantt').toBe(0);
    draggingNow = false;
    const savedH = sent(page, 'PATCH', new RegExp(`/tasks/${created.tA.id}$`));
    await page.mouse.up();
    expect((await savedH).ok()).toBeTruthy();

    const afterDueA = await page.evaluate((id) => Alpine.store('tasks').get(id).due, created.tA.id);
    expect(afterDueA).not.toBe(beforeDueA);

    // 2. Kéo dọc thanh B lên trên thanh A trong cùng section (đổi thứ tự Custom order trực tiếp trên biểu đồ Gantt)
    const rowOrderSec0 = () => page.evaluate((sec0) => {
        const view = Alpine.$data(document.querySelector('[x-data^="taskView("]'));
        return (view.groups.find((g) => g.key === sec0)?.tasks || []).map((t) => t.id);
    }, created.sec0);
    const orderBefore = await rowOrderSec0();
    expect(orderBefore.indexOf(created.tA.id)).toBeLessThan(orderBefore.indexOf(created.tB.id));

    await barB.scrollIntoViewIfNeeded();
    const boxA2 = await barA.boundingBox();
    const boxB0 = await barB.boundingBox();
    expect(boxA2 && boxB0).toBeTruthy();
    await page.mouse.move(boxB0.x + boxB0.width / 2, boxB0.y + boxB0.height / 2);
    await page.mouse.down();
    await page.mouse.move(boxB0.x + boxB0.width / 2, boxA2.y + 4, { steps: 8 });
    const savedReorder = sent(page, 'PATCH', new RegExp(`/tasks/${created.tB.id}$`));
    await page.mouse.up();
    expect((await savedReorder).ok()).toBeTruthy();

    await expect.poll(async () => {
        const ord = await rowOrderSec0();
        return ord.indexOf(created.tB.id) < ord.indexOf(created.tA.id);
    }).toBe(true);

    // 3. Kéo dọc thanh B xuống header của section thứ 2 (đổi section trực tiếp từ thanh Gantt) + 1 toast Undo
    const sec1Row = page.locator(`[data-tl-row="g${created.sec1}"]`);
    await sec1Row.scrollIntoViewIfNeeded();
    await barB.scrollIntoViewIfNeeded();
    const boxB = await barB.boundingBox();
    const boxSec1 = await sec1Row.boundingBox();
    expect(boxB && boxSec1).toBeTruthy();

    await page.mouse.move(boxB.x + boxB.width / 2, boxB.y + boxB.height / 2);
    await page.mouse.down();
    await page.mouse.move(boxB.x + boxB.width / 2, boxSec1.y + boxSec1.height / 2, { steps: 8 });
    const savedV = sent(page, 'PATCH', new RegExp(`/tasks/${created.tB.id}$`));
    await page.mouse.up();
    expect((await savedV).ok()).toBeTruthy();

    const secOfB = await page.evaluate(([id, fid]) => Alpine.store('tasks').get(id).values[fid], [created.tB.id, created.secFieldId]);
    expect(secOfB).toBe(created.sec1);
    await expect(toast(page)).toContainText('moved to');

    // Undo trả việc B về lại section đầu tiên
    const undone = sent(page, 'PATCH', new RegExp(`/tasks/${created.tB.id}$`));
    await toast(page).getByRole('button', { name: /Undo/ }).click();
    expect((await undone).ok()).toBeTruthy();
    const secOfBAfterUndo = await page.evaluate(([id, fid]) => Alpine.store('tasks').get(id).values[fid], [created.tB.id, created.secFieldId]);
    expect(secOfBAfterUndo).toBe(created.sec0);

    // 4. Kéo chéo 2D (vừa đổi ngày +40px vừa chuyển sang section thứ 2) -> 1 toast Undo khôi phục cả hai
    const boxB2 = await barB.boundingBox();
    const boxSec1_2 = await sec1Row.boundingBox();
    const dueB0 = await page.evaluate((id) => Alpine.store('tasks').get(id).due, created.tB.id);
    await page.mouse.move(boxB2.x + boxB2.width / 2, boxB2.y + boxB2.height / 2);
    await page.mouse.down();
    await page.mouse.move(boxB2.x + boxB2.width / 2 + 40, boxSec1_2.y + boxSec1_2.height / 2, { steps: 8 });
    const saved2D = sent(page, 'PATCH', new RegExp(`/tasks/${created.tB.id}$`));
    await page.mouse.up();
    expect((await saved2D).ok()).toBeTruthy();

    const state2D = await page.evaluate(([id, fid]) => {
        const t = Alpine.store('tasks').get(id);
        return { due: t.due, sec: t.values[fid] };
    }, [created.tB.id, created.secFieldId]);
    expect(state2D.sec).toBe(created.sec1);
    expect(state2D.due).not.toBe(dueB0);

    const undone2D = sent(page, 'PATCH', new RegExp(`/tasks/${created.tB.id}$`));
    await toast(page).getByRole('button', { name: /Undo/ }).click();
    expect((await undone2D).ok()).toBeTruthy();
    const state2DAfterUndo = await page.evaluate(([id, fid]) => {
        const t = Alpine.store('tasks').get(id);
        return { due: t.due, sec: t.values[fid] };
    }, [created.tB.id, created.secFieldId]);
    expect(state2DAfterUndo.sec).toBe(created.sec0);
    expect(state2DAfterUndo.due).toBe(dueB0);
});
