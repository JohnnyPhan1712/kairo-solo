// Run: node resources/js/tasks/view-budget.check.mjs
// Khối Budget: định dạng tiền, thanh Actual trên Budget, đường chi phí cộng dồn.
import assert from 'node:assert/strict';
import { budgetBar, costLine, money } from './view-budget.js';

assert.equal(money('8500000.00', 'VND'), '₫8,500,000'); // VND không số lẻ
assert.equal(money('10.5', 'USD'), '$10.50');
assert.equal(money('2500000', 'VND', true), '₫2.5M');

assert.deepEqual(budgetBar({ total: '10000000.00', estimated: '9000000.00', actual: '8500000.00' }), { actual: 85, over: 0, mark: 90, limit: null, used: 85, left: 1500000 });
const over = budgetBar({ total: '100.00', estimated: '0.00', actual: '125.00' });
assert.deepEqual(over, { actual: 80, over: 20, mark: null, limit: 80, used: 125, left: -25 });
const none = budgetBar({ total: null, estimated: '50.00', actual: '25.00' }); // chưa nhập budget
assert.deepEqual([none.actual, none.over, none.mark, none.limit, none.used], [50, 0, 100, null, null]);
assert.equal(budgetBar({ total: null, estimated: '0.00', actual: '0.00' }).actual, 0);

const line = costLine([{ day: '2026-11-02', cost: '300.00' }, { day: '2026-11-18', cost: '50.00' }], '400.00', '2026-11-18');
assert.equal(line.n, 28); // ít nhất 4 tuần
assert.equal(line.points.at(-1).cost, 350);
assert.equal(line.points.find((p) => p.day === '2026-11-10').cost, 300);
assert.deepEqual([line.top, line.limit], [500, 20]);
assert.equal(costLine([{ day: '2026-09-01', cost: '1' }], null, '2026-11-18').n, 79);
assert.deepEqual(costLine([{ day: '2026-11-20', cost: '5' }], null, '2026-11-18').points.at(-1), { day: '2026-11-20', cost: 5 }); // giờ ghi trước cho ngày tương lai
assert.equal(costLine([], null, '2026-11-18').top, 1);

console.log('view-budget.check: ok');
