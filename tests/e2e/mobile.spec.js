// Điện thoại 375×812 (đợt mobile native 2026-12-06): không trang, hộp thoại nào tràn ngang; ô nhập 16px; nút chính trong màn hình;
// thanh chọn nhiều, toast, dock không đè nhau; nhấn giữ mở menu ngữ cảnh.
import { test, expect } from '@playwright/test';
import { authFile } from './env.js';

test.use({ viewport: { width: 375, height: 812 }, isMobile: true, hasTouch: true, storageState: authFile('owner') });

const PAGES = ['/my-tasks', '/inbox', '/planner', '/schedule', '/projects', '/projects/new', '/search/results?q=a', '/timesheets',
    '/dashboard', '/trash', '/meetings/1', '/projects/1', '/my-tasks?view=documents', '/my-tasks?view=meetings'];
const TABS = ['Overview', 'Board', 'Gantt', 'Calendar', 'Dashboard', 'Documents', 'Messages', 'Meetings'];

// Phần tử thấy được mà lòi ra ngoài cửa sổ, trừ khi một khung cha có overflow (cuộn ngang, cắt) giữ nó lại.
async function overflowing(page) {
    return page.evaluate(() => {
        const vw = document.documentElement.clientWidth;
        const clipped = (el) => {
            for (let p = el.parentElement; p && p !== document.body; p = p.parentElement) {
                const s = getComputedStyle(p);
                // chỉ khung cuộn được mới tính; overflow hidden cắt mất nội dung thì vẫn là lỗi
                if (['auto', 'scroll'].includes(s.overflowX) && p.getBoundingClientRect().right <= vw + 1) return true;
            }
            return false;
        };
        const out = [];
        for (const el of document.body.querySelectorAll('*')) {
            const r = el.getBoundingClientRect();
            if (!r.width || !r.height || (r.right <= vw + 1 && r.left >= -1)) continue;
            const s = getComputedStyle(el);
            if (s.visibility === 'hidden' || el.closest('[inert], .rail:not(.rail-open), .sr-only')) continue;
            if (r.right <= 0 || r.left >= vw) continue; // nằm hẳn ngoài màn (ngăn kéo đóng, panel trượt)
            if (clipped(el)) continue;
            out.push(`${el.tagName.toLowerCase()}.${String(el.className).slice(0, 60)} [${Math.round(r.left)}–${Math.round(r.right)}]`);
        }
        return out.slice(0, 8);
    });
}

async function settle(page) {
    await page.waitForLoadState('load');
    await page.waitForTimeout(500);
}

test('không trang nào tràn ngang ở 375px', async ({ page }) => {
    test.setTimeout(120_000);
    const bad = {};
    for (const path of PAGES) {
        await page.goto(path);
        await settle(page);
        const o = await overflowing(page);
        if (o.length) bad[path] = o;
    }
    await page.goto('/projects/1');
    await settle(page);
    for (const tab of TABS) {
        await page.locator('[x-ref="tabs"] div.relative > button:not([role])', { hasText: tab }).first().click();
        await settle(page);
        const o = await overflowing(page);
        if (o.length) bad[`tab ${tab}`] = o;
    }
    expect(bad).toEqual({});
});

test('hộp thoại lớn phủ màn hình, không tràn, nút đóng trong màn hình', async ({ page }) => {
    await page.goto('/my-tasks');
    await settle(page);
    await page.evaluate(() => window.dispatchEvent(new CustomEvent('open-settings', { detail: 'profile' })));
    const dlg = page.getByRole('dialog', { name: 'Settings' });
    await expect(dlg).toBeVisible();
    await page.waitForTimeout(400);
    const box = await dlg.boundingBox();
    expect(box.x).toBe(0);
    expect(Math.round(box.width)).toBe(375);
    await expect(dlg.getByRole('button', { name: 'Close' })).toBeInViewport();
    expect(await overflowing(page)).toEqual([]);
});

// Hộp lớn khác: Project settings (cột trái thành tab cuộn ngang), Out of office
for (const [name, path, open] of [
    ['Project settings', '/projects/1', () => window.dispatchEvent(new CustomEvent('open-project-settings', { detail: 'details' }))],
    ['Out of office', '/my-tasks', () => window.dispatchEvent(new CustomEvent('open-away'))],
]) {
    test(`${name} phủ màn hình, không tràn`, async ({ page }) => {
        await page.goto(path);
        await settle(page);
        await page.evaluate(open);
        const dlg = page.locator('[role=dialog].sheet').filter({ visible: true }).first();
        await expect(dlg).toBeVisible();
        await page.waitForTimeout(400);
        expect(Math.round((await dlg.boundingBox()).width)).toBe(375);
        expect(await overflowing(page)).toEqual([]);
    });
}

test('ô nhập trên điện thoại cảm ứng cỡ chữ 16px (iOS không tự phóng to)', async ({ page }) => {
    await page.goto('/projects');
    await settle(page);
    const sizes = await page.evaluate(() => [...document.querySelectorAll('input:not([type=checkbox],[type=radio],[type=hidden]), textarea, select')]
        .filter((el) => el.getBoundingClientRect().width).map((el) => parseFloat(getComputedStyle(el).fontSize)));
    expect(sizes.length).toBeGreaterThan(0);
    expect(Math.min(...sizes)).toBeGreaterThanOrEqual(16);
});

test('nhấn giữ hàng việc mở menu ngữ cảnh', async ({ page }) => {
    await page.goto('/projects/1');
    await settle(page);
    const list = page.locator('[x-ref="tabs"] div.relative > button:not([role])', { hasText: 'List' }).first();
    await list.click();
    await settle(page);
    const row = page.locator('[role=row][data-row]').first();
    const b = await row.boundingBox();
    const at = { x: b.x + 150, y: b.y + b.height / 2 };
    await row.dispatchEvent('pointerdown', { pointerType: 'touch', isPrimary: true, clientX: at.x, clientY: at.y });
    await page.waitForTimeout(650);
    await row.dispatchEvent('pointerup', { pointerType: 'touch', isPrimary: true, clientX: at.x, clientY: at.y });
    await expect(page.getByRole('menu').filter({ visible: true }).first()).toBeVisible();
});

// Thanh Unscheduled của Planner phủ cả màn (rộng 320px cạnh lưới thì lưới chỉ còn ~55px); ngăn Lịch, ngăn lịch ngày không có
// nút › ở mép (đóng bằng nút trên thanh trên)
test('Unscheduled phủ màn hình, ngăn bên không có nút › ở mép', async ({ page }) => {
    await page.goto('/planner');
    await settle(page);
    await page.getByRole('button', { name: /^Unscheduled/ }).click();
    const tray = page.getByRole('complementary', { name: 'Unscheduled tasks' });
    await expect(tray).toBeVisible();
    const box = await tray.boundingBox();
    expect([Math.round(box.x), Math.round(box.width)]).toEqual([0, 375]);
    await page.getByRole('button', { name: 'Calendars', exact: true }).click();
    await expect(page.getByRole('complementary', { name: 'Calendars' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Hide calendars' })).toBeHidden();
    await page.getByRole('button', { name: "Today's schedule" }).click();
    await expect(page.locator('#day-panel')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Hide schedule' })).toBeHidden();
});

// Schedule điện thoại: Week là 3 ngày; Month chạm ô ngày mở Day ngày đó; tiêu đề không làm trang cuộn ngang
test('Schedule: Week 3 ngày, chạm ô Month mở Day', async ({ page }) => {
    await page.goto('/schedule?view=week');
    await settle(page);
    await expect(page.locator('.fc-col-header-cell')).toHaveCount(3);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(375);
    await page.goto('/schedule?view=month');
    await settle(page);
    const cell = page.locator('.fc-daygrid-day:not(.fc-day-other)').nth(10);
    const b = await cell.boundingBox();
    await page.touchscreen.tap(b.x + b.width / 2, b.y + b.height - 8);
    await expect(page.locator('[data-planner]')).toHaveAttribute('data-mode', 'day');
    await expect(page.locator('.fc-col-header-cell')).toHaveCount(1);
});
