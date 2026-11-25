import { expect } from '@playwright/test';

// Đăng nhập hai bước: #l-email → Continue → #l-pass → Log in.
export async function login(page, email, password) {
    await page.goto('/login');
    await page.locator('#l-email').fill(email);
    await page.getByRole('button', { name: 'Continue' }).click();
    await page.locator('#l-pass').fill(password);
    await page.getByRole('button', { name: 'Log in', exact: true }).click();
    await expect(page).not.toHaveURL(/\/login/);
}

// locator.dragTo không kích hoạt kéo thả HTML5 của trang: tự phát chuỗi sự kiện với một DataTransfer chung.
export async function dragHtml5(source, target) {
    const dt = await source.page().evaluateHandle(() => new DataTransfer());
    const src = await source.elementHandle(); // giữ phần tử: sau khi thả, nguồn có thể đã biến khỏi danh sách (vd. khay Unscheduled)
    await src.dispatchEvent('dragstart', { dataTransfer: dt });
    await target.dispatchEvent('dragover', { dataTransfer: dt });
    await target.dispatchEvent('drop', { dataTransfer: dt });
    await src.dispatchEvent('dragend', { dataTransfer: dt }).catch(() => {});
}

// Tên có dấu thời gian để mỗi lần chạy không đụng dữ liệu cũ.
export const uniq = (p) => `${p} ${Date.now().toString(36)}`;

// Tạo việc cá nhân ở My tasks bằng form thêm nhanh, chờ máy chủ lưu.
export async function createMyTask(page, title) {
    await page.goto('/my-tasks');
    await page.getByRole('button', { name: 'Add task', exact: true }).first().click();
    const name = page.getByRole('textbox', { name: 'Task name' });
    await name.fill(title);
    const saved = page.waitForResponse((r) => r.request().method() === 'POST' && /\/tasks$/.test(r.url()));
    await name.press('Enter');
    expect((await saved).ok()).toBeTruthy();
}
