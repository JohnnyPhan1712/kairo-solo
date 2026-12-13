// Hệ thống đồng bộ trực tiếp 3 tầng (Zero-Config Live Sync):
// - Tầng 2: BroadcastChannel('kairo-sync') đồng bộ tức thì (<50ms) giữa các tab cùng trình duyệt và ngăn Today's schedule (iframe).
// - Tầng 3: Hỏi mốc thay đổi siêu nhẹ GET /sync/pulse khi quay lại tab (0s) và định kỳ thông minh (4s khi hoạt động, 15s khi nhàn, dừng khi ẩn tab).
// - Luôn cập nhật chấm báo số thông báo Inbox chưa đọc ở thanh bên ($store.prefs.inboxUnread).
import { api } from '../common/utils.js';

const ACTIVE_MS = 5000;
const IDLE_MS = 15000;
const IDLE_AFTER = 25000;
const FOCUS_THROTTLE_MS = 1000;
const IGNORE_URLS = [/\/pages\/\d+\/editing$/, /\/embeds\/check$/];

export default function register(Alpine) {
    const meId = window.kairoPrefs?.meId ?? window.taskState?.meId ?? null;
    if (!meId) return; // trang khách / đăng nhập / lỗi: không chạy đồng bộ

    const tabId = Math.random().toString(36).slice(2, 10);
    const inboxScope = `inbox:${meId}`;
    const scopes = new Set([`user:${meId}`, inboxScope]);
    const path = location.pathname;
    const projMatch = path.match(/^\/projects\/(\d+)$/);
    const meetMatch = path.match(/^\/meetings\/(\d+)$/);
    const currentProjectScope = projMatch ? `project:${projMatch[1]}` : null;

    if (currentProjectScope) scopes.add(currentProjectScope);
    if (meetMatch) scopes.add(`meeting:${meetMatch[1]}`);
    if (path === '/schedule' || path === '/planner') scopes.add(`schedule:${meId}`);
    if (path === '/timesheets') scopes.add(`timesheets:${meId}`);

    const listeners = new Set(); // hàm nhận (changedScopes: string[], meta: { reason })
    const stamps = new Map(); // scope -> version cuối đã thấy
    const deniedWarned = new Set();
    let initialized = false;
    if (window.kairoSyncStamps && typeof window.kairoSyncStamps === 'object') {
        for (const [k, v] of Object.entries(window.kairoSyncStamps)) {
            stamps.set(k, Number(v) || 0);
        }
        initialized = true;
    }
    let pendingBroadcast = false;
    let inFlight = false;
    let deferred = null; // mảng scopes chờ áp dụng khi người dùng thả kéo thả / gửi xong queue
    let timer = null;
    let bcTimer = null;
    let lastActive = Date.now();
    let lastCheck = 0;
    let stopped = false;

    const markActive = () => {
        lastActive = Date.now();
    };
    ['pointerdown', 'keydown'].forEach((ev) => addEventListener(ev, markActive, { passive: true }));
    let moveTick = 0;
    addEventListener('mousemove', () => {
        const now = Date.now();
        if (now - moveTick > 5000) (moveTick = now), markActive();
    }, { passive: true });

    // Đang kéo thả hay còn thay đổi cục bộ chưa gửi xong máy chủ thì hoãn merge, không cắt ngang thao tác
    const isDragging = () => {
        if (document.querySelector('.fc-event-dragging, .fc-event-resizing')) return true;
        for (const el of document.querySelectorAll('[x-data^="taskView("]')) {
            try {
                const v = Alpine.$data(el);
                if (v && (v.drag || v.tlDrag || v.colDrag || v.docDrag || v.secDrag || v.tabDrag || v.sortDrag !== null || v.listDrag !== null || v.colSizing)) return true;
            } catch {}
        }
        return false;
    };
    const isBusy = () => isDragging() || !!window.taskSync?.isDirty?.();

    const dispatchChanged = (changed, reason) => {
        if (!changed.length) return;
        if (isBusy()) {
            deferred = [...new Set([...(deferred || []), ...changed])];
            return;
        }
        for (const fn of listeners) {
            try {
                fn(changed, { reason });
            } catch {}
        }
    };

    const flushDeferred = () => {
        if (!deferred?.length || isBusy()) return;
        const pending = deferred;
        deferred = null;
        dispatchChanged(pending, 'deferred');
    };
    ['pointerup', 'dragend'].forEach((ev) => addEventListener(ev, () => setTimeout(flushDeferred, 120), { passive: true }));

    const nextDelay = () => (Date.now() - lastActive > IDLE_AFTER ? IDLE_MS : ACTIVE_MS);
    const schedule = () => {
        clearTimeout(timer);
        if (stopped || document.hidden) return;
        timer = setTimeout(() => {
            if (!document.hidden && !stopped) {
                if (deferred?.length && !isBusy()) flushDeferred();
                check('poll');
            }
        }, nextDelay());
    };

    async function check(reason = 'poll') {
        if (stopped || inFlight || (typeof navigator !== 'undefined' && navigator.onLine === false)) {
            schedule();
            return;
        }
        // Đang kéo thả hoặc có thay đổi cục bộ chờ lưu / chưa gửi xong sau mất mạng: không chen ngang bằng nhịp poll
        if (reason === 'poll' && isBusy()) {
            schedule();
            return;
        }
        const now = Date.now();
        if (reason === 'focus' && now - lastCheck < FOCUS_THROTTLE_MS) return;
        lastCheck = now;
        inFlight = true;
        try {
            const list = [...scopes];
            const iv = initialized && stamps.has(inboxScope) ? `&iv=${encodeURIComponent(stamps.get(inboxScope))}` : '';
            const res = await api('GET', '/sync/pulse?scopes=' + encodeURIComponent(list.join(',')) + iv);
            if (typeof res.unread === 'number' && Alpine.store('prefs')) {
                Alpine.store('prefs').inboxUnread = res.unread;
            }
            if (Array.isArray(res.denied)) {
                for (const s of res.denied) {
                    scopes.delete(s);
                    if (s === currentProjectScope && !deniedWarned.has(s)) {
                        deniedWarned.add(s);
                        window.dispatchEvent(new CustomEvent('app-toast', { detail: { kind: 'error', text: 'This project is no longer accessible.' } }));
                    }
                }
            }
            const changed = [];
            const next = res.stamps || {};
            for (const [scope, ver] of Object.entries(next)) {
                const prev = stamps.get(scope);
                if (initialized && prev !== undefined && ver > prev) changed.push(scope);
                stamps.set(scope, Math.max(prev ?? 0, ver));
            }
            const wasInit = initialized;
            initialized = true;
            if (changed.length) dispatchChanged(changed, reason);
            else if (!wasInit && pendingBroadcast) {
                pendingBroadcast = false;
                dispatchChanged([...scopes], 'broadcast');
            }
        } catch (e) {
            if (e?.status === 401 || e?.status === 419) {
                stopped = true;
                clearTimeout(timer);
                return;
            }
        } finally {
            inFlight = false;
            schedule();
        }
    }

    // Tầng 2: đồng bộ tức thì (<50ms) giữa nhiều tab và iframe Today's schedule trên cùng trình duyệt
    let bc = null;
    try {
        if (typeof BroadcastChannel !== 'undefined') {
            bc = new BroadcastChannel('kairo-sync');
            bc.onmessage = (e) => {
                const msg = e.data;
                if (!msg || msg.from === tabId) return;
                if (msg.kind === 'write') {
                    const u = String(msg.url || '');
                    if (u === '/settings/display' && msg.detail) {
                        window.dispatchEvent(new CustomEvent('prefs-changed', { detail: { ...msg.detail, _remote: true } }));
                    } else if (u === '/settings/navigation' && msg.detail?.nav) {
                        window.dispatchEvent(new CustomEvent('nav-changed', { detail: msg.detail.nav }));
                    } else if (u === '/settings/schedule' && msg.detail) {
                        window.dispatchEvent(new CustomEvent('schedule-settings-changed', { detail: { ...msg.detail, _remote: true } }));
                    } else if (u === '/profile' && msg.detail) {
                        window.dispatchEvent(new CustomEvent('profile-changed', { detail: { ...msg.detail, _remote: true } }));
                    } else if (/^\/projects\/\d+\/star$/.test(u)) {
                        window.dispatchEvent(new CustomEvent('starred-refresh'));
                    }
                    // Nhắc tab kiểm tra pulse gần như tức thì (80ms gom nhiều ghi liên tiếp)
                    if (!initialized) pendingBroadcast = true;
                    if (!document.hidden || window.parent !== window) {
                        clearTimeout(bcTimer);
                        bcTimer = setTimeout(() => check('broadcast'), 80);
                    }
                }
            };
        }
    } catch {}

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else check('focus');
    });
    addEventListener('focus', () => !document.hidden && check('focus'));
    addEventListener('online', () => {
        if (document.hidden) return;
        // Nếu đang có chữ/page lưu dở lúc mất mạng, nhường 1.2s cho hàng đợi gửi xong trước
        if (isBusy()) setTimeout(() => !document.hidden && !isBusy() && check('online'), 1200);
        else check('online');
    });
    addEventListener('storage', (e) => {
        if (e.key === 'kairo.theme') window.kairoTheme?.();
    });
    addEventListener('pageshow', (e) => {
        if (e.persisted && !stopped) check('focus');
    });
    addEventListener('pagehide', (e) => {
        clearTimeout(timer);
        clearTimeout(bcTimer);
        if (!e.persisted) {
            try { bc?.close(); } catch {}
        }
    });

    window.kairoSync = {
        meId,
        tabId,
        addScope(scope) {
            if (scope && !scopes.has(scope)) scopes.add(scope);
        },
        subscribe(fn) {
            listeners.add(fn);
            return () => listeners.delete(fn);
        },
        ackStamps(map) {
            if (!map || typeof map !== 'object') return;
            for (const [scope, ver] of Object.entries(map)) {
                const n = Number(ver);
                if (Number.isFinite(n)) stamps.set(scope, Math.max(stamps.get(scope) ?? 0, n));
            }
        },
        ackResponse(res) {
            try {
                const raw = res?.headers?.get?.('X-Sync-Stamps');
                if (raw) this.ackStamps(JSON.parse(raw));
            } catch {}
        },
        notifyWrite(method, url, detail = null) {
            const u = String(url || '');
            if (IGNORE_URLS.some((re) => re.test(u))) return;
            try {
                bc?.postMessage({ from: tabId, kind: 'write', method, url: u, detail: u.startsWith('/settings/') || u === '/profile' ? detail : null, at: Date.now() });
            } catch {}
        },
        checkNow(reason = 'manual') {
            return check(reason);
        },
        flushDeferred,
    };

    // Nếu server đã nhúng mốc ban đầu (kairoSyncStamps) thì lên lịch poll luôn mà không tốn HTTP init; iframe embed chưa nhúng thì lấy mốc ngay
    document.addEventListener('alpine:initialized', () => {
        if (initialized) schedule();
        else setTimeout(() => check('init'), 100);
    });
}
