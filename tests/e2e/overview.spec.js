import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

test.use({ storageState: authFile('owner') });

// BR03.06: Milestones và Project budget ở tab Overview; Project description sửa ở Project settings hiện ở Overview.
test('thêm milestone, mở Budget và sửa mô tả từ Overview', async ({ page }) => {
    const name = uniq('E2E milestone');
    const text = uniq('E2E about');
    await page.goto('/projects/1?view=overview');
    await page.getByRole('button', { name: 'Add milestone' }).click();
    const made = page.waitForResponse((r) => r.request().method() === 'POST' && new URL(r.url()).pathname === '/tasks');
    await page.getByRole('textbox', { name: 'New milestone name' }).fill(name);
    await page.keyboard.press('Enter');
    expect((await made).ok()).toBeTruthy();
    await page.keyboard.press('Escape');
    const stones = page.getByRole('region', { name: 'Milestones' });
    await stones.getByRole('button', { name: `Assignee of ${name}` }).click();
    const saved = page.waitForResponse((r) => r.request().method() === 'PATCH' && /\/tasks\/\d+$/.test(new URL(r.url()).pathname));
    await stones.getByRole('option', { name: 'Quan Tran' }).locator('visible=true').click();
    expect((await saved).ok()).toBeTruthy();

    await page.getByRole('region', { name: 'Project budget' }).getByRole('button', { name: /Set up budget|Budget settings/ }).click();
    const box = page.getByRole('dialog', { name: 'Project settings' });
    await expect(box.getByRole('switch', { name: 'Time tracking' })).toBeVisible();
    await box.getByRole('button', { name: 'Project details' }).click();
    await box.getByRole('textbox', { name: 'Project description' }).click();
    await page.keyboard.press('Control+A');
    await page.keyboard.type(text);
    const kept = page.waitForResponse((r) => r.request().method() === 'PATCH' && r.url().endsWith('/projects/1/description'));
    await page.keyboard.press('Escape');
    expect((await kept).ok()).toBeTruthy();
    await expect(page.getByRole('textbox', { name: 'Project description' })).toHaveText(text);

    await page.reload();
    await expect(page.getByRole('textbox', { name: 'Project description' })).toHaveText(text);
    await expect(stones.getByRole('button', { name: `Assignee of ${name}: Quan Tran` })).toBeVisible();
});
