import { test, expect } from '@playwright/test';
import { authFile } from './env.js';
import { uniq } from './helpers.js';

// BR05.02: hai người cùng sửa một page của dự án 1; người lưu sau chọn giữ gì. Không bản nào mất chữ.
test.describe.configure({ timeout: 60_000 }); // gõ thật, hai trình duyệt

const isSave = (r) => r.request().method() === 'PATCH' && /\/pages\/\d+$/.test(r.url());
const text = (page) => page.getByRole('textbox', { name: 'Page text' });
const dialog = (page) => page.getByRole('alertdialog', { name: 'This page was changed elsewhere' });

async function typeAndSave(page, s) {
    const saved = page.waitForResponse((r) => isSave(r) && (r.request().postData() || '').includes(s.slice(-6)));
    await text(page).click();
    await page.keyboard.press('Control+End');
    await page.keyboard.type(s);
    return (await saved).status();
}

async function open(browser) {
    const [a, b] = await Promise.all(['owner', 'editor'].map(async (r) => (await browser.newContext({ storageState: authFile(r) })).newPage()));
    await a.goto('/projects/1?view=documents');
    const title = uniq('E2E conflict');
    await a.getByRole('button', { name: 'Upload, add a link or a page' }).click();
    await a.getByRole('button', { name: /^New page/ }).click();
    const named = a.waitForResponse((r) => isSave(r) && r.request().postData().includes(title));
    await a.getByRole('textbox', { name: 'Page title' }).fill(title);
    await named;
    expect(await typeAndSave(a, 'base text')).toBe(200);
    await b.goto(a.url());
    await expect(text(b)).toContainText('base text');
    return { a, b, title };
}

test('ba lựa chọn khi lưu trên bản cũ: chép ra page mới, ghi đè, lấy bản mới', async ({ browser }) => {
    const { a, b, title } = await open(browser);

    // 1. Chép phần của mình ra page mới
    expect(await typeAndSave(a, ' fromowner')).toBe(200);
    expect(await typeAndSave(b, ' fromeditor')).toBe(409);
    await expect(dialog(b)).toContainText('fromowner');
    await dialog(b).getByRole('button', { name: /^Save my version as a new page/ }).click();
    await expect(b.getByRole('textbox', { name: 'Page title' })).toHaveValue(title + ' (my version)');
    await expect(text(b)).toContainText('fromeditor');
    await b.goto(a.url());
    await expect(text(b)).toContainText('fromowner');

    // 2. Đóng hộp: chữ còn, tự lưu dừng; mở lại từ thanh báo rồi ghi đè
    expect(await typeAndSave(a, ' second')).toBe(200);
    expect(await typeAndSave(b, ' overwrite')).toBe(409);
    await b.keyboard.press('Escape');
    await expect(dialog(b)).toBeHidden();
    await text(b).click();
    await b.keyboard.press('Control+End');
    await b.keyboard.type(' more');
    await b.waitForTimeout(1500);
    await b.getByRole('button', { name: 'Choose what to keep' }).click();
    const over = b.waitForResponse(isSave);
    await dialog(b).getByRole('button', { name: /^Overwrite with my version/ }).click();
    expect((await over).status()).toBe(200);
    await expect(dialog(b)).toBeHidden();

    // 3. Người kia giờ cầm bản cũ: lấy bản mới
    expect(await typeAndSave(a, ' discarded')).toBe(409);
    await dialog(a).getByRole('button', { name: /^Use the newer version/ }).click();
    await expect(text(a)).toContainText('overwrite more');
    await expect(text(a)).not.toContainText('discarded');
    expect(await typeAndSave(a, ' after')).toBe(200); // lưu tiếp bình thường
});

test('gõ nhanh một mình, mất mạng rồi có lại: không báo nhầm, không mất chữ', async ({ browser }) => {
    const { a } = await open(browser);
    const codes = [];
    a.on('response', (r) => isSave(r) && codes.push(r.status()));
    await text(a).click();
    for (let i = 0; i < 12; i++) {
        await a.keyboard.type('word' + i + ' ', { delay: 20 });
        await a.waitForTimeout(250);
    }
    await expect.poll(() => codes.length).toBeGreaterThan(2);

    await a.context().setOffline(true);
    await a.keyboard.type('offline ');
    await a.waitForTimeout(1500);
    const back = a.waitForResponse(isSave);
    await a.context().setOffline(false);
    expect((await back).status()).toBe(200);

    // Mất phản hồi: máy chủ đã lưu nhưng trình duyệt không nhận được, gõ tiếp vẫn lưu
    let lost = false;
    await a.route(/\/pages\/\d+$/, async (route) => {
        if (lost) return route.continue();
        lost = true;
        await route.fetch();
        await route.abort();
    });
    await a.keyboard.type('lost ');
    await a.waitForTimeout(1500);
    await a.keyboard.type('found ');
    await a.waitForTimeout(1500);
    await expect(dialog(a)).toBeHidden();
    await a.reload();
    await expect(text(a)).toContainText('word11 offline lost found');
});
