import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

test.use({ storageState: authFile('owner') });

// Gọi API như trang (cookie phiên + CSRF) để dựng dữ liệu nhanh
const api = (page, method, url, body) => page.evaluate(async ([m, u, b]) => {
    const r = await fetch(u, { method: m, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: b ? JSON.stringify(b) : undefined });
    return r.json();
}, [method, url, body]);

test('BR02.04: thêm collaborator ở hộp Members, người được thêm thấy Inbox rồi Leave task', async ({ page, browser }) => {
    const title = uniq('E2E collaborator');
    await page.goto('/projects/1');
    const task = await api(page, 'POST', '/tasks', { title, project_id: 1 });

    await page.goto(`/projects/1?task=${task.id}`);
    await page.getByRole('button', { name: /^Collaborators:/ }).click();
    await page.getByRole('textbox', { name: 'Add a collaborator' }).fill('Phat');
    const added = page.waitForResponse((r) => r.request().method() === 'POST' && /\/collaborators$/.test(r.url()));
    await page.getByRole('option', { name: /Phat Le/ }).click();
    expect((await added).status()).toBe(201);
    await expect(page.getByRole('button', { name: 'Remove Phat Le' })).toBeVisible();

    const viewer = await browser.newContext({ storageState: authFile('viewer') });
    try {
        const vp = await viewer.newPage();
        await vp.goto('/inbox');
        const item = vp.getByRole('list', { name: 'Notifications' }).getByRole('listitem').filter({ hasText: title });
        await expect(item).toContainText('added you as a collaborator');

        // Chỉ xem: không thêm được người khác nhưng tự rời được
        await vp.goto(`/projects/1?task=${task.id}`);
        await vp.getByRole('button', { name: /^Collaborators:/ }).click();
        await expect(vp.getByRole('textbox', { name: 'Add a collaborator' })).toBeHidden();
        const left = vp.waitForResponse((r) => r.request().method() === 'DELETE' && /\/collaborators\/\d+$/.test(r.url()));
        await vp.getByRole('button', { name: 'Leave task' }).click();
        expect((await left).ok()).toBeTruthy();
        await expect(vp.getByRole('button', { name: 'Join task' })).toBeVisible();
    } finally {
        await viewer.close();
    }
});

test('Lọc áp cho việc con như Asana: việc con bị ẩn thành dòng Load more subtasks', async ({ page }) => {
    const title = uniq('E2E lọc việc con');
    await page.goto('/projects/1');
    const parent = await api(page, 'POST', '/tasks', { title, project_id: 1 });
    await api(page, 'POST', '/tasks', { title: 'Sub open', parent_id: parent.id });
    const done = await api(page, 'POST', '/tasks', { title: 'Sub done', parent_id: parent.id });
    await api(page, 'PATCH', `/tasks/${done.id}/status`, { action: 'complete' });

    await page.goto('/projects/1?view=list');
    const row = page.getByRole('row').filter({ hasText: title }).first();
    await row.getByRole('button', { name: 'Show subtasks' }).click();
    const subs = page.getByRole('rowgroup', { name: `Subtasks of ${title}` });
    await expect(subs.getByText('Sub done')).toBeVisible();

    await page.evaluate(() => { const el = [...document.querySelectorAll('[x-data]')].find((e) => e._x_dataStack && 'moreSubs' in e._x_dataStack[0]); Alpine.$data(el).cfg.quick = ['incomplete']; });
    await expect(subs.getByText('Sub done')).toBeHidden();
    await expect(subs.getByText('Sub open')).toBeVisible();
    await subs.getByRole('button', { name: `Load 1 more subtasks of ${title}` }).click();
    await expect(subs.getByText('Sub done')).toBeVisible();
    await page.evaluate(() => { const el = [...document.querySelectorAll('[x-data]')].find((e) => e._x_dataStack && 'moreSubs' in e._x_dataStack[0]); Alpine.$data(el).cfg.quick = []; });
});
