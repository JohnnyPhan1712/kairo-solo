// Module Việc và Inbox (UC04–UC10). Phụ trách: Quân.
// Chép từ mockup: tasks.js: store "tasks", các đoạn "// ---- tasks", "// ---- inline editors", "// ---- milestones ... dependencies".
// Mỗi component một Alpine.data(...) đăng ký trong hàm dưới; kairo.js tự gọi hàm này.
import { api } from '../common/utils.js';

export default function register(Alpine) {
    // Inbox (UC10, mockup/inbox): lọc theo nguồn và sắp xếp ngay trên trình duyệt; mỗi thao tác gọi route thật,
    // xong thì mục rời danh sách và số đếm trên thanh bên giảm. rows: [{ id, key, title, text, group }], key là nguồn,
    // text là tiêu đề + mô tả viết thường, group là nhóm hạn (0 Overdue, 1 Today, 2 This week, 3 Later, 4 No due date).
    Alpine.data('inbox', (rows) => ({
        rows,
        sel: [], // chip đang bật: nguồn ('cal:3', 'email', 'assigned') và hạn ('due:0'...)
        q: '',
        picked: [], // id mục đang chọn để thao tác hàng loạt (21.5)
        sort: 'new',
        gone: [],
        fOpen: false,
        sOpen: false,
        sorts: { new: 'Newest', old: 'Oldest', due: 'Due soonest' },
        live() { return this.rows.filter((r) => !this.gone.includes(r.id)) },
        // Chip "This week" gồm cả hôm nay
        has(r, k) { return k.startsWith('due:') ? +k.slice(4) === r.group || (k === 'due:2' && r.group === 1) : r.key === k },
        // Trong một nhóm chip là "hoặc", giữa nguồn, hạn và ô tìm là "và"
        show(r) {
            const q = this.q.trim().toLowerCase();
            return [this.sel.filter((k) => !k.startsWith('due:')), this.sel.filter((k) => k.startsWith('due:'))]
                .every((ks) => !ks.length || ks.some((k) => this.has(r, k))) && (!q || r.text.includes(q));
        },
        n(k) { return this.live().filter((r) => this.has(r, k)).length },
        shown() { return this.live().filter((r) => this.show(r)).length },
        groupShown(g) { return this.live().some((r) => r.group === g && this.show(r)) },
        toggle(k) { this.sel = this.sel.includes(k) ? this.sel.filter((x) => x !== k) : [...this.sel, k] },
        order(body) {
            const t = (r, k) => (r.dataset[k] ? Date.parse(r.dataset[k]) : Infinity); // không có hạn thì xếp cuối
            // Due soonest: theo nhóm hạn, tiêu đề nhóm đứng đầu nhóm, rồi theo hạn
            const key = { new: (r) => [-t(r, 'at')], old: (r) => [t(r, 'at')], due: (r) => [+r.dataset.group, 'head' in r.dataset ? 0 : 1, t(r, 'due')] }[this.sort];
            const cmp = (a, b) => { const i = a.findIndex((x, j) => x !== b[j]); return i < 0 ? 0 : a[i] < b[i] ? -1 : 1 };
            [...body.children].sort((a, b) => cmp(key(a), key(b))).forEach((r) => body.append(r));
        },
        leave(id) { this.gone = [...this.gone, id]; this.picked = this.picked.filter((x) => x !== id); this.$dispatch('inbox-count', -1) },
        back(id) { this.gone = this.gone.filter((x) => x !== id); this.$dispatch('inbox-count', 1) },
        // Chọn tất cả theo bộ lọc đang hiện; Pending không chọn được (BR03)
        pickable() { return this.live().filter((r) => !r.pending && this.show(r)).map((r) => r.id) },
        pick(id) { this.picked = this.picked.includes(id) ? this.picked.filter((x) => x !== id) : [...this.picked, id] },
        pickAll(on) { this.picked = on ? this.pickable() : [] },
        allPicked() { const ids = this.pickable(); return ids.length > 0 && ids.every((id) => this.picked.includes(id)) },
        // Mục đã chọn mà bộ lọc hay ô tìm đang ẩn thì không đếm, không gửi (người dùng không thấy chúng)
        chosen() { const ids = this.pickable(); return this.picked.filter((id) => ids.includes(id)) },
        // Một lần gọi, một lô: Delete có một Undo cho cả lô; mục bị bỏ qua báo kèm lý do đầu tiên
        bulk(action, project = null) {
            const byId = Object.fromEntries(this.rows.map((r) => [r.id, r]));
            this.run(api('POST', '/inbox/bulk', { ids: this.chosen(), action, project_id: project?.id ?? null }), (res) => {
                res.done.forEach((id) => this.leave(id));
                const n = res.done.length;
                const what = n === 1 ? `“${byId[res.done[0]].title}”` : `${n} items`;
                // Một thông báo duy nhất (toast mới thay toast cũ), nên mục bị bỏ qua ghi kèm lý do đầu tiên
                const note = res.skipped.length ? ` ${res.skipped.length} skipped: ${res.skipped[0].reason}` : '';
                if (!n) return this.$dispatch('app-toast', { kind: 'error', text: note.trim() });
                this.$dispatch('app-toast', action === 'delete' ? {
                    text: `Deleted ${what}.${note}`,
                    undo: async () => { await api('POST', `/undo/${res.batch_id}`); res.done.forEach((id) => this.back(id)) },
                    done: 'Back in your Inbox',
                } : `${what} ${n === 1 ? 'is a task' : 'are tasks'} in ${project ? project.name : 'My tasks'}.${note}`);
            });
        },
        async run(request, ok) {
            try {
                ok(await request);
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
        // Không có dự án: Convert to task vào My tasks; một dự án { id, name }: gán dự án, cũng rời Inbox sang todo (BR02)
        convert(r, project = null) {
            this.run(project ? api('PATCH', `/tasks/${r.id}`, { project_id: project.id }) : api('PATCH', `/tasks/${r.id}/status`, { action: 'convert' }), () => {
                this.leave(r.id);
                this.$dispatch('app-toast', `“${r.title}” is a task in ${project ? project.name : 'My tasks'}`);
            });
        },
        // Xóa ngay, không hỏi; Undo trong thông báo (UC09 1a, UC37)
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
