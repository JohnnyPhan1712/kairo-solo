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
// A length someone typed: "90", "45m", "2h", "1h 15m", "1h15" → minutes; '' → null; anything else → NaN
export const parseMins = (s) => {
    s = String(s ?? '').trim().toLowerCase();
    if (!s) return null;
    const m = s.match(/^(?:(\d+)\s*h)?\s*(?:(\d+)\s*m?)?$/);
    return m && (m[1] || m[2]) ? (+m[1] || 0) * 60 + (+m[2] || 0) : NaN;
};
// "6:00 PM", the time style of the board (Super Productivity's)
export const clock = (d) => d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });

/**
 * Planned and Available of one day (BR26, 2026-11-07), the same on the board and on the grid (planner.js):
 * - Planned: estimates of my open tasks planned for the day without a block that day, plus the day's blocks
 * - Available: working hours of the day minus the busy time inside them (calendar events with a length, not hidden)
 */
export function dayLoad({ day, items, blocks = [], busy = [], hours = {}, me, lunch = null }) {
    const key = dayKey(day);
    const ids = new Set(items.map((t) => t.id));
    const bl = blocks.filter((b) => ids.has(b.task) && dayKey(new Date(b.start)) === key);
    const blocked = new Set(bl.map((b) => b.task));
    const planned =
        items.filter((t) => t.assignee === me && t.status !== 'done' && !t.pending && t.planned === key && !blocked.has(t.id)).reduce((n, t) => n + (t.estimate || 0), 0) +
        bl.reduce((n, b) => n + span(new Date(b.start), new Date(b.end)), 0);

    const h = hours[day.getDay()] || null;
    if (!h) return { planned, available: 0, off: true };
    const open = new Date(day).setHours(0, toMin(h[0]), 0, 0);
    const close = new Date(day).setHours(0, toMin(h[1]), 0, 0);
    const cuts = [...busy.filter((e) => !e.hidden && !e.point && e.end), ...lunchTimes({ from: open, days: 1, lunch, hours })]
        .map((e) => [Math.max(+e.start, open), Math.min(+e.end, close)])
        .filter(([a, b]) => b > a)
        .sort((x, y) => x[0] - y[0]);
    let taken = 0;
    let upTo = open;
    for (const [a, b] of cuts) {
        if (b > upTo) (taken += b - Math.max(a, upTo)), (upTo = b);
    }
    return { planned, available: Math.max(0, span(open, close - taken)), off: false };
}

/**
 * Đợt 21 (giờ nghỉ trưa như SP): khung nghỉ trưa ['HH:MM', 'HH:MM'] của mỗi ngày làm việc trong `days` ngày từ ngày của
 * `from` (ms), dạng { start, end }; không bật (null) hoặc ngày nghỉ thì không có.
 */
export function lunchTimes({ from, days = 15, lunch = null, hours = {} }) {
    if (!lunch) return [];
    const out = [];
    for (let i = 0; i < days; i++) {
        const d = new Date(from);
        d.setDate(d.getDate() + i);
        if (!hours[d.getDay()]) continue;
        out.push({ start: new Date(new Date(d).setHours(0, toMin(lunch[0]), 0, 0)), end: new Date(new Date(d).setHours(0, toMin(lunch[1]), 0, 0)) });
    }
    return out;
}

/**
 * Đợt 21 (như SP): xếp `dur` phút vào các khoảng trống liên tiếp từ `from`, trong giờ làm việc, tránh `taken`, kết thúc
 * trước `until` (hạn); mỗi đoạn ít nhất `min` phút (trừ đoạn cuối khi phần còn lại ngắn hơn). Trả mảng { start, end }
 * (một phần tử khi vừa nguyên khối), null khi không đủ chỗ trong hai tuần.
 * ponytail: quét từng bước 15 phút, đủ cho vài chục sự kiện trong hai tuần.
 */
export function fillSlots({ dur, from, until = Infinity, hours = {}, taken = [], min = 30 }) {
    const STEP = 900000;
    const out = [];
    let left = dur * 60000;
    let run = null; // [start, end] của khoảng trống đang gom
    const close = () => {
        if (!run) return;
        const len = Math.min(run[1] - run[0], left);
        if (len >= Math.min(min * 60000, left)) {
            out.push({ start: new Date(run[0]), end: new Date(run[0] + len) });
            left -= len;
        }
        run = null;
    };
    for (let t = Math.ceil(from / STEP) * STEP, i = 0; left > 0 && i < 14 * 96; i++, t += STEP) {
        const h = hours[new Date(t).getDay()];
        const free = t + STEP <= until && h && t >= new Date(t).setHours(0, toMin(h[0]), 0, 0) && t + STEP <= new Date(t).setHours(0, toMin(h[1]), 0, 0) && !taken.some((o) => +o.start < t + STEP && +o.end > t);
        if (!free) close();
        else if (run) run[1] = t + STEP;
        else run = [t, t + STEP];
        if (run && run[1] - run[0] >= left) close();
    }
    close();
    return left > 0 ? null : out;
}

/**
 * The board: "From previous days" and one column per day from today. Each row is { key, kind: 'task' | 'block' | 'busy',
 * t (task), event (busy), id (block), at (time label), mins }.
 * - unplanned: my open tasks planned for that day without a block that day (their estimate counts in Planned), then the
 *   all-day calendar events of the day not made into a task yet (Đợt 11, like Super Productivity)
 * - timed: blocks of the day, then calendar events with a length (hidden ones only with showHidden), by start time
 * - due: my open tasks due that day, my Inbox items due that day (kind 'inbox', only to look at and Convert, chốt Q1)
 *   and deadline-like calendar events with a time not made into a task yet (only to look at)
 * - name ('Today', 'Tomorrow', 'Wed'), date ('Nov 12') and count (rows of the day) for the column header
 * - planned, available: dayLoad
 * - late (red, BR25): a plan that ends after the task's due date, left after the due date moved earlier
 * - previous: my open tasks planned before today, or whose last block ended before today with nothing planned after (missed, BR27)
 */
export function buildDays({ items, inbox = [], blocks = [], busy = [], hours = {}, now, me, days = 7, showHidden = false }) {
    const today = dayKey(now);
    const byId = new Map(items.map((t) => [t.id, t]));
    const mine = items.filter((t) => t.assignee === me && t.status !== 'done' && !t.pending);
    const bl = blocks.map((b) => ({ ...b, start: new Date(b.start), end: new Date(b.end) })).filter((b) => byId.has(b.task));
    const byTask = new Map();
    for (const b of bl) byTask.set(b.task, [...(byTask.get(b.task) || []), b]);
    const shown = busy.filter((e) => !e.hidden || showHidden);
    const sum = (rows) => rows.reduce((n, r) => n + (r.mins || 0), 0);

    const out = [];
    for (let i = 0; i < days; i++) {
        const d = new Date(now.getFullYear(), now.getMonth(), now.getDate() + i);
        const key = dayKey(d);
        const pointsOfDay = shown.filter((e) => e.point && !e.converted && !e.inboxTask && dayKey(e.start) === key);
        const unplanned = [
            ...mine
                .filter((t) => t.planned === key && !(byTask.get(t.id) || []).some((b) => dayKey(b.start) === key))
                .map((t) => ({ key: 'p' + t.id, kind: 'task', t, at: '', mins: t.estimate || 0, late: !!t.due && new Date(key + 'T00:00') >= dueAt(t.due) })),
            ...pointsOfDay.filter((e) => !e.at).map((e) => ({ key: 'e' + e.id, kind: 'busy', event: e, at: '', mins: null })),
        ];
        const timed = [
            ...bl.filter((b) => dayKey(b.start) === key).map((b) => ({ key: 'b' + (b.id || b.task + '-' + +b.start), kind: 'block', id: b.id, t: byId.get(b.task), start: b.start, mins: span(b.start, b.end), late: !!byId.get(b.task).due && b.end > dueAt(byId.get(b.task).due) })),
            ...shown.filter((e) => !e.point && e.end && dayKey(e.start) === key).map((e) => ({ key: 'e' + e.id, kind: 'busy', event: e, start: e.start, mins: span(e.start, e.end) })),
        ]
            .sort((a, b) => a.start - b.start)
            .map((r) => ({ ...r, at: clock(r.start) }));
        const due = [
            ...mine.filter((t) => t.due && t.due.slice(0, 10) === key).map((t) => ({ key: 'd' + t.id, kind: 'task', t, time: t.due.slice(11) })),
            // an Inbox item whose calendar event is hidden leaves the board with it
            ...inbox.filter((t) => t.due.slice(0, 10) === key && !busy.some((e) => e.inboxTask === t.id && e.hidden && !showHidden)).map((t) => ({ key: 'i' + t.id, kind: 'inbox', t, time: t.due.slice(11) })),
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
