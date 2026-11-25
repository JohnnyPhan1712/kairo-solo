import { test, expect } from '@playwright/test';
import { login, uniq } from './helpers.js';
import { PASSWORD, USERS } from './env.js';

const isTaskPatch = (r) => r.request().method() === 'PATCH' && /\/tasks\/\d+(\/status)?$/.test(r.url());

test('đăng nhập bằng form, tạo việc ở My tasks, đặt hạn, hoàn thành, reload vẫn là đã xong', async ({ page }) => {
    const title = uniq('E2E việc');
    await login(page, USERS.owner, PASSWORD);
    await page.goto('/my-tasks');

    await page.getByRole('button', { name: 'Add task', exact: true }).first().click();
    const name = page.getByRole('textbox', { name: 'Task name' });
    await name.fill(title);
    const created = page.waitForResponse((r) => r.request().method() === 'POST' && /\/tasks$/.test(r.url()));
    await name.press('Enter');
    expect((await created).ok()).toBeTruthy();

    const row = page.getByRole('row').filter({ hasText: title });
    await expect(row).toHaveCount(1);
    await row.getByRole('button', { name: 'Open details' }).click();
    const panel = page.getByRole('complementary', { name: 'Task details' });
    await expect(panel.getByRole('textbox', { name: 'Task title' })).toHaveValue(title);

    // Hạn: chọn ngày hôm nay trong lịch của panel.
    await panel.getByRole('button', { name: 'Due date' }).click();
    const dated = page.waitForResponse(isTaskPatch);
    await page.getByRole('dialog', { name: 'Choose a date' }).getByRole('button', { name: /, today$/ }).click();
    expect((await dated).ok()).toBeTruthy();
    await page.keyboard.press('Escape');
    await expect(row.getByRole('button', { name: 'Due date' })).toContainText('Today');

    const done = page.waitForResponse(isTaskPatch);
    await panel.getByRole('button', { name: 'Mark complete' }).click();
    expect((await done).ok()).toBeTruthy();
    await expect(row.getByRole('button', { name: `Mark as not done: ${title}` })).toBeVisible();

    await page.reload();
    await expect(page.getByRole('row').filter({ hasText: title })
        .getByRole('button', { name: `Mark as not done: ${title}` })).toBeVisible();
});
