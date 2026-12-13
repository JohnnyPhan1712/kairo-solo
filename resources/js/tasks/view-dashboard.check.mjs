// Run: node resources/js/tasks/view-dashboard.check.mjs
// Dashboard My tasks (BR08.01): tiến độ tổng thể, hạn dự án, sắp xếp và delta cục bộ theo baseCounts.
import assert from 'node:assert/strict';
import { projectProgressRows } from './view-dashboard.js';

const today = '2026-12-14';
const entry = (t) => ({ project: t.project || '', counts: !t.parent && !t.milestone, done: t.status === 'done' });
const makeBase = (list) => new Map(list.map((t) => [t.id, entry(t)]));

// 1. Lọc dự án lưu trữ, sắp xếp (quá hạn -> hôm nay -> sắp tới -> không hạn, cùng hạn theo tên không phân biệt hoa thường),
//    tính pct làm tròn, 0 việc, 100% done, status === 'complete' tắt overdue nhưng không giả allDone.
{
    const projects = [
        { code: '1', name: 'beta', route: 2, archived: false, status: 'on_track', due: '', tasksDone: 1, tasksTotal: 3 },
        { code: '2', name: 'Alpha', route: 1, archived: false, status: 'on_track', due: '', tasksDone: 2, tasksTotal: 3 },
        { code: '3', name: 'Overdue open', route: 3, archived: false, status: 'at_risk', due: '2026-12-10', tasksDone: 1, tasksTotal: 4 },
        { code: '4', name: 'Overdue all done', route: 4, archived: false, status: 'on_track', due: '2026-12-09', tasksDone: 3, tasksTotal: 3 },
        { code: '5', name: 'Overdue status complete', route: 5, archived: false, status: 'complete', due: '2026-12-11', tasksDone: 1, tasksTotal: 3 },
        { code: '6', name: 'Due today empty', route: 6, archived: false, status: null, due: '2026-12-14', tasksDone: 0, tasksTotal: 0 },
        { code: '7', name: 'Upcoming', route: 7, archived: false, status: null, due: '2026-12-20', tasksDone: 0, tasksTotal: 0 },
        { code: '8', name: 'Archived', route: 8, archived: true, status: 'on_track', due: '2026-12-01', tasksDone: 0, tasksTotal: 5 },
        { code: '9', name: 'Overdue empty', route: 9, archived: false, status: null, due: '2026-12-12', tasksDone: 0, tasksTotal: 0 },
    ];

    const rows = projectProgressRows(projects, [], new Map(), today);
    assert.deepEqual(
        rows.map((r) => r.code),
        ['4', '3', '5', '9', '6', '7', '2', '1'],
        'excludes archived; sorts overdue -> today -> upcoming -> no date, tie-break by case-insensitive name',
    );

    const byCode = Object.fromEntries(rows.map((r) => [r.code, r]));
    // 100% done: allDone true, overdue false even when due < today
    assert.deepEqual(byCode['4'], { code: '4', name: 'Overdue all done', color: 4, due: '2026-12-09', done: 3, total: 3, pct: 100, allDone: true, overdue: false });
    // Overdue open: overdue true
    assert.equal(byCode['3'].overdue, true);
    assert.equal(byCode['3'].pct, 25);
    assert.equal(byCode['3'].allDone, false);
    // status === 'complete' suppresses overdue without faking allDone
    assert.deepEqual(
        { pct: byCode['5'].pct, allDone: byCode['5'].allDone, overdue: byCode['5'].overdue },
        { pct: 33, allDone: false, overdue: false },
    );
    // 0-task project past due: overdue true, pct 0, allDone false
    assert.deepEqual(
        { pct: byCode['9'].pct, allDone: byCode['9'].allDone, overdue: byCode['9'].overdue },
        { pct: 0, allDone: false, overdue: true },
    );
    // Due today: NOT overdue
    assert.equal(byCode['6'].overdue, false);
    assert.equal(byCode['6'].pct, 0);
    // Rounding 2/3 -> 67, 1/3 -> 33
    assert.equal(byCode['2'].pct, 67);
    assert.equal(byCode['1'].pct, 33);
}

// 2. Delta cục bộ: hoàn thành, mở lại, tạo mới, xóa, chuyển dự án, đổi mốc, bỏ qua việc con
{
    // Server snapshot:
    // Project 1 has 5 total, 2 done (including 2 teammates' tasks not in items: 1 done, 1 todo, plus my tasks 10, 11, 12)
    // Project 2 has 2 total, 1 done (teammate has 1 todo, I have task 20 done)
    const initial = [
        { id: 10, project: '1', parent: null, milestone: false, status: 'todo' },
        { id: 11, project: '1', parent: null, milestone: false, status: 'done' },
        { id: 12, project: '1', parent: null, milestone: false, status: 'todo' },
        { id: 13, project: '1', parent: { id: 10, title: 'P' }, milestone: false, status: 'todo' }, // subtask: ignored
        { id: 14, project: '1', parent: null, milestone: true, status: 'todo' }, // milestone: ignored
        { id: 20, project: '2', parent: null, milestone: false, status: 'done' },
        { id: 30, project: '', parent: null, milestone: false, status: 'todo' }, // personal
    ];
    const base = makeBase(initial);
    const projects = [
        { code: '1', name: 'P1', route: 1, archived: false, status: null, due: '2026-12-20', tasksDone: 2, tasksTotal: 5 },
        { code: '2', name: 'P2', route: 2, archived: false, status: null, due: '2026-12-21', tasksDone: 1, tasksTotal: 2 },
    ];

    // No changes -> matches server counts exactly
    let rows = projectProgressRows(projects, initial, base, today);
    assert.deepEqual(rows.map((r) => [r.code, r.done, r.total, r.pct]), [['1', 2, 5, 40], ['2', 1, 2, 50]]);

    // Complete task 10, reopen task 11 (net P1 done 0), toggle subtask 13 (ignored), add new subtask 15 (ignored)
    let items = initial.map((t) => ({ ...t }));
    items.find((t) => t.id === 10).status = 'done';
    items.find((t) => t.id === 13).status = 'done';
    items.push({ id: 15, project: '1', parent: { id: 10 }, milestone: false, status: 'done' });
    rows = projectProgressRows(projects, items, base, today);
    assert.deepEqual(rows.find((r) => r.code === '1'), { code: '1', name: 'P1', color: 1, due: '2026-12-20', done: 3, total: 5, pct: 60, allDone: false, overdue: false });

    // Reopen task 11
    items.find((t) => t.id === 11).status = 'todo';
    rows = projectProgressRows(projects, items, base, today);
    assert.deepEqual([rows[0].done, rows[0].total, rows[0].pct], [2, 5, 40]);

    // Create new top-level task 99 in P2 (todo) -> P2 becomes 1/3 (33%)
    items.push({ id: 99, project: '2', parent: null, milestone: false, status: 'todo' });
    rows = projectProgressRows(projects, items, base, today);
    assert.deepEqual([rows[1].done, rows[1].total, rows[1].pct], [1, 3, 33]);

    // Delete task 20 (was done in P2) -> P2 becomes 0/2 (0%)
    items = items.filter((t) => t.id !== 20);
    rows = projectProgressRows(projects, items, base, today);
    assert.deepEqual([rows[1].done, rows[1].total, rows[1].pct], [0, 2, 0]);

    // Move task 10 (now done, was todo in P1) from P1 to P2 -> P1 loses 1 total (done already -1 from 11, +0 from 10: 1/4 = 25%), P2 gains 1 total & 1 done (1/3 = 33%)
    items.find((t) => t.id === 10).project = '2';
    rows = projectProgressRows(projects, items, base, today);
    assert.deepEqual([rows[0].done, rows[0].total, rows[0].pct], [1, 4, 25]);
    assert.deepEqual([rows[1].done, rows[1].total, rows[1].pct], [1, 3, 33]);

    // Convert task 12 (todo in P1) to milestone -> P1 total -1 (1/3 = 33%)
    items.find((t) => t.id === 12).milestone = true;
    rows = projectProgressRows(projects, items, base, today);
    assert.deepEqual([rows[0].done, rows[0].total, rows[0].pct], [1, 3, 33]);

    // Convert milestone 14 to regular task (done) in P1 -> P1 becomes 2/4 (50%)
    const m14 = items.find((t) => t.id === 14);
    m14.milestone = false;
    m14.status = 'done';
    rows = projectProgressRows(projects, items, base, today);
    assert.deepEqual([rows[0].done, rows[0].total, rows[0].pct], [2, 4, 50]);

    // Move personal task 30 into P1 -> P1 becomes 2/5 (40%)
    items.find((t) => t.id === 30).project = '1';
    rows = projectProgressRows(projects, items, base, today);
    assert.deepEqual([rows[0].done, rows[0].total, rows[0].pct], [2, 5, 40]);

    // Convert task 11 (was done in P1, currently todo) into subtask -> P1 loses 1 total (2/4 = 50%)
    items.find((t) => t.id === 11).parent = { id: 10 };
    rows = projectProgressRows(projects, items, base, today);
    assert.deepEqual([rows[0].done, rows[0].total, rows[0].pct], [2, 4, 50]);

    // Null baseCounts falls back cleanly to server counts
    rows = projectProgressRows(projects, items, null, today);
    assert.deepEqual(rows.map((r) => [r.code, r.done, r.total]), [['1', 2, 5], ['2', 1, 2]]);
}

console.log('view-dashboard.check: ok');
