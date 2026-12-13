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
        return (dayNum(day) - this.tabData.tlStart) * this.tabData.tlDayW;
    },
    get tlNowX() {
        const n = this.st.now;
        return this.tlX(iso(n)) + ((n.getHours() * 60 + n.getMinutes()) / 1440) * this.tabData.tlDayW;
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
                    if (!t.subtasks.length || !this.tlSubsOpen(t)) continue;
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
    // Khi đang kéo thanh (tlPreview): dùng ngày xem trước để không sửa store giữa chừng (tránh bão PATCH).
    tlBar(t) {
        const pv = this.tlPreview?.preview?.[t.id];
        const s = this.st.span(pv ? { ...t, start: pv.start, due: pv.due } : t);
        if (!s) return null;
        const dw = this.tabData.tlDayW;
        if (t.milestone) return { ms: true, x: this.tlX(s.to) + dw / 2 };
        const x = this.tlX(s.from);
        return { x, w: Math.max(this.tlX(s.to) + dw - x, 6) };
    },
    tlDragY(t) {
        return this.tlPreview?.ids?.includes(t.id) ? this.tlPreview.dyPx || 0 : 0;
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
        const b = this.tabData.tlBaseOn && this.tlBase[t.id];
        const s = b && this.st.span(b);
        if (!s) return null;
        const dw = this.tabData.tlDayW;
        const x = this.tlX(s.from);
        const label = 'Baseline (' + this.st.fmtDue(this.tabData.tlBaseline) + '): ' + (b.start ? this.st.fmtSpan(b) : this.st.fmtDue(b.due)); // not "Yesterday": a fixed day
        return t.milestone ? { ms: true, x: this.tlX(s.to) + dw / 2, label } : { x, w: Math.max(this.tlX(s.to) + dw - x, 6), label };
    },
    // One arrow per link, from the end of the task waited for to the start of the one that waits. With room it turns
    // down right after the first task, otherwise it loops back along the row border. bad: red (conflict).
    tlArrowsOf(list) {
        const rows = new Map(list.filter((r) => r.kind === 'task').map((r) => [r.t.id, r])); // subtasks too
        const ends = (r) => {
            const b = this.tlBar(r.t);
            const dy = this.tlDragY(r.t);
            return b && (b.ms ? { out: b.x + 9, in: b.x - 9, y: r.y + 18 + dy } : { out: b.x + b.w, in: b.x, y: r.y + 18 + dy });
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
    get tlArrows() {
        return this.tlArrowsOf(this.tlRows);
    },
    // Xác định đích thả dọc khi kéo thanh Gantt (tương đương kéo hàng ở bảng trái, giữ bất biến việc cha / việc con).
    tlRowAt(clientY, moving, isSub) {
        const body = this.$refs.tlBody;
        if (!body) return null;
        const relY = clientY - body.getBoundingClientRect().top;
        const rows = this.tlRows;
        if (!rows.length) return null;
        let r = rows.find((x) => {
            const h = x.kind === 'group' ? 40 : 36;
            return relY >= x.y && relY < x.y + h;
        });
        if (!r) {
            if (relY < 0) r = rows[0];
            else r = rows[rows.length - 1];
        }
        if (!r) return null;
        const h = r.kind === 'group' ? 40 : 36;
        const frac = (relY - r.y) / h;

        if (isSub) {
            const t = moving[0];
            if (!t?.parent || r.kind !== 'task' || !r.sub || !r.t.parent) return null;
            if (r.t.id === t.id || r.t.parent.id === t.id) return null;
            return { kind: 'sub', target: r.t, after: frac > 0.5, rowKey: r.key, groupKey: r.g.key, g: r.g, sg: r.sg };
        }

        const ids = new Set(moving.map((x) => x.id));
        if (r.kind === 'task' && !r.sub) {
            if (ids.has(r.t.id)) return null;
            return { kind: 'row', target: r.t, g: r.g, sg: r.sg, after: frac > 0.5, rowKey: r.key, groupKey: r.g.key };
        }
        if (r.kind === 'task' && r.sub) {
            const parent = r.t.parent && this.st.get(r.t.parent.id);
            if (!parent || ids.has(parent.id)) return null;
            return { kind: 'row', target: parent, g: r.g, sg: r.sg, after: true, rowKey: r.key, groupKey: r.g.key };
        }
        if (r.kind === 'group') {
            if (!this.groupField) return null;
            return { kind: 'group', g: r.g, sg: null, rowKey: r.key, groupKey: r.g.key };
        }
        if (r.kind === 'subgroup') {
            if (!this.groupField && !this.subField) return null;
            return { kind: 'group', g: r.g, sg: r.sg, rowKey: r.key, groupKey: r.g.key };
        }
        if (r.kind === 'add') {
            const nonMoving = r.g.tasks.filter((x) => !ids.has(x.id));
            if (nonMoving.length) {
                return { kind: 'group-end', target: nonMoving[nonMoving.length - 1], g: r.g, sg: null, after: true, rowKey: r.key, groupKey: r.g.key };
            }
            return this.groupField ? { kind: 'group', g: r.g, sg: null, rowKey: r.key, groupKey: r.g.key } : null;
        }
        return null;
    },
    // Kiểm tra quyền đổi nhóm/thứ tự trước khi áp thả dọc trên Gantt; trả { ok, regroup, reorder, lockedMsg }
    tlCheckVertical(drop, moving) {
        if (!drop || !moving.length) return { ok: false };
        if (drop.kind === 'sub') return { ok: true, regroup: false, reorder: true };
        const regroup = moving.some((t) => (this.groupField && !drop.g.tasks.some((x) => x.id === t.id)) || (drop.sg && this.subField && !drop.sg.tasks.some((x) => x.id === t.id)));
        const locked = [this.groupField, drop.sg && this.subField].find((f) => f && f.locked);
        if (locked && regroup) return { ok: false, lockedMsg: this.st.lockHint(locked) };
        const reorder = this.sortKey === 'custom';
        return { ok: true, regroup, reorder };
    },
    // Áp thay đổi nhóm/thứ tự từ đích thả dọc (chạy trong undoable hoặc trực tiếp khi chỉ đổi thứ tự trong nhóm).
    tlApplyVertical(drop, moving) {
        if (!drop || !moving.length) return false;
        const k = this.mode === 'my' ? 'myPos' : 'pos';
        if (drop.kind === 'sub') {
            const t = moving[0];
            if (!t || t.id === drop.target.id || !drop.target.parent || t.id === drop.target.parent.id) return false;
            if (t.parent?.id !== drop.target.parent.id) {
                this.st.setParent(t, drop.target.parent.id);
                return 'reparent';
            }
            const rest = this.siblings(t).filter((x) => x.id !== t.id);
            this.placeSub(t, rest, rest.findIndex((x) => x.id === drop.target.id) + (drop.after ? 1 : 0));
            return true;
        }
        if (drop.kind === 'row' || drop.kind === 'group-end') {
            this.placeRows(drop.target, drop.g, drop.sg, moving, drop.after, k);
            return true;
        }
        if (drop.kind === 'group') {
            moving.forEach((t) => {
                if (this.groupField && !drop.g.tasks.some((x) => x.id === t.id)) this.st.setValue(t, this.groupField, this.groupValue(this.groupField, drop.g.key));
                if (drop.sg && this.subField && !drop.sg.tasks.some((x) => x.id === t.id)) this.st.setValue(t, this.subField, this.groupValue(this.subField, drop.sg.key));
            });
            if (this.sortKey === 'custom') {
                const list = (drop.sg || drop.g).tasks.filter((x) => !moving.includes(x));
                const first = list[0];
                const top = first ? first[k] - moving.length - 1 : 0;
                moving.forEach((t, j) => (t[k] = top + j + 1));
            }
            return true;
        }
        return false;
    },
    // Drag a bar to move it in 2D (dates horizontally + row/section vertically), or drag its ends to resize dates.
    // Sử dụng tlPreview (không sửa store giữa lúc kéo) để không phát PATCH giữa chừng; có setPointerCapture & pointercancel.
    tlDown(e, t, edge) {
        if (!this.canOrder || e.button !== 0 || e.ctrlKey || e.metaKey) return; // Ctrl/Cmd+click chọn thanh (tlOpen)
        if (edge === 'move' && this.sel.length > 1 && this.sel.includes(t.id)) return this.tlGroupDown(e, t);
        e.preventDefault();
        const s = this.st.span(t);
        if (!s) return;
        const el = e.currentTarget;
        const pointerId = e.pointerId;
        const [from0, to0, time, x0, y0] = [dayNum(s.from), dayNum(s.to), t.due.slice(10), e.clientX, e.clientY];
        const scroll0 = this.$refs.tl?.scrollTop || 0;
        const start0 = { start: t.start, due: t.due };
        const dueLocked = this.st.colLocked(t.project, 'due');
        const canVertical = edge === 'move';
        const isSub = !!t.parent;
        let captured = false;
        let moved = false;
        let n = 0;
        let drop = null;
        let scrollRaf = 0;
        let lastY = y0;

        const computeDates = (k) => {
            if (!k) return start0;
            const from = edge === 'end' ? from0 : edge === 'start' ? Math.min(from0 + k, to0) : from0 + k;
            const to = edge === 'start' ? to0 : edge === 'end' ? Math.max(to0 + k, from0) : to0 + k;
            return { start: from < to ? dayIso(from) : '', due: dayIso(to) + time };
        };

        const autoScroll = () => {
            scrollRaf = 0;
            if (!this.tlDrag || !canVertical) return;
            const box = this.$refs.tl;
            if (!box) return;
            const r = box.getBoundingClientRect();
            const pad = 32;
            let step = 0;
            if (lastY < r.top + 52 + pad) step = -8;
            else if (lastY > r.bottom - pad) step = 8;
            if (step) {
                box.scrollTop += step;
                drop = this.tlRowAt(lastY, [t], isSub);
                this.tlDrop = drop;
                if (this.tlPreview) this.tlPreview = { ...this.tlPreview, dyPx: lastY - y0 + (box.scrollTop - scroll0) };
                scrollRaf = requestAnimationFrame(autoScroll);
            }
        };

        const move = (ev) => {
            const dx = ev.clientX - x0;
            const dy = ev.clientY - y0 + ((this.$refs.tl?.scrollTop || 0) - scroll0);
            lastY = ev.clientY;
            if (!moved && Math.hypot(dx, dy) < 4) return;
            if (!moved) {
                moved = true;
                this.tlDrag = t.id;
                if (!captured) {
                    captured = true;
                    try { el?.setPointerCapture?.(pointerId); } catch {}
                }
            }
            const verticalActive = canVertical && Math.abs(dy) >= 18;
            drop = verticalActive ? this.tlRowAt(ev.clientY, [t], isSub) : null;
            this.tlDrop = drop;

            // Khi đang kéo dọc sang hàng khác, giữ nhẹ ngưỡng ngang nhỏ để tránh lệch 1 ngày ngoài ý muốn ở zoom nhỏ
            const allowX = !dueLocked && (!verticalActive || Math.abs(dx) >= Math.max(this.dayW * 0.5, 14));
            n = allowX ? Math.round(dx / this.dayW) : 0;
            const pv = computeDates(n);
            this.tlPreview = {
                ids: [t.id],
                dxDays: n,
                dyPx: verticalActive ? dy : 0,
                preview: { [t.id]: pv },
            };
            if (verticalActive && !scrollRaf) scrollRaf = requestAnimationFrame(autoScroll);
        };

        const cleanup = () => {
            if (scrollRaf) cancelAnimationFrame(scrollRaf);
            removeEventListener('pointermove', move);
            removeEventListener('pointerup', up);
            removeEventListener('pointercancel', cancel);
            removeEventListener('keydown', onKey);
            if (captured) {
                try { el?.releasePointerCapture?.(pointerId); } catch {}
            }
            this.tlDrag = null;
            this.tlPreview = null;
            this.tlDrop = null;
        };

        const cancel = () => {
            cleanup();
        };
        const onKey = (ev) => ev.key === 'Escape' && cancel();

        const up = () => {
            const didMove = moved;
            const dxDays = n;
            const finalDrop = drop;
            cleanup();
            if (!didMove) return;
            this.tlSkip = true;
            setTimeout(() => (this.tlSkip = false));

            if (dueLocked && !finalDrop && Math.abs(dxDays) === 0) {
                // người dùng kéo ngang khi cột ngày bị khóa
                return this.$dispatch('app-toast', this.st.colHint(t.project, 'due'));
            }

            const dateChanged = dxDays !== 0 && !dueLocked;
            const nextDates = dateChanged ? computeDates(dxDays) : null;
            const vCheck = this.tlCheckVertical(finalDrop, [t]);
            if (vCheck.lockedMsg) {
                this.$dispatch('app-toast', vCheck.lockedMsg);
                if (!dateChanged) return;
            }
            const verticalValid = !!vCheck.ok;

            // Kéo dọc trong cùng nhóm khi Sort không phải Custom order và không đổi ngày
            if (verticalValid && !vCheck.regroup && !vCheck.reorder && !dateChanged) {
                return this.orderHint();
            }

            if (verticalValid && finalDrop.kind === 'sub' && t.parent?.id !== finalDrop.target.parent.id) {
                // Đổi việc cha đi qua setParent (có batch Undo riêng); nếu đổi cả ngày thì áp ngày trước
                if (dateChanged) {
                    Object.assign(t, nextDates);
                    this.st.touch(t);
                }
                this.tlApplyVertical(finalDrop, [t]);
                return;
            }

            const k = this.mode === 'my' ? 'myPos' : 'pos';
            const needsUndo = dateChanged || (verticalValid && vCheck.regroup);
            const run = () => {
                if (dateChanged) {
                    Object.assign(t, nextDates);
                    this.st.touch(t);
                }
                if (verticalValid) this.tlApplyVertical(finalDrop, [t]);
            };

            if (!needsUndo) {
                if (verticalValid && vCheck.reorder) run();
                return;
            }

            const keys = [...(dateChanged ? ['start', 'due'] : []), ...(verticalValid ? ['values', k] : [])];
            const label = () => {
                if (dateChanged && verticalValid && vCheck.regroup) {
                    return `${this.movedText([t], finalDrop.g, finalDrop.sg)} · ${this.st.fmtSpan(t)}`;
                }
                if (verticalValid && vCheck.regroup) return this.movedText([t], finalDrop.g, finalDrop.sg);
                return '“' + t.title + '”: ' + this.st.fmtSpan(t);
            };
            this.st.undoable([t], keys, label, run);
        };

        addEventListener('pointermove', move);
        addEventListener('pointerup', up);
        addEventListener('pointercancel', cancel);
        addEventListener('keydown', onKey);
    },
    tlOpen(e, t) {
        if (!this.tlSkip) this.rowClick(e, t, false);
    },
    // Đợt 12 + 2026-12-13: kéo một thanh đang chọn thì cả nhóm dời cùng số ngày (preview trước, không sửa store giữa chừng)
    // và hỗ trợ kéo dọc chuyển nhóm / đổi thứ tự hàng cho các việc cấp một trong nhóm chọn, gom 1 toast Undo duy nhất.
    tlGroupDown(e, t) {
        e.preventDefault();
        const list = this.selTasks.filter((x) => x.due);
        const verticalMoving = this.visibleOrder.filter((x) => this.sel.includes(x.id) && !x.parent);
        const orig = list.map((x) => ({ x, start: x.start, due: x.due }));
        const sync = window.taskSync;
        const set = (x, start, due) => (sync.mirror(x, 'start', start), sync.mirror(x, 'due', due));
        const put = (k) =>
            orig.forEach((o) => {
                const c = { start: o.start, due: o.due };
                if (k) this.st.shiftDates(c, k);
                set(o.x, c.start, c.due);
            });
        const previewFor = (k) => {
            const out = {};
            orig.forEach((o) => {
                const c = { start: o.start, due: o.due };
                if (k) this.st.shiftDates(c, k);
                out[o.x.id] = c;
            });
            return out;
        };
        let moved = []; // Đợt 16: việc chờ ngoài nhóm bị dời theo
        const save = async (k) => {
            put(k);
            const res = await sync.saveDates(list, k !== 0);
            if (res) return k ? (moved = res) : await sync.restoreShifted(moved), true;
            put(k ? 0 : n); // máy chủ từ chối: về như trước lần lưu này
            return false;
        };
        const before = this.depClashes(list);
        const el = e.currentTarget;
        const pointerId = e.pointerId;
        const [x0, y0] = [e.clientX, e.clientY];
        const scroll0 = this.$refs.tl?.scrollTop || 0;
        const dueLocked = list.some((x) => this.st.colLocked(x.project, 'due'));
        let captured = false;
        let didDrag = false;
        let n = 0;
        let drop = null;

        const move = (ev) => {
            const dx = ev.clientX - x0;
            const dy = ev.clientY - y0 + ((this.$refs.tl?.scrollTop || 0) - scroll0);
            if (!didDrag && Math.hypot(dx, dy) < 4) return;
            if (!didDrag) {
                didDrag = true;
                this.tlDrag = t.id;
                if (!captured) {
                    captured = true;
                    try { el?.setPointerCapture?.(pointerId); } catch {}
                }
            }
            const verticalActive = verticalMoving.length > 0 && Math.abs(dy) >= 18;
            drop = verticalActive ? this.tlRowAt(ev.clientY, verticalMoving, false) : null;
            this.tlDrop = drop;
            const allowX = !dueLocked && (!verticalActive || Math.abs(dx) >= Math.max(this.dayW * 0.5, 14));
            n = allowX ? Math.round(dx / this.dayW) : 0;
            this.tlPreview = {
                ids: list.map((x) => x.id),
                dxDays: n,
                dyPx: verticalActive ? dy : 0,
                preview: previewFor(n),
            };
        };

        const cleanup = () => {
            removeEventListener('pointermove', move);
            removeEventListener('pointerup', up);
            removeEventListener('pointercancel', cancel);
            removeEventListener('keydown', onKey);
            if (captured) {
                try { el?.releasePointerCapture?.(pointerId); } catch {}
            }
            this.tlDrag = null;
            this.tlPreview = null;
            this.tlDrop = null;
        };
        const cancel = () => cleanup();
        const onKey = (ev) => ev.key === 'Escape' && cancel();

        const up = () => {
            const wasDrag = didDrag;
            const dxDays = n;
            const finalDrop = drop;
            cleanup();
            if (!wasDrag) return;
            this.tlSkip = true;
            setTimeout(() => (this.tlSkip = false));

            const vCheck = this.tlCheckVertical(finalDrop, verticalMoving);
            if (vCheck.lockedMsg) this.$dispatch('app-toast', vCheck.lockedMsg);
            const verticalValid = !!vCheck.ok && (vCheck.regroup || vCheck.reorder);

            if (!dxDays) {
                if (!vCheck.ok) {
                    if (dueLocked && !vCheck.lockedMsg) this.colHint(list.find((x) => this.st.colLocked(x.project, 'due')) || t, 'due');
                    return;
                }
                if (!vCheck.regroup && !vCheck.reorder) return this.orderHint();
                const k = this.mode === 'my' ? 'myPos' : 'pos';
                if (!vCheck.regroup) return this.tlApplyVertical(finalDrop, verticalMoving);
                this.st.undoable(verticalMoving, ['values', k], () => this.movedText(verticalMoving, finalDrop.g, finalDrop.sg), () => this.tlApplyVertical(finalDrop, verticalMoving));
                return;
            }

            // Kiểm tra xung đột ngày trước khi gửi PATCH /tasks/dates
            put(dxDays);
            const why = this.groupProblem(list, before);
            if (why) {
                put(0);
                return this.$dispatch('app-toast', { kind: 'error', text: why + ' No task was moved.' });
            }
            const k = this.mode === 'my' ? 'myPos' : 'pos';
            const vSnap = verticalValid ? verticalMoving.map((x) => ({ x, values: JSON.parse(JSON.stringify(x.values)), pos: x[k] })) : [];
            save(dxDays).then((ok) => {
                if (!ok) return;
                if (verticalValid) this.tlApplyVertical(finalDrop, verticalMoving);
                const dateMsg = `${list.length} tasks rescheduled` + (moved.length ? `, ${moved.length} waiting ${moved.length === 1 ? 'task' : 'tasks'} moved with them` : '');
                const text = verticalValid && vCheck.regroup ? `${this.movedText(verticalMoving, finalDrop.g, finalDrop.sg)} · ${dateMsg}` : dateMsg;
                this.$dispatch('app-toast', {
                    text,
                    undo: async () => {
                        if (!(await save(0))) throw new Error('Could not move the tasks back');
                        vSnap.forEach(({ x, values, pos }) => {
                            x.values = values;
                            x[k] = pos;
                            this.st.touch(x);
                        });
                    },
                    done: 'Undone',
                });
            });
        };

        addEventListener('pointermove', move);
        addEventListener('pointerup', up);
        addEventListener('pointercancel', cancel);
        addEventListener('keydown', onKey);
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
