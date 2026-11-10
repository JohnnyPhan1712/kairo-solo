// Nút + Create trên thanh trên (views/create/partials/top-bar). `projects` = ProjectService::createChoices
// (dự án chưa lưu trữ tôi là Chủ dự án hoặc Biên tập, kèm `people` giao việc được). Mọi route tạo đã có sẵn.
import { api } from '../common/utils.js';

const BLANK_TASK = { title: '', due: '', project: '', assignee: '', milestone: false };

export default function register(Alpine) {
    Alpine.data('createMenu', (projects) => ({
        projects,
        dlg: null, // 'task' | 'pick' (chọn nơi cho Page, dự án cho Invite)
        kind: '', // 'page' | 'invite' khi dlg = 'pick'
        task: { ...BLANK_TASK },
        err: '',
        busy: false,
        msg: null, // khung soạn Message: { to, subject, body, min, big }, null khi đóng

        get owned() { return this.projects.filter((p) => p.role === 'owner') },
        get pickList() { return this.kind === 'invite' ? this.owned : this.projects },
        get people() { return this.projects.find((p) => String(p.id) === String(this.task.project))?.people ?? [] },
        get to() { return this.projects.find((p) => String(p.id) === String(this.msg?.to)) },
        // "@" + đầu tên ở cuối nội dung: gợi ý thành viên của dự án đã chọn (cùng luật với comment-box)
        get picks() {
            const m = /(?:^|\s)@([^@\n]{0,20})$/.exec(this.msg?.body ?? '');
            return m && this.to ? this.to.people.filter((u) => u.name.toLowerCase().startsWith(m[1].toLowerCase())) : [];
        },

        fail(e) { this.err = e.message },
        close() { this.dlg = null; this.err = ''; this.busy = false },

        openTask() {
            this.task = { ...BLANK_TASK };
            this.err = '';
            this.dlg = 'task';
            this.$nextTick(() => this.$refs.title.focus());
        },
        // BR04: việc dự án không được giao khi tạo, nên giao bằng một PATCH sau (như modules/planner.js createTask)
        async createTask() {
            const t = this.task;
            if (!t.title.trim()) return (this.err = 'Give the task a title.');
            this.busy = true;
            try {
                let j = await api('POST', '/tasks', { title: t.title.trim(), project_id: t.project ? +t.project : null, due: t.due || null, is_milestone: t.milestone });
                const id = j.id;
                let note = '';
                if (t.project && t.assignee) {
                    try { j = await api('PATCH', `/tasks/${id}`, { assignee_id: +t.assignee }) } catch (e) { note = ` (not assigned: ${e.message})` }
                }
                window.taskSync?.adopt(j); // trang đang có store việc (My tasks, dự án): hiện ngay việc vừa tạo
                this.close();
                this.$dispatch('app-toast', { text: 'Task created' + note, href: (t.project ? `/projects/${t.project}` : '/my-tasks') + `?task=${id}` });
            } catch (e) {
                this.fail(e);
                this.busy = false;
            }
        },

        openPick(kind) {
            this.kind = kind;
            this.err = '';
            this.dlg = 'pick';
        },
        // Page: tạo rồi mở trình soạn ở tab Documents; Invite: mở hộp Share của dự án
        async choose(id) {
            if (this.kind === 'invite') return (location.href = `/projects/${id}?share=1`);
            this.busy = true;
            try {
                const { page } = await api('POST', '/pages', { project_id: id });
                location.href = `${id ? '/projects/' + id : '/my-tasks'}?view=documents&page=${page.id}`;
            } catch (e) {
                this.fail(e);
                this.busy = false;
            }
        },

        openMessage() {
            this.msg ??= { to: this.projects.length === 1 ? String(this.projects[0].id) : '', subject: '', body: '', min: false, big: false };
            this.msg.min = false;
            this.err = '';
            this.$nextTick(() => (this.msg.to ? this.$refs.subject : this.$refs.to).focus());
        },
        take(name) {
            this.msg.body = this.msg.body.replace(/@([^@\n]{0,20})$/, '@' + name + ' ');
            this.$refs.body.focus();
        },
        async sendMessage() {
            const m = this.msg;
            if (!m.to || !m.subject.trim() || !m.body.trim()) return (this.err = !m.to ? 'Pick the project to send to.' : !m.subject.trim() ? 'Add a subject.' : 'Write the message.');
            this.busy = true;
            const to = this.to;
            try {
                const mentions = to.people.filter((u) => m.body.includes('@' + u.name)).map((u) => u.id);
                await api('POST', `/projects/${to.id}/messages`, { title: m.subject.trim(), body: m.body.trim(), mentions });
                this.msg = null;
                this.err = '';
                this.$dispatch('app-toast', { text: `Message sent to ${to.name}`, href: `/projects/${to.id}?view=messages` });
            } catch (e) {
                this.fail(e);
            }
            this.busy = false;
        },
    }));
}
