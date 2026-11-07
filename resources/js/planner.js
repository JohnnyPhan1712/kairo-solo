import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin, { Draggable } from '@fullcalendar/interaction';
import { planOf } from './tasks.js';

const pad = (n) => String(n).padStart(2, '0');
const hhmm = (d) => `${pad(d.getHours())}:${pad(d.getMinutes())}`;
const dayKey = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
// What the read-only event bar above the grid shows, and what "Convert to task" copies: the title, the calendar it
// came from, and its start as the task's due date (date only for an all-day event).
// A calendar event with no length (`at`: a Moodle "… is due") sits in the Due row with its time.
const busyWhen = (e) => (e.extendedProps.at ? `Due ${e.extendedProps.at}` : e.allDay ? 'All day' : `${hhmm(e.start)} to ${hhmm(e.end)}`);
const busyDetail = (e) => {
    const p = e.extendedProps;
    return { id: e.id, eventId: p.eventId, title: e.title, code: p.code, route: p.route, source: p.source, calendar: p.sourceCode || '', allDay: e.allDay,
        when: busyWhen(e), due: dayKey(e.start) + (p.at ? 'T' + p.at : e.allDay ? '' : 'T' + hhmm(e.start)),
        location: p.location || '', course: p.course || '', url: p.url || '' };
};
// Phần F (2026-11-05): everything about a calendar event on hover, without clicking (the bar above the grid has it too)
const busyTip = (e) => {
    const p = e.extendedProps;
    return [e.title, `${p.source} · ${busyWhen(e)}`, p.course && `Course: ${p.course}`, p.location && `Location: ${p.location}`, p.url && `Link: ${p.url}`,
        'Read-only calendar event. Click it to convert it to a task.'].filter(Boolean).join('\n');
};
const minutesBetween = (a, b) => Math.round((b - a) / 60000);
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const human = (m) => `${Math.floor(m / 60)}h${m % 60 ? ` ${pad(m % 60)}m` : ''}`;

// Day and Week only: no Month (decision 2026-10-27)
const VIEWS = { day: 'timeGridDay', week: 'timeGridWeek' };
const NAMES = { timeGridDay: 'day', timeGridWeek: 'week' };

const ICON_WARN =
    '<svg class="warn" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>';
const ICON_X =
    '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
const ICON_MISS =
    '<svg class="miss" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m14 14-4 4"/><path d="m10 14 4 4"/></svg>';
const ICON_FLAG =
    '<svg class="flag" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22V4a1 1 0 0 1 .4-.8A6 6 0 0 1 8 2c3 0 5 2 7.333 2q2 0 3.067-.8A1 1 0 0 1 20 4v10a1 1 0 0 1-.4.8A6 6 0 0 1 16 16c-3 0-5-2-8-2a6 6 0 0 0-4 1.528"/></svg>';
const ICON_DIAMOND =
    '<svg class="flag" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.7 10.3a2.41 2.41 0 0 0 0 3.41l7.59 7.59a2.41 2.41 0 0 0 3.41 0l7.59-7.59a2.41 2.41 0 0 0 0-3.41l-7.59-7.59a2.41 2.41 0 0 0-3.41 0Z"/></svg>';
const ICON_TICK =
    '<svg class="tick" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>';

// sync (the real app, modules/planner.js): add(event), move(event, revert), remove(event) save blocks on the server.
// The mockup passes nothing and keeps everything in the page.
export default function initPlanner(root, sync = null) {
    const cfg = JSON.parse(root.dataset.planner);
    const gridEl = root.querySelector('[data-grid]');
    const listEl = root.querySelector('[data-waiting]');
    const queueEl = root.querySelector('[data-queue]');
    const plannedEl = root.querySelector('[data-scheduled]');
    const tasks = () => window.Alpine.store('tasks');
    const now = () => tasks().now; // ticks every minute (tasks.js); refresh() reads it, so its effect re-runs
    const toast = (detail) => window.dispatchEvent(new CustomEvent('app-toast', { detail }));
    const set = (sel, fn) => root.querySelectorAll(sel).forEach(fn);
    let guard = false;
    let quiet = false; // changes that only mirror the server (BR22 after a task is completed): not sent back
    // Working hours of a day (null = day off) and how many minutes they give. `k` may be a 'YYYY-MM-DD' key.
    const hoursOf = (d) => cfg.hours[(typeof d === 'string' ? new Date(d + 'T00:00') : d).getDay()] || null;
    const mins = (s) => +s.slice(0, 2) * 60 + +s.slice(3, 5);
    const dayMin = (d) => {
        const h = hoursOf(d);
        return h ? mins(h[1]) - mins(h[0]) : 0;
    };

    if (listEl) {
        new Draggable(listEl, {
            itemSelector: '[data-task]',
            eventData: (el) => ({
                title: el.dataset.title,
                duration: { minutes: Number(el.dataset.minutes) || 60 },
                extendedProps: { kind: 'block', code: el.dataset.chip, route: Number(el.dataset.route), taskId: Number(el.dataset.task) },
            }),
        });
    }

    // Due date of the task behind a block, read from the shared tasks store so an edit in the details panel counts.
    const dueOf = (e) => {
        const t = tasks().get(e.extendedProps.taskId);
        const at = t && tasks().dueDate(t.due);
        return at ? { at, label: tasks().fmtDue(t.due) } : null;
    };

    const renderEvent = (arg) => {
        const p = arg.event.extendedProps;
        const node = document.createElement('div');
        // A due date in the Due row: flag (a diamond for a milestone), title, and the time when the due date has one.
        if (p.kind === 'due') {
            node.className = 'fc-ev fc-ev-compact';
            node.title = `${p.milestone ? 'Milestone' : 'Due'} ${tasks().fmtDue(p.due)}${p.overdue ? ' (overdue)' : ''}. Drag into the grid to plan time for it`;
            node.innerHTML = `<div class="fc-ev-top">${p.milestone ? ICON_DIAMOND : ICON_FLAG}<span class="fc-ev-title">${esc(arg.event.title)}</span>${p.due.length > 10 ? `<span class="num fc-ev-due">${p.due.slice(11)}</span>` : ''}</div>`;
            return node;
        }
        // A calendar event in the Due row (a deadline with its time, or an all-day event): its whole name on up to two
        // lines, then the time and the course, so two on the same day can both be read
        if (p.kind === 'busy' && arg.event.allDay) {
            node.className = 'fc-ev fc-ev-cal';
            node.title = busyTip(arg.event);
            node.innerHTML = `<div class="fc-ev-top"><span class="fc-ev-title">${esc(arg.event.title)}</span></div>` +
                `<div class="fc-ev-time num">${esc([p.at || 'All day', p.course].filter(Boolean).join(' · '))}</div>`;
            return node;
        }
        node.className = 'fc-ev';
        if (p.kind === 'busy') node.title = busyTip(arg.event);
        const due = p.kind === 'block' ? dueOf(arg.event) : null;
        if (p.late && due) node.title = `Scheduled after its due date (${due.label})`;
        if (p.missed) node.title = 'Missed: this time has passed and the task is not completed';
        const time = arg.event.allDay ? 'All day' : `${hhmm(arg.event.start)} to ${hhmm(arg.event.end)}`;
        const state = p.missed ? ' · missed' : p.done ? ' · done' : '';
        const remove = p.kind === 'block' ? `<button type="button" class="remove" aria-label="Remove block" style="margin-left:auto">${ICON_X}</button>` : '';
        node.innerHTML =
            `<div class="fc-ev-top">${p.code ? `<span class="chip-route">${esc(p.code)}</span>` : ''}` +
            `<span class="fc-ev-title">${esc(arg.event.title)}</span>${p.kind === 'block' ? ICON_WARN + (p.missed ? ICON_MISS : '') + (p.done ? ICON_TICK : '') : ''}${remove}</div>` +
            `<div class="fc-ev-time num">${p.kind === 'busy' ? esc([time, p.location, p.course].filter(Boolean).join(' · ') + (p.location || p.course ? '' : ' · busy, read-only')) : time + state}</div>`;
        const rm = node.querySelector('.remove');
        if (rm) {
            rm.addEventListener('click', (e) => {
                e.stopPropagation();
                arg.event.remove();
            });
            rm.addEventListener('mousedown', (e) => e.stopPropagation());
        }
        return node;
    };

    const dayHeader = (arg) => {
        const wd = arg.date.toLocaleDateString('en-US', { weekday: 'short' });
        return { html: `<span>${wd} <span class="num">${arg.date.getDate()}</span></span><span class="dh-planned num block text-[11px] font-normal text-fg-3" data-d="${dayKey(arg.date)}"></span>` };
    };

    // 'HH:MM:SS' half an hour before today's working hours start (another working day's when today is off), else 06:30
    function scrollTo(c) {
        const days = c.hours || {};
        const first = (days[new Date(c.now || Date.now()).getDay()] || Object.values(days).find(Boolean) || ['07:00'])[0];
        const m = Math.max(0, +first.slice(0, 2) * 60 + +first.slice(3, 5) - 30);
        return `${pad(Math.floor(m / 60))}:${pad(m % 60)}:00`;
    }

    const cal = new Calendar(gridEl, {
        plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
        initialView: VIEWS[cfg.view] || 'timeGridDay',
        initialDate: cfg.date,
        now: () => tasks().now, // the now line follows the store's clock
        nowIndicator: true,
        nowIndicatorContent: (arg) => (arg.isAxis ? { html: `<span class="now-flag">NOW ${hhmm(arg.date)}</span>` } : true),
        headerToolbar: false,
        dayHeaderContent: dayHeader,
        views: {
            timeGridDay: { dayHeaders: false, titleFormat: { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' } },
            timeGridWeek: { dayHeaders: true },
        },
        allDaySlot: true,
        allDayText: 'Due', // the all-day row holds due dates (plan 2.4) and the rare all-day calendar event
        firstDay: 1,
        businessHours: Object.entries(cfg.hours)
            .filter(([, h]) => h)
            .map(([d, h]) => ({ daysOfWeek: [+d], startTime: h[0], endTime: h[1] })),
        // The real app widens the hours to its blocks and events (cfg.slots, PlannerService)
        slotMinTime: cfg.slots?.[0] ?? '07:00:00',
        // Open at today's first working hour (half an hour before, so its label shows whole); FullCalendar keeps it in the grid
        scrollTime: scrollTo(cfg),
        slotMaxTime: cfg.slots?.[1] ?? '19:00:00',
        slotDuration: '00:15:00',
        snapDuration: '00:15:00',
        slotLabelInterval: '01:00',
        slotLabelFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
        expandRows: true,
        height: '100%',
        editable: true,
        eventStartEditable: true,
        eventDurationEditable: true,
        eventOverlap: true,
        eventInteractive: true,
        droppable: true,
        forceEventDuration: true,
        events: cfg.events,
        eventClassNames: (arg) => {
            const p = arg.event.extendedProps;
            if (p.kind === 'due') return ['is-due', `route-${p.route}`, p.overdue && 'is-overdue', p.done && 'is-done'].filter(Boolean);
            const c = [p.kind === 'busy' ? 'is-busy' : 'is-block', `route-${p.route}`];
            if (p.overlap) c.push('has-overlap');
            if (p.late) c.push('is-late');
            if (p.missed) c.push('is-missed');
            if (p.done) c.push('is-done');
            return c;
        },
        eventContent: (arg) => ({ domNodes: [renderEvent(arg)] }),
        eventClick: (info) => {
            const e = info.event;
            const p = e.extendedProps;
            if (p.kind === 'busy') {
                window.dispatchEvent(new CustomEvent('busy-click', { detail: busyDetail(e) }));
            } else {
                const when = `${tasks().fmtWhen(e.start)} to ${hhmm(e.end)}`;
                window.dispatchEvent(new CustomEvent('block-click', { detail: { taskId: p.taskId, missed: Boolean(p.missed), title: e.title, code: p.code, route: p.route, when } }));
            }
        },
        // A due chip moved inside the Due row changes the due date (its time stays). Dropped on the time grid it plans a
        // block for the task at that time instead, and the chip goes back to its day. A milestone gets no block.
        eventDrop: (info) => {
            const p = info.event.extendedProps;
            if (p.kind !== 'due') return;
            const t = tasks().get(p.taskId);
            if (info.event.allDay) {
                t.due = dayKey(info.event.start) + t.due.slice(10);
                tasks().touch(t);
                return toast(`“${t.title}” is due ${tasks().fmtDue(t.due)}`);
            }
            const start = info.event.start;
            info.revert();
            if (t.milestone) return toast(`“${t.title}” is a milestone: a date to reach, it needs no time`);
            const row = listEl.querySelector(`[data-task="${t.id}"]`);
            const dur = Number(row?.dataset.minutes) || 60;
            cal.addEvent({ title: t.title, start, end: new Date(+start + dur * 60000), extendedProps: { kind: 'block', code: row ? row.dataset.chip : t.project, route: tasks().route(t.project), taskId: t.id } });
            toast(`Scheduled “${t.title}” ${tasks().fmtWhen(start)}`);
        },
        // A drop from the Waiting list fires eventReceive but not eventAdd, so refresh here (the row moves to Scheduled).
        // Dropped on the Due row it sets the task's due date instead of making a block.
        eventReceive: (info) => {
            if (info.event.allDay) {
                const t = tasks().get(info.event.extendedProps.taskId);
                info.event.remove();
                t.due = dayKey(info.event.start) + t.due.slice(10);
                tasks().touch(t);
                return toast(`“${t.title}” is due ${tasks().fmtDue(t.due)}`);
            }
            toast(`Scheduled “${info.event.title}” ${tasks().fmtWhen(info.event.start)}`);
            sync?.add(info.event);
            setTimeout(refresh, 0);
        },
        eventAdd: (info) => {
            if (!quiet) sync?.add(info.event); // quiet: a block put back by Undo already exists on the server
            refresh();
        },
        // refresh() flags blocks with setExtendedProp, which fires this too: only a new start or end is saved
        eventChange: (info) => {
            const e = info.event;
            if (sync && !quiet && e.extendedProps.kind === 'block' && e.id && (+e.start !== +info.oldEvent.start || +e.end !== +info.oldEvent.end)) {
                sync.move(e, () => ((quiet = true), info.revert(), (quiet = false)));
            }
            refresh();
        },
        // A block without an id never reached the server (a drop that became a due date, or one it refused)
        eventRemove: (info) => {
            if (sync && !quiet && info.event.extendedProps.kind === 'block' && info.event.id) {
                // Undo (US34) recreates the same row, so the block comes back with its id
                const back = info.event.toPlainObject({ collapseExtendedProps: true });
                sync.remove(info.event, () => ((quiet = true), cal.addEvent(back), (quiet = false)));
            }
            refresh();
        },
        datesSet: (info) => {
            // The day of the mock's now reads "Today · Monday, October 19, 2026"
            const today = info.view.type === 'timeGridDay' && dayKey(info.view.currentStart) === dayKey(tasks().now);
            root.querySelectorAll('[data-range-title]').forEach((n) => (n.textContent = (today ? 'Today · ' : '') + info.view.title));
            syncViewButtons();
            setTimeout(refresh, 0);
        },
    });
    cal.render();

    // The Due row: one chip per task of mine with a due date, rebuilt from the tasks store (see the effect below).
    let dueChips = [];
    const dueSource = cal.addEventSource({ id: 'due', events: (_, ok) => ok(dueChips) });
    const buildDue = () => {
        const s = tasks();
        dueChips = s.items
            .filter((t) => t.assignee === s.me && t.due)
            .map((t) => ({
                id: 'due' + t.id,
                title: t.title,
                start: t.due.slice(0, 10),
                allDay: true,
                editable: t.status !== 'done',
                durationEditable: false,
                extendedProps: { kind: 'due', taskId: t.id, due: t.due, route: s.route(t.project), overdue: s.isOverdue(t), done: t.status === 'done', milestone: t.milestone },
            }));
        dueSource.refetch();
    };

    function viewName() {
        return NAMES[cal.view.type];
    }

    function syncViewButtons() {
        const v = viewName();
        root.dataset.mode = v;
        root.querySelectorAll('[data-view]').forEach((b) => {
            const on = b.dataset.view === v;
            b.setAttribute('aria-pressed', String(on));
            b.classList.toggle('bg-hover', on);
            b.classList.toggle('font-semibold', on);
            b.classList.toggle('text-fg-2', !on);
        });
        const url = new URL(location.href);
        url.searchParams.set('view', v);
        url.searchParams.delete('convert');
        history.replaceState(null, '', url);
    }

    function switchView(name, date) {
        cal.changeView(VIEWS[name], date || undefined);
    }

    function refresh() {
        if (guard) return;
        guard = true;
        const timed = cal.getEvents().filter((e) => !e.allDay && e.start && e.end);
        const blocks = timed.filter((e) => e.extendedProps.kind === 'block');
        // The store keeps the plan for the "now" bar in the top bar and the Planned column.
        tasks().blocks = blocks.map((e) => ({ task: e.extendedProps.taskId, start: e.start, end: e.end }));
        const inView = (e) => e.start >= cal.view.currentStart && e.start < cal.view.currentEnd;
        const flag = (e, key, on) => {
            if (Boolean(e.extendedProps[key]) !== on) e.setExtendedProp(key, on);
        };

        // Blocks per task. The last block of an open task with nothing planned after it is "missed" (nothing is moved
        // for the user); blocks of a completed task are "done".
        const byTask = new Map();
        blocks.forEach((e) => byTask.set(e.extendedProps.taskId, [...(byTask.get(e.extendedProps.taskId) || []), e]));
        const missedBlock = new Map();
        byTask.forEach((list, id) => {
            const t = tasks().get(id);
            if (t && t.status !== 'done') missedBlock.set(id, planOf(list, now()).missed);
        });

        let overlaps = 0;
        let late = 0;
        let missed = 0;
        blocks.forEach((e) => {
            const id = e.extendedProps.taskId;
            const t = tasks().get(id);
            const done = Boolean(t && t.status === 'done');
            const miss = missedBlock.get(id) === e;
            const over = timed.some((o) => o !== e && o.start < e.end && o.end > e.start);
            // Warning only, never a block: a time block that ends after the task's due date.
            const due = dueOf(e);
            const isLate = Boolean(!done && due && e.end > due.at);
            if (inView(e)) {
                if (over) overlaps++;
                if (isLate) late++;
                if (miss) missed++;
            }
            flag(e, 'overlap', over);
            flag(e, 'late', isLate);
            flag(e, 'done', done);
            flag(e, 'missed', miss);
        });

        // Planned = time blocks only; read-only calendar events are not time planned for tasks (Phần F, 2026-11-05)
        const perDay = {};
        blocks.forEach((e) => {
            const k = dayKey(e.start);
            perDay[k] = (perDay[k] || 0) + minutesBetween(e.start, e.end);
        });

        // Totals over the range being shown; each day gives its own working hours (none on a day off).
        let planned = 0;
        let available = 0;
        for (let d = new Date(cal.view.currentStart); d < cal.view.currentEnd; d.setDate(d.getDate() + 1)) {
            planned += perDay[dayKey(d)] || 0;
            available += dayMin(d);
        }

        set('[data-planned]', (n) => (n.textContent = human(planned)));
        set('[data-available]', (n) => (n.textContent = human(available)));
        set('[data-bar]', (n) => {
            n.style.width = `${available ? Math.min(100, Math.round((planned / available) * 100)) : 0}%`;
            n.dataset.state = planned > available ? 'over' : planned > available * 0.9 ? 'tight' : 'ok';
        });
        set('[data-overlap-badge]', (n) => {
            n.hidden = overlaps === 0;
            const t = n.querySelector('[data-overlap-text]');
            if (t) t.textContent = `${overlaps} overlap${overlaps === 1 ? '' : 's'}`;
        });
        set('[data-late-badge]', (n) => {
            n.hidden = late === 0;
            const t = n.querySelector('[data-late-text]');
            if (t) t.textContent = `${late} after due date`;
        });
        set('[data-miss-badge]', (n) => {
            n.hidden = missed === 0;
            const t = n.querySelector('[data-miss-badge-text]');
            if (t) t.textContent = `${missed} missed`;
        });
        set('[data-over-badge]', (n) => (n.hidden = planned <= available));

        root.querySelectorAll('.dh-planned').forEach((n) => {
            const m = perDay[n.dataset.d] || 0;
            const a = dayMin(n.dataset.d);
            n.textContent = m ? `${human(m)} / ${a ? human(a) : 'day off'}` : '';
            n.style.color = m > a ? 'var(--warn)' : '';
        });
        root.querySelectorAll('.fc-daygrid-day[data-date]').forEach((cell) => {
            const top = cell.querySelector('.fc-daygrid-day-top');
            if (!top) return;
            let badge = top.querySelector('.day-load');
            const m = perDay[cell.dataset.date] || 0;
            if (!m) {
                badge?.remove();
                return;
            }
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'day-load num';
                top.append(badge);
            }
            badge.textContent = human(m);
            badge.dataset.over = String(m > dayMin(cell.dataset.date));
        });
        syncQueue(byTask);
        guard = false;
    }

    // Sort the Waiting rows: tasks that still need a slot on top (missed first, then by the Sort: nearest due date by
    // default, title or project), tasks with a block ahead under "Scheduled" (soonest first). Completed tasks are hidden,
    // and so are tasks the Filter leaves out (the page's Alpine `filter`: a project code or '' for Only me; the code of
    // the .ics calendar a task came from). Reading `filter` and `sort` here makes the Alpine effect below sort again
    // when they change.
    function syncQueue(byTask) {
        const s = tasks();
        const { filter, sort } = window.Alpine.$data(root);
        const keep = (t) => (!filter.projects.length || filter.projects.includes(t.project)) && (!filter.calendars.length || filter.calendars.includes(t.calendar));
        const rows = [...listEl.querySelectorAll('[data-task]')];
        const plan = new Map();
        rows.forEach((row) => {
            const t = s.get(Number(row.dataset.task));
            const p = planOf(byTask.get(Number(row.dataset.task)) || [], now());
            plan.set(row, p);
            row.hidden = !t || t.status === 'done' || !keep(t);
            row.dataset.missed = p.missed ? '1' : '';
            row.querySelector('[data-missed-badge]').hidden = !p.missed;
            row.querySelector('[data-next]').textContent = p.ahead ? `Planned ${s.fmtWhen(p.ahead.start)}` : '';
        });
        const dueMs = (row) => {
            const t = s.get(Number(row.dataset.task));
            const d = t && s.dueDate(t.due);
            return d ? +d : Infinity;
        };
        const key = {
            alpha: (row) => row.dataset.title.toLowerCase(),
            project: (row) => (row.dataset.code ? s.pname(row.dataset.code).toLowerCase() : '~'), // Only me last
        }[sort];
        const cmp = (x, y) => (x > y) - (x < y);
        const open = rows.filter((r) => !r.hidden);
        const queue = open
            .filter((r) => !plan.get(r).ahead)
            .sort((a, b) => (b.dataset.missed === '1') - (a.dataset.missed === '1') || (key ? cmp(key(a), key(b)) : 0) || cmp(dueMs(a), dueMs(b)));
        const planned = open.filter((r) => plan.get(r).ahead).sort((a, b) => plan.get(a).ahead.start - plan.get(b).ahead.start);
        queueEl.append(...queue);
        plannedEl.append(...planned);

        const stuck = queue.filter((r) => r.dataset.missed === '1').length;
        set('[data-queue-count]', (n) => (n.textContent = queue.length));
        set('[data-scheduled-count]', (n) => (n.textContent = planned.length));
        set('[data-queue-empty]', (n) => {
            n.hidden = queue.length > 0;
            n.textContent = filter.projects.length + filter.calendars.length ? 'No task here matches the filter.' : 'Everything open has a slot.';
        });
        set('[data-scheduled-group]', (n) => (n.hidden = planned.length === 0));
        set('[data-miss-bar]', (n) => (n.hidden = stuck === 0));
        set('[data-miss-bar-text]', (n) => (n.textContent = `${stuck} missed ${stuck === 1 ? 'plan' : 'plans'}`));
    }

    // First free slot of `dur` minutes inside that day's working hours, at or after `from` (ms); null if there is
    // none in two weeks. ponytail: scans in 15-minute steps, fine for the few dozen events a fortnight holds.
    function firstFree(dur, from) {
        const timed = cal.getEvents().filter((e) => !e.allDay && e.start && e.end);
        for (let t = Math.ceil(from / 900000) * 900000, i = 0; i < 14 * 96; i++, t += 900000) {
            const start = new Date(t);
            const end = new Date(t + dur * 60000);
            const h = hoursOf(start);
            if (!h) continue;
            const open = new Date(t).setHours(0, mins(h[0]), 0, 0);
            const close = new Date(t).setHours(0, mins(h[1]), 0, 0);
            if (t < open || +end > close) continue;
            if (!timed.some((o) => o.start < end && o.end > start)) return start;
        }
        return null;
    }

    // First free slot from now (or from the day shown in Day view); says so when there is none.
    function nextSlot(dur, title) {
        const shown = cal.view.type === 'timeGridDay' ? new Date(cal.getDate()).setHours(0, 0, 0, 0) : 0;
        const start = firstFree(dur, Math.max(+now(), shown));
        if (!start) toast(`No free slot in the next two weeks for “${title}”`);
        return start;
    }

    // Non-drag way to schedule: a new block for a waiting task. Returns its start, or null when there is no room.
    function schedule(row) {
        const dur = Number(row.dataset.minutes) || 60;
        const start = nextSlot(dur, row.dataset.title);
        if (start) {
            cal.addEvent({
                title: row.dataset.title,
                start,
                end: new Date(+start + dur * 60000),
                extendedProps: { kind: 'block', code: row.dataset.chip, route: Number(row.dataset.route), taskId: Number(row.dataset.task) },
            });
        }
        return start;
    }

    // Reschedule a missed task: its missed block moves to the first free slot from now, same length (no copy is left
    // behind, so the day's "planned" hours are not counted twice).
    function reschedule(id) {
        const miss = cal.getEvents().find((e) => e.extendedProps.taskId === id && e.extendedProps.missed);
        if (!miss) return null;
        const dur = minutesBetween(miss.start, miss.end);
        const start = nextSlot(dur, miss.title);
        if (start) miss.setDates(start, new Date(+start + dur * 60000));
        return start;
    }

    if (listEl) {
        listEl.addEventListener('click', (e) => {
            const b = e.target.closest('[data-add]');
            const row = b && b.closest('[data-task]');
            if (!row) return;
            const missedRow = row.dataset.missed === '1';
            const at = missedRow ? reschedule(Number(row.dataset.task)) : schedule(row);
            if (at) toast(`${missedRow ? 'Rescheduled' : 'Scheduled'} “${row.dataset.title}” ${tasks().fmtWhen(at)}`);
        });
    }

    // Buttons of the "missed block" bar above the grid.
    window.addEventListener('missed-act', ({ detail: { act, id } }) => {
        const t = tasks().get(id);
        if (act === 'done') {
            tasks().toggleDone(t);
            toast(`Completed “${t.title}”`);
        } else if (act === 'again') {
            const at = reschedule(id);
            if (at) toast(`Rescheduled “${t.title}” to ${tasks().fmtWhen(at)}`);
        } else if (act === 'remove') {
            cal.getEvents().find((e) => e.extendedProps.taskId === id && e.extendedProps.missed)?.remove();
            if (!sync) toast(`Block removed. “${t.title}” is back in Waiting`); // the real app shows the Undo toast instead
        }
    });

    root.querySelectorAll('[data-reschedule-all]').forEach((b) =>
        b.addEventListener('click', () => {
            const ids = [...queueEl.querySelectorAll('[data-task][data-missed="1"]:not([hidden])')].map((r) => Number(r.dataset.task));
            const n = ids.filter((id) => reschedule(id)).length;
            toast(`Rescheduled ${n} ${n === 1 ? 'task' : 'tasks'}`);
        }),
    );

    // A task completed anywhere (details panel, the bar above) frees its time: blocks that have not started are
    // deleted, and the block under way is cut to now (rounded up to the 15-minute step), so finishing early gives the
    // rest of the hours back. Blocks that already ended stay (nothing records when the work really finished). Every
    // plan state is re-checked whenever a task changes, because Alpine tracks what refresh() reads from the store.
    window.Alpine.effect(() => {
        const cut = new Date(Math.ceil(+now() / 900000) * 900000);
        quiet = true; // the server does the same when the task is completed (TaskService, BR22)
        cal.getEvents().forEach((e) => {
            const t = e.extendedProps.kind === 'block' && tasks().get(e.extendedProps.taskId);
            if (!t || t.status !== 'done') return;
            if (e.start >= now()) e.remove();
            else if (e.end > cut) e.setEnd(cut);
        });
        quiet = false;
        buildDue();
        refresh();
    });

    root.querySelectorAll('[data-view]').forEach((b) => b.addEventListener('click', () => switchView(b.dataset.view)));
    root.querySelectorAll('[data-nav]').forEach((b) =>
        b.addEventListener('click', () => {
            const a = b.dataset.nav;
            if (a === 'prev') cal.prev();
            else if (a === 'next') cal.next();
            else cal.today();
        }),
    );
    root.querySelectorAll('[data-focus-btn]').forEach((b) =>
        b.addEventListener('click', () => {
            const v = b.dataset.focusBtn;
            if (root.dataset.focus === v) {
                delete root.dataset.focus;
                root.querySelectorAll('[data-focus-btn]').forEach((x) => x.setAttribute('aria-pressed', 'false'));
            } else {
                root.dataset.focus = v;
                root.querySelectorAll('[data-focus-btn]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
            }
        }),
    );

    if (new URLSearchParams(location.search).has('convert')) {
        const e = cal.getEventById('b2');
        if (e) window.dispatchEvent(new CustomEvent('busy-click', { detail: busyDetail(e) }));
    }
}
