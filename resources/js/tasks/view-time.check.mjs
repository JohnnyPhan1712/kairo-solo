// Run: node resources/js/tasks/view-time.check.mjs
// Khối Time của Dashboard: chiều cao cột, dòng theo người, phần vượt.
import assert from 'node:assert/strict';
import { columns, memberRows, taskSign, weekMinutes } from './view-time.js';

const cols = columns([{ day: '2026-11-23', minutes: 120 }, { day: '2026-11-30', minutes: 30 }], (day) => ({ label: day }));
assert.deepEqual(cols.map((c) => [c.h, c.cap, c.text, c.now, c.label]), [[100, '2h', '2h', false, '2026-11-23'], [25, '0.5h', '30m', true, '2026-11-30']]);
assert.deepEqual(columns([{ day: 'x', minutes: 0 }], () => ({})).map((c) => [c.h, c.cap, c.text]), [[0, '', '0h']]); // chưa có giờ: không chia cho 0

const people = [{ id: null, name: '', actual: 0, estimated: 60 }, { id: 2, name: 'Quan', actual: 90, estimated: 60 }, { id: 1, name: 'Lan', actual: 120, estimated: 0 }, { id: 3, name: 'Phat', actual: 0, estimated: 0 }];
const rows = memberRows(people, { 1: 'Lan N' });
assert.deepEqual(rows.map((r) => r.label), ['Lan N', 'Phat', 'Quan', 'Unassigned']); // chưa giao ở cuối
assert.deepEqual(rows.map((r) => [r.w, r.mark, r.over, r.idle]), [[100, null, 0, false], [0, null, 0, true], [75, 50, 30, false], [0, 50, 0, false]]);
assert.deepEqual(memberRows([{ id: 1, name: 'Lan', actual: 90, estimated: null }]).map((r) => [r.w, r.mark, r.over]), [[100, null, 0]]); // kỳ tuần, tháng: không có ước tính

const st = (estimate) => ({ items: [{ id: 1, project: 5, estimate }, { id: 2, project: 6, estimate: 1 }] });
assert.notEqual(taskSign(st(30), 5), taskSign(st(60), 5));
assert.equal(taskSign(st(30), 6), taskSign(st(60), 6));

// Tuần bắt đầu thứ Hai: 2026-11-30 là thứ Hai, 11-29 là Chủ nhật
const week = [{ day: '2026-11-28', minutes: 5 }, { day: '2026-11-29', minutes: 10 }, { day: '2026-11-30', minutes: 20 }, { day: '2026-12-01', minutes: 40 }];
assert.equal(weekMinutes(week), 60);
assert.equal(weekMinutes(week.slice(0, 2)), 15); // Chủ nhật: vẫn thuộc tuần của thứ Hai trước
assert.equal(weekMinutes([]), 0);

console.log('view-time.check: ok');
