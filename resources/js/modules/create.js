// Nút + Create trên thanh trên (views/create/partials/top-bar). `projects` = ProjectService::createChoices
// (dự án chưa lưu trữ tôi là Chủ dự án hoặc Biên tập, kèm `people` giao việc được). Mọi route tạo đã có sẵn.
import { api } from '../common/utils.js';

const BLANK_TASK = { title: '', due: '', project: '', assignee: '', milestone: false, description: '' };
const escHtml = (s) => s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
// Chuyển mô tả chữ thường có link http(s) thành đoạn HTML <p> có thẻ <a> bấm được trong editor việc
const descHtml = (raw) => {
    const text = (raw || '').trim();
    if (!text) return null;
    return text.split(/\r?\n/).map((line) => {
        const html = escHtml(line).replace(/https?:\/\/[^\s<]+/g, (u) => `<a href="${u}">${u}</a>`);
        return `<p>${html || '<br>'}</p>`;
    }).join('');
};

export default function register(Alpine) {
    Alpine.data('createMenu', (projects) => ({
        projects,
        dlg: null, // 'task' | 'pick' (chọn nơi cho Page, dự án cho Invite)
        kind: '', // 'page' | 'invite' khi dlg = 'pick'
        heading: 'New task',
        task: { ...BLANK_TASK },
        err: '',
        busy: false,
        msg: null, // khung soạn Message: { to, subject, body (HTML của editor), min, big }, null khi đóng

        get owned() { return this.projects.filter((p) => p.role === 'owner') },
        get pickList() { return this.kind === 'invite' ? this.owned : this.projects },
        get people() { return this.projects.find((p) => String(p.id) === String(this.task.project))?.people ?? [] },
        get to() { return this.projects.find((p) => String(p.id) === String(this.msg?.to)) },

        init() {
            addEventListener('project-updated', (e) => {
                const d = e.detail || {};
                if (d.archived) return void (this.projects = this.projects.filter((p) => p.id !== d.id));
                const p = this.projects.find((x) => x.id === d.id);
                if (!p) return;
                if (d.name) p.name = d.name;
                if (d.route) p.route = d.route;
            });
            addEventListener('project-members-changed', (e) => {
                const d = e.detail || {};
                const p = this.projects.find((x) => x.id === d.id);
                if (!p || !Array.isArray(d.members)) return;
                p.people = d.members.filter((m) => ['owner', 'editor'].includes(m.role)).map((m) => ({ id: m.id, name: m.name })).sort((a, b) => a.name.localeCompare(b.name));
            });
        },

        fail(e) { this.err = e.message },
        close() { this.dlg = null; this.err = ''; this.busy = false },

        openTask(over = null) {
            const p = over && typeof over === 'object' ? over : {};
            this.heading = p.heading || 'New task';
            this.task = { ...BLANK_TASK, title: p.title || '', due: p.due || '', project: p.project ?? '', assignee: p.assignee || '', milestone: !!p.milestone, description: p.description || '' };
            this.err = '';
            this.dlg = 'task';
            this.$nextTick(() => { this.$refs.title.focus(); if (p.title) this.$refs.title.select(); });
        },
        // BR02.09: việc dự án không được giao khi tạo, nên giao bằng một PATCH sau (như modules/planner.js createTask)
        async createTask() {
            const t = this.task;
            if (!t.title.trim()) return (this.err = 'Give the task a title.');
            this.busy = true;
            try {
                const payload = { title: t.title.trim(), project_id: t.project ? +t.project : null, due: t.due || null, is_milestone: t.milestone };
                const desc = descHtml(t.description);
                if (desc) payload.description = desc;
                let j = await api('POST', '/tasks', payload);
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
        async sendMessage() {
            const m = this.msg;
            if (!m.to || !m.subject.trim() || !m.body) return (this.err = !m.to ? 'Pick the project to send to.' : !m.subject.trim() ? 'Add a subject.' : 'Write the message.');
            this.busy = true;
            const to = this.to;
            try {
                const mentions = to.people.filter((u) => m.body.includes('@' + u.name)).map((u) => u.id);
                const sent = await api('POST', `/projects/${to.id}/messages`, { title: m.subject.trim(), body: m.body, mentions });
                window.taskSync?.adoptMessage?.(sent); // đang mở tab Messages của dự án đó thì hiện ngay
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
