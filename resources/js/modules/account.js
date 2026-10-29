// Module Tài khoản (UC01–UC03, UC36). Phụ trách: Phát.
// Chép từ mockup: mockup/onboarding (hướng dẫn lần đầu ba bước, logic từ x-data của mockup).
// Mỗi component một Alpine.data(...) đăng ký trong hàm dưới; kairo.js tự gọi hàm này.
import { api } from '../common/utils.js';

const first = (e) => Object.values(e.errors || {})[0]?.[0] || e.message;

export default function register(Alpine) {
    // UC36: bước 1 POST /onboarding (hours), bước 2 POST /calendar-sources (UC25), bước 3 POST /onboarding (place),
    // xong hoặc Skip all POST /onboarding (finish) rồi về next
    Alpine.data('onboarding', (init) => ({
        step: 1,
        done: init.done,
        days: init.days,
        s: init.start,
        e: init.end,
        hoursSaving: false,
        hoursSrvErr: '',
        url: '',
        srcName: 'Moodle',
        srcErr: '',
        syncing: false,
        synced: null,
        waiting: init.waiting,
        newTitle: '',
        placed: null,
        booking: null,
        slotErr: '',

        get mins() {
            const m = (x) => { const [h, mm] = x.split(':').map(Number); return h * 60 + mm };
            return m(this.e) - m(this.s);
        },
        get hoursErr() {
            return !this.days.some((d) => d.on) ? 'Pick at least one working day.' : this.mins <= 0 ? 'The end must be after the start.' : this.hoursSrvErr;
        },
        next(saved) {
            if (saved && !this.done.includes(this.step)) this.done.push(this.step);
            if (this.step < 3) this.step++;
            else this.finish();
        },
        async finish() {
            try {
                const { redirect } = await api('POST', '/onboarding', { step: 'finish', next: init.next });
                location.href = redirect;
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
        async saveHours() {
            this.hoursSaving = true;
            this.hoursSrvErr = '';
            try {
                await api('POST', '/onboarding', { step: 'hours', days: this.days.filter((d) => d.on).map((d) => d.d), start: this.s, end: this.e });
                this.next(true);
            } catch (e) {
                this.hoursSrvErr = first(e);
            } finally {
                this.hoursSaving = false;
            }
        },
        // UC36 3a: lỗi như UC25 (chỉ tên máy chủ), cho sửa hoặc Skip
        async addSource() {
            this.srcErr = '';
            this.syncing = true;
            try {
                const row = await api('POST', '/calendar-sources', { name: this.srcName.trim() || 'Calendar', url: this.url.trim() });
                this.synced = { host: row.host, n: row.count };
            } catch (e) {
                this.srcErr = first(e);
            } finally {
                this.syncing = false;
            }
        },
        // UC23 1a: ô trống đầu tiên trong giờ làm việc, tối đa 14 ngày (BR17); 4b: chưa có việc thì tạo từ tên vừa gõ
        async place(t) {
            this.booking = t.id;
            this.slotErr = '';
            try {
                this.placed = await api('POST', '/onboarding', { step: 'place', ...(t.id === 'new' ? { title: t.title } : { task_id: t.id }) });
            } catch (e) {
                this.slotErr = first(e);
            } finally {
                this.booking = null;
            }
        },
        addAndPlace() {
            const title = this.newTitle.trim();
            if (title) this.place({ id: 'new', title });
        },
    }));
}
