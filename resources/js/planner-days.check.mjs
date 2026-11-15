// Run: node resources/js/planner-days.check.mjs
// The Planner board's day columns (2026-11-07): the three parts of a day, Planned / Available, From previous days.
import assert from 'node:assert/strict';
import { buildDays, dayLoad, fillSlots, fmtMins, lunchTimes, parseMins } from './planner-days.js';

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
    task({ id: 3, planned: '2026-11-07', status: 'done', estimate: 60 }), // done: nowhere
    task({ id: 4, planned: '2026-11-07', assignee: 'other', estimate: 60 }), // someone else's
    task({ id: 5, planned: '2026-11-05', estimate: 20 }), // planned before today: From previous days
    task({ id: 6 }), // its only block ended: missed
    task({ id: 7, due: '2026-11-08T23:55' }), // due tomorrow
    task({ id: 8, due: '2026-11-08' }), // due tomorrow, all day: after the timed one
    task({ id: 9, planned: '2026-11-06', estimate: 15 }), // planned yesterday but a block ahead: not "previous"
];
const blocks = [
    { id: 'k1', task: 2, start: at('07T13:00'), end: at('07T14:30') },
    { id: 'k2', task: 6, start: at('06T09:00'), end: at('06T10:00') },
    { id: 'k3', task: 9, start: at('09T09:00'), end: at('09T09:30') },
];
const busy = [
    { id: 'b1', title: 'Class', start: at('07T08:00'), end: at('07T10:00'), point: false, hidden: false }, // 1h inside 09:00–17:00
    { id: 'b2', title: 'Hidden lab', start: at('07T15:00'), end: at('07T16:00'), point: false, hidden: true },
    { id: 'b3', title: 'Overlaps the class', start: at('07T09:30'), end: at('07T10:30'), point: false, hidden: false }, // +30m, not counted twice
    { id: 'b4', title: 'Quiz due', start: at('08T00:00'), end: null, point: true, at: '12:00', hidden: false },
    { id: 'b5', title: 'Converted', start: at('08T00:00'), end: null, point: true, hidden: false, converted: true },
    { id: 'b6', title: 'Project week', start: at('08T00:00'), end: null, point: true, at: '', hidden: false }, // all day: last in part 1, not Due
];
const hours = { 0: null, 6: ['09:00', '17:00'] };

const b = buildDays({ items, blocks, busy, hours, now, me: 'me' });
const [today, sun, mon] = b.days;
assert.equal(b.days.length, 7);
assert.equal(today.key, '2026-11-07');
assert.equal(today.label, 'Sat 11/7');
assert.deepEqual([today.name, sun.name, mon.name, mon.date], ['Today', 'Tomorrow', 'Mon', 'Nov 9']);
assert.ok(today.today && !sun.today);
assert.deepEqual(today.unplanned.map((r) => r.t.id), [1]);
assert.deepEqual(today.timed.map((r) => r.key), ['eb1', 'eb3', 'bk1']); // by start time; the hidden one left out
assert.equal(today.timed[2].mins, 90);
assert.equal(today.timed[2].at, '1:00 PM');
// Planned: estimates of part 1 + blocks of part 2, never calendar events
assert.equal(today.planned, 45 + 90);
// Available: 8h of working hours minus 09:00–10:30 busy (the hidden event is not busy)
assert.equal(today.available, 8 * 60 - 90);
assert.ok(sun.off);
assert.equal(sun.available, 0);
assert.deepEqual(sun.due.map((r) => r.key), ['eb4', 'd7', 'd8']); // 12:00, 23:55, all day; the converted event is a task now
assert.equal(sun.due[0].at, '12:00 PM');
assert.equal(sun.due[2].at, 'All day');
assert.deepEqual(sun.unplanned.map((r) => r.key), ['eb6']);
assert.deepEqual(mon.timed.map((r) => r.id), ['k3']);
// From previous days: the stale plan and the missed block; the block's length counts for the missed one
assert.deepEqual(b.previous.items.map((r) => r.t.id), [5, 6]);
assert.equal(b.previous.total, 20 + 60);
assert.ok(b.previous.items[1].missed);

// Show hidden puts the hidden event back in part 2 but it still is not busy time
const all = buildDays({ items, blocks, busy, hours, now, me: 'me', showHidden: true });
assert.deepEqual(all.days[0].timed.map((r) => r.key), ['eb1', 'eb3', 'bk1', 'eb2']);
assert.equal(all.days[0].available, 8 * 60 - 90);

// BR25: a plan left after the due date (the due date moved earlier) is flagged red, an earlier one is not
const late = buildDays({ items: [task({ id: 20, planned: '2026-11-09', due: '2026-11-08T12:00' }), task({ id: 21, planned: '2026-11-08', due: '2026-11-08' }), task({ id: 22, due: '2026-11-09T09:15' })],
    blocks: [{ id: 'k9', task: 22, start: at('09T09:00'), end: at('09T09:30') }], now, me: 'me' });
assert.deepEqual(late.days.flatMap((d) => [...d.unplanned, ...d.timed]).map((r) => [r.key, r.late]), [['p21', false], ['p20', true], ['bk9', true]]);

// Chốt Q1: my Inbox items due that day sit in the Due part only (kind inbox, not draggable), never in parts 1–2 or previous
const inbox = [{ id: 30, title: 'Quiz from Moodle', due: '2026-11-08T09:00', project: '', inbox: true }];
const withInbox = buildDays({ items, inbox, blocks, busy, hours, now, me: 'me' });
assert.deepEqual(withInbox.days[1].due.map((r) => [r.key, r.kind]), [['i30', 'inbox'], ['eb4', 'busy'], ['d7', 'task'], ['d8', 'task']]);
assert.equal(withInbox.days[1].due[0].at, '9:00 AM');
assert.ok(withInbox.days.every((d) => ![...d.unplanned, ...d.timed].some((r) => r.t?.id === 30)));
assert.ok(!withInbox.previous.items.some((r) => r.t.id === 30));
// Đợt 15: an event already in my Inbox shows once, as the Inbox row (no second calendar row)
const inInbox = busy.map((e) => (e.id === 'b4' ? { ...e, inboxTask: 30 } : e));
assert.deepEqual(buildDays({ items, inbox, blocks, busy: inInbox, hours, now, me: 'me' }).days[1].due.map((r) => r.key), ['i30', 'd7', 'd8']);
// Hide on that Inbox row hides its event: the row leaves the board, back with Show hidden
const hiddenInbox = inInbox.map((e) => (e.id === 'b4' ? { ...e, hidden: true } : e));
assert.deepEqual(buildDays({ items, inbox, blocks, busy: hiddenInbox, hours, now, me: 'me' }).days[1].due.map((r) => r.key), ['d7', 'd8']);
assert.deepEqual(buildDays({ items, inbox, blocks, busy: hiddenInbox, hours, now, me: 'me', showHidden: true }).days[1].due.map((r) => r.key), ['i30', 'd7', 'd8']);

// BR26: the grid reads the same Planned / Available as the board
const load = dayLoad({ day: new Date(now), items, blocks, busy, hours, me: 'me' });
assert.deepEqual(load, { planned: today.planned, available: today.available, off: false });
assert.deepEqual(dayLoad({ day: at('08T00:00'), items, blocks, busy, hours, me: 'me' }), { planned: 0, available: 0, off: true });

const taken = [{ start: at('07T10:00'), end: at('07T11:00') }];

// Đợt 21: việc dài cắt quanh vật cản (như SP), mỗi đoạn ≥ 30 phút, không quá hạn; vừa nguyên khối thì một đoạn
const fill = (o) => (fillSlots({ hours, from: +at('07T09:00'), ...o }) || []).map((s) => [s.start.getHours() * 60 + s.start.getMinutes(), s.end.getHours() * 60 + s.end.getMinutes()]);
assert.deepEqual(fill({ dur: 120, taken }), [[540, 600], [660, 720]]); // 09–10, lớp 10–11, 11–12
assert.deepEqual(fill({ dur: 60, taken }), [[540, 600]]);
const gap = [{ start: at('07T09:15'), end: at('07T10:00') }]; // 09:00–09:15 chỉ 15 phút: bỏ qua
assert.deepEqual(fill({ dur: 60, taken: gap }), [[600, 660]]);
assert.deepEqual(fill({ dur: 15, taken: gap }), [[540, 555]]); // việc 15 phút thì đoạn 15 phút được
assert.equal(fillSlots({ hours, taken, from: +at('07T09:00'), dur: 120, until: +at('07T11:30') }), null); // không đủ trước hạn
// giờ nghỉ trưa: chỉ ngày làm việc, là vật cản và trừ vào Available
const lunch = ['12:00', '13:00'];
assert.deepEqual(lunchTimes({ from: +at('07T00:00'), days: 2, lunch, hours }).map((x) => +x.start), [+at('07T12:00')]); // Chủ nhật nghỉ
assert.deepEqual(fill({ dur: 240, from: +at('07T10:00'), taken: lunchTimes({ from: +at('07T00:00'), lunch, hours }) }), [[600, 720], [780, 900]]);
assert.equal(dayLoad({ day: at('07T00:00'), items: [], hours, me: 'me', lunch }).available, 7 * 60);

console.log('planner-days: ok');

// Đợt 17: a block that ended earlier today stays in Today only, not again in From previous days
const lateToday = buildDays({ items: [task({ id: 40 })], blocks: [{ id: 'k9', task: 40, start: at('07T08:00'), end: at('07T09:00') }], hours, now, me: 'me' });
assert.equal(lateToday.previous.items.length, 0);
assert.equal(lateToday.days[0].timed.length, 1);
