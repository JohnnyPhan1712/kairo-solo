// taskView: chọn nhiều việc, thanh thao tác hàng loạt (Đợt 20), hàng đang chọn bằng bàn phím (phím tắt nhóm 2).
import { iso, MONTHS, dayNum, dayIso, listOrder } from './helpers.js';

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
    // Thứ tự hàng cho con trỏ bàn phím (phím tắt nhóm 2): List tính cả việc con đang mở, như đang vẽ
    get cursorOrder() {
        if (this.type !== 'list') return this.visibleOrder;
        const shut = (k) => (this.groupKey !== 'none' || k.includes('/')) && this.collapsed.some((c) => String(c) === k);
        const open = (t) => (t.subtasks.length && this.subsOpen(t) ? this.st.subsOf(t).map((s) => this.st.get(s.id)).filter(Boolean) : []);
        return listOrder(this.groups, shut, open);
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
    // ---- hàng đang chọn bằng bàn phím (phím tắt nhóm 2, như Asana; phím ở modules/shortcuts.js): pick là hàng tô viền.
    // ↑/↓ đi theo cursorOrder, panel đang mở thì mở theo; Shift+↑/↓ chọn đúng dải từ selAt tới con trỏ (như Asana, lùi lại
    // thì bỏ hàng vừa rời). Panel đang mở việc có hàng trong List thì việc đó là con trỏ (nút Open details, chip việc cha,
    // ô tìm mở panel mà không đặt pick), không thì pick. Trả false khi không đi (phím giữ mặc định: cuộn trang).
    cursorIn(list) {
        return (this.panel !== null && list.find((x) => x.id === this.panel)) || list.find((x) => x.id === this.pick) || null;
    },
    get cursor() {
        return this.cursorIn(this.cursorOrder);
    },
    cursorBy(d, extend = false) {
        const list = this.cursorOrder;
        const i = list.indexOf(this.cursorIn(list));
        const j = i < 0 ? (d > 0 ? 0 : list.length - 1) : Math.max(0, Math.min(list.length - 1, i + d));
        const t = list[j];
        if (!t || (j === i && (!extend || this.sel.length))) return false;
        if (!extend) return this.cursorTo(t), true;
        if (!this.sel.length || !list.some((x) => x.id === this.selAt)) this.selAt = list[i]?.id ?? t.id;
        const a = list.findIndex((x) => x.id === this.selAt);
        this.sel = list.slice(Math.min(a, j), Math.max(a, j) + 1).map((x) => x.id);
        this.panel = null;
        this.pick = t.id;
        this.scrollRow(t);
        return true;
    },
    cursorTo(t) {
        this.sel = [];
        this.pick = this.selAt = t.id;
        if (this.panel !== null) this.panel = t.id;
        this.scrollRow(t);
    },
    scrollRow(t) {
        this.$nextTick(() => [...document.querySelectorAll(`[data-row="${t.id}"]`)].find((el) => el.offsetParent)?.scrollIntoView({ block: 'nearest' }));
    },
    // Hàng con (dưới việc cha) hay hàng riêng của việc (My tasks có hàng riêng cho việc con của mình)
    nested(t) {
        return !this.tasks.some((x) => x.id === t.id);
    },
    // Ctrl+Enter: hoàn thành rồi con trỏ xuống việc kế tiếp (P5); việc đã xong thì mở lại, con trỏ đứng yên. Panel đang mở
    // việc không có hàng ở đây: false để shortcuts.js hoàn thành việc của panel như trước
    completeCursor() {
        const t = this.cursor;
        if (!t || (this.panel !== null && t.id !== this.panel)) return false;
        const list = this.cursorOrder;
        const next = list[list.indexOf(t) + 1];
        if (this.st.toggleDone(t) && next) this.cursorTo(next);
        return true;
    },
    // Enter (panel đóng): sửa tên hàng đang chọn
    editCursor() {
        const t = this.cursor;
        if (!t || this.panel !== null) return false;
        this.startEdit(t, this.nested(t));
        return true;
    },
    // ---- Enter / Shift+Enter khi đang sửa tên: việc mới ngay dưới / ngay trên, cùng nhóm (P2). addAt là ô nhập chen giữa
    // các hàng: { t, above, sub } (trên hoặc dưới hàng t; sub: hàng con) hoặc { top: khóa nhóm } (đầu nhóm). Ô nhập bám vào
    // hàng cũ, không bám vào việc vừa tạo: việc mới đổi id tạm sang id thật thì hàng của nó vẽ lại, ô nhập sẽ mất focus.
    addAt: null,
    // Hàng việc con dưới việc cha (sub): việc con mới luôn đứng cuối danh sách việc con (TaskService::create), nên đưa focus
    // vào ô "Add subtask" cuối danh sách đó, chính chỗ việc mới hiện ra. Hàng riêng của việc con (My tasks): việc mới thường.
    newRow(t, above, sub) {
        this.commitEdit(t);
        if (!sub) return this.startAddAt({ t, above });
        const subs = [...document.querySelectorAll(`[data-row="${t.id}"]`)].map((el) => el.offsetParent && el.closest('[aria-label^="Subtasks of"]')).find(Boolean);
        this.$nextTick(() => subs?.querySelector('input[name=sub]')?.focus());
    },
    startAddAt(a) {
        this.stopEditing();
        this.addAt = a;
        this.focusIn('[data-add-at]');
    },
    groupKeyOf(g, sg) {
        return sg ? g.key + '|' + sg.key : String(g.key);
    },
    // Nhóm (và nhóm con) chứa việc t, hoặc nhóm có khóa key; list là việc của nhóm theo thứ tự hàng
    spotOf(t, key) {
        for (const g of this.groups) {
            for (const sg of g.subs || [null]) {
                const list = sg ? sg.tasks : g.tasks;
                const i = t ? list.findIndex((x) => x.id === t.id) : this.groupKeyOf(g, sg) === key ? 0 : -1;
                if (i >= 0) return { key: this.groupKeyOf(g, sg), list, i };
            }
        }
        return null;
    },
    // shift: null (blur) thì không mở ô tiếp; true/false (Shift+Enter/Enter trong ô): ô tiếp ở trên/dưới việc vừa tạo
    addHere(shift) {
        const at = this.addAt;
        const title = this.draft.trim();
        this.addAt = null;
        this.draft = '';
        if (!at || !title) return;
        const ref = at.t && this.st.get(at.t.id);
        const spot = ref ? this.spotOf(ref) : this.spotOf(null, at.top);
        if (!spot) return;
        const i = ref ? spot.i + (at.above ? 0 : 1) : 0;
        this.adding = spot.key;
        this.draft = title;
        const made = this.addTask(false, true);
        const t = made && this.st.get(made.id);
        if (!t) return;
        // sort không phải Custom: việc mới nằm theo sort
        if (this.sortKey === 'custom' && this.canOrder) {
            this.place(t, spot.list, i);
            t.placed = this.mode === 'my' ? 'myPos' : 'pos'; // organize.js gửi chỗ đứng ngay sau khi tạo
        }
        if (shift === null) return;
        const [prev, next] = [spot.list[i - 1], spot.list[i]];
        if (shift) return this.startAddAt(prev ? { t: prev, above: false } : { top: spot.key });
        if (next) return this.startAddAt({ t: next, above: true });
        this.startAdd(spot.key); // cuối nhóm: ô "Add task" sẵn có
    },
    // ---- Ctrl+↑/↓: lên/xuống một hàng, qua ranh giới nhóm; jump (Ctrl+Shift): sang đầu nhóm dưới / cuối nhóm trên (P3).
    // Đổi nhóm có toast Undo, đổi thứ tự trong nhóm thì không (Q2). Việc con: lên/xuống trong việc cha.
    // Trả false khi không dời được gì (đầu/cuối danh sách): phím giữ mặc định
    moveCursor(d, jump = false) {
        const t = this.cursor;
        if (!t || !this.canOrder) return false;
        if (this.sortKey !== 'custom') return this.st.toast('Switch to custom order to move tasks'), true;
        if (t.parent && this.nested(t)) {
            // như moveSub nhưng không đưa focus sang nút kéo (Enter sau đó vẫn sửa tên)
            const subs = this.siblings(t);
            const i = subs.findIndex((x) => x.id === t.id) + d;
            if (jump || i < 0 || i >= subs.length) return false;
            this.placeSub(t, subs.filter((x) => x.id !== t.id), i);
            return true;
        }
        const lists = this.moveLists;
        const li = lists.findIndex((l) => l.tasks.some((x) => x.id === t.id));
        if (li < 0) return false;
        const i = lists[li].tasks.findIndex((x) => x.id === t.id) + d;
        if (!jump && i >= 0 && i < lists[li].tasks.length) {
            this.place(t, lists[li].tasks, i);
            return this.scrollRow(t), true;
        }
        const to = lists[li + d];
        if (!to) return false;
        const { g, sg } = lists[li];
        const setGroup = to.g !== g;
        const setSub = to.sg && to.sg.key !== sg?.key && this.subField;
        if (!(setGroup ? this.groupField : this.subField)) return false; // nhóm không theo field (hạn, người phụ trách...): không đổi nhóm bằng phím
        // đổi cả nhóm lẫn nhóm con: field nào bị khóa thì không dời (tránh dời nửa chừng)
        const locked = [setGroup && this.groupField, setSub && this.subField].find((f) => f?.locked);
        if (locked) return this.st.toast(this.st.lockHint(locked)), true;
        const k = this.mode === 'my' ? 'myPos' : 'pos';
        this.st.undoable([t], ['values', k], () => this.movedText([t], to.g, to.sg), () => {
            if (setGroup) this.st.setValue(t, this.groupField, to.g.key === '_none' ? '' : to.g.key);
            if (setSub) this.st.setValue(t, this.subField, to.sg.key === '_none' ? '' : to.sg.key);
            this.place(t, to.tasks, d > 0 ? 0 : to.tasks.length);
        });
        this.scrollRow(t);
        return true;
    },
    // Các nhóm (nhóm con) đang mở theo thứ tự hàng, cho Ctrl+↑/↓
    get moveLists() {
        const shut = (k) => this.collapsed.some((c) => String(c) === k);
        return this.groups
            .filter((g) => this.groupKey === 'none' || !shut(String(g.key)))
            .flatMap((g) => (g.subs || [null]).filter((sg) => !sg || !shut(g.key + '/' + sg.key)).map((sg) => ({ g, sg, tasks: sg ? sg.tasks : g.tasks })));
    },
    // Tab+N: section mới ngay sau section của hàng đang chọn (P4), không có hàng thì sau section cuối
    sectionAfterCursor() {
        if (this.type !== 'list' || !this.bySection || !this.canOrder) return;
        const t = this.cursor;
        const id = t && (t.parent && this.nested(t) ? t.parent.id : t.id);
        const g = this.groups.find((x) => x.tasks.some((y) => y.id === id)) || this.groups[this.groups.length - 1];
        if (!g) return;
        this.collapsed = this.collapsed.filter((k) => k !== g.key);
        this.startSection(g.key);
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
