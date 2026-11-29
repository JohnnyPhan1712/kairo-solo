// Trang Timesheets (UC70, BR108): lưới việc × 7 ngày của một tuần; mỗi ô lưu ngay khi rời ô, rồi nạp lại tuần từ máy chủ.
// Tab Timesheets của dự án (shared/timesheets.blade.php, như Asana: My timesheet chỉ dự án đó) dùng chung; nộp ở trang Timesheets.
// Time review: thẻ từng người ở dự án mình làm chủ (GET /timesheets/{week}/review). Show weekends: nhớ ở trình duyệt này.
import { api, dayIso, dayNum, fmtDue } from '../common/utils.js';
import { fmtMins } from '../planner-days.js';
import { toastOf } from '../tasks/helpers.js';
import { loggedMins, timeChanged } from '../tasks/time-entries.js';

const NAMES = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const WEEKENDS = 'kairo.timesheet.weekends';
const remembered = () => {
    try {
        return localStorage.getItem(WEEKENDS) === '1';
    } catch {
        return false;
    }
};
const sum = (entries) => entries.reduce((s, e) => s + e.minutes, 0);

// Thứ Hai của tuần chứa ngày (mọi người như nhau, D6); ngày số 0 là thứ Năm
export const monday = (day) => dayIso(dayNum(day) - ((dayNum(day) + 3) % 7));
export const addDays = (day, n) => dayIso(dayNum(day) + n);

// "Nov 16 – 22, 2026", "Nov 30 – Dec 6, 2026"
export const weekLabel = (week) => {
    const at = (day) => fmtDue(day, new Date(+day.slice(0, 4), 0, 1));
    const [from, to] = [at(week), at(addDays(week, 6))];
    return `${from} – ${from.slice(0, 3) === to.slice(0, 3) ? to.slice(4) : to}, ${addDays(week, 6).slice(0, 4)}`;
};

// Lưới từ GET /timesheets/{week} và các dòng mới thêm (added: { project, name, route, task, title, url }). Ô: edit (gõ được: trống hoặc
// một lần ghi sửa được, không phải ngày tương lai), many (nhiều lần ghi: mở danh sách), còn lại chỉ đọc. weekends false: bỏ cột
// thứ Bảy, Chủ nhật (tổng vẫn tính cả tuần).
export const grid = (data, added = [], weekends = true) => {
    const shown = (list) => (weekends ? list : list.slice(0, 5));
    const groups = data.projects.map((p) => ({ ...p, rows: [...p.rows] }));
    for (const a of added) {
        const row = { task: a.task, title: a.title, url: a.url, done: false, can_log: true, entries: [] };
        const p = groups.find((g) => g.id === a.project);
        if (!p) groups.push({ id: a.project, name: a.name, route: a.route, rows: [row] });
        else if (!p.rows.some((r) => r.task === a.task)) p.rows.push(row);
    }
    const all = groups.flatMap((g) => g.rows.flatMap((r) => r.entries));
    return {
        groups: groups.map((g) => ({
            ...g, key: g.id || 'left', total: sum(g.rows.flatMap((r) => r.entries)),
            rows: g.rows.map((r) => ({
                ...r, key: `${g.id || 'left'}-${r.task || 'gone'}`, total: sum(r.entries),
                cells: shown(data.days).map((day) => {
                    const entries = r.entries.filter((e) => e.date === day);
                    const one = entries.length === 1 ? entries[0] : null;
                    return { day, entries, minutes: sum(entries), many: entries.length > 1, edit: one ? one.can_update : !entries.length && r.can_log && day <= data.today };
                }),
            })),
        })),
        days: shown(data.days).map((day, i) => ({ day, name: NAMES[i], date: fmtDue(day, new Date(+day.slice(0, 4), 0, 1)), today: day === data.today, total: sum(all.filter((e) => e.date === day)) })),
        total: sum(all),
    };
};

export default function register(Alpine) {
    // people: id → tên người xem được (Chủ dự án); project: tab Timesheets của dự án đó
    Alpine.data('timesheet', ({ week, user, me, today = week, people = {}, project = null }) => ({
        project,
        week: monday(week),
        user,
        people: Object.entries(people).map(([id, name]) => ({ id: +id, name })).sort((a, b) => a.name.localeCompare(b.name)),
        data: null,
        error: '',
        added: [],
        busy: false,
        seq: 0,
        queue: Promise.resolve(), // lưu lần lượt; Submit chờ ô vừa gõ lưu xong
        q: '',
        found: null,
        shut: {}, // nhóm đang thu gọn (key)
        weekends: remembered(),
        tab: 'mine', // mine (tuần đang xem), review (Time review)
        review: null,
        fmt: fmtMins,
        init() {
            this.load();
            addEventListener('time-changed', () => (this.tab === 'review' ? this.loadReview() : this.load()));
        },
        get own() {
            return this.user === me; // tab dự án không truyền cả hai: luôn là của mình
        },
        get now() {
            return monday(this.data?.today || today);
        },
        get label() {
            return weekLabel(this.week);
        },
        get sheet() {
            return this.data && grid(this.data, this.added, this.weekends);
        },
        // Time review: một thẻ mỗi người, ngày theo Show weekends
        get cards() {
            const n = this.weekends ? 7 : 5;
            return this.review?.people.map((p) => {
                const projects = p.projects.map((r) => ({ ...r, shown: r.days.slice(0, n), total: r.days.reduce((a, b) => a + b, 0) }));
                return { ...p, projects, days: Array.from({ length: n }, (_, i) => projects.reduce((a, r) => a + r.days[i], 0)), total: projects.reduce((a, r) => a + r.total, 0) };
            });
        },
        get reviewDays() {
            return Array.from({ length: this.weekends ? 7 : 5 }, (_, i) => {
                const day = addDays(this.week, i);
                return { day, name: NAMES[i], date: fmtDue(day, new Date(+day.slice(0, 4), 0, 1)) };
            });
        },
        setWeekends(on) {
            this.weekends = on;
            try {
                localStorage.setItem(WEEKENDS, on ? '1' : '');
            } catch {}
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
            tab === 'review' ? this.loadReview() : this.go(this.week, me);
        },
        get submittedOn() {
            return this.data?.submitted_at ? fmtDue(new Date(this.data.submitted_at).toLocaleDateString('en-CA', { timeZone: window.kairoPrefs?.timezone })) : '';
        },
        async load() {
            const n = ++this.seq;
            const url = `/timesheets/${this.week}${this.project ? '?project=' + this.project : this.own ? '' : '?user=' + this.user}`;
            try {
                const j = await api('GET', url);
                if (n === this.seq) [this.data, this.error] = [j, ''];
            } catch (e) {
                if (n === this.seq) [this.data, this.error] = [null, e.status === 403 ? 'You can only open the timesheets of people on projects you own.' : 'The timesheet could not be loaded.'];
            }
        },
        go(week, user = this.user) {
            [this.week, this.user, this.added, this.data, this.review] = [week, user, [], null, null];
            const p = new URLSearchParams({ week, ...(this.own ? {} : { user }) });
            if (!this.project) history.replaceState(history.state, '', `?${p}`); // tab dự án giữ ?view= của trang
            this.tab === 'review' ? this.loadReview() : this.load();
        },
        step(n) {
            this.go(addDays(this.week, n * 7));
        },
        // Ô đang gõ thì không vẽ đè
        paint(el, text) {
            if (document.activeElement !== el) el.value = text;
        },
        save(el, row, day, entry) {
            const text = el.value.trim();
            this.queue = this.queue.then(() => this.write(el, row, day, entry, text));
        },
        async write(el, row, day, entry, text) {
            // gõ lại ô trống trước khi lần lưu trước xong: lần ghi đó nay đã có
            // (tìm theo key: ở tab dự án một việc có dòng ở nhiều người)
            entry ||= this.sheet?.groups.flatMap((g) => g.rows).find((r) => r.task && r.key === row.key)?.entries.find((e) => e.date === day);
            const old = entry ? fmtMins(entry.minutes) : '';
            const minutes = text ? loggedMins(text) : 0;
            if (minutes === null || (!minutes && !entry) || minutes === entry?.minutes) {
                this.paint(el, old);
                return;
            }
            try {
                if (!entry) await api('POST', `/tasks/${row.task}/time`, { minutes, date: day });
                else if (minutes) await api('PATCH', `/time/${entry.id}`, { minutes });
                else {
                    const { batch_id: batch } = await api('DELETE', `/time/${entry.id}`);
                    toastOf({ text: `${old} deleted`, done: 'Restored', undo: async () => (await api('POST', `/undo/${batch}`), timeChanged()) });
                }
                if (minutes) this.paint(el, fmtMins(minutes));
            } catch (e) {
                this.paint(el, old);
                toastOf({ kind: 'error', text: e.message });
            }
            await this.load();
        },
        async submit(method) {
            if (this.busy) return;
            this.busy = true;
            const { week } = this;
            try {
                await this.queue;
                const j = await api(method, `/timesheets/${week}`);
                if (week === this.week && this.own) [this.data, this.seq] = [j, this.seq + 1]; // lần nạp dở dang là bản trước khi nộp
                toastOf({ text: method === 'POST' ? 'Timesheet submitted' : 'Timesheet recalled' });
            } catch (e) {
                toastOf({ kind: 'error', text: e.message });
                this.load();
            } finally {
                this.busy = false;
            }
        },
        // + Add task: việc của dự án ghi giờ được, chưa có trong lưới
        async find() {
            const q = this.q;
            try {
                const { tasks } = await api('GET', `/search?type=tasks&time=1&q=${encodeURIComponent(q)}`);
                const has = new Set(this.sheet?.groups.flatMap((p) => p.rows.map((r) => r.task)));
                if (q === this.q) this.found = tasks.filter((t) => !has.has(t.id) && (!this.project || String(t.project) === String(this.project)));
            } catch (e) {
                toastOf({ kind: 'error', text: e.message });
            }
        },
        add(t) {
            this.added.push({ project: t.project ?? 'my', name: t.place, route: t.route, task: t.id, title: t.title, url: t.url });
            [this.q, this.found] = ['', null];
            const day = this.data.days.includes(this.data.today) ? this.data.today : this.week;
            this.$nextTick(() => document.querySelector(`[data-cell="${t.id}-${day}"]`)?.focus()); // gọi từ trong popover: $root là popover
        },
    }));
}
