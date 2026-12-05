import { test, expect } from '@playwright/test';
import { authFile } from './env.js';

// 2026-11-26, Meeting: biên bản mẫu của seeder (Sprint planning, dự án IS207) và luồng duyệt việc gợi ý (Add, Dismiss).
// Không gọi Google, Gemini: dữ liệu đã có sẵn trong DB E2E.
test.use({ storageState: authFile('owner') });

// Bước 14–16: Upcoming chỉ hiện cuộc họp (sự kiện có link Meet của seeder), Join, ẩn kèm Undo; nút lịch mở Settings tại chỗ
test('Upcoming chỉ hiện cuộc họp, ẩn rồi Undo, Manage calendars mở Settings ngay trên view', async ({ page }) => {
    await page.goto('/my-tasks?view=meetings');
    const up = page.getByRole('region', { name: /Upcoming meetings/ });
    await expect(up.getByText('Design review')).toBeVisible();
    await expect(up.getByText('IS207 Lecture')).toHaveCount(0); // buổi học không có link họp, không có khách mời
    await expect(up.getByRole('link', { name: 'Join Design review' })).toHaveAttribute('href', 'https://meet.google.com/abc-defg-hij');

    await up.getByRole('button', { name: 'Actions for Design review' }).click();
    await up.getByRole('menuitem', { name: 'Hide' }).click();
    await expect(up.getByText('Design review')).toHaveCount(0);
    await page.getByRole('button', { name: /^Undo/ }).click();
    await expect(up.getByText('Design review')).toBeVisible();

    // Upcoming trống (đã có lịch): Manage calendars mở hộp Settings › Integrations, không rời view Meetings
    await up.getByRole('button', { name: 'Actions for Design review' }).click();
    await up.getByRole('menuitem', { name: 'Hide' }).click();
    await up.getByRole('button', { name: 'Manage calendars' }).click();
    await expect(page.getByRole('dialog', { name: 'Settings' }).getByText('UIT Courses')).toBeVisible();
    await expect(page).toHaveURL(/view=meetings/);
    await page.keyboard.press('Escape');
    await page.keyboard.press('Control+z'); // toast Undo còn giữ: trả sự kiện về cho các test sau
});

// BR11.11: Add to project ở Upcoming của My tasks, cuộc họp hiện ở Upcoming của dự án, Biên tập bỏ ra được. Không gọi Google.
test('Add to project đưa cuộc họp vào Upcoming của dự án, bỏ ra thì mất', async ({ page }) => {
    await page.goto('/my-tasks?view=meetings');
    const up = page.getByRole('region', { name: /Upcoming meetings/ });
    await up.getByRole('button', { name: 'Actions for Design review' }).click();
    await up.getByRole('menuitem', { name: 'Add to project…' }).click();
    const dlg = page.getByRole('dialog', { name: 'Add to project' });
    await dlg.getByRole('combobox', { name: 'Project' }).selectOption({ index: 1 });
    const name = (await dlg.getByRole('combobox', { name: 'Project' }).locator('option:checked').textContent()).trim();
    await dlg.getByRole('button', { name: 'Add', exact: true }).click();
    await expect(up.getByRole('link', { name })).toBeVisible(); // nhãn dự án trên dòng

    await up.getByRole('link', { name }).click();
    const pup = page.getByRole('region', { name: /Upcoming meetings/ });
    await expect(pup.getByText('Design review')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Schedule meeting' })).toBeVisible();
    page.once('dialog', (d) => d.accept());
    await pup.getByRole('button', { name: 'Actions for Design review' }).click();
    await pup.getByRole('menuitem', { name: 'Remove from project' }).click();
    await expect(pup.getByText('Design review')).toHaveCount(0);
});

test('biên bản hiện ở view Meetings, Add một gợi ý thành việc của dự án, Dismiss gợi ý còn lại', async ({ page }) => {
    // My tasks gom meeting của mọi dự án mình tham gia (tab Previous meetings)
    await page.goto('/my-tasks?view=meetings');
    await expect(page.getByRole('link', { name: /Sprint planning/ })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Upcoming meetings' })).toBeVisible(); // như Home của Asana
    await page.getByRole('button', { name: 'Meeting settings' }).click();
    await expect(page.getByText('not Vietnamese', { exact: false })).toBeVisible();
    await page.keyboard.press('Escape');
    await page.getByRole('button', { name: 'Actions for Sprint planning' }).click();
    await expect(page.getByRole('menuitem', { name: 'Open' })).toBeVisible();
    await page.keyboard.press('Escape');

    await page.goto('/projects/1?view=meetings');
    await page.getByRole('link', { name: /Sprint planning/ }).click();
    await expect(page.locator('main a[href="/projects/1?view=meetings"]')).toBeVisible(); // nút quay lại về view của dự án

    await expect(page.getByRole('heading', { name: 'Sprint planning' })).toBeVisible();
    await expect(page.getByText('AI summary')).toBeVisible();
    await expect(page.getByText('Finish the ERD before Friday')).toBeVisible(); // mục Decisions của biên bản

    const first = page.getByRole('listitem').filter({ has: page.getByRole('textbox', { name: 'Task name' }) }).first();
    await first.getByRole('textbox', { name: 'Task name' }).fill('Finish the ERD (v2)');
    await first.getByRole('button', { name: 'Add', exact: true }).click();
    await expect(page.getByRole('link', { name: 'Finish the ERD (v2)' })).toBeVisible();

    await page.getByRole('button', { name: 'Dismiss Review the use cases' }).click();
    await expect(page.getByRole('textbox', { name: 'Task name' })).toHaveCount(0);

    // Việc mới nằm trong dự án và mở đúng panel
    await page.getByRole('link', { name: 'Finish the ERD (v2)' }).click();
    await expect(page).toHaveURL(/\/projects\/1/); // ?task= mở panel rồi taskView ghi lại địa chỉ, nên kiểm panel
    await expect(page.getByRole('complementary', { name: 'Task details' }).getByRole('textbox', { name: 'Task title' })).toHaveValue('Finish the ERD (v2)');

    // Show transcript: bản chép lời chỉ đọc, thu gọn mặc định
    await page.goto('/meetings/1');
    await expect(page.getByText("Let's plan this sprint.", { exact: false })).toBeHidden(); // thu gọn mặc định
    await page.getByRole('button', { name: 'Show transcript' }).click();
    await expect(page.getByText("Let's plan this sprint.", { exact: false })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Hide transcript' })).toHaveAttribute('aria-expanded', 'true');
});

// Lọc Participants "contains any" (như Asana): chọn người dự thì chỉ còn meeting có người đó; Me là mình; chip ✕ bỏ chọn.
// DB E2E chỉ có một meeting: thêm một dòng giả (người dự là người lạ) vào trả lời của GET /meetings để thấy dòng bị lọc đi.
test('lọc meeting theo người dự', async ({ page }) => {
    await page.route('**/meetings', async (route) => {
        const res = await route.fetch();
        const d = await res.json();
        d.meetings.push({ ...d.meetings[0], id: 999999, title: 'Mentor call', participants: ['mentor'], mine: false });
        await route.fulfill({ response: res, json: d });
    });
    await page.goto('/my-tasks?view=meetings');
    const sprint = page.getByRole('row', { name: /Sprint planning/ });
    const mentor = page.getByRole('row', { name: /Mentor call/ });
    await expect(mentor).toBeVisible();
    await page.getByRole('button', { name: 'Filter' }).click();
    const box = page.getByRole('combobox', { name: /Participants/ });
    const list = page.getByRole('listbox', { name: /Participants/ });
    await box.fill('Quan');
    await list.getByRole('option', { name: /Quan Tran/ }).click();
    await expect(page.getByRole('button', { name: 'Filters: 1' })).toBeVisible();
    await expect(sprint).toBeVisible();
    await expect(mentor).toHaveCount(0);

    // bàn phím: gõ, mũi tên, Enter thêm người thứ hai (contains any: cả hai dòng hiện)
    await box.fill('ment');
    await box.press('Enter');
    await expect(mentor).toBeVisible();
    await page.getByRole('button', { name: 'Remove Quan Tran' }).click();
    await expect(sprint).toHaveCount(0);

    await page.getByRole('button', { name: 'Remove mentor' }).click();
    await box.fill('');
    await expect(list.getByRole('option', { name: /Lan Nguyen/ })).toHaveCount(0); // chính mình: dòng Me
    await list.getByRole('option', { name: 'Me', exact: true }).click();
    await expect(sprint).toBeVisible();
    await expect(mentor).toHaveCount(0);
    await box.fill('nobody');
    await expect(page.getByText('No matches')).toBeVisible();
    await page.getByRole('button', { name: 'Clear filters' }).click();
    await expect(mentor).toBeVisible();
});
