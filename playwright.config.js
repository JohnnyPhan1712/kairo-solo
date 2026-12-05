import { defineConfig } from '@playwright/test';
import { BASE_URL, E2E_PORT, processEnv } from './tests/e2e/env.js';

// shortcut: workers 1 vì `php -S` xử lý từng request và mọi test dùng chung một DB; nâng khi chuyển sang php-fpm.
export default defineConfig({
    testDir: './tests/e2e',
    testMatch: '*.spec.js',
    testIgnore: '**/.visual/**', // ảnh so desktop cục bộ, chạy riêng bằng config của nó
    globalSetup: './tests/e2e/global-setup.js',
    workers: 1,
    retries: 0,
    timeout: 30_000,
    reporter: [['list'], ['html', { open: 'never' }]],
    // Trùng múi giờ người dùng mẫu (DatabaseSeeder::TZ): máy CI chạy UTC, quanh nửa đêm VN "hôm nay" của hai bên lệch nhau.
    use: { baseURL: BASE_URL, timezoneId: 'Asia/Ho_Chi_Minh', trace: 'retain-on-failure', screenshot: 'only-on-failure' },
    webServer: {
        command: `php -S 127.0.0.1:${E2E_PORT} -t public tests/e2e/server.php`,
        url: `${BASE_URL}/login`,
        reuseExistingServer: false,
        stdout: 'ignore',
        stderr: 'ignore',
        env: processEnv,
    },
});
