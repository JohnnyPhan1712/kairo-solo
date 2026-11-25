import { createHash, randomBytes } from 'node:crypto';
import { test, expect } from '@playwright/test';
import { authFile, BASE_URL } from './env.js';
import { uniq } from './helpers.js';

test.use({ storageState: authFile('owner') });

const CALLBACK = 'http://localhost:33418/callback';
const rpc = (method, params = {}, id = 1) => ({ jsonrpc: '2.0', id, method, params });
const mcpHeaders = (token) => ({ Authorization: `Bearer ${token}`, Accept: 'application/json, text/event-stream' });

test('MCP: đăng ký client, Allow có PKCE, đổi token, gọi /mcp, xuất hiện ở Settings > Apps, Disconnect thì 401', async ({ page, playwright }) => {
    const appName = uniq('E2E Claude');
    // Client của máy chủ MCP không dùng cookie phiên: ngữ cảnh API riêng.
    const api = await playwright.request.newContext({ baseURL: BASE_URL });

    const reg = await api.post('/oauth/register', { data: { client_name: appName, redirect_uris: [CALLBACK] } });
    expect(reg.status()).toBe(201);
    const clientId = (await reg.json()).client_id;

    const verifier = randomBytes(48).toString('base64url');
    const challenge = createHash('sha256').update(verifier).digest('base64url');
    const authorize = new URLSearchParams({
        client_id: clientId, redirect_uri: CALLBACK, response_type: 'code', state: 'e2e-state',
        code_challenge: challenge, code_challenge_method: 'S256', // không xin scope: nhận mcp:use mặc định
    });

    await page.goto(`/oauth/authorize?${authorize}`);
    await expect(page.getByRole('heading', { name: `${appName} wants to access your Kairo` })).toBeVisible();
    // Allow chuyển hướng về localhost (không có ứng dụng nghe cổng đó): chỉ cần bắt URL có code, trang báo lỗi kết nối là bình thường.
    const callback = page.waitForEvent('request', (r) => r.url().startsWith(CALLBACK));
    await page.getByRole('button', { name: 'Allow', exact: true }).click();
    const back = new URL((await callback).url()).searchParams;
    expect(back.get('state')).toBe('e2e-state');

    const tokenRes = await api.post('/oauth/token', {
        form: { grant_type: 'authorization_code', client_id: clientId, redirect_uri: CALLBACK, code_verifier: verifier, code: back.get('code') },
    });
    expect(tokenRes.status()).toBe(200);
    const token = (await tokenRes.json()).access_token;
    expect(JSON.parse(Buffer.from(token.split('.')[1], 'base64url').toString()).scopes).toEqual(['mcp:use']);

    const init = await api.post('/mcp', {
        headers: mcpHeaders(token),
        data: rpc('initialize', { protocolVersion: '2025-06-18', capabilities: {}, clientInfo: { name: 'e2e', version: '1' } }),
    });
    expect(init.status()).toBe(200);
    expect((await init.json()).result.serverInfo).toBeTruthy();

    const tools = await api.post('/mcp', { headers: mcpHeaders(token), data: rpc('tools/list', {}, 2) });
    expect(tools.status()).toBe(200);
    expect((await tools.json()).result.tools.map((t) => t.name)).toContain('get_me');

    await page.goto('/settings/apps');
    const app = page.locator('form').filter({ has: page.getByRole('button', { name: 'Disconnect' }) }).locator('xpath=..').filter({ hasText: appName });
    await expect(app).toHaveCount(1);
    await app.getByRole('button', { name: 'Disconnect' }).click();
    await expect(page.getByText(appName)).toHaveCount(0);

    expect((await api.post('/mcp', { headers: mcpHeaders(token), data: rpc('tools/list', {}, 3) })).status()).toBe(401);
    await api.dispose();
});
