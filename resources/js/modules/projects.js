// Module Dự án, bình luận, Messages (UC03.01–UC03.03, UC09.01–UC09.02). Phụ trách: Chiến.
// Chép từ mockup: mockup/projects (danh sách, New project), store "stars" của app.js (thay bằng starred của máy chủ).
import { api, iso, dayNum, dayIso, DAY } from '../common/utils.js';
import { DEFAULT_TABS, VIEW_TYPES } from '../tasks/helpers.js';

// Toast chờ từ trang trước: vừa xóa, rời dự án (kèm Undo, hiện ở Projects), vừa mời người lúc tạo dự án (hiện ở dự án mới)
const showFlash = (c, onUndo) => {
    let f = null;
    try {
        f = JSON.parse(sessionStorage.getItem('kairo.flash'));
        sessionStorage.removeItem('kairo.flash');
    } catch {}
    if (f) c.$nextTick(() => c.$dispatch('app-toast', f.batch ? { text: f.text, undo: async () => { await api('POST', `/undo/${f.batch}`); onUndo ? await onUndo() : location.reload() }, done: f.done } : f.text));
};
const blankForm = () => ({
    name: '',
    color: 1 + Math.floor(Math.random() * 6), // như màu mặc định suy từ id của dự án
    workDays: 'all',
    emails: '',
    role: 'editor',
    views: [...DEFAULT_TABS.project],
    first: 'list', // tab mở đầu tiên của dự án
    start: iso(new Date()), // BR03.09: ngày bắt đầu để tính hạn của việc trong mẫu, trống thì việc không có ngày
});
const VIEW_ORDER = [...DEFAULT_TABS.project, 'timesheets', 'workload']; // khớp View::CHOICES

export default function register(Alpine) {
    // Danh sách dự án (UC03.01, UC03.02). rows: ProjectService::listFor
    Alpine.data('projectList', (rows) => ({
        rows,
        q: '',
        sel: { owner: [], role: [], status: [] },
        starred: false,
        sort: 'name',
        menu: null,
        sorts: { name: 'Name', due: 'Due soonest', status: 'Status' },

        init() {
            showFlash(this, () => this.refresh());
            this._unsub = window.kairoSync?.subscribe((changed) => {
                if (changed.some((s) => s.startsWith('user:'))) this.refresh();
            });
        },
        destroy() {
            this._unsub?.();
        },
        async refresh() {
            try {
                const d = await api('GET', '/projects');
                if (Array.isArray(d.projects)) {
                    this.rows = d.projects;
                    window.dispatchEvent(new CustomEvent('starred-sync', { detail: d.projects.filter((r) => r.starred && !r.archived).map((r) => ({ id: r.id, name: r.name, route: r.route, owner: r.role === 'owner' })) }));
                }
            } catch {}
        },
        activeFilters() { return Object.values(this.sel).reduce((n, a) => n + a.length, 0) + (this.starred ? 1 : 0) },
        toggle(k, v) { this.sel[k] = this.sel[k].includes(v) ? this.sel[k].filter((x) => x !== v) : [...this.sel[k], v] },
        match(r) {
            if (this.q.trim() && !r.name.toLowerCase().includes(this.q.trim().toLowerCase())) return false;
            if (this.starred && !r.starred) return false;
            // Menu Status có hai nhóm: Set status (hoặc 'none') và Active/Archived; mỗi nhóm có chọn thì phải khớp
            const arch = (v) => v === 'active' || v === 'archived';
            const d = { owner: [r.owner], role: [r.role], status: [r.status || 'none', r.archived ? 'archived' : 'active'] };
            return Object.keys(this.sel).every((k) => (k === 'status' ? [arch, (v) => !arch(v)] : [() => true]).every((g) => {
                const want = this.sel[k].filter(g);
                return !want.length || want.some((v) => d[k].includes(v));
            }));
        },
        // Dự án lưu trữ luôn xếp cuối; không có hạn xếp cuối trong phần còn lại
        get shown() {
            const order = ['on_track', 'at_risk', 'off_track', 'on_hold', 'complete', 'dropped']; // như menu Set status; chưa đặt xếp cuối
            const v = {
                name: (r) => r.name.toLowerCase(),
                due: (r) => r.due_date || '9999',
                status: (r) => (order.indexOf(r.status) + 7) % 7, // indexOf -1 (chưa đặt) thành 6
            }[this.sort];
            return this.rows.filter((r) => this.match(r)).sort((a, b) => a.archived - b.archived || (v(a) > v(b)) - (v(a) < v(b)));
        },
        clear() { this.q = ''; this.starred = false; this.sel = { owner: [], role: [], status: [] } },
        async run(request, ok) {
            try { ok(await request) } catch (e) { this.$dispatch('app-toast', { kind: 'error', text: e.message }) }
        },

        star(r) {
            this.run(api('PATCH', `/projects/${r.id}/star`), ({ starred }) => {
                r.starred = starred;
                this.$dispatch('star-changed', { id: r.id, name: r.name, route: r.route, owner: r.role === 'owner', starred });
                this.$dispatch('app-toast', starred ? `${r.name} is now in your sidebar` : `${r.name} removed from your sidebar`);
            });
        },
        archive(r) {
            this.menu = null;
            this.run(api('PATCH', `/projects/${r.id}`, { archived: !r.archived }), ({ archived }) => {
                r.archived = archived;
                this.$dispatch('star-changed', { id: r.id, name: r.name, route: r.route, owner: r.role === 'owner', starred: r.starred && !archived });
                this.$dispatch('app-toast', archived ? `${r.name} archived. It is read-only now` : `${r.name} is active again`);
            });
        },
        // Xóa ngay kèm Undo (UC03.01 1c): dự án cùng việc, message vào Trash của tôi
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
                        if (r.starred) this.$dispatch('star-changed', { id: r.id, name: r.name, route: r.route, owner: r.role === 'owner', starred: true });
                    },
                    done: `${r.name} restored`,
                });
            });
        },
    }));

    // Template gallery và các bước tạo dự án (BR03.10, như Asana). Bước nằm ở # của địa chỉ để nút Back của trình duyệt đi được:
    // '' gallery | blank, views (dự án trống) | import | t{id} xem mẫu | u{id} dùng mẫu
    Alpine.data('newProject', (templates, me) => ({
        templates,
        me,
        step: '',
        ...blankForm(),
        roles: { editor: 'Editor', commenter: 'Commenter', viewer: 'Viewer' },
        hover: null,
        more: false,
        err: '',
        busy: false,
        fail: '',
        ask: false, // đang hỏi xóa mẫu
        groups: [
            ['Kairo recommended', ['overview', 'list', 'board', 'timeline', 'dashboard']],
            ['Popular', ['calendar', 'meetings', 'workload', 'timesheets']],
            ['Other', ['documents', 'messages']],
        ],
        types: VIEW_TYPES,
        init() {
            const read = () => {
                const id = location.hash.slice(1);
                const t = this.templates.find((x) => ['t' + x.id, 'u' + x.id].includes(id));
                this.step = t || ['blank', 'import'].includes(id) || (id === 'views' && this.name.trim()) ? id : '';
                Object.assign(this, { err: '', fail: '', ask: false, hover: null });
                if (id.startsWith('u') && t) this.name = t.name;
                else if (!this.step) Object.assign(this, blankForm()); // về gallery: bắt đầu lại
                this.$nextTick(() => {
                    const el = this.$root.querySelector('[data-name]');
                    el ? (el.focus(), el.select()) : this.$root.querySelector('h1')?.focus();
                });
            };
            addEventListener('hashchange', read);
            read();
        },
        go(step) {
            location.hash = step;
        },
        get tpl() {
            return /^[tu]\d/.test(this.step) ? this.templates.find((t) => String(t.id) === this.step.slice(1)) : null;
        },
        used(t) {
            if (!t.used) return 'Not used yet';
            const n = dayNum(iso(new Date())) - dayNum(iso(new Date(t.used)));
            return n <= 0 ? 'Used today' : n === 1 ? 'Used yesterday' : n < 31 ? `Used ${n} days ago` : 'Used ' + new Date(t.used).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        },
        // "12 tasks, 3 milestones", hoặc các mốc của mẫu lưu không kèm việc
        summary(t) {
            const many = (n, one) => n && `${n} ${one}${n === 1 ? '' : 's'}`;
            const m = t.milestones.length;
            return [many(t.tasks && t.tasks - m, 'task'), many(m, 'milestone')].filter(Boolean).join(', ') || 'No tasks';
        },
        // Tab hiện ở ô xem trước, theo thứ tự máy chủ tạo
        get tabs() {
            return this.tpl ? this.tpl.views : VIEW_ORDER.filter((k) => this.views.includes(k) || k === this.hover).map((k) => VIEW_TYPES[k].label);
        },
        get shown() {
            return this.step === 'views' ? this.hover || this.first : 'list';
        },
        toggleView(k) {
            if (k === 'list') return;
            this.views = this.views.includes(k) ? this.views.filter((x) => x !== k) : [...this.views, k];
            if (!this.views.includes(this.first)) this.first = 'list';
        },
        get picked() {
            return VIEW_ORDER.filter((k) => this.views.includes(k));
        },
        get list() {
            return this.emails.split(/[\s,;]+/).filter(Boolean);
        },
        // Tên, email sai thì ở lại bước này
        check() {
            const name = this.name.trim();
            const bad = this.list.find((e) => !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(e));
            this.err = !name ? 'Project name is required.' : name.length > 100 ? 'Keep the name under 100 characters.' : '';
            this.fail = bad ? `“${bad}” is not a valid email address.` : this.list.length > 50 ? 'You can invite up to 50 people at once.' : '';
            if (this.err) this.$root.querySelector('[data-name]').focus();
            return !this.err && !this.fail;
        },
        next() {
            if (this.check()) this.go('views');
        },
        // Như Asana Use template: "Tasks will be scheduled from Today to Dec 8."; đếm ngày làm việc khi mẫu theo T2–T6
        get range() {
            const t = this.tpl;
            if (!t?.tasks || !this.start) return '';
            let n = dayNum(this.start);
            let left = t.span;
            if (t.work_days !== 'business') n += left;
            while (t.work_days === 'business' && left > 0) if (new Date(++n * DAY).getUTCDay() % 6) left--;
            const fmt = (s) => (s === iso(new Date()) ? 'Today' : new Date(s + 'T00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: s.slice(0, 4) === this.start.slice(0, 4) ? undefined : 'numeric' }));
            return `Tasks will be scheduled from ${fmt(this.start)} to ${fmt(dayIso(n))}.`;
        },
        async create() {
            if (this.busy || !this.check()) return;
            this.busy = true;
            const t = this.tpl;
            const body = this.step === 'import' ? { template: 'csv' }
                : t ? { template: String(t.id), color: this.color, start: t.tasks ? this.start || null : null }
                : { template: 'blank', color: this.color, work_days: this.workDays, views: this.views, default_view: this.first };
            let made;
            try {
                made = await api('POST', '/projects', { name: this.name.trim(), ...body });
            } catch (e) {
                this.fail = e.message || 'The project could not be created. Check your connection and try again.';
                this.busy = false;
                return;
            }
            // Đã tạo: từ đây lỗi gì cũng mở dự án, không cho bấm tạo lần nữa
            try {
                if (this.list.length && this.step !== 'import') {
                    const text = await api('POST', `/projects/${made.id}/invitations`, { emails: this.list, role: this.role }).then(
                        (r) => [
                            r.added.length && `Added ${r.added.length === 1 ? r.added[0].name : r.added.length + ' people'}`,
                            r.invited.length && `Invited ${r.invited.length === 1 ? r.invited[0].email : r.invited.length + ' people'}`,
                            r.unknown.length && `${r.unknown.join(', ')} ${r.unknown.length === 1 ? 'has' : 'have'} no Kairo account yet`,
                            r.invalid.length && `${r.invalid.join(', ')} could not be invited`,
                        ].filter(Boolean).join('. '),
                        (e) => `The project was created, but nobody was invited: ${e.message}`,
                    );
                    if (text) sessionStorage.setItem('kairo.flash', JSON.stringify({ text }));
                }
            } finally {
                location.href = made.url;
            }
        },
        // Xóa hẳn một mẫu của mình (hỏi xác nhận trước; dự án đã tạo từ mẫu không bị ảnh hưởng)
        async remove(t) {
            try {
                await api('DELETE', `/project-templates/${t.id}`);
                this.templates = this.templates.filter((x) => x.id !== t.id);
                this.$dispatch('app-toast', `Template “${t.name}” deleted`);
                location.replace('#');
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
    }));

    // Hộp Share (UC03.03, BR03.01, BR03.02): mở thì tải thành viên, lời mời chờ, invite link; người không phải Chủ dự án chỉ xem
    // danh sách thành viên. Mỗi email kiểm tra riêng, email sai không chặn email khác.
    Alpine.data('shareDialog', (id) => ({
        loaded: false,
        owner: false,
        transfer: false, // chuyển được Chủ dự án (cả dự án đã lưu trữ)
        roles: {
            owner: ['Owner', 'Full access to change settings, modify, or delete the project.'],
            editor: ['Editor', 'Can add, edit, and delete anything in the project.'],
            commenter: ['Commenter', 'Can comment, but can\'t edit anything in the project.'],
            viewer: ['Viewer', 'Can view, but can\'t add comments or edit the project.'],
        },
        members: [],
        pending: [],
        links: { editor: null, commenter: null, viewer: null },
        text: '',
        role: 'editor',
        problems: [],
        skipped: [],
        unknown: [],
        resetting: null,
        ask: null, // menu vai trò đang hỏi lại: 'owner' | 'remove'
        base: `/projects/${id}`,
        get emails() { return this.text.split(/[\s,;]+/).filter(Boolean) },
        async load() {
            try {
                const d = await api('GET', this.base + '/members');
                Object.assign(this, { owner: d.owner, transfer: d.transfer, members: d.members, pending: d.pending, links: { editor: null, commenter: null, viewer: null, ...d.links }, loaded: true });
            } catch (e) {
                this.fail(e);
            }
        },
        fail(e) { this.$dispatch('app-toast', { kind: 'error', text: e.message }) },
        syncPageMembers() {
            const ov = Alpine.store('overview');
            if (ov && Number(ov.project) === Number(id)) {
                const byId = new Map(ov.members.map((x) => [x.id, x]));
                ov.members = this.members.map((m) => ({ id: m.id, name: m.name, role: m.role, at: byId.get(m.id)?.at || new Date().toISOString() }));
            }
            window.dispatchEvent(new CustomEvent('project-members-changed', { detail: { id: Number(id), members: this.members } }));
            window.taskSync?.reload?.().catch(() => {});
        },
        async invite() {
            try {
                const r = await api('POST', this.base + '/invitations', { emails: this.emails, role: this.role });
                this.pending.unshift(...r.invited.map((p) => ({ ...p, fresh: true })));
                this.members.push(...(r.added ?? [])); // 2026-11-21: người đã có tài khoản vào thẳng dự án
                Object.assign(this, { problems: r.invalid, skipped: r.skipped, unknown: r.unknown ?? [], text: r.invalid.join(' ') });
                if (r.added?.length) this.syncPageMembers();
                const as = ` as ${this.label(this.role)}`;
                const said = [
                    r.added?.length && (r.added.length === 1 ? `Added ${r.added[0].name}` : `Added ${r.added.length} people`),
                    r.invited.length && (r.invited.length === 1 ? `Invited ${r.invited[0].email}` : `Invited ${r.invited.length} people`),
                ].filter(Boolean);
                if (said.length) this.$dispatch('app-toast', said.join(', ') + as);
            } catch (e) {
                this.fail(e);
            }
        },
        async revoke(p) {
            try {
                await api('DELETE', `${this.base}/invitations/${p.id}`);
                this.pending = this.pending.filter((x) => x.id !== p.id);
                this.$dispatch('app-toast', `Invitation to ${p.email} revoked. Its link no longer works`);
            } catch (e) {
                this.fail(e);
            }
        },
        async setLink(role, action) {
            try {
                this.links[role] = (await api('POST', this.base + '/invite-link', { role, action })).url;
                this.resetting = null;
                this.$dispatch('app-toast', { on: `${this.label(role)} link is on`, off: `${this.label(role)} link turned off. It no longer works`, reset: `New ${this.label(role)} link created. The old one no longer works` }[action]);
            } catch (e) {
                this.fail(e);
            }
        },
        async copy(url, what) {
            try { await navigator.clipboard.writeText(url) } catch {}
            this.$dispatch('app-toast', what + ' copied');
        },
        async setRole(m, role) {
            const was = m.role;
            m.role = role;
            try {
                await api('PATCH', `${this.base}/members/${m.id}`, { role });
                this.syncPageMembers();
                this.$dispatch('app-toast', `${m.name} is now ${role === 'editor' ? 'an' : 'a'} ${this.label(role)}`);
            } catch (e) {
                m.role = was;
                this.fail(e);
            }
        },
        // Chỉ Biên tập thành Chủ dự án được (BR03.01); dự án đã lưu trữ chỉ còn việc chuyển chủ
        rolesFor(m) { return [...(this.transfer && m.role === 'editor' ? ['owner'] : []), ...(this.owner ? ['editor', 'commenter', 'viewer'] : [])] },
        async makeOwner(m) {
            try {
                await api('PUT', `${this.base}/owner`, { user_id: m.id });
                location.href = `${this.base}?share`; // quyền của mình đổi nên tải lại cả trang, mở lại hộp Share
            } catch (e) {
                this.fail(e);
            }
        },
        async remove(m) {
            try {
                await api('DELETE', `${this.base}/members/${m.id}`);
                this.members = this.members.filter((x) => x.id !== m.id);
                this.ask = null;
                this.syncPageMembers();
                this.$dispatch('app-toast', `${m.name} removed from the project. Their tasks are unassigned`);
            } catch (e) {
                this.fail(e);
            }
        },
        label(role) { return this.roles[role]?.[0] ?? role },
    }));

    // BR03.06: cập nhật trạng thái, tab Overview (StatusUpdateService::overview); chỉ ở trang dự án
    const toast = (detail) => window.dispatchEvent(new CustomEvent('app-toast', { detail }));
    const overview = window.taskState?.overview;
    let saving = Promise.resolve(); // lưu mô tả lần lượt, lần sau không bị lần trước đè
    if (overview) Alpine.store('overview', {
        ...overview, // description, members, updates (mới trước), created, status
        labels: { on_track: 'On track', at_risk: 'At risk', off_track: 'Off track', on_hold: 'On hold', complete: 'Complete', dropped: 'Dropped' },
        roles: { owner: 'Project owner', editor: 'Editor', commenter: 'Commenter', viewer: 'Viewer' },
        open: null, // id bài đang đọc
        busy: false,
        saved: overview.description,
        from: null, // chỗ trả focus khi đóng hộp
        init() {
            Alpine.effect(() => this.saveDescription()); // ô mô tả lazy: giá trị đổi khi rời ô, đóng Project settings
            const id = +new URLSearchParams(location.search).get('status'); // ?status=3 (Inbox, Copy link) mở bài đó
            if (id && !this.updates.some((u) => u.id === id)) return setTimeout(() => toast('That status update is no longer here'), 500);
            this.open = id || null;
        },
        get current() {
            return this.updates.find((u) => u.id === this.open);
        },
        get latest() {
            return this.updates[0];
        },
        get activity() {
            return [
                ...this.updates.map((u) => ({ key: 'u' + u.id, at: u.at, u })),
                ...this.members.filter((m) => m.at && m.role !== 'owner').map((m) => ({ key: 'm' + m.id, at: m.at, text: `${m.name} joined`, who: m.name })),
                { key: 'c', at: this.created.at, text: 'Project created', by: this.created.by },
            ].sort((a, b) => new Date(b.at) - new Date(a.at));
        },
        // BR03.07: chọn trạng thái thì tạo nháp rồi mở trang soạn toàn màn hình; sửa bài cũng ở trang đó
        write(status) {
            return this.compose(`/projects/${overview.project}/status-drafts`, { status: status || 'on_track' });
        },
        edit(u) {
            return this.compose(`/status-updates/${u.id}/draft`);
        },
        async compose(url, body) {
            if (this.busy) return;
            this.busy = true;
            try {
                location.href = (await api('POST', url, body)).url;
            } catch (e) {
                toast({ kind: 'error', text: e.message });
            } finally {
                this.busy = false;
            }
        },
        show(id) {
            this.from = document.activeElement;
            this.open = id;
        },
        close() {
            this.open = null;
            this.from?.isConnected && this.from.focus();
        },
        sync() {
            this.status = this.latest?.status ?? null;
        },
        async remove(u) {
            try {
                const { batch_id } = await api('DELETE', `/status-updates/${u.id}`);
                this.updates = this.updates.filter((x) => x.id !== u.id);
                this.close();
                this.sync();
                toast({ text: 'Status update deleted', done: 'Status update restored', undo: async () => {
                    await api('POST', `/undo/${batch_id}`);
                    this.updates = [...this.updates, u].sort((a, b) => b.id - a.id);
                    this.sync();
                } });
            } catch (e) {
                toast({ kind: 'error', text: e.message });
            }
        },
        copyLink(project, id) {
            navigator.clipboard.writeText(`${location.origin}/projects/${project}?status=${id}`).then(() => toast('Status update link copied'), () => toast('Could not copy the link'));
        },
        saveDescription() {
            if (this.description === this.saved) return;
            const description = (this.saved = this.description);
            saving = saving.then(() => api('PATCH', `/projects/${overview.project}/description`, { description })).catch((e) => toast({ kind: 'error', text: e.message }));
        },
    });

    // Đầu trang dự án (projects/partials/head): đổi tên tại chỗ (UC03.01 1a); Đợt 25 như Asana: ☆, Set status, menu ⌄
    // (Set color, Copy link, Save as template, Archive, Delete) và Project settings (Due date, Work days).
    Alpine.data('projectHead', (p) => ({
        ...p, // id, name, color, starred, due, workDays, timeTracking, archived
        tpl: null, // Save as template: tên đang gõ, null khi hộp đóng
        tplTasks: true, // BR03.09: chép cả việc chưa xong
        sure: false, // menu ⌄ đang hỏi lại Delete project
        settings: null, // tab đang mở của Project settings
        init() {
            showFlash(this);
        },
        get route() {
            return { id: this.id, name: this.name, route: this.color, owner: !!this.owner };
        },
        async patch(url, data, ok) {
            try {
                ok(await api('PATCH', url, data));
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
        openSettings(tab) {
            this.settings = tab;
        },
        setColor(c) {
            this.patch(`/projects/${this.id}`, { color: c }, (r) => {
                this.color = r.color;
                const s = this.$store.tasks?.project(String(this.id));
                if (s) s.route = r.color; // việc, Timeline, Calendar đọc màu của dự án ở đây
                if (this.starred) this.$dispatch('star-changed', { ...this.route, starred: true });
                window.dispatchEvent(new CustomEvent('project-updated', { detail: { id: this.id, route: r.color } }));
            });
        },
        star() {
            this.patch(`/projects/${this.id}/star`, {}, ({ starred }) => {
                this.starred = starred;
                this.$dispatch('star-changed', { ...this.route, starred });
                this.$dispatch('app-toast', starred ? `${this.name} added to Starred` : `${this.name} removed from Starred`);
            });
        },
        copyLink() {
            navigator.clipboard.writeText(`${location.origin}/projects/${this.id}`).then(() => this.$dispatch('app-toast', 'Project link copied'), () => this.$dispatch('app-toast', 'Could not copy the link'));
        },
        archive() {
            this.patch(`/projects/${this.id}`, { archived: !this.archived }, () => location.reload()); // lưu trữ là chỉ đọc: tải lại cho đúng quyền
        },
        // Xóa rồi về trang Projects; Undo hiện ở đó (sessionStorage mang batch_id qua lần tải trang)
        async remove() {
            try {
                const res = await api('DELETE', `/projects/${this.id}`);
                try {
                    sessionStorage.setItem('kairo.flash', JSON.stringify({ text: res.message, batch: res.batch_id, done: `${this.name} restored` }));
                } catch {}
                location.href = '/projects';
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
        // 2026-11-21: tự rời dự án (đã hỏi lại trong menu); về trang Projects kèm toast. Không có Undo: rời rồi thì mất quyền
        // khôi phục (BR03.04), Chủ dự án thêm lại
        async leave() {
            try {
                await api('DELETE', `/projects/${this.id}/membership`);
                try {
                    sessionStorage.setItem('kairo.flash', JSON.stringify({ text: `You left ${this.name}` }));
                } catch {}
                location.href = '/projects';
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
        rename(v) {
            this.draft = v;
            this.save();
        },
        setDue(v) {
            this.patch(`/projects/${this.id}`, { due_date: v }, (r) => (this.due = r.due_date));
        },
        setWorkDays(v) {
            this.patch(`/projects/${this.id}`, { work_days: v }, (r) => {
                this.workDays = r.work_days;
                const p = Alpine.store('tasks')?.project?.(String(this.id)); // G3: đường găng trên Gantt của trang này
                if (p) p.workDays = r.work_days;
            });
        },
        // BR07.01: cột Actual, dòng panel, khối Time hiện hoặc ẩn ngay; tải lại việc để có số giờ
        setTimeTracking(v) {
            this.patch(`/projects/${this.id}`, { time_tracking: v }, (r) => {
                this.timeTracking = r.time_tracking;
                const p = Alpine.store('tasks')?.project?.(String(this.id));
                if (p) p.timeTracking = r.time_tracking;
                window.taskSync?.reload().catch(() => {});
            });
        },
        async saveTemplate() {
            const n = (this.tpl || '').trim();
            if (!n) return;
            try {
                const t = await api('POST', `/projects/${this.id}/template`, { name: n, tasks: this.tplTasks });
                this.tpl = null;
                this.$dispatch('app-toast', `Saved as template “${t.name}”. Pick it under Start from when you make a new project`);
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
        editing: false,
        draft: '',
        start() { this.draft = this.name; this.editing = true; this.$nextTick(() => this.$refs.name.select()) },
        async save() {
            const draft = this.draft.trim();
            this.editing = false;
            if (!draft || draft === this.name) return;
            try {
                this.name = (await api('PATCH', `/projects/${this.id}`, { name: draft })).name;
                document.title = `${this.name} · Kairo`;
                const s = this.$store.tasks?.project(String(this.id));
                if (s) s.name = this.name;
                if (this.starred) this.$dispatch('star-changed', { ...this.route, starred: true });
                window.dispatchEvent(new CustomEvent('project-updated', { detail: { id: this.id, name: this.name } }));
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
    }));

    // 2026-12-05: mục Starred trên thanh bên kèm menu chuột phải 6 mục chuẩn Asana (bỏ Rename & Add to portfolio)
    const emit = (name, detail) => window.dispatchEvent(new CustomEvent(name, { detail }));
    Alpine.data('starredRail', (initial, active) => ({
        open: (() => { try { return localStorage.getItem('kairo.starredOpen') !== '0' } catch { return true } })(),
        list: initial,
        active,
        ctx: null, // { p, x, y, sub }
        init() {
            this.$watch('open', (v) => { try { localStorage.setItem('kairo.starredOpen', v ? '1' : '0') } catch {} });
            addEventListener('starred-refresh', async () => {
                try {
                    const d = await api('GET', '/projects');
                    if (Array.isArray(d.projects)) {
                        this.list = d.projects.filter((r) => r.starred && !r.archived)
                            .map((r) => ({ id: r.id, name: r.name, route: r.route, owner: r.role === 'owner' }))
                            .sort((a, b) => a.name.localeCompare(b.name));
                    }
                } catch {}
            });
        },
        syncStar(d) {
            const prev = this.list.find((x) => x.id === d.id);
            this.list = this.list.filter((p) => p.id !== d.id);
            if (d.starred) {
                this.list.push({ id: d.id, name: d.name, route: d.route, owner: d.owner ?? prev?.owner ?? false });
                this.list.sort((a, b) => a.name.localeCompare(b.name));
            }
        },
        syncProject(d) {
            const p = this.list.find((x) => x.id === d.id);
            if (!p) return;
            if (d.route) p.route = d.route;
            if (d.name) { p.name = d.name; this.list.sort((a, b) => a.name.localeCompare(b.name)); }
            if (d.archived) this.list = this.list.filter((x) => x.id !== d.id);
        },
        openMenu(e, p) {
            e.preventDefault();
            this.ctx = { p, x: Math.max(8, Math.min(e.clientX, innerWidth - 232)), y: Math.max(8, Math.min(e.clientY, innerHeight - 260)), sub: false };
        },
        fitMenu(el) {
            if (!this.ctx || !el) return;
            const r = el.getBoundingClientRect();
            const nx = Math.max(8, Math.min(this.ctx.x, innerWidth - r.width - 8));
            const ny = Math.max(8, Math.min(this.ctx.y, innerHeight - r.height - 8));
            if (nx !== this.ctx.x) this.ctx.x = nx;
            if (ny !== this.ctx.y) this.ctx.y = ny;
        },
        share(p) {
            this.ctx = null;
            if (this.active === 'project:' + p.id) return emit('open-share');
            location.href = `/projects/${p.id}?share=1`;
        },
        copyLink(p) {
            this.ctx = null;
            navigator.clipboard?.writeText(`${location.origin}/projects/${p.id}`).then(
                () => emit('app-toast', 'Project link copied'),
                () => emit('app-toast', 'Could not copy the link'),
            );
        },
        async setColor(p, c) {
            this.ctx = null;
            try {
                const r = await api('PATCH', `/projects/${p.id}`, { color: c });
                p.route = r.color;
                const sp = Alpine.store('tasks')?.project?.(String(p.id));
                if (sp) sp.route = r.color;
                emit('project-updated', { id: p.id, route: r.color });
            } catch (e) {
                emit('app-toast', { kind: 'error', text: e.message });
            }
        },
        async unstar(p) {
            this.ctx = null;
            try {
                const { starred } = await api('PATCH', `/projects/${p.id}/star`);
                emit('star-changed', { id: p.id, name: p.name, route: p.route, owner: p.owner, starred });
                emit('app-toast', `${p.name} removed from Starred`);
            } catch (e) {
                emit('app-toast', { kind: 'error', text: e.message });
            }
        },
        async archive(p) {
            this.ctx = null;
            try {
                await api('PATCH', `/projects/${p.id}`, { archived: true });
                this.list = this.list.filter((x) => x.id !== p.id);
                const sp = Alpine.store('tasks')?.project?.(String(p.id));
                if (sp) sp.archived = true;
                emit('project-updated', { id: p.id, archived: true });
                if (this.active === 'project:' + p.id) return location.reload();
                emit('app-toast', `${p.name} archived. It is read-only now`);
            } catch (e) {
                emit('app-toast', { kind: 'error', text: e.message });
            }
        },
    }));
}
