// Timesheets như Asana (UC07.04, BR07.05): My timesheet (lưới việc × ngày của một tuần; bấm ô mở danh sách lần ghi hoặc form Add time;
// General work on project; dòng thêm tay, bỏ đi lưu ở máy chủ; nộp kèm ghi chú, thu hồi) và Time review (thẻ từng người mình duyệt:
// duyệt, từ chối, thu hồi duyệt, nộp hộ; lọc, xếp). Tab Timesheets của dự án (shared/timesheets.blade.php) dùng chung lưới.
// Show weekends, lọc của Time review, dải "only visible to you": nhớ ở trình duyệt này.
import { api, dayIso, dayNum, fmtDue } from '../common/utils.js';
import { fmtMins } from '../planner-days.js';
import { toastOf } from '../tasks/helpers.js';
import { QUICK, blankForm, formBody, timeChanged } from '../tasks/time-entries.js';

const NAMES = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const KEY = 'kairo.timesheet.';
const recall = (k, fallback) => {
    try {
        const v = localStorage.getItem(KEY + k);
        return v === null ? fallback : JSON.parse(v);
    } catch {
        return fallback;
    }
};
const remember = (k, v) => {
    try {
        localStorage.setItem(KEY + k, JSON.stringify(v));
    } catch {}
};
const sum = (entries) => entries.reduce((s, e) => s + e.minutes, 0);
const billed = (entries) => sum(entries.filter((e) => e.billable));
const fail = (e) => toastOf({ kind: 'error', text: e.message });
const shortDay = (day) => fmtDue(day, new Date(+day.slice(0, 4), 0, 1));

// Như Asana: "1h 05m", số 0 là "0h 00m"
export const hm = (m) => `${Math.floor(m / 60)}h ${String(m % 60).padStart(2, '0')}m`;

// Thứ Hai của tuần chứa ngày (mọi người như nhau, D6); ngày số 0 là thứ Năm
export const monday = (day) => dayIso(dayNum(day) - ((dayNum(day) + 3) % 7));
export const addDays = (day, n) => dayIso(dayNum(day) + n);

// "Nov 16 - 22", "Nov 30 - Dec 6" (năm khác năm nay thì thêm năm)
export const weekLabel = (week, today = week) => {
    const end = addDays(week, 6);
    const [from, to] = [shortDay(week), shortDay(end)];
    const year = end.slice(0, 4) === today.slice(0, 4) ? '' : `, ${end.slice(0, 4)}`;
    return `${from} - ${from.slice(0, 3) === to.slice(0, 3) ? to.slice(4) : to}${year}`;
};

// Trạng thái tuần như Asana; của người khác "In review" là "To review"
export const statusLabel = (status, own = true) => ({ submitted: own ? 'In review' : 'To review', approved: 'Approved', rejected: 'Rejected' })[status] || 'Not submitted';

// Lưới từ GET /timesheets/{week}: nhóm (dự án, My tasks, đã rời) có tổng từng ngày, Billable, Total; ô mở được khi có giờ hoặc ghi
// được (cả ngày tương lai, như Asana). weekends false: bỏ cột thứ Bảy, Chủ nhật (tổng vẫn tính cả tuần). q: Search (lọc dòng theo tên
// việc hoặc tên dự án; tổng cuối bảng giữ nguyên như Asana).
export const grid = (data, weekends = true, q = '') => {
    const days = weekends ? data.days : data.days.slice(0, 5);
    const needle = q.trim().toLowerCase();
    const byDay = (entries) => days.map((day) => sum(entries.filter((e) => e.date === day)));
    const all = data.projects.flatMap((g) => g.rows.flatMap((r) => r.entries));
    const groups = data.projects.map((g) => {
        const key = String(g.id ?? 'left');
        const entries = g.rows.flatMap((r) => r.entries);
        const hit = !needle || g.name.toLowerCase().includes(needle);
        const rows = g.rows.filter((r) => hit || r.title.toLowerCase().includes(needle)).map((r) => ({
            ...r, group: g.id, key: `${key}-${r.kind === 'task' ? r.task : r.kind}`, total: sum(r.entries), billable: billed(r.entries),
            cells: days.map((day) => {
                const list = r.entries.filter((e) => e.date === day);
                return { day, entries: list, minutes: sum(list), open: list.length > 0 || r.can_log };
            }),
        }));
        return { ...g, key, rows, days: byDay(entries), total: sum(entries), billable: billed(entries), hit };
    }).filter((g) => g.hit || g.rows.length);
    return {
        groups,
        days: days.map((day, i) => ({ day, label: `${NAMES[i]}, ${shortDay(day)}`, today: day === data.today, total: sum(all.filter((e) => e.date === day)) })),
        total: sum(all),
        billable: billed(all),
    };
};

const SORTS = { name: 'Alphabetical', total: 'Total time', billable: 'Billable time', status: 'Status' };
// Time review: thẻ đã lọc (Status, People), xếp (Alphabetical, Total time, Billable time, Status), ngày theo Show weekends
export const reviewCards = (people, { status = [], who = [], sort = 'name' } = {}, weekends = true) => {
    const n = weekends ? 7 : 5;
    const order = { submitted: 0, rejected: 1, approved: 2 };
    const cards = people.filter((p) => (!status.length || status.includes(p.status || 'none')) && (!who.length || who.includes(p.id))).map((p) => {
        const projects = p.projects.map((r) => ({ ...r, shown: r.days.slice(0, n), total: r.days.reduce((a, b) => a + b, 0) }));
        return {
            ...p, projects, days: Array.from({ length: n }, (_, i) => projects.reduce((a, r) => a + r.days[i], 0)),
            total: projects.reduce((a, r) => a + r.total, 0), billable: projects.reduce((a, r) => a + r.billable, 0),
        };
    });
    const by = { total: (a, b) => b.total - a.total, billable: (a, b) => b.billable - a.billable, status: (a, b) => (order[a.status] ?? 3) - (order[b.status] ?? 3) }[sort];
    return cards.sort((a, b) => (by && by(a, b)) || a.name.localeCompare(b.name));
};

export default function register(Alpine) {
    // Popup của một ô (như Asana): chưa có giờ thì mở thẳng form Add time; có giờ thì danh sách lần ghi, Total, Start timer, Add time
    Alpine.data('sheetCell', (row, cell) => ({
        mode: null, // null (danh sách), 'add', 'edit'
        f: blankForm(cell.day),
        editing: null,
        sug: false,
        quick: QUICK,
        get today() {
            return this.data.today;
        },
        init() {
            if (!cell.entries.length) this.addForm();
        },
        addForm() {
            [this.mode, this.editing, this.f] = ['add', null, blankForm(cell.day)];
            this.$nextTick(() => this.$refs.len?.focus());
        },
        editForm(e) {
            [this.mode, this.editing, this.f] = ['edit', e, blankForm(cell.day, e)];
            this.$nextTick(() => this.$refs.len?.select());
        },
        back() {
            [this.mode, this.editing] = [null, null];
        },
        // Lưu xong thì popup đóng
        async saveForm() {
            const body = formBody(this.f);
            if (!body) return false;
            return this.mode === 'edit' ? this.change('PATCH', `/time/${this.editing.id}`, body) : this.log(row, body);
        },
    }));

    // people: id → tên người mình duyệt (Chủ dự án); project: tab Timesheets của dự án đó; loggable: + Add project
    Alpine.data('timesheet', ({ week, user, me, today = week, people = {}, project = null, reviewer = false, loggable = [] }) => ({
        project,
        reviewer,
        loggable,
        week: monday(week),
        user,
        people: Object.entries(people).map(([id, name]) => ({ id: +id, name })).sort((a, b) => a.name.localeCompare(b.name)),
        data: null,
        error: '',
        busy: false,
        seq: 0,
        q: '', // Search
        jump: '', // lịch của nhãn tuần
        settingsOpen: false,
        addQ: '', // + Add project
        searching: false,
        shut: {}, // nhóm đang thu gọn (key)
        weekends: recall('weekends', false),
        banner: recall('banner', true), // tab dự án: "only visible to you"
        tab: 'mine', // mine (tuần đang xem), review (Time review)
        review: null,
        rv: recall('review', { status: [], who: [], sort: 'name', open: true }), // lọc, xếp của Time review
        sorts: SORTS,
        opts: null, // panel Options của Time review: main, sorts
        opened: {}, // thẻ Time review đang mở khác mặc định
        note: '', // Submit, Reject, Submit on behalf
        found: null, // + Add task
        findQ: '',
        exportForm: null, // { scope, from, to }
        fmt: fmtMins,
        hm,
        statusLabel,
        init() {
            this.jump = this.week;
            this.$watch('jump', (day) => this.pick(day));
            this.load();
            const fresh = () => {
                if (this.busy || this.$root?.offsetParent === null) return;
                this.tab === 'review' ? this.loadReview() : this.load();
            };
            addEventListener('time-changed', fresh);
            if (!project) {
                this._unsub = window.kairoSync?.subscribe((changed) => {
                    if (changed.some((s) => s.startsWith('timesheets:') || s.startsWith('user:'))) fresh();
                });
            }
            this.$store.tasks.splitPanel = true; // như Asana: panel việc nằm cạnh lưới
            this.$watch('panel', (v, was) => was && !v && fresh()); // việc vừa sửa trong panel (tên, hoàn thành)
        },
        destroy() {
            this._unsub?.();
        },
        get own() {
            return this.user === me; // tab dự án không truyền cả hai: luôn là của mình
        },
        get now() {
            return monday(this.data?.today || today);
        },
        get weekText() {
            return weekLabel(this.week, this.data?.today || today);
        },
        get sheet() {
            return this.data && grid(this.data, this.weekends, this.q);
        },
        get status() {
            return this.data?.status || null;
        },
        // Người nộp sửa được khi Not submitted hoặc Rejected; tuần tương lai không nộp được
        get editable() {
            return this.own && !!this.data && !this.data.locked;
        },
        get canSubmit() {
            return this.own && (!this.status || this.status === 'rejected') && this.week <= this.now;
        },
        get cards() {
            return this.review && reviewCards(this.review.people, this.rv, this.weekends);
        },
        get reviewDays() {
            return Array.from({ length: this.weekends ? 7 : 5 }, (_, i) => {
                const day = addDays(this.week, i);
                return { day, label: `${NAMES[i]}, ${shortDay(day)}` };
            });
        },
        cardOpen(p) {
            return this.opened[p.id] ?? this.rv.open;
        },
        setWeekends(on) {
            this.weekends = on;
            remember('weekends', on);
        },
        setReview(patch) {
            this.rv = { ...this.rv, ...patch };
            remember('review', this.rv);
        },
        hideBanner() {
            this.banner = false;
            remember('banner', false);
        },
        when(iso) {
            return iso ? fmtDue(new Date(iso).toLocaleDateString('en-CA', { timeZone: window.kairoPrefs?.timezone })) : '';
        },
        async load() {
            const n = ++this.seq;
            const url = `/timesheets/${this.week}${this.project ? '?project=' + this.project : this.own ? '' : '?user=' + this.user}`;
            try {
                const j = await api('GET', url);
                if (n === this.seq) [this.data, this.error] = [j, ''];
            } catch (e) {
                if (n === this.seq) [this.data, this.error] = [null, e.status === 403 ? 'You can only open the timesheets of people you review, or on projects you own.' : 'The timesheet could not be loaded.'];
            }
        },
        async loadReview() {
            const n = ++this.seq;
            try {
                const j = await api('GET', `/timesheets/${this.week}/review`);
                if (n === this.seq) [this.review, this.error] = [j, ''];
            } catch {
                if (n === this.seq) [this.review, this.error] = [null, 'The time review could not be loaded.'];
            }
        },
        show(tab) {
            this.tab = tab;
            this.go(this.week, me);
        },
        go(week, user = this.user) {
            [this.week, this.user, this.data, this.review, this.jump] = [week, user, null, null, week];
            const p = new URLSearchParams({ week, ...(this.own ? {} : { user }) });
            if (!this.project) history.replaceState(history.state, '', `?${p}`); // tab dự án giữ ?view= của trang
            this.tab === 'review' ? this.loadReview() : this.load();
        },
        step(n) {
            this.go(addDays(this.week, n * 7));
        },
        // Nhãn tuần mở lịch: chọn ngày nào thì sang tuần đó
        pick(day) {
            if (day && monday(day) !== this.week) this.go(monday(day));
        },
        // Gửi một thay đổi của tuần đang xem rồi lấy tuần mới (máy chủ trả về, hoặc nạp lại)
        async send(method, url, body, fresh = false) {
            if (this.busy) return false;
            this.busy = true;
            const { week } = this;
            try {
                const j = await api(method, url, body);
                if (fresh && week === this.week) [this.data, this.seq] = [j, this.seq + 1]; // lần nạp dở dang là bản cũ
                else await this.load();
                return true;
            } catch (e) {
                fail(e);
                return false;
            } finally {
                this.busy = false;
            }
        },
        scoped(url) {
            return this.project ? `${url}${url.includes('?') ? '&' : '?'}project=${this.project}` : url;
        },
        // Ô: thêm giờ cho việc, hoặc General work on project
        async log(row, body) {
            const url = row.kind === 'general' ? `/projects/${row.group}/time` : `/tasks/${row.task}/time`;
            const ok = await this.send('POST', url, body);
            ok && timeChanged(row.task);
            return ok;
        },
        async change(method, url, body) {
            const ok = await this.send(method, url, body);
            ok && timeChanged();
            return ok;
        },
        async drop(e) {
            if (this.busy) return false;
            this.busy = true;
            try {
                const { batch_id: batch } = await api('DELETE', `/time/${e.id}`);
                toastOf({ text: `${fmtMins(e.minutes)} deleted`, done: 'Restored', undo: async () => (await api('POST', `/undo/${batch}`), timeChanged()) });
                timeChanged();
                return true;
            } catch (err) {
                fail(err);
                return false;
            } finally {
                this.busy = false;
                this.load();
            }
        },
        // Mở panel việc ngay tại đây (như Asana); Ctrl, Cmd + bấm mở trang của việc ở tab khác
        openTask(row, e) {
            if (e.ctrlKey || e.metaKey) return;
            e.preventDefault();
            this.panel = row.task;
        },
        // Dòng: Add project, Add task, Remove from timesheet, Copy tasks, Clear timesheet
        addRow(project, task = null) {
            [this.found, this.findQ] = [null, ''];
            return this.send('POST', this.scoped(`/timesheets/${this.week}/rows`), { project, task }, true);
        },
        removeRow(project, task = null) {
            return this.send('DELETE', this.scoped(`/timesheets/${this.week}/rows`), { project, task }, true);
        },
        bulk(action) {
            return this.send('POST', this.scoped(`/timesheets/${this.week}/${action}`), {}, true);
        },
        async setPrepopulate(on) {
            if (await this.send('PUT', '/timesheets/settings', { prepopulate: on })) toastOf({ text: on ? 'Tasks due each week are added' : 'Tasks due each week are no longer added' });
        },
        // + Add task của một nhóm: việc ghi giờ được trong nhóm, chưa có trong lưới
        async find(group) {
            const q = this.findQ;
            try {
                const { tasks } = await api('GET', `/search?type=tasks&time=1&project=${group.id}&q=${encodeURIComponent(q)}`);
                const has = new Set(group.rows.map((r) => r.task));
                if (q === this.findQ) this.found = tasks.filter((t) => !has.has(t.id));
            } catch (e) {
                fail(e);
            }
        },
        get addable() {
            const has = new Set(this.data?.projects.map((g) => String(g.id)));
            const q = this.addQ.trim().toLowerCase();
            return this.loggable.filter((p) => !has.has(String(p.id)) && p.name.toLowerCase().includes(q));
        },
        // Nộp, thu hồi (của mình); người duyệt: approve, reject, recall, submit (nộp hộ) ở thẻ Time review hoặc tuần của người đó
        async submit() {
            if (await this.send('POST', `/timesheets/${this.week}`, { note: this.note }, true)) {
                this.note = '';
                toastOf({ text: 'Timesheet submitted' });
                return true;
            }
            return false;
        },
        async recallSubmission() {
            (await this.send('DELETE', `/timesheets/${this.week}`, undefined, true)) && toastOf({ text: 'Submission recalled' });
        },
        async decide(person, action) {
            if (this.busy) return false;
            this.busy = true;
            try {
                const j = await api('POST', `/timesheets/${this.week}/review`, { user: person, action, note: this.note });
                if (this.tab === 'review') this.review = j;
                else await this.load();
                this.note = '';
                toastOf({ text: { approve: 'Timesheet approved', reject: 'Timesheet rejected', recall: 'Approval recalled', submit: 'Timesheet submitted' }[action] });
                return true;
            } catch (e) {
                fail(e);
                return false;
            } finally {
                this.busy = false;
            }
        },
        // Export CSV: tải qua fetch để báo lỗi khoảng ngày ngay trong trang
        exportOpen(scope) {
            this.exportForm = { scope, from: this.week, to: addDays(this.week, 6) };
        },
        async exportCsv() {
            const { scope, from, to } = this.exportForm;
            try {
                const res = await fetch(`/timesheets/export?${new URLSearchParams({ scope, from, to })}`, { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error((await res.json().catch(() => ({}))).message || 'The time entries could not be exported.');
                const a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(await res.blob()), download: `timesheets-${from}-to-${to}.csv` });
                a.click();
                URL.revokeObjectURL(a.href);
                this.exportForm = null;
            } catch (e) {
                fail(e);
            }
        },
    }));
}
