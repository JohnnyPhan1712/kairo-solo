// taskView: chọn nhiều việc và thanh thao tác hàng loạt (Đợt 20).
import { iso, MONTHS, dayNum, dayIso } from './helpers.js';

export default () => ({
    // ---- chọn nhiều (Đợt 12, như Asana): Ctrl/Cmd+click thêm hoặc bỏ, Shift+click chọn dải (List, Timeline;
    // Board mở panel), bấm thường bỏ chọn rồi mở panel. Việc đang mở panel tính là đã chọn; chọn thì panel đóng.
    get selTasks() {
        return this.sel.map((id) => this.st.get(id)).filter(Boolean);
    },
    // Thứ tự hàng đang hiện (để chọn dải và nối phụ thuộc theo thứ tự hàng)
    get visibleOrder() {
        if (this.type === 'timeline') return this.tlRows.filter((r) => r.kind === 'task').map((r) => r.t);
        return this.groups.filter((g) => this.groupKey === 'none' || !this.collapsed.includes(g.key)).flatMap((g) => g.tasks);
    },
    pickRow(t) {
        if (!this.sel.length && this.panel && this.panel !== t.id && this.visibleOrder.some((x) => x.id === this.panel)) this.sel = [this.panel];
        this.sel = this.sel.includes(t.id) ? this.sel.filter((id) => id !== t.id) : [...this.sel, t.id];
        this.selAt = t.id;
        this.panel = null;
    },
    pickRange(t) {
        const list = this.visibleOrder;
        const [a, b] = [list.findIndex((x) => x.id === (this.selAt ?? this.panel)), list.findIndex((x) => x.id === t.id)];
        if (a < 0 || b < 0) return this.pickRow(t);
        this.sel = [...new Set([...this.sel, ...list.slice(Math.min(a, b), Math.max(a, b) + 1).map((x) => x.id)])];
        this.panel = null;
    },
    rowClick(e, t, range = true) {
        this.pick = null;
        if (e.ctrlKey || e.metaKey) return this.pickRow(t);
        if (e.shiftKey && range) return this.pickRange(t);
        this.sel = [];
        this.pick = t.id;
        this.selAt = t.id;
        this.panel = t.id;
    },
    // Có Ctrl/Cmd/Shift: chọn, kể cả khi bấm trúng nút trong ô (bắt ở pha capture nên nút không chạy); trừ ô đang gõ.
    // Board không chọn dải (range = false): Shift+click mở panel như bấm thường.
    modClick(e, t, range = true) {
        if (!(e.ctrlKey || e.metaKey || (e.shiftKey && range)) || e.target.closest('input, textarea, [contenteditable]')) return;
        e.stopPropagation();
        e.preventDefault();
        this.rowClick(e, t, range);
    },
    // Hàng List: bấm thường vào ô sửa được (data-edit), nút, ô nhập thì để chúng làm việc của mình
    listClick(e, t) {
        if (!e.target.closest('[data-edit], button, input, select, textarea, a')) this.rowClick(e, t);
    },
    // Dải xanh trên trục ngày: từ ngày đầu tới ngày cuối của các việc đang chọn
    get tlSelBand() {
        return this.tlSpanBar(this.selTasks);
    },
    // Thanh chọn nhiều: chuyển section (của nơi đang xem) hoặc dự án, giao người, đặt hạn, xóa, hoàn thành, sao chép link
    bulkSection(key, label) {
        // Việc con không có section của dự án (theo việc cha); ở My tasks thì có section riêng của tôi
        const list = this.selTasks.filter((t) => this.mode === 'my' || !t.parent);
        this.st.undoable(list, ['values'], `${list.length} tasks moved to ${label}`, () => list.forEach((t) => this.st.setValue(t, this.sectionField, key)));
    },
    bulkProject(code) {
        // việc con theo dự án của việc cha; một toast Undo cho cả nhóm (kế hoạch Undo bước 6)
        const moves = this.selTasks.filter((t) => !t.parent).map((t) => this.st.setProject(t, code, true)).filter(Boolean);
        const n = moves.length;
        if (n) this.st.moveToast(moves, `${n} task${n === 1 ? '' : 's'} moved to ${code ? this.st.pname(code) : 'Only me'}`);
        if (this.mode === 'project') this.sel = this.sel.filter((id) => this.st.get(id)?.project === this.code);
    },
    // Người giao được cho mọi việc đang chọn
    get bulkPeople() {
        const lists = this.selTasks.map((t) => this.st.assignable(t.project));
        return lists.length ? lists[0].filter((n) => lists.every((l) => l.includes(n))) : [];
    },
    bulkAssign(name) {
        const list = this.selTasks;
        this.st.undoable(list, ['assignee', 'values', 'myPos', 'planned'], name ? `${list.length} tasks assigned to ${name}` : `${list.length} tasks unassigned`, () => list.forEach((t) => this.st.setAssignee(t, name)));
    },
    bulkSetDue(v) {
        const list = this.selTasks;
        this.st.undoable(list, ['due', 'start', 'repeat'], v ? `${list.length} tasks due ${this.st.fmtDue(v)}` : `${list.length} tasks have no due date now`, () => list.forEach((t) => {
            t.due = v;
            if (!v || (t.start && t.start.slice(0, 10) >= v.slice(0, 10))) t.start = '';
            this.st.touch(t);
        }));
        // Về rỗng để lần sau chọn lại đúng ngày này vẫn áp dụng (dueSkip: lần đổi về rỗng này không phải người chọn)
        if (v) (this.dueSkip = true), (this.bulkDue = '');
    },
    bulkDelete() {
        const list = this.selTasks;
        const undos = list.map((t) => this.st.remove(t));
        this.sel = [];
        this.$dispatch('app-toast', { text: `${list.length} tasks deleted`, undo: async () => { for (const u of undos) await u() }, done: `${list.length} tasks restored` });
    },
    bulkComplete() {
        const list = this.selTasks.filter((t) => t.status !== 'done');
        if (list.length) this.st.doneToast(list.map((t) => this.st.toggleDone(t, true)), list.length === 1 ? 'Task completed' : `${list.length} tasks completed`);
    },
    async bulkCopyLinks() {
        const links = this.sel.map((id) => `${location.origin}${location.pathname}?task=${id}`).join('\n');
        try {
            await navigator.clipboard.writeText(links);
            this.$dispatch('app-toast', `${this.sel.length} task links copied`);
        } catch {
            this.$dispatch('app-toast', { kind: 'error', text: 'Could not copy to the clipboard' });
        }
    },
    // Timeline: nối các việc đã chọn theo thứ tự hàng, việc dưới chờ việc trên
    bulkDeps() {
        const list = this.visibleOrder.filter((t) => this.sel.includes(t.id));
        const errs = list.slice(1).map((t, i) => this.st.addDep(t, list[i])).filter(Boolean);
        const made = list.length - 1 - errs.length;
        this.$dispatch('app-toast', errs.length && !made ? { kind: 'error', text: errs[0] } : `${made} dependencies created${errs.length ? `, ${errs.length} skipped: ${errs[0]}` : ''}`);
    },
    // The dates of the bar being dragged, else of the selected task (its details open, or the only one picked), like
    // Asana's Gantt: blue badges on the date axis over a grey bracket as wide as the bar, a thin line down to the bar.
    // Hovering only lights the row. Nothing while the bar is out of view. A long bar puts its start date at the left
    // and its due date at the right; a short one gets "Today – 16 Nov" at its left, cut if it does not fit.
    get tlHotBar() {
        const t = this.st.get(this.tlDrag || this.tlBarHot || this.panel || this.pick || (this.sel.length === 1 && this.sel[0]));
        const b = t && this.tlBar(t);
        if (!b || (!this.tlDrag && this.tlOff(t))) return null;
        const s = this.st.span(t);
        const today = iso(this.st.now);
        const day = (d) => (d === today ? 'Today' : +d.slice(8, 10) + ' ' + MONTHS[+d.slice(5, 7) - 1].slice(0, 3));
        const [x, w] = b.ms ? [b.x - 9, 18] : [b.x, b.w];
        const row = this.tlRows.find((r) => r.kind === 'task' && r.t.id === t.id);
        const one = s.from === s.to;
        return { x, w, y: row ? row.y + 6 : 0, from: day(s.from), to: day(s.to), long: !one && w >= 150, label: one ? day(s.to) : day(s.from) + ' – ' + day(s.to) };
    },
    // Drag from the dot after a bar onto another task: that task now waits for this one. From the dot before it
    // (before = true): this task now waits for the other one.
    tlLinkDown(e, t, before = false) {
        if (!this.canOrder || e.button !== 0) return;
        e.preventDefault();
        const at = (ev) => {
            const r = this.$refs.tlChart.getBoundingClientRect();
            return [ev.clientX - r.left, ev.clientY - r.top];
        };
        const [x1, y1] = at(e);
        this.tlLink = { x1, y1, x2: x1, y2: y1 };
        const move = (ev) => ([this.tlLink.x2, this.tlLink.y2] = at(ev));
        const up = (ev) => {
            removeEventListener('pointermove', move);
            removeEventListener('pointerup', up);
            this.tlLink = null;
            const hit = document.elementsFromPoint(ev.clientX, ev.clientY).find((x) => x.dataset && x.dataset.bar);
            const other = hit && this.st.get(+hit.dataset.bar);
            if (!other || other === t) return;
            const [waiter, blocker] = before ? [t, other] : [other, t];
            this.$dispatch('app-toast', this.st.addDep(waiter, blocker) || '“' + waiter.title + '” now waits for “' + blocker.title + '”');
        };
        addEventListener('pointermove', move);
        addEventListener('pointerup', up);
    },
    // A task with no date (like Asana's Gantt, Đợt 3): an outlined bar with a + follows the pointer along its row, about
    // 36px wide (one day zoomed in, a week zoomed out); a click gives the task those days as start and due date
    // (one day: a due date only, BR06). A milestone gets one day.
    tlHover(e, t) {
        const span = t.milestone ? 1 : Math.max(1, Math.round(36 / this.dayW));
        const at = this.tlStart + Math.floor((e.clientX - this.$refs.tlChart.getBoundingClientRect().left) / this.dayW);
        const from = dayIso(at - Math.floor((span - 1) / 2));
        if (!this.tlGhost || this.tlGhost.id !== t.id || this.tlGhost.from !== from) this.tlGhost = { id: t.id, from, to: dayIso(dayNum(from) + span - 1), span };
    },
    tlSetDay(t) {
        const g = this.tlGhost;
        if (!this.canOrder || t.due || !g || g.id !== t.id) return;
        this.tlGhost = null;
        this.st.undoable([t], ['due', 'start'], () => this.st.datesText(t), () => {
            t.due = g.to;
            t.start = g.span > 1 ? g.from : '';
            this.st.touch(t);
        });
    },
    // The x on the Dates cell: no start or due date any more (the bar goes, the row takes a date again by a click).
    tlClear(t) {
        this.st.undoable([t], ['due', 'start'], '“' + t.title + '” has no dates now', () => {
            t.due = t.start = '';
            this.st.touch(t);
        });
    },
    // A task from the "No date" tray dropped on the chart: due that day.
    tlDrop(e) {
        const t = this.st.get(this.drag);
        this.drag = this.over = null;
        const x = e.clientX - this.$refs.tlChart.getBoundingClientRect().left;
        if (!this.canOrder || !t || t.due || x < 0 || e.target.closest('[data-tl-left]')) return;
        const due = dayIso(this.tlStart + Math.floor(x / this.dayW));
        this.st.undoable([t], ['due'], () => this.st.datesText(t), () => {
            t.due = due;
            this.st.touch(t);
        });
    },
});
