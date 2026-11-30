// Tab Workload của dự án (BR113, như Asana Workload đo bằng Estimated time): GET /projects/{id}/workload?from= trả 8 tuần,
// mỗi người một hàng (tổng giờ làm một tuần là sức chứa), Unassigned, danh sách việc chưa có hạn hoặc chưa có ước tính.
// Nằm trong taskView (shared/workload.blade.php): bấm việc mở panel chi tiết (panel của taskView); đóng panel thì tải lại.
import { api, dayIso, dayNum } from '../common/utils.js';

const monday = (s) => {
    const n = dayNum(s);
    return dayIso(n - (((n + 4) % 7) + 6) % 7); // ngày 0 (1/1/1970) là thứ Năm
};

export default function register(Alpine) {
    Alpine.data('workload', (code) => ({
        today: '',
        from: '',
        data: null,
        error: '',
        open: {}, // hàng người đang mở danh sách việc
        side: null, // 'undated' | 'unestimated'
        seq: 0,
        init() {
            this.today = new Date().toLocaleDateString('en-CA', { timeZone: Alpine.store('tasks')?.tz || undefined });
            this.from = monday(this.today);
            this.load();
            this.$watch('panel', (v) => v || this.load()); // sửa việc trong panel xong thì số mới
        },
        async load() {
            const n = ++this.seq;
            try {
                const d = await api('GET', `/projects/${code}/workload?from=${this.from}`);
                if (n === this.seq) [this.data, this.error] = [d, ''];
            } catch {
                if (n === this.seq) this.error = 'The workload could not be loaded.';
            }
        },
        shift(weeks) {
            this.from = weeks ? dayIso(dayNum(this.from) + 7 * weeks) : monday(this.today);
            this.load();
        },
        get thisWeek() {
            return monday(this.today);
        },
        get total() {
            return (this.data?.weeks || []).map((_, i) => this.data.people.reduce((s, p) => s + p.load[i], 0));
        },
        week(w) {
            return new Date(w + 'T00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        },
        hours(m) {
            return m ? `${+(m / 60).toFixed(1)}h` : '';
        },
        over(p, i) {
            return p.capacity !== null && p.load[i] > p.capacity;
        },
        fill(p, i) {
            return p.capacity ? Math.min(100, (p.load[i] / p.capacity) * 100) : 0;
        },
        tip(p, i) {
            const load = this.hours(p.load[i]) || '0h';
            const cap = p.capacity === null ? '' : ` of ${this.hours(p.capacity) || '0h'}`;
            const away = p.away[i] ? `, out of office ${p.away[i]} ${p.away[i] === 1 ? 'day' : 'days'}` : '';
            return `${p.name}, week of ${this.week(this.data.weeks[i])}: ${load}${cap}${this.over(p, i) ? ', over capacity' : ''}${away}`;
        },
    }));
}
