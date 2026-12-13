// taskView: tab Calendar (Đợt 20).
import { iso, MONTHS, WEEKDAYS, DAY, dayNum, dayIso, reduceMotion, mondayOf, CAL_LANES, calFold, toastOf } from './helpers.js';

// C1: Month scrolls on and on like Asana's, drawing CAL_WEEKS weeks from CAL_BEFORE weeks before the one it is drawn around
const CAL_BEFORE = 6;
const CAL_WEEKS = 18;
let calHold = 0; // > 0 while the Calendar scrolls on its own (calGo): the month in the title stays as set

export default () => ({
    // ---- Calendar (plan 2.4): tasks on their due date, a week or a month at a time, Monday first like Schedule.
    // The zoom is part of the view's config; the shown week or month is not.
    get zoom() {
        return this.cfg.zoom || 'week';
    },
    get calDays() {
        const ws = window.Alpine?.store?.('prefs')?.weekStart; // đăng ký phụ thuộc reactive khi đổi Settings › Display › First day of the week
        void ws;
        if (this.zoom === 'month') {
            const w = this.calWin || this.calWinAt(this.calAt);
            const today = iso(this.st.now);
            const m = this.calAt.slice(0, 7);
            return Array.from({ length: w.n * 7 }, (_, i) => {
                const d = dayIso(w.from + i);
                return { iso: d, day: +d.slice(8), wd: WEEKDAYS[(w.from + i + 4) % 7], today: d === today, out: d.slice(0, 7) !== m, first: d.endsWith('-01') && MONTHS[+d.slice(5, 7) - 1] };
            });
        }
        const a = new Date(this.calAt + 'T00:00');
        const first = this.zoom === 'week' ? mondayOf(a) : mondayOf(new Date(a.getFullYear(), a.getMonth(), 1));
        const last = this.zoom === 'week' ? 7 : Math.ceil((Math.round((new Date(a.getFullYear(), a.getMonth() + 1, 0) - first) / DAY) + 1) / 7) * 7;
        const today = iso(this.st.now);
        return Array.from({ length: last }, (_, i) => {
            const d = new Date(first.getFullYear(), first.getMonth(), first.getDate() + i);
            return { iso: iso(d), day: d.getDate(), wd: WEEKDAYS[d.getDay()], today: iso(d) === today, out: this.zoom === 'month' && d.getMonth() !== a.getMonth() };
        });
    },
    // Weekends get narrower columns, like Asana (Options > Layout options can turn it off).
    get calCols() {
        if (!this.calOpts.narrowWeekends) return 'grid-template-columns: repeat(7, minmax(8.5rem, 1fr))';
        const sunFirst = (window.Alpine?.store?.('prefs')?.weekStart ?? window.kairoPrefs?.weekStart) === 0;
        return sunFirst
            ? 'grid-template-columns: minmax(7rem, 0.7fr) repeat(5, minmax(8.5rem, 1fr)) minmax(7rem, 0.7fr)'
            : 'grid-template-columns: repeat(5, minmax(8.5rem, 1fr)) repeat(2, minmax(7rem, 0.7fr))';
    },
    get calTitle() {
        const days = this.calDays;
        const [a, b] = this.zoom === 'week' ? [days[0].iso, days[6].iso] : [this.calAt, this.calAt];
        const name = (s) => MONTHS[+s.slice(5, 7) - 1];
        return a.slice(0, 7) === b.slice(0, 7) ? `${name(a)} ${a.slice(0, 4)}` : `${name(a)} – ${name(b)} ${b.slice(0, 4)}`;
    },
    get zooms() {
        return this.type === 'timeline' ? { day: 'Days', week: 'Weeks', month: 'Months', quarter: 'Quarters', half: 'Half-year', year: 'Years' } : { week: 'Week', month: 'Month' };
    },
    // Gantt's − and +: the next zoom out or in (null at the end)
    zoomBy(n) {
        const keys = Object.keys(this.zooms);
        return keys[keys.indexOf(this.zoom) + n] || null;
    },
    // Timeline: the day in the middle stays in the middle (G1: kept in tlMid, so a zoom where the chart cannot scroll
    // that far does not move it).
    setZoom(z) {
        this.cfg.zoom = z;
        if (this.type === 'timeline') this.tlRecenter();
        else if (z === 'month') this.calGo(this.calAt);
    },
    // ---- C1: Month scrolls on. The weeks drawn (calWin, { from: day number of a Monday, n }) are drawn again around the
    // week at the top when the scroll comes near either end, so the page never holds more than CAL_WEEKS weeks.
    calWinAt(day) {
        return { from: dayNum(iso(mondayOf(new Date(day + 'T00:00')))) - 7 * CAL_BEFORE, n: CAL_WEEKS };
    },
    // The week at the top of the scroll box (under the weekday names) and how far it sits above or below that line
    calTop() {
        const box = this.$refs.cal;
        const line = box.getBoundingClientRect().top + box.firstElementChild.offsetHeight;
        const el = [...box.querySelectorAll('[data-week]')].find((e) => e.getBoundingClientRect().bottom > line + 1);
        return el && { day: el.dataset.week, off: el.getBoundingClientRect().top - line };
    },
    // Draw the weeks around day and put its week off px below the top line (0: at the top)
    calShow(day, off = 0) {
        this.calWin = this.calWinAt(day);
        this.$nextTick(() => {
            const box = this.$refs.cal;
            const el = box?.querySelector(`[data-week="${iso(mondayOf(new Date(day + 'T00:00')))}"]`);
            if (el) box.scrollTop += el.getBoundingClientRect().top - box.getBoundingClientRect().top - box.firstElementChild.offsetHeight - off;
        });
    },
    // Today, ‹ › (Asana): day's week at the top, its month in the title
    calGo(day) {
        calHold++;
        this.calAt = day.slice(0, 8) + '01';
        this.calShow(day);
        setTimeout(() => calHold--, 150);
    },
    // Scrolled: the title takes the month of the top week's Sunday (so the week of a 1st names that month); near an end,
    // the weeks are drawn again around the top week, which stays where it is
    calScrolled() {
        if (this.zoom !== 'month' || !this.$refs.cal) return;
        const top = this.calTop();
        if (!top) return;
        const sun = dayIso(dayNum(top.day) + 6);
        if (!calHold && sun.slice(0, 7) !== this.calAt.slice(0, 7)) this.calAt = sun.slice(0, 8) + '01';
        const box = this.$refs.cal;
        const near = box.scrollTop < box.clientHeight || box.scrollHeight - box.scrollTop - box.clientHeight < box.clientHeight;
        if (near && this.calWinAt(top.day).from !== this.calWin?.from) this.calShow(top.day, top.off);
    },
    // The chart's width or first day changes: scroll so that tlMid is in the middle again. The browser also scrolls on
    // its own when the chart gets narrower, and scroll events come a frame later, so tlMid is held for a moment.
    tlRecenter() {
        this.tlHold++;
        this.$nextTick(() => {
            this.tlCenter();
            setTimeout(() => (this.tlCenter(), this.tlHold--), 100);
        });
    },
    tlCenter() {
        const el = this.$refs.tl;
        if (!el || this.tlMid === null) return;
        el.scrollLeft = Math.round((this.tlMid - this.tlStart) * this.dayW - (el.clientWidth - this.tlLeft) / 2);
        [this.tlVx, this.tlVw] = [el.scrollLeft, el.clientWidth];
    },
    // Calendar: the week or month before or after. Timeline: scroll a week, four weeks, a quarter, half a year or a year.
    navStep(n) {
        if (this.type === 'workload') return this.wlStep(n);
        if (this.type === 'timeline') return this.$refs.tl.scrollBy({ left: n * { day: 7, week: 28, month: 91, quarter: 182, half: 365, year: 730 }[this.zoom] * this.dayW, behavior: reduceMotion() ? 'auto' : 'smooth' });
        const a = new Date(this.calAt + 'T00:00');
        if (this.zoom === 'month') return this.calGo(iso(new Date(a.getFullYear(), a.getMonth() + n, 1))); // to the week of the 1st
        this.calAt = iso(new Date(a.getFullYear(), a.getMonth(), a.getDate() + 7 * n));
    },
    // Timeline: now a quarter of the way into the chart.
    navToday(smooth = true) {
        if (this.type === 'workload') return this.wlGo(this.wlToday);
        if (this.type !== 'timeline') return this.zoom === 'month' ? this.calGo(iso(this.st.now)) : (this.calAt = iso(this.st.now));
        const el = this.$refs.tl;
        if (!el) return;
        el.scrollTo({ left: this.tlNowX - (el.clientWidth - this.tlLeft) / 4, behavior: smooth && !reduceMotion() ? 'smooth' : 'auto' });
        this.tlSeen();
    },
    tlSeen() {
        const el = this.$refs.tl;
        if (!el) return;
        if (this.tlVx !== el.scrollLeft) this.tlVx = el.scrollLeft;
        if (this.tlVw !== el.clientWidth) this.tlVw = el.clientWidth;
        if (this.tlHold) return;
        this.tlMid = this.tabData.tlStart + (el.scrollLeft + (el.clientWidth - this.tabData.tlLeft) / 2) / this.tabData.tlDayW;
    },
    // A bar wholly out of view: -1 left of it, 1 right of it, 0 in view (or no bar)
    tlOff(t) {
        const b = this.tlBar(t);
        if (!b || !this.tlVw) return 0;
        // A milestone counts its name after the diamond (about 7px a letter), so the button never covers it
        const [x, w] = b.ms ? [b.x - 9, 36 + t.title.length * 7] : [b.x, b.w];
        return x + w < this.tlVx ? -1 : x > this.tlVx + this.tlVw - this.tabData.tlLeft ? 1 : 0;
    },
    // The grey bracket on a group's row (Asana's Gantt): from the first to the last day of its tasks with dates
    tlSpanBar(list) {
        const spans = list.map((x) => this.st.span(x)).filter(Boolean);
        if (!spans.length) return null;
        const from = spans.map((x) => x.from).sort()[0];
        const to = spans.map((x) => x.to).sort().pop();
        const fmt = (d) => this.st.fmtDue(d);
        return { x: this.tlX(from), w: this.tlX(to) - this.tlX(from) + this.tabData.tlDayW, label: from === to ? fmt(to) : fmt(from) + ' – ' + fmt(to) };
    },
    async tlCopyLink(t) {
        try {
            await navigator.clipboard.writeText(`${location.origin}${location.pathname}?task=${t.id}`);
            toastOf('Task link copied');
        } catch {
            toastOf({ kind: 'error', text: 'Could not copy to the clipboard' });
        }
    },
    // The < or > button (Asana's Gantt): scroll the bar into the middle, or its start near the left when it is too long
    tlJump(t) {
        const b = this.tlBar(t);
        const vw = this.tlVw - this.tlLeft;
        const [x, w] = b.ms ? [b.x - 9, 18] : [b.x, b.w];
        this.$refs.tl.scrollTo({ left: x - Math.max(48, (vw - w) / 2), behavior: reduceMotion() ? 'auto' : 'smooth' });
    },
    // A project's Calendar also places its subtasks with a date (2026-11-30); My tasks has mine among its tasks already.
    get calTasks() {
        return this.mode === 'project' && this.calOpts.subtasks ? this.st.items.filter((t) => t.project === this.code) : this.tasks;
    },
    // The weeks shown, each with its tasks placed in lanes: a task covers the columns from its start date (or its due
    // date) to its due date, cut at the week's edges, and takes the first lane free on all of them. Earlier and longer
    // tasks first, then by due time (a date without a time after the timed ones).
    get calWeeks() {
        const days = this.calDays;
        const spans = this.calTasks
            .filter((t) => t.due && this.match(t))
            .map((t) => ({ t, ...this.st.span(t) }))
            .sort((x, y) => x.from.localeCompare(y.from) || y.to.localeCompare(x.to) || this.st.dueDate(x.t.due) - this.st.dueDate(y.t.due));
        const weeks = [];
        for (let i = 0; i < days.length; i += 7) {
            const wk = days.slice(i, i + 7);
            const [a, b] = [wk[0].iso, wk[6].iso];
            const lanes = []; // the last column used in each lane
            const items = spans
                .filter((s) => s.from <= b && s.to >= a)
                .map((s) => {
                    const col = s.from < a ? 0 : wk.findIndex((d) => d.iso === s.from);
                    const end = s.to > b ? 6 : wk.findIndex((d) => d.iso === s.to);
                    let lane = lanes.findIndex((last) => last < col);
                    if (lane < 0) lane = lanes.length;
                    lanes[lane] = end;
                    return { t: s.t, col, span: end - col + 1, lane, cutL: s.from < a, cutR: s.to > b };
                });
            weeks.push({ days: wk, ...calFold(items, lanes.length, this.zoom === 'month' ? CAL_LANES : Infinity, this.calOpen.includes(a)) });
        }
        return weeks;
    },
    // Grid rows of a week: the day number (month) or a little space, one row per lane, the "N more" / "Show less" row,
    // then room for "Add task".
    calRows(w) {
        const more = w.more.some(Boolean) ? 'auto ' : '';
        return `${this.tabData.calCols}; grid-template-rows: ${this.tabData.calZoom === 'month' ? '2.25rem' : '0.375rem'} ${'auto '.repeat(w.lanes)}${more}minmax(2.5rem, 1fr); min-height: ${this.tabData.calZoom === 'month' ? '13rem' : '20rem'}`; // C2: a month week fits 4 tasks and "N more"
    },
    // "N more" opens the whole week row in place, "Show less" folds it back (Asana's month calendar).
    calToggle(w) {
        const key = w.days[0].iso;
        this.calOpen = w.open ? this.calOpen.filter((k) => k !== key) : [...this.calOpen, key];
    },
    // The day under the pointer (tasks lie over the days, so look through them).
    dayAt(e) {
        const el = document.elementsFromPoint(e.clientX, e.clientY).find((x) => x.dataset && x.dataset.day);
        return el ? el.dataset.day : null;
    },
    get noDate() {
        // Only open tasks: a done one needs no date (Asana's tray does the same).
        return this.tasks.filter((t) => !t.due && t.status !== 'done' && this.match(t));
    },
    // Drop on a day. A task from the "No date" tray gets that due date; a task on the calendar moves so that the day it
    // was picked up by lands there (start and due date move together; a due time stays).
    dropDay(day) {
        const t = this.st.get(this.drag);
        const n = t && t.due && day ? dayNum(day) - dayNum(this.grab || t.due) : 0;
        this.drag = this.over = this.grab = null;
        if (!t || !day || (t.due && !n)) return;
        this.st.undoable([t], ['due', 'start'], () => this.st.datesText(t), () => {
            if (t.due) this.st.shiftDates(t, n);
            else t.due = day;
            this.st.touch(t);
        });
    },
    addOnDay(day) {
        const title = this.draft.trim();
        this.adding = null;
        this.draft = '';
        if (!title) return;
        const t = this.st.create({ title, due: day, ...this.newWhere });
        this.$dispatch('app-toast', 'Added ' + (t.milestone ? 'milestone ' : '') + '“' + title + '”, due ' + this.st.fmtDue(day));
    },
});
