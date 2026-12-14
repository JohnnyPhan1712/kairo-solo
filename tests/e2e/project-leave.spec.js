import { test, expect } from '@playwright/test';
import { authFile, USERS } from './env.js';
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

test('UC03.05: thành viên bấm Leave project hiện xác nhận trong menu, Cancel quay lại menu, Leave rời dự án', async ({ page, browser }) => {
    const name = uniq('E2E leave');
    await page.goto('/projects');
    const created = await api(page, 'POST', '/projects', { name, template: 'blank' });
    const projectId = created.id ?? created.project?.id;
    expect(projectId).toBeTruthy();

    await api(page, 'POST', `/projects/${projectId}/invitations`, { emails: [USERS.viewer], role: 'viewer' });

    const viewer = await browser.newContext({ storageState: authFile('viewer') });
    try {
        const vp = await viewer.newPage();
        await vp.goto(`/projects/${projectId}`);

        await vp.getByRole('button', { name: 'Project actions' }).click();
        await vp.getByRole('menuitem', { name: 'Leave project' }).click();

        // Hộp xác nhận phải giữ popover mở thay vì đóng ngay khi x-if thay DOM
        await expect(vp.getByText(`Leave “${name}”?`)).toBeVisible();
        await vp.getByRole('button', { name: 'Cancel' }).click();
        await expect(vp.getByRole('menuitem', { name: 'Leave project' })).toBeVisible();

        // Click ngoài popover khi đang mở hộp xác nhận vẫn phải đóng popover và mở lại về menu chính
        await vp.getByRole('menuitem', { name: 'Leave project' }).click();
        await expect(vp.getByText(`Leave “${name}”?`)).toBeVisible();
        await vp.locator('h1').click({ position: { x: 4, y: 4 } });
        await expect(vp.getByText(`Leave “${name}”?`)).toBeHidden();

        await vp.getByRole('button', { name: 'Project actions' }).click();
        await vp.getByRole('menuitem', { name: 'Leave project' }).click();
        await expect(vp.getByText(`Leave “${name}”?`)).toBeVisible();
        const left = vp.waitForResponse((r) => r.request().method() === 'DELETE' && r.url().endsWith(`/projects/${projectId}/membership`));
        await vp.getByRole('button', { name: 'Leave', exact: true }).click();
        expect((await left).ok()).toBeTruthy();

        await expect(vp).toHaveURL(/\/projects$/);
        await expect(vp.getByText(`You left ${name}`)).toBeVisible();
    } finally {
        await viewer.close();
    }

    // Kiểm tra cùng cơ chế x-if với Delete project của Chủ dự án
    await page.goto(`/projects/${projectId}`);
    await page.getByRole('button', { name: 'Project actions' }).click();
    await page.getByRole('menuitem', { name: 'Delete project' }).click();
    await expect(page.getByText(`Delete “${name}”?`)).toBeVisible();
    await page.getByRole('button', { name: 'Cancel' }).click();
    await expect(page.getByRole('menuitem', { name: 'Delete project' })).toBeVisible();

    await page.getByRole('menuitem', { name: 'Delete project' }).click();
    const deleted = page.waitForResponse((r) => r.request().method() === 'DELETE' && r.url().endsWith(`/projects/${projectId}`));
    await page.getByRole('button', { name: 'Delete', exact: true }).click();
    expect((await deleted).ok()).toBeTruthy();
    await expect(page).toHaveURL(/\/projects$/);
});
