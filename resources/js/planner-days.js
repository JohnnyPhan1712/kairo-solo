// Pure helpers of the Planner board (planner/partials/board, 2026-11-07): the day columns built from the tasks store,
// the time blocks and the calendar events. No Alpine, no FullCalendar, so planner-days.check.mjs runs them in Node.
import { planOf } from './common/utils.js';

const pad = (n) => String(n).padStart(2, '0');
export const dayKey = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const toMin = (s) => +s.slice(0, 2) * 60 + +s.slice(3, 5);
const span = (a, b) => Math.round((b - a) / 60000);
// The due moment of a store task: 'YYYY-MM-DD' (all day: end of that day) or 'YYYY-MM-DDTHH:MM'
export const dueAt = (due) => (due ? new Date(due.length > 10 ? due : due + 'T23:59:59') : null);

// "1h 15m", "45m", "2h"; '' for nothing
export const fmtMins = (m) => (m > 0 ? [Math.floor(m / 60) && `${Math.floor(m / 60)}h`, m % 60 && `${m % 60}m`].filter(Boolean).join(' ') : '');
// Giờ đã làm như Asana: phút luôn 2 chữ số ("1h 05m", "01m"); 0 → ''
export const fmtSpent = (m) => (m > 0 ? (m >= 60 ? `${Math.floor(m / 60)}h ` : '') + `${String(m % 60).padStart(2, '0')}m` : '');
// A length someone typed: "90", "45m", "2h", "1h 15m", "1h15", "01:30" (hh:mm, gợi ý của Add time) → minutes; '' → null; anything else → NaN
export const parseMins = (s) => {
    s = String(s ?? '').trim().toLowerCase();
    if (!s) return null;
    const hm = s.match(/^(\d+):([0-5]\d)$/);
    if (hm) return +hm[1] * 60 + +hm[2];
    const m = s.match(/^(?:(\d+)\s*h)?\s*(?:(\d+)\s*m?)?$/);
    return m && (m[1] || m[2]) ? (+m[1] || 0) * 60 + (+m[2] || 0) : NaN;
};
// "18:00": every time in Kairo is 24-hour (2026-12-02)
export const clock = (d) => d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });

/**
 * Planned and Available of one day (BR06.06, 2026-11-07), the same on the board and on the grid (planner.js):
 * - Planned: estimates of my open tasks planned for the day without a block that day, plus the day's blocks of open tasks, plus
 *   (2026-11-19, như SP) the calendar events with a length that day, not hidden and not made into a task yet (a task made
 *   from an event has its own block)
 * - Available: the working hours of the day less the lunch break, hours[2] (busy time no longer comes off it: it shows in Planned)
 */
export function dayLoad({ day, items, blocks = [], busy = [], hours = {}, me }) {
    const key = dayKey(day);
    const ids = new Set(items.filter((t) => t.status !== 'done').map((t) => t.id)); // 2026-11-28 (như SP): Planned là phần còn phải làm
    const bl = blocks.filter((b) => ids.has(b.task) && dayKey(new Date(b.start)) === key);
    const blocked = new Set(bl.map((b) => b.task));
    const planned =
        items.filter((t) => t.assignee === me && t.status !== 'done' && t.planned === key && !blocked.has(t.id)).reduce((n, t) => n + (t.estimate || 0), 0) +
        bl.reduce((n, b) => n + span(new Date(b.start), new Date(b.end)), 0) +
        busy.filter((e) => isBusy(e) && dayKey(new Date(e.start)) === key).reduce((n, e) => n + span(new Date(e.start), new Date(e.end)), 0);

    const h = hours[day.getDay()] || null;
    const len = ([a, b]) => toMin(b) - toMin(a);
    if (!h) return { planned, available: 0, off: true };
    return { planned, available: Math.max(0, len(h) - (h[2] ? len(h[2]) : 0)), off: false };
}
// A calendar event that takes time on the board: has a length, not hidden, not made into a task yet
const isBusy = (e) => !e.hidden && !e.point && !e.converted && e.end;

/**
 * The board: "From previous days" and one column per day from today. Each row is { key, kind: 'task' | 'block' | 'busy',
 * t (task), event (busy), id (block), at (time label), mins }.
 * - unplanned: my open tasks planned for that day without a block that day (their estimate counts in Planned), then the
 *   all-day calendar events of the day not made into a task yet (Đợt 11, like Super Productivity)
 * - timed: blocks of the day, then calendar events with a length (hidden ones only with showHidden), by start time
 * - due: my open tasks due that day
 *   and deadline-like calendar events with a time not made into a task yet (only to look at)
 * - name ('Today', 'Tomorrow', 'Wed'), date ('Nov 12') and count (rows of the day) for the column header
 * - planned, available: dayLoad
 * - late (red, BR06.04): a plan that ends after the task's due date, left after the due date moved earlier
 * - previous: my open tasks planned before today, or whose last block ended before today with nothing planned after (missed, BR06.07)
 */
export function buildDays({ items, blocks = [], busy = [], hours = {}, now, me, days = 7, showHidden = false }) {
    const today = dayKey(now);
    const byId = new Map(items.map((t) => [t.id, t]));
    // 2026-11-28 (như SP): việc đã xong ở lại đúng ngày (gạch ngang, không kéo), chỉ From previous days bỏ qua
    const mineAll = items.filter((t) => t.assignee === me);
    const mine = mineAll.filter((t) => t.status !== 'done');
    const bl = blocks.map((b) => ({ ...b, start: new Date(b.start), end: new Date(b.end) })).filter((b) => byId.has(b.task));
    const byTask = new Map();
    for (const b of bl) byTask.set(b.task, [...(byTask.get(b.task) || []), b]);
    const shown = busy.filter((e) => !e.hidden || showHidden);
    const sum = (rows) => rows.reduce((n, r) => n + (r.mins || 0), 0);

    const out = [];
    for (let i = 0; i < days; i++) {
        const d = new Date(now.getFullYear(), now.getMonth(), now.getDate() + i);
        const key = dayKey(d);
        const pointsOfDay = shown.filter((e) => e.point && !e.converted && dayKey(e.start) === key);
        const unplanned = [
            ...mineAll
                .filter((t) => t.planned === key && !(byTask.get(t.id) || []).some((b) => dayKey(b.start) === key))
                .map((t) => ({ key: 'p' + t.id, kind: 'task', t, at: '', mins: t.estimate || 0, late: t.status !== 'done' && !!t.due && new Date(key + 'T00:00') >= dueAt(t.due) })),
            ...pointsOfDay.filter((e) => !e.at).map((e) => ({ key: 'e' + e.id, kind: 'busy', event: e, at: '', mins: null })),
        ];
        const timed = [
            ...bl.filter((b) => dayKey(b.start) === key).map((b) => ({ key: 'b' + (b.id || b.task + '-' + +b.start), kind: 'block', id: b.id, t: byId.get(b.task), start: b.start, mins: span(b.start, b.end), late: byId.get(b.task).status !== 'done' && !!byId.get(b.task).due && b.end > dueAt(byId.get(b.task).due) })),
            ...shown.filter((e) => !e.point && !e.converted && e.end && dayKey(e.start) === key).map((e) => ({ key: 'e' + e.id, kind: 'busy', event: e, start: e.start, mins: span(e.start, e.end) })),
        ]
            .sort((a, b) => a.start - b.start)
            .map((r) => ({ ...r, at: clock(r.start) }));
        const due = [
            ...mineAll.filter((t) => t.due && t.due.slice(0, 10) === key).map((t) => ({ key: 'd' + t.id, kind: 'task', t, time: t.due.slice(11) })),
            // an Inbox item whose calendar event is hidden leaves the board with it
            ...pointsOfDay.filter((e) => e.at).map((e) => ({ key: 'e' + e.id, kind: 'busy', event: e, time: e.at })),
        ]
            .sort((a, b) => (a.time || '24').localeCompare(b.time || '24'))
            .map((r) => ({ ...r, at: r.time ? clock(new Date(`${key}T${r.time}`)) : 'All day', mins: null }));
        const name = i === 0 ? 'Today' : i === 1 ? 'Tomorrow' : WEEKDAYS[d.getDay()];
        const count = unplanned.length + timed.length + due.length;
        out.push({ key, today: i === 0, label: `${WEEKDAYS[d.getDay()]} ${d.getMonth() + 1}/${d.getDate()}`, name, date: `${MONTHS[d.getMonth()]} ${d.getDate()}`, count, ...dayLoad({ day: d, items, blocks, busy, hours, me }), unplanned, timed, due });
    }

    const previous = [];
    for (const t of mine) {
        if (t.planned && t.planned >= today) continue;
        const { ahead, missed } = planOf(byTask.get(t.id) || [], now);
        // khối lỡ của hôm nay đã nằm ở cột Today: không lặp ở đây (Đợt 17)
        if (ahead || !(missed || t.planned) || (missed && dayKey(missed.start) >= today && !t.planned)) continue;
        previous.push({ key: 'o' + t.id, kind: 'task', t, at: '', missed: !!missed, mins: missed ? span(missed.start, missed.end) : t.estimate || 0 });
    }
    return { today, previous: { total: sum(previous), items: previous }, days: out };
}
