// Đợt 22: popup bắt đầu ngày (planner/partials/day-review). `data` = DayReviewService::claim: { today, tomorrow, groups }.
// Mỗi nút gọi route sẵn có; làm xong thì dòng rời popup. Trang có store việc thì tải lại khi đóng để thấy thay đổi.
import { api } from '../common/utils.js';

export default function register(Alpine) {
    Alpine.data('dayReview', (data) => ({
        data,
        groups: data.groups,
        open: true,
        more: false,
        changed: false,
        get dateLabel() {
            return new Date(data.today + 'T00:00').toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric' });
        },
        get nextWeek() {
            const d = new Date(data.today + 'T00:00');
            d.setDate(d.getDate() + 7);
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        },
        rows(key) {
            return this.groups[key] || [];
        },
        shown(key) {
            return key === 'soon' && !this.more ? this.rows(key).slice(0, 5) : this.rows(key);
        },
        get empty() {
            return !Object.values(this.groups).some((g) => g.length);
        },
        drop(key, r) {
            this.groups[key] = this.rows(key).filter((x) => x.id !== r.id);
            this.changed = true;
        },
        toast(detail) {
            this.$dispatch('app-toast', detail);
        },
        async status(r, key, action) {
            try {
                await api('PATCH', `/tasks/${r.id}/status`, { action });
                this.drop(key, r);
                this.toast(`“${r.title}” completed`);
            } catch (e) {
                this.toast({ kind: 'error', text: e.message });
            }
        },
        async plan(r, key, day, quiet = false) {
            try {
                await api('PATCH', `/tasks/${r.id}`, { planned: day });
                this.drop(key, r);
                if (!quiet) this.toast(`“${r.title}” planned for ${day === data.today ? 'today' : day === data.tomorrow ? 'tomorrow' : new Date(day + 'T00:00').toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' })}`);
                return true;
            } catch (e) {
                this.toast({ kind: 'error', text: `${r.title}: ${e.message}` });
                return false;
            }
        },
        async missedToToday() {
            const list = this.rows('missed').filter((r) => r.plan);
            let n = 0;
            for (const r of list) n += (await this.plan(r, 'missed', data.today, true)) ? 1 : 0;
            if (n) this.toast(`${n} missed ${n === 1 ? 'task' : 'tasks'} planned for today`);
        },
        // "Don't show this again": tắt công tắc day_review của Settings › Notifications rồi đóng
        async turnOff() {
            try {
                await api('PATCH', '/settings/notifications', { day_review: false });
            } catch (e) {
                return this.toast({ kind: 'error', text: e.message });
            }
            this.toast('Start-of-day review turned off. Turn it back on in Settings › Notifications.');
            this.close();
        },
        close() {
            this.open = false;
            if (this.changed) {
                window.taskSync?.reload?.().catch(() => {});
                window.dispatchEvent(new CustomEvent('schedule-refresh'));
            }
        },
    }));
}
