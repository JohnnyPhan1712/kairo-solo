// Run: node resources/js/tasks/view-workload.check.mjs
// Workload (BR05.02): chia ước tính theo ngày làm việc, sức chứa từng ngày, cột, làn việc.
import assert from 'node:assert/strict';
import { dayNum, dayIso } from '../common/utils.js';
import { dayCapacity, wlArea, wlCols, wlDays, wlLanes, wlStart } from './view-workload.js';

const n = dayNum;
const span = (from, to) => ({ from: n(from), to: n(to) });
assert.deepEqual(wlDays(span('2026-12-04', '2026-12-08'), [1, 2, 3, 4, 5]).map(dayIso), ['2026-12-04', '2026-12-07', '2026-12-08']); // bỏ T7, CN
assert.deepEqual(wlDays(span('2026-11-30', '2026-12-04'), [1, 3]).map(dayIso), ['2026-11-30', '2026-12-02']);
assert.deepEqual(wlDays(span('2026-12-05', '2026-12-06'), [1]).map(dayIso), ['2026-12-06']); // không có ngày làm: dồn ngày hạn
assert.deepEqual(wlDays(span('2026-12-03', '2026-12-02'), [1, 2, 3]).map(dayIso), ['2026-12-02']); // bắt đầu sau hạn

const p = { days: [1, 3], capacity: 360, away: [['2026-12-02', '2026-12-04']] };
assert.deepEqual(['2026-11-30', '2026-12-01', '2026-12-02', '2026-12-09'].map((d) => dayCapacity(p, n(d))), [180, 0, 0, 180]);
assert.equal(dayCapacity({ days: [], capacity: null, away: [] }, n('2026-11-30')), 0);

const small = wlCols('small', n('2026-11-30'));
assert.deepEqual([small.cols.length, small.width, small.cols[5].weekend, small.cols[0].name], [126, 5040, true, 'Mon, Nov 30']);
assert.deepEqual(small.heads.slice(0, 2).map((h) => [h.label, h.x, h.w]), [['November', 0, 40], ['December', 40, 31 * 40]]);
assert.deepEqual(wlCols('week', n('2026-11-30')).cols.slice(0, 2).map((c) => [c.label, c.len, c.w]), [['Nov 30', 7, 168], ['Dec 7', 7, 168]]);
const months = wlCols('month', wlStart('month', n('2026-11-30')));
assert.deepEqual([dayIso(months.cols[0].n), months.cols.length, months.heads.map((h) => h.label)], ['2026-03-01', 24, ['2026', '2027', '2028']]);
assert.equal(dayIso(wlStart('small', n('2026-12-02'))), '2026-10-19'); // thứ Hai

const cols = small.cols.slice(0, 3);
assert.equal(wlArea(cols, [0, 0, 0], 1), '');
assert.equal(wlArea(cols, [0, 480, 0], 480), 'M7 48L33 48L47 4L73 4L87 48L113 48');

const items = [{ x: 0, room: 100 }, { x: 50, room: 40 }, { x: 110, room: 10 }];
assert.equal(wlLanes(items), 2);
assert.deepEqual(items.map((t) => t.lane), [0, 1, 0]);

console.log('view-workload.check: ok');
