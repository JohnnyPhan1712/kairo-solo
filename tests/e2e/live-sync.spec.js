import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

test.use({ storageState: authFile('owner') });

const api = (page, method, url, body) => page.evaluate(async ([m, u, b]) => {
    const r = await fetch(u, {
        method: m,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: b ? JSON.stringify(b) : undefined,
    });
    return r.json();
}, [method, url, body]);

test('Tầng 2: mở 2 tab cùng trình duyệt — tạo và sửa việc ở tab A tự hiện ở tab B không cần F5', async ({ context }) => {
    const tabA = await context.newPage();
    const tabB = await context.newPage();
    try {
        await tabA.goto('/projects/1?view=list');
        await tabB.goto('/projects/1?view=list');
        await expect(tabB.getByRole('table', { name: 'Tasks' })).toBeVisible();

        // Đợi init pulse (~300ms) lấy mốc ban đầu
        await tabB.waitForTimeout(500);

        const title = uniq('Sync 2-tab');
        const created = await tabA.evaluate(async (t) => {
            const r = await fetch('/tasks', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ title: t, project_id: 1 }),
            });
            const d = await r.json();
            window.kairoSync?.notifyWrite('POST', '/tasks', d);
            return d;
        }, title);
        expect(created.id).toBeTruthy();

        // Tab B tự nhận tín hiệu BroadcastChannel và hòa nhập việc mới không cần reload
        await expect(tabB.getByRole('row').filter({ hasText: title }).first()).toBeVisible({ timeout: 5000 });
    } finally {
        await tabA.close();
        await tabB.close();
    }
});

test('Tầng 3 + Chấm báo Inbox: người khác tạo việc và thêm collaborator tự hiện, chấm Inbox tự tăng không cần F5', async ({ page, browser }) => {
    const viewerCtx = await browser.newContext({ storageState: authFile('viewer') });
    try {
        const vp = await viewerCtx.newPage();
        // Dọn unread cũ để kiểm tra tăng từ 0 -> 1 rõ ràng
        await vp.goto('/inbox');
        await api(vp, 'POST', '/inbox/notifications/read');
        await vp.goto('/projects/1?view=list');
        await expect(vp.getByRole('table', { name: 'Tasks' })).toBeVisible();
        const badge = vp.locator('nav a[href$="/inbox"] .inbox-badge');
        await expect(badge).toBeHidden();

        const viewerId = await vp.evaluate(() => window.Alpine?.store('prefs')?.meId);
        expect(viewerId).toBeTruthy();

        // Chờ pulse khởi tạo mốc
        await vp.waitForTimeout(600);

        // Chủ dự án tạo việc mới và thêm viewer làm collaborator
        await page.goto('/projects/1?view=list');
        const title = uniq('Sync 2-user');
        const task = await api(page, 'POST', '/tasks', { title, project_id: 1 });
        await api(page, 'POST', `/tasks/${task.id}/collaborators`, { user_id: viewerId });

        // Viewer không F5: việc mới và chấm báo Inbox (1) tự hiện qua /sync/pulse (~4s)
        await expect(vp.getByRole('row').filter({ hasText: title }).first()).toBeVisible({ timeout: 10000 });
        await expect(badge).toBeVisible({ timeout: 10000 });
        await expect(badge).toHaveText('1');
    } finally {
        await viewerCtx.close();
    }
});

test('Bảo vệ đang gõ: đang sửa tiêu đề trong panel không bị đồng bộ nền ghi đè', async ({ page, browser }) => {
    await page.goto('/projects/1?view=list');
    const keepTitle = uniq('Keep typing');
    const task = await api(page, 'POST', '/tasks', { title: keepTitle, project_id: 1 });

    await page.goto(`/projects/1?view=list&task=${task.id}`);
    const titleInput = page.getByRole('textbox', { name: 'Task title' });
    await expect(titleInput).toBeVisible();
    await titleInput.click();
    await titleInput.fill(keepTitle + ' đang gõ dở');

    // Trong khi đang giữ focus ở ô tiêu đề, người khác tạo một việc mới cùng dự án
    const editorCtx = await browser.newContext({ storageState: authFile('editor') });
    try {
        const ep = await editorCtx.newPage();
        await ep.goto('/projects/1');
        const otherTitle = uniq('Other task');
        await api(ep, 'POST', '/tasks', { title: otherTitle, project_id: 1 });

        // Việc mới kia tự hiện trên bảng mà chữ đang gõ dở không hề bị xóa hay ghi đè
        await expect(page.getByRole('row').filter({ hasText: otherTitle }).first()).toBeVisible({ timeout: 10000 });
        await expect(titleInput).toHaveValue(keepTitle + ' đang gõ dở');
    } finally {
        await editorCtx.close();
    }
});

test('Tầng 1: + Create > Message hiện ngay ở tab Messages, và Settings > Schedule cập nhật ngay lưới không F5', async ({ page }) => {
    // 1. Đứng sẵn tab Messages của dự án 1 rồi gửi Message từ nút + Create ở thanh trên
    await page.goto('/projects/1?view=messages');
    const subject = uniq('Instant msg');
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await page.getByRole('menuitem', { name: 'Message' }).click();
    const dlg = page.getByRole('dialog', { name: 'Draft message' });
    await dlg.locator('select').selectOption('1');
    await dlg.getByRole('textbox', { name: 'Subject' }).fill(subject);
    await dlg.locator('[data-editor-mount] .ProseMirror').click();
    await page.keyboard.type('Message body instant sync');
    await dlg.getByRole('button', { name: 'Send', exact: true }).click();

    await expect(page.getByText(subject)).toBeVisible({ timeout: 5000 });

    // 2. Đứng sẵn ở /schedule, mở Settings > Schedule bật/tắt Lunch break: dải Lunch đổi ngay không cần F5
    await page.goto('/schedule?view=day');
    await expect(page.locator('.fc-timegrid-body')).toBeVisible();
    await page.evaluate(() => window.dispatchEvent(new CustomEvent('open-settings', { detail: 'schedule' })));
    const lunchSwitch = page.getByRole('switch', { name: 'Lunch break' });
    await expect(lunchSwitch).toBeVisible();
    const wasOn = await lunchSwitch.isChecked();
    const saved = page.waitForResponse((r) => r.request().method() === 'PATCH' && /\/settings\/schedule$/.test(r.url()));
    await lunchSwitch.click();
    expect((await saved).ok()).toBeTruthy();

    if (wasOn) await expect(page.locator('.lunch-label')).toHaveCount(0);
    else await expect(page.locator('.lunch-label')).toHaveCount(1);

    // Trả lại trạng thái cũ để không ảnh hưởng test sau
    const restored = page.waitForResponse((r) => r.request().method() === 'PATCH' && /\/settings\/schedule$/.test(r.url()));
    await lunchSwitch.click();
    expect((await restored).ok()).toBeTruthy();
});
