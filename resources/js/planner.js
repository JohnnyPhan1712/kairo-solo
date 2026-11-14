import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin, { Draggable } from '@fullcalendar/interaction';
import { planOf } from './tasks.js';
import { clock, dayKey, dayLoad, fillSlots, lunchTimes } from './planner-days.js';

const pad = (n) => String(n).padStart(2, '0');
const hhmm = (d) => `${pad(d.getHours())}:${pad(d.getMinutes())}`;
// What the read-only event bar above the grid shows, and what "Convert to task" copies: the title, the calendar it
// came from, and its start as the task's due date (date only for an all-day event).
// A calendar event with no length (`at`: a Moodle "… is due") sits in the Due row with its time. Only such a deadline
// (`point`) can become a task; an event with a length stays busy time (2026-11-07).
const busyWhen = (e) => (e.extendedProps.at ? `Due ${e.extendedProps.at}` : e.extendedProps.origAllDay || e.allDay ? 'All day' : `${hhmm(e.start)} to ${hhmm(e.end)}`);
const busyDetail = (e) => {
    const p = e.extendedProps;
    const allDay = Boolean(p.origAllDay ?? e.allDay);
    return { id: e.id, eventId: p.eventId, title: e.title, code: p.code, route: p.route, source: p.source, calendar: p.sourceCode || '', allDay,
        when: busyWhen(e), due: dayKey(e.start) + (p.at ? 'T' + p.at : allDay ? '' : 'T' + hhmm(e.start)),
        location: p.location || '', course: p.course || '', url: p.url || '', description: p.description || '',
        organizer: p.organizer || '', attendees: p.attendees || '', point: Boolean(p.point ?? allDay),
        inboxTask: p.inboxTask || null, converted: !!p.converted, task: p.task || null };
};
// Phần F (2026-11-05) + cải tiến 2026-11-08: hiển thị đầy đủ mọi thông tin như ở Inbox khi lia chuột vào khối bận .ics
const busyTip = (e) => {
    const p = e.extendedProps;
    return [
        e.title,
        `${p.source} · ${busyWhen(e)}`,
        p.course && `Course: ${p.course}`,
        p.location && `Location: ${p.location}`,
        p.url && `Link: ${p.url}`,
        p.organizer && `Organizer: ${p.organizer}`,
        p.attendees && `Attendees: ${p.attendees}`,
        p.description && `Description: ${p.description}`,
        p.point || p.inboxTask ? 'Calendar item. Click to convert to task or hide it.' : 'Busy time from your calendar. Click it to hide it.',
    ].filter(Boolean).join('\n');
};
const minutesBetween = (a, b) => Math.round((b - a) / 60000);
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

// The page's modes: the Planner board (2026-11-07) and the grid's Day and Week; no Month (decision 2026-10-27).
// The mode is on the root (data-mode, set by $store.planner.startMode()), on the URL (?view=) and in localStorage.
const VIEWS = { day: 'timeGridDay', week: 'timeGridWeek', month: 'dayGridMonth' };
const NAMES = { timeGridDay: 'day', timeGridWeek: 'week', dayGridMonth: 'month' };
const MODE_KEY = 'kairo.schedule.view';

const ICON_WARN =
    '<svg class="warn" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>';
const ICON_X =
    '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
const ICON_MISS =
    '<svg class="miss" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m14 14-4 4"/><path d="m10 14 4 4"/></svg>';
const ICON_FLAG =
    '<svg class="flag" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22V4a1 1 0 0 1 .4-.8A6 6 0 0 1 8 2c3 0 5 2 7.333 2q2 0 3.067-.8A1 1 0 0 1 20 4v10a1 1 0 0 1-.4.8A6 6 0 0 1 16 16c-3 0-5-2-8-2a6 6 0 0 0-4 1.528"/></svg>';
const ICON_SUN =
    '<svg class="sun" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Today"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>';
const ICON_DIAMOND =
    '<svg class="flag" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.7 10.3a2.41 2.41 0 0 0 0 3.41l7.59 7.59a2.41 2.41 0 0 0 3.41 0l7.59-7.59a2.41 2.41 0 0 0 0-3.41l-7.59-7.59a2.41 2.41 0 0 0-3.41 0Z"/></svg>';
const ICON_PLAN =
    '<svg class="flag" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>';
// Đợt 21: icon dao nĩa của khối nghỉ trưa (SP: mat-icon restaurant)
const ICON_LUNCH =
    '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>';
const ICON_TICK =
    '<svg class="tick" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>';
const ICON_CAL =
    '<svg class="shrink-0" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>';
const ICON_TASK =
    '<svg class="shrink-0" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="16" height="16" x="4" y="4" rx="2"/></svg>';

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
    let quiet = false; // changes that only mirror the server (BR28 after a task is completed): not sent back
    const pl = window.Alpine.store('planner'); // calendar events with their Hide flag, shared with the board and the drawer
    pl.load(cfg);
    // BR25 (chốt Q3, 2026-11-07): a block ends before its task's due date, unless the task is already overdue. The server
    // refuses it too; checking here saves the round trip and the jump back.
    const lateFor = (id, end) => {
        const t = tasks().get(id);
        const d = t && tasks().dueDate(t.due);
        return d && d > now() && end > d ? t : null;
    };
    const tooLate = (t) => toast({ kind: 'error', text: `“${t.title}” is due ${tasks().fmtDue(t.due)}: plan it to end before then` });
    // Time that counts as taken: timed events, but not a calendar event the user hid, nor point deadlines, nor flowed day-plans
    const busyTime = (e) => !e.allDay && !e.extendedProps.point && e.extendedProps.kind !== 'planned' && e.start && e.end && !e.extendedProps.hidden && e.display !== 'background' && e.display !== 'none';
    // A Waiting row's length: the task's estimate (editable on the board), else what the server sent
    const lenOf = (row) => tasks().get(Number(row.dataset.task))?.estimate || Number(row.dataset.minutes) || 60;
    // A new block replaces the task's day plan. The real app clears it once the server made the block (sync.add); the mockup now
    const unplan = (id) => {
        const t = !sync && tasks().get(id);
        if (t?.planned) t.planned = '';
    };

    if (listEl) {
        new Draggable(listEl, {
            itemSelector: '[data-task]',
            eventData: (el) => ({
                title: el.dataset.title,
                duration: { minutes: lenOf(el) },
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
        // Đợt 21: nghỉ trưa như SP, không tô màu, chỉ icon và chữ; rê chuột hiện "13:00 - 14:00  Lunch Break"
        if (p.kind === 'lunch') {
            node.className = 'fc-ev-lunch';
            node.title = `${hhmm(arg.event.start)} - ${hhmm(arg.event.end)}  Lunch Break`;
            node.innerHTML = `${ICON_LUNCH}<span>Lunch Break</span>`;
            return node;
        }
        // In Month view, timed blocks, planned tasks, and busy events render as compact single-line pills
        if (arg.view.type === 'dayGridMonth') {
            node.className = 'fc-ev fc-ev-compact';
            node.title = p.kind === 'busy' ? busyTip(arg.event) : `${arg.event.title} (${hhmm(arg.event.start)} to ${hhmm(arg.event.end)})`;
            const icon = p.kind === 'busy' ? ICON_CAL : p.done ? ICON_TICK : p.missed ? ICON_MISS : ICON_TASK;
            // SP's month: a big icon with the start time tucked under it ("9:30"), the name in normal weight
            const allDay = arg.event.allDay || p.origAllDay;
            const t = arg.event.start;
            const timeStr = allDay ? '' : `${t.getHours()}:${String(t.getMinutes()).padStart(2, '0')}`;
            node.innerHTML = `<span class="ev-ico">${icon}${timeStr ? `<span class="ev-ico-t num">${timeStr}</span>` : ''}</span><span class="fc-ev-title truncate">${esc(arg.event.title)}</span>`;
            return node;
        }
        node.className = p.kind === 'busy' && p.point ? 'fc-ev fc-ev-cal' : 'fc-ev';
        if (p.kind === 'busy') node.title = busyTip(arg.event);
        if (p.kind === 'planned') node.title = p.over ? 'Planned for this day, but it runs past Work end. Move it or plan less' : 'Planned for this day (flowed from Work Start). Drag to lock its time';
        const due = p.kind === 'block' ? dueOf(arg.event) : null;
        if (p.late && due) node.title = `Scheduled after its due date (${due.label})`;
        if (p.missed) node.title = 'Missed: this time has passed and the task is not completed';
        const time = p.kind === 'busy' && p.point ? (p.at ? `Due ${p.at}` : 'All day') : `${hhmm(arg.event.start)} to ${hhmm(arg.event.end)}`;
        const state = p.missed ? ' · missed' : p.done ? ' · done' : p.kind === 'planned' ? ' · planned' : '';
        const remove = p.kind === 'block' ? `<button type="button" class="remove" aria-label="Remove block" style="margin-left:auto">${ICON_X}</button>` : '';
        node.innerHTML =
            `<div class="fc-ev-top">${p.code ? `<span class="chip-route">${esc(p.code)}</span>` : ''}` +
            `<span class="fc-ev-title">${esc(arg.event.title)}</span>${p.kind === 'block' ? ICON_WARN + (p.missed ? ICON_MISS : '') + (p.done ? ICON_TICK : '') : p.kind === 'planned' ? ICON_PLAN + (p.over ? '<span class="over-mark" aria-label="Past Work end">!</span>' : '') : ''}${remove}</div>` +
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
        if (arg.view.type === 'dayGridMonth') return { html: `<span>${wd}</span>` };
        const k = dayKey(arg.date);
        return {
            // Đợt 11 (SP): a sun on today's column; "!" with the number of tasks flowed past Work end, beside the ⚑ badge
            html: `<span class="inline-flex items-center gap-1.5">${k === dayKey(now()) ? ICON_SUN : ''}${wd} <span class="num">${arg.date.getDate()}</span><button type="button" class="dh-due deadline-badge is-dot" data-due-d="${k}" hidden></button><span class="over-badge num" data-over-d="${k}" hidden></span></span>`, // không có Planned / Available: SP không hiện ở Schedule
        };
    };

    const dayCell = (arg) => {
        const k = dayKey(arg.date);
        return {
            // Like SP's month: the day number (today in a blue circle) and, in the top right corner, a round ⚑ with no count
            html: `<button type="button" class="day-num" data-goto-day="${k}">${arg.dayNumberText}</button>` +
                `<button type="button" class="dh-due deadline-badge is-dot" data-due-d="${k}" hidden></button>`,
        };
    };

    // 'HH:MM:SS' half an hour before today's working hours start (another working day's when today is off), else 06:30
    function scrollTo(c) {
        const days = c.hours || {};
        const first = (days[new Date(c.now || Date.now()).getDay()] || Object.values(days).find(Boolean) || ['07:00'])[0];
        const m = Math.max(0, +first.slice(0, 2) * 60 + +first.slice(3, 5) - 30);
        return `${pad(Math.floor(m / 60))}:${pad(m % 60)}:00`;
    }

    // All .ics events before Convert sit on the time grid as busy blocks; converted ones leave the grid (and join the ⚑ due badge)
    const gridEvents = (cfg.events || []).map((e) => {
        const p = e.extendedProps || {};
        if (p.kind !== 'busy') return e;
        const point = Boolean(p.point ?? e.allDay);
        if (!point) return { ...e, display: p.converted || p.hidden ? 'none' : 'auto' };
        const day = e.start.slice(0, 10);
        const start = new Date(`${day}T${p.at || '00:00'}`);
        const end = new Date(+start + 60 * 60000);
        return {
            ...e,
            start: start.toISOString(),
            end: end.toISOString(),
            allDay: false,
            display: p.converted || p.hidden ? 'none' : 'auto',
            extendedProps: { ...p, point: true, origAllDay: Boolean(e.allDay && !p.at) },
        };
    });
    const hasMidnightBusy = gridEvents.some((e) => e.extendedProps?.kind === 'busy' && !e.extendedProps.converted && !e.extendedProps.hidden && new Date(e.start).getHours() < 7);
    const minSlot = hasMidnightBusy ? '00:00:00' : (cfg.slots?.[0] ?? '07:00:00');
    const maxSlot = cfg.slots?.[1] ?? '19:00:00';
    const slotMin = (s) => +s.slice(0, 2) * 60 + +s.slice(3, 5);
    const from = slotMin(minSlot);
    const total = slotMin(maxSlot) - from;
    let latestDueByDay = new Map();

    const cal = new Calendar(gridEl, {
        plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
        initialView: VIEWS[root.dataset.mode] || 'timeGridWeek',
        initialDate: cfg.date,
        now: () => tasks().now, // the now line follows the store's clock
        nowIndicator: true,
        nowIndicatorContent: (arg) => (arg.isAxis ? { html: `<span class="now-flag">NOW ${hhmm(arg.date)}</span>` } : true),
        headerToolbar: false,
        dayHeaderContent: dayHeader,
        views: {
            timeGridDay: { dayHeaders: true, titleFormat: { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' } },
            timeGridWeek: { dayHeaders: true },
            dayGridMonth: { dayMaxEvents: false, fixedWeekCount: true, dayCellContent: dayCell },
        },
        allDaySlot: false,
        firstDay: 1,
        businessHours: Object.entries(cfg.hours)
            .filter(([, h]) => h)
            .map(([d, h]) => ({ daysOfWeek: [+d], startTime: h[0], endTime: h[1] })),
        slotMinTime: minSlot,
        scrollTime: scrollTo(cfg),
        slotMaxTime: maxSlot,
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
        events: gridEvents,
        eventClassNames: (arg) => {
            const p = arg.event.extendedProps;
            if (p.kind === 'planned') return ['is-block', 'is-planned', `route-${p.route || 3}`, ...(p.over ? ['is-over'] : [])];
            if (p.kind === 'lunch') return ['is-lunch'];
            const c = [p.kind === 'busy' ? 'is-busy' : 'is-block', `route-${p.route || 4}`];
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
            } else if (p.kind === 'planned') {
                window.dispatchEvent(new CustomEvent('block-click', { detail: { taskId: p.taskId, missed: false } }));
            } else {
                const when = `${tasks().fmtWhen(e.start)} to ${hhmm(e.end)}`;
                window.dispatchEvent(new CustomEvent('block-click', { detail: { taskId: p.taskId, missed: Boolean(p.missed), title: e.title, code: p.code, route: p.route, when } }));
            }
        },
        // Click on an empty slot of the time grid: turn the hovered .slot-ghost placeholder in-place into a title input (SP style)
        dateClick: (info) => {
            if (info.allDay || !info.view.type.startsWith('timeGrid')) return;
            openGhostEdit(info.date, info.jsEvent);
        },
        eventDrop: (info) => {
            const p = info.event.extendedProps;
            if (p.kind === 'planned') {
                const t = tasks().get(p.taskId);
                const start = info.event.start;
                info.revert();
                if (!t) return;
                if (cal.view.type === 'dayGridMonth') {
                    const day = dayKey(start);
                    const d = tasks().dueDate(t.due);
                    if (d && d > now() && new Date(day + 'T00:00') >= d) return toast({ kind: 'error', text: `Plan “${t.title}” before its due date (${tasks().fmtDue(t.due)})` });
                    t.planned = day;
                    return tasks().touch(t);
                }
                const end = new Date(+start + (t.estimate || 60) * 60000);
                if (lateFor(t.id, end)) return tooLate(t);
                const row = listEl?.querySelector(`[data-task="${t.id}"]`);
                cal.addEvent({ title: t.title, start, end, extendedProps: { kind: 'block', code: row ? row.dataset.chip : '', route: p.route, taskId: t.id } });
                return toast(`Scheduled “${t.title}” ${tasks().fmtWhen(start)}`);
            }
        },
        // A drop from the Unscheduled list fires eventReceive. Dropped on a Month day cell it sets t.planned.
        eventReceive: (info) => {
            if (info.event.allDay || cal.view.type === 'dayGridMonth') {
                const t = tasks().get(info.event.extendedProps.taskId);
                const day = dayKey(info.event.start);
                info.event.remove();
                if (!t) return;
                const d = tasks().dueDate(t.due);
                if (d && d > now() && new Date(day + 'T00:00') >= d) {
                    return toast({ kind: 'error', text: `Plan “${t.title}” before its due date (${tasks().fmtDue(t.due)})` });
                }
                t.planned = day;
                tasks().touch(t);
                return toast(`Planned “${t.title}” for ${tasks().fmtDue(day)}`);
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
                // Undo (US32) recreates the same row, so the block comes back with its id
                const back = info.event.toPlainObject({ collapseExtendedProps: true });
                sync.remove(info.event, () => ((quiet = true), cal.addEvent(back), (quiet = false)));
            }
            refresh();
        },
        datesSet: (info) => {
            const today = info.view.type === 'timeGridDay' && dayKey(info.view.currentStart) === dayKey(tasks().now);
            root.querySelectorAll('[data-range-title]').forEach((n) => (n.textContent = (today ? 'Today · ' : '') + info.view.title));
            syncViewButtons();
            syncWorkLines();
            setTimeout(refresh, 0);
        },
    });
    cal.render();
    if (typeof ResizeObserver !== 'undefined') new ResizeObserver(() => (cal.updateSize(), syncWorkLines())).observe(gridEl);
    gridEl.addEventListener('click', (ev) => {
        const link = ev.target.closest('[data-goto-day]');
        if (!link) return;
        ev.stopPropagation();
        cal.gotoDate(link.dataset.gotoDay);
        switchView('day');
    });

    // Single full-width Work Start and Work End lines across .fc-timegrid-body (SP style: one horizontal line, one label on the left)
    function syncWorkLines() {
        gridEl.querySelectorAll('.work-boundary-line').forEach((n) => n.remove());
        if (!cal.view.type.startsWith('timeGrid')) return;
        const body = gridEl.querySelector('.fc-timegrid-body');
        if (!body) return;
        const pair = Object.values(cfg.hours || {}).find(Boolean);
        if (!pair) return;
        for (const [label, hh] of [['Start', pair[0]], ['End', pair[1]]]) {
            const mins = slotMin(hh);
            if (mins <= from || mins >= from + total) continue;
            const line = document.createElement('div');
            line.className = 'work-boundary-line';
            line.style.top = `${((mins - from) / total) * 100}%`;
            line.innerHTML = `<span class="work-boundary-label">${label}</span>`;
            body.append(line);
        }
    }
    syncWorkLines();

    // Đợt 11 (SP): the hours of today already gone are dimmed; refresh() moves the edge every minute
    function syncPast() {
        const frame = gridEl.querySelector(`.fc-timegrid-col[data-date="${dayKey(now())}"] .fc-timegrid-col-frame`);
        gridEl.querySelectorAll('.past-shade').forEach((n) => n.parentElement !== frame && n.remove());
        if (!frame || !cal.view.type.startsWith('timeGrid')) return;
        const at = now().getHours() * 60 + now().getMinutes();
        const shade = frame.querySelector('.past-shade') || frame.appendChild(Object.assign(document.createElement('div'), { className: 'past-shade' }));
        shade.style.height = `${Math.max(0, Math.min(100, ((at - from) / total) * 100))}%`;
    }

    // Hover & in-place create on an empty slot of a day column (SP create-task-placeholder style)
    const ghost = Object.assign(document.createElement('div'), { className: 'slot-ghost', hidden: true });
    root.append(ghost);
    let ghostEditing = false;
    let ghostStart = null;
    const findDayCol = (x, y) => {
        const scroller = gridEl.querySelector('.fc-timegrid-body')?.parentElement;
        if (scroller) {
            const sr = scroller.getBoundingClientRect();
            if (y < sr.top || y > sr.bottom || x < sr.left || x > sr.right) return null;
        }
        for (const col of gridEl.querySelectorAll('.fc-timegrid-col[data-date]')) {
            const r = col.getBoundingClientRect();
            if (x >= r.left && x <= r.right && y >= r.top && y <= r.bottom) return { col, r };
        }
        return null;
    };
    const placeGhost = (col, r, start) => {
        const at = start.getHours() * 60 + start.getMinutes();
        const top = r.top + ((at - from) / total) * r.height;
        Object.assign(ghost.style, {
            left: `${r.left + 2}px`,
            width: `${r.width - 4}px`,
            top: `${top}px`,
            height: `${Math.max(28, Math.min((60 / total) * r.height, r.bottom - top))}px`,
        });
    };
    const closeGhostEdit = () => {
        if (!ghostEditing) return;
        ghostEditing = false;
        ghostStart = null;
        ghost.classList.remove('is-editing');
        ghost.hidden = true;
    };
    const openGhostEdit = (date, jsEvent) => {
        const hit = jsEvent ? findDayCol(jsEvent.clientX, jsEvent.clientY) : null;
        const col = hit?.col || gridEl.querySelector(`.fc-timegrid-col[data-date="${dayKey(date)}"]`);
        if (!col) return;
        placeGhost(col, hit?.r || col.getBoundingClientRect(), date);
        ghostEditing = true;
        ghostStart = date;
        ghost.hidden = false;
        ghost.classList.add('is-editing');
        ghost.innerHTML = `<span class="slot-ghost-time num">⏰ ${clock(date)}</span><input type="text" class="slot-ghost-input" placeholder="Task title, then Enter" aria-label="Task title">`;
        const inp = ghost.querySelector('input');
        inp.focus();
        inp.addEventListener('keydown', async (e) => {
            if (e.key === 'Escape') {
                e.stopPropagation();
                closeGhostEdit();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const title = inp.value.trim();
                const at = ghostStart;
                closeGhostEdit();
                if (title && at) await pl.grid.quickCreate(title, at);
            }
        });
        inp.addEventListener('blur', () => setTimeout(closeGhostEdit, 120));
    };
    gridEl.addEventListener('mousemove', (ev) => {
        if (ghostEditing) return;
        if (!cal.view.type.startsWith('timeGrid') || ev.buttons > 0 || ev.target.closest('.fc-event, .fc-ev')) {
            ghost.hidden = true;
            return;
        }
        const hit = findDayCol(ev.clientX, ev.clientY);
        if (!hit) {
            ghost.hidden = true;
            return;
        }
        const { col, r } = hit;
        const at = from + Math.floor((((ev.clientY - r.top) / r.height) * total) / 15) * 15;
        const start = new Date(`${col.dataset.date}T${pad(Math.floor(at / 60))}:${pad(at % 60)}`);
        placeGhost(col, r, start);
        ghost.hidden = false;
        ghost.innerHTML = `<span class="slot-ghost-time num">⏰ ${clock(start)}</span><span class="slot-ghost-label">+ click to create task</span>`;
    });
    gridEl.addEventListener('mouseleave', () => { if (!ghostEditing) ghost.hidden = true; });

    // Ngăn Schedule ngày trên thanh trên (Đợt 8): kéo việc từ view của trang ngoài (List, Board, Calendar...) thả vào giờ
    // trên lưới trong iframe; trang ngoài gắn id việc vào dataTransfer (modules/day-panel.js). Chỉ trong iframe.
    if (window.parent !== window) {
        const DND = 'application/x-kairo-task';
        const slotAt = (ev) => {
            const hit = findDayCol(ev.clientX, ev.clientY);
            if (!hit) return null;
            const at = from + Math.floor((((ev.clientY - hit.r.top) / hit.r.height) * total) / 15) * 15;
            return { ...hit, start: new Date(`${hit.col.dataset.date}T${pad(Math.floor(at / 60))}:${pad(at % 60)}`) };
        };
        gridEl.addEventListener('dragover', (ev) => {
            if (!ev.dataTransfer.types.includes(DND)) return;
            const s = slotAt(ev);
            if (!s) return void (ghost.hidden = true);
            ev.preventDefault();
            ev.dataTransfer.dropEffect = 'move';
            placeGhost(s.col, s.r, s.start);
            ghost.hidden = false;
            ghost.innerHTML = `<span class="slot-ghost-time num">⏰ ${clock(s.start)}</span><span class="slot-ghost-label">Drop to schedule</span>`;
        });
        gridEl.addEventListener('dragleave', (ev) => { if (!gridEl.contains(ev.relatedTarget)) ghost.hidden = true; });
        gridEl.addEventListener('drop', (ev) => {
            const id = Number(ev.dataTransfer.getData(DND));
            const s = slotAt(ev);
            ghost.hidden = true;
            if (!id || !s) return;
            ev.preventDefault();
            pl.grid.place(id, s.start);
        });
    }
    gridEl.addEventListener('scroll', () => { closeGhostEdit(); ghost.hidden = true; }, true);

    // Tasks planned for a day (without a fixed block that day) flow onto the time grid starting from Work Start (like SP create-schedule-days.ts)
    let dueChips = [];
    const dueSource = cal.addEventSource({ id: 'due', events: (_, ok) => ok(dueChips) });
    // Đợt 21: khối nghỉ trưa của các ngày làm việc đang hiện (Day, Week; tháng không vẽ)
    cal.addEventSource({
        id: 'lunch',
        events: (info, ok) =>
            ok(
                cal.view.type === 'dayGridMonth'
                    ? []
                    : lunchTimes({ from: +info.start, days: Math.round((info.end - info.start) / 864e5), lunch: cfg.lunch, hours: cfg.hours }).map((x) => ({
                          start: x.start, end: x.end, display: 'background', title: 'Lunch Break', extendedProps: { kind: 'lunch' },
                      })),
            ),
    });
    const buildDue = () => {
        const s = tasks();
        const blockDays = new Set(s.blocks.map((b) => `${b.task} ${dayKey(new Date(b.start))}`));
        const byDay = new Map();
        for (const t of s.items) {
            if (t.assignee === s.me && t.status !== 'done' && !t.pending && !t.inbox && t.planned && !blockDays.has(`${t.id} ${t.planned}`)) {
                byDay.set(t.planned, [...(byDay.get(t.planned) || []), t]);
            }
        }
        const fixed = cal.getEvents().filter((e) => !e.allDay && e.extendedProps.kind !== 'planned' && e.display !== 'none' && e.display !== 'background' && !e.extendedProps.hidden);
        const today = dayKey(now());
        const chips = [];
        for (const [day, list] of byDay.entries()) {
            const dow = new Date(day + 'T00:00').getDay();
            const wh = cfg.hours?.[dow] || Object.values(cfg.hours || {}).find(Boolean) || ['08:00', '17:00'];
            let cur = +new Date(`${day}T${wh[0]}`);
            const workEnd = +new Date(`${day}T${wh[1]}`);
            if (day === today) cur = Math.max(cur, Math.ceil(+now() / 900000) * 900000);
            const dayTaken = [...fixed.filter((e) => dayKey(e.start) === day && !e.extendedProps.point), ...lunchTimes({ from: +new Date(day + 'T00:00'), days: 1, lunch: cfg.lunch, hours: cfg.hours })]
                .map((e) => [+e.start, +e.end])
                .sort((a, b) => a[0] - b[0]);
            for (const t of list) {
                const dur = (t.estimate || 60) * 60000;
                for (const [ts, te] of dayTaken) {
                    if (cur + dur > ts && cur < te) cur = te;
                }
                const start = new Date(cur);
                const end = new Date(cur + dur);
                cur = +end;
                chips.push({
                    id: 'pl' + t.id,
                    title: t.title,
                    start: start.toISOString(),
                    end: end.toISOString(),
                    allDay: false,
                    editable: true,
                    durationEditable: false,
                    // over: flowed past Work end (Đợt 11, SP): a red line under it and a "!"
                    extendedProps: { kind: 'planned', taskId: t.id, over: +end > workEnd, code: t.project ? s.pname(t.project).slice(0, 3).toUpperCase() : '', route: s.route(t.project) },
                });
            }
        }
        dueChips = chips;
        dueSource.refetch();
    };

    function viewName() {
        return NAMES[cal.view.type] || 'week';
    }

    function isAtCurrentPeriod() {
        const endOfToday = new Date(now());
        endOfToday.setHours(23, 59, 59, 999);
        return cal.view.currentStart <= endOfToday;
    }

    function syncViewButtons() {
        const v = viewName();
        root.dataset.mode = v;
        tasks().splitPanel = true;
        root.querySelectorAll('[data-view]').forEach((b) => {
            const on = b.dataset.view === v;
            b.setAttribute('aria-pressed', String(on));
            b.classList.toggle('bg-hover', on);
            b.classList.toggle('font-semibold', on);
            b.classList.toggle('text-fg-2', !on);
        });
        const lockBack = isAtCurrentPeriod();
        root.querySelectorAll('[data-nav="prev"], [data-nav="today"]').forEach((b) => {
            b.disabled = lockBack;
            b.setAttribute('aria-disabled', String(lockBack));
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
        syncPast();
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

        // Planned and Available per day as on the Planner board (BR26, dayLoad): estimates of tasks planned for the day
        // without a block + the blocks; working hours minus busy calendar time that is not hidden
        const loadOf = (d) => dayLoad({ day: typeof d === 'string' ? new Date(d + 'T00:00') : d, items: tasks().items, blocks: tasks().blocks, busy: pl.busy, hours: cfg.hours, me: tasks().me, lunch: cfg.lunch });
        // Totals over the range being shown
        let planned = 0;
        let available = 0;
        for (let d = new Date(cal.view.currentStart); d < cal.view.currentEnd; d.setDate(d.getDate() + 1)) {
            const l = loadOf(d);
            planned += l.planned;
            available += l.available;
        }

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

        const dueByDay = new Map();
        tasks().items
            .filter((t) => t.assignee === tasks().me && t.status !== 'done' && !t.pending && !t.inbox && t.due)
            .forEach((t) => {
                const k = t.due.slice(0, 10);
                dueByDay.set(k, [...(dueByDay.get(k) || []), t]);
            });
        latestDueByDay = dueByDay;
        root.querySelectorAll('[data-due-d]').forEach((n) => {
            const list = dueByDay.get(n.dataset.dueD) || [];
            n.hidden = list.length === 0;
            if (!list.length) return;
            const overdue = list.some((t) => tasks().isOverdue(t));
            // A round ⚑ with no count, in every view (SP); the list is in its tooltip and popover
            if (overdue) n.dataset.late = 'true';
            else delete n.dataset.late;
            n.innerHTML = ICON_FLAG;
            n.title = list.map((t) => `Due: ${t.title}${t.due.length > 10 ? ' (' + t.due.slice(11) + ')' : ''}`).join('\n');
        });
        const overByDay = new Map();
        for (const c of dueChips) if (c.extendedProps.over) overByDay.set(c.start.slice(0, 10), (overByDay.get(c.start.slice(0, 10)) || 0) + 1);
        root.querySelectorAll('[data-over-d]').forEach((n) => {
            const k = overByDay.get(n.dataset.overD) || 0;
            n.hidden = !k;
            n.textContent = `! ${k}`;
            n.title = `${k} planned ${k === 1 ? 'task runs' : 'tasks run'} past Work end`;
        });
        syncQueue(byTask);
        guard = false;
    }

    // Floating popover when hovering or clicking the ⚑ deadline-badge on any day header / Month cell
    let dueHideTimer = null;
    const duePop = Object.assign(document.createElement('div'), { className: 'due-popover', hidden: true });
    root.append(duePop);
    const showDuePop = (btn) => {
        clearTimeout(dueHideTimer);
        const day = btn.dataset.dueD;
        const list = latestDueByDay.get(day) || [];
        if (!list.length) return;
        const s = tasks();
        duePop.innerHTML =
            `<div class="mb-1.5 flex items-center justify-between px-1 text-[11px] font-semibold uppercase tracking-wider text-fg-3"><span>Due ${esc(s.fmtDue(day))}</span><span class="num">${list.length}</span></div>` +
            `<ul class="space-y-1">` +
            list
                .map(
                    (t) =>
                        `<li><button type="button" data-open-due-task="${t.id}" class="flex w-full items-center justify-between gap-2 rounded-md px-2 py-1.5 text-left text-[12.5px] hover:bg-hover"><span class="truncate font-medium text-fg">${esc(t.title)}</span><span class="num shrink-0 text-[11px] ${s.isOverdue(t) ? 'text-danger font-semibold' : 'text-fg-3'}">${esc(t.due.length > 10 ? t.due.slice(11) : 'All day')}</span></button></li>`,
                )
                .join('') +
            `</ul>`;
        duePop.hidden = false;
        const r = btn.getBoundingClientRect();
        const left = Math.max(8, Math.min(r.left, innerWidth - 268));
        const top = r.bottom + 6;
        duePop.style.left = `${left}px`;
        duePop.style.top = `${top}px`;
    };
    const hideDuePop = () => {
        dueHideTimer = setTimeout(() => (duePop.hidden = true), 160);
    };
    gridEl.addEventListener('mouseover', (e) => {
        const btn = e.target.closest('[data-due-d]');
        if (btn && !btn.hidden) showDuePop(btn);
    });
    gridEl.addEventListener('mouseout', (e) => {
        if (e.target.closest('[data-due-d]')) hideDuePop();
    });
    gridEl.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-due-d]');
        if (btn && !btn.hidden) {
            e.stopPropagation();
            showDuePop(btn);
        }
    });
    duePop.addEventListener('mouseenter', () => clearTimeout(dueHideTimer));
    duePop.addEventListener('mouseleave', hideDuePop);
    duePop.addEventListener('click', (e) => {
        const b = e.target.closest('[data-open-due-task]');
        if (!b) return;
        duePop.hidden = true;
        const shell = window.Alpine.$data(document.body);
        if (shell) shell.panel = Number(b.dataset.openDueTask);
    });

    // Sort the Unscheduled rows: tasks that still need a slot or day plan (missed first, then by the Sort: nearest due date
    // by default, title or project). Completed tasks and already-planned tasks are hidden.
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
            // A day plan from today on counts as planned too (2026-11-07)
            const day = !p.ahead && t?.planned >= today ? t.planned : '';
            p.at = p.ahead ? +p.ahead.start : day ? +new Date(day + 'T00:00') : 0;
            plan.set(row, p);
            row.hidden = !t || t.status === 'done' || !keep(t) || Boolean(p.at);
            row.dataset.missed = p.missed && !day ? '1' : '';
            row.querySelector('[data-missed-badge]').hidden = !row.dataset.missed;
            row.querySelector('[data-next]').textContent = '';
        });
        const dueMs = (row) => {
            const t = s.get(Number(row.dataset.task));
            const d = t && s.dueDate(t.due);
            return d ? +d : Infinity;
        };
        const key = {
            alpha: (row) => row.dataset.title.toLowerCase(),
            project: (row) => (row.dataset.code ? s.pname(row.dataset.code).toLowerCase() : '~'), // My tasks last
        }[sort];
        const cmp = (x, y) => (x > y) - (x < y);
        const queue = rows
            .filter((r) => !r.hidden)
            .sort((a, b) => (b.dataset.missed === '1') - (a.dataset.missed === '1') || (key ? cmp(key(a), key(b)) : 0) || cmp(dueMs(a), dueMs(b)));
        queueEl.append(...queue);
        if (plannedEl) plannedEl.innerHTML = '';

        const stuck = queue.filter((r) => r.dataset.missed === '1').length;
        set('[data-queue-count]', (n) => (n.textContent = queue.length));
        set('[data-queue-empty]', (n) => {
            n.hidden = queue.length > 0;
            n.textContent = filter.projects.length + filter.calendars.length ? 'No task here matches the filter.' : 'Everything open has a plan.';
        });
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
        const from = Math.max(+now(), shown);
        // Đợt 21: cắt quanh vật cản như SP (lịch bận, khối khác, giờ nghỉ trưa)
        const slots = fillSlots({ dur, from, until, hours: cfg.hours, taken: [...cal.getEvents().filter(busyTime), ...lunchTimes({ from, lunch: cfg.lunch, hours: cfg.hours })] });
        if (!slots) toast(until < +now() + 14 * 864e5 ? `No free slot before the due date for “${title}”` : `No free slot in the next two weeks for “${title}”`);
        return slots;
    }

    // Non-drag way to schedule: new blocks for a waiting task (one, or several around what is in the way). Returns the
    // first start, or null when there is no room.
    function schedule(row) {
        const slots = nextSlot(lenOf(row), row.dataset.title, Number(row.dataset.task));
        for (const s of slots || []) {
            cal.addEvent({ title: row.dataset.title, start: s.start, end: s.end, extendedProps: { kind: 'block', code: row.dataset.chip, route: Number(row.dataset.route), taskId: Number(row.dataset.task) } });
        }
        return slots ? slots[0].start : null;
    }

    // Reschedule a missed task: its missed block moves to the first free slot from now, same length (no copy is left
    // behind, so the day's "planned" hours are not counted twice).
    function reschedule(id) {
        const miss = cal.getEvents().find((e) => e.extendedProps.taskId === id && e.extendedProps.missed);
        if (!miss) return null;
        const slots = nextSlot(minutesBetween(miss.start, miss.end), miss.title, id);
        if (!slots) return null;
        // Đợt 21: khối lỡ dời tới đoạn đầu; phần còn lại thành khối mới của cùng việc
        miss.setDates(slots[0].start, slots[0].end);
        for (const s of slots.slice(1)) cal.addEvent({ title: miss.title, start: s.start, end: s.end, extendedProps: { kind: 'block', code: miss.extendedProps.code, route: miss.extendedProps.route, taskId: id } });
        return slots[0].start;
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
        quiet = true; // the server does the same when the task is completed (TaskService, BR28)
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

    // Hidden calendar events leave the grid unless "Show hidden" is on; converted events leave the grid (and join the ⚑ due badge)
    window.Alpine.effect(() => {
        const show = pl.showHidden;
        for (const b of pl.busy) {
            const e = cal.getEventById(b.id);
            if (!e) continue;
            const display = (b.hidden && !show) || b.converted ? 'none' : 'auto';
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
        // Một việc có sẵn thả vào giờ (ngăn Schedule ngày): khối sắp tới của việc thì dời tới đó, chưa có thì thêm khối mới.
        // Việc chưa có trong store (vừa tạo ở trang ngoài) thì lấy từ máy chủ; chỉ việc mình phụ trách, còn mở, không phải mốc.
        async place(id, start) {
            let t = tasks().get(id);
            if (!t && window.taskSync) {
                try {
                    window.taskSync.adopt(await (await fetch(`/tasks/${id}`, { headers: { Accept: 'application/json' } })).json());
                } catch {}
                t = tasks().get(id);
            }
            if (!t || t.assignee !== tasks().me || t.pending || t.inbox) return toast({ kind: 'error', text: 'Only tasks assigned to you can go on your schedule' });
            if (t.status === 'done' || t.milestone) return toast({ kind: 'error', text: `“${t.title}” is ${t.milestone ? 'a milestone' : 'done'}: nothing to schedule` });
            const end = new Date(+start + (t.estimate || 60) * 60000);
            if (lateFor(t.id, end)) return tooLate(t);
            const next = cal.getEvents().find((e) => e.extendedProps.kind === 'block' && e.extendedProps.taskId === t.id && e.end > now());
            if (next) next.setDates(start, end);
            else cal.addEvent({ title: t.title, start, end, extendedProps: { kind: 'block', code: '', route: tasks().route(t.project), taskId: t.id } });
            toast(`Scheduled “${t.title}” ${tasks().fmtWhen(start)}`);
        },
    };

    root.querySelectorAll('[data-view]').forEach((b) => b.addEventListener('click', () => switchView(b.dataset.view)));
    root.querySelectorAll('[data-nav]').forEach((b) =>
        b.addEventListener('click', () => {
            const a = b.dataset.nav;
            if (a === 'prev') {
                if (!isAtCurrentPeriod()) cal.prev();
            } else if (a === 'next') cal.next();
            else if (!isAtCurrentPeriod()) cal.today();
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
