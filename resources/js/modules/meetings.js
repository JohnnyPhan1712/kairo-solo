// 2026-11-26, Meeting (docs/plans/2026-11-25-meeting.md): trang Meetings (meetingList) và trang một meeting (meetingPage).
import { api, keepAlive } from '../common/utils.js';

const toast = (el, detail) => el.dispatchEvent(new CustomEvent('app-toast', { detail, bubbles: true }));
const SAVE_DELAY = 600; // ms ngừng gõ thì lưu biên bản
const POLL_MS = 5000; // đang chờ AI: hỏi lại trạng thái
// ?tab=previous đọc lúc nạp trang: taskView ghi lại URL (?view=…) trước khi view Meetings dựng; chỉ dùng cho lần mở đầu
let startTab = new URLSearchParams(location.search).get('tab');

export default function register(Alpine) {
    // View Meetings (shared/meetings.blade.php) của My tasks (pid null: tab Upcoming / Previous meetings, lọc theo dự án '' tất cả,
    // 'private' hoặc id) hoặc của dự án pid. Dữ liệu tải khi view mở (GET /meetings?project=).
    Alpine.data('meetingList', (pid) => ({
        pid,
        loaded: false,
        rows: [],
        upcoming: [],
        google: null,
        canRecord: false,
        tab: startTab === 'previous' ? 'previous' : 'upcoming',
        filter: '',
        sort: 'new',
        async init() {
            if (this.tab === 'previous') this.go('previous'); // giữ ?tab=previous trên URL sau khi taskView ghi lại
            startTab = null;
            try {
                const d = await api('GET', '/meetings' + (pid ? '?project=' + encodeURIComponent(pid) : ''));
                Object.assign(this, { rows: d.meetings, upcoming: d.upcoming, google: d.google, canRecord: d.canRecord, loaded: true });
            } catch (e) {
                toast(this.$root, { kind: 'error', text: e.message });
            }
        },
        get projects() {
            const seen = new Map();
            this.rows.forEach((r) => r.project && seen.set(String(r.project.id), r.project.name));
            return [...seen].sort((a, b) => a[1].localeCompare(b[1]));
        },
        get shown() {
            const f = this.filter;
            const rows = f ? this.rows.filter((r) => (f === 'private' ? !r.project : String(r.project?.id) === f)) : this.rows;
            return this.sort === 'old' ? [...rows].reverse() : rows; // máy chủ trả mới nhất trước
        },
        go(tab) {
            this.tab = tab;
            const q = new URLSearchParams(location.search);
            tab === 'previous' ? q.set('tab', 'previous') : q.delete('tab');
            history.replaceState(history.state, '', '?' + q);
        },
    }));

    // Trang một meeting: biên bản (Page) lưu khi ngừng gõ, gắn dự án, xóa
    // Trang này không có store "tasks": bỏ updatedAt của page để editor không gọi store.touch
    Alpine.data('meetingPage', (meeting, projects) => ({
        m: {
            ...meeting,
            page: meeting.page && (({ updatedAt, ...p }) => p)(meeting.page), // eslint-disable-line no-unused-vars
            suggestions: meeting.suggestions.map((s) => ({ ...s, assignee: s.assignee ? String(s.assignee) : '', due: s.due || '' })),
        },
        projects,
        saving: false,
        timer: null,
        more: false, // "Show more": chi tiết và bản chép lời (như Asana)
        // Nút quay lại, sau khi xóa: view Meetings nơi meeting thuộc (giống MeetingService::viewUrl)
        get back() {
            return this.m.project ? `/projects/${this.m.project.id}?view=meetings` : '/my-tasks?view=meetings&tab=previous';
        },
        init() {
            this.poll();
            if (!this.m.page || !this.m.canEdit) return;
            let last = JSON.stringify(this.m.page.content);
            this.$watch('m.page', () => {
                const now = JSON.stringify(this.m.page.content);
                if (now === last) return;
                last = now;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.save(), SAVE_DELAY);
            });
            addEventListener('pagehide', () => this.timer && keepAlive(() => this.save()));
        },
        async save() {
            clearTimeout(this.timer);
            this.timer = null;
            const p = this.m.page;
            this.saving = true;
            try {
                await api('PATCH', `/pages/${p.id}`, { content: p.content, content_text: p.contentText });
            } catch (e) {
                toast(this.$root, { kind: 'error', text: e.message });
            } finally {
                this.saving = false;
            }
        },
        // Đang chờ AI: hỏi lại mỗi 5 giây, xong (hoặc lỗi) thì tải lại trang để dựng editor với biên bản mới
        poll() {
            if (this.m.status !== 'processing') return;
            setTimeout(async () => {
                try {
                    const { meeting } = await api('GET', `/meetings/${this.m.id}`);
                    if (meeting.status !== 'processing') return location.reload();
                } catch {
                    // mất mạng: thử lại lần sau
                }
                this.poll();
            }, POLL_MS);
        },
        async regenerate() {
            if (this.m.page && !confirm('Write the minutes again from the transcript? Your edits stay in the version history of the old text.')) return;
            try {
                const { meeting } = await api('POST', `/meetings/${this.m.id}/regenerate`);
                this.m.status = meeting.status;
                this.m.error = null;
                this.poll();
            } catch (e) {
                toast(this.$root, { kind: 'error', text: e.message });
            }
        },
        // ---- Bước 3: việc gợi ý. assignee giữ dạng chuỗi cho <select>; gửi số hoặc null
        busy: false,
        async add(list) {
            this.busy = true;
            try {
                const items = list.map((s) => ({ id: s.id, title: s.title.trim(), assignee: s.assignee ? Number(s.assignee) : null, due: s.due || null }));
                const { created, meeting } = await api('POST', `/meetings/${this.m.id}/suggestions`, { items });
                this.sync(meeting);
                toast(this.$root, created === 1 ? 'Task added' : created + ' tasks added');
            } catch (e) {
                toast(this.$root, { kind: 'error', text: e.message });
            } finally {
                this.busy = false;
            }
        },
        async dismiss(s) {
            this.busy = true;
            try {
                this.sync((await api('DELETE', `/meetings/${this.m.id}/suggestions/${s.id}`)).meeting);
            } catch (e) {
                toast(this.$root, { kind: 'error', text: e.message });
            } finally {
                this.busy = false;
            }
        },
        // Giữ chữ đang sửa của các gợi ý còn lại; nhận danh sách việc đã tạo từ máy chủ
        sync(meeting) {
            const left = new Set(meeting.suggestions.map((s) => s.id));
            this.m.suggestions = this.m.suggestions.filter((s) => left.has(s.id));
            this.m.tasks = meeting.tasks;
        },
        async setProject(id) {
            try {
                const { meeting } = await api('PATCH', `/meetings/${this.m.id}`, { project_id: id ? Number(id) : null });
                this.m.project = meeting.project;
                this.m.canEdit = meeting.canEdit;
                this.m.canDelete = meeting.canDelete;
                toast(this.$root, meeting.project ? 'Moved to ' + meeting.project.name : 'Meeting is now private');
            } catch (e) {
                toast(this.$root, { kind: 'error', text: e.message });
            }
        },
        async remove() {
            if (!confirm('Delete this meeting? Its transcript is deleted for good; the minutes go to Trash. Tasks made from it stay.')) return;
            try {
                await api('DELETE', `/meetings/${this.m.id}`);
                location.href = this.back;
            } catch (e) {
                toast(this.$root, { kind: 'error', text: e.message });
            }
        },
    }));
}
