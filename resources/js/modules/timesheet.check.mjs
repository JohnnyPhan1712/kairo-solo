// Run: node resources/js/modules/timesheet.check.mjs
// Trang Timesheets: thứ Hai của tuần, nhãn tuần, lưới ô gõ được, nhiều lần ghi, tổng.
import assert from 'node:assert/strict';
import { addDays, grid, monday, weekLabel } from './timesheet.js';

assert.equal(monday('2026-11-16'), '2026-11-16');
assert.equal(monday('2026-11-22'), '2026-11-16'); // Chủ nhật thuộc tuần trước đó
assert.equal(monday('2026-11-23'), '2026-11-23');
assert.equal(addDays('2026-11-30', 7), '2026-12-07');
assert.equal(weekLabel('2026-11-16'), 'Nov 16 – 22, 2026');
assert.equal(weekLabel('2026-11-30'), 'Nov 30 – Dec 6, 2026');
assert.equal(weekLabel('2026-12-28'), 'Dec 28 – Jan 3 2027, 2027'.replace(' 2027,', ','));

const days = Array.from({ length: 7 }, (_, i) => addDays('2026-11-16', i));
const e = (id, date, minutes, can_update = true) => ({ id, date, minutes, can_update });
const data = {
    days, today: '2026-11-18',
    projects: [
        { id: 1, name: 'Team', rows: [
            { task: 5, title: 'Write', can_log: true, entries: [e(1, '2026-11-16', 60), e(2, '2026-11-17', 30), e(3, '2026-11-17', 15)] },
            { task: 6, title: 'Milestone-ish', can_log: false, entries: [e(4, '2026-11-18', 10, false)] },
        ] },
        { id: null, name: 'Projects you left', rows: [{ task: null, title: 'Time you logged there', can_log: false, entries: [e(9, '2026-11-16', 20, false)] }] },
    ],
};
const g = grid(data, [{ project: 1, task: 5, title: 'Write' }, { project: 1, task: 7, title: 'New' }, { project: 2, name: 'Other', task: 8, title: 'Else' }]);
assert.deepEqual(g.groups.map((p) => p.rows.map((r) => r.title)), [['Write', 'Milestone-ish', 'New'], ['Time you logged there'], ['Else']]);
assert.deepEqual(data.projects[0].rows.length, 2); // không đổi dữ liệu máy chủ
const [write, other, fresh] = g.groups[0].rows;
assert.deepEqual(write.cells.map((c) => c.edit), [true, false, true, false, false, false, false]); // thứ Tư là hôm nay; sau đó là tương lai
assert.deepEqual([write.cells[1].many, write.cells[1].minutes, write.total], [true, 45, 105]);
assert.ok(other.cells.every((c) => !c.edit));
assert.equal(fresh.cells[2].edit, true);
assert.deepEqual(g.days.map((d) => d.total), [80, 45, 10, 0, 0, 0, 0]);
assert.deepEqual([g.total, g.groups[0].total, g.days[2].today, g.days[0].name, g.days[0].date], [135, 115, true, 'Mon', 'Nov 16']);

console.log('timesheet.check: ok');

// Show weekends tắt: 5 cột ngày, tổng vẫn cả tuần
const w = grid(data, [], false);
assert.deepEqual([w.days.length, w.groups[0].rows[0].cells.length, w.total], [5, 5, g.total]);
console.log('timesheet.check weekends: ok');
