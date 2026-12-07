// Khối Time của Dashboard (BR08.01, BR07.01): số giờ lấy từ máy chủ theo dự án của lần ghi (gồm việc đã xóa, chuyển đi), không cộng từ store.
import { api } from '../common/utils.js';
import { fmtMins } from '../planner-days.js';
import { WEEKDAYS, dayIso, dayNum } from './helpers.js';
import { statusLabel, weekLabel } from '../modules/timesheet.js';
import { money } from './view-budget.js';

const hours = (m) => fmtMins(m) || '0h';
const short = (m) => (m ? +(m / 60).toFixed(1) + 'h' : ''); // nhãn đầu cột

// Cột của x-dash-columns từ [{ day, minutes }]; names(day, i) → { label, foot, sub }
export const columns = (days, names) => {
    const most = Math.max(1, ...days.map((d) => d.minutes));
    return days.map((d, i) => ({ key: d.day, value: d.minutes, cap: short(d.minutes), text: hours(d.minutes), h: (d.minutes / most) * 100, now: i === days.length - 1, ...names(d.day, i) }));
};

// Phút từ thứ Hai (tuần của Timesheets) tới ngày cuối, là hôm nay; days: 14 ngày liền nhau
export const weekMinutes = (days) => {
    const today = days.at(-1)?.day;
    if (!today) return 0;
    const monday = dayIso(dayNum(today) - ((new Date(today + 'T00:00').getDay() + 6) % 7));
    return days.reduce((s, d) => s + (d.day >= monday ? d.minutes : 0), 0);
};

// Dòng của bảng Time by member: w, mark là % theo số lớn nhất; over là phút vượt ước tính; people: id → nhãn duy nhất trong trang
export const memberRows = (people, labels = {}) => {
    const most = Math.max(1, ...people.map((p) => Math.max(p.actual, p.estimated || 0)));
    return people
        .map((p) => ({
            ...p,
            label: p.id ? labels[p.id] || p.name : 'Unassigned',
            idle: !p.actual && !p.estimated,
            w: (p.actual / most) * 100,
            mark: p.estimated ? (p.estimated / most) * 100 : null,
            over: p.estimated ? Math.max(0, p.actual - p.estimated) : 0,
        }))
        .sort((a, b) => !a.id - !b.id || a.label.localeCompare(b.label));
};

// Gọi load() ngay, sau mỗi lần ghi giờ và (watch) sau khi việc đổi thứ ảnh hưởng số liệu, chờ máy chủ nhận xong thay đổi
export const live = (Alpine, c, watch) => {
    const later = (ms) => {
        clearTimeout(c.timer);
        c.timer = setTimeout(() => c.load(), ms);
    };
    const changed = () => later(200);
    addEventListener('time-changed', changed);
    let seen = null;
    const effect = watch && Alpine.effect(() => {
        const now = watch();
        if (seen !== null && seen !== now) later(1500);
        seen = now;
    });
    c.load();
    return () => {
        clearTimeout(c.timer);
        removeEventListener('time-changed', changed);
        effect && Alpine.release(effect);
    };
};

// Những gì của việc làm đổi Estimated, số thiếu
export const taskSign = (st, code) => st.items.filter((t) => t.project === code).map((t) => `${t.id}:${t.estimate}:${t.assignee}:${t.milestone}:${t.status}`).join();

export default function register(Alpine) {
    // owner: kèm tiền (BR07.03) từ một câu hỏi riêng chỉ Chủ dự án được trả lời; b null khi không phải hoặc Budget tắt
    Alpine.data('dashTime', (code, owner = false) => ({
        data: null,
        b: null,
        failed: false,
        period: 'all',
        all: false, // hiện cả người không có giờ
        hours,
        weekLabel,
        statusLabel,
        init() {
            const st = Alpine.store('tasks');
            this.destroy = live(Alpine, this, () => taskSign(st, code));
        },
        async load() {
            const period = this.period;
            try {
                const [j, b] = await Promise.all([api('GET', `/projects/${code}/time?period=${period}`), owner ? api('GET', `/projects/${code}/budget?period=${period}`).catch(() => null) : null]); // vừa thôi làm Chủ dự án: vẫn còn số giờ
                if (period === this.period) [this.data, this.b, this.failed] = [j, b?.enabled ? b : null, false];
            } catch {
                this.failed = true;
            }
        },
        setPeriod(p) {
            this.period = p;
            this.load();
        },
        get rows() {
            return this.data ? memberRows(this.data.people, window.taskState?.people) : [];
        },
        // Tiền của một người, '' khi chưa có đơn giá; cả kỳ khi không truyền người
        cost(id) {
            if (!id) return money(this.b.people.reduce((s, p) => s + +p.cost, 0), this.b.currency);
            const p = this.b.people.find((x) => x.id === id);
            return p?.rate ? money(p.cost, this.b.currency) : '';
        },
        submitted(id) {
            return this.data.timesheet.status[id] || null; // null: Not submitted
        },
        get shown() {
            return this.all ? this.rows : this.rows.filter((r) => !r.idle);
        },
        get idle() {
            return this.rows.filter((r) => r.idle).length;
        },
        get weeks() {
            const st = Alpine.store('tasks');
            return columns(this.data?.weeks || [], (day, i) => ({ label: 'Week of ' + st.fmtDue(day), foot: i === 7 ? 'This week' : st.fmtDue(day) }));
        },
    }));

    // Overview › Project budget (BR03.06, chỉ Chủ dự án); trong taskView
    Alpine.data('ovBudget', (code) => ({
        b: null,
        failed: false,
        init() {
            const st = Alpine.store('tasks');
            this.destroy = live(Alpine, this, () => taskSign(st, code));
        },
        async load() {
            try {
                [this.b, this.failed] = [await api('GET', `/projects/${code}/budget`), false];
            } catch {
                this.failed = true;
            }
        },
        get on() {
            return !!this.b?.enabled && this.project.timeTracking;
        },
    }));

    // Dashboard My tasks: giờ của mình mỗi ngày
    Alpine.data('dashDaily', () => ({
        days: [],
        failed: false,
        init() {
            this.destroy = live(Alpine, this);
        },
        async load() {
            try {
                [this.days, this.failed] = [await api('GET', '/time/daily'), false];
            } catch {
                this.failed = true;
            }
        },
        // Khối hiện khi mình ghi giờ được ở đâu đó, hoặc đã có giờ trong 14 ngày
        get showTime() {
            const st = Alpine.store('tasks');
            const myOn = Alpine.store('prefs')?.timeTracking ?? window.kairoPrefs?.timeTracking;
            return !!myOn || st.projects.some((p) => p.timeTracking && st.canEdit(p.code)) || this.days.some((d) => d.minutes);
        },
        get weekTotal() {
            return hours(weekMinutes(this.days));
        },
        get cols() {
            const st = Alpine.store('tasks');
            return columns(this.days, (day, i) => {
                const wd = WEEKDAYS[new Date(day + 'T00:00').getDay()];
                return { label: `${wd}, ${st.fmtDue(day)}`, foot: i === 13 ? 'Today' : wd, sub: +day.slice(8) };
            });
        },
    }));
}
