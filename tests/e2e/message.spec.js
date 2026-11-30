import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

// Messages (UC04.08, BR04.06): thân soạn bằng editor ở tab Messages và ở Draft message của nút Create. Dự án 1 của seeder.
test.use({ storageState: authFile('owner') });

const posted = (page) => page.waitForResponse((r) => r.request().method() === 'POST' && /\/projects\/1\/messages$/.test(r.url()));

test('tab Messages và Draft message gửi chữ định dạng kèm @mention', async ({ page }) => {
    const title = uniq('E2E message');
    await page.goto('/projects/1?view=messages');
    await page.getByRole('button', { name: 'Send message to members' }).click();
    await page.getByLabel('Subject').first().fill(title);
    await page.locator('main .ProseMirror').first().click();
    await page.keyboard.press('Control+b');
    await page.keyboard.type('Bold');
    await page.keyboard.press('Control+b');
    await page.keyboard.type(' @');
    await page.getByRole('option').locator('visible=true').first().click();
    let sent = posted(page);
    await page.keyboard.press('Control+Enter');
    const tab = await (await sent).json();
    expect(tab.body).toContain('<strong>Bold</strong>');
    expect(tab.mentions.length).toBe(1);
    const card = page.locator('article').filter({ hasText: title });
    await expect(card.locator('.rte strong')).toHaveText('Bold');
    await expect(card.locator('[data-mention]')).toHaveCount(1);

    const dock = uniq('E2E dock');
    await page.getByRole('button', { name: 'Create' }).click();
    await page.getByRole('menuitem', { name: /Message/ }).click();
    const dlg = page.getByRole('dialog', { name: 'Draft message' });
    await dlg.locator('select').selectOption('1');
    await dlg.getByLabel('Subject').fill(dock);
    await dlg.locator('.ProseMirror').click();
    await page.keyboard.type('Hi ');
    await dlg.getByRole('button', { name: 'Mention a teammate' }).click();
    await page.getByRole('option').locator('visible=true').first().click();
    sent = posted(page);
    await dlg.getByRole('button', { name: 'Send' }).click();
    const j = await (await sent).json();
    expect(j.body).toMatch(/^<p>Hi <span data-mention="\d+">@/);
    expect(j.mentions.length).toBe(1);
    await expect(dlg).toHaveCount(0);
});
