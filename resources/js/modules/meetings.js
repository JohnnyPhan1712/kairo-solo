// 2026-11-26, Meeting (docs/plans/2026-11-25-meeting.md): trang Meetings (meetingList) và trang một meeting (meetingPage).
import { api, keepAlive } from '../common/utils.js';

const toast = (el, detail) => el.dispatchEvent(new CustomEvent('app-toast', { detail, bubbles: true }));
const SAVE_DELAY = 600; // ms ngừng gõ thì lưu biên bản

export default function register(Alpine) {
    // Tab Upcoming / Previous meetings như Asana; Previous lọc theo dự án ('' tất cả, 'private', hoặc id dự án)
    Alpine.data('meetingList', (rows, upcoming) => ({
        rows,
        upcoming,
        tab: new URLSearchParams(location.search).get('tab') === 'previous' ? 'previous' : 'upcoming',
        project: '',
        get projects() {
            const seen = new Map();
            this.rows.forEach((r) => r.project && seen.set(String(r.project.id), r.project.name));
            return [...seen].sort((a, b) => a[1].localeCompare(b[1]));
        },
        get shown() {
            if (!this.project) return this.rows;
            return this.rows.filter((r) => (this.project === 'private' ? !r.project : String(r.project?.id) === this.project));
        },
        go(tab) {
            this.tab = tab;
            history.replaceState(null, '', tab === 'previous' ? '?tab=previous' : location.pathname);
        },
    }));

    // Trang một meeting: biên bản (Page) lưu khi ngừng gõ, gắn dự án, xóa
    // Trang này không có store "tasks": bỏ updatedAt của page để editor không gọi store.touch
    Alpine.data('meetingPage', (meeting, projects) => ({
        m: { ...meeting, page: meeting.page && (({ updatedAt, ...p }) => p)(meeting.page) }, // eslint-disable-line no-unused-vars
        projects,
        saving: false,
        timer: null,
        more: false, // "Show more": chi tiết và bản chép lời (như Asana)
        init() {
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
                location.href = '/meetings?tab=previous';
            } catch (e) {
                toast(this.$root, { kind: 'error', text: e.message });
            }
        },
    }));
}
