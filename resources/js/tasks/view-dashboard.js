// taskView: tab Dashboard (Đợt 20).
import { iso, WEEKDAYS, dayNum, dayIso } from './helpers.js';

// My tasks Dashboard: tiến độ tổng thể và hạn các dự án chưa lưu trữ (khớp Progress của Dashboard dự án),
// cộng trừ delta cục bộ từ items so với baseCounts để cập nhật tức thì trước khi máy chủ đồng bộ lại.
export function projectProgressRows(projects, items, baseCounts, todayIso) {
    const deltaTotal = new Map();
    const deltaDone = new Map();
    const bump = (map, code, n) => {
        if (code && n) map.set(code, (map.get(code) || 0) + n);
    };
    const base = baseCounts instanceof Map ? baseCounts : null;
    if (base) {
        const seen = new Set();
        for (const t of items || []) {
            seen.add(t.id);
            const old = base.get(t.id);
            if (old && old.counts && old.project) {
                bump(deltaTotal, old.project, -1);
                if (old.done) bump(deltaDone, old.project, -1);
            }
            const counts = !t.parent && !t.milestone;
            if (counts && t.project) {
                bump(deltaTotal, t.project, 1);
                if (t.status === 'done') bump(deltaDone, t.project, 1);
            }
        }
        for (const [id, old] of base) {
            if (seen.has(id) || !old.counts || !old.project) continue;
            bump(deltaTotal, old.project, -1);
            if (old.done) bump(deltaDone, old.project, -1);
        }
    }

    return (projects || [])
        .filter((p) => !p.archived)
        .map((p) => {
            const total = Math.max(0, (p.tasksTotal || 0) + (deltaTotal.get(p.code) || 0));
            const done = Math.max(0, Math.min(total, (p.tasksDone || 0) + (deltaDone.get(p.code) || 0)));
            const pct = total ? Math.round((done / total) * 100) : 0;
            const due = p.due || '';
            const allDone = total > 0 && done === total;
            const overdue = !!due && due < todayIso && !allDone && p.status !== 'complete';
            return { code: p.code, name: p.name, color: p.route, due, done, total, pct, allDone, overdue };
        })
        .sort((a, b) => (a.due || '9999-99-99').localeCompare(b.due || '9999-99-99') || a.name.localeCompare(b.name, undefined, { sensitivity: 'base' }));
}

export default () => ({
    // ---- Dashboard (plan 2.6): ready-made, worked out from the tasks on every change (nothing is stored), as the queries
    // of a server would. Only tasks count: a milestone is a date to reach, not work, so it has its own list (project)
    // and no part in the numbers. Subtasks count in My tasks (each has its own row there) and in Contribution.
    get work() {
        return this.tasks.filter((t) => !t.milestone);
    },
    // Still to do (BR08.01): My tasks leaves out archived projects, where nothing can be completed.
    get openWork() {
        return this.work.filter((t) => t.status !== 'done' && !(this.mode === 'my' && this.st.project(t.project)?.archived));
    },
    // Contribution (BR08.02): subtasks too, each for its own assignee.
    get teamWork() {
        return this.st.items.filter((t) => t.project === this.code && !t.milestone);
    },
    get pointsField() {
        return (this.mode === 'project' && this.st.pointsField(this.code)) || null;
    },
    // A task's story points, 0 when it has none.
    pts(t) {
        const v = this.pointsField ? +t.values[this.pointsField.id] : 0;
        return v > 0 ? v : 0;
    },
    // Once a task here has story points the work is weighed by them; until then the Dashboard counts tasks.
    get usesPoints() {
        return this.teamWork.some((t) => this.pts(t));
    },
    // 'YYYY-MM-DD' n days from today.
    dayFrom(n) {
        return dayIso(dayNum(iso(this.st.now)) + n);
    },
    // Open, not overdue yet, and due from today to 7 days ahead.
    dueSoon(t) {
        return t.status !== 'done' && !!t.due && !this.st.isOverdue(t) && t.due.slice(0, 10) <= this.dayFrom(7);
    },
    // The four numbers on top; bad: red while not 0. "Completed" in My tasks counts today and the 6 days before, so it
    // does not drop to 0 every Monday.
    get dashCards() {
        const w = this.work;
        const open = this.openWork;
        const late = open.filter((t) => this.st.isOverdue(t));
        const soon = { label: 'Due in 7 days', hint: 'From today to ' + this.st.fmtDue(this.dayFrom(7)), list: open.filter((t) => this.dueSoon(t)) };
        if (this.mode === 'project') {
            const done = w.filter((t) => t.status === 'done');
            const pct = w.length ? Math.round((done.length / w.length) * 100) : 0;
            return [
                { label: 'Progress', title: 'Completed tasks', value: pct + '%', pct, hint: w.length ? `${done.length} of ${w.length} tasks completed` : 'No tasks in this project yet', list: done },
                { label: 'Incomplete', title: 'Incomplete tasks', hint: 'Still to do', list: open },
                { label: 'Overdue', title: 'Overdue tasks', hint: 'Incomplete, past the due date', list: late, bad: true },
                soon,
            ];
        }
        const from = this.dayFrom(-6);
        return [
            { label: 'Overdue', hint: 'Incomplete, past the due date', list: late, bad: true },
            soon,
            { label: 'Missed blocks', hint: 'Planned in Schedule, not completed', list: open.filter((t) => this.st.plan(t).missed), bad: true },
            { label: 'Completed in 7 days', hint: 'From ' + this.st.fmtDue(from) + ' to today', list: w.filter((t) => t.completedAt.slice(0, 10) >= from) },
        ];
    },
    // My tasks: active projects with overall completion progress and due date (matching Project Dashboard's Progress).
    get projectRows() {
        return projectProgressRows(this.st.projects, this.st.items, this.st.baseCounts?.(), iso(this.st.now));
    },
    // My tasks: incomplete tasks per section of My tasks (built in; a section people add is one more bar);
    // w = bar length against the longest.
    barRows(defs, of) {
        const open = this.openWork;
        const rows = defs.map(([key, label]) => ({ key, label, list: open.filter((t) => of(t) === key) }));
        const most = Math.max(1, ...rows.map((r) => r.list.length));
        return rows.map((r) => ({ ...r, w: (r.list.length / most) * 100 }));
    },
    get sectionBars() {
        return this.barRows(this.sections.map((o) => [o.id, o.name]), (t) => t.values[this.skey]);
    },
    // My tasks: tasks completed on each of the last 14 days, today last; h = bar height against the busiest day.
    get daily() {
        const days = Array.from({ length: 14 }, (_, i) => {
            const day = this.dayFrom(i - 13);
            return { day, list: this.work.filter((t) => t.completedAt.slice(0, 10) === day) };
        });
        const most = Math.max(1, ...days.map((d) => d.list.length));
        return days.map((d, i) => {
            const wd = WEEKDAYS[new Date(d.day + 'T00:00').getDay()];
            const n = d.list.length;
            return { ...d, key: d.day, h: (n / most) * 100, label: `${wd}, ${this.st.fmtDue(d.day)}`, cap: n || '', text: n + ' completed', now: i === 13, foot: i === 13 ? 'Today' : wd, sub: +d.day.slice(8) };
        });
    },
    // Project: task completion over the last 28 days (a burn-up). Each day: the tasks there were (created by then) and
    // how many of them were completed; the gap between the two is the work still open. For an SVG whose x is the day
    // (0 to n - 1) and y the distance from the top of the scale (top - count).
    get burn() {
        const n = 28;
        const days = Array.from({ length: n }, (_, i) => {
            const day = this.dayFrom(i - n + 1);
            return { day, total: this.work.filter((t) => t.createdAt.slice(0, 10) <= day).length, done: this.work.filter((t) => t.completedAt && t.completedAt.slice(0, 10) <= day).length };
        });
        const most = Math.max(...days.map((d) => d.total));
        const top = [2, 4, 6, 8, 10, 20, 30, 40, 50, 100, 200, 500].find((s) => s >= most) || Math.ceil(most / 1000) * 1000;
        const line = (k) => days.map((d, i) => `${i ? 'L' : 'M'}${i} ${top - d[k]}`).join('');
        const area = (k) => `${line(k)}L${n - 1} ${top}L0 ${top}Z`;
        return { n, days, top, totalLine: line('total'), totalArea: area('total'), doneLine: line('done'), doneArea: area('done') };
    },
    // Project: what each member was given and has done (tasks and story points), what is overdue or due soon, and their
    // share of the work: of the story points, or of the tasks while nobody uses points. With Updates and Comments it is
    // the Contribution table (BR08.02): someone who left keeps a row as a former member; "Unassigned" shows while a task
    // has nobody. w = story points bar against the most.
    get team() {
        const w = this.teamWork;
        const p = this.st.project(this.code) || {};
        const counts = p.counts || {};
        const sum = (list) => list.reduce((s, t) => s + this.pts(t), 0);
        const whole = this.usesPoints ? sum(w) : w.length;
        const row = (name, list) => {
            const done = list.filter((t) => t.status === 'done');
            const points = sum(list);
            const share = whole ? Math.round(((this.usesPoints ? points : list.length) / whole) * 100) : 0;
            const [updates, comments] = counts[name] || [0, 0];
            return { name, list, done, points, donePts: sum(done), share, updates, comments, former: (p.former || []).includes(name), late: list.filter((t) => this.st.isOverdue(t)), soon: list.filter((t) => this.dueSoon(t)) };
        };
        const names = [...new Set([...this.st.members(this.code), ...(p.former || []), ...w.map((t) => t.assignee).filter(Boolean)])];
        const rows = [...names.map((n) => row(n, w.filter((t) => t.assignee === n))), row('', w.filter((t) => !t.assignee))].filter((r) => r.name || r.list.length);
        const most = Math.max(1, ...rows.map((r) => r.points));
        const total = { ...row('Total', w), updates: rows.reduce((s, r) => s + r.updates, 0), comments: rows.reduce((s, r) => s + r.comments, 0) };
        return { rows: rows.map((r) => ({ ...r, w: (r.points / most) * 100 })), total, unsized: w.filter((t) => !this.pts(t)) };
    },
    // Export CSV of the table (UC08.02, BR13.13): the same numbers as on screen, one row per person, then Total.
    exportTeam() {
        const head = ['Member', 'Former member', 'Assigned', 'Done', ...(this.usesPoints ? ['Story points done'] : []), 'Updates', 'Comments'];
        const line = (r) => [r.name || 'Unassigned', r.former ? 'yes' : '', r.list.length, r.done.length, ...(this.usesPoints ? [r.donePts] : []), r.updates, r.comments];
        const file = this.st.csv('contribution ' + this.st.pname(this.code), [head, ...this.team.rows.map(line), line(this.team.total)]);
        this.$dispatch('app-toast', 'Downloaded ' + file);
    },
    // Export evidence (UC08.02): a printable page the server renders (ProjectController::exportContribution).
    exportEvidence() {
        window.open(this.evidenceUrl, '_blank');
    },
    // A member's name opens their tasks and a way to their lines in Activity (UC08.02 step 3).
    showActivity(name) {
        this.actWho = name || '';
        this.opts = this.panel = null;
        this.act = true;
    },
    // Project: open milestones, soonest first, with the tasks they still wait for. At risk: it waits for an open task
    // and is due within 7 days, or a task it waits for is overdue or due on or after its day (the Timeline's red arrow).
    // why: the reason, shown under it.
    get milestoneRows() {
        const days = (due) => dayNum(due) - dayNum(iso(this.st.now));
        return this.tasks
            .filter((t) => t.milestone && t.status !== 'done')
            .sort((a, b) => (a.due || '~').localeCompare(b.due || '~'))
            .map((m) => {
                const wait = this.st.waitingFor(m);
                const late = wait.find((b) => this.st.isOverdue(b));
                const after = wait.find((b) => this.st.conflict(m, b));
                const near = !!m.due && days(m.due) <= 7;
                const n = wait.length + (wait.length === 1 ? ' task' : ' tasks');
                const why = !wait.length
                    ? 'Nothing left to wait for'
                    : late
                      ? '“' + late.title + '” is overdue'
                      : after
                        ? '“' + after.title + '” is due ' + (after.due.slice(0, 10) === m.due.slice(0, 10) ? 'the same day' : 'after it')
                        : near && days(m.due) >= 0
                          ? (days(m.due) ? 'Due in ' + days(m.due) + (days(m.due) === 1 ? ' day' : ' days') : 'Due today') + ', waiting for ' + n
                          : 'Waiting for ' + n;
                const state = this.st.isOverdue(m) ? 'overdue' : wait.length && (late || after || near) ? 'risk' : '';
                return { m, n: wait.length, why, state };
            });
    },
    // A number, a bar or a cell opens the tasks behind it, like Asana's "Chart data".
    openDrill(title, list, person) {
        this.drill = { title, ids: list.map((t) => t.id), person };
    },
    // The list keeps the tasks it was opened with, so completing one here does not make it vanish. Open ones first by
    // due date (no date last), then the completed ones, latest first.
    get drillTasks() {
        const due = (t) => (t.due ? +this.st.dueDate(t.due) : Infinity);
        const done = (t) => t.status === 'done';
        const list = this.drill ? this.drill.ids.map((id) => this.st.get(id)).filter(Boolean) : [];
        return list.sort((a, b) => done(a) - done(b) || (done(a) ? b.completedAt.localeCompare(a.completedAt) : due(a) - due(b) || 0));
    },
});
