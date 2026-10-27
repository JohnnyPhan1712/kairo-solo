// Components behind the shared Blade components <x-popover> and <x-date-picker> (shared file, owner: Phát).
// Copied from the mockup's tasks.js; the date picker reads the real clock instead of the mockup's fixed "now".
import { MONTHS, fmtDue, iso, pad } from './utils.js';

// The panel is position: fixed so no scrolling parent (a list, the details panel) can clip it. It opens below the
// trigger on its left edge (or its right edge for `right`), flips above when there is no room below, and is kept
// inside the window. Scrolling or resizing closes it (see the popover and date picker templates).
const place = (c, tries = 0) => {
    const p = c.$refs.pop;
    if (!p) return;
    // x-show only displays the panel on the next animation frame: measure it once it is there.
    if (!p.offsetWidth) return tries < 3 && requestAnimationFrame(() => c.open && place(c, tries + 1));
    const a = c.$root.getBoundingClientRect();
    const w = p.offsetWidth;
    const h = p.offsetHeight;
    const left = Math.max(8, Math.min(c.right ? a.right - w : a.left, innerWidth - w - 8));
    const top = a.bottom + h + 14 > innerHeight && a.top - h - 6 > 8 ? a.top - h - 6 : a.bottom + 6;
    c.pos = `top:${top}px;left:${left}px`;
};

export default function register(Alpine) {
    Alpine.data('popover', (opts = {}) => ({
        open: false,
        pos: '',
        right: opts.right === true,
        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            this.$nextTick(() => place(this));
        },
        close() {
            this.open = false;
        },
    }));

    // Date (and optional time) picker. The value is one string, '' | 'YYYY-MM-DD' | 'YYYY-MM-DDTHH:MM', bound with
    // x-model; edits happen on a draft and only reach the value on the confirm button, so Cancel throws them away.
    Alpine.data('datePicker', (opts = {}) => ({
        value: '',
        open: false,
        pos: '',
        right: opts.right === true,
        withTime: opts.time !== false,
        allowPast: opts.past !== false,
        max: opts.max || null, // () => 'YYYY-MM-DD', the last day that can be picked (a start date stops at the due date)
        draft: { date: '', time: '' },
        year: 0,
        month: 0,

        nowDate() {
            return new Date();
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
        // 6 weeks, Monday first; days outside the shown month are null (blank cells).
        get grid() {
            const lead = (new Date(this.year, this.month, 1).getDay() + 6) % 7;
            const days = new Date(this.year, this.month + 1, 0).getDate();
            return Array.from({ length: 42 }, (_, i) => {
                const day = i - lead + 1;
                return day < 1 || day > days ? null : { day, iso: `${this.year}-${pad(this.month + 1)}-${pad(day)}` };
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
            return fmtDue(this.value);
        },

        show(date) {
            const d = date ? new Date(`${date}T00:00`) : this.nowDate();
            this.year = d.getFullYear();
            this.month = d.getMonth();
        },
        toggle() {
            if (this.open) return (this.open = false);
            this.draft = { ...this.parts };
            this.show(this.draft.date);
            this.open = true;
            this.$nextTick(() => place(this));
        },
        pick(date) {
            this.draft.date = date;
            this.show(date);
        },
        pickNextWeek() {
            const dow = this.nowDate().getDay(); // 0 = Sunday; next Monday is always 1 to 7 days away
            this.pick(this.addDays(((8 - dow) % 7) || 7));
        },
        pickNextMonth() {
            const t = this.nowDate();
            const last = new Date(t.getFullYear(), t.getMonth() + 2, 0).getDate();
            this.pick(iso(new Date(t.getFullYear(), t.getMonth() + 1, Math.min(t.getDate(), last))));
        },
        step(d) {
            const m = new Date(this.year, this.month + d, 1);
            this.year = m.getFullYear();
            this.month = m.getMonth();
        },
        off(c) {
            return !!c && ((!this.allowPast && c.iso < this.today) || (!!this.max && c.iso > this.max()));
        },
        commit() {
            const { time } = this.draft;
            let date = this.draft.date || (time ? this.today : '');
            if (this.max && date > this.max()) date = this.max(); // a quick button (Next week...) can go past it
            this.value = date ? (this.withTime && time ? `${date}T${time}` : date) : '';
            this.open = false;
        },
        clear() {
            this.value = '';
            this.open = false;
        },
    }));
}
