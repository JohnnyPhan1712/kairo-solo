// Ô tìm kiếm trên thanh trên (components/app-shell). Gọi GET /search?q= (SearchController): việc và dự án của người dùng.
import { api } from '../common/utils.js';

export default function register(Alpine) {
    Alpine.data('topbarSearch', () => ({
        q: '',
        open: false,
        busy: false,
        error: '',
        tasks: [],
        projects: [],
        active: -1, // chỉ số trong flat, -1 = chưa chọn dòng nào
        seq: 0, // số thứ tự lần gọi mới nhất: phản hồi của lần cũ bị bỏ
        timer: null,

        get term() { return this.q.trim() },
        get box() { return this.open && this.term.length >= 2 },
        // Hai nhóm kèm chỉ số chung `i` để chuột và ↑ ↓ dùng cùng một danh sách; dự án có `name` (API giữ khóa này), dòng hiện `title`
        get groups() {
            let i = 0;
            return [['Tasks', 'task', this.tasks], ['Projects', 'project', this.projects]].filter(([, , rows]) => rows.length)
                .map(([label, kind, rows]) => ({ label, rows: rows.map((r) => ({ ...r, title: r.title ?? r.name, kind, i: i++, dom: `search-${kind}-${r.id}` })) }));
        },
        get flat() { return this.groups.flatMap((g) => g.rows) },
        get msg() {
            if (this.error) return this.error;
            if (this.flat.length) return '';
            return this.busy ? 'Searching…' : `No results for "${this.term}"`;
        },
        sub(r) {
            return r.kind === 'project' ? 'Project' : [r.parent && `Subtask of ${r.parent}`, r.place].filter(Boolean).join(' · ');
        },

        type() {
            clearTimeout(this.timer);
            this.seq++;
            if (this.term.length < 2) return this.reset();
            this.open = true;
            this.busy = true;
            this.timer = setTimeout(() => this.run(this.term), 250);
        },
        async run(term) {
            const n = ++this.seq;
            try {
                const r = await api('GET', '/search?q=' + encodeURIComponent(term));
                if (n !== this.seq) return;
                this.tasks = r.tasks;
                this.projects = r.projects;
                this.error = '';
                this.active = -1;
            } catch (e) {
                if (n !== this.seq) return;
                this.tasks = this.projects = [];
                this.error = e.message;
            } finally {
                if (n === this.seq) this.busy = false;
            }
        },
        reset() {
            this.tasks = this.projects = [];
            this.error = '';
            this.busy = false;
            this.active = -1;
            this.open = false;
        },
        move(d) {
            const n = this.flat.length;
            if (!n) return;
            this.open = true;
            this.active = this.active < 0 ? (d > 0 ? 0 : n - 1) : (this.active + d + n) % n;
            this.$nextTick(() => document.getElementById(this.flat[this.active].dom)?.scrollIntoView({ block: 'nearest' }));
        },
        go() {
            const r = this.flat[Math.max(this.active, 0)];
            if (this.box && r) location.href = r.url;
        },
    }));
}
