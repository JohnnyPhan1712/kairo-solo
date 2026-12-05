// Ô tìm kiếm trên thanh trên (components/app-shell). Gọi GET /search (SearchController): việc, dự án, người.
// Đợt 26 (học Asana): chip lọc loại, nhóm Recents (localStorage kairo.recents), "Show more", bấm người để xem việc họ phụ trách.
import { api } from '../common/utils.js';

const KEY = 'kairo.recents';
const SHOWN = 5; // dòng mỗi nhóm lúc đầu; máy chủ trả tối đa 20
const KINDS = { tasks: ['Tasks', 'task'], projects: ['Projects', 'project'], people: ['People', 'person'] };

const readRecents = () => {
    try { return JSON.parse(localStorage.getItem(KEY) || '[]').filter((r) => r && r.id && r.url) } catch { return [] }
};
// Ghi một mục vào đầu Recents (bỏ trùng, giữ 8); localStorage hỏng thì bỏ qua
const remember = (item) => {
    try {
        const list = [item, ...readRecents().filter((r) => !(r.type === item.type && String(r.id) === String(item.id)))].slice(0, 8);
        localStorage.setItem(KEY, JSON.stringify(list));
    } catch { /* không có localStorage: không hiện Recents */ }
};

export default function register(Alpine) {
    // BR04.05, trang kết quả (search/results): đổi một bộ lọc là tải lại trang; Date range đợi đủ hai ngày
    Alpine.data('searchFilters', (due) => ({
        due,
        go(e) {
            const f = this.$el;
            if (e.target.name === 'due' && this.due === 'range') return;
            if (['from', 'to'].includes(e.target.name) && !(f.elements.from?.value && f.elements.to?.value)) return;
            f.requestSubmit();
        },
    }));
    Alpine.data('topbarSearch', () => ({
        q: '',
        open: false,
        busy: false,
        error: '',
        res: { tasks: [], projects: [], people: [] },
        chip: '', // '' | 'tasks' | 'projects' | 'people': chỉ tìm loại đó
        person: null, // { id, name }: đang xem việc người đó phụ trách
        all: {}, // nhóm nào đã bấm "Show more"
        recents: [],
        active: -1, // chỉ số trong flat, -1 = chưa chọn dòng nào
        seq: 0, // số thứ tự lần gọi mới nhất: phản hồi của lần cũ bị bỏ
        timer: null,

        init() {
            // Trang kết quả (BR04.05): ô giữ từ khóa đang xem, như Asana
            if (location.pathname === '/search/results') this.q = new URLSearchParams(location.search).get('q') || '';
            // Trang dự án: ghi dự án vào Recents khi tải
            const m = location.pathname.match(/^\/projects\/(\d+)\/?$/);
            const p = m && window.taskState?.projects?.find((x) => x.code === m[1]);
            if (p) remember({ type: 'project', id: p.code, title: p.name, sub: 'Project', url: `/projects/${p.code}`, route: p.route, done: false });
            // Mở panel chi tiết một việc (`panel` nằm trên <body>): lấy tiêu đề, dự án từ store 'tasks'
            this.$watch('panel', (id) => {
                const t = id && Alpine.store('tasks')?.get?.(id);
                if (!t || !t.title) return;
                const p = t.project && Alpine.store('tasks').project(t.project);
                remember({ type: 'task', id: t.id, title: t.title, sub: p ? p.name : 'My tasks', route: p ? p.route : null, done: t.status === 'done',
                    url: p ? `/projects/${p.code}?task=${t.id}` : `/my-tasks?task=${t.id}` });
            });
            // Đóng ô (bấm ra ngoài, Esc) thì bỏ chip, như Asana; mở lại show() tải lại theo trạng thái mặc định
            this.$watch('open', (v) => { if (!v && this.chip) { this.chip = ''; this.res = { tasks: [], projects: [], people: [] } } });
        },

        get term() { return this.q.trim() },
        // Chip chưa gõ chữ vẫn tìm: máy chủ liệt kê cả loại đó
        get searching() { return !!this.term || !!this.person || !!this.chip },
        get box() { return this.open },
        // Nhóm kèm chỉ số chung `i` để chuột và ↑ ↓ dùng cùng một danh sách; dự án, người có `name`, dòng hiện `title`
        get groups() {
            let i = 0;
            const make = (label, kind, rows, key) => ({
                label, key,
                more: key && rows.length > SHOWN && !this.all[key] ? `Show more ${key}` : '',
                rows: (key && !this.all[key] ? rows.slice(0, SHOWN) : rows).map((r) => {
                    const k = r.type || kind;
                    return { ...r, kind: k, title: r.title ?? r.name, place: r.sub ?? this.sub({ ...r, kind: k }), i: i++, dom: `search-${k}-${r.id}` };
                }),
            });
            if (!this.searching) return this.recents.length ? [make('Recents', 'task', this.recents, '')] : [];
            return Object.entries(KINDS).filter(([k]) => this.res[k].length)
                .map(([k, [label, kind]]) => make(this.person && k === 'tasks' ? `Tasks assigned to ${this.person.name}` : !this.term && k === 'tasks' ? 'My open tasks' : label, kind, this.res[k], k));
        },
        get flat() { return this.groups.flatMap((g) => g.rows) },
        get msg() {
            if (!this.searching) return '';
            if (this.error) return this.error;
            if (this.flat.length) return '';
            return this.busy ? 'Searching…' : this.person ? `No tasks assigned to ${this.person.name}` : this.term ? `No results for "${this.term}"` : `No ${this.chip} yet`;
        },
        sub(r) {
            return r.kind === 'project' ? 'Project' : r.kind === 'person' ? r.email : [r.parent && `Subtask of ${r.parent}`, r.place].filter(Boolean).join(' · ');
        },
        // Tiêu đề cắt thành đoạn {t, b}: b = phần khớp từ khóa (in đậm); vẽ bằng x-text nên không cần escape HTML
        parts(title) {
            const s = String(title ?? '');
            if (!this.term || this.person) return [{ t: s, b: false }];
            const re = new RegExp('(' + this.term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'i');
            return s.split(re).map((t, n) => ({ t, b: n % 2 === 1 })).filter((x) => x.t);
        },
        short(due) {
            const m = String(due || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (!m) return '';
            const d = new Date(+m[1], +m[2] - 1, +m[3]);
            return d.toLocaleDateString('en-US', d.getFullYear() === new Date().getFullYear() ? { month: 'short', day: 'numeric' } : { month: 'short', day: 'numeric', year: 'numeric' });
        },

        show() {
            if (!this.open) this.refresh();
        },
        type() {
            this.person = null; // gõ lại thì bỏ chế độ "việc của một người"
            this.refresh();
        },
        setChip(k) {
            this.chip = this.chip === k ? '' : k;
            this.person = null;
            this.refresh();
        },
        refresh() {
            clearTimeout(this.timer);
            this.seq++;
            this.active = -1;
            this.all = {};
            this.open = true;
            if (!this.searching) {
                this.recents = readRecents();
                this.busy = false;
                this.error = '';
                this.res = { tasks: [], projects: [], people: [] };
                return;
            }
            this.busy = true;
            this.timer = setTimeout(() => this.run(), 250);
        },
        async run() {
            const n = ++this.seq;
            const qs = new URLSearchParams(this.person ? { assignee: this.person.id } : { q: this.term });
            if (this.chip && !this.person) qs.set('type', this.chip);
            try {
                const r = await api('GET', '/search?' + qs);
                if (n !== this.seq) return;
                this.res = { tasks: r.tasks, projects: r.projects, people: r.people || [] };
                this.error = '';
                this.active = -1;
            } catch (e) {
                if (n !== this.seq) return;
                this.res = { tasks: [], projects: [], people: [] };
                this.error = e.message;
            } finally {
                if (n === this.seq) this.busy = false;
            }
        },
        pickPerson(r) {
            this.person = { id: r.id, name: r.name };
            this.q = '';
            this.refresh();
        },
        back() {
            this.person = null;
            this.refresh();
        },
        // Bấm một dòng: người thì đổi sang việc họ phụ trách; việc, dự án thì ghi Recents rồi để liên kết chạy
        pick(r, e) {
            if (r.kind === 'person') {
                e?.preventDefault();
                return this.pickPerson(r);
            }
            remember({ type: r.kind, id: r.id, title: r.title, sub: r.place, url: r.url, route: r.route ?? null, done: !!r.done });
        },
        viewAll() {
            location.href = '/search/results?' + new URLSearchParams({ q: this.term, type: this.chip === 'projects' ? 'projects' : 'tasks' });
        },
        reset() {
            this.open = false;
            this.active = -1;
        },
        move(d) {
            const n = this.flat.length;
            if (!n) return;
            this.open = true;
            this.active = this.active < 0 ? (d > 0 ? 0 : n - 1) : (this.active + d + n) % n;
            this.$nextTick(() => document.getElementById(this.flat[this.active].dom)?.scrollIntoView({ block: 'nearest' }));
        },
        go(e) {
            // Chưa gõ gì (Recents, danh sách theo chip) thì phải chọn dòng bằng ↑ ↓ trước, tránh nhảy trang khi bấm Enter nhầm
            if (e?.isComposing || e?.keyCode === 229) return; // Enter chốt chữ của bộ gõ (IME), không phải mở kết quả
            // BR04.05 (như Asana "Enter to view all results"): đã gõ chữ mà chưa chọn dòng thì sang trang kết quả
            if (this.term && !this.person && this.active < 0) return this.viewAll();
            const r = this.flat[this.person ? Math.max(this.active, 0) : this.active];
            if (!this.open || !r) return;
            if (r.kind === 'person') return this.pickPerson(r);
            this.pick(r);
            location.href = r.url;
        },
    }));
}
