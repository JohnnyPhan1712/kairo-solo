// Run: node resources/js/tasks.check.mjs
// Links are only made from webUrl (plan 2.7, the editor's link button): it must never let a script URL through.
import assert from 'node:assert/strict';
import { aggregate, tlAxis, tlHeader, isoWeek, criticalPath, autoDates, dayNum, foldMatch, snapshot, changedOf, undoValues, pending, calFold, dateBucket, fileKind, filterRule, fmtNumber, isHtml, isTaskOwner, listOrder, matchDate, matchNumber, matchOptions, matchText, migrateTab, moveKey, parseNumber, ruleActive, webUrl } from './tasks/helpers.js';

assert.equal(webUrl('https://laravel.com/docs'), 'https://laravel.com/docs');
assert.equal(webUrl('tiptap.dev/docs'), 'https://tiptap.dev/docs');
for (const bad of ['javascript:alert(1)', 'JAVASCRIPT://x.com/%0aalert(1)', 'java\tscript:alert(1)', 'data:text/html,<b>x</b>', 'ftp://x.com/a', 'hello', '', '   ']) {
    assert.equal(webUrl(bad), '', bad);
}

assert.equal(fileKind({ kind: 'file', name: 'erd-draft.SVG' }), 'image');
assert.equal(fileKind({ kind: 'file', name: 'lab3.pdf' }), 'pdf');
assert.equal(fileKind({ kind: 'file', name: 'notes.docx' }), 'file');
assert.equal(fileKind({ kind: 'link', name: 'x.png' }), 'link');

// Moving a column (plan 3.1): without `after` it lands where the target was, both ways; the heading's half decides otherwise
const cols = ['due', 'plan', 'visibility', 'createdBy'].map((key) => ({ key }));
const keys = (l) => l.map((c) => c.key).join(',');
assert.equal(keys(moveKey(cols, 'due', 'plan')), 'plan,due,visibility,createdBy');
assert.equal(keys(moveKey(cols, 'due', 'createdBy')), 'plan,visibility,createdBy,due');
assert.equal(keys(moveKey(cols, 'createdBy', 'due')), 'createdBy,due,plan,visibility');
assert.equal(keys(moveKey(cols, 'due', 'visibility', false)), 'plan,due,visibility,createdBy');
assert.equal(keys(moveKey(cols, 'createdBy', 'plan', true)), 'due,plan,createdBy,visibility');
assert.equal(moveKey(cols, 'due', 'due'), cols);

// Add filter rows (Đợt 3). Today is Wednesday 2026-11-11, so this week runs Mon 9 to Sun 15.
const T = '2026-11-11';
assert.deepEqual(filterRule(['a']), { op: 'is', v: ['a'] }); // an older saved row: a plain list means "is"
assert.equal(matchDate({ op: 'is', v: ['today'] }, '2026-11-11T09:00', T), true);
assert.equal(matchDate({ op: 'is', v: ['past'] }, '2026-11-10', T), true);
assert.equal(matchDate({ op: 'is', v: ['past'] }, '', T), false);
assert.equal(matchDate({ op: 'is', v: ['week'] }, '2026-11-15', T), true);
assert.equal(matchDate({ op: 'is', v: ['week'] }, '2026-11-16', T), false);
assert.equal(matchDate({ op: 'is', v: ['nextweek'] }, '2026-11-16', T), true);
assert.equal(matchDate({ op: 'is', v: ['lastweek'] }, '2026-11-08', T), true);
assert.equal(matchDate({ op: 'is', v: ['next14'] }, '2026-11-24', T), true);
assert.equal(matchDate({ op: 'is', v: ['next14'] }, '2026-11-25', T), false);
assert.equal(matchDate({ op: 'is', v: ['older'] }, '2026-10-10', T), true);
assert.equal(matchDate({ op: 'is', v: ['month'] }, '2026-10-12', T), true);
assert.equal(matchDate({ op: 'is', v: ['specific'], date: '2026-12-01' }, '2026-12-01', T), true);
assert.equal(matchDate({ op: 'is', v: ['specific'] }, '2026-12-01', T), true); // no date picked yet: keeps everything
assert.equal(matchDate({ op: 'not', v: ['today'] }, '', T), true);
assert.equal(matchDate({ op: 'not', v: ['today'] }, '2026-11-11', T), false);
assert.equal(matchDate({ op: 'empty' }, '', T), true);
assert.equal(matchDate({ op: 'notEmpty' }, '', T), false);
assert.equal(matchDate({ op: 'between', from: '2026-11-01', to: '2026-11-30' }, '2026-11-30', T), true);
assert.equal(matchDate({ op: 'between', from: '2026-11-01' }, '2026-12-30', T), true); // an open end
assert.equal(matchDate({ op: 'between', from: '2026-11-01', to: '2026-11-30' }, '', T), false);
assert.equal(matchDate({ op: 'notBetween', from: '2026-11-01', to: '2026-11-30' }, '2026-12-01', T), true);
assert.equal(ruleActive({ op: 'between' }), false);
assert.equal(ruleActive({ op: 'is', v: ['specific'] }), false);
assert.equal(ruleActive({ op: 'empty' }), true);
assert.equal(matchOptions({ op: 'is', v: [''] }, ''), true); // '' = Unassigned / Only me
assert.equal(matchOptions({ op: 'is', v: ['Huy'] }, 'An'), false);
assert.equal(matchOptions({ op: 'not', v: ['Huy'] }, 'An'), true);
assert.equal(matchOptions({ op: 'is', v: ['o2'] }, ['o1', 'o2']), true); // multi-select
assert.equal(matchOptions({ op: 'empty' }, []), true);
assert.equal(matchOptions({ op: 'notEmpty' }, 'o1'), true);
assert.equal(matchOptions({ op: 'not', v: [] }, 'o1'), true);
assert.equal(matchOptions({ op: 'any', v: ['1', '2'] }, ['2', '3']), true);
assert.equal(matchOptions({ op: 'all', v: ['1', '2'] }, ['2', '3']), false);
assert.equal(matchOptions({ op: 'all', v: ['1', '2'] }, ['2', '1', '3']), true);
assert.equal(matchOptions({ op: 'notAny', v: ['1', '2'] }, ['3']), true);
assert.equal(matchOptions({ op: 'notAll', v: ['1', '2'] }, ['2']), true);
assert.equal(matchOptions({ op: 'notAny', v: ['1'] }, undefined), true);
assert.deepEqual(migrateTab({ type: 'list', config: { filters: [] } }).config.filters, {});
assert.deepEqual(migrateTab({ type: 'list', config: { filters: [null, null, { op: 'is', v: ['a'] }] } }).config.filters, { 2: { op: 'is', v: ['a'] } });
// Number and Text rows (2026-11-30): empty, 0 and negative values
const num = (rule, vals) => vals.filter((v) => matchNumber(rule, v));
const vals = ['', null, 0, -2, 5, 2.5];
assert.deepEqual(num({ op: 'is', n: '0' }, vals), [0]);
assert.deepEqual(num({ op: 'not', n: '0' }, vals), ['', null, -2, 5, 2.5]);
assert.deepEqual(num({ op: 'gt', n: '0' }, vals), [5, 2.5]);
assert.deepEqual(num({ op: 'lt', n: '0' }, vals), [-2]);
assert.deepEqual(num({ op: 'between', from: '-2', to: '2.5' }, vals), [0, -2, 2.5]);
assert.deepEqual(num({ op: 'between', from: '0' }, vals), [0, 5, 2.5]); // an open end
assert.deepEqual(num({ op: 'empty' }, vals), ['', null]);
assert.deepEqual(num({ op: 'notEmpty' }, vals), [0, -2, 5, 2.5]);
assert.deepEqual(num({ op: 'gt', n: '' }, vals), vals); // still being filled in
assert.equal(ruleActive({ op: 'is', n: '0' }), true);
assert.equal(matchText({ op: 'contains', text: ' ABC ' }, 'xabcx'), true);
assert.equal(matchText({ op: 'notContains', text: 'abc' }, ''), true);
assert.equal(matchText({ op: 'notContains', text: 'abc' }, 'ABC'), false);
assert.equal(matchText({ op: 'empty' }, '  '), true);
assert.equal(matchText({ op: 'contains', text: ' ' }, ''), true);
assert.equal(fmtNumber(1234.5, { kind: 'currency', decimals: 2, currency: 'USD' }), '$1,234.50');
assert.equal(fmtNumber(-50, { kind: 'percent', decimals: 0 }), '-50%');
assert.equal(fmtNumber(1000, { kind: 'number', decimals: 1 }), '1,000.0');
assert.equal(fmtNumber(0, null), '0');
assert.equal(fmtNumber('', { kind: 'number', decimals: 1 }), '');
assert.deepEqual(['1,234.5', '$12', '50%', '', 'abc', '-3'].map(parseNumber), [1234.5, 12, 50, '', null, -3]);

console.log('tasks.check: ok');

// Group by a date (Asana's date groups), today being Mon 16 Nov 2026
const now = new Date(2026, 10, 16, 9, 0);
const at = (y, m, d) => new Date(y, m - 1, d, 23, 59);
for (const [d, want] of [
    [at(2026, 11, 16), 'today'], [at(2026, 11, 15), 'yesterday'], [at(2026, 11, 17), 'tomorrow'],
    [at(2026, 11, 9), 'd7'], [at(2026, 11, 8), 'd30'], [at(2026, 10, 17), 'd30'], [at(2026, 10, 16), 'm-1'],
    [at(2026, 9, 1), 'm-2'], [at(2026, 8, 31), 'before'],
    [at(2026, 11, 23), 'n7'], [at(2026, 12, 16), 'n30'], [at(2026, 12, 17), 'm+1'], [at(2027, 1, 31), 'm+2'], [at(2027, 2, 1), 'after'],
    [null, 'none'], [new Date('x'), 'none'],
]) assert.equal(dateBucket(d, now), want, String(d));

// Avatar colors: the same value as components/avatar.blade.php computes in PHP (Vietnamese names included)
const { avIndex } = await import('./common/utils.js');
for (const [n, want] of [['Lan Nguyen', 8], ['Quan Tran', 5], ['Kairo Admin', 12], ['Trần Văn Á', 0], ['', 0], [null, 0]]) assert.equal(avIndex(n), want, String(n));
// 2026-11-22: bình luận mở đầu bằng khối công thức (<div data-type="block-math">) vẫn là HTML (store.isHtmlBody dùng chung hàm này)
assert.ok(isHtml('<div data-type="block-math" data-latex="x"></div><p>a</p>') && isHtml('<p>a</p>') && !isHtml('plain <p> text') && !isHtml(''));

// 2026-11-28: Calendar tháng gập tuần quá 4 làn thành "N more" (như Asana); mở thì hiện đủ, vẫn giữ số để vẽ "Show less"
{
    const it = (lane, col, span = 1) => ({ lane, col, span });
    const few = [it(0, 1), it(1, 1)];
    assert.deepEqual(calFold(few, 2, 4, false), { items: few, lanes: 2, more: [0, 0, 0, 0, 0, 0, 0], open: false });
    const many = [it(0, 1), it(1, 1), it(2, 1), it(3, 1), it(4, 1), it(5, 0, 3)];
    const shut = calFold(many, 6, 4, false);
    assert.equal(shut.lanes, 4);
    assert.equal(shut.items.length, 4);
    assert.deepEqual(shut.more, [1, 2, 1, 0, 0, 0, 0]);
    const open = calFold(many, 6, 4, true);
    assert.equal(open.items.length, 6);
    assert.equal(open.lanes, 6);
    assert.ok(open.open);
    assert.equal(calFold(many, 6, Infinity, false).items.length, 6); // tuần (zoom week) không gập
}

// Undo of an edit (Undo plan step 2): only tasks whose snapshotted keys changed count; the snapshot is a deep copy
const ut = [{ id: 1, due: '2026-12-01', values: { 5: 'a' } }, { id: 2, due: '', values: {} }];
const snaps = snapshot(ut, ['due', 'values']);
ut[0].values[5] = 'b';
assert.deepEqual(changedOf(snaps).map((s) => s.t.id), [1]);
assert.equal(snaps[0].was.values[5], 'a');
ut[0].values[5] = 'a';
assert.equal(changedOf(snaps).length, 0);

// Undo of values: only the fields the action changed go back; a field edited while the toast showed stays, the original object is untouched
const cur = { 5: 'b', 7: 'later', 9: 'new' };
assert.deepEqual(undoValues(cur, { 5: 'a', 7: 'x' }, { 5: 'b', 7: 'x', 9: 'new' }), { 5: 'a', 7: 'later' });
assert.deepEqual(cur, { 5: 'b', 7: 'later', 9: 'new' });
assert.deepEqual(undoValues({ 5: ['p'] }, {}, {}), { 5: ['p'] });

// Completion Undo (Undo plan step 5): one promise per task, settled once (a later settle is ignored), a fresh one after
const waits = pending();
const first = waits.wait(7);
assert.equal(waits.wait(7), first);
waits.settle(7, { batch_id: 'b1' });
waits.settle(7, null);
assert.deepEqual(await first, { batch_id: 'b1' });
assert.notEqual(waits.wait(7), first);
waits.settle(8, 'nobody waits');

// Phím tắt nhóm 2: thứ tự hàng List cho ↑/↓: bỏ nhóm, nhóm con thu gọn; việc con đang mở ngay sau việc cha; việc con có
// hàng riêng (9, cả 4 trong nhóm thu gọn) chỉ tính hàng riêng, việc con không có hàng riêng (8) đứng dưới việc cha
const tk = (id, subs = []) => ({ id, subs });
const order = listOrder(
    [{ key: 'a', tasks: [tk(1, [tk(9), tk(8), tk(4)]), tk(2)] }, { key: 'b', tasks: [tk(3)] }, { key: 'c', subs: [{ key: 'x', tasks: [tk(4)] }, { key: 'y', tasks: [tk(5), tk(9)] }], tasks: [] }],
    (k) => k === 'b' || k === 'c/x',
    (t) => t.subs,
);
assert.deepEqual(order.map((t) => t.id), [1, 8, 2, 5, 9]);

// P8: tiêu đề gập khớp theo chữ, trùng chữ thì gần thứ tự cũ nhất, mất chữ thì bỏ
assert.deepEqual(foldMatch(['A', 'B', 'C'], [{ i: 1, text: 'B' }]), [1]);
assert.deepEqual(foldMatch(['New', 'A', 'B'], [{ i: 1, text: 'B' }]), [2]); // thêm tiêu đề phía trên: vẫn gập B
assert.deepEqual(foldMatch(['X', 'A', 'X', 'X'], [{ i: 3, text: 'X' }, { i: 0, text: 'X' }]), [3, 0]);
assert.deepEqual(foldMatch(['A', 'C'], [{ i: 1, text: 'B' }]), []); // B đổi tên: không gập nhầm C
assert.deepEqual(foldMatch(['A'], 'junk'), []);

// Gantt (G2): the axis starts on a Monday before today and the first task, ends after the last one, and is about
// three screens wide at every zoom.
{
    const today = dayNum('2026-11-28');
    const mon = (n) => new Date(n * 864e5).getUTCDay() === 1;
    const a = tlAxis(today, null, null, 40);
    assert.equal(a.from, dayNum('2026-09-28')); // 8 weeks before this Monday, as before
    assert.equal(a.days, 280);
    const y = tlAxis(today, dayNum('2020-01-10'), dayNum('2030-06-01'), 1);
    assert.ok(mon(y.from) && y.from <= dayNum('2020-01-10') - 960);
    assert.ok(y.from + y.days >= dayNum('2030-06-01') + 960 && y.days >= 4800);
    for (const px of [40, 24, 12, 4, 2, 1]) {
        const z = tlAxis(today, today + 3, today + 9, px);
        assert.ok(mon(z.from) && z.from < today && z.days * px >= 4800 * 0.99, 'px ' + px);
    }
}
{
    const from = dayNum('2026-09-28');
    const m = tlHeader(from, 120, 'month', 12);
    assert.deepEqual(m.top.map((r) => r.label), ['Q3 2026', 'Q4 2026', 'Q1 2027']);
    assert.deepEqual(m.bottom.slice(0, 2).map((r) => [r.label, r.x, r.w]), [['September', 0, 36], ['October', 36, 372]]);
    const y = tlHeader(dayNum('2025-12-29'), 400, 'year', 1);
    assert.deepEqual(y.top.map((r) => r.label), ['2025', '2026', '2027']);
    assert.deepEqual(y.bottom.map((r) => r.label), ['Q4', 'Q1', 'Q2', 'Q3', 'Q4', 'Q1']);
    assert.equal(y.fine.length, 15); // Dec 2025 … Feb 2027
    const w = tlHeader(from, 14, 'week', 24);
    assert.deepEqual(w.bottom.map((r) => r.label), ['Sep 28 – 4', '5 – 11']);
    assert.deepEqual(tlHeader(from, 7, 'day', 40).bottom.map((r) => r.off), [false, false, false, false, false, true, true]);
}

// G3: critical path. A → B → D ends last; C waits for A with free days between (slack), E ends earlier.
{
    const t = (id, from, to, blockedBy = []) => ({ id, from, to, blockedBy });
    const items = [t(1, '2026-12-01', '2026-12-04'), t(2, '2026-12-05', '2026-12-10', [1]), t(3, '2026-12-08', '2026-12-09', [1]), t(4, '2026-12-11', '2026-12-18', [2, 3]), t(5, '2026-12-01', '2026-12-02')];
    const cp = criticalPath(items, false);
    assert.deepEqual([...cp.ids].sort(), [1, 2, 4]);
    assert.deepEqual([...cp.links].sort(), ['1-2', '2-4']);
    assert.equal(cp.end, '2026-12-18');
    // Friday Dec 4 → Monday Dec 7: tight only when weekends do not count
    const wk = [t(1, '2026-12-01', '2026-12-04'), t(2, '2026-12-07', '2026-12-09', [1])];
    assert.deepEqual([...criticalPath(wk, true).ids].sort(), [1, 2]);
    assert.deepEqual([...criticalPath(wk, false).ids], [2]);
    // a clash (starts before the other is due) is on the path; ties at the end all count; nothing: empty
    assert.deepEqual([...criticalPath([t(1, '2026-12-01', '2026-12-08'), t(2, '2026-12-05', '2026-12-08', [1]), t(3, '2026-12-08', '2026-12-08')], false).ids].sort(), [1, 2, 3]);
    assert.deepEqual(criticalPath([], false), { ids: new Set(), links: new Set(), end: null });
    // a loop in bad data stops
    assert.deepEqual([...criticalPath([t(1, '2026-12-01', '2026-12-02', [2]), t(2, '2026-12-02', '2026-12-02', [1])], false).ids].sort(), [1, 2]);
}

// G5: auto-schedule, as Asana gave on 2026-11-28 (Saturday): after Wed Dec 2 → Thu Dec 3 – Mon Dec 7, then Dec 8 – 10;
// first in a group → Mon Nov 30 – Dec 2; the task above has no date → none
{
    assert.deepEqual(autoDates('2026-12-02', '2026-11-28', true), { start: '2026-12-03', due: '2026-12-07' });
    assert.deepEqual(autoDates('2026-12-07T17:00', '2026-11-28', true), { start: '2026-12-08', due: '2026-12-10' });
    assert.deepEqual(autoDates(undefined, '2026-11-28', true), { start: '2026-11-30', due: '2026-12-02' });
    assert.deepEqual(autoDates('2026-12-02', '2026-11-28', false), { start: '2026-12-03', due: '2026-12-05' });
    assert.equal(autoDates('', '2026-11-28', true), null);
}

// Gantt Weeks like Asana: ISO week numbers (2026 has a W53), the month before a week that runs into the next one
{
    assert.equal(isoWeek(dayNum('2026-12-21')), 52);
    assert.equal(isoWeek(dayNum('2026-12-28')), 53);
    assert.equal(isoWeek(dayNum('2027-01-03')), 53);
    assert.equal(isoWeek(dayNum('2027-01-04')), 1);
    assert.equal(isoWeek(dayNum('2026-01-01')), 1);
    const h = tlHeader(dayNum('2026-11-23'), 21, 'week', 24);
    assert.deepEqual(h.bottom.map((r) => [r.wk, r.label]), [['W48', '23 – 29'], ['W49', 'Nov 30 – 6'], ['W50', '7 – 13']]);
    assert.deepEqual(tlHeader(dayNum('2026-11-23'), 21, 'month', 12).fine, [0, 84, 168]);
}

// Dòng tổng cuối section: bỏ ô trống; Count đếm ô có số; None hoặc không có số thì null
assert.equal(aggregate([30, null, 90, ''], 'sum'), 120);
assert.equal(aggregate([30, 90], 'avg'), 60);
assert.equal(aggregate([0, 30, null], 'count'), 2);
assert.equal(aggregate(['2', 5, -1], 'min'), -1);
assert.equal(aggregate([2, 5], 'max'), 5);
assert.equal(aggregate([2, 5], 'none'), null);
assert.equal(aggregate([null, ''], 'sum'), null);
assert.equal(aggregate([1], 'bogus'), null);

// Chủ tệp đính kèm: chỉ việc (Task) là true; Project có status/due, Page và mine phải false
assert.equal(isTaskOwner({ id: 7, status: 'todo', milestone: false, files: [] }), true);
assert.equal(isTaskOwner({ code: '1', name: 'P', status: 'on_track', due: '2026-12-20', files: [] }), false);
assert.equal(isTaskOwner({ id: 3, scope: '1', content: '', files: [] }), false);
assert.equal(isTaskOwner({ files: [] }), false);
assert.equal(isTaskOwner(null), false);
