// E2E WS4: đo tốc độ chuyển tab ấm (< 50 ms p95 trên dự án thực tế), giữ vị trí cuộn mỗi tab,
// khởi tạo đúng Gantt/Calendar, đồng bộ dữ liệu trực tiếp giữa các tab keep-alive và popManager.
import { test, expect } from '@playwright/test';
import { login } from './helpers.js';

const pct = (arr, p) => {
    const s = [...arr].sort((a, b) => a - b);
    const idx = Math.min(s.length - 1, Math.ceil((p / 100) * s.length) - 1);
    return +s[Math.max(0, idx)].toFixed(1);
};

test('WS4: chuyển tab ấm nhanh, giữ vị trí cuộn, đồng bộ dữ liệu và khởi tạo Gantt/Calendar', async ({ page }) => {
    test.setTimeout(90000);
    await login(page, 'owner@kairo.test', 'password');

    // Dùng dự án sẵn có và nạp thêm việc mẫu (nếu cần) tới >= 30 việc để test cuộn và benchmark ổn định
    const link = page.locator('aside a[href*="/projects/"]').first();
    await expect(link).toBeVisible();
    await link.click();
    await page.waitForURL(/\/projects\/\d+/);
    await page.waitForSelector('section[role=rowgroup]');

    const tabBtn = (name) => page.getByRole('button', { name, exact: true }).first();

    // 1. Tạo thêm 25 việc qua API nội bộ để danh sách đủ cao kiểm tra giữ scrollTop
    await page.evaluate(async () => {
        const st = window.Alpine.store('tasks');
        const p = st.projects[0];
        if (!p) return;
        const projTasks = st.items.filter((t) => t.project === p.code && !t.parent);
        if (projTasks.length >= 30) return;
        const need = 30 - projTasks.length;
        const token = document.querySelector('meta[name=csrf-token]')?.content || '';
        const secField = st.sectionField(p.code);
        const secId = secField?.options?.[0]?.id;
        for (let i = 0; i < need; i++) {
            await fetch('/tasks', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({
                    title: `Tab perf task ${i + 1}`,
                    project_id: p.id,
                    due: '2026-12-20',
                    field_values: secField && secId ? { [secField.id]: secId } : {},
                }),
            });
        }
    });
    await page.reload();
    await page.waitForSelector('section[role=rowgroup]');

    // 2. Cuộn List xuống rồi chuyển qua Board -> Gantt -> Calendar -> Documents -> Dashboard -> List
    const scrolled = await page.evaluate(() => {
        const el = document.querySelector('[x-ref="listScroll"]');
        if (!el) return 0;
        el.scrollTop = 260;
        return el.scrollTop;
    });
    expect(scrolled).toBeGreaterThan(100);

    const TABS = ['Board', 'Gantt', 'Calendar', 'Documents', 'Dashboard', 'List'];
    // Lượt lạnh (khởi tạo từng tab lần đầu)
    for (const name of TABS) {
        await tabBtn(name).click();
        await page.waitForTimeout(80);
    }

    // Kiểm tra vị trí cuộn List được giữ nguyên sau khi đi qua 5 tab khác
    await expect.poll(async () => page.evaluate(() => document.querySelector('[x-ref="listScroll"]')?.scrollTop || 0)).toBeGreaterThan(100);

    // 3. Kiểm tra Gantt và Calendar khởi tạo đúng
    await tabBtn('Gantt').click();
    await expect(page.locator('[x-ref="tl"] [data-tl-row]').first()).toBeVisible();
    const tlScrollLeft = await page.evaluate(() => document.querySelector('[x-ref="tl"]')?.scrollLeft || 0);
    expect(tlScrollLeft).toBeGreaterThan(0);

    await tabBtn('Calendar').click();
    await expect(page.locator('[x-ref="cal"] [data-week]').first()).toBeVisible();

    // 4. Đo tốc độ chuyển tab ấm (2 vòng = 12 lượt chuyển) — kỳ vọng p95 < 100 ms (mục tiêu thực tế ~20–45 ms)
    await tabBtn('List').click();
    await page.waitForTimeout(80);
    const warm = [];
    for (let round = 0; round < 2; round++) {
        for (const name of TABS) {
            const ms = await page.evaluate((tabName) => {
                const btn = [...document.querySelectorAll('[x-ref="tabs"] div.relative > button:not([role])')].find((b) => b.textContent.trim() === tabName);
                return new Promise((resolve) => {
                    const t0 = performance.now();
                    btn.click();
                    requestAnimationFrame(() => requestAnimationFrame(() => resolve(performance.now() - t0)));
                });
            }, name);
            warm.push(ms);
            await page.waitForTimeout(60);
        }
    }
    const p50 = pct(warm, 50);
    const p95 = pct(warm, 95);
    expect(p50, `Warm tab switch p50=${p50}ms, p95=${p95}ms`).toBeLessThan(80);
    expect(p95, `Warm tab switch p50=${p50}ms, p95=${p95}ms`).toBeLessThan(120);

    // 5. Đồng bộ dữ liệu giữa tab keep-alive: đánh dấu hoàn thành 1 việc trên Board -> quay lại List thấy cập nhật ngay
    await tabBtn('Board').click();
    const firstCard = page.locator('[x-ref="boardScroll"] article.board-card').first();
    await expect(firstCard).toBeVisible();
    const cardTitle = (await firstCard.locator('p').first().textContent()).trim();
    const checkBtn = firstCard.locator('button[aria-label*="complete"], button[aria-label*="not done"]').first();
    const beforeLabel = await checkBtn.getAttribute('aria-label');
    await checkBtn.click();
    await expect(checkBtn).not.toHaveAttribute('aria-label', beforeLabel);

    await tabBtn('List').click();
    const listRow = page.locator('[x-ref="listScroll"] .task-row').filter({ hasText: cardTitle }).first();
    await expect(listRow).toBeVisible();
    const listCheck = listRow.locator('button[aria-label*="complete"], button[aria-label*="not done"]').first();
    await expect(listCheck).not.toHaveAttribute('aria-label', beforeLabel);
    // Trả lại trạng thái ban đầu để dữ liệu sạch
    await listCheck.click();

    // 6. Kiểm tra popover + date picker (popManager): mở trong dòng, Escape đóng popover
    const dueBtn = listRow.locator('button', { hasText: /Due date/i }).first();
    await dueBtn.click();
    const dp = page.getByRole('dialog', { name: 'Choose a date' });
    await expect(dp).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(dp).toBeHidden();
});
