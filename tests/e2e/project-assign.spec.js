import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

test.use({ storageState: authFile('owner') });

test('owner giao việc trong dự án cho editor, editor thấy dòng assigned ở Inbox và mở được việc', async ({ page, browser }) => {
    const title = uniq('E2E giao việc');
    await page.goto('/projects/1');

    await page.getByRole('button', { name: 'Add task to To do' }).click();
    const name = page.getByRole('textbox', { name: 'Task name' });
    await name.fill(title);
    const created = page.waitForResponse((r) => r.request().method() === 'POST' && /\/tasks$/.test(r.url()));
    await name.press('Enter');
    expect((await created).ok()).toBeTruthy();

    // BR02.09: việc mới trong dự án chưa có người phụ trách; giao cho editor bằng ô Assignee.
    const row = page.getByRole('row').filter({ hasText: title });
    await row.getByRole('button', { name: 'Assignee' }).click();
    const assigned = page.waitForResponse((r) => r.request().method() === 'PATCH' && /\/tasks\/\d+$/.test(r.url()));
    await page.getByRole('option', { name: /Quan Tran/ }).click();
    expect((await assigned).ok()).toBeTruthy();
    await expect(row.getByRole('button', { name: 'Assignee' })).toContainText('Quan Tran');

    const editor = await browser.newContext({ storageState: authFile('editor') });
    try {
        const ep = await editor.newPage();
        await ep.goto('/inbox');
        const item = ep.getByRole('list', { name: 'Notifications' }).getByRole('listitem').filter({ hasText: title });
        await expect(item).toHaveCount(1);
        await expect(item).toContainText(/assigned/i);
        await item.click();
        await expect(ep.getByRole('textbox', { name: 'Task title' })).toHaveValue(title);
    } finally {
        await editor.close();
    }
});
