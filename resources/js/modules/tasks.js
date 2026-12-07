// Module Việc và Inbox (UC02.01, UC02.03–UC02.06, UC02.08–UC12.03). Phụ trách: Quân.
// Chép từ mockup: tasks.js: store "tasks", các đoạn "// ---- tasks", "// ---- inline editors", "// ---- milestones ... dependencies".
// Mỗi component một Alpine.data(...) đăng ký trong hàm dưới; kairo.js tự gọi hàm này.
import { api } from '../common/utils.js';

export default function register(Alpine) {
    // Inbox kiểu Asana (chốt 2026-11-19): rows là thông báo đã dựng ở Blade { id, type, task, title, url, text, excerpt, items, more, ago,
    // group (0 Today, 1 Past 7 days, 2 Earlier), read, bookmarked, archived }. Mọi dòng cùng một kiểu (bỏ Inbox, Pending).
    // Tab, lọc, xếp chạy trên trình duyệt; đọc, Bookmark, Archive lưu ngay (PATCH /inbox/notifications/{id}).
    Alpine.data('inbox', (rows) => ({
        rows: rows.map((r) => ({ ...r, menu: false })),
        tabs: { activity: 'Activity', bookmarks: 'Bookmarks', archive: 'Archive', mentioned: '@Mentioned' },
        tab: 'activity',
        sel: [], // chip lọc: 'unread' ("và" với loại), loại ('email', 'assigned'...; giữa các loại là "hoặc")
        menu: null,
        cur: -1, // chỉ số hàng đang chọn bằng bàn phím (phím tắt nhóm 2, P6)
        sort: 'new',
        sorts: { new: 'Newest', old: 'Oldest' },
        density: 'detailed',
        densities: { detailed: 'Detailed', compact: 'Compact' },
        init() {
            const want = new URLSearchParams(location.search).get('tab');
            if (this.tabs[want]) this.tab = want;
            try { this.density = localStorage.getItem('kairo.inbox.density') === 'compact' ? 'compact' : 'detailed' } catch {}
            this.syncUnread();
            this._unsub = window.kairoSync?.subscribe((changed) => {
                if (changed.some((s) => s.startsWith('inbox:'))) this.refresh();
            });
        },
        destroy() {
            this._unsub?.();
        },
        syncUnread() {
            const p = Alpine.store('prefs');
            if (p) p.inboxUnread = this.rows.filter((x) => !x.read && !x.archived).length;
        },
        async refresh() {
            try {
                const { rows } = await api('GET', '/inbox');
                if (!Array.isArray(rows)) return;
                const openMenuId = this.rows.find((r) => r.menu)?.id ?? null;
                this.rows = rows.map((r) => ({ ...r, menu: r.id === openMenuId }));
                this.syncUnread();
            } catch {}
        },
        go(k) {
            this.tab = k;
            this.cur = -1;
            const u = new URL(location.href);
            k === 'activity' ? u.searchParams.delete('tab') : u.searchParams.set('tab', k);
            history.replaceState(null, '', u);
        },
        flip(d) {
            const ks = Object.keys(this.tabs);
            this.go(ks[(ks.indexOf(this.tab) + d + ks.length) % ks.length]);
            this.$nextTick(() => this.$root.querySelector('[role=tab][aria-selected=true]')?.focus());
        },
        set(key, v) {
            this[key] = v;
            this.menu = null;
            this.cur = -1; // thứ tự, bộ lọc đổi: con trỏ cũ trỏ sang hàng khác
            if (key === 'density') try { localStorage.setItem('kairo.inbox.density', v) } catch {}
        },
        inTab() {
            const t = this.tab;
            return this.rows.filter((r) => (t === 'activity' ? !r.archived : t === 'archive' ? r.archived : t === 'bookmarks' ? r.bookmarked : r.type === 'mention'));
        },
        kind(r) { return r.type.startsWith('email') ? 'email' : r.type.startsWith('calendar') ? 'calendar' : r.type },
        has(r, k) { return k === 'unread' ? !r.read : this.kind(r) === k },
        show(r) {
            const types = this.sel.filter((k) => k !== 'unread');
            return (!this.sel.includes('unread') || !r.read) && (!types.length || types.some((k) => this.has(r, k)));
        },
        n(k) { return this.inTab().filter((r) => this.has(r, k)).length },
        toggle(k) { this.sel = this.sel.includes(k) ? this.sel.filter((x) => x !== k) : [...this.sel, k]; this.cur = -1 },
        shown() {
            const list = this.inTab().filter((r) => this.show(r)).sort((a, b) => (a.at < b.at ? 1 : a.at > b.at ? -1 : b.id - a.id));
            return this.sort === 'old' ? list.reverse() : list;
        },
        groups() {
            const labels = ['Today', 'Past 7 days', 'Earlier'];
            const order = this.sort === 'old' ? [2, 1, 0] : [0, 1, 2];
            const list = this.shown();
            return order.map((g) => ({ g, label: labels[g], rows: list.filter((r) => r.group === g) })).filter((x) => x.rows.length);
        },
        curRow() { return this.shown().length ? this.groups().flatMap((g) => g.rows)[this.cur] : null },
        // Phím Inbox như Asana: J/K đi hàng, Enter mở, E/I Archive, U về Inbox, A/D sang tab Activity/Archive; không toast
        key(k) {
            const n = this.groups().reduce((s, g) => s + g.rows.length, 0);
            const r = this.curRow();
            if (k === 'a' || k === 'd') return this.go(k === 'a' ? 'activity' : 'archive');
            if (k === 'j' || k === 'k') this.cur = Math.max(0, Math.min(n - 1, this.cur + (k === 'j' ? 1 : -1)));
            else if (!r) return;
            else if (k === 'enter') return this.openRow(r);
            else if ((k === 'e' || k === 'i') && !r.archived) {
                this.mark(r, { archived: true });
                if (!this.inTab().includes(r)) this.cur = Math.min(this.cur, n - 2); // rời tab: hàng kế tiếp trượt vào chỉ số cũ (Mentions, Bookmarks thì hàng còn đó)
            } else if (k === 'u' && r.archived) {
                this.mark(r, { archived: false });
                if (!this.inTab().includes(r)) this.cur = Math.min(this.cur, n - 2);
            }
            this.$nextTick(() => this.$root.querySelector('[role=listitem][aria-current=true]')?.scrollIntoView({ block: 'nearest' }));
        },
        async run(request, ok) {
            try {
                ok(await request);
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
        // Lưu ngay, giao diện đổi trước; lỗi thì trả lại như cũ
        mark(r, change) {
            const before = { read: r.read, bookmarked: r.bookmarked, archived: r.archived };
            Object.assign(r, change, change.archived ? { read: true } : {});
            this.syncUnread();
            api('PATCH', `/inbox/notifications/${r.id}`, change).catch((e) => {
                Object.assign(r, before);
                this.syncUnread();
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            });
        },
        markAll(what) {
            this.run(api('POST', `/inbox/notifications/${what}`), () => {
                this.rows.forEach((r) => (what === 'read' ? (r.read = true) : !r.archived && Object.assign(r, { archived: true, read: true })));
                this.syncUnread();
                this.$dispatch('app-toast', what === 'read' ? 'All notifications marked as read' : 'Notifications archived');
            });
        },
        // Như Asana: bấm dòng là đọc rồi mở việc (panel mở sẵn bằng ?task=, organize.js) hoặc My tasks (dòng gộp của lịch)
        openRow(r) {
            if (!r.read) this.mark(r, { read: true });
            if (r.url) location.href = r.url;
        },
    }));
}
