// BR04.08: trang soạn bài cập nhật trạng thái (projects/status-draft.blade.php) và cách hiện mục nổi bật (partials/status-highlights).
import { api, keepAlive } from '../common/utils.js';

const SAVE_AFTER = 1000;
const HEADS = { summary: '<h2>Summary</h2>', next: '<h2>Next steps</h2>' };
// Một bài lưu một HTML: hai phần có tiêu đề như bài cũ; bài không có tiêu đề (MCP) thì cả bài là Summary
const split = (html) => {
    const m = /^(?:<h2>Summary<\/h2>([\s\S]*?))?(?:<h2>Next steps<\/h2>([\s\S]*))?$/.exec(html);
    return m ? { summary: m[1] || '', next: m[2] || '' } : { summary: html, next: '' };
};
const join = (f) => ['summary', 'next'].map((k) => (f[k] ? HEADS[k] + f[k] : '')).join('');
const toast = (detail) => window.dispatchEvent(new CustomEvent('app-toast', { detail }));

export default function register(Alpine) {
    Alpine.store('statusHl', {
        names: {
            incomplete_assignee: 'Incomplete tasks by assignee',
            completed_assignee: 'Completed tasks by assignee',
            incomplete_section: 'Incomplete tasks by section',
        },
        title(b) {
            return this.names[b.kind] || `${b.state[0].toUpperCase()}${b.state.slice(1)} ${b.kind}`;
        },
        // "just now", "5 minutes ago" như Asana
        ago(at) {
            const s = (new Date(at) - Date.now()) / 1000;
            const f = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });
            if (s > -60) return 'just now';
            const [n, unit] = s > -3600 ? [s / 60, 'minute'] : s > -86400 ? [s / 3600, 'hour'] : [s / 86400, 'day'];
            return f.format(Math.ceil(n), unit);
        },
        // Trục dọc: 0, giữa, đỉnh (số chẵn để vạch giữa là số nguyên)
        top(b) {
            return Math.max(2, 2 * Math.ceil(Math.max(0, ...b.rows.map((r) => r.n)) / 2));
        },
        ticks(b) {
            const t = this.top(b);
            return [t, t / 2, 0];
        },
    });

    Alpine.data('statusDraft', (draft, project, counts, reminder) => ({
        st: Alpine.store('tasks'),
        code: String(project.id),
        project,
        counts,
        reminder,
        draft,
        f: { title: draft.title, status: draft.status, fields: draft.fields, ...split(draft.body) },
        collaborators: draft.collaborators,
        highlights: draft.highlights,
        picks: { milestones: { state: 'completed', weeks: 2 }, tasks: { state: 'completed', weeks: 2 } }, // lựa chọn ở thẻ Highlights
        tab: '',
        share: false,
        over: false, // đang kéo một thẻ Highlights qua bài
        busy: false,
        gone: false, // đã đăng hoặc xóa: thôi tự lưu
        sent: {}, // giá trị máy chủ đã có
        timer: null,
        saving: null,
        at: draft.at,
        init() {
            this.tab = this.previous ? 'previous' : 'highlights';
            this.sent = this.data;
            this.$watch('f', () => {
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.busy || this.save(), SAVE_AFTER);
            });
            this.leave = () => this.gone || !Object.keys(this.changes).length || keepAlive(() => api('PATCH', `/status-drafts/${this.draft.id}`, this.changes)).catch(() => {}); // trang đang đóng: gửi ngay, không chờ lần trước
            window.addEventListener('pagehide', this.leave);
        },
        destroy() {
            window.removeEventListener('pagehide', this.leave);
        },
        get data() {
            return { title: this.f.title, status: this.f.status, fields: this.f.fields, body: join(this.f) };
        },
        // Chỉ ô mình đã đổi, để không ghi đè ô người cùng soạn vừa sửa
        // shortcut: hai người cùng gõ một phần thì người lưu sau thắng, khi cần soạn chung thật thì khóa theo phần
        get changes() {
            return Object.fromEntries(Object.entries(this.data).filter(([k, v]) => JSON.stringify(v) !== JSON.stringify(this.sent[k])));
        },
        get overview() {
            return Alpine.store('overview');
        },
        get previous() {
            return this.overview.updates.find((u) => u.id !== this.draft.update);
        },
        get owner() {
            return this.overview.members.find((m) => m.role === 'owner')?.name || '';
        },
        get workers() {
            return this.overview.members.filter((m) => ['owner', 'editor'].includes(m.role) && m.id !== this.draft.author);
        },
        get notified() {
            const n = this.overview.members.length - 1;
            return `${n} ${n === 1 ? 'person' : 'people'}`;
        },
        get due() {
            return this.project.due ? new Date(this.project.due + 'T00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '';
        },
        get placeholder() {
            return `${this.project.name} - ${new Date().toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}`;
        },
        fail(e) {
            toast({ kind: 'error', text: e.message });
        },
        // Tự lưu: một lần gửi một lúc, gõ tiếp trong lúc gửi thì gửi lần nữa. Trả false khi lỗi.
        async save() {
            clearTimeout(this.timer);
            while (this.saving) await this.saving.catch(() => {});
            const part = this.changes;
            if (this.gone || !Object.keys(part).length) return true;
            this.saving = api('PATCH', `/status-drafts/${this.draft.id}`, part);
            try {
                const d = await this.saving;
                this.sent = { ...this.sent, ...part };
                this.at = d.at;
                this.overview.drafts = this.overview.drafts.map((x) => (x.id === d.id ? d : x));
                return true;
            } catch (e) {
                this.fail(e);
                return false;
            } finally {
                this.saving = null;
            }
        },
        async go(url) {
            (await this.save()) && (location.href = url);
        },
        async post() {
            if (this.busy) return;
            this.busy = true;
            clearTimeout(this.timer);
            try {
                while (this.saving) await this.saving.catch(() => {});
                const u = await api('POST', `/status-drafts/${this.draft.id}/post`, this.changes);
                this.gone = true;
                location.href = `/projects/${this.code}?status=${u.id}`;
            } catch (e) {
                this.fail(e);
                this.busy = false;
            }
        },
        async discard() {
            if (this.busy) return;
            this.busy = true;
            clearTimeout(this.timer);
            try {
                while (this.saving) await this.saving.catch(() => {});
                await api('DELETE', `/status-drafts/${this.draft.id}`);
                this.gone = true;
                location.href = `/projects/${this.code}`;
            } catch (e) {
                this.fail(e);
                this.busy = false;
            }
        },
        async remind(on) {
            try {
                this.reminder = (await api('PATCH', `/projects/${this.code}/status-reminder`, { on })).on;
                toast(on ? 'You will get a reminder in Inbox every Friday' : 'Friday reminder turned off');
            } catch (e) {
                this.reminder = !on;
                this.fail(e);
            }
        },
        async collaborate(id) {
            const ids = this.collaborators.includes(id) ? this.collaborators.filter((x) => x !== id) : [...this.collaborators, id];
            try {
                this.collaborators = (await api('PATCH', `/status-drafts/${this.draft.id}`, { collaborators: ids })).collaborators;
            } catch (e) {
                this.fail(e);
            }
        },
        person(id) {
            return this.overview.members.find((m) => m.id === id)?.name || 'Someone';
        },
        // ---- Highlights
        async change(method, path, body) {
            try {
                this.highlights = (await api(method, `/status-drafts/${this.draft.id}/highlights${path}`, body)).highlights;
                return true;
            } catch (e) {
                this.fail(e);
            }
        },
        async add(kind) {
            if (!(await this.change('POST', '', { kind, ...this.picks[kind] }))) return;
            this.$nextTick(() => this.$refs.body.lastElementChild.scrollIntoView({ block: 'end' }));
            toast('Added to your update');
        },
        refresh(b) {
            return this.change('PUT', '/' + b.key);
        },
        drop(b) {
            return this.change('DELETE', '/' + b.key);
        },
    }));
}
