// Run: node resources/js/modules/timesheet.check.mjs
// Timesheets như Asana: thứ Hai của tuần, nhãn tuần, "0h 00m", lưới (ô mở được, tổng, Billable, Search, Show weekends), Time review.
import assert from 'node:assert/strict';
import { addDays, grid, hm, monday, reviewCards, statusLabel, weekLabel } from './timesheet.js';

assert.equal(monday('2026-11-16'), '2026-11-16');
assert.equal(monday('2026-11-22'), '2026-11-16'); // Chủ nhật thuộc tuần trước đó
assert.equal(monday('2026-11-23'), '2026-11-23');
assert.equal(addDays('2026-11-30', 7), '2026-12-07');
assert.equal(weekLabel('2026-11-16', '2026-11-18'), 'Nov 16 - 22');
assert.equal(weekLabel('2026-11-30', '2026-11-30'), 'Nov 30 - Dec 6');
assert.equal(weekLabel('2026-12-28', '2026-11-30'), 'Dec 28 - Jan 3, 2027');
assert.deepEqual([hm(0), hm(65), hm(600)], ['0h 00m', '1h 05m', '10h 00m']);
assert.deepEqual([statusLabel(null), statusLabel('submitted'), statusLabel('submitted', false), statusLabel('rejected')], ['Not submitted', 'In review', 'To review', 'Rejected']);

const days = Array.from({ length: 7 }, (_, i) => addDays('2026-11-16', i));
const e = (id, date, minutes, billable = null) => ({ id, date, minutes, billable, can_update: true });
const data = {
    days, today: '2026-11-18',
    projects: [
        { id: 1, name: 'Team', rows: [
            { task: null, kind: 'general', title: 'General work on project', can_log: true, entries: [e(7, '2026-11-18', 20, true)] },
            { task: 5, kind: 'task', title: 'Write', can_log: true, entries: [e(1, '2026-11-16', 60, true), e(2, '2026-11-17', 30), e(3, '2026-11-17', 15, false)] },
            { task: 6, kind: 'task', title: 'Read', can_log: false, entries: [e(4, '2026-11-18', 10)] },
        ] },
        { id: null, name: 'Projects you left', rows: [{ task: null, kind: 'gone', title: 'Time you logged there', can_log: false, entries: [e(9, '2026-11-16', 20)] }] },
    ],
};
const g = grid(data);
const [general, write, read] = g.groups[0].rows;
assert.deepEqual([general.key, write.key, g.groups[1].rows[0].key, write.group], ['1-general', '1-5', 'left-gone', 1]);
assert.deepEqual(write.cells.map((c) => c.open), [true, true, true, false, false, false, false]); // thứ Tư là hôm nay; sau đó là tương lai
assert.deepEqual(read.cells.map((c) => c.open), [false, false, true, false, false, false, false]); // không ghi được: chỉ ô có giờ
assert.deepEqual([write.cells[1].minutes, write.cells[1].entries.length, write.total, write.billable], [45, 2, 105, 60]);
assert.deepEqual([g.groups[0].days, g.groups[0].total, g.groups[0].billable], [[60, 45, 30, 0, 0, 0, 0], 135, 80]);
assert.deepEqual([g.total, g.billable, g.days[2].today, g.days[0].label], [155, 80, true, 'Mon, Nov 16']);

// Search: lọc dòng theo tên việc hoặc dự án; tổng cuối bảng giữ nguyên
const s = grid(data, true, 'writ');
assert.deepEqual([s.groups.length, s.groups[0].rows.map((r) => r.title), s.total], [1, ['Write'], 155]);
assert.deepEqual(grid(data, true, 'team').groups[0].rows.length, 3);

// Show weekends tắt: 5 cột ngày, tổng vẫn cả tuần
const w = grid(data, false);
assert.deepEqual([w.days.length, w.groups[0].rows[0].cells.length, w.total], [5, 5, g.total]);

// Time review: lọc Status (none = Not submitted), People; xếp
const people = [
    { id: 1, name: 'Bo', status: 'approved', projects: [{ id: 1, days: [60, 0, 0, 0, 0, 0, 30], billable: 60 }] },
    { id: 2, name: 'An', status: null, projects: [] },
    { id: 3, name: 'Cy', status: 'submitted', projects: [{ id: 1, days: [120, 0, 0, 0, 0, 0, 0], billable: 0 }] },
];
assert.deepEqual(reviewCards(people).map((p) => p.name), ['An', 'Bo', 'Cy']);
assert.deepEqual(reviewCards(people, { sort: 'total' }).map((p) => p.name), ['Cy', 'Bo', 'An']);
assert.deepEqual(reviewCards(people, { sort: 'status' }).map((p) => p.name), ['Cy', 'Bo', 'An']);
assert.deepEqual(reviewCards(people, { status: ['none', 'approved'] }).map((p) => p.name), ['An', 'Bo']);
assert.deepEqual(reviewCards(people, { who: [3] }).map((p) => p.name), ['Cy']);
const bo = reviewCards(people, {}, false)[1];
assert.deepEqual([bo.days.length, bo.total, bo.billable], [5, 90, 60]);

console.log('timesheet.check: ok');
