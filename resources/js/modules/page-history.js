// 2026-12-05: Modal Version History chuẩn Asana cho Page và biên bản họp (UC12.02, BR05.02).
// Dùng chung qua Alpine.store('pageHistory'); tải lười nội dung từng phiên bản và vẽ Rich Text chỉ đọc bằng Tiptap.
import { api, pad } from '../common/utils.js';

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const toast = (detail) => window.dispatchEvent(new CustomEvent('app-toast', { detail }));
const formatDate = (d) => `${MONTHS[d.getMonth()]} ${d.getDate()}, ${d.getFullYear()}`;
const formatKey = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const formatTime = (d) => `${pad(d.getHours())}:${pad(d.getMinutes())}`; // giờ 24h theo quy ước Kairo

const isDocEmpty = (doc) => {
    if (!doc) return true;
    const walk = (n) => {
        if (!n) return false;
        if (n.text && n.text.trim()) return true;
        if (['image', 'horizontalRule', 'inlineMath', 'blockMath', 'table'].includes(n.type)) return true;
        return Array.isArray(n.content) && n.content.some(walk);
    };
    return !walk(doc);
};

export default function register(Alpine) {
    // Giữ Tiptap và cache ngoài Alpine proxy (ProseMirror hỏng nếu bị bọc Proxy)
    let ed = null;
    let tip = null;
    let mountEl = null;
    let docCache = new Map();
    let opts = {};
    let loadSeq = 0;

    const destroyEditor = () => {
        if (ed) {
            ed.destroy();
            ed = null;
        }
        mountEl = null;
    };

    const renderDoc = async (doc) => {
        const el = document.querySelector('[data-vh-mount]');
        if (!el) return;
        const safe = JSON.parse(JSON.stringify(doc || { type: 'doc', content: [{ type: 'paragraph' }] }));
        if (ed && mountEl === el) {
            ed.commands.setContent(safe, { emitUpdate: false });
            ed.view.updateState(ed.state);
            return;
        }
        destroyEditor();
        tip = tip || (await import('../tiptap.js'));
        if (!Alpine.store('pageHistory').open) return;
        const currentEl = document.querySelector('[data-vh-mount]');
        if (!currentEl) return;
        mountEl = currentEl;
        ed = tip.createEditor({
            element: currentEl,
            content: safe,
            editable: false,
            handle: false,
            label: 'Version preview',
            placeholder: '',
            tick() {},
            change() {},
            files() {},
        });
    };

    const mapRow = (r, isMinutes) => {
        const d = new Date(r.at);
        const by = r.user?.name || (isMinutes ? 'Kairo AI' : 'System');
        return {
            id: r.id,
            by,
            title: r.title || '',
            at: r.at,
            dateKey: formatKey(d),
            dateLabel: formatDate(d),
            time: formatTime(d),
            fullWhen: `${formatDate(d)}, ${formatTime(d)}`,
            is_current: !!r.is_current,
        };
    };

    Alpine.store('pageHistory', {
        open: false,
        page: null,
        icon: 'file-text',
        isMinutes: false,
        state: 'idle', // idle | loading | ready | error
        docState: 'idle', // idle | loading | ready | error
        rows: [],
        next: null,
        canRestore: false,
        selectedId: null,
        activeTitle: '',
        activeEmpty: false,
        restoring: false,

        get selected() {
            return this.rows.find((r) => r.id === this.selectedId) || null;
        },
        get isCurrentSelected() {
            return !this.selected || this.selected.is_current;
        },
        get groups() {
            const out = [];
            for (const r of this.rows) {
                let g = out[out.length - 1];
                if (!g || g.key !== r.dateKey) {
                    g = { key: r.dateKey, label: r.dateLabel, items: [] };
                    out.push(g);
                }
                g.items.push(r);
            }
            return out;
        },

        async show(page, options = {}) {
            if (!page?.id) return;
            const seq = ++loadSeq;
            destroyEditor();
            docCache = new Map();
            opts = options;
            this.page = page;
            this.icon = page.icon || 'file-text';
            this.isMinutes = !!options.isMinutes;
            this.open = true;
            this.state = 'loading';
            this.docState = 'loading';
            this.rows = [];
            this.next = null;
            this.selectedId = null;
            this.activeTitle = page.title || '';
            this.activeEmpty = false;
            this.canRestore = false;
            this.restoring = false;

            try {
                // Đẩy nốt chữ đang chờ lưu (nếu có) để bản Current luôn khớp với nội dung mới gõ
                if (options.flush) await options.flush();
                if (!this.open || seq !== loadSeq) return;
                await this.loadList(seq);
            } catch {
                if (this.open && seq === loadSeq) this.state = 'error';
            }
        },

        async reload() {
            if (!this.page) return;
            const seq = ++loadSeq;
            this.state = 'loading';
            this.docState = 'loading';
            try {
                await this.loadList(seq);
            } catch {
                if (this.open && seq === loadSeq) this.state = 'error';
            }
        },

        async loadList(seq) {
            const res = await api('GET', `/pages/${this.page.id}/versions?page=1`);
            if (!this.open || seq !== loadSeq) return;
            this.rows = (res.data || []).map((r) => mapRow(r, this.isMinutes));
            this.next = res.next_page_url ? 2 : null;
            this.canRestore = !!res.can_restore && !!opts.canEdit;
            this.state = 'ready';

            if (this.rows.length) {
                const first = this.rows[0];
                // Bản hiện tại lấy thẳng từ page đang mở để hiện tức thì (0ms)
                if (first.is_current && this.page.content) {
                    docCache.set(first.id, { title: this.page.title || first.title, content: this.page.content });
                }
                await this.select(first);
            } else {
                this.docState = 'ready';
                this.activeEmpty = true;
            }
        },

        async select(row) {
            if (!row || !this.page) return;
            this.selectedId = row.id;
            this.activeTitle = row.title;
            const cached = docCache.get(row.id);
            if (cached) {
                this.activeTitle = cached.title;
                this.activeEmpty = isDocEmpty(cached.content);
                this.docState = 'ready';
                if (this.activeEmpty) return;
                await new Promise((r) => requestAnimationFrame(r));
                if (this.open && this.selectedId === row.id) await renderDoc(cached.content);
                return;
            }
            this.docState = 'loading';
            try {
                const data = await api('GET', `/pages/${this.page.id}/versions/${row.id}`);
                docCache.set(row.id, { title: data.title || '', content: data.content });
                if (!this.open || this.selectedId !== row.id) return;
                this.activeTitle = data.title || '';
                this.activeEmpty = isDocEmpty(data.content);
                this.docState = 'ready';
                if (this.activeEmpty) return;
                await new Promise((r) => requestAnimationFrame(r));
                if (this.open && this.selectedId === row.id) await renderDoc(data.content);
            } catch {
                if (this.open && this.selectedId === row.id) this.docState = 'error';
            }
        },

        step(dir) {
            const idx = this.rows.findIndex((r) => r.id === this.selectedId);
            if (idx < 0) return;
            const target = this.rows[idx + dir];
            if (target) this.select(target);
        },

        async older() {
            if (!this.next || !this.page) return;
            const p = this.next;
            try {
                const res = await api('GET', `/pages/${this.page.id}/versions?page=${p}`);
                if (!this.open) return;
                const seen = new Set(this.rows.map((r) => r.id));
                for (const r of res.data || []) {
                    if (!seen.has(r.id)) this.rows.push(mapRow(r, this.isMinutes));
                }
                this.next = res.next_page_url ? p + 1 : null;
            } catch (e) {
                toast({ kind: 'error', text: e.message || 'Could not load older versions.' });
            }
        },

        async restore() {
            const row = this.selected;
            if (!row || !this.canRestore || this.isCurrentSelected || this.restoring || this.docState !== 'ready') return;
            this.restoring = true;
            try {
                const { page } = await api('POST', `/pages/${this.page.id}/versions/${row.id}/restore`);
                if (opts.onRestored) await opts.onRestored(page);
                this.close();
                toast(`Page restored to the version from ${row.fullWhen}`);
            } catch (e) {
                toast({ kind: 'error', text: e.message || 'Could not restore this version.' });
            } finally {
                this.restoring = false;
            }
        },

        close() {
            loadSeq++;
            this.open = false;
            this.restoring = false;
            destroyEditor();
            docCache = new Map();
        },
    });
}
