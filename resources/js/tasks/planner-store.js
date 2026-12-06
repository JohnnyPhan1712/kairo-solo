// Planner và Schedule: store "planner" và bảng Planner (plannerBoard) (Đợt 20).
import { buildDays, clock, fmtMins, parseMins } from '../planner-days.js';
import { iso, toastOf } from './helpers.js';

// The tray's Filter (Project, Calendar)
const matches = (filter, t) => (!filter.projects.length || filter.projects.includes(t.project)) && (!filter.calendars.length || filter.calendars.includes(t.calendar));

export default function register(Alpine) {
    // Planner and Schedule (2026-11-07): what the board, the grid (planner.js) and the calendars drawer share. `busy` holds
    // the page's calendar events (cfg.events of kind busy) with their Hide flag; `grid` is the handle planner.js sets once
    // FullCalendar is up. The real app saves through window.plannerSync (modules/planner.js); without it only the store changes.
    Alpine.store('planner', {
        hours: {},
        busy: [],
        grid: null,
        loaded: false,
        // The Schedule page's mode: ?view= on the URL, else the one used last time, else Week
        startMode() {
            let m = new URLSearchParams(location.search).get('view');
            if (!m) {
                try {
                    m = localStorage.getItem('kairo.schedule.view');
                } catch {}
            }
            // điện thoại: Week 7 cột ~45px không đọc được, mở Day (vẫn chọn Week được, lựa chọn được nhớ như trên)
            return ['day', 'week', 'month'].includes(m) ? m : matchMedia('(max-width: 767px)').matches ? 'day' : 'week';
        },
        load(cfg) {
            if (this.loaded) return;
            this.loaded = true;
            this.applyCfg(cfg);
        },
        applyCfg(cfg) {
            if (!cfg) return;
            this.hours = cfg.hours || {};
            this.busy = (cfg.events || []).filter((e) => e.extendedProps?.kind === 'busy').map((e) => {
                const p = e.extendedProps;
                const point = p.point ?? !!e.allDay; // no `point` sent: an all-day event is a deadline
                const day = e.start.slice(0, 10);
                return { id: e.id, eventId: p.eventId, title: e.title, point, hidden: !!p.hidden, converted: !!p.converted, convertible: !!p.convertible, task: p.task || null, at: p.at || '',
                    start: new Date(point ? `${day}T${p.at || '00:00'}` : e.start), end: point ? null : new Date(e.end),
                    due: day + (p.at ? 'T' + p.at : ''), code: p.code, route: p.route, source: p.source, calendar: p.sourceCode || '',
                    location: p.location || '', course: p.course || '', url: p.url || '', description: p.description || '', organizer: p.organizer || '', attendees: p.attendees || '' };
            });
        },
        find(id) {
            return this.busy.find((b) => b.id === id);
        },
        // "Hide this event": off the board and the grid, and no longer busy time. Undo, or the eye button in the calendars drawer.
        async hide(b, on = true) {
            if (!b) return;
            b.hidden = on;
            try {
                await window.plannerSync?.hide(b.eventId, on);
            } catch (e) {
                b.hidden = !on;
                return toastOf({ kind: 'error', text: e.message });
            }
            toastOf(on ? { text: `Hidden “${b.title}”`, done: 'Shown again', undo: async () => {
                b.hidden = false;
                try {
                    await window.plannerSync?.hide(b.eventId, false);
                } catch (e) {
                    b.hidden = true;
                    toastOf({ kind: 'error', text: e.message });
                }
            } } : `“${b.title}” shows again`);
        },
        // A deadline-like event becomes a task of mine due when the event is (UC13.03); one that already is a task gives it back
        async convert(b) {
            const r = window.plannerSync ? await window.plannerSync.convert(b) : { task: Alpine.store('tasks').create({ title: b.title, due: b.due, calendar: b.calendar }), created: true };
            if (!r) return false;
            const e = this.find(b.id);
            if (e) Object.assign(e, { converted: true, task: r.task.id });
            toastOf(r.created ? `“${r.task.title}” is in My tasks` : `Already a task: “${r.task.title}”`);
            return { id: r.task.id, created: r.created };
        },
        // The Unscheduled tray of Planner and Schedule (2026-11-15, one list for both): open tasks of mine with no day plan
        // from today on, no upcoming block, and not in Planner's "From previous days"
        unscheduled({ filter = { projects: [], calendars: [] }, sort = 'due' } = {}) {
            const st = Alpine.store('tasks');
            const today = iso(st.now);
            const prev = new Set(this.previous().map((t) => t.id));
            const dueMs = (t) => +(st.dueDate(t.due) || Infinity);
            const cmp = (x, y) => (x > y) - (x < y);
            const key = { alpha: (t) => (t.title || '').toLowerCase(), project: (t) => (t.project ? st.pname(t.project).toLowerCase() : '~') }[sort];
            return st.items
                .filter((t) => t.assignee === st.me && t.status !== 'done' && !t.milestone && !(t.planned && t.planned >= today) && !st.plan(t).ahead && !prev.has(t.id) && matches(filter, t))
                .sort((a, b) => (key && cmp(key(a), key(b))) || cmp(dueMs(a), dueMs(b)));
        },
        // Planner's "From previous days" (BR06.07): planned before today, or the last block ended before today; on Schedule
        // it is the top part of the tray (2026-11-28, như SP)
        previous({ filter = { projects: [], calendars: [] } } = {}) {
            const st = Alpine.store('tasks');
            return buildDays({ items: st.items, blocks: st.blocks, now: st.now, me: st.me, days: 1 }).previous.items.map((r) => r.t).filter((t) => matches(filter, t));
        },
        // Plan a task for today; it flows into today's free time on Schedule
        planToday(t) {
            const st = Alpine.store('tasks');
            const key = iso(st.now);
            const due = st.dueDate(t.due);
            if (due && due > st.now && new Date(key + 'T00:00') >= due) return toastOf({ kind: 'error', text: `Plan “${t.title}” before its due date (${st.fmtDue(t.due)})` });
            t.planned = key;
            st.touch(t);
        },
        // A task of mine from the board's + Add or a click on the grid; resolves to the task in the store (null if refused)
        async createTask(over) {
            return window.plannerSync ? window.plannerSync.createTask(over) : Alpine.store('tasks').create(over);
        },
    });

    // The Planner board (planner/partials/board): day columns rebuilt from the stores whenever they change.
    const LEN_HINT = 'Type a length like 45m or 1h 15m (5 minutes to 24 hours)';
    Alpine.data('plannerBoard', () => ({
        view: { previous: { total: 0, items: [] }, days: [] },
        dayCount: window.innerWidth < 768 ? 5 : 15, // SP: 15 days, 5 on a phone
        tray: false, // the Unscheduled tray on the right
        adding: null, // the day whose + Add box is open
        draft: { title: '', project: '', estimate: '' },
        edit: null, // the row whose length is being typed
        len: '',
        over: null, // the column a row is dragged over
        dragTask: null, // the task currently being dragged (for BR06.01 column dimming)
        fmt: fmtMins,
        clock,
        init() {
            const st = Alpine.store('tasks');
            const pl = Alpine.store('planner');
            st.splitPanel = false;
            pl.load(JSON.parse(this.$el.closest('[data-planner]').dataset.planner));
            Alpine.effect(() => (this.view = buildDays({ items: st.items, blocks: st.blocks, busy: pl.busy, hours: pl.hours, now: st.now, me: st.me, days: this.dayCount })));
            // The last column in view adds 7 days, like SP's planner.service.ts (loadMoreDays); watched again after each render
            const io = new IntersectionObserver((es) => es.some((e) => e.isIntersecting) && (this.dayCount += 7), { root: this.$refs.days, rootMargin: '0px 200px 0px 0px' });
            const watchLast = () => this.$nextTick(() => {
                io.disconnect();
                const last = this.$refs.days?.querySelector('[data-last]');
                if (last) io.observe(last);
            });
            watchLast();
            this.$watch('view', watchLast);
        },
        // Projects a new task can go in: mine as Owner or Editor, not archived
        get projects() {
            return Alpine.store('tasks').projects.filter((p) => ['owner', 'editor'].includes(p.role) && !p.archived);
        },
        // BR06.01: whether day column `key` starts at or after the dragged task's future due date
        offDay(key) {
            const st = Alpine.store('tasks');
            const due = this.dragTask && st.dueDate(this.dragTask.due);
            return Boolean(due && due > st.now && new Date(key + 'T00:00') >= due);
        },
        open(key) {
            this.adding = key;
            this.draft = { title: '', project: '', estimate: '' };
        },
        // Enter adds the task and keeps the box open for the next one
        async add(key) {
            const title = this.draft.title.trim();
            const estimate = parseMins(this.draft.estimate);
            if (!title) return;
            if (Number.isNaN(estimate) || (estimate !== null && (estimate < 5 || estimate > 1440))) return toastOf({ kind: 'error', text: LEN_HINT });
            // the title stays when the server refuses, so it can be fixed and sent again
            if (await Alpine.store('planner').createTask({ title, project: this.draft.project, planned: key, estimate })) Object.assign(this.draft, { title: '', estimate: '' });
        },
        // Độ dài hiện trên dòng: khối giờ theo khối, sự kiện bận theo sự kiện, việc theo ước lượng (estimate)
        lenOf(r) {
            return r.kind === 'block' || r.kind === 'busy' ? r.mins : r.t && !r.t.milestone ? r.t.estimate : null;
        },
        lenEditable(r) {
            return r.t?.status !== 'done' && (r.kind === 'block' ? !!r.id : r.kind === 'task' && !r.t.milestone);
        },
        editLen(r) {
            this.edit = r.key;
            this.len = fmtMins(this.lenOf(r));
        },
        // A task's estimate, or a block's length (its end moves, saved directly or through the grid)
        saveLen(r) {
            if (this.edit !== r.key) return; // Enter then blur
            this.edit = null;
            const st = Alpine.store('tasks');
            const m = parseMins(this.len);
            if (r.kind === 'task') return st.setEstimate(r.t, { value: this.len });
            if (!(m >= 5 && m <= 1440)) return toastOf({ kind: 'error', text: LEN_HINT });
            if (r.kind === 'block') {
                const grid = Alpine.store('planner').grid;
                if (grid) return grid.resize(r.id, m);
                const b = st.blocks.find((x) => String(x.id) === String(r.id));
                if (!b) return;
                const start = new Date(b.start), end = new Date(+start + m * 60000), old = b.end;
                const due = st.dueDate(r.t.due);
                if (due && due > st.now && end > due) return toastOf({ kind: 'error', text: `“${r.t.title}” is due ${st.fmtDue(r.t.due)}: plan it to end before then` });
                b.end = end.toISOString();
                return window.plannerSync?.move({ id: b.id, start, end }, () => (b.end = old));
            }
        },
        canDrag(r) {
            return (r.kind === 'task' || (r.kind === 'block' && !!r.id)) && r.t.status !== 'done' && !r.t.milestone;
        },
        drag(e, r) {
            this.dragTask = r.t || null;
            e.dataTransfer.setData('text/plain', JSON.stringify(r.kind === 'block' ? { block: r.id } : { task: r.t.id }));
            e.dataTransfer.effectAllowed = 'move';
        },
        // A task (a row of the board, Due or Unscheduled) gets planned for that day; a block moves there at the same time
        drop(e, key) {
            this.over = null;
            this.dragTask = null;
            let p;
            try {
                p = JSON.parse(e.dataTransfer.getData('text/plain'));
            } catch {
                return;
            }
            const st = Alpine.store('tasks');
            if (p.block) {
                const grid = Alpine.store('planner').grid;
                if (grid) return grid.moveDay(p.block, key);
                const b = st.blocks.find((x) => String(x.id) === String(p.block));
                if (!b) return;
                const oldStart = b.start, oldEnd = b.end, s = new Date(b.start), dur = new Date(b.end) - s;
                s.setFullYear(+key.slice(0, 4), +key.slice(5, 7) - 1, +key.slice(8, 10));
                if (+s === +new Date(oldStart)) return;
                const end = new Date(+s + dur);
                const t = st.get(b.task), due = t && st.dueDate(t.due);
                if (due && due > st.now && end > due) return toastOf({ kind: 'error', text: `“${t.title}” is due ${st.fmtDue(t.due)}: plan it to end before then` });
                // Q2: Undo lưu lại giờ cũ; máy chủ từ chối thì khối về giờ đang lưu trước đó
                const put = (a, z) => {
                    const was = [b.start, b.end];
                    [b.start, b.end] = [a.toISOString(), z.toISOString()];
                    window.plannerSync?.move({ id: b.id, start: a, end: z }, () => ([b.start, b.end] = was));
                };
                put(s, end);
                return t && toastOf({ text: `Moved “${t.title}” to ${st.fmtWhen(s)}`, undo: () => put(new Date(oldStart), new Date(oldEnd)), done: 'Time restored' });
            }
            const t = st.get(Number(p.task));
            if (!t || t.planned === key) return;
            if (t.milestone) return toastOf(`“${t.title}” is a milestone: a date to reach, it needs no plan`);
            // the server's rule too (TaskDates::setPlanned): the day starts before the due date, unless it is overdue
            const due = st.dueDate(t.due);
            if (due && due > st.now && new Date(key + 'T00:00') >= due) return toastOf({ kind: 'error', text: `Plan “${t.title}” before its due date (${st.fmtDue(t.due)})` });
            st.undoable([t], ['planned'], `Planned “${t.title}” for ${st.fmtDue(key)}`, () => {
                t.planned = key;
                st.touch(t);
            });
        },
    }));
}
