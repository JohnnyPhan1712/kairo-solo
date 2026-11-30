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

test('Schedule: việc lỡ nằm ở mục From previous days của khay, kéo vào lưới ngày mai thành khối', async ({ page }) => {
    const title = uniq('E2E overdue');
    await createMyTask(page, title);

    // Việc định làm từ tuần trước mà chưa xong = việc lỡ (BR06.07)
    await page.goto('/schedule?view=day');
    const saved = page.waitForResponse(isPatch(/\/tasks\/\d+$/));
    await page.evaluate((t) => {
        const st = window.Alpine.store('tasks');
        const task = st.items.find((x) => x.title === t);
        const d = new Date(st.now);
        d.setDate(d.getDate() - 7);
        task.planned = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        st.touch(task);
    }, title);
    expect((await saved).ok()).toBeTruthy();

    await expect(page.getByRole('button', { name: /^Unscheduled \(\d+\) · \d+ from previous days/ })).toBeVisible();
    await page.getByRole('button', { name: /^Unscheduled/ }).click();
    const tray = page.getByRole('complementary', { name: 'Unscheduled tasks' });
    await tray.getByRole('button', { name: /^From previous days/ }).click();
    const row = tray.getByRole('listitem').filter({ hasText: title });
    await expect(row).toHaveCount(1);

    // Kéo bằng chuột (Draggable của FullCalendar) vào ô 10:00 ngày mai
    await page.getByRole('button', { name: 'Next', exact: true }).click();
    const block = page.waitForResponse((r) => r.request().method() === 'POST' && /\/time-blocks$/.test(r.url()));
    const from = await row.boundingBox();
    const slot = page.locator('.fc-timegrid-slot-lane[data-time="10:00:00"]');
    await slot.scrollIntoViewIfNeeded();
    const to = await slot.boundingBox();
    await page.mouse.move(from.x + 60, from.y + 12); // giữa tên việc, tránh ô tick
    await page.mouse.down();
    await page.mouse.move(from.x + 30, from.y + 30, { steps: 5 });
    await page.mouse.move(to.x + to.width / 2, to.y + 4, { steps: 15 });
    await page.mouse.up();
    expect((await block).ok()).toBeTruthy();
    const onGrid = page.locator('.fc-event').filter({ hasText: title });
    await expect(onGrid).toHaveCount(1);
    await expect(row).toHaveCount(0);
});
