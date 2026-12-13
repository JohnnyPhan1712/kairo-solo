// Run: node resources/js/planner-days.check.mjs
// The Planner board's day columns (2026-11-07): the three parts of a day, Planned / Available, From previous days.
import assert from 'node:assert/strict';
import { buildDays, dayLoad, fmtMins, fmtSpent, parseMins } from './planner-days.js';

assert.equal(parseMins('90'), 90);
assert.equal(parseMins('1h 15m'), 75);
assert.equal(parseMins('1h15'), 75);
assert.equal(parseMins('45m'), 45);
assert.equal(parseMins('2h'), 120);
assert.equal(parseMins(''), null);
for (const bad of ['h', 'abc', '1.5h', '-5']) assert.ok(Number.isNaN(parseMins(bad)), bad);
assert.equal(fmtMins(75), '1h 15m');
assert.equal(fmtMins(45), '45m');
assert.equal(fmtMins(120), '2h');
assert.equal(fmtMins(0), '');

const now = new Date('2026-11-07T10:00'); // a Saturday
const at = (s) => new Date(`2026-11-${s}`);
const task = (o) => ({ status: 'todo', assignee: 'me', planned: '', estimate: null, due: '', ...o });
const items = [
    task({ id: 1, planned: '2026-11-07', estimate: 45 }), // part 1 today
    task({ id: 2, planned: '2026-11-07', estimate: 30 }), // planned today but has a block today: part 2 only
    task({ id: 3, planned: '2026-11-07', status: 'done', estimate: 60 }), // done (2026-11-28, như SP): stays, struck, not in Planned
    task({ id: 4, planned: '2026-11-07', assignee: 'other', estimate: 60 }), // someone else's
    task({ id: 5, planned: '2026-11-05', estimate: 20 }), // planned before today: From previous days
    task({ id: 6 }), // its only block ended: missed
    task({ id: 7, due: '2026-11-08T23:55' }), // due tomorrow
    task({ id: 8, due: '2026-11-08' }), // due tomorrow, all day: after the timed one
    task({ id: 9, planned: '2026-11-06', estimate: 15 }), // planned yesterday but a block ahead: not "previous"
    task({ id: 10, status: 'done' }), // done with a block today: stays in part 2, not in Planned
    task({ id: 11, status: 'done', due: '2026-11-08' }), // done, due tomorrow: stays in Due
];
const blocks = [
    { id: 'k1', task: 2, start: at('07T13:00'), end: at('07T14:30') },
    { id: 'k2', task: 6, start: at('06T09:00'), end: at('06T10:00') },
    { id: 'k3', task: 9, start: at('09T09:00'), end: at('09T09:30') },
    { id: 'k4', task: 10, start: at('07T16:00'), end: at('07T17:00') },
];
const busy = [
    { id: 'b1', title: 'Class', start: at('07T08:00'), end: at('07T10:00'), point: false, hidden: false }, // 1h inside 09:00–17:00
    { id: 'b2', title: 'Hidden lab', start: at('07T15:00'), end: at('07T16:00'), point: false, hidden: true },
    { id: 'b3', title: 'Overlaps the class', start: at('07T09:30'), end: at('07T10:30'), point: false, hidden: false }, // +30m, not counted twice
    { id: 'b4', title: 'Quiz due', start: at('08T00:00'), end: null, point: true, at: '12:00', hidden: false },
    { id: 'b5', title: 'Converted', start: at('08T00:00'), end: null, point: true, hidden: false, converted: true },
    { id: 'b6', title: 'Project week', start: at('08T00:00'), end: null, point: true, at: '', hidden: false }, // all day: last in part 1, not Due
    { id: 'b7', title: 'Converted class', start: at('07T11:00'), end: at('07T12:00'), point: false, hidden: false, converted: true }, // its task's block stands in
];
const hours = { 0: null, 6: ['09:00', '17:00'] };

const b = buildDays({ items, blocks, busy, hours, now, me: 'me' });
const [today, sun, mon] = b.days;
assert.equal(b.days.length, 7);
assert.equal(today.key, '2026-11-07');
assert.equal(today.label, 'Sat 11/7');
assert.deepEqual([today.name, sun.name, mon.name, mon.date], ['Today', 'Tomorrow', 'Mon', 'Nov 9']);
assert.ok(today.today && !sun.today);
assert.deepEqual(today.unplanned.map((r) => r.t.id), [1, 3]);
assert.deepEqual(today.timed.map((r) => r.key), ['eb1', 'eb3', 'bk1', 'bk4']); // by start time; the hidden one left out
assert.equal(today.timed[2].mins, 90);
assert.equal(today.timed[2].at, '13:00');
// 2026-11-19 (như SP): Planned = estimates of part 1 + blocks of part 2 + calendar events with a length (each event in full,
// not hidden, not converted); Available = the working hours, nothing taken off
assert.equal(today.planned, 45 + 90 + 120 + 60);
assert.equal(today.available, 8 * 60);
assert.ok(sun.off);
assert.equal(sun.available, 0);
assert.deepEqual(sun.due.map((r) => r.key), ['eb4', 'd7', 'd8', 'd11']); // 12:00, 23:55, all day; the converted event is a task now
assert.equal(sun.due[0].at, '12:00');
assert.equal(sun.due[2].at, 'All day');
assert.deepEqual(sun.unplanned.map((r) => r.key), ['eb6']);
assert.deepEqual(mon.timed.map((r) => r.id), ['k3']);
// From previous days: the stale plan and the missed block; the block's length counts for the missed one
assert.deepEqual(b.previous.items.map((r) => r.t.id), [5, 6]);
assert.equal(b.previous.total, 20 + 60);
assert.ok(b.previous.items[1].missed);

// Show hidden puts the hidden event back in part 2 but it still is not planned time
const all = buildDays({ items, blocks, busy, hours, now, me: 'me', showHidden: true });
assert.deepEqual(all.days[0].timed.map((r) => r.key), ['eb1', 'eb3', 'bk1', 'eb2', 'bk4']);
assert.equal(all.days[0].planned, 45 + 90 + 120 + 60);

// BR06.04: a plan left after the due date (the due date moved earlier) is flagged red, an earlier one is not
const late = buildDays({ items: [task({ id: 20, planned: '2026-11-09', due: '2026-11-08T12:00' }), task({ id: 21, planned: '2026-11-08', due: '2026-11-08' }), task({ id: 22, due: '2026-11-09T09:15' })],
    blocks: [{ id: 'k9', task: 22, start: at('09T09:00'), end: at('09T09:30') }], now, me: 'me' });
assert.deepEqual(late.days.flatMap((d) => [...d.unplanned, ...d.timed]).map((r) => [r.key, r.late]), [['p21', false], ['p20', true], ['bk9', true]]);

// An event that already is a task shows once, as the task row (no second calendar row)
assert.deepEqual(buildDays({ items, blocks, busy: busy.map((e) => (e.id === 'b4' ? { ...e, converted: true } : e)), hours, now, me: 'me' }).days[1].due.map((r) => r.key), ['d7', 'd8', 'd11']);

// BR06.06: the grid reads the same Planned / Available as the board
const load = dayLoad({ day: new Date(now), items, blocks, busy, hours, me: 'me' });
assert.deepEqual(load, { planned: today.planned, available: today.available, off: false });
assert.deepEqual(dayLoad({ day: at('08T00:00'), items, blocks, busy, hours, me: 'me' }), { planned: 0, available: 0, off: true });

// done rows are not flagged "After due" (2026-11-28)
const doneLate = buildDays({ items: [task({ id: 50, status: 'done', planned: '2026-11-07', due: '2026-11-07' })], blocks: [], hours, now, me: 'me' });
assert.equal(doneLate.days[0].unplanned[0].late, false);

// lunch break (BR01.07): off Available
const avail = (h) => dayLoad({ day: new Date(now), items, blocks, busy, hours: { 6: h }, me: 'me' }).available;
assert.equal(avail(['08:00', '17:00', ['12:00', '13:00']]), avail(['08:00', '17:00']) - 60);

console.log('planner-days: ok');

// Đợt 17: a block that ended earlier today stays in Today only, not again in From previous days
const lateToday = buildDays({ items: [task({ id: 40 })], blocks: [{ id: 'k9', task: 40, start: at('07T08:00'), end: at('07T09:00') }], hours, now, me: 'me' });
assert.equal(lateToday.previous.items.length, 0);
assert.equal(lateToday.days[0].timed.length, 1);

// Giờ đã làm kiểu Asana; ô Add time nhận hh:mm
assert.equal(parseMins('00:15'), 15);
assert.equal(parseMins('1:30'), 90);
assert.ok(Number.isNaN(parseMins('1:75')));
assert.equal(fmtSpent(65), '1h 05m');
assert.equal(fmtSpent(1), '01m');
assert.equal(fmtSpent(120), '2h 00m');
assert.equal(fmtSpent(0), '');
