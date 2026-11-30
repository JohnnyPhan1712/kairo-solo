// Budget của dự án (BR07.03, chỉ Chủ dự án): số tiền tính ở máy chủ (GET /projects/{id}/budget, chuỗi 2 số lẻ), ở đây chỉ định dạng và vẽ.
import { api, dayIso, dayNum, iso } from '../common/utils.js';
import { fmtMins } from '../planner-days.js';
import { timeChanged } from './time-entries.js';

export const money = (v, currency, compact = false) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency, maximumFractionDigits: compact ? 1 : currency === 'VND' ? 0 : 2, ...(compact ? { notation: 'compact' } : { minimumFractionDigits: currency === 'VND' ? 0 : 2 }) }).format(+v);

// Thanh Actual trên Budget: % theo số lớn nhất; limit là vạch Budget khi có số vượt, over là phần Actual sau vạch
export const budgetBar = ({ total, estimated, actual }) => {
    const [b, e, a] = [+total || 0, +estimated, +actual];
    const most = Math.max(b, e, a) || 1;
    const pct = (v) => (v / most) * 100;
    return { actual: pct(b ? Math.min(a, b) : a), over: b && a > b ? pct(a - b) : 0, mark: e ? pct(e) : null, limit: b && most > b ? pct(b) : null, used: b ? Math.round((a / b) * 100) : null, left: b - a };
};

const NICE = [1, 2, 2.5, 5, 10];
const FOUR_WEEKS = 27;
// Cost over time: Actual cộng dồn mỗi ngày, từ lần ghi đầu (ít nhất 4 tuần) tới hôm nay, hoặc lần ghi ở ngày tương lai sau cùng; y đo từ đỉnh thang (top)
export const costLine = (days, total, today) => {
    const first = Math.min(dayNum(today) - FOUR_WEEKS, ...days.map((d) => dayNum(d.day)));
    const n = Math.max(dayNum(today), ...days.map((d) => dayNum(d.day))) - first + 1;
    const by = Object.fromEntries(days.map((d) => [d.day, +d.cost]));
    let sum = 0;
    const points = Array.from({ length: n }, (_, i) => {
        const day = dayIso(first + i);
        return { day, cost: (sum += by[day] || 0) };
    });
    const most = Math.max(sum, +total || 0) || 1;
    const unit = 10 ** Math.floor(Math.log10(most));
    const top = NICE.map((k) => k * unit).find((t) => t >= most);
    // cao 100 để số tiền lớn không làm hỏng nét vẽ
    const line = points.map((p, i) => `${i ? 'L' : 'M'}${i} ${((1 - p.cost / top) * 100).toFixed(2)}`).join('');
    return { n, points, top, line, area: `${line}L${n - 1} 100L0 100Z`, limit: +total ? 100 - (total * 100) / top : null, ticks: [0, Math.round((n - 1) / 2), n - 1] };
};

export default function register(Alpine) {
    // Khối Budget của Dashboard; `b` là câu trả lời của GET /budget, nằm trong dashTime
    Alpine.data('dashBudget', () => ({
        tip: null,
        get time() {
            return this.b.kind === 'time';
        },
        // Một số của khối: tiền, hoặc phút ở budget theo giờ
        show(v, compact) {
            return this.time ? fmtMins(Math.round(v)) || '0h' : money(v, this.b.currency, compact);
        },
        get bar() {
            return budgetBar(this.b);
        },
        get cost() {
            const { days, total } = this.b;
            const today = iso(Alpine.store('tasks').now);
            return this.time ? costLine(days.map((d) => ({ ...d, cost: d.cost / 60 })), total && total / 60, today) : costLine(days, total, today); // thang chia theo giờ tròn
        },
        axis(v, compact) {
            return this.show(this.time ? v * 60 : v, compact);
        },
        // Số còn thiếu: chữ, và việc bấm mở được (hoặc tab đơn giá)
        get missing() {
            const { b } = this;
            const many = (n, one) => `${n} ${one}${n === 1 ? '' : 's'}`;
            const names = b.people.filter((p) => b.no_rate.includes(p.id)).map((p) => window.taskState?.people?.[p.id] || p.name);
            const drill = (title, ids) => () => this.openDrill(title, ids.map((id) => ({ id })));
            return [
                names.length && { text: `${names.join(', ')} ${names.length === 1 ? 'has' : 'have'} time but no hourly rate, so it costs nothing yet`, action: 'Set rates', go: () => this.openBudgetSettings() },
                b.unset_minutes && { text: `${fmtMins(b.unset_minutes)} not marked billable or non-billable, so not in Actual`, action: 'Change included time', go: () => this.openBudgetSettings() },
                b.no_estimate.length && { text: `${many(b.no_estimate.length, 'incomplete task')} without an estimate`, action: 'Show them', go: drill('Incomplete tasks without an estimate', b.no_estimate) },
                b.unassigned.length && { text: `${many(b.unassigned.length, 'estimated task')} without an assignee, so not in Estimated`, action: 'Show them', go: drill('Estimated tasks without an assignee', b.unassigned) },
            ].filter(Boolean);
        },
        openBudgetSettings() {
            this.$dispatch('open-project-settings', 'time');
        },
    }));

    // Project settings › Time & budget: lưu ngay từng ô; lỗi thì báo và trả ô về giá trị cũ
    Alpine.data('budgetForm', (id) => ({
        b: null,
        failed: false,
        sent: 0,
        money,
        init() {
            this.load();
        },
        async load() {
            try {
                [this.b, this.failed] = [await api('GET', `/projects/${id}/budget`), false];
            } catch {
                this.failed = true;
            }
        },
        async save(data) {
            try {
                const n = ++this.sent;
                const b = await api('PUT', `/projects/${id}/budget`, data);
                if (n === this.sent) this.b = b; // sửa hai ô liền nhau: chỉ nhận câu trả lời của lần sau
                timeChanged();
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
                this.load(); // vẽ lại ô theo số đã lưu
            }
        },
        // Ô số: '' là bỏ trống
        num(v) {
            return v === '' ? null : v;
        },
        hours(m) {
            return m ? fmtMins(m) : '';
        },
        person(p) {
            return window.taskState?.people?.[p.id] || p.name;
        },
    }));
}
