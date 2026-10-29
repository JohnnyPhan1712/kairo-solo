// Module Dự án, bình luận, Messages (UC15–UC19). Phụ trách: Chiến.
// Chép từ mockup: mockup/projects (danh sách, New project), store "stars" của app.js (thay bằng starred của máy chủ).
import { api } from '../common/utils.js';

export default function register(Alpine) {
    // Danh sách dự án (UC15, UC17). rows: ProjectService::listFor
    Alpine.data('projectList', (rows) => ({
        rows,
        q: '',
        sel: { owner: [], role: [], status: [] },
        starred: false,
        sort: 'name',
        menu: null,
        sorts: { name: 'Name', due: 'Due soonest', progress: 'Progress' },
        np: false,
        npName: '',
        npTpl: 'blank',
        npErr: '',
        npBusy: false,
        npFail: false,

        status(r) { return r.archived ? 'archived' : 'active' },
        activeFilters() { return Object.values(this.sel).reduce((n, a) => n + a.length, 0) + (this.starred ? 1 : 0) },
        toggle(k, v) { this.sel[k] = this.sel[k].includes(v) ? this.sel[k].filter((x) => x !== v) : [...this.sel[k], v] },
        match(r) {
            if (this.q.trim() && !r.name.toLowerCase().includes(this.q.trim().toLowerCase())) return false;
            if (this.starred && !r.starred) return false;
            const d = { owner: r.owner, role: r.role, status: this.status(r) };
            return Object.keys(this.sel).every((k) => !this.sel[k].length || this.sel[k].includes(d[k]));
        },
        // Dự án lưu trữ luôn xếp cuối; không có hạn xếp cuối trong phần còn lại
        get shown() {
            const v = { name: (r) => r.name.toLowerCase(), due: (r) => r.due || '9999', progress: (r) => -(r.total ? r.done / r.total : 0) }[this.sort];
            return this.rows.filter((r) => this.match(r)).sort((a, b) => a.archived - b.archived || (v(a) > v(b)) - (v(a) < v(b)));
        },
        pct(r) { return r.total ? Math.round((r.done / r.total) * 100) : 0 },
        clear() { this.q = ''; this.starred = false; this.sel = { owner: [], role: [], status: [] } },
        async run(request, ok) {
            try { ok(await request) } catch (e) { this.$dispatch('app-toast', { kind: 'error', text: e.message }) }
        },

        star(r) {
            this.run(api('PATCH', `/projects/${r.id}/star`), ({ starred }) => {
                r.starred = starred;
                this.$dispatch('star-changed', { id: r.id, name: r.name, route: r.route, starred });
                this.$dispatch('app-toast', starred ? `${r.name} is now in your sidebar` : `${r.name} removed from your sidebar`);
            });
        },
        archive(r) {
            this.menu = null;
            this.run(api('PATCH', `/projects/${r.id}`, { archived: !r.archived }), ({ archived }) => {
                r.archived = archived;
                this.$dispatch('star-changed', { id: r.id, name: r.name, route: r.route, starred: r.starred && !archived });
                this.$dispatch('app-toast', archived ? `${r.name} archived. It is read-only now` : `${r.name} is active again`);
            });
        },
        // Xóa ngay kèm Undo (UC15 1c): dự án cùng việc, message vào Trash của tôi
        remove(r) {
            this.menu = null;
            this.run(api('DELETE', `/projects/${r.id}`), (res) => {
                const at = this.rows.indexOf(r);
                this.rows.splice(at, 1);
                this.$dispatch('star-changed', { id: r.id, starred: false });
                this.$dispatch('app-toast', {
                    text: res.message,
                    undo: async () => {
                        await api('POST', `/undo/${res.batch_id}`);
                        this.rows.splice(at, 0, r);
                        if (r.starred) this.$dispatch('star-changed', { id: r.id, name: r.name, route: r.route, starred: true });
                    },
                    done: `${r.name} restored`,
                });
            });
        },

        // New project (UC15, BR35): tên và mẫu; tạo xong mở trang dự án
        openNew() {
            Object.assign(this, { np: true, npName: '', npTpl: 'blank', npErr: '', npFail: false });
            this.$nextTick(() => this.$refs.npName.focus());
        },
        async createProject() {
            const name = this.npName.trim();
            this.npErr = !name ? 'Give the project a name.' : name.length > 100 ? 'Keep the name under 100 characters.' : '';
            if (this.npErr) return this.$refs.npName.focus();
            this.npBusy = true;
            this.npFail = false;
            try {
                location.href = (await api('POST', '/projects', { name, template: this.npTpl })).url;
            } catch {
                this.npFail = true;
                this.npBusy = false;
            }
        },
    }));

    // Đầu trang dự án: Chủ dự án đổi tên tại chỗ (UC15 1a)
    Alpine.data('projectHead', (id, name) => ({
        name,
        editing: false,
        draft: '',
        start() { this.draft = this.name; this.editing = true; this.$nextTick(() => this.$refs.name.select()) },
        async save() {
            const draft = this.draft.trim();
            this.editing = false;
            if (!draft || draft === this.name) return;
            try {
                this.name = (await api('PATCH', `/projects/${id}`, { name: draft })).name;
                document.title = `${this.name} · Kairo`;
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
    }));
}
