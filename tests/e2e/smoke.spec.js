import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { authFile } from './env.js';

// Mỗi trang: không response >= 500, không console error, không pageerror, main đã có nội dung,
// và không có loại lỗi a11y (axe, WCAG A/AA) nào ngoài danh sách đã biết ở a11y-baseline.json.
const PAGES = [
    ['owner', '/my-tasks'], ['owner', '/inbox'], ['owner', '/planner'], ['owner', '/schedule'], ['owner', '/projects'],
    ['owner', '/my-tasks?view=documents'], ['owner', '/settings/account'], ['owner', '/settings/apps'], ['owner', '/dashboard'],
    ['owner', '/my-tasks?view=meetings'], ['owner', '/projects/1?view=meetings'], ['owner', '/meetings/1'], // 2026-11-26: view Meetings, meeting mẫu của seeder
    ['owner', '/profile'], ['owner', '/settings/inbox-address'], // 2026-11-28: địa chỉ chung (Email forwarding); 2026-11-29 email phụ ở /settings/account
    ['owner', '/timesheets'], ['owner', '/projects/1?view=workload'], ['owner', '/projects/1?view=overview'], ['owner', '/projects/new'], // 2026-11-30: BR04.11, BR04.07, BR04.14
    ['admin', '/admin/users'],
];

// A11Y_UPDATE=1 npm run e2e ghi lại danh sách đã biết (chỉ làm khi cố ý chấp nhận lỗi cũ).
const BASELINE = 'tests/e2e/a11y-baseline.json';
const UPDATE = process.env.A11Y_UPDATE === '1';
const readBaseline = () => (existsSync(BASELINE) ? JSON.parse(readFileSync(BASELINE, 'utf8')) : {});

// Light mode (2026-11-26): theme mặc định theo hệ điều hành, nên chạy mỗi trang ở cả hai theme (tương phản khác nhau).
for (const [role, path] of PAGES) for (const colorScheme of ['light', 'dark']) {
    test.describe(`${role} ${path} ${colorScheme}`, () => {
        test.use({ storageState: authFile(role), colorScheme });

        test('mở được, không lỗi 5xx, không lỗi console, không lỗi a11y mới', async ({ page }) => {
            const problems = [];
            page.on('response', (r) => r.status() >= 500 && problems.push(`HTTP ${r.status()} ${r.url()}`));
            page.on('console', (m) => m.type() === 'error' && problems.push(`console: ${m.text()}`));
            page.on('pageerror', (e) => problems.push(`pageerror: ${e.message}`));

            const res = await page.goto(path);
            expect(res.status()).toBeLessThan(400);
            await expect(page.locator('main')).toContainText(/\S/);
            await page.waitForLoadState('networkidle');
            expect(problems).toEqual([]);

            const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
            const found = [...new Set(violations.map((v) => v.id))].sort();
            await test.info().attach('axe.json', { body: JSON.stringify(violations, null, 2), contentType: 'application/json' });
            if (UPDATE) {
                writeFileSync(BASELINE, JSON.stringify({ ...readBaseline(), [path]: found }, null, 2) + '\n');

                return;
            }
            const known = readBaseline()[path] ?? [];
            const fresh = violations.filter((v) => !known.includes(v.id))
                .map((v) => `${v.id} (${v.impact}): ${v.help}. ${v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | ')}`);
            expect(fresh, 'Lỗi a11y mới (xem tệp đính kèm axe.json trong báo cáo)').toEqual([]);
        });
    });
}
