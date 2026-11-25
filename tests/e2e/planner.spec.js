import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { createMyTask, dragHtml5, uniq } from './helpers.js';

test.use({ storageState: authFile('owner') });

const isPatch = (path) => (r) => r.request().method() === 'PATCH' && path.test(r.url());
const columns = (page) => page.getByRole('region', { name: /^[A-Z][a-z]{2} \d{1,2}\/\d{1,2}$/ });

test('Planner: kéo việc chưa xếp lịch vào ngày, đặt giờ thành khối, kéo khối sang ngày khác, reload vẫn đúng chỗ', async ({ page }) => {
    const title = uniq('E2E planner');
    await createMyTask(page, title);

    // 1. Việc chưa xếp lịch (khay Unscheduled) kéo vào cột ngày mai: việc được lên kế hoạch cho ngày đó (chưa có giờ).
    await page.goto('/planner');
    await page.getByRole('button', { name: /^Unscheduled/ }).click();
    const tray = page.getByRole('complementary', { name: 'Unscheduled tasks' });
    const planned = page.waitForResponse(isPatch(/\/tasks\/\d+$/));
    await dragHtml5(tray.getByRole('listitem').filter({ hasText: title }), columns(page).nth(1));
    expect((await planned).ok()).toBeTruthy();
    await expect(columns(page).nth(1).getByRole('listitem').filter({ hasText: title })).toHaveCount(1);
    await page.reload();
    await expect(columns(page).nth(1).getByRole('listitem').filter({ hasText: title })).toHaveCount(1);

    // 2. Chọn giờ ở cột Planned của My tasks để thành khối giờ (POST /time-blocks).
    await page.goto('/my-tasks');
    await page.getByRole('row').filter({ hasText: title }).getByRole('button', { name: /^Planned/ }).click();
    const picker = page.getByRole('dialog', { name: 'Choose a date' });
    await picker.getByRole('button', { name: 'Planned time' }).click();
    const block = page.waitForResponse((r) => r.request().method() === 'POST' && /\/time-blocks$/.test(r.url()));
    await picker.getByRole('option', { name: '10:00' }).click();
    expect((await block).ok()).toBeTruthy();

    // 3. Khối giờ nằm ở ngày mai; kéo sang ngày kia, reload vẫn ở đó.
    await page.goto('/planner');
    const blockRow = (col) => col.getByRole('listitem').filter({ hasText: title }).filter({ has: page.getByRole('button', { name: /^Block length/ }) });
    await expect(blockRow(columns(page).nth(1))).toHaveCount(1);
    const moved = page.waitForResponse(isPatch(/\/time-blocks\/\d+$/));
    await dragHtml5(blockRow(columns(page).nth(1)), columns(page).nth(2));
    expect((await moved).ok()).toBeTruthy();
    await expect(blockRow(columns(page).nth(2))).toHaveCount(1);

    await page.reload();
    await expect(blockRow(columns(page).nth(2))).toHaveCount(1);
    await expect(blockRow(columns(page).nth(1))).toHaveCount(0);
});
