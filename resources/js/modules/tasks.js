// Module Việc và Inbox (UC04–UC10). Phụ trách: Quân.
// Chép từ mockup: tasks.js: store "tasks", các đoạn "// ---- tasks", "// ---- inline editors", "// ---- milestones ... dependencies".
// Mỗi component một Alpine.data(...) đăng ký trong hàm dưới; kairo.js tự gọi hàm này.
import { api } from '../common/utils.js';

export default function register(Alpine) {
    // Inbox (UC10, mockup/inbox): lọc theo nguồn và sắp xếp ngay trên trình duyệt; mỗi thao tác gọi route thật,
    // xong thì mục rời danh sách và số đếm trên thanh bên giảm. rows: [{ id, key, title }], key là nguồn của mục.
    Alpine.data('inbox', (rows) => ({
        rows,
        sel: [],
        sort: 'new',
        gone: [],
        fOpen: false,
        sOpen: false,
        sorts: { new: 'Newest', old: 'Oldest', due: 'Due soonest' },
        live() { return this.rows.filter((r) => !this.gone.includes(r.id)) },
        match(k) { return !this.sel.length || this.sel.includes(k) },
        n(k) { return this.live().filter((r) => r.key === k).length },
        shown() { return this.live().filter((r) => this.match(r.key)).length },
        toggle(k) { this.sel = this.sel.includes(k) ? this.sel.filter((x) => x !== k) : [...this.sel, k] },
        order(body) {
            const t = (r, k) => (r.dataset[k] ? Date.parse(r.dataset[k]) : Infinity); // không có hạn thì xếp cuối
            const key = { new: (r) => -t(r, 'at'), old: (r) => t(r, 'at'), due: (r) => t(r, 'due') }[this.sort];
            [...body.children].sort((a, b) => (key(a) > key(b)) - (key(a) < key(b))).forEach((r) => body.append(r));
        },
        leave(id) { this.gone = [...this.gone, id]; this.$dispatch('inbox-count', -1) },
        back(id) { this.gone = this.gone.filter((x) => x !== id); this.$dispatch('inbox-count', 1) },
        async run(request, ok) {
            try {
                ok(await request);
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
        // Only me: Convert to task; một dự án: gán dự án, cũng rời Inbox sang todo (BR02)
        convert(r, select) {
            const project = select.value;
            const where = project ? select.selectedOptions[0].text : 'My tasks';
            this.run(project ? api('PATCH', `/tasks/${r.id}`, { project_id: +project }) : api('PATCH', `/tasks/${r.id}/status`, { action: 'convert' }), () => {
                this.leave(r.id);
                this.$dispatch('app-toast', `“${r.title}” is a task in ${where}`);
            });
        },
        // Xóa ngay, không hỏi; Undo trong thông báo (UC09 1a, UC40)
        remove(r) {
            this.run(api('DELETE', `/tasks/${r.id}`), (res) => {
                this.leave(r.id);
                this.$dispatch('app-toast', {
                    text: `Deleted “${r.title}”`,
                    undo: async () => { await api('POST', `/undo/${res.batch_id}`); this.back(r.id) },
                    done: 'Back in your Inbox',
                });
            });
        },
        // BR03: Accept vào My tasks; Decline bỏ người phụ trách, việc ở lại dự án
        respond(r, action) {
            this.run(api('PATCH', `/tasks/${r.id}/status`, { action }), () => {
                this.leave(r.id);
                this.$dispatch('app-toast', action === 'accept' ? `“${r.title}” is in My tasks` : `“${r.title}” declined. It stays in the project with no one on it`);
            });
        },
    }));
}
