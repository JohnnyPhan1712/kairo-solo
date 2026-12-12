// 2026-11-26, Meeting (docs/agent/nghiep-vu/11-cuoc-hop.md): view Meetings (meetingList) và trang một meeting (meetingPage).
import { api, keepAlive, iso, pad, mix } from '../common/utils.js';
import { savePage, saveOnExit, copyMine, choices } from './page-conflict.js';

const toast = (el, detail) => el.dispatchEvent(new CustomEvent('app-toast', { detail, bubbles: true }));
const SAVE_DELAY = 600; // ms ngừng gõ thì lưu biên bản
const POLL_MS = 5000; // đang chờ AI: hỏi lại trạng thái
const START_EARLY = 5 * 60 * 1000; // ms: nút Record ở Upcoming hiện từ 5 phút trước giờ họp (như Start của Asana)
const TICK_MS = 30000;
const UPCOMING_SHOWN = 5; // khung Upcoming hiện vài cuộc họp gần nhất, còn lại sau "Show all"
const SORTS = { new: 'Newest', old: 'Oldest', title: 'Title (A to Z)' };
const STEP = 15; // phút: ô giờ của Schedule meeting (select 24 giờ, docs/agent/kien-truc-code.md)
const TIMES = Array.from({ length: (24 * 60) / STEP }, (_, i) => pad(Math.floor((i * STEP) / 60)) + ':' + pad((i * STEP) % 60));
const plus = (t, mins) => { const m = Math.min(24 * 60 - STEP, Number(t.slice(0, 2)) * 60 + Number(t.slice(3)) + mins); return pad(Math.floor(m / 60)) + ':' + pad(m % 60); };

// Hộp Schedule meeting (BR11.11, meetings/partials/schedule-dialog): view Meetings của dự án (meetingList) và Create ở thanh trên
// (meetingScheduler). Cần pid, form, saving, members; scheduled(upcoming, id) chạy sau khi lưu.
const scheduleForm = {
    // Schedule meeting (dự án, BR11.11): mặc định nửa giờ tới, dài 1 giờ, mời mọi thành viên, có link Meet.
    // e: Edit của người lên lịch (e.form là dữ liệu cũ; đã có link Meet thì giữ, ô Meet khóa)
    openSchedule(e = null) {
        const d = new Date(Date.now() + 30 * 60 * 1000);
        const start = plus(pad(d.getHours()) + ':00', d.getMinutes() < 30 ? 30 : 60);
        this.form = e ? { ...e.form, guests: [...e.form.guests], id: e.id, hadMeet: e.form.meet, today: iso(new Date()) }
            : { title: '', today: iso(new Date()), date: iso(d), start, end: plus(start, 60), guests: this.members.map((m) => m.id), meet: true, agenda: '' };
        this.$nextTick(() => this.$root.querySelector('#mt-sch-title')?.focus());
    },
    setStart(v) {
        const len = Math.max(STEP, this.mins(this.form.end) - this.mins(this.form.start)); // dời giờ bắt đầu thì giữ độ dài
        this.form.start = v;
        this.form.end = plus(v, len);
    },
    mins: (t) => Number(t.slice(0, 2)) * 60 + Number(t.slice(3)),
    // ô giờ bước 15 phút, cộng giờ đang có của cuộc họp (sửa ở Google có thể lệch bước, vd 09:47)
    get times() {
        return this.form ? [...new Set([...TIMES, this.form.start, this.form.end])].sort() : TIMES;
    },
    get formError() {
        const f = this.form;
        if (!this.pid) return 'Pick a project';
        if (!f.title.trim()) return 'Add a title';
        if (!f.date) return 'Pick a date';
        if (this.mins(f.end) <= this.mins(f.start)) return 'The meeting must end after it starts';
        return '';
    },
    async schedule() {
        if (this.formError || this.saving) return;
        this.saving = true;
        const { id, today, hadMeet, ...body } = this.form; // eslint-disable-line no-unused-vars
        try {
            const { upcoming } = id ? await api('PATCH', `/meetings/upcoming/${id}`, { ...body, title: body.title.trim() })
                : await api('POST', '/meetings/schedule', { project_id: Number(this.pid), ...body, title: body.title.trim() });
            this.form = null;
            this.scheduled(upcoming, id);
        } catch (e) {
            toast(this.$root, { kind: 'error', text: e.message });
        } finally {
            this.saving = false;
        }
    },
};

export default function register(Alpine) {
    // View Meetings (shared/meetings.blade.php) của My tasks (pid null: khung Upcoming + mọi meeting, lọc dự án) hoặc của dự án pid
    // (thêm Add meeting). Dữ liệu tải khi view mở (GET /meetings?project=); dòng theo MeetingService::presentRow.
    Alpine.data('meetingList', (pid) => mix({
        pid,
        loaded: false,
        rows: [],
        upcoming: [],
        google: null,
        canRecord: false,
        choices: [], // dự án chuyển meeting tới được (menu ⋯)
        mine: [], // meeting cá nhân của mình (Add meeting ở dự án)
        sources: [], // tên lịch kiểu Event
        byProject: '', // '' tất cả, 'private', hoặc id dự án
        byPerson: '', // '' ai cũng được, 'me', hoặc tên người ghi
        byPeople: [], // Participants "contains any" (như Asana): tên người dự, 'me' là mình
        peopleQuery: '',
        activePerson: 0, // dòng đang trỏ bằng phím mũi tên
        sort: 'new',
        sorts: SORTS,
        allUpcoming: false,
        now: Date.now(),
        settings: false, // hộp bánh răng (My tasks)
        adding: false, // hộp Add meeting (dự án)
        pick: [],
        moving: null, // dòng đang chọn dự án để chuyển tới
        moveTo: '',
        canSchedule: false, // dự án: nút Schedule meeting (Biên tập, đã kết nối Google có quyền ghi lịch)
        members: [], // khách mời chọn được: thành viên dự án trừ mình
        form: null, // hộp Schedule meeting đang mở
        saving: false,
        attaching: null, // Upcoming (My tasks): sự kiện đang chọn dự án để gắn vào
        attachTo: '',
        tick: null,
        init() {
            this.load();
            this.tick = setInterval(() => (this.now = Date.now()), TICK_MS);
            this._onScheduled = (e) => {
                const { pid: target, upcoming } = e.detail || {};
                if (this.pid && String(this.pid) === String(target) && upcoming) {
                    this.upcoming = [...this.upcoming.filter((x) => x.id !== upcoming.id), upcoming].sort((a, b) => a.start.localeCompare(b.start));
                } else if (!this.pid) {
                    this.load();
                }
            };
            this._onSync = () => {
                if (this.$root?.offsetParent !== null) this.load();
            };
            addEventListener('meeting-scheduled', this._onScheduled);
            addEventListener('kairo-sync-meetings', this._onSync);
        },
        destroy() {
            clearInterval(this.tick); // rời tab Meetings (x-if gỡ view)
            removeEventListener('meeting-scheduled', this._onScheduled);
            removeEventListener('kairo-sync-meetings', this._onSync);
        },
        async load() {
            try {
                const d = await api('GET', '/meetings' + (pid ? '?project=' + encodeURIComponent(pid) : ''));
                Object.assign(this, { rows: d.meetings, upcoming: d.upcoming, google: d.google, canRecord: d.canRecord, choices: d.choices, mine: d.mine, sources: d.sources,
                    canSchedule: d.canSchedule, members: d.members, loaded: true });
            } catch (e) {
                toast(this.$root, { kind: 'error', text: e.message });
            }
        },
        get projects() {
            const seen = new Map();
            this.rows.forEach((r) => r.project && seen.set(String(r.project.id), r.project.name));
            return [...seen].sort((a, b) => a[1].localeCompare(b[1]));
        },
        get people() {
            return [...new Set(this.rows.filter((r) => !r.mine && r.by).map((r) => r.by))].sort();
        },
        // người dự từ các meeting đang tải (cả người lạ: tên trong lời mời hoặc phần trước @); mình đứng riêng ở dòng Me
        get attendees() {
            const me = window.kairoPrefs?.me;
            return [...new Set(this.rows.flatMap((r) => r.participants))].filter((n) => n !== me).sort((a, b) => a.localeCompare(b));
        },
        // danh sách chọn: người dự chưa chọn khớp ô gõ, cuối cùng là Me (khớp "me" hoặc tên mình)
        get personOptions() {
            const q = this.peopleQuery.trim().toLowerCase();
            const hit = (n) => !q || n.toLowerCase().includes(q);
            const rest = this.attendees.filter((n) => !this.byPeople.includes(n) && hit(n));
            const me = !this.byPeople.includes('me') && (hit('me') || hit(window.kairoPrefs?.me || ''));
            return me ? [...rest, 'me'] : rest;
        },
        personLabel(n) {
            return n === 'me' ? 'Me' : n;
        },
        togglePerson(n) {
            this.byPeople = this.byPeople.includes(n) ? this.byPeople.filter((x) => x !== n) : [...this.byPeople, n];
            this.peopleQuery = '';
            this.activePerson = 0;
        },
        clearFilters() {
            Object.assign(this, { byProject: '', byPerson: '', byPeople: [], peopleQuery: '' });
        },
        get filters() {
            return (this.byProject ? 1 : 0) + (this.byPerson ? 1 : 0) + (this.byPeople.length ? 1 : 0);
        },
        get shown() {
            const p = this.byProject;
            const who = this.byPerson;
            const any = this.byPeople.map((n) => (n === 'me' ? window.kairoPrefs?.me : n));
            const rows = this.rows.filter((r) => (!p || (p === 'private' ? !r.project : String(r.project?.id) === p))
                && (!who || (who === 'me' ? r.mine : r.by === who))
                && (!any.length || r.participants.some((n) => any.includes(n))));
            if (this.sort === 'title') return [...rows].sort((a, b) => a.title.localeCompare(b.title));
            return this.sort === 'old' ? [...rows].reverse() : rows; // máy chủ trả mới nhất trước
        },
        get upcomingShown() {
            return this.allUpcoming ? this.upcoming : this.upcoming.slice(0, UPCOMING_SHOWN);
        },
        canStart(e) {
            return this.now >= Date.parse(e.start) - START_EARLY && this.now < Date.parse(e.end);
        },
        // Menu ⋯: chuyển sang dự án khác, hoặc về cá nhân (projectId null; chỉ người tạo)
        async move(r, projectId) {
            const root = this.$root; // gọi từ hộp Move to project: hộp đóng trước khi máy chủ trả lời
            this.moving = null;
            try {
                const { meeting } = await api('PATCH', `/meetings/${r.id}`, { project_id: projectId ? Number(projectId) : null });
                if (pid && String(meeting.project?.id) !== String(pid)) this.rows = this.rows.filter((x) => x.id !== r.id);
                else Object.assign(r, { project: meeting.project, canEdit: meeting.canEdit, canDelete: meeting.canDelete, canMakePrivate: r.mine && !!meeting.project && meeting.canEdit });
                toast(root, meeting.project ? 'Moved to ' + meeting.project.name : 'Meeting is now private');
            } catch (e) {
                toast(root, { kind: 'error', text: e.message });
            }
        },
        // sau Schedule, Edit meeting: cập nhật khung Upcoming
        scheduled(upcoming, id) {
            this.upcoming = [...this.upcoming.filter((x) => x.id !== upcoming.id), upcoming].sort((a, b) => a.start.localeCompare(b.start));
            toast(this.$root, upcoming.title + (id ? ' updated. Guests get the change.' : ' scheduled. Invites are on their way.'));
        },
        // Cancel meeting (người lên lịch): xóa sự kiện Google, Google báo hủy cho khách mời
        async cancelPlanned(e) {
            if (!confirm(`Cancel “${e.title}”? It is deleted from Google Calendar and the guests get a cancellation.`)) return;
            try {
                await api('POST', `/meetings/upcoming/${e.id}/cancel`);
                this.upcoming = this.upcoming.filter((x) => x.id !== e.id);
                toast(this.$root, 'Meeting cancelled');
            } catch (err) {
                toast(this.$root, { kind: 'error', text: err.message });
            }
        },
        // Upcoming của dự án: bỏ khỏi dự án (sự kiện trên Google Calendar giữ nguyên)
        async unplan(e) {
            if (!confirm(`Remove “${e.title}” from this project? It stays on everyone's Google Calendar.`)) return;
            try {
                await api('DELETE', `/meetings/upcoming/${e.id}`);
                this.upcoming = this.upcoming.filter((x) => x.id !== e.id);
                toast(this.$root, 'Removed from this project');
            } catch (err) {
                toast(this.$root, { kind: 'error', text: err.message });
            }
        },
        // Upcoming của My tasks: Add to project…
        async attach() {
            const e = this.attaching;
            const root = this.$root; // hộp đóng (x-if gỡ nút đã bấm) trước khi máy chủ trả lời
            this.attaching = null;
            try {
                const { project } = await api('POST', '/meetings/upcoming', { calendar_event_id: e.id, project_id: Number(this.attachTo) });
                e.project = project;
                toast(root, 'Added to ' + project.name);
            } catch (err) {
                toast(root, { kind: 'error', text: err.message });
            }
        },
        // Upcoming: ẩn sự kiện lịch (PATCH như "Hide this event" của ngăn Lịch), có Undo
        async hide(e) {
            const set = (hidden) => api('PATCH', `/calendar-events/${e.id}`, { hidden });
            try {
                await set(true);
                this.upcoming = this.upcoming.filter((x) => x.id !== e.id);
                toast(this.$root, { text: e.title + ' hidden', done: 'Restored', undo: async () => { await set(false); await this.load(); } });
            } catch (err) {
                toast(this.$root, { kind: 'error', text: err.message });
            }
        },
        async remove(r) {
            if (!confirm(`Delete “${r.title}”? Its transcript is deleted for good; the minutes go to Trash. Tasks made from it stay.`)) return;
            try {
                await api('DELETE', `/meetings/${r.id}`);
                this.rows = this.rows.filter((x) => x.id !== r.id);
                toast(this.$root, 'Meeting deleted');
            } catch (e) {
                toast(this.$root, { kind: 'error', text: e.message });
            }
        },
        // Add meeting (dự án): gắn các meeting cá nhân đã chọn vào dự án này, biên bản đi theo
        async addPicked() {
            const ids = [...this.pick];
            this.adding = false;
            this.pick = [];
            try {
                for (const id of ids) await api('PATCH', `/meetings/${id}`, { project_id: Number(pid) });
                toast(this.$root, ids.length === 1 ? 'Meeting added to this project' : ids.length + ' meetings added to this project');
            } catch (e) {
                toast(this.$root, { kind: 'error', text: e.message });
            }
            await this.load();
        },
    }, scheduleForm));

    // Create › Schedule meeting ở thanh trên (create/partials/top-bar): cùng hộp với view Meetings, thêm ô chọn dự án.
    // projects = ProjectService::createChoices (dự án mình Biên tập hoặc Chủ). Mở bằng sự kiện schedule-meeting.
    Alpine.data('meetingScheduler', (projects) => mix({
        projects,
        pid: '',
        form: null,
        saving: false,
        loading: false,
        canSchedule: false,
        members: [],
        google: null,
        init() {
            addEventListener('project-updated', (e) => {
                const d = e.detail || {};
                if (d.archived) return void (this.projects = this.projects.filter((p) => p.id !== d.id));
                const p = this.projects.find((x) => x.id === d.id);
                if (p && d.name) p.name = d.name;
            });
        },
        async open() {
            if (this.projects.length === 1) this.pid = String(this.projects[0].id);
            if (this.pid) await this.pick(this.pid);
            this.openSchedule();
            if (!this.pid) this.$nextTick(() => this.$root.querySelector('#mt-sch-project')?.focus());
        },
        // shortcut: lấy members, canSchedule từ GET /meetings?project= (kèm cả danh sách meeting), tách endpoint riêng nếu chậm
        async pick(id) {
            this.pid = id;
            if (!id) {
                Object.assign(this, { loading: false, canSchedule: false, members: [] });
                if (this.form) this.form.guests = [];
                return;
            }
            this.loading = true;
            try {
                const d = await api('GET', '/meetings?project=' + encodeURIComponent(id));
                if (this.pid !== id) return; // người dùng đã đổi sang dự án khác trong lúc chờ
                Object.assign(this, { canSchedule: d.canSchedule, members: d.members, google: d.google });
                if (this.form) this.form.guests = d.members.map((m) => m.id); // dự án mới: mời mọi thành viên của nó
            } catch (e) {
                if (this.pid === id) toast(this.$root, { kind: 'error', text: e.message });
            } finally {
                if (this.pid === id) this.loading = false;
            }
        },
        scheduled(upcoming) {
            window.dispatchEvent(new CustomEvent('meeting-scheduled', { detail: { pid: this.pid, upcoming } }));
            toast(this.$root, { text: upcoming.title + ' scheduled. Invites are on their way.', href: `/projects/${this.pid}?view=meetings` });
        },
    }, scheduleForm));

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
        unsaved: false, // lần lưu cuối bị lỗi
        again: false, // có sửa trong lúc đang lưu
        inFlight: null,
        timer: null,
        lastSaved: '',
        showTranscript: false, // bản chép lời thu gọn mặc định (như Show more của Asana)
        // Nút quay lại, sau khi xóa: view Meetings nơi meeting thuộc (giống MeetingService::viewUrl)
        get back() {
            return this.m.project ? `/projects/${this.m.project.id}?view=meetings` : '/my-tasks?view=meetings';
        },
        init() {
            this.poll();
            if (this.m.project?.id) window.kairoSync?.addScope('project:' + this.m.project.id);
            this._unsub = window.kairoSync?.subscribe((changed) => {
                if (changed.some((s) => s.startsWith('meeting:') || s.startsWith('project:'))) this.refreshMeeting();
            });
            if (!this.m.page || !this.m.canEdit) return;
            this.lastSaved = JSON.stringify(this.m.page.content);
            this.$watch('m.page', () => {
                const now = JSON.stringify(this.m.page.content);
                if (now === this.lastSaved) return;
                this.lastSaved = now;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.save(), SAVE_DELAY);
            });
            addEventListener('pagehide', () => {
                const p = this.m.page;
                if (this.timer || this.again) keepAlive(() => (this.saving ? saveOnExit(p, { content: p.content, content_text: p.contentText }) : this.save()));
            });
            // BR10.02: mất mạng thì giữ chữ, có mạng gửi lại; xung đột thì hỏi ở hộp thoại
            addEventListener('online', () => this.unsaved && this.save());
            addEventListener('beforeunload', (e) => (this.m.page.conflict || this.unsaved) && e.preventDefault());
            const fresh = () => {
                this.m.page.conflict = null;
                this.unsaved = false;
                location.reload();
            };
            Object.assign(choices, {
                take: fresh,
                copy: (p) => copyMine(p).then(fresh),
                overwrite: (p) => {
                    p.version = p.conflict.page.version;
                    p.conflict = null;
                    return this.save();
                },
            });
        },
        save() {
            clearTimeout(this.timer);
            this.timer = null;
            const p = this.m.page;
            if (p.conflict) return Promise.resolve();
            if (this.saving) {
                this.again = true; // các lần lưu đi lần lượt để luôn mang version mới
                return this.inFlight || Promise.resolve();
            }
            this.saving = true;
            const run = (async () => {
                try {
                    await savePage(p, { content: p.content, content_text: p.contentText });
                    this.unsaved = false;
                } catch (e) {
                    if (e.shown) return;
                    this.unsaved = true;
                    toast(this.$root, { kind: 'error', text: e.message });
                } finally {
                    this.saving = false;
                    this.inFlight = null;
                }
                if (this.again) {
                    this.again = false;
                    await this.save();
                }
            })();
            this.inFlight = run;
            return run;
        },
        destroy() {
            this._unsub?.();
        },
        // Đồng bộ nền trang chi tiết meeting: cập nhật trạng thái/dự án/tasks/gợi ý; biên bản chỉ cập nhật khi không gõ dở (BR10.02)
        async refreshMeeting() {
            if (this.busy) return;
            try {
                const { meeting } = await api('GET', `/meetings/${this.m.id}`);
                if (!meeting) return;
                if (this.m.status === 'processing' && meeting.status !== 'processing') return location.reload();
                Object.assign(this.m, {
                    title: meeting.title,
                    status: meeting.status,
                    error: meeting.error,
                    project: meeting.project,
                    canEdit: meeting.canEdit,
                    canDelete: meeting.canDelete,
                    people: meeting.people,
                    tasks: meeting.tasks,
                });
                const byId = new Map(this.m.suggestions.map((s) => [s.id, s]));
                this.m.suggestions = meeting.suggestions.map((s) => byId.get(s.id) || { ...s, assignee: s.assignee ? String(s.assignee) : '', due: s.due || '' });
                const p = this.m.page;
                const np = meeting.page;
                const editorFocused = !!document.activeElement?.closest?.('[data-editor-mount]');
                if (p && np && np.version !== p.version && !this.saving && !this.timer && !this.again && !p.conflict && !editorFocused) {
                    this.lastSaved = JSON.stringify(np.content);
                    Object.assign(p, { title: np.title, content: np.content, contentText: np.contentText, version: np.version });
                    window.dispatchEvent(new CustomEvent('page-restored', { detail: p.id }));
                }
            } catch {}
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
        openHistory() {
            if (!this.m.page) return;
            Alpine.store('pageHistory').show(this.m.page, {
                canEdit: this.m.canEdit,
                isMinutes: true,
                flush: async () => {
                    if (!this.m.canEdit || this.m.page.conflict) return;
                    if (this.$refs.minutesEd) Alpine.$data(this.$refs.minutesEd)?.flushDirty?.();
                    if (this.inFlight) await this.inFlight;
                    const now = JSON.stringify(this.m.page.content);
                    if (now !== this.lastSaved || this.timer || this.again) {
                        this.lastSaved = now;
                        await this.save();
                    }
                },
                onRestored: (fresh) => {
                    this.lastSaved = JSON.stringify(fresh.content);
                    Object.assign(this.m.page, {
                        title: fresh.title,
                        content: fresh.content,
                        contentText: fresh.contentText,
                        version: fresh.version,
                        conflict: null,
                        next: null,
                    });
                    window.dispatchEvent(new CustomEvent('page-restored', { detail: this.m.page.id }));
                },
            });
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
                this.m.people = meeting.people; // người gán được đổi theo dự án mới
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
