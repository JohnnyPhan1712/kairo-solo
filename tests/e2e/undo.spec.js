import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { createMyTask, dragHtml5, uniq } from './helpers.js';

test.use({ storageState: authFile('owner') });

// Kế hoạch Undo bước 7: hoàn thành, kéo sang cột khác, chuyển dự án đều có toast Undo; Undo xong tải lại vẫn đúng chỗ cũ.
const toast = (page) => page.locator('[role=status][aria-live=polite].fixed');
const sent = (page, method, path) => page.waitForResponse((r) => r.request().method() === method && path.test(r.url()));

// Hoàn thành, chuyển dự án: máy chủ gỡ cả lô (POST /undo); kéo thả: `undoable` gửi lại giá trị cũ (PATCH)
async function undo(page, method = 'POST', path = /\/undo\/[\w-]+$/) {
    const done = sent(page, method, path);
    await toast(page).getByRole('button', { name: /Undo/ }).click();
    expect((await done).ok()).toBeTruthy();
    await expect(toast(page)).toContainText('Undone');
}

async function addProjectTask(page, title, view = '') {
    await page.goto('/projects/1' + view);
    await page.getByRole('button', { name: 'Add task to To do' }).first().click();
    const name = page.getByRole('textbox', { name: 'Task name' }).locator('visible=true');
    await name.fill(title);
    const created = sent(page, 'POST', /\/tasks$/);
    await name.press('Enter');
    expect((await created).ok()).toBeTruthy();
    await name.press('Escape');
}

test('tick hoàn thành rồi Undo: tải lại việc vẫn chưa xong', async ({ page }) => {
    const title = uniq('E2E undo done');
    await addProjectTask(page, title);

    const status = sent(page, 'PATCH', /\/tasks\/\d+\/status$/);
    await page.getByRole('button', { name: 'Mark complete: ' + title }).click();
    expect((await status).ok()).toBeTruthy();
    await expect(toast(page)).toContainText('Task completed');
    await undo(page);

    await page.reload();
    await expect(page.getByRole('button', { name: 'Mark complete: ' + title })).toBeVisible();
});

test('Board: kéo việc sang cột khác rồi Undo: tải lại việc về cột cũ', async ({ page }) => {
    const title = uniq('E2E undo board');
    await addProjectTask(page, title, '?view=board');
    const column = (name) => page.getByRole('region', { name, exact: true });
    const card = (name) => column(name).locator('article').filter({ hasText: title });
    await expect(card('To do')).toHaveCount(1);

    const moved = sent(page, 'PATCH', /\/tasks\/\d+$/);
    await dragHtml5(card('To do'), column('Review'));
    expect((await moved).ok()).toBeTruthy();
    await expect(card('Review')).toHaveCount(1);
    await undo(page, 'PATCH', /\/tasks\/\d+$/);

    await page.reload();
    await expect(card('To do')).toHaveCount(1);
    await expect(card('Review')).toHaveCount(0);
});

test('chuyển việc sang dự án khác ở ô Project rồi Undo: tải lại việc về Only me', async ({ page }) => {
    const title = uniq('E2E undo project');
    await createMyTask(page, title);
    const cell = () => page.getByRole('row').filter({ hasText: title }).getByRole('button', { name: /^Projects/ });

    await cell().click();
    const moved = sent(page, 'PATCH', /\/tasks\/\d+$/);
    await page.getByRole('listbox', { name: 'Projects' }).getByRole('option', { name: 'IS207 Course project' }).click();
    expect((await moved).ok()).toBeTruthy();
    await expect(toast(page)).toContainText('moved to IS207 Course project');
    await undo(page);

    await page.reload();
    await expect(cell()).toHaveAccessibleName('Projects');
});

test('đóng toast Undo bằng nút Dismiss rồi bấm Ctrl+Z vẫn hoàn tác được trong 60 giây', async ({ page }) => {
    const title = uniq('E2E undo dismissed');
    await addProjectTask(page, title);

    const status = sent(page, 'PATCH', /\/tasks\/\d+\/status$/);
    await page.getByRole('button', { name: 'Mark complete: ' + title }).click();
    expect((await status).ok()).toBeTruthy();
    await expect(toast(page)).toContainText('Task completed');

    // Bấm nút × Dismiss để ẩn toast ngay
    await toast(page).getByRole('button', { name: 'Dismiss' }).click();
    await expect(toast(page).getByRole('button', { name: /Undo/ })).toHaveCount(0);

    // Nhấn Ctrl+Z dù toast đã ẩn -> vẫn gọi POST /undo và khôi phục việc
    const undone = sent(page, 'POST', /\/undo\/[\w-]+$/);
    await page.keyboard.press('Control+z');
    expect((await undone).ok()).toBeTruthy();
    await expect(toast(page)).toContainText('Undone');

    await page.reload();
    await expect(page.getByRole('button', { name: 'Mark complete: ' + title })).toBeVisible();
});
