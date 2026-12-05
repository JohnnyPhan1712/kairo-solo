// taskView: tab Timeline (Đợt 20).
import { iso, dayNum, dayIso, TL_DAY_PX, tlAxis, tlHeader, autoDates, DATE_GROUPS } from './helpers.js';

let head = { key: null, v: null }; // tlHead: one taskView per page, so one header to keep

export default () => ({
    // ---- Timeline (tab Gantt, plan 2.5). x is in pixels from the first day drawn (tlStart, a Monday; tlAxis).
    get dayW() {
        return TL_DAY_PX[this.zoom] || TL_DAY_PX.week;
    },
    get tlAx() {
        return tlAxis(dayNum(iso(this.st.now)), this.tlDates.first, this.tlDates.last, this.dayW);
    },
    get tlStart() {
        return this.tlAx.from;
    },
    get tlDays() {
        return this.tlAx.days;
    },
    // The table: the name (272px, or dragged: cfg.timeline.widths.name) and the columns shown; folded, the names only.
    get tlLeft() {
        return this.tlNarrow ? 260 : (this.cfg.timeline?.widths?.name || 272) + this.tlShown.reduce((w, c) => w + c.w, 0);
    },
    get tlWidth() {
        return this.tlDays * this.dayW;
    },
    tlX(day) {
        return (dayNum(day) - this.tlStart) * this.dayW;
    },
    get tlNowX() {
        const n = this.st.now;
        return this.tlX(iso(n)) + ((n.getHours() * 60 + n.getMinutes()) / 1440) * this.dayW;
    },
    // The header (tlHeader), made again only when the axis or the zoom changes: several bindings read it on every render
    get tlHead() {
        const key = [this.tlStart, this.tlDays, this.zoom].join();
        if (head.key !== key) head = { key, v: tlHeader(this.tlStart, this.tlDays, this.zoom, this.dayW) };
        return head.v;
    },
    // x of each Saturday (weekends are shaded when the days are wide enough to see).
    get tlWeekends() {
        return this.dayW < 10 ? [] : Array.from({ length: Math.floor(this.tlDays / 7) }, (_, w) => (w * 7 + 5) * this.dayW);
    },
    // Rows top to bottom with their y: a group (section by default, or what Group picks), its tasks, and its
    // "Add task" row when the group is a section or a single-select option (heights match h-10 and h-9).
    get tlRows() {
        const rows = [];
        let y = 0;
        for (const g of this.groups) {
            rows.push({ key: 'g' + g.key, kind: 'group', g, y });
            y += 40;
            if (this.collapsed.includes(g.key)) continue; // folded: no task rows, so no bars or arrows for them
            // With a subgroup: a smaller heading per subgroup (same list feeds the table and the chart, so they stay in line)
            for (const sg of g.subs || [null]) {
                if (sg) {
                    rows.push({ key: 'h' + g.key + '/' + sg.key, kind: 'subgroup', g, sg, y });
                    y += 36;
                    if (this.collapsed.includes(g.key + '/' + sg.key)) continue;
                }
                for (const t of sg ? sg.tasks : g.tasks) {
                    rows.push({ key: t.id, kind: 'task', t, g, sg, y }); // g, sg: the group and subgroup, for reordering (BR04.02)
                    y += 36;
                    if (!t.subtasks.length || !this.subsOpen(t)) continue;
                    // 2026-11-22 (Asana's Gantt): a subtask is a task row of its own (bar, ends, link dots, arrows, columns),
                    // indented under its parent; sub: true keeps it out of the section order. One not yet saved (no item
                    // in the store) shows its name only. Then "Add subtask".
                    for (const s of this.subsShown(t)) {
                        const full = this.st.get(s.id);
                        rows.push(full ? { key: 's' + s.id, kind: 'task', t: full, sub: true, g, sg, y } : { key: 's' + s.id, kind: 'sub', t, s, g, y });
                        y += 36;
                    }
                    if (this.subsHidden(t)) {
                        rows.push({ key: 'ms' + t.id, kind: 'moresubs', t, g, y });
                        y += 36;
                    }
                    if (this.canOrder) {
                        rows.push({ key: 'as' + t.id, kind: 'addsub', t, g, y });
                        y += 36;
                    }
                }
            }
            rows.push({ key: 'a' + g.key, kind: 'add', g, y });
            y += 36;
        }
        return rows;
    },
    // The tasks and their subtasks (the ones in the store), for a group's bracket
    tlFamily(list) {
        return list.flatMap((t) => [t, ...t.subtasks.map((s) => this.st.get(s.id)).filter(Boolean)]);
    },
    // A bar from the first to the last day, or the centre of a milestone's diamond (ms); null without a due date.
    tlBar(t) {
        const s = this.st.span(t);
        if (!s) return null;
        if (t.milestone) return { ms: true, x: this.tlX(s.to) + this.dayW / 2 };
        const x = this.tlX(s.from);
        return { x, w: Math.max(this.tlX(s.to) + this.dayW - x, 6) };
    },
    get tlToday() {
        return iso(this.st.now);
    },
    // G4: the Baseline day for the house date picker (x-model); '' = none
    get tlBaseDay() {
        return this.tlOpts.baseline || '';
    },
    set tlBaseDay(v) {
        this.setTl({ baseline: v || null });
    },
    // G5: Options > Dependency settings > Auto-schedule tasks: a task added on the Gantt takes dates from the task above
    // it in its group (autoDates); not for milestones, nor when grouped by a date (Asana)
    tlAutoOn(ms) {
        return this.type === 'timeline' && this.mode === 'project' && this.tlOpts.autoSchedule && !ms && this.groupKey !== 'due' && !DATE_GROUPS[this.groupKey];
    },
    tlAutoAfter(above) { return autoDates(above && (above.due || ''), this.tlToday, this.project.workDays === 'business'); },
    tlAutoDates(t) {
        if (!this.tlAutoOn(t.milestone)) return;
        // the last other task of its group, as tlAutoNext previews (with a Sort the new task may not land last)
        const list = this.groups.find((g) => g.tasks.some((x) => x.id === t.id))?.tasks || [];
        const d = this.tlAutoAfter(list.filter((x) => x.id !== t.id).at(-1));
        if (d) Object.assign(this.st.get(t.id), d);
    },
    // The dates the task being typed in group g's Add task row will get (a grey preview); null when none
    tlAutoNext(g) {
        const d = this.adding === g.key && this.tlAutoOn(this.addMs) && this.tlAutoAfter(g.tasks.at(-1));
        return d ? { label: this.st.fmtSpan(d), x: this.tlX(d.start), w: (dayNum(d.due) - dayNum(d.start) + 1) * this.dayW } : null;
    },
    // G4: the task's dates on the baseline day as a thin grey bar (a diamond for a milestone); null when it had none
    tlBaseBar(t) {
        const b = this.tlOpts.showBaseline !== false && this.tlBase[t.id];
        const s = b && this.st.span(b);
        if (!s) return null;
        const x = this.tlX(s.from);
        const label = 'Baseline (' + this.st.fmtDue(this.tlOpts.baseline) + '): ' + (b.start ? this.st.fmtSpan(b) : this.st.fmtDue(b.due)); // not "Yesterday": a fixed day
        return t.milestone ? { ms: true, x: this.tlX(s.to) + this.dayW / 2, label } : { x, w: Math.max(this.tlX(s.to) + this.dayW - x, 6), label };
    },
    // One arrow per link, from the end of the task waited for to the start of the one that waits. With room it turns
    // down right after the first task, otherwise it loops back along the row border. bad: red (conflict).
    get tlArrows() {
        const rows = new Map(this.tlRows.filter((r) => r.kind === 'task').map((r) => [r.t.id, r])); // subtasks too
        const ends = (r) => {
            const b = this.tlBar(r.t);
            return b && (b.ms ? { out: b.x + 9, in: b.x - 9, y: r.y + 18 } : { out: b.x + b.w, in: b.x, y: r.y + 18 });
        };
        const out = [];
        for (const r of rows.values()) {
            const to = ends(r);
            for (const id of r.t.blockedBy) {
                const from = to && rows.has(id) && ends(rows.get(id));
                if (!from) continue;
                const [x1, y1, x2, y2, g] = [from.out, from.y, to.in, to.y, 8];
                const room = x2 - x1 >= 2 * g;
                const my = y1 + (y2 > y1 ? 18 : -18);
                out.push({
                    key: id + '-' + r.t.id,
                    t: r.t,
                    b: rows.get(id).t,
                    d: room ? `M${x1} ${y1}H${x1 + g}V${y2}H${x2}` : `M${x1} ${y1}H${x1 + g}V${my}H${x2 - g}V${y2}H${x2}`,
                    head: `M${x2 - 6} ${y2 - 4}L${x2} ${y2}L${x2 - 6} ${y2 + 4}Z`,
                    bad: this.st.conflict(r.t, rows.get(id).t),
                });
            }
        }
        return out;
    },
    // Drag a bar to move it, its ends to change the start or the due date (a milestone only moves). Dates follow the
    // pointer in whole days and never cross; a due time stays.
    tlDown(e, t, edge) {
        if (!this.canOrder || e.button !== 0 || e.ctrlKey || e.metaKey) return; // Ctrl/Cmd+click chọn thanh (tlOpen)
        if (edge === 'move' && this.sel.length > 1 && this.sel.includes(t.id)) return this.tlGroupDown(e, t);
        e.preventDefault();
        const s = this.st.span(t);
        const [from0, to0, time, x0] = [dayNum(s.from), dayNum(s.to), t.due.slice(10), e.clientX];
        const start0 = { start: t.start, due: t.due };
        let n = 0;
        const move = (ev) => {
            const k = Math.round((ev.clientX - x0) / this.dayW);
            if (k === n) return;
            n = k;
            const from = edge === 'end' ? from0 : edge === 'start' ? Math.min(from0 + n, to0) : from0 + n;
            const to = edge === 'start' ? to0 : edge === 'end' ? Math.max(to0 + n, from0) : to0 + n;
            t.start = from < to ? dayIso(from) : '';
            t.due = dayIso(to) + time;
        };
        const up = () => {
            removeEventListener('pointermove', move);
            removeEventListener('pointerup', up);
            this.tlDrag = null;
            if (!n) return;
            this.tlSkip = true;
            setTimeout(() => (this.tlSkip = false));
            // Kéo xong mới chụp: trả về ngày lúc nhấn rồi đặt lại ngày mới trong undoable (Undo về đúng chỗ cũ)
            const to = { start: t.start, due: t.due };
            Object.assign(t, start0);
            this.st.undoable([t], ['start', 'due'], () => '“' + t.title + '”: ' + this.st.fmtSpan(t), () => (Object.assign(t, to), this.st.touch(t)));
        };
        this.tlDrag = t.id;
        addEventListener('pointermove', move);
        addEventListener('pointerup', up);
    },
    tlOpen(e, t) {
        if (!this.tlSkip) this.rowClick(e, t, false);
    },
    // Đợt 12: kéo một thanh đang chọn thì cả nhóm dời cùng số ngày. Thả xong mới kiểm: phụ thuộc mới bị ngược
    // (việc bắt đầu trước khi việc nó chờ tới hạn) hoặc hạn mới sớm hơn khối giờ sắp tới (BR06.04) thì cả nhóm về chỗ cũ.
    tlGroupDown(e, t) {
        e.preventDefault();
        const list = this.selTasks.filter((x) => x.due);
        const orig = list.map((x) => ({ x, start: x.start, due: x.due }));
        // Đổi store bằng mirror (không sinh PATCH lẻ từng việc), lưu cả nhóm một lần bằng saveDates
        const sync = window.taskSync;
        const set = (x, start, due) => (sync.mirror(x, 'start', start), sync.mirror(x, 'due', due));
        const put = (k) =>
            orig.forEach((o) => {
                const c = { start: o.start, due: o.due };
                if (k) this.st.shiftDates(c, k);
                set(o.x, c.start, c.due);
            });
        let moved = []; // Đợt 16: việc chờ ngoài nhóm bị dời theo
        const save = async (k) => {
            put(k);
            const res = await sync.saveDates(list, k !== 0);
            if (res) return k ? (moved = res) : await sync.restoreShifted(moved), true;
            put(k ? 0 : n); // máy chủ từ chối: về như trước lần lưu này
            return false;
        };
        const before = this.depClashes(list);
        const x0 = e.clientX;
        let n = 0;
        const move = (ev) => {
            const k = Math.round((ev.clientX - x0) / this.dayW);
            if (k !== n) put((n = k));
        };
        const up = () => {
            removeEventListener('pointermove', move);
            removeEventListener('pointerup', up);
            this.tlDrag = null;
            if (!n) return;
            this.tlSkip = true;
            setTimeout(() => (this.tlSkip = false));
            const why = this.groupProblem(list, before);
            if (why) {
                put(0);
                return this.$dispatch('app-toast', { kind: 'error', text: why + ' No task was moved.' });
            }
            save(n).then((ok) => ok && this.$dispatch('app-toast', {
                text: `${list.length} tasks rescheduled` + (moved.length ? `, ${moved.length} waiting ${moved.length === 1 ? 'task' : 'tasks'} moved with them` : ''),
                undo: async () => {
                    if (!(await save(0))) throw new Error('Could not move the tasks back');
                },
                done: 'Dates restored',
            }));
        };
        this.tlDrag = t.id;
        addEventListener('pointermove', move);
        addEventListener('pointerup', up);
    },
    // Cặp "a chờ b" đang ngược ngày (khóa 'a-b'), giữa các việc trong list và việc chúng chờ hoặc chờ chúng
    depClashes(list) {
        const out = new Set();
        list.forEach((x) => {
            this.st.blockers(x).forEach((b) => this.st.conflict(x, b) && out.add(x.id + '-' + b.id));
            this.st.blocking(x).forEach((w) => this.st.conflict(w, x) && out.add(w.id + '-' + x.id));
        });
        return out;
    },
    groupProblem(list, before) {
        // Đợt 16: dự án bật dời theo thì máy chủ tự dời việc chờ, không chặn ở đây
        const shifts = (this.st.project(list[0]?.project) || {}).shift;
        const clash = shifts && shifts !== 'none' ? null : [...this.depClashes(list)].find((k) => !before.has(k));
        if (clash) {
            const [a, b] = clash.split('-').map((id) => this.st.get(+id));
            return `“${a.title}” would start before “${b.title}” is due.`;
        }
        // BR06.04: một khối giờ sắp tới kết thúc sau hạn mới
        const late = list.find((x) => this.st.blocks.some((b) => b.task === x.id && new Date(b.end) > this.st.now && new Date(b.end) > this.st.dueDate(x.due)));
        return late ? `“${late.title}” has a time block planned after its new due date.` : '';
    },
});
