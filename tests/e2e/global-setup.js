import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync } from 'node:fs';
import { chromium } from '@playwright/test';
import { E2E_DB, BASE_URL, USERS, PASSWORD, authFile, processEnv } from './env.js';
import { login } from './helpers.js';

export default async function globalSetup() {
    if (!E2E_DB.endsWith('_e2e')) throw new Error(`Từ chối chạy: DB "${E2E_DB}" không kết thúc bằng _e2e.`);
    if (!existsSync('public/build/manifest.json')) throw new Error('Thiếu public/build: chạy `npm run build` trước.');

    execFileSync('php', ['artisan', 'migrate:fresh', '--seed', '--force'], {
        stdio: ['ignore', 'ignore', 'inherit'], env: { ...process.env, ...processEnv },
    });

    // webServer của Playwright khởi động trước globalSetup, nên đăng nhập được ngay.
    mkdirSync('tests/e2e/.auth', { recursive: true });
    const browser = await chromium.launch();
    for (const [role, email] of Object.entries(USERS)) {
        const ctx = await browser.newContext({ baseURL: BASE_URL });
        const page = await ctx.newPage();
        await login(page, email, PASSWORD);
        await ctx.storageState({ path: authFile(role) });
        await ctx.close();
    }
    await browser.close();
}
