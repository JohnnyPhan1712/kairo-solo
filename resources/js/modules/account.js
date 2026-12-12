// Đợt 25 (như Asana): hộp Settings (components/settings-dialog), Set out of office (components/away-dialog), hovercard khi
// rê lên avatar hay tên (components/hovercard), thông báo trình duyệt, tùy chọn Display áp dụng ngay.
// Dữ liệu trang: window.kairoPrefs (của mình) và window.kairoPeople (người cùng dự án theo tên), app-shell đặt (App\Support\People).
import { api, iso } from '../common/utils.js';

const prefs = () => window.kairoPrefs || {};
// Query lúc trang mở: My tasks (taskView) ghi lại URL khi khởi tạo, xóa mất ?settings= trước khi hộp Settings đọc (Đợt 26)
const firstQuery = location.search;
const people = () => window.kairoPeople || {};
const fmtDay = (d) => new Date(d + 'T00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
const today = () => iso(new Date());
const rangeOn = (name, day) => (people()[name]?.away || []).find(([s, e]) => s <= day && e >= day);

// Đang nghỉ hôm nay thì trả ngày cuối (cho data-away của avatar và nhãn "(away)")
window.avAway = (name) => {
    const prefsStore = window.Alpine?.store?.('prefs');
    if (name && prefsStore && name === prefsStore.me) return window.Alpine?.store?.('away')?.until || '';
    return rangeOn(name, today())?.[1] || '';
};
// Cảnh báo khi giao việc (Set out of office: "như Asana + cảnh báo"): đang nghỉ, hoặc hạn rơi vào ngày nghỉ
window.awayNote = (name, due) => {
    if (!name) return '';
    const now = rangeOn(name, today());
    if (now) return `${name} is out of office until ${fmtDay(now[1])}`;
    const day = (due || '').slice(0, 10);
    const then = day && rangeOn(name, day);
    return then ? `${name} is out of office on the due date (${fmtDay(then[0])} – ${fmtDay(then[1])})` : '';
};

export default function register(Alpine) {
    Alpine.store('away', { ranges: [], pause: true, until: null, ...(prefs().away || {}) });
    Alpine.store('prefs', {
        meId: prefs().meId ?? null,
        me: prefs().me || '',
        weekStart: prefs().weekStart === 0 ? 0 : 1,
        rowNumbers: !!prefs().rowNumbers,
        compact: !!prefs().compact,
        timeTracking: !!prefs().timeTracking,
        inboxUnread: window.kairoInboxUnread ?? 0,
    });

    // Display: compact, row numbers, week_start, time_tracking áp dụng ngay khi đổi ở Settings
    const apply = () => {
        document.documentElement.toggleAttribute('data-compact', !!prefs().compact);
        document.documentElement.toggleAttribute('data-rownums', !!prefs().rowNumbers);
    };
    const KEYS = { week_start: 'weekStart', toast_seconds: 'toastSeconds', compact: 'compact', row_numbers: 'rowNumbers', time_tracking: 'timeTracking' };
    addEventListener('prefs-changed', (e) => {
        const d = e.detail || {};
        for (const [k, v] of Object.entries(d)) if (KEYS[k]) window.kairoPrefs = { ...prefs(), [KEYS[k]]: v };
        Object.assign(Alpine.store('prefs'), {
            weekStart: prefs().weekStart === 0 ? 0 : 1,
            rowNumbers: !!prefs().rowNumbers,
            compact: !!prefs().compact,
            timeTracking: !!prefs().timeTracking,
        });
        apply();
        if (!d._remote) window.kairoSync?.notifyWrite('PATCH', '/settings/display', d);
    });

    // Profile: đổi tên / About me cập nhật ngay thanh bên, hovercard, store việc và tab khác
    addEventListener('profile-changed', (e) => {
        const d = e.detail || {};
        const oldName = Alpine.store('prefs').me;
        if (d.name) {
            window.kairoPrefs = { ...prefs(), me: d.name };
            Alpine.store('prefs').me = d.name;
        }
        const map = people();
        const entry = map[oldName] || map[d.name];
        if (entry) {
            if (d.name && d.name !== oldName) {
                delete map[oldName];
                map[d.name] = entry;
            }
            if ('about' in d) entry.about = d.about ?? '';
        }
        if (d.name && d.name !== oldName) {
            const st = Alpine.store('tasks');
            if (st) window.taskSync?.reload?.().catch(() => {});
        }
        if (!d._remote) window.kairoSync?.notifyWrite('PATCH', '/profile', d);
    });

    // Như x-html nhưng khởi tạo phần thân ngoài effect (rà soát N2): x-html gọi initTree trong effect của nó, nên biến mà phần
    // thân đọc lúc khởi tạo (x-init, init()) thành phụ thuộc, đổi biến đó là cả phần bị dựng lại về trạng thái ban đầu
    Alpine.directive('part-html', (el, { expression }, { effect, evaluateLater }) => {
        const get = evaluateLater(expression);
        effect(() => get((html) => {
            [...el.children].forEach((c) => Alpine.destroyTree(c));
            el.innerHTML = html ?? '';
            queueMicrotask(() => Alpine.initTree(el)); // el đã khởi tạo nên initTree bỏ qua nó, chỉ dựng phần con
        }));
    });

    Alpine.data('settingsDialog', (urls) => ({
        sec: null,
        parts: [],
        loading: false,
        failed: false,
        extra: '', // query còn lại của link cũ (vd add=1 của Create › Calendar link)
        init() {
            const q = new URLSearchParams(firstQuery);
            const s = q.get('settings');
            if (!s) return;
            q.delete('settings');
            this.extra = q.toString();
            const now = new URLSearchParams(location.search);
            now.delete('settings');
            history.replaceState(null, '', location.pathname + (now.toString() ? '?' + now : ''));
            this.show(s);
        },
        async show(s) {
            const [name, q] = s.split('?'); // 'integrations?add=1': query cho phần thân
            if (q) this.extra = q;
            s = name === 'apps' ? 'integrations' : name; // 2026-11-29: mục Apps gộp vào Integrations, link cũ vẫn mở đúng chỗ
            if (!urls[s]) s = 'profile';
            this.sec = s;
            // điện thoại: cột mục là hàng tab cuộn ngang, đưa mục đang mở vào tầm nhìn (máy tính đã thấy sẵn, không cuộn)
            this.$nextTick(() => this.$root.querySelector('nav[aria-label=Settings] [aria-current=page]')?.scrollIntoView({ block: 'nearest', inline: 'nearest' }));
            this.loading = true;
            this.failed = false;
            this.parts = [];
            const extra = this.extra;
            this.extra = '';
            try {
                this.parts = await Promise.all(urls[s].map(async (u) => {
                    const url = `${u}?partial=1${extra ? '&' + extra : ''}`;
                    const r = await fetch(url, { headers: { Accept: 'text/html' } });
                    if (!r.ok) throw new Error(r.status);
                    return { url, html: await r.text() };
                }));
            } catch {
                this.failed = true;
            } finally {
                this.loading = false;
            }
        },
        close() {
            this.sec = null;
            this.parts = [];
        },
        // Form thường (POST) trong hộp: gửi bằng fetch, referrer là phần đang chứa nó nên back() của Laravel trả lại phần đó
        async submit(e) {
            const form = e.target;
            if (e.defaultPrevented || !(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') return;
            e.preventDefault();
            const box = form.closest('[data-part]');
            const i = [...this.$root.querySelectorAll('[data-part]')].indexOf(box);
            try {
                const r = await fetch(form.action, { method: 'POST', body: new FormData(form, e.submitter), referrer: new URL(box.dataset.part, location.origin).href, headers: { Accept: 'text/html' } });
                if (r.redirected && !r.url.includes('partial=1')) return (location.href = r.url);
                this.parts[i] = { url: box.dataset.part, html: await r.text() };
            } catch {
                this.$dispatch('app-toast', { kind: 'error', text: 'Could not save. Check your connection and try again.' });
            }
        },
    }));

    Alpine.data('awayDialog', () => ({
        open: false,
        ranges: [],
        past: [],
        pause: true,
        showPast: false,
        busy: false,
        err: '',
        get me() {
            return prefs().me || '';
        },
        show() {
            const a = Alpine.store('away');
            const t = today();
            this.ranges = a.ranges.filter((r) => r.end >= t).map((r) => ({ ...r }));
            this.past = a.ranges.filter((r) => r.end < t);
            if (!this.ranges.length) this.add();
            this.pause = a.pause;
            this.err = '';
            this.open = true;
        },
        add() {
            this.ranges.push({ start: '', end: '' });
        },
        async save() {
            const filled = this.ranges.filter((r) => r.start || r.end);
            if (filled.some((r) => !r.start || !r.end)) return (this.err = 'Give each date range a first and a last day.');
            if (filled.some((r) => r.end < r.start)) return (this.err = 'The last day can’t be before the first day.');
            this.busy = true;
            try {
                const res = await api('PUT', '/settings/away', { ranges: [...this.past, ...filled], pause: this.pause });
                Object.assign(Alpine.store('away'), res);
                const mine = people()[this.me];
                if (mine) mine.away = res.ranges.filter((r) => r.end >= today()).map((r) => [r.start, r.end]);
                window.dispatchEvent(new CustomEvent('away-changed', { detail: res }));
                this.open = false;
                this.$dispatch('app-toast', res.until ? `You are out of office until ${fmtDay(res.until)}` : 'Out of office saved');
            } catch (e) {
                this.err = e.message;
            } finally {
                this.busy = false;
            }
        },
    }));

    // Thẻ nhỏ khi rê lên [data-person] (avatar, tên): tên, email, About me, đang nghỉ
    Alpine.data('hovercard', () => ({
        name: '',
        p: null,
        x: 0,
        y: 0,
        timer: null,
        over: false,
        init() {
            const hide = () => {
                clearTimeout(this.timer);
                this.p = null;
                this.over = false;
            };
            addEventListener('mouseover', (e) => {
                const el = e.target.closest?.('[data-person]');
                if (!el) return;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.showFor(el), 450);
            });
            addEventListener('mouseout', (e) => {
                if (!e.target.closest?.('[data-person]')) return;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => !this.over && (this.p = null), 200);
            });
            // Hủy thẻ khi bấm chuột hoặc mở popover để không đè lên nút trong popover (vd. Leave task ở Members)
            addEventListener('mousedown', (e) => !this.$el.contains(e.target) && hide(), true);
            addEventListener('popover-open', hide);
            addEventListener('scroll', hide, true);
        },
        showFor(el) {
            const info = people()[el.dataset.person];
            if (!info) return;
            const r = el.getBoundingClientRect();
            this.name = el.dataset.person;
            this.p = info;
            this.x = Math.max(8, Math.min(r.left, innerWidth - 300));
            this.y = r.bottom + 180 > innerHeight ? Math.max(8, r.top - 180) : r.bottom + 8;
        },
        get until() {
            return window.avAway(this.name);
        },
    }));

    // Browser notifications: mỗi phút hỏi số thông báo chưa đọc (2026-11-19); tăng thì báo thông báo mới nhất (khi bật, có quyền, không đang tạm dừng)
    let last = null;
    const peek = async () => {
        if (!prefs().browserNotify || prefs().paused || !('Notification' in window) || Notification.permission !== 'granted') return;
        try {
            const r = await api('GET', '/inbox/peek');
            if (typeof r.count === 'number') Alpine.store('prefs').inboxUnread = r.count;
            if (!r.quiet && last && r.count > last.count && r.last && r.last.id !== last.last?.id) {
                const n = new Notification('Kairo', { body: `New in your Inbox: ${r.last.title}`, tag: 'kairo-inbox' });
                n.onclick = () => {
                    window.focus();
                    location.href = '/inbox';
                };
            }
            last = r;
        } catch {}
    };
    addEventListener('DOMContentLoaded', () => {
        apply();
        // Đợt 26 (như Asana, không có ô Time zone): múi giờ theo trình duyệt, khác thì lặng lẽ cập nhật cho lần tải sau
        try {
            const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
            const saved = prefs().timezone; // tên chuẩn đã lưu; trình duyệt có thể báo bí danh cũ (Asia/Saigon) của cùng múi giờ
            if (tz && saved && tz !== saved && new Intl.DateTimeFormat('en', { timeZone: saved }).resolvedOptions().timeZone !== tz) api('PATCH', '/settings/display', { timezone: tz }).catch(() => {});
        } catch {}
        peek();
        setInterval(peek, 60000);
    });
}
