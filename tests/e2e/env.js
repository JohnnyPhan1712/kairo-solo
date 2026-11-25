// Nguồn duy nhất cho DB và cổng của bộ E2E. Tên DB phải kết thúc bằng _e2e (global-setup chặn nếu sai).
export const E2E_DB = 'kairo_solo_e2e';
export const E2E_PORT = 8010;
export const BASE_URL = `http://127.0.0.1:${E2E_PORT}`;
export const PASSWORD = 'password';
export const USERS = { admin: 'admin@kairo.test', owner: 'owner@kairo.test', editor: 'editor@kairo.test', viewer: 'viewer@kairo.test' };
export const authFile = (role) => `tests/e2e/.auth/${role}.json`;
export const processEnv = {
    DB_DATABASE: E2E_DB, APP_URL: BASE_URL, MAIL_MAILER: 'log', SESSION_DRIVER: 'file',
    CACHE_STORE: 'file', QUEUE_CONNECTION: 'sync', PULSE_ENABLED: 'false', TELESCOPE_ENABLED: 'false',
};
