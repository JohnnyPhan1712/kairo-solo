import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin, { Draggable } from '@fullcalendar/interaction';
import { planOf } from './tasks.js';
import { clock, dayKey, dayLoad, firstFree } from './planner-days.js';

const pad = (n) => String(n).padStart(2, '0');
const hhmm = (d) => `${pad(d.getHours())}:${pad(d.getMinutes())}`;
// What the read-only event bar above the grid shows, and what "Convert to task" copies: the title, the calendar it
// came from, and its start as the task's due date (date only for an all-day event).
// A calendar event with no length (`at`: a Moodle "… is due") sits in the Due row with its time. Only such a deadline
// (`point`) can become a task; an event with a length stays busy time (2026-11-07).
const busyWhen = (e) => (e.extendedProps.at ? `Due ${e.extendedProps.at}` : e.allDay ? 'All day' : `${hhmm(e.start)} to ${hhmm(e.end)}`);
const busyDetail = (e) => {
    const p = e.extendedProps;
    return { id: e.id, eventId: p.eventId, title: e.title, code: p.code, route: p.route, source: p.source, calendar: p.sourceCode || '', allDay: e.allDay,
        when: busyWhen(e), due: dayKey(e.start) + (p.at ? 'T' + p.at : e.allDay ? '' : 'T' + hhmm(e.start)),
        location: p.location || '', course: p.course || '', url: p.url || '', point: p.point ?? e.allDay, converted: !!p.converted, task: p.task || null };
};
// Phần F (2026-11-05): everything about a calendar event on hover, without clicking (the bar above the grid has it too)
const busyTip = (e) => {
    const p = e.extendedProps;
    return [e.title, `${p.source} · ${busyWhen(e)}`, p.course && `Course: ${p.course}`, p.location && `Location: ${p.location}`, p.url && `Link: ${p.url}`,
        (p.point ?? e.allDay) ? 'A deadline from your calendar. Click it to make it a task or hide it.' : 'Busy time from your calendar. Click it to hide it.'].filter(Boolean).join('\n');
};
const minutesBetween = (a, b) => Math.round((b - a) / 60000);
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const human = (m) => `${Math.floor(m / 60)}h${m % 60 ? ` ${pad(m % 60)}m` : ''}`;

// The page's modes: the Planner board (2026-11-07) and the grid's Day and Week; no Month (decision 2026-10-27).
// The mode is on the root (data-mode, set by $store.planner.startMode()), on the URL (?view=) and in localStorage.
const VIEWS = { day: 'timeGridDay', week: 'timeGridWeek' };
const NAMES = { timeGridDay: 'day', timeGridWeek: 'week' };
const MODE_KEY = 'kairo.schedule.view';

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
const ICON_PLAN =
    '<svg class="flag" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>';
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
    const pl = window.Alpine.store('planner'); // calendar events with their Hide flag, shared with the board and the drawer
    pl.load(cfg);
    // BR19 (chốt Q3, 2026-11-07): a block ends before its task's due date, unless the task is already overdue. The server
    // refuses it too; checking here saves the round trip and the jump back.
    const lateFor = (id, end) => {
        const t = tasks().get(id);
        const d = t && tasks().dueDate(t.due);
        return d && d > now() && end > d ? t : null;
    };
    const tooLate = (t) => toast({ kind: 'error', text: `“${t.title}” is due ${tasks().fmtDue(t.due)}: plan it to end before then` });
    // Time that counts as taken: timed events, but not a calendar event the user hid (it is not busy time) nor the Work end mark
    const busyTime = (e) => !e.allDay && e.start && e.end && !e.extendedProps.hidden && e.display !== 'background';
    // A Waiting row's length: the task's estimate (editable on the board), else what the server sent
    const lenOf = (row) => tasks().get(Number(row.dataset.task))?.estimate || Number(row.dataset.minutes) || 60;
    // A new block replaces the task's day plan. The real app clears it once the server made the block (sync.add); the mockup now
    const unplan = (id) => {
        const t = !sync && tasks().get(id);
        if (t?.planned) t.planned = '';
    };

    if (listEl) {
        // Grid modes only: in Planner mode the rows are dragged onto the day columns with HTML5 drag and drop instead
        new Draggable(listEl, {
            itemSelector: '[data-mode=day] [data-task], [data-mode=week] [data-task]',
            eventData: (el) => ({
                title: el.dataset.title,
                duration: { minutes: lenOf(el) },
                extendedProps: { kind: 'block', code: el.dataset.chip, route: Number(el.dataset.route), taskId: Number(el.dataset.task) },
            }),
        });
        listEl.addEventListener('dragstart', (e) => {
            const row = e.target.closest('[data-task]');
            if (root.dataset.mode !== 'planner' || !row) return e.preventDefault();
            e.dataTransfer.setData('text/plain', JSON.stringify({ task: Number(row.dataset.task) }));
            e.dataTransfer.effectAllowed = 'move';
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
        // The end of the day's working hours (2026-11-07, like Super Productivity): a dashed line with its label
        if (p.kind === 'workend') {
            node.className = 'work-end-label';
            node.textContent = 'Work end';
            return node;
        }
        // A task planned for the day without a time (2026-11-07): drag it into the grid to give it one
        if (p.kind === 'planned') {
            node.className = 'fc-ev fc-ev-compact';
            node.title = 'Planned for this day, no time yet. Drag it into the grid to give it a time, or to another day';
            node.innerHTML = `<div class="fc-ev-top">${ICON_PLAN}<span class="fc-ev-title">${esc(arg.event.title)}</span></div>`;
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
        initialView: VIEWS[root.dataset.mode] || 'timeGridWeek', // Planner mode: the grid waits behind the board in Week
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
        // Work end: a background mark at the end of each working day (cfg.hours), drawn as a dashed line (app.css .work-end)
        events: cfg.events.concat(Object.entries(cfg.hours).filter(([, h]) => h).map(([d, h]) => ({
            id: 'workend' + d, daysOfWeek: [+d], startTime: h[1], endTime: hhmm(new Date(new Date(`2000-01-01T${h[1]}`).getTime() + 15 * 60000)), display: 'background', extendedProps: { kind: 'workend' },
        }))),
        eventClassNames: (arg) => {
            const p = arg.event.extendedProps;
            if (p.kind === 'due') return ['is-due', `route-${p.route}`, p.overdue && 'is-overdue', p.done && 'is-done'].filter(Boolean);
            if (p.kind === 'planned') return ['is-due', 'is-planned', `route-${p.route}`];
            if (p.kind === 'workend') return ['work-end'];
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
        // A click on an empty slot of the time grid: type a title, get a task of mine with a block there (2026-11-07)
        dateClick: (info) => {
            if (info.allDay || !info.view.type.startsWith('timeGrid')) return;
            const { clientX: x, clientY: y } = info.jsEvent;
            window.dispatchEvent(new CustomEvent('grid-create', { detail: { start: info.date, x, y, label: clock(info.date) } }));
        },
        eventDrop: (info) => {
            const p = info.event.extendedProps;
            // A planned task moved in the all-day row changes its day; dropped on the grid it gets a block there instead
            if (p.kind === 'planned') {
                const t = tasks().get(p.taskId);
                const { start, allDay } = info.event;
                info.revert(); // the chip is rebuilt from t.planned (buildDue)
                if (allDay) {
                    const d = tasks().dueDate(t.due);
                    if (d && d > now() && start >= d) return toast({ kind: 'error', text: `Plan “${t.title}” before its due date (${tasks().fmtDue(t.due)})` });
                    t.planned = dayKey(start);
                    return tasks().touch(t);
                }
                const end = new Date(+start + (t.estimate || 60) * 60000);
                if (lateFor(t.id, end)) return tooLate(t);
                const row = listEl.querySelector(`[data-task="${t.id}"]`);
                cal.addEvent({ title: t.title, start, end, extendedProps: { kind: 'block', code: row ? row.dataset.chip : '', route: p.route, taskId: t.id } });
                return toast(`Scheduled “${t.title}” ${tasks().fmtWhen(start)}`);
            }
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
            const dur = row ? lenOf(row) : t.estimate || 60;
            const end = new Date(+start + dur * 60000);
            if (lateFor(t.id, end)) return tooLate(t);
            cal.addEvent({ title: t.title, start, end, extendedProps: { kind: 'block', code: row ? row.dataset.chip : t.project, route: tasks().route(t.project), taskId: t.id } });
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
            const late = lateFor(info.event.extendedProps.taskId, info.event.end);
            if (late) return info.event.remove(), tooLate(late);
            unplan(info.event.extendedProps.taskId);
            toast(`Scheduled “${info.event.title}” ${tasks().fmtWhen(info.event.start)}`);
            sync?.add(info.event);
            setTimeout(refresh, 0);
        },
        eventAdd: (info) => {
            if (!quiet) {
                sync?.add(info.event); // quiet: a block put back by Undo already exists on the server
                unplan(info.event.extendedProps.taskId);
            }
            refresh();
        },
        // refresh() flags blocks with setExtendedProp, which fires this too: only a new start or end is saved
        eventChange: (info) => {
            const e = info.event;
            if (!quiet && e.extendedProps.kind === 'block' && (+e.start !== +info.oldEvent.start || +e.end !== +info.oldEvent.end)) {
                const back = () => ((quiet = true), info.revert(), (quiet = false));
                const late = lateFor(e.extendedProps.taskId, e.end);
                if (late) return back(), tooLate(late), refresh();
                if (sync && e.id) sync.move(e, back);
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

    // Hover on an empty slot of a day column (2026-11-07, like Super Productivity): a faded dashed box "+ click to create
    // task" with the slot's time, 15-minute steps. It lets clicks through, so dateClick still makes the task. Fixed, like the
    // quick-create box, and outside the calendar's own DOM.
    const ghost = Object.assign(document.createElement('div'), { className: 'slot-ghost', hidden: true });
    root.append(ghost);
    const slotMin = (s) => +s.slice(0, 2) * 60 + +s.slice(3, 5);
    const from = slotMin(cfg.slots?.[0] ?? '07:00');
    const total = slotMin(cfg.slots?.[1] ?? '19:00') - from;
    gridEl.addEventListener('mousemove', (ev) => {
        const col = ev.target.closest('.fc-timegrid-col[data-date]');
        ghost.hidden = !col || ev.buttons > 0 || !!ev.target.closest('.fc-event, .fc-ev');
        if (ghost.hidden) return;
        const r = col.getBoundingClientRect();
        const at = from + Math.floor((((ev.clientY - r.top) / r.height) * total) / 15) * 15;
        const top = r.top + ((at - from) / total) * r.height;
        const start = new Date(`${col.dataset.date}T${pad(Math.floor(at / 60))}:${pad(at % 60)}`);
        Object.assign(ghost.style, { left: `${r.left + 2}px`, width: `${r.width - 4}px`, top: `${top}px`,
            height: `${Math.min((60 / total) * r.height, r.bottom - top)}px` });
        ghost.innerHTML = `<span>+ click to create task</span><span class="num">⏰ ${clock(start)}</span>`;
    });
    gridEl.addEventListener('mouseleave', () => (ghost.hidden = true));
    gridEl.addEventListener('scroll', () => (ghost.hidden = true), true);

    // The Due row: one chip per task of mine with a due date, rebuilt from the tasks store (see the effect below).
    let dueChips = [];
    const dueSource = cal.addEventSource({ id: 'due', events: (_, ok) => ok(dueChips) });
    const buildDue = () => {
        const s = tasks();
        // A task planned for a day (no block that day) sits in the all-day row of that day too (2026-11-07)
        const blockDays = new Set(s.blocks.map((b) => `${b.task} ${dayKey(new Date(b.start))}`));
        const plannedChips = s.items
            .filter((t) => t.assignee === s.me && t.status !== 'done' && t.planned && !blockDays.has(`${t.id} ${t.planned}`))
            .map((t) => ({
                id: 'pl' + t.id, title: t.title, start: t.planned, allDay: true, durationEditable: false,
                extendedProps: { kind: 'planned', taskId: t.id, route: s.route(t.project) },
            }));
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
            }))
            .concat(plannedChips);
        dueSource.refetch();
    };

    function viewName() {
        return root.dataset.mode === 'planner' ? 'planner' : NAMES[cal.view.type];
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
        try {
            localStorage.setItem(MODE_KEY, v);
        } catch {}
        const url = new URL(location.href);
        url.searchParams.set('view', v);
        url.searchParams.delete('convert');
        history.replaceState(null, '', url);
    }

    // The grid was hidden behind the board (display: none), so it measures itself again when it comes back
    function switchView(name) {
        root.dataset.mode = name;
        if (VIEWS[name]) {
            cal.changeView(VIEWS[name]);
            cal.updateSize();
        }
        syncViewButtons();
    }

    function refresh() {
        if (guard) return;
        guard = true;
        const timed = cal.getEvents().filter(busyTime);
        const blocks = timed.filter((e) => e.extendedProps.kind === 'block');
        // The store keeps the plan for the "now" bar in the top bar, the Planned column and the Planner board.
        tasks().blocks = blocks.map((e) => ({ id: e.id, task: e.extendedProps.taskId, start: e.start, end: e.end }));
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

        // Planned and Available per day as on the Planner board (BR20, dayLoad): estimates of tasks planned for the day
        // without a block + the blocks; working hours minus busy calendar time that is not hidden
        const loadOf = (d) => dayLoad({ day: typeof d === 'string' ? new Date(d + 'T00:00') : d, items: tasks().items, blocks: tasks().blocks, busy: pl.busy, hours: cfg.hours, me: tasks().me });
        // Totals over the range being shown
        let planned = 0;
        let available = 0;
        for (let d = new Date(cal.view.currentStart); d < cal.view.currentEnd; d.setDate(d.getDate() + 1)) {
            const l = loadOf(d);
            planned += l.planned;
            available += l.available;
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
            const { planned: m, available: a, off } = loadOf(n.dataset.d);
            n.textContent = m ? `${human(m)} / ${off ? 'day off' : human(a)}` : '';
            n.style.color = m > a ? 'var(--warn)' : '';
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
        const today = dayKey(now());
        rows.forEach((row) => {
            const t = s.get(Number(row.dataset.task));
            const p = planOf(byTask.get(Number(row.dataset.task)) || [], now());
            // A day plan from today on counts as planned too (2026-11-07); `at` orders the Scheduled list
            const day = !p.ahead && t?.planned >= today ? t.planned : '';
            p.at = p.ahead ? +p.ahead.start : day ? +new Date(day + 'T00:00') : 0;
            plan.set(row, p);
            row.hidden = !t || t.status === 'done' || !keep(t);
            row.dataset.missed = p.missed && !day ? '1' : '';
            row.querySelector('[data-missed-badge]').hidden = !row.dataset.missed;
            row.querySelector('[data-next]').textContent = p.ahead ? `Planned ${s.fmtWhen(p.ahead.start)}` : day ? `Planned for ${s.fmtDue(day)}` : '';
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
            .filter((r) => !plan.get(r).at)
            .sort((a, b) => (b.dataset.missed === '1') - (a.dataset.missed === '1') || (key ? cmp(key(a), key(b)) : 0) || cmp(dueMs(a), dueMs(b)));
        const planned = open.filter((r) => plan.get(r).at).sort((a, b) => plan.get(a).at - plan.get(b).at);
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

    // First free slot from now (or from the day shown in Day view), ending before the due date of a task that is not
    // overdue yet; says so when there is none.
    function nextSlot(dur, title, id) {
        const shown = cal.view.type === 'timeGridDay' ? new Date(cal.getDate()).setHours(0, 0, 0, 0) : 0;
        const t = tasks().get(id);
        const due = t && tasks().dueDate(t.due);
        const until = due && due > now() ? +due : Infinity;
        const start = firstFree({ dur, from: Math.max(+now(), shown), until, hours: cfg.hours, taken: cal.getEvents().filter(busyTime) });
        if (!start) toast(until < +now() + 14 * 864e5 ? `No free slot before the due date for “${title}”` : `No free slot in the next two weeks for “${title}”`);
        return start;
    }

    // Non-drag way to schedule: a new block for a waiting task. Returns its start, or null when there is no room.
    function schedule(row) {
        const dur = lenOf(row);
        const start = nextSlot(dur, row.dataset.title, Number(row.dataset.task));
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
        const start = nextSlot(dur, miss.title, id);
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

    // Hidden calendar events leave the grid unless "Show hidden" is on; a converted deadline remembers it (store planner)
    window.Alpine.effect(() => {
        const show = pl.showHidden;
        for (const b of pl.busy) {
            const e = cal.getEventById(b.id);
            if (!e) continue;
            const display = b.hidden && !show ? 'none' : 'auto';
            if (e.display !== display) e.setProp('display', display);
            if (Boolean(e.extendedProps.hidden) !== b.hidden) e.setExtendedProp('hidden', b.hidden);
            if (b.converted && !e.extendedProps.converted) e.setExtendedProp('converted', true);
            if (b.task && e.extendedProps.task !== b.task) e.setExtendedProp('task', b.task);
        }
    });

    // What the board does to blocks goes through the grid, so eventChange saves it (sync.move) and puts it back when refused
    pl.grid = {
        // Same time of day on another day
        moveDay(id, key) {
            const e = cal.getEventById(id);
            if (!e) return;
            const start = new Date(e.start);
            start.setFullYear(+key.slice(0, 4), +key.slice(5, 7) - 1, +key.slice(8, 10));
            if (+start !== +e.start) e.setDates(start, new Date(+start + (e.end - e.start)));
        },
        resize(id, m) {
            const e = cal.getEventById(id);
            if (e) e.setEnd(new Date(+e.start + m * 60000));
        },
        // A click on the grid: a task of mine (My tasks) with a block at that time, as long as its estimate (else 1 hour)
        async quickCreate(title, start) {
            const t = await pl.createTask({ title });
            if (!t) return;
            cal.addEvent({ title: t.title, start, end: new Date(+start + (t.estimate || 60) * 60000), extendedProps: { kind: 'block', code: '', route: tasks().route(''), taskId: t.id } });
            toast(`Scheduled “${t.title}” ${tasks().fmtWhen(start)}`);
        },
    };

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
