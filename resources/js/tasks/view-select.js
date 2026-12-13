// taskView: chọn nhiều việc, thanh thao tác hàng loạt (Đợt 20, nâng cấp theo Asana 2026-12-05), hàng đang chọn bằng bàn phím (phím tắt nhóm 2).
import { fmtMins, parseMins } from '../planner-days.js';
import { iso, MONTHS, dayNum, dayIso, listOrder, fmtNumber, parseNumber, toastOf, autoInk } from './helpers.js';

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
        const open = (t) => (t.subtasks.length && this.subsOpen(t) ? this.subsShown(t).map((s) => this.st.get(s.id)).filter(Boolean) : []);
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
        this.$nextTick(() => [...document.querySelectorAll(`[data-row="${t.id}"]`)].find((el) => el.offsetParent && !el.closest('[inert]'))?.scrollIntoView({ block: 'nearest' }));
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
        const subs = [...document.querySelectorAll(`[data-row="${t.id}"]`)].map((el) => el.offsetParent && !el.closest('[inert]') && el.closest('[aria-label^="Subtasks of"]')).find(Boolean);
        this.$nextTick(() => subs?.querySelector('input[name=sub]')?.focus());
    },
    startAddAt(a) {
        if (!this.canOrder) return;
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
            if (setGroup) this.st.setValue(t, this.groupField, this.groupValue(this.groupField, to.g.key));
            if (setSub) this.st.setValue(t, this.subField, this.groupValue(this.subField, to.sg.key));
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
    // ---- Thanh chọn nhiều chuẩn Asana (2026-12-05): tổng cột số (SUM), Move group (⇅), Move project, Assign, Due date,
    // Delete, `...` (Mark complete/incomplete, Edit fields, Add collaborators, Copy task links, Convert to ›, Create dependency).
    get bulkTotals() {
        const list = this.selTasks;
        if (!list.length) return [];
        const cols = this.visibleCols.filter((c) => this.totalable(c));
        // Ưu tiên Estimated time trước, rồi Actual time, rồi các field số đang bật (tối đa 2 mục có tổng khác 0)
        const order = (c) => (c.key === 'estimate' ? 0 : c.key === 'actual' ? 1 : 2);
        const cands = [...cols].sort((a, b) => order(a) - order(b));
        if (this.type !== 'list' && !cands.some((c) => c.key === 'estimate') && list.some((t) => t.estimate > 0)) {
            cands.unshift({ key: 'estimate', label: 'Estimated time' });
        }
        const out = [];
        for (const c of cands) {
            if (out.length >= 2) break;
            if (c.key === 'estimate') {
                const sum = list.reduce((n, t) => n + (t.estimate || 0), 0);
                if (sum > 0) out.push(`Estimated time (SUM): ${this.st.fmtMins(sum)}`);
            } else if (c.key === 'actual') {
                const sum = list.reduce((n, t) => n + (this.st.timed(t) ? t.actual || 0 : 0), 0);
                if (sum > 0) out.push(`Actual time (SUM): ${this.st.fmtSpent(sum)}`);
            } else if (c.field) {
                const nums = list.map((t) => t.values[c.key]).filter((v) => v !== '' && v != null && !Number.isNaN(+v)).map(Number);
                const sum = nums.reduce((a, b) => a + b, 0);
                if (nums.length && sum !== 0) {
                    const text = c.field.format ? fmtNumber(sum, c.field.format) : (+sum.toFixed(2)).toLocaleString('en-US');
                    out.push(`${c.label} (SUM): ${text}`);
                }
            }
        }
        return out;
    },
    // Nút 1 (⇅ Move tasks between groups): đổi nhóm đang hiện trên view (Section hoặc field single-select đang Group by)
    get bulkGroupField() {
        if (this.groupField && this.groupField.type === 'single_select') {
            return this.st.fieldLocked(this.groupField) ? null : this.groupField;
        }
        return this.sectionField || null;
    },
    get bulkGroupOptions() {
        const f = this.bulkGroupField;
        if (!f) return [];
        const base = f.options.map((o) => ({ key: o.id, label: o.name, color: f.system ? null : o.color }));
        return f.system ? base : [...base, { key: '_none', label: 'No ' + f.name, color: null }];
    },
    get bulkEditableTasks() {
        return this.selTasks.filter((t) => this.st.canDoc(t.project));
    },
    bulkGroup(key, label) {
        const f = this.bulkGroupField;
        if (!f) return;
        if (f.system === 'section') return this.bulkSection(key, label);
        const list = this.selTasks.filter((t) => (f.scope === 'my' ? t.assignee === this.st.me : t.project === f.scope && this.st.canDoc(t.project)));
        if (!list.length) return;
        const val = this.groupValue(f, key);
        const n = list.length;
        this.st.undoable(list, ['values'], `${n} ${n === 1 ? 'task' : 'tasks'} moved to ${label}`, () => list.forEach((t) => this.st.setValue(t, f, val)));
    },
    bulkSection(key, label) {
        // Việc con không có section của dự án (theo việc cha); ở My tasks thì có section riêng của tôi
        const list = this.selTasks.filter((t) => this.mode === 'my' || (!t.parent && this.st.canDoc(t.project)));
        const n = list.length;
        if (n) this.st.undoable(list, ['values'], `${n} ${n === 1 ? 'task' : 'tasks'} moved to ${label}`, () => list.forEach((t) => this.st.setValue(t, this.sectionField, key)));
    },
    get bulkCanProject() {
        return this.selTasks.some((t) => !t.parent && this.st.canDoc(t.project));
    },
    get bulkProjectTargets() {
        return this.st.projects.filter((p) => !p.archived && ['owner', 'editor'].includes(p.role) && p.code !== this.code);
    },
    bulkProject(code) {
        // việc con theo dự án của việc cha; một toast Undo cho cả nhóm (kế hoạch Undo bước 6)
        const moves = this.selTasks.filter((t) => !t.parent && this.st.canDoc(t.project)).map((t) => this.st.setProject(t, code, true)).filter(Boolean);
        const n = moves.length;
        if (n) this.st.moveToast(moves, `${n} task${n === 1 ? '' : 's'} moved to ${code ? this.st.pname(code) : 'Only me'}`);
        if (this.mode === 'project') this.sel = this.sel.filter((id) => this.st.get(id)?.project === this.code);
    },
    get bulkAssignableTasks() {
        return this.selTasks.filter((t) => this.st.canDoc(t.project) && !this.st.colLocked(t.project, 'assignee'));
    },
    get bulkCanAssign() {
        return this.bulkAssignableTasks.length > 0;
    },
    get bulkDueTasks() {
        return this.selTasks.filter((t) => this.st.canDoc(t.project) && !this.st.colLocked(t.project, 'due'));
    },
    get bulkCanDue() {
        return this.bulkDueTasks.length > 0;
    },
    get bulkCanDelete() {
        return this.bulkEditableTasks.length > 0;
    },
    // Người giao được cho mọi việc có quyền đổi người phụ trách đang chọn
    get bulkPeople() {
        const lists = this.bulkAssignableTasks.map((t) => this.st.assignable(t.project));
        return lists.length ? lists[0].filter((n) => lists.every((l) => l.includes(n))) : [];
    },
    bulkAssign(name) {
        const list = this.bulkAssignableTasks;
        if (!list.length) return toastOf({ kind: 'error', text: this.selTasks[0] ? this.st.colHint(this.selTasks[0].project, 'assignee') : 'You can’t assign the selected tasks' });
        const skipped = this.selTasks.length - list.length;
        const n = list.length;
        const msg = (name ? `${n} ${n === 1 ? 'task' : 'tasks'} assigned to ${name}` : `${n} ${n === 1 ? 'task' : 'tasks'} unassigned`) + (skipped ? ` (${skipped} locked skipped)` : '');
        this.st.undoable(list, ['assignee', 'values', 'myPos', 'planned'], msg, () => list.forEach((t) => this.st.setAssignee(t, name)));
    },
    bulkSetDue(v) {
        const list = this.bulkDueTasks;
        if (!list.length) {
            if (v) (this.dueSkip = true), (this.bulkDue = '');
            return toastOf({ kind: 'error', text: this.selTasks[0] ? this.st.colHint(this.selTasks[0].project, 'due') : 'You can’t change dates on the selected tasks' });
        }
        const skipped = this.selTasks.length - list.length;
        const n = list.length;
        const msg = (v ? `${n} ${n === 1 ? 'task' : 'tasks'} due ${this.st.fmtDue(v)}` : `${n} ${n === 1 ? 'task' : 'tasks'} have no due date now`) + (skipped ? ` (${skipped} locked skipped)` : '');
        this.st.undoable(list, ['due', 'start', 'repeat'], msg, () => list.forEach((t) => {
            t.due = v;
            if (!v || (t.start && t.start.slice(0, 10) >= v.slice(0, 10))) t.start = '';
            this.st.touch(t);
        }));
        // Về rỗng để lần sau chọn lại đúng ngày này vẫn áp dụng (dueSkip: lần đổi về rỗng này không phải người chọn)
        if (v) (this.dueSkip = true), (this.bulkDue = '');
    },
    bulkDelete() {
        const ok = this.bulkEditableTasks;
        if (!ok.length) return;
        // Chọn cùng lúc việc cha và việc con: chỉ xóa việc cha (máy chủ tự xóa kèm việc con, tránh DELETE 404 thừa)
        const ids = new Set(ok.map((t) => t.id));
        const list = ok.filter((t) => !t.parent || !ids.has(t.parent.id));
        const skipped = this.selTasks.length - ok.length;
        const undos = list.map((t) => this.st.remove(t));
        this.sel = [];
        const n = list.length;
        toastOf({
            text: `${n} ${n === 1 ? 'task' : 'tasks'} deleted` + (skipped ? ` (${skipped} read-only skipped)` : ''),
            undo: async () => { for (const u of [...undos].reverse()) await u() },
            done: `${n} ${n === 1 ? 'task' : 'tasks'} restored`,
        });
    },
    get bulkAllDone() {
        return this.selTasks.length > 0 && this.selTasks.every((t) => t.status === 'done');
    },
    bulkToggleDone() {
        if (!this.bulkAllDone) return this.bulkComplete();
        const list = this.selTasks.filter((t) => t.status === 'done' && this.st.canRestore(t));
        if (!list.length) return;
        const n = list.length;
        this.st.undoable(list, ['status', 'completedAt'], n === 1 ? 'Task marked incomplete' : `${n} tasks marked incomplete`, () => list.forEach((t) => this.st.toggleDone(t, true)));
    },
    bulkComplete() {
        const list = this.selTasks.filter((t) => t.status !== 'done' && this.st.canRestore(t));
        if (list.length) this.st.doneToast(list.map((t) => this.st.toggleDone(t, true)).filter(Boolean), list.length === 1 ? 'Task completed' : `${list.length} tasks completed`);
    },
    async bulkCopyLinks() {
        const links = this.sel.map((id) => `${location.origin}${location.pathname}?task=${id}`).join('\n');
        try {
            await navigator.clipboard.writeText(links);
            toastOf(this.sel.length === 1 ? 'Task link copied' : `${this.sel.length} task links copied`);
        } catch {
            toastOf({ kind: 'error', text: 'Could not copy to the clipboard' });
        }
    },
    // ---- Edit fields (popover 2 cột neo trên thanh nổi, như Asana): Estimated time + 6 kiểu custom field
    get bulkShowEstimate() {
        return this.selTasks.length > 0 && (this.tracking || this.visibleCols.some((c) => c.key === 'estimate') || this.selTasks.some((t) => t.estimate != null));
    },
    get bulkEstLocked() {
        return this.selTasks.every((t) => !this.st.canEstimate(t));
    },
    get bulkEstState() {
        const vals = this.selTasks.map((t) => t.estimate ?? null);
        const mixed = vals.some((v) => v !== vals[0]);
        return { mixed, value: mixed ? null : vals[0], label: mixed ? 'Multiple Values' : fmtMins(vals[0]) };
    },
    bulkSetEstimate(el) {
        const m = parseMins(el.value);
        if (m !== null && !(m >= 5 && m <= 1440)) {
            const s = this.bulkEstState;
            el.value = s.mixed ? '' : fmtMins(s.value);
            return toastOf({ kind: 'error', text: 'Type an estimate between 5m and 24h, for example 45m or 1h 30m' });
        }
        const ok = this.selTasks.filter((t) => this.st.canEstimate(t));
        if (!ok.length) return toastOf({ kind: 'error', text: 'Estimated time is locked for the selected tasks' });
        const skipped = this.selTasks.length - ok.length;
        const n = ok.length;
        const msg = (m === null ? `Estimated time cleared on ${n} ${n === 1 ? 'task' : 'tasks'}` : `Estimated time set to ${fmtMins(m)} on ${n} ${n === 1 ? 'task' : 'tasks'}`) + (skipped ? ` (${skipped} locked skipped)` : '');
        this.st.undoable(ok, ['estimate'], msg, () => ok.forEach((t) => { t.estimate = m; this.st.touch(t); }));
        el.value = m === null ? '' : fmtMins(m);
    },
    get bulkEditFields() {
        const list = this.selTasks;
        if (!list.length) return [];
        const out = [];
        const addScope = (scope) => {
            if (scope !== 'my') {
                const pts = this.st.pointsField(scope);
                if (pts && list.some((t) => !t.milestone)) out.push(pts);
            }
            for (const f of this.st.scopeFields(scope).filter((x) => !x.system)) out.push(f);
        };
        if (this.mode === 'project') {
            addScope(this.code);
        } else {
            addScope('my');
            const projs = [...new Set(list.map((t) => t.project))];
            if (projs.length === 1 && projs[0]) addScope(projs[0]);
        }
        return out;
    },
    get bulkHasEditFields() {
        return this.bulkShowEstimate || this.bulkEditFields.length > 0;
    },
    bulkFieldTasks(f) {
        return this.selTasks.filter((t) => {
            if (f.system === 'points' && t.milestone) return false;
            return f.scope === 'my' ? t.assignee === this.st.me : t.project === f.scope;
        });
    },
    bulkFieldState(f) {
        const list = this.bulkFieldTasks(f);
        if (!list.length) return { mixed: false, value: f.type === 'multi_select' || f.type === 'people' ? [] : '' };
        const norm = (t) => {
            const v = t.values[f.id];
            if (f.type === 'multi_select' || f.type === 'people') return JSON.stringify([...[].concat(v || [])].filter(Boolean).sort());
            return String(v ?? '');
        };
        const first = norm(list[0]);
        const mixed = list.some((t) => norm(t) !== first);
        if (mixed) return { mixed: true, value: f.type === 'multi_select' || f.type === 'people' ? [] : '' };
        return { mixed: false, value: list[0].values[f.id] ?? (f.type === 'multi_select' || f.type === 'people' ? [] : '') };
    },
    bulkMultiMark(f, id) {
        const list = this.bulkFieldTasks(f);
        if (!list.length) return 'none';
        const hits = list.filter((t) => [].concat(t.values[f.id] || []).includes(id)).length;
        return hits === list.length ? 'all' : hits > 0 ? 'some' : 'none';
    },
    bulkSetField(f, v) {
        if (this.st.fieldLocked(f)) return toastOf({ kind: 'error', text: this.st.lockHint(f) });
        const list = this.bulkFieldTasks(f);
        if (!list.length) return;
        const n = list.length;
        this.st.undoable(list, ['values'], `${f.name} updated on ${n} ${n === 1 ? 'task' : 'tasks'}`, () => list.forEach((t) => this.st.setValue(t, f, Array.isArray(v) ? [...v] : v)));
    },
    bulkToggleMulti(f, id) {
        if (this.st.fieldLocked(f)) return toastOf({ kind: 'error', text: this.st.lockHint(f) });
        const list = this.bulkFieldTasks(f);
        if (!list.length) return;
        const remove = this.bulkMultiMark(f, id) === 'all';
        const n = list.length;
        this.st.undoable(list, ['values'], `${f.name} updated on ${n} ${n === 1 ? 'task' : 'tasks'}`, () => list.forEach((t) => {
            const cur = [].concat(t.values[f.id] || []).filter(Boolean);
            const next = remove ? cur.filter((x) => x !== id) : [...new Set([...cur, id])];
            this.st.setValue(t, f, next);
        }));
    },
    bulkAddOption(f, name) {
        name = (name || '').trim();
        if (!name || !this.st.canAddOption(f)) return;
        let o = f.options.find((x) => x.name.toLowerCase() === name.toLowerCase());
        if (!o) {
            o = { id: 'o' + Math.random().toString(36).slice(2, 7), name, color: autoInk(f.options.length) };
            window.taskSync.options(f, [...f.options, o]);
        }
        if (f.type === 'multi_select') this.bulkToggleMulti(f, o.id);
        else this.bulkSetField(f, o.id);
    },
    bulkSetNumber(f, el) {
        if (this.st.fieldLocked(f)) return;
        const v = parseNumber(el.value);
        if (v === null) {
            const s = this.bulkFieldState(f);
            el.value = s.mixed ? '' : this.st.fmtNum(f, s.value);
            return;
        }
        const val = f.system === 'points' && v !== '' ? Math.max(0, v) : v;
        this.bulkSetField(f, val);
        el.value = this.st.fmtNum(f, val);
    },
    // ---- Add collaborators (popover gọn neo trên thanh nổi, BR02.04: Commenter trở lên)
    get bulkCollabTasks() {
        return this.selTasks.filter((t) => t.project && !t.deleted && this.st.canComment(t.project));
    },
    get bulkCollabPeople() {
        const list = this.bulkCollabTasks;
        if (!list.length) return [];
        const sets = list.map((t) => this.st.members(t.project));
        return sets[0].filter((n) => sets.every((s) => s.includes(n)));
    },
    get bulkCollabCommon() {
        const list = this.bulkCollabTasks;
        if (!list.length) return [];
        return this.bulkCollabPeople.filter((n) => list.every((t) => t.collaborators.includes(n)));
    },
    bulkAddCollab(name) {
        const todo = this.bulkCollabTasks.filter((t) => !t.collaborators.includes(name));
        if (!todo.length) return;
        const n = todo.length;
        this.st.undoable(todo, ['collaborators'], `${name} added as collaborator on ${n} ${n === 1 ? 'task' : 'tasks'}`, () => todo.forEach((t) => {
            t.collaborators.push(name);
            this.st.touch(t);
        }));
    },
    bulkRemoveCollab(name) {
        const todo = this.bulkCollabTasks.filter((t) => t.collaborators.includes(name));
        if (!todo.length) return;
        const n = todo.length;
        this.st.undoable(todo, ['collaborators'], `${name} removed as collaborator on ${n} ${n === 1 ? 'task' : 'tasks'}`, () => todo.forEach((t) => {
            t.collaborators = t.collaborators.filter((x) => x !== name);
            this.st.touch(t);
        }));
    },
    // ---- Convert to › Task / Milestone / Subtask cho cả nhóm việc đang chọn
    async bulkConvertTask() {
        const list = this.selTasks.filter((t) => this.st.canDoc(t.project));
        const subs = list.filter((t) => t.parent);
        const ms = list.filter((t) => t.milestone);
        if (!subs.length && !ms.length) return;
        if (!subs.length) {
            const n = ms.length;
            return this.st.undoable(ms, ['milestone'], n === 1 ? `“${ms[0].title}” is a task again` : `${n} milestones converted to tasks`, () => ms.forEach((t) => this.st.setMilestone(t, false)));
        }
        const undoneSubs = [];
        for (const t of subs) {
            const old = t.parent?.id ?? null;
            const res = await this.st.setParent(t, null, false);
            if (res) undoneSubs.push({ t, old, batch: typeof res === 'string' ? res : null });
        }
        const undoneMs = ms.filter((t) => t.milestone);
        undoneMs.forEach((t) => this.st.setMilestone(t, false));
        const count = new Set([...undoneSubs.map((x) => x.t.id), ...undoneMs.map((t) => t.id)]).size;
        if (!count) return;
        const batches = undoneSubs.map((s) => s.batch).filter(Boolean);
        toastOf({
            text: count === 1 ? 'Converted to task' : `${count} items converted to tasks`,
            undo: async () => {
                undoneMs.forEach((t) => this.st.setMilestone(t, true));
                if (batches.length === undoneSubs.length && window.taskSync?.undoBatch) {
                    await window.taskSync.undoBatch(...batches);
                } else {
                    for (const s of [...undoneSubs].reverse()) await this.st.setParent(s.t, s.old, false);
                }
            },
            done: 'Undone',
        });
    },
    bulkConvertMilestone() {
        const list = this.selTasks.filter((t) => !t.milestone && this.st.canDoc(t.project));
        if (!list.length) return;
        const n = list.length;
        this.st.undoable(list, ['milestone', 'start'], n === 1 ? `“${list[0].title}” is now a milestone` : `${n} tasks converted to milestones`, () => list.forEach((t) => this.st.setMilestone(t, true)));
    },
    bulkConvertSubtask() {
        const list = this.selTasks.filter((t) => this.st.canDoc(t.project));
        if (!list.length) return;
        window.dispatchEvent(new CustomEvent('parent-picker', { detail: list.length === 1 ? list[0] : list }));
    },
    // List và Gantt: nối các việc đã chọn theo thứ tự hàng, việc dưới chờ việc trên (cùng dự án, BR02.11)
    get bulkCanDep() {
        const list = this.selTasks;
        if (!this.canOrder || !['list', 'timeline'].includes(this.type) || list.length < 2) return false;
        const projs = new Set(list.map((t) => t.project));
        return projs.size === 1 && !!list[0].project;
    },
    bulkDeps() {
        const list = this.visibleOrder.filter((t) => this.sel.includes(t.id));
        const errs = list.slice(1).map((t, i) => this.st.addDep(t, list[i])).filter(Boolean);
        const made = list.length - 1 - errs.length;
        toastOf(errs.length && !made ? { kind: 'error', text: errs[0] } : `${made} ${made === 1 ? 'dependency' : 'dependencies'} created${errs.length ? `, ${errs.length} skipped: ${errs[0]}` : ''}`);
    },
    // ---- Menu chuột phải thống nhất cho Task (2026-12-05, List / Board / Calendar / Gantt, chuẩn Asana)
    taskMenuAt(e, t) {
        if (!t || e.target.closest('input, textarea, [contenteditable]')) return;
        e.preventDefault();
        this.bulkPop = null;
        const multi = this.sel.includes(t.id) && this.sel.length > 1;
        if (!this.sel.includes(t.id)) this.sel = [];
        const mx = Math.max(8, Math.min(e.clientX, innerWidth - 236));
        const my = Math.max(8, Math.min(e.clientY, innerHeight - 360));
        this.taskMenu = { multi, t, x: mx, y: my, toLeft: mx > innerWidth - 450, conv: false, at: Date.now() };
    },
    fitTaskMenu(el) {
        if (!this.taskMenu || !el) return;
        const r = el.getBoundingClientRect();
        const nx = Math.max(8, Math.min(this.taskMenu.x, innerWidth - r.width - 8));
        const ny = Math.max(8, Math.min(this.taskMenu.y, innerHeight - r.height - 8));
        if (nx !== this.taskMenu.x) this.taskMenu.x = nx;
        if (ny !== this.taskMenu.y) this.taskMenu.y = ny;
        this.taskMenu.toLeft = nx + r.width + 190 > innerWidth;
    },
    taskUrl(t) {
        return `${location.pathname}?task=${t.id}`;
    },
    // Add subtask từ menu chuột phải: nếu List/Gantt đang có sẵn danh sách việc con thì mở mũi tên và focus thẳng ô nhập;
    // chưa có việc con (hoặc Board) thì mở panel và focus #sub-<id> như menu ⋯ panel
    addSubtaskFromMenu(t) {
        if (!t || t.parent || !this.st.canDoc(t.project)) return;
        if (t.subtasks.length && (this.type === 'list' || this.type === 'timeline')) {
            if (!this.subsOpen(t)) this.toggle('subFlip', t.id);
            this.$nextTick(() => {
                const sel = this.type === 'list' ? `[aria-label="Subtasks of ${CSS.escape(t.title)}"] input[name=sub]` : `input[aria-label="Add a subtask to ${CSS.escape(t.title)}"]`;
                const el = [...document.querySelectorAll(sel)].find((x) => x.offsetParent && !x.closest('[inert]'));
                if (el) return el.focus();
                this.panel = t.id;
                this.$nextTick(() => document.getElementById('sub-' + t.id)?.focus());
            });
            return;
        }
        this.panel = t.id;
        this.$nextTick(() => {
            const i = document.getElementById('sub-' + t.id);
            i?.scrollIntoView({ block: 'center' });
            i?.focus();
        });
    },
    // Create follow-up task (như Asana): mở hộp + Create › Task điền sẵn tiêu đề + link tới việc gốc trong mô tả
    followUpTask(t) {
        const href = `${location.origin}${location.pathname}?task=${t.id}`;
        window.dispatchEvent(new CustomEvent('quick-add', {
            detail: { heading: 'Create follow-up task', title: `Follow up on "${t.title}"`, project: '', description: href },
        }));
    },
    // The dates of the bar being dragged, else of the selected task (its details open, or the only one picked), like
    // Asana's Gantt: blue badges on the date axis over a grey bracket as wide as the bar, a thin line down to the bar.
    // Hovering only lights the row. Nothing while the bar is out of view. A long bar puts its start date at the left
    // and its due date at the right; a short one gets "Today – 16 Nov" at its left, cut if it does not fit.
    get tlHotBar() {
        const t = this.st.get(this.tlDrag || this.tlBarHot || this.panel || this.pick || (this.sel.length === 1 && this.sel[0]));
        const b = t && this.tlBar(t);
        if (!b || (!this.tlDrag && this.tlOff(t))) return null;
        const pv = this.tlPreview?.preview?.[t.id];
        const s = this.st.span(pv ? { ...t, start: pv.start, due: pv.due } : t);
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
        const cancel = () => {
            removeEventListener('pointermove', move);
            removeEventListener('pointerup', up);
            removeEventListener('pointercancel', cancel);
            this.tlLink = null;
        };
        const up = (ev) => {
            cancel();
            const hit = document.elementsFromPoint(ev.clientX, ev.clientY).find((x) => x.dataset && x.dataset.bar);
            const other = hit && this.st.get(+hit.dataset.bar);
            if (!other || other === t) return;
            const [waiter, blocker] = before ? [t, other] : [other, t];
            this.$dispatch('app-toast', this.st.addDep(waiter, blocker) || '“' + waiter.title + '” now waits for “' + blocker.title + '”');
        };
        addEventListener('pointermove', move);
        addEventListener('pointerup', up);
        addEventListener('pointercancel', cancel);
    },
    // A task with no date (like Asana's Gantt, Đợt 3): an outlined bar with a + follows the pointer along its row, about
    // 36px wide (one day zoomed in, a week zoomed out); a click gives the task those days as start and due date
    // (one day: a due date only, BR02.06). A milestone gets one day.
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
});
