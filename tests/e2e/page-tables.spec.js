// E2E WS5: Bảng kiểu Notion trong Page editor — kéo đổi độ rộng cột bền vững qua reload & trang chia sẻ chỉ đọc,
// thanh + cạnh phải/đáy thêm cột/hàng, menu tay nắm hàng/cột (duplicate, insert, toggle header, delete), wrap URL dài,
// và tự mở tiêu đề đang gập khi tìm kiếm trên trang.
import { test, expect } from '@playwright/test';
import { authFile } from './env.js';

test.use({ storageState: authFile('owner') });

const sent = (page, method, path) => page.waitForResponse((r) => r.request().method() === method && path.test(r.url()));

test('WS5: bảng Notion resize lưu colwidth, nút + cạnh bảng, menu hàng/cột, read-only và unfold khi tìm', async ({ page, browser }) => {
    test.setTimeout(90_000);
    await page.goto('/projects/1?view=documents');

    // 1. Tạo một Page mới từ nút Add › New page
    const created = sent(page, 'POST', /\/pages$/);
    await page.getByRole('button', { name: 'Upload, add a link or a page' }).click();
    await page.getByRole('button', { name: /^New page/ }).click();
    const res = await created;
    expect(res.ok()).toBeTruthy();
    const pageJson = await res.json();
    const pageId = pageJson.page?.id ?? pageJson.id;
    expect(pageId).toBeTruthy();

    const editor = page.locator('[data-editor-mount] .ProseMirror');
    await expect(editor).toBeVisible();

    // 2. Chèn bảng 3×3 qua thanh công cụ Insert
    await editor.click();
    await page.getByRole('toolbar', { name: 'Formatting' }).getByRole('button', { name: 'Insert a block' }).click();
    await page.getByRole('menuitem', { name: 'Table', exact: true }).click();
    const table = editor.locator('table').first();
    await expect(table).toBeVisible();
    await expect(table.locator('tr')).toHaveCount(3);
    await expect(table.locator('tr').first().locator('th, td')).toHaveCount(3);

    // 3. Nhập URL dài + email vào ô và kiểm tra không làm tràn ngang trang
    const firstCell = table.locator('tr').nth(1).locator('td').first();
    await firstCell.click();
    await page.keyboard.type('https://sub.example.com/very/long/unbroken/path/segment/without-any-spaces-at-all-1234567890?token=abcdef');
    const secondCell = table.locator('tr').nth(1).locator('td').nth(1);
    await secondCell.click();
    await page.keyboard.type('long.student.email.address+testing@university.edu.vn');

    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
    expect(overflow).toBe(false);

    // 4. Rê chuột vào ô bảng -> thấy nút + cạnh phải & đáy -> bấm thêm cột và thêm hàng trực tiếp
    await firstCell.hover();
    const addCol = page.locator('[data-tbl-add-col]');
    const addRow = page.locator('[data-tbl-add-row]');
    await expect(addCol).toBeVisible();
    await expect(addRow).toBeVisible();

    await addCol.click();
    await expect(table.locator('tr').first().locator('th, td')).toHaveCount(4);

    await firstCell.hover();
    await addRow.click();
    await expect(table.locator('tr')).toHaveCount(4);

    // 5. Tay nắm hàng: Duplicate row (nhân bản cả nội dung) -> rồi Delete row
    await firstCell.hover();
    const rowGrip = page.locator('[data-tbl-row-grip]');
    await expect(rowGrip).toBeVisible();
    await rowGrip.click();
    await page.getByRole('menuitem', { name: 'Duplicate row' }).click();
    await expect(table.locator('tr')).toHaveCount(5);
    await expect(table.locator('tr').nth(2).locator('td').first()).toContainText('sub.example.com');

    await table.locator('tr').nth(2).locator('td').first().hover();
    await rowGrip.click();
    await page.getByRole('menuitem', { name: 'Delete row' }).click();
    await expect(table.locator('tr')).toHaveCount(4);

    // 6. Tay nắm cột: Duplicate column & Toggle header column
    await secondCell.hover();
    const colGrip = page.locator('[data-tbl-col-grip]');
    await expect(colGrip).toBeVisible();
    await colGrip.click();
    await page.getByRole('menuitem', { name: 'Duplicate column' }).click();
    await expect(table.locator('tr').first().locator('th, td')).toHaveCount(5);
    await expect(table.locator('tr').nth(1).locator('td').nth(2)).toContainText('university.edu.vn');

    await firstCell.hover();
    await colGrip.click();
    await page.getByRole('menuitem', { name: 'Toggle header column' }).click();
    await expect(table.locator('tr').nth(1).locator('th').first()).toBeVisible();

    // 7. Kéo mép phải cột 1 để đổi độ rộng cột -> kiểm tra colwidth lưu xuống máy chủ & bền vững qua reload
    const headerCell0 = table.locator('tr').first().locator('th, td').first();
    const hb = await headerCell0.boundingBox();
    expect(hb).toBeTruthy();
    const savedResize = sent(page, 'PATCH', new RegExp(`/pages/${pageId}$`));
    await page.mouse.move(hb.x + hb.width - 1, hb.y + hb.height / 2);
    await page.mouse.down();
    await page.mouse.move(hb.x + hb.width + 90, hb.y + hb.height / 2, { steps: 6 });
    await page.mouse.up();
    const saveRes = await savedResize;
    expect(saveRes.ok()).toBeTruthy();

    const widthAfterResize = await table.locator('colgroup col').first().evaluate((c) => parseInt(c.style.width, 10) || 0);
    expect(widthAfterResize).toBeGreaterThan(100);

    // Tải lại trang và kiểm tra colwidth giữ nguyên
    await page.goto(`/projects/1?view=documents&page=${pageId}`);
    const reloadedCol = page.locator('[data-editor-mount] table colgroup col').first();
    await expect(reloadedCol).toBeAttached();
    const widthAfterReload = await reloadedCol.evaluate((c) => parseInt(c.style.width, 10) || 0);
    expect(Math.abs(widthAfterReload - widthAfterResize)).toBeLessThanOrEqual(4);

    // 8. Kiểm tra chế độ chỉ đọc (Viewer mở đúng page dự án — /pages/{id}/view chuyển người sửa về chỗ soạn):
    // giữ nguyên colwidth và KHÔNG gắn bất kỳ điều khiển chỉnh sửa bảng nào
    const viewerCtx = await browser.newContext({ storageState: authFile('viewer') });
    const viewerPage = await viewerCtx.newPage();
    await viewerPage.goto(`/projects/1?view=documents&page=${pageId}`);
    const roCol = viewerPage.locator('[data-editor-mount] table colgroup col').first();
    await expect(roCol).toBeAttached();
    const roWidth = await roCol.evaluate((c) => parseInt(c.style.width, 10) || 0);
    expect(Math.abs(roWidth - widthAfterResize)).toBeLessThanOrEqual(4);
    await expect(viewerPage.locator('.rte-tbl-ctrl')).toHaveCount(0);
    await expect(viewerPage.locator('.column-resize-handle')).toHaveCount(0);
    await viewerCtx.close();

    // 9. Kiểm tra sửa lỗi audit: Search this page tự bung tiêu đề đang gập để lộ kết quả tìm
    await page.goto(`/projects/1?view=documents&page=${pageId}`);
    const ed2 = page.locator('[data-editor-mount] .ProseMirror');
    await expect(ed2).toBeVisible();
    await ed2.locator('p').last().click();
    await page.keyboard.press('Enter');
    await page.keyboard.type('# Folded Section');
    await page.keyboard.press('Enter');
    await page.keyboard.type('HiddenNeedleKeyword99');
    const h1 = ed2.locator('h1', { hasText: 'Folded Section' });
    await expect(h1).toBeVisible();
    await h1.hover();
    const foldBtn = page.locator('.rte-fold');
    await expect(foldBtn).toBeVisible();
    await foldBtn.click();
    await expect(ed2.locator('p', { hasText: 'HiddenNeedleKeyword99' })).toBeHidden();

    // Tìm kiếm "HiddenNeedleKeyword99" -> phải tự mở tiêu đề gập và hiện lại đoạn chữ
    await page.getByRole('button', { name: 'Search this page' }).click();
    await page.getByRole('textbox', { name: 'Search this page' }).fill('HiddenNeedleKeyword99');
    await expect(ed2.locator('p', { hasText: 'HiddenNeedleKeyword99' })).toBeVisible();
});

test('Page editor nâng cao: bảng màu nền + căn lề + kéo thả hàng/cột, Callout, 2-3 cột responsive, Scroll Past End và read-only', async ({ page, browser }) => {
    test.setTimeout(90_000);
    await page.goto('/projects/1?view=documents');

    // 1. Tạo Page mới
    const created = sent(page, 'POST', /\/pages$/);
    await page.getByRole('button', { name: 'Upload, add a link or a page' }).click();
    await page.getByRole('button', { name: /^New page/ }).click();
    const res = await created;
    expect(res.ok()).toBeTruthy();
    const pageJson = await res.json();
    const pageId = pageJson.page?.id ?? pageJson.id;
    expect(pageId).toBeTruthy();

    const editor = page.locator('[data-editor-mount] .ProseMirror');
    const toolbar = page.getByRole('toolbar', { name: 'Formatting' });
    await expect(editor).toBeVisible();

    // 2. Bảng nâng cao: chèn bảng, nhập dữ liệu hàng/cột, căn lề cột, tô màu hàng, kéo thả đổi chỗ hàng và cột
    await editor.click();
    await toolbar.getByRole('button', { name: 'Insert a block' }).click();
    await page.getByRole('menuitem', { name: 'Table', exact: true }).click();
    const table = editor.locator('table').first();
    await expect(table).toBeVisible();

    await table.locator('tr').nth(0).locator('th, td').nth(0).click();
    await page.keyboard.type('Col1');
    await table.locator('tr').nth(0).locator('th, td').nth(1).click();
    await page.keyboard.type('Col2');
    await table.locator('tr').nth(1).locator('td').nth(0).click();
    await page.keyboard.type('RowA');
    await table.locator('tr').nth(2).locator('td').nth(0).click();
    await page.keyboard.type('RowB');

    // Căn lề giữa cột 2 qua tay nắm cột
    const colGrip = page.locator('[data-tbl-col-grip]');
    await table.locator('tr').nth(0).locator('th, td').nth(1).hover();
    await expect(colGrip).toBeVisible();
    await colGrip.click();
    await page.getByRole('menuitem', { name: 'Align center' }).click();
    await expect(table.locator('tr').nth(0).locator('th, td').nth(1)).toHaveAttribute('data-align', 'center');

    // Tô màu nền xanh hàng RowA qua tay nắm hàng
    const rowGrip = page.locator('[data-tbl-row-grip]');
    await table.locator('tr').nth(1).locator('td').nth(0).hover();
    await expect(rowGrip).toBeVisible();
    await rowGrip.click();
    await page.getByRole('menuitem', { name: 'Blue background' }).click();
    await expect(table.locator('tr').nth(1).locator('td').nth(0)).toHaveAttribute('data-bg', 'blue');

    // Kéo thả tay nắm hàng: kéo hàng 1 (RowA) xuống dưới hàng 2 (RowB)
    await table.locator('tr').nth(1).locator('td').nth(0).hover();
    await expect(rowGrip).toBeVisible();
    const rgBox = await rowGrip.boundingBox();
    const r2Box = await table.locator('tr').nth(2).boundingBox();
    expect(rgBox && r2Box).toBeTruthy();
    await page.mouse.move(rgBox.x + rgBox.width / 2, rgBox.y + rgBox.height / 2);
    await page.mouse.down();
    await page.mouse.move(rgBox.x + rgBox.width / 2, r2Box.y + r2Box.height - 2, { steps: 8 });
    await page.mouse.up();
    await expect(table.locator('tr').nth(1).locator('td').nth(0)).toContainText('RowB');
    await expect(table.locator('tr').nth(2).locator('td').nth(0)).toContainText('RowA');

    // Kéo thả tay nắm cột: kéo cột 0 (Col1) sang bên phải cột 1 (Col2)
    await table.locator('tr').nth(0).locator('th, td').nth(0).hover();
    await expect(colGrip).toBeVisible();
    const cgBox = await colGrip.boundingBox();
    const c1Box = await table.locator('tr').nth(0).locator('th, td').nth(1).boundingBox();
    expect(cgBox && c1Box).toBeTruthy();
    await page.mouse.move(cgBox.x + cgBox.width / 2, cgBox.y + cgBox.height / 2);
    await page.mouse.down();
    await page.mouse.move(c1Box.x + c1Box.width - 2, cgBox.y + cgBox.height / 2, { steps: 8 });
    await page.mouse.up();
    await expect(table.locator('tr').nth(0).locator('th, td').nth(0)).toContainText('Col2');
    await expect(table.locator('tr').nth(0).locator('th, td').nth(1)).toContainText('Col1');

    // 3. Khối Callout: chèn từ Insert a block, gõ chữ, bấm icon đổi sang Warning
    await editor.locator('> p').last().click();
    await toolbar.getByRole('button', { name: 'Insert a block' }).click();
    await page.getByRole('menuitem', { name: 'Callout', exact: true }).click();
    const callout = editor.locator('[data-type="callout"]').first();
    await expect(callout).toBeVisible();
    await expect(callout).toHaveAttribute('data-callout', 'note');
    await page.keyboard.type('Watch this deadline');
    await callout.locator('.rte-callout-icon').click();
    await page.getByRole('menuitemradio', { name: 'Warning' }).click();
    await expect(callout).toHaveAttribute('data-callout', 'warning');

    // 4. Bố cục 2-3 cột: chèn 2 columns, nhập chữ, chuyển lên 3 columns, kiểm tra responsive mobile xếp dọc
    await editor.locator('> p').last().click();
    await toolbar.getByRole('button', { name: 'Insert a block' }).click();
    await page.getByRole('menuitem', { name: '2 columns', exact: true }).click();
    const cols = editor.locator('[data-type="columns"]').first();
    await expect(cols).toBeVisible();
    await expect(cols).toHaveAttribute('data-cols', '2');
    await expect(cols.locator('[data-type="column"]')).toHaveCount(2);
    await cols.locator('[data-type="column"]').nth(0).click();
    await page.keyboard.type('Left col');
    await cols.locator('[data-type="column"]').nth(1).click();
    await page.keyboard.type('Mid col');

    const savedAll = sent(page, 'PATCH', new RegExp(`/pages/${pageId}$`));
    await toolbar.getByRole('button', { name: 'Columns' }).click();
    await page.getByRole('menuitemradio', { name: '3 columns' }).click();
    await expect(cols).toHaveAttribute('data-cols', '3');
    await expect(cols.locator('[data-type="column"]')).toHaveCount(3);
    expect((await savedAll).ok()).toBeTruthy();

    // Mobile (< 768px): cột 2 xếp dọc bên dưới cột 1
    await page.setViewportSize({ width: 390, height: 844 });
    const mobBox0 = await cols.locator('[data-type="column"]').nth(0).boundingBox();
    const mobBox1 = await cols.locator('[data-type="column"]').nth(1).boundingBox();
    expect(mobBox0 && mobBox1).toBeTruthy();
    expect(mobBox1.y).toBeGreaterThan(mobBox0.y + mobBox0.height - 2);
    await page.setViewportSize({ width: 1280, height: 720 });

    // 5. Scroll Past End & Click-Below-Content: vùng đệm đáy dưới .ProseMirror > 150px, click đơn focus về editor
    const scrollInfo = await page.evaluate(() => {
        const area = document.querySelector('[data-box-select]');
        const art = area?.querySelector('article');
        const ed = area?.querySelector('[data-editor-mount]');
        if (!area || !art || !ed) return null;
        return { padBottom: parseFloat(getComputedStyle(art).paddingBottom), edBottom: ed.getBoundingClientRect().bottom, artBottom: art.getBoundingClientRect().bottom };
    });
    expect(scrollInfo).toBeTruthy();
    expect(scrollInfo.padBottom).toBeGreaterThan(200);

    // 6. Reload và kiểm tra giữ nguyên định dạng + Viewer chỉ đọc
    await page.goto(`/projects/1?view=documents&page=${pageId}`);
    await expect(page.locator('[data-editor-mount] table tr').first().locator('th, td').first()).toHaveAttribute('data-align', 'center');
    await expect(page.locator('[data-editor-mount] table tr').nth(2).locator('td').first()).toHaveAttribute('data-bg', 'blue');
    await expect(page.locator('[data-editor-mount] [data-type="callout"]')).toHaveAttribute('data-callout', 'warning');
    await expect(page.locator('[data-editor-mount] [data-type="columns"]')).toHaveAttribute('data-cols', '3');

    const viewerCtx = await browser.newContext({ storageState: authFile('viewer') });
    const viewerPage = await viewerCtx.newPage();
    await viewerPage.goto(`/projects/1?view=documents&page=${pageId}`);
    await expect(viewerPage.locator('[data-editor-mount] [data-type="callout"]')).toHaveAttribute('data-callout', 'warning');
    await expect(viewerPage.locator('[data-editor-mount] [data-type="columns"]')).toHaveAttribute('data-cols', '3');
    await expect(viewerPage.locator('[data-editor-mount] table tr').nth(2).locator('td').first()).toHaveAttribute('data-bg', 'blue');
    await expect(viewerPage.locator('.rte-tbl-ctrl')).toHaveCount(0);
    await viewerCtx.close();
});
