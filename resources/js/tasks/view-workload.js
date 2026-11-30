// taskView: tab Workload (BR04.11, như Asana Workload). Tải công việc tính ở đây từ việc của dự án (kèm Filter của view); máy chủ chỉ
// trả sức chứa, Out of office, Actual time, đơn giá: GET /projects/{id}/workload?from=&to=.
import { api } from '../common/utils.js';
import { iso, dayNum, dayIso, MONTHS, WEEKDAYS, reduceMotion } from './helpers.js';
import { money } from './view-budget.js';

// Mỗi mức thu phóng: px một ngày, số ngày vẽ, số ngày một lần ‹ › (Months vẽ 24 tháng)
export const WL_ZOOMS = { large: { label: 'Days (large)', px: 90, n: 63, step: 7 }, small: { label: 'Days (small)', px: 40, n: 126, step: 7 }, week: { label: 'Weeks', px: 24, n: 364, step: 28 }, month: { label: 'Months', px: 8, n: 0, step: 91 } };
export const WL_EFFORTS = { estimate: 'Estimated time', count: 'Task count', actual: 'Actual time' };
const ROW_H = 48;
const LANE_H = 40;
const WORKDAYS = [1, 2, 3, 4, 5]; // chưa giao, chưa đặt giờ làm: T2–T6
const weekday = (n) => (((n + 4) % 7) + 7) % 7; // ngày 0 (1/1/1970) là thứ Năm
const monday = (n) => n - ((weekday(n) + 6) % 7);
const monthStart = (n, add = 0) => {
    const [y, m] = dayIso(n).split('-').map(Number);
    return Date.UTC(y, m - 1 + add, 1) / 864e5;
};
const hours = (m) => `${+(m / 60).toFixed(1)}h`;
const day = (n) => `${MONTHS[+dayIso(n).slice(5, 7) - 1].slice(0, 3)} ${+dayIso(n).slice(8)}`;

// Ngày đầu của khung vẽ quanh một ngày: một phần ba khung ở trước nó
export const wlStart = (zoom, n) => (zoom === 'month' ? monthStart(n, -8) : monday(n) - 7 * Math.floor(WL_ZOOMS[zoom].n / 21));

// Các cột từ ngày `from`: { n, len (số ngày), x, w, label, weekend, name }; heads: hàng tiêu đề trên (tháng, hoặc năm ở Months)
export const wlCols = (zoom, from) => {
    const { px, n } = WL_ZOOMS[zoom];
    const cols = [];
    if (zoom === 'month') for (let i = 0; i < 24; i++) cols.push({ n: monthStart(from, i), len: monthStart(from, i + 1) - monthStart(from, i) });
    else for (let d = from; d < from + n; d += zoom === 'week' ? 7 : 1) cols.push({ n: d, len: zoom === 'week' ? 7 : 1 });
    const heads = [];
    cols.forEach((c) => {
        const [y, m, d] = dayIso(c.n).split('-').map(Number);
        Object.assign(c, {
            x: (c.n - from) * px,
            w: c.len * px,
            weekend: c.len === 1 && [0, 6].includes(weekday(c.n)),
            label: zoom === 'month' ? MONTHS[m - 1] : zoom === 'week' ? day(c.n) : String(d),
            name: zoom === 'month' ? `${MONTHS[m - 1]} ${y}` : zoom === 'week' ? `Week of ${day(c.n)}` : `${WEEKDAYS[weekday(c.n)]}, ${day(c.n)}`,
        });
    });
    const end = cols.at(-1).n + cols.at(-1).len;
    for (let a = from, b; a < end; a = b) {
        const [y, m] = dayIso(a).split('-').map(Number);
        b = Math.min(end, monthStart(a, zoom === 'month' ? 13 - m : 1));
        heads.push({ key: a, label: zoom === 'month' ? String(y) : MONTHS[m - 1] + (m === 1 ? ' ' + y : ''), x: (a - from) * px, w: (b - a) * px });
    }
    return { cols, heads, width: (end - from) * px };
};

// Các ngày có tải của một việc: ngày làm việc từ bắt đầu tới hạn; không có ngày làm nào thì ngày hạn
export const wlDays = ({ from, to }, days) => {
    const list = [];
    for (let n = Math.min(from, to); n <= to; n++) days.includes(weekday(n)) && list.push(n);
    return list.length ? list : [to];
};

// Sức chứa một ngày: giờ làm một tuần chia đều các thứ làm việc; nghỉ (Out of office) hoặc không làm thì 0
export const dayCapacity = (p, n) => (p.capacity === null || !p.days.includes(weekday(n)) || p.away.some(([a, b]) => n >= dayNum(a) && n <= dayNum(b)) ? 0 : p.capacity / p.days.length);

// Vùng tải: mỗi cột một đoạn ngang, dốc nối sang cột bên (như Asana); values 0 là đáy
export const wlArea = (cols, values, top, h = ROW_H) => {
    if (!values.some(Boolean)) return '';
    const y = (v) => +(h - (v / top) * (h - 4)).toFixed(1);
    const at = (i) => values[i] || 0;
    let out = '';
    cols.forEach((c, i) => {
        if (!at(i) && !at(i - 1) && !at(i + 1)) return;
        const pad = Math.min(7, c.w * 0.18);
        out += `${out && (at(i - 1) || at(i)) ? 'L' : 'M'}${c.x + pad} ${y(at(i))}L${c.x + c.w - pad} ${y(at(i))}`;
    });
    return out;
};

// Xếp việc vào các làn không đè nhau: items { x, w } theo px, trả số làn và gắn lane
export const wlLanes = (items) => {
    const ends = [];
    items.sort((a, b) => a.x - b.x).forEach((t) => {
        const i = ends.findIndex((e) => e <= t.x);
        t.lane = i < 0 ? ends.length : i;
        ends[t.lane] = t.x + t.room + 6;
    });
    return ends.length;
};

// Một hàng: số theo cột → vùng, nhãn trên đỉnh, phần vượt sức chứa
const draw = (cols, values, caps, actual, fmt) => {
    const top = Math.max(...values, ...(caps || [0]), ...(actual || [0])) || 1;
    const y = (v) => ROW_H - (v / top) * (ROW_H - 4);
    return {
        area: wlArea(cols, values, top),
        line: actual ? wlArea(cols, actual, top) : '',
        marks: cols.flatMap((c, i) => {
            const v = values[i];
            if (!v) return [];
            const over = caps && v > caps[i];
            return [{ i, x: c.x, w: c.w, text: fmt(v), y: y(v) > 15 ? y(v) - 4 : y(v) + 13, over, oy: y(v), oh: over ? y(caps[i]) - y(v) : 0, pad: Math.min(7, c.w * 0.18) }];
        }),
    };
};

export default () => ({
    wlFrom: null, // ngày đầu của khung vẽ (số ngày)
    wlData: null, // câu trả lời của máy chủ
    wlError: '',
    wlSeq: 0,
    wlGrid: null, // { cols, heads, width, rows, total, cost } vẽ sẵn (wlBuild), không tính lại mỗi lần vẽ một ô
    wlOpen: {}, // hàng người đang mở danh sách việc
    wlTray: false, // danh sách No date
    wlTip: null, // hộp số liệu khi rê một ô: { x, y, title, lines }
    wlHold: false,

    get wlOpts() {
        const o = this.cfg.workload || {};
        const tracking = !!this.project.timeTracking;
        const effort = WL_EFFORTS[o.effort] && (o.effort !== 'actual' || tracking) ? o.effort : 'estimate';
        return { zoom: WL_ZOOMS[o.zoom] ? o.zoom : 'small', effort, compare: !!o.compare && tracking && effort === 'estimate', cost: !!o.cost && effort !== 'count' && !!this.wlData?.currency, sort: o.sort || '' };
    },
    setWl(patch) {
        this.cfg.workload = { ...this.cfg.workload, ...patch };
    },
    get wlZooms() {
        return Object.fromEntries(Object.entries(WL_ZOOMS).map(([k, z]) => [k, z.label]));
    },
    get wlEfforts() {
        return Object.fromEntries(Object.entries(WL_EFFORTS).filter(([k]) => k !== 'actual' || this.project.timeTracking));
    },
    get wlPx() {
        return WL_ZOOMS[this.wlOpts.zoom].px;
    },
    get wlToday() {
        return dayNum(iso(this.st.now));
    },
    get wlRange() {
        if (this.type !== 'workload' || this.wlFrom === null) return '';
        const last = this.wlCols.cols.at(-1);
        return `from=${dayIso(this.wlFrom)}&to=${dayIso(last.n + last.len - 1)}`;
    },
    // Khung vừa dời mà số liệu máy chủ còn của khung cũ: lưới mờ tới khi tải xong
    get wlStale() {
        return !!this.wlData && this.wlData.range !== this.wlRange;
    },
    get wlCols() {
        return wlCols(this.wlOpts.zoom, this.wlFrom);
    },
    get wlTasks() {
        return this.st.items.filter((t) => t.project === this.code && !t.milestone && this.match(t));
    },
    get wlNoDate() {
        return this.wlTasks.filter((t) => !t.due && t.status !== 'done');
    },
    async wlLoad() {
        if (!this.wlRange) return;
        const n = ++this.wlSeq;
        const range = this.wlRange;
        try {
            const d = { ...(await api('GET', `/projects/${this.code}/workload?${range}`)), range };
            if (n !== this.wlSeq) return;
            const first = !this.wlData;
            [this.wlData, this.wlError] = [d, ''];
            if (first) this.$nextTick(() => this.wlGo(this.wlToday)); // lưới vừa hiện mới cuộn được
        } catch {
            if (n === this.wlSeq) this.wlError = 'The workload could not be loaded.';
        }
    },

    // Dựng lưới: gọi trong Alpine.effect (view.js), chạy lại khi việc, bộ lọc, khung hay số liệu máy chủ đổi
    wlBuild() {
        if (!this.wlData || this.wlFrom === null) return;
        const { effort, compare, cost, sort, zoom } = this.wlOpts;
        const { cols, heads, width } = this.wlCols;
        const px = WL_ZOOMS[zoom].px;
        const from = this.wlFrom;
        const colAt = cols.flatMap((c, i) => Array(c.len).fill(i)); // ngày thứ mấy → cột
        const zero = () => cols.map(() => 0);
        const label = (p) => this.st.people[p.id] || p.name;
        const row = (key, name, p) => ({ key, name, id: p?.id ?? null, rate: p?.rate ?? null, p, days: p?.days.length ? p.days : WORKDAYS, minutes: zero(), count: zero(), actual: zero(), tasks: [],
            caps: p && p.capacity !== null ? cols.map((c) => { let s = 0; for (let n = c.n; n < c.n + c.len; n++) s += dayCapacity(p, n); return s; }) : null });
        const people = this.wlData.people.filter((p) => !p.former || compare || effort === 'actual').map((p) => row('p' + p.id, label(p), p));
        if (sort === 'name') people.sort((a, b) => a.name.localeCompare(b.name));
        const none = row('none', 'Unassigned', null);
        const byName = new Map(people.filter((r) => !r.p.former).map((r) => [r.name, r])); // trong trang, người nhận diện bằng nhãn duy nhất
        const byId = new Map(people.map((r) => [r.id, r]));
        const shown = this.wlTasks;
        for (const t of shown) {
            const s = this.st.span(t);
            if (!s) continue;
            const r = byName.get(t.assignee) || none; // người đã rời dự án: Unassigned
            const span = { from: dayNum(s.from), to: dayNum(s.to) };
            span.from = Math.min(span.from, span.to);
            if (span.to < from || span.from >= from + colAt.length) continue;
            const list = wlDays(span, r.days);
            const hit = new Set();
            for (const n of list) {
                const i = colAt[n - from];
                if (i === undefined) continue;
                r.minutes[i] += (t.estimate || 0) / list.length;
                hit.add(i);
            }
            hit.forEach((i) => r.count[i]++);
            const w = (span.to - span.from + 1) * px - 4;
            r.tasks.push({ id: t.id, title: t.title, done: t.status === 'done', due: this.st.relDue(t.due), value: t.estimate ? hours(t.estimate) : '-', x: (span.from - from) * px + 2, w, room: Math.max(w, 60 + Math.min(180, t.title.length * 7)) });
        }
        const all = !this.q && !this.activeFilters; // giờ chung và giờ của việc không còn ở đây chỉ tính khi không lọc
        const ids = new Set(shown.map((t) => t.id));
        for (const [who, at, task, m] of this.wlData.actual) {
            const i = colAt[dayNum(at) - from];
            if (i !== undefined && (all || ids.has(task))) byId.get(who) && (byId.get(who).actual[i] += m);
        }
        const key = { estimate: 'minutes', count: 'count', actual: 'actual' }[effort];
        const fmt = effort === 'count' ? (v) => String(v) : hours;
        const sum = (f) => cols.map((_, i) => rows.reduce((s, r) => s + (f(r)?.[i] || 0), 0));
        const rows = [...people, none];
        const open = this.wlOpen;
        const total = { key: 'total', name: effort === 'count' ? 'Total tasks' : 'Total hours', minutes: sum((r) => r.minutes), count: sum((r) => r.count), actual: sum((r) => r.actual), caps: people.some((r) => r.caps) ? sum((r) => r.caps) : null };
        const paint = (r) => Object.assign(r, draw(cols, r[key], effort === 'count' ? null : r.caps, compare ? r.actual : null, fmt), {
            text: cols.flatMap((c, i) => (r[key][i] ? [this.wlSay(r, c, i, key, fmt)] : [])).join('; '),
        });
        rows.forEach((r) => {
            paint(r);
            r.laneH = r.tasks.length && open[r.key] ? wlLanes(r.tasks) * LANE_H + 8 : 0;
        });
        paint(total);
        let money$ = null;
        if (cost) {
            const of = (m, r) => (m * r.rate) / 60;
            const values = cols.map((_, i) => people.reduce((s, r) => s + of(r[key][i], r), 0));
            money$ = { ...draw(cols, values, null, null, (v) => money(v, this.wlData.currency, true)), text: cols.flatMap((c, i) => (values[i] ? [`${c.name}: ${money(values[i], this.wlData.currency)}`] : [])).join('; ') };
        }
        this.wlGrid = { cols, heads, width, rows, total, cost: money$, weekends: zoom === 'month' ? [] : colAt.flatMap((_, d) => (weekday(from + d) === 6 ? [d * px] : [])), px };
        this.wlTip = null;
    },
    wlSay(r, c, i, key, fmt) {
        return `${c.name}: ${fmt(r[key][i])}${key !== 'count' && r.caps ? ` of ${hours(r.caps[i])}${r[key][i] > r.caps[i] ? ', over capacity' : ''}` : ''}`;
    },
    // Hộp khi rê một ô (Asana: Estimated effort, Adjusted capacity, Available capacity)
    wlHover(e, r, i) {
        const c = this.wlGrid.cols[i];
        const lines = [[WL_EFFORTS[this.wlOpts.effort], this.wlOpts.effort === 'count' ? String(r.count[i]) : hours(this.wlOpts.effort === 'actual' ? r.actual[i] : r.minutes[i])]];
        if (this.wlOpts.compare) lines.push(['Actual time', hours(r.actual[i])]);
        if (r.caps && this.wlOpts.effort !== 'count') {
            const used = this.wlOpts.effort === 'actual' ? r.actual[i] : r.minutes[i];
            let off = 0;
            if (r.p) for (let n = c.n; n < c.n + c.len; n++) off += r.p.days.includes(weekday(n)) && !dayCapacity(r.p, n) ? r.p.capacity / r.p.days.length : 0;
            lines.push(['Capacity', hours(r.caps[i])], ...(off ? [['Out of office', '−' + hours(off)]] : []), ...(used > r.caps[i] ? [['Over capacity', hours(used - r.caps[i])]] : [['Available capacity', hours(r.caps[i] - used)]]));
        }
        const b = e.currentTarget.getBoundingClientRect();
        this.wlTip = { x: Math.min(b.left, window.innerWidth - 250), y: b.bottom + 6, title: `${r.name} · ${c.name}`, lines };
    },

    // ---- cuộn: khung vẽ quanh ngày đang xem, gần hai đầu thì vẽ lại quanh giữa màn hình
    wlShow(n, at) {
        this.wlHold = true;
        this.wlFrom = wlStart(this.wlOpts.zoom, n);
        this.$nextTick(() => {
            if (this.$refs.wl) this.$refs.wl.scrollLeft = (n - this.wlFrom) * this.wlPx - at;
            setTimeout(() => (this.wlHold = false), 50);
        });
    },
    wlGo(n) {
        this.wlShow(n, this.wlOpts.zoom === 'large' ? 0 : 200);
    },
    wlMid() {
        const el = this.$refs.wl;
        const w = (el.clientWidth - el.querySelector('[data-wl-left]').offsetWidth) / 2;
        return [this.wlFrom + Math.floor((el.scrollLeft + w) / this.wlPx), w];
    },
    wlZoom(z) {
        const [n, at] = this.wlMid();
        this.setWl({ zoom: z });
        this.wlShow(n, at);
    },
    wlStep(n) {
        this.$refs.wl.scrollBy({ left: n * WL_ZOOMS[this.wlOpts.zoom].step * this.wlPx, behavior: reduceMotion() ? 'auto' : 'smooth' });
    },
    wlScrolled() {
        const el = this.$refs.wl;
        if (!el || this.wlHold || !this.wlGrid) return;
        this.wlTip = null;
        if (el.scrollLeft > 300 && el.scrollWidth - el.clientWidth - el.scrollLeft > 300) return;
        const at = this.wlFrom + el.scrollLeft / this.wlPx;
        this.wlShow(Math.floor(at), (Math.floor(at) - at) * this.wlPx);
    },
    // Add task: việc mới của dự án, hạn hôm nay, mở chi tiết để giao và đặt giờ
    wlAdd() {
        const title = this.draft.trim();
        this.adding = null;
        this.draft = '';
        if (!title) return;
        this.panel = this.st.create({ title, due: dayIso(this.wlToday), ...this.newWhere }).id;
    },
});
