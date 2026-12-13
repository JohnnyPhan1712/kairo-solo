// Thành phần nhỏ dùng ở nhiều trang: thanh Now, popover, độ rộng panel việc, bộ chọn ngày (Đợt 20).
import { pad, iso, MONTHS, weekStart } from './helpers.js';
import { api } from '../common/utils.js';
import { popManager } from '../common/popover-manager.js';

export default function register(Alpine) {
    // Thẻ Schedule ở thanh dưới góc phải (BR06.11, như Asana): mỗi khối giờ đang chạy của việc chưa xong một thẻ, đếm ngược tới hết khối;
    // xanh khi còn hơn một phần tư, vàng sau đó. Không có khối nào đang chạy: khối kế tiếp, chỉ trong 15 phút trước giờ. Khối lỡ chỉ ở
    // Schedule. Đồng hồ bắt đầu từ "now" của trang rồi chạy theo máy.
    Alpine.data('nowBar', () => ({
        clock: +Alpine.store('tasks').now,
        init() {
            const from = Date.now() - this.clock;
            const id = setInterval(() => (this.clock = Date.now() - from), 1000);
            this.destroy = () => clearInterval(id);
        },
        get plan() {
            const st = Alpine.store('tasks');
            return st.blocks
                .map((b) => ({ t: st.get(b.task), start: +new Date(b.start), end: +new Date(b.end) }))
                .filter((b) => b.t && b.t.status !== 'done' && b.end > this.clock);
        },
        get active() {
            return this.plan.filter((b) => b.start <= this.clock).sort((a, b) => a.end - b.end);
        },
        get next() {
            const b = this.plan.filter((x) => x.start > this.clock).sort((x, y) => x.start - y.start)[0];
            return b && b.start - this.clock <= 15 * 60000 ? b : null;
        },
        share(b) {
            return (b.end - this.clock) / (b.end - b.start);
        },
        left(b) {
            const s = Math.max(0, Math.floor((b.end - this.clock) / 1000));
            const p = (n) => String(n).padStart(2, '0');
            return `${Math.floor(s / 3600)}:${p(Math.floor(s / 60) % 60)}:${p(s % 60)}`;
        },
        at(b) {
            const d = new Date(b.start);
            return `${pad(d.getHours())}:${pad(d.getMinutes())}`;
        },
    }));

    // A small floating panel next to its trigger: closes on outside click and Escape, and opens upwards when
    // there is no room below (rows near the bottom of a list).
    // The panel is position: fixed so no scrolling parent (a list, the details panel) can clip it. It opens below the
    // trigger on its left edge (or its right edge for `right`), flips above when there is no room below, and is kept
    // inside the window. Scrolling or resizing closes it (see the popover and date picker templates).
    const place = (c, tries = 0) => {
        const p = c.$refs.pop;
        // x-show (and the date picker's x-if) only puts the panel there on the next animation frame: measure it once it is there.
        if (!p?.offsetWidth) return tries < 3 && requestAnimationFrame(() => c.open && place(c, tries + 1));
        const a = c.$root.getBoundingClientRect();
        const w = p.offsetWidth;
        const h = p.offsetHeight + (c.extraH || 0); // bộ chọn ngày: tính cả mục Repeats có thể bật thêm
        const left = Math.max(8, Math.min(c.right ? a.right - w : a.left, innerWidth - w - 8));
        const below = innerHeight - a.bottom - 14;
        const above = a.top - 14;
        // Chọn hướng một lần lúc mở. Bật lên trên thì neo mép dưới (bottom) để bảng cao lên hay thấp đi chỉ giãn lên trên,
        // không nhảy.
        // Không đủ chỗ cả trên lẫn dưới cho bản dài nhất (bộ chọn ngày: kể cả mục Repeats): đặt bảng trong cửa sổ sao cho bản dài
        // nhất vẫn nằm trọn, sát nút mở nhất có thể; không cuộn bên trong (người dùng chốt)
        if (h > below && h > above) {
            const top = Math.max(8, Math.min(a.bottom + 6, innerHeight - h - 8));
            c.pos = `top:${top}px;left:${left}px`;
            return;
        }
        const up = h > below;
        c.pos = (up ? `bottom:${innerHeight - a.top + 6}px` : `top:${a.bottom + 6}px`) + `;left:${left}px`;
    };

    Alpine.data('popover', (opts = {}) => ({
        open: false,
        pos: '',
        held: false, // x-popover stay: the last press was inside
        right: opts.right === true,
        stay: opts.stay === true,
        extraH: opts.extraH || 0, // chỗ chừa cho nội dung cao thêm sau khi mở (x-attach-menu: bước Attach a page)
        _pm: null,
        init() {
            this._pm = {
                root: this.$root,
                stay: this.stay,
                held: false,
                pop: () => this.$refs.pop,
                follow: () => this.follow(),
                close: () => this.close(),
            };
        },
        destroy() {
            popManager.close(this._pm);
        },
        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            if (this._pm) popManager.open(this._pm);
            this.$nextTick(() => place(this));
        },
        follow() {
            place(this);
        },
        close() {
            this.open = false;
            popManager.close(this._pm);
        },
    }));

    // 2026-11-19, như Convert to › Subtask của Asana: thanh tìm việc cha dưới thanh đầu panel (sự kiện parent-picker, detail là việc).
    // Ô trống: việc cấp trên cùng nơi đang có trong store; gõ từ 2 ký tự: GET /search (mọi việc mình thấy). Cha ở nơi khác
    // thì hỏi một dòng trước (việc đi theo dự án của cha, mất field và phụ thuộc của nơi cũ, BR02.11, BR04.04).
    const placeOf = (x) => String(x.project ?? '');
    Alpine.data('parentPicker', () => ({
        t: null,
        items: [],
        q: '',
        found: null,
        ask: null,
        hi: 0,
        open(arg) {
            const arr = Array.isArray(arg) ? arg : arg ? [arg] : [];
            const ok = arr.filter((x) => !x.subtasks?.length);
            if (!ok.length) {
                return this.$dispatch('app-toast', {
                    kind: 'error',
                    text: arr.length > 1 ? 'Selected tasks have their own subtasks. Move or remove them first.' : 'This task has its own subtasks. Move or remove them first.',
                });
            }
            Object.assign(this, { t: ok[0], items: ok, q: '', found: null, ask: null, hi: 0 });
            this.$nextTick(() => this.$refs.q?.focus());
        },
        close() {
            this.t = this.ask = null;
            this.items = [];
        },
        get multi() {
            return this.items.length > 1;
        },
        get list() {
            const st = Alpine.store('tasks'), items = this.items;
            if (!items.length) return [];
            const ids = new Set(items.map((x) => x.id));
            const sharedParent = items.every((x) => x.parent?.id && x.parent.id === items[0].parent?.id) ? items[0].parent.id : null;
            const ok = (x) => !ids.has(x.id) && x.id !== sharedParent && !x.parent;
            const sameProj = items.every((x) => x.project === items[0].project) ? items[0].project : null;
            if (this.q.trim().length < 2)
                return st.items.filter((x) => ok(x) && (sameProj === null || placeOf(x) === sameProj) && x.status !== 'done').slice(0, 8)
                    .map((x) => ({ id: x.id, title: x.title, project: x.project, milestone: x.milestone, place: st.pname(x.project) }));
            return (this.found || []).filter((x) => ok(x) && !x.archived);
        },
        async search() {
            const q = this.q.trim();
            this.hi = 0;
            if (q.length < 2) return (this.found = null);
            const r = await api('GET', '/search?type=tasks&q=' + encodeURIComponent(q)).catch(() => ({ tasks: [] }));
            if (q === this.q.trim()) this.found = r.tasks;
        },
        async pick(x) {
            const targetPlace = placeOf(x);
            if (this.items.some((i) => i.project !== targetPlace) && !this.ask) return (this.ask = x);
            const items = [...this.items];
            this.close();
            const st = Alpine.store('tasks');
            if (items.length === 1) return st.setParent(items[0], x.id);
            const done = [];
            for (const item of items) {
                const old = item.parent?.id ?? null;
                if (old === x.id) continue;
                const snap = old ? {} : { project: item.project, assignee: item.assignee, pos: item.pos, myPos: item.myPos, values: { ...item.values } };
                const res = await st.setParent(item, x.id, false);
                if (res) done.push({ item, old, snap, batch: typeof res === 'string' ? res : null });
            }
            if (!done.length) return;
            const batches = done.map((d) => d.batch).filter(Boolean);
            window.dispatchEvent(new CustomEvent('app-toast', {
                detail: {
                    text: `${done.length} ${done.length === 1 ? 'task is' : 'tasks are'} now subtasks of “${x.title}”`,
                    undo: batches.length === done.length && window.taskSync?.undoBatch
                        ? () => window.taskSync.undoBatch(...batches)
                        : async () => {
                            for (const d of [...done].reverse()) if (await st.setParent(d.item, d.old, false)) Object.assign(d.item, d.snap);
                        },
                    done: 'Undone',
                },
            }));
        },
    }));

    // Task details width (plan 4): drag the left edge from 440px to half the window; this browser keeps it (storage may
    // be off, then 440px). `full`: full screen, laid out as `layout` (Asana's view menu, kept in this browser):
    // wide = two columns (plan 8), narrow = one centred column, desc = only the title and the description.
    const PANEL_KEY = 'kairo.panel.w';
    const LAYOUT_KEY = 'kairo.panel.layout';
    Alpine.data('panelSize', () => ({
        w: 440,
        full: false,
        layout: 'wide',
        init() {
            try {
                this.w = this.fit(+localStorage.getItem(PANEL_KEY) || 440);
                this.layout = ['wide', 'narrow', 'desc'].find((l) => l === localStorage.getItem(LAYOUT_KEY)) || 'wide';
            } catch {}
        },
        get wide() {
            return this.full && this.layout === 'wide';
        },
        get descOnly() {
            return this.full && this.layout === 'desc';
        },
        setLayout(l) {
            this.layout = l;
            try {
                localStorage.setItem(LAYOUT_KEY, l);
            } catch {}
        },
        fit(w) {
            return Math.round(Math.max(440, Math.min(w, innerWidth / 2)));
        },
        vw: innerWidth, // so the 50vw limit follows a resized window
        get style() {
            return this.full ? {} : { width: `${Math.round(Math.max(440, Math.min(this.w, this.vw / 2)))}px` };
        },
        keep() {
            try {
                localStorage.setItem(PANEL_KEY, this.w);
            } catch {}
        },
        nudge(d) {
            this.w = this.fit(this.w + d);
            this.keep();
        },
        grab(e) {
            if (e.button !== 0) return;
            e.preventDefault();
            const move = (ev) => (this.w = this.fit(innerWidth - ev.clientX));
            const up = () => {
                removeEventListener('pointermove', move);
                removeEventListener('pointerup', up);
                removeEventListener('pointercancel', up);
                document.body.style.cursor = '';
                this.keep();
            };
            document.body.style.cursor = 'col-resize';
            addEventListener('pointermove', move);
            addEventListener('pointerup', up);
            addEventListener('pointercancel', up);
        },
    }));

    // Date (and optional time) picker (plan 2, like Asana's). The value is one string, '' | 'YYYY-MM-DD' |
    // 'YYYY-MM-DDTHH:MM', bound with x-model; every pick applies at once. With `task` (the due date of a task) it also
    // sets the start date (date only, BR02.06; none for a milestone) and shows the range (decision 2026-10-28). The box in
    // focus (edge) takes the next day picked. "Today" is today in the Profile's time zone (taskState.tz).
    const SLOTS = Array.from({ length: 48 }, (_, i) => `${pad(Math.floor(i / 2))}:${i % 2 ? '30' : '00'}`);
    Alpine.data('datePicker', (opts = {}) => ({
        value: '',
        open: false,
        pos: '',
        right: opts.right === true,
        withTime: opts.time !== false,
        allowPast: opts.past !== false,
        min: opts.min || null, // () => 'YYYY-MM-DD', the first day that can be picked
        max: opts.max || null, // () => 'YYYY-MM-DD', the last day that can be picked
        picked: undefined, // x-date-field: the value the user just picked (apply), so a change event fires only for picks
        ofTask: opts.task || null, // () => the task whose start date this picker also edits
        planTask: opts.planTask || null, // () => the task whose Planned date/time this picker edits
        slots: SLOTS,
        draft: { date: '', time: '', timeOn: false, start: '', startTime: '', hasStart: false, edge: 'due' },
        year: 0,
        month: 0,
        _pm: null,
        init() {
            this._pm = {
                root: this.$root,
                stay: false,
                pop: () => this.$refs.pop,
                close: () => this.close(),
            };
        },
        destroy() {
            popManager.close(this._pm);
        },
        close() {
            this.open = false;
            popManager.close(this._pm);
        },

        // Now as the wall clock of the Profile's time zone (the browser's when it has none)
        nowDate() {
            const st = Alpine.store('tasks');
            const n = new Date(st.now);
            if (!st.tz) return n;
            try {
                const p = Object.fromEntries(new Intl.DateTimeFormat('en-US', { timeZone: st.tz, hourCycle: 'h23', year: 'numeric', month: 'numeric', day: 'numeric', hour: 'numeric', minute: 'numeric' }).formatToParts(n).map((x) => [x.type, +x.value]));
                return new Date(p.year, p.month - 1, p.day, p.hour, p.minute);
            } catch {
                return n;
            }
        },
        addDays(n) {
            const d = this.nowDate();
            d.setDate(d.getDate() + n);
            return iso(d);
        },
        get today() {
            return this.addDays(0);
        },
        get tomorrow() {
            return this.addDays(1);
        },
        get monthLabel() {
            return `${MONTHS[this.month]} ${this.year}`;
        },
        // 6 weeks, from the first day of the week (Settings › Display); out: a day of the month before or after.
        get grid() {
            const ws = Alpine.store('prefs')?.weekStart ?? weekStart();
            const lead = (new Date(this.year, this.month, 1).getDay() - ws + 7) % 7;
            return Array.from({ length: 42 }, (_, i) => {
                const d = new Date(this.year, this.month, i - lead + 1);
                return { day: d.getDate(), iso: iso(d), out: d.getMonth() !== this.month };
            });
        },
        // A date field that was never set has no value yet, so read it as ''.
        get parts() {
            const v = this.value || '';
            return { date: v.slice(0, 10), time: v.length > 10 ? v.slice(11, 16) : '' };
        },
        // "Today", "Tomorrow 09:00", "Oct 25"
        get label() {
            const { date, time } = this.parts;
            if (!date) return '';
            const [y, m, d] = date.split('-').map(Number);
            const day = date === this.today ? 'Today' : date === this.tomorrow ? 'Tomorrow' : `${MONTHS[m - 1].slice(0, 3)} ${d}${y === this.nowDate().getFullYear() ? '' : ' ' + y}`;
            return time ? `${day} ${time}` : day;
        },
        // "Oct 24, 17:00", the same style as the Due date column
        get short() {
            return Alpine.store('tasks').fmtDue(this.value);
        },
        get canStart() {
            const t = this.ofTask && this.ofTask();
            return !!t && !t.milestone;
        },
        // Đợt 10: a milestone has its Due date box and, always under it, its Due time list; no Start date, no clock button
        get isMs() {
            return !!(this.ofTask && this.ofTask()?.milestone);
        },
        // Đợt 9: việc nào có hạn cũng lặp được, kể cả việc con (máy chủ bỏ lặp khi bỏ hạn)
        get canRepeat() {
            return !!(this.ofTask && this.ofTask());
        },
        setRepeat(v) {
            const t = this.ofTask && this.ofTask();
            if (t) t.repeat = v;
        },
        // Chỗ dành sẵn cho mục Repeats khi chưa bật, để place() chọn hướng một lần lúc mở, bật lên không phải nhảy
        get extraH() {
            return this.canRepeat && !this.rep.kind ? 150 : 0;
        },
        // Chuỗi lặp (TaskDates::REPEAT_RULE) tách ra: kind, days (0 = CN) của weekly, n của periodic
        get rep() {
            const [kind = '', arg = ''] = ((this.ofTask && this.ofTask()?.repeat) || '').split(':');
            return { kind, days: kind === 'weekly' ? arg.split(',').map(Number) : [], n: kind === 'periodic' ? +arg : 0 };
        },
        dow() {
            return new Date(`${this.draft.date || this.today}T00:00`).getDay();
        },
        // Nút lặp ở chân: bật thì Weekly vào thứ của hạn (như Asana), chưa có hạn thì lấy hôm nay; tắt thì bỏ lặp
        toggleRepeat() {
            if (this.rep.kind) return this.setRepeat('');
            if (!this.draft.date) {
                this.draft.date = this.today;
                this.apply();
            }
            this.setRepeat('weekly:' + this.dow());
        },
        setRepeatKind(k) {
            this.setRepeat({ daily: 'daily', weekly: 'weekly:' + this.dow(), monthly: 'monthly', yearly: 'yearly', periodic: 'periodic:7' }[k]);
        },
        // Bỏ chọn thứ cuối cùng thì giữ lại (weekly cần ít nhất một thứ)
        toggleDay(d) {
            const s = new Set(this.rep.days);
            s.has(d) ? s.delete(d) : s.add(d);
            if (s.size) this.setRepeat('weekly:' + [...s].sort().join(','));
        },
        setPeriod(n) {
            this.setRepeat('periodic:' + Math.max(1, Math.min(999, Math.round(+n) || 1)));
        },
        // Ô lịch là một lần lặp tới (sau hạn)
        repeatHit(c) {
            const { kind, days } = this.rep;
            const d = this.draft.date;
            if (!kind || !d || c.iso <= d) return false;
            if (kind === 'daily') return true;
            if (kind === 'weekly') return days.includes(new Date(`${c.iso}T00:00`).getDay());
            if (kind === 'monthly') return c.iso.slice(8) === d.slice(8);
            return kind === 'yearly' && c.iso.slice(5) === d.slice(5);
        },

        show(date) {
            const d = date ? new Date(`${date}T00:00`) : this.nowDate();
            this.year = d.getFullYear();
            this.month = d.getMonth();
        },
        toggle() {
            if (this.open) return this.close();
            const t = this.ofTask && this.ofTask();
            const st0 = Alpine.store('tasks');
            if (t && st0.colLocked(t.project, 'due')) return this.$dispatch('app-toast', { kind: 'error', text: st0.colHint(t.project, 'due') }); // Đợt 20
            const pt = this.planTask && this.planTask();
            if (pt) {
                const ahead = Alpine.store('tasks').plan(pt).ahead;
                const d = ahead ? iso(new Date(ahead.start)) : (this.parts.date || '');
                const tm = ahead ? `${pad(new Date(ahead.start).getHours())}:${pad(new Date(ahead.start).getMinutes())}` : '';
                // Planned: ô giờ hiện sẵn (chọn giờ là đặt khối giờ trên Schedule)
                this.draft = { date: d, time: tm, timeOn: true, start: '', startTime: '', hasStart: false, edge: 'due' };
            } else {
                const rawStart = (t && t.start) || '';
                const start = rawStart.slice(0, 10);
                const startTime = rawStart.length > 10 ? rawStart.slice(11, 16) : '';
                this.draft = { ...this.parts, timeOn: !!this.parts.time || !!startTime, start, startTime, hasStart: !!start, edge: 'due' };
            }
            this.show(this.draft.date);
            this.open = true;
            if (this._pm) popManager.open(this._pm);
            this.$nextTick(() => place(this));
        },
        // The draft becomes the value (and the task's start date) at once. A start date on or after the due date is dropped.
        apply() {
            const d = this.draft;
            const max = this.max && this.max(); // '' = không giới hạn
            if (max && d.date > max) d.date = max;
            const min = this.min && this.min();
            if (min && d.date && d.date < min) d.date = min;
            const pt = this.planTask && this.planTask();
            if (pt) {
                if (d.date && this.withTime && d.time) {
                    this.value = '';
                    Alpine.store('tasks').scheduleAt(pt, `${d.date}T${d.time}`);
                } else {
                    this.value = d.date || '';
                    pt.planned = this.value;
                    Alpine.store('tasks').touch(pt);
                }
                return;
            }
            this.value = d.date ? (this.withTime && d.time ? `${d.date}T${d.time}` : d.date) : '';
            this.picked = this.value;
            const t = this.ofTask && this.ofTask();
            if (t) {
                t.due = this.value; // directly too, so the start date never meets the old due date (the BR02.06 check clears it)
                t.start = d.date && d.hasStart && d.start && d.start < d.date ? (d.timeOn && d.startTime ? `${d.start}T${d.startTime}` : d.start) : '';
            }
        },
        // The start box in focus: the day is the start date (the due date moves up to it if earlier), then the due box
        // takes focus. Otherwise the day is the due date (a later start date comes down to it).
        pick(date, edge = this.draft.edge) {
            const d = this.draft;
            if (d.hasStart && edge === 'start') {
                d.start = date;
                if (!d.date || d.date < date) d.date = date;
                d.edge = 'due';
            } else {
                d.date = date;
                if (d.hasStart && d.start > date) d.start = date;
            }
            this.show(date);
            this.apply();
        },
        // "30/10/26" in a box
        dmy(date) {
            return date ? `${date.slice(8, 10)}/${date.slice(5, 7)}/${date.slice(2, 4)}` : '';
        },
        // A date typed in a box: DD/MM/YY or DD/MM/YYYY. Empty removes it; anything else puts the box back.
        typed(edge, el) {
            const text = el.value.trim();
            if (!text) return edge === 'start' ? this.removeStart() : this.clear(false);
            const m = text.match(/^(\d{1,2})[/.-](\d{1,2})[/.-](\d{2}|\d{4})$/);
            const date = m && `${m[3].length === 2 ? '20' + m[3] : m[3]}-${pad(+m[2])}-${pad(+m[1])}`;
            if (!date || iso(new Date(date + 'T00:00')) !== date || this.off({ iso: date })) return (el.value = this.dmy(edge === 'start' ? this.draft.start : this.draft.date));
            this.pick(date, edge);
        },
        addStart() {
            Object.assign(this.draft, { hasStart: true, start: '', startTime: '', edge: 'start' });
            this.$nextTick(() => this.$refs.pop.querySelector('[aria-label^="Start date"]')?.focus());
        },
        removeStart() {
            Object.assign(this.draft, { hasStart: false, start: '', startTime: '', edge: 'due' });
            this.apply();
        },
        toggleTime() {
            this.draft.timeOn = !this.draft.timeOn;
            if (!this.draft.timeOn && (this.draft.time || this.draft.startTime)) {
                this.draft.time = '';
                this.draft.startTime = '';
                this.apply();
            }
        },
        setTime(time) {
            this.draft.time = time;
            if (time && !this.draft.date) this.draft.date = this.today;
            this.apply();
        },
        setStartTime(time) {
            this.draft.startTime = time;
            this.apply();
        },
        // A day between the two ends of the range, and the ends themselves
        inRange(c) {
            const d = this.draft;
            return d.hasStart && !!d.start && c.iso > d.start && c.iso < d.date;
        },
        isEnd(c) {
            const d = this.draft;
            return c.iso === d.date || (d.hasStart && c.iso === d.start);
        },
        step(n) {
            const m = new Date(this.year, this.month + n, 1);
            this.year = m.getFullYear();
            this.month = m.getMonth();
        },
        off(c) {
            const max = this.max && this.max(); // '' = không giới hạn (việc chưa có hạn)
            const min = this.min && this.min();
            return (!this.allowPast && c.iso < this.today) || (!!max && c.iso > max) || (!!min && c.iso < min);
        },
        // Clear: no start date, due date or time (the ✕ of the due box keeps the picker open).
        clear(close = true) {
            const pt = this.planTask && this.planTask();
            if (pt && close) {
                Object.assign(this.draft, { date: '', time: '', start: '', startTime: '', hasStart: false, edge: 'due', timeOn: false });
                this.value = '';
                Alpine.store('tasks').clearPlan(pt);
                this.close();
                return;
            }
            Object.assign(this.draft, { date: '', time: '', start: '', startTime: '', hasStart: false, edge: 'due', timeOn: close ? false : this.draft.timeOn });
            this.apply();
            if (close) this.close();
        },
    }));
}
