import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

// Budget (UC07.03, BR07.03): chỉ sếp đặt và thấy. Dự án 1 của seeder.
test.use({ storageState: authFile('owner') });

const sent = (page, method, path) => page.waitForResponse((r) => r.request().method() === method && path.test(r.url()));
const csrf = (page) => page.locator('meta[name=csrf-token]').getAttribute('content');
async function call(page, method, url, data) {
    const r = await page.request.fetch(url, { method, data, headers: { 'X-CSRF-TOKEN': await csrf(page), Accept: 'application/json' } });
    expect(r.ok(), `${method} ${url} ${r.status()}`).toBeTruthy();
    return r.json();
}

test('sếp bật Budget, nhập số và đơn giá, thấy vượt; nhân viên không thấy tiền; tắt thì khối biến mất', async ({ page, browser }) => {
    test.setTimeout(90_000);
    await page.goto('/projects/1');
    await call(page, 'PATCH', '/projects/1', { time_tracking: true });
    const { id } = await call(page, 'POST', '/tasks', { title: uniq('E2E budget'), project_id: 1 });
    await call(page, 'POST', `/tasks/${id}/time`, { minutes: 120 });

    await page.goto('/projects/1?view=dashboard');
    const budget = page.getByRole('region', { name: 'Budget' });
    await expect(page.getByRole('region', { name: 'Time by member' })).toBeVisible();
    await expect(budget).toBeHidden();

    await page.getByRole('button', { name: 'Project actions' }).click();
    await page.getByRole('menuitem', { name: 'Edit project settings' }).click();
    await page.getByRole('button', { name: 'Time & budget' }).click();
    let saved = sent(page, 'PUT', /\/projects\/1\/budget$/);
    await page.getByRole('switch', { name: 'Budget' }).check();
    expect((await saved).ok()).toBeTruthy();
    const close = page.getByRole('button', { name: 'Close', exact: true }).locator('visible=true');
    await close.click();
    await budget.getByRole('button', { name: 'Set budget' }).click(); // chưa nhập số: khối có nút mở tab Time & budget

    for (const [label, value] of [['Budget amount', '150000'], ['Hourly rate of Lan Nguyen', '100000']]) {
        saved = sent(page, 'PUT', /\/projects\/1\/budget$/);
        await page.getByLabel(label).fill(value);
        await page.getByLabel(label).press('Tab');
        expect((await saved).ok()).toBeTruthy();
    }
    await expect(page.getByText('₫150,000', { exact: true }).locator('visible=true').first()).toBeVisible();
    await page.mouse.move(0, 0);
    await page.waitForTimeout(400);
    const axe = async (part) => (await new AxeBuilder({ page }).include(part).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze()).violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(' | ')}`);
    expect(await axe('[role=dialog][aria-labelledby=ps-title]')).toEqual([]);
    await close.click();

    await expect(budget).toContainText('Over budget');
    await expect(budget).toContainText('₫200,000');
    await expect(page.getByRole('region', { name: 'Cost over time' })).toBeVisible();
    await expect(page.getByRole('region', { name: 'Time by member' }).getByRole('row').filter({ hasText: 'Lan Nguyen' })).toContainText('₫200,000');
    await page.waitForTimeout(700);
    expect(await axe('main')).toEqual([]);

    const editor = await browser.newContext({ storageState: authFile('editor') });
    try {
        const ep = await editor.newPage();
        await ep.goto('/projects/1?view=dashboard');
        const time = ep.getByRole('region', { name: 'Time by member' });
        await expect(time.getByRole('row').filter({ hasText: 'Lan Nguyen' })).toContainText('2h');
        await expect(ep.getByRole('region', { name: 'Budget' })).toHaveCount(0);
        await expect(time.getByRole('columnheader', { name: 'Cost' })).toHaveCount(0);
        expect((await ep.request.get('/projects/1/budget', { headers: { Accept: 'application/json' } })).status()).toBe(403);
        expect(await ep.content()).not.toContain('200,000');
    } finally {
        await editor.close();
    }

    await call(page, 'PUT', '/projects/1/budget', { enabled: false });
    await page.reload();
    await expect(page.getByRole('region', { name: 'Time by member' })).toBeVisible();
    await expect(budget).toBeHidden();
    await call(page, 'PATCH', '/projects/1', { time_tracking: false });
});
