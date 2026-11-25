import { test, expect } from '@playwright/test';
import { authFile } from './env.js';

// Mỗi trang: không response >= 500, không console error, không pageerror, và main đã có nội dung.
const PAGES = [
    ['owner', '/my-tasks'], ['owner', '/inbox'], ['owner', '/planner'], ['owner', '/schedule'], ['owner', '/projects'],
    ['owner', '/my-tasks?view=documents'], ['owner', '/settings/account'], ['owner', '/settings/apps'], ['owner', '/dashboard'],
    ['admin', '/admin/users'],
];

for (const [role, path] of PAGES) {
    test.describe(`${role} ${path}`, () => {
        test.use({ storageState: authFile(role) });

        test('mở được, không lỗi 5xx và không lỗi console', async ({ page }) => {
            const problems = [];
            page.on('response', (r) => r.status() >= 500 && problems.push(`HTTP ${r.status()} ${r.url()}`));
            page.on('console', (m) => m.type() === 'error' && problems.push(`console: ${m.text()}`));
            page.on('pageerror', (e) => problems.push(`pageerror: ${e.message}`));

            const res = await page.goto(path);
            expect(res.status()).toBeLessThan(400);
            await expect(page.locator('main')).toContainText(/\S/);
            await page.waitForLoadState('networkidle');
            expect(problems).toEqual([]);
        });
    });
}
