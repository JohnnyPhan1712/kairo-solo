// Module Thông báo (UC34). Trang Settings → Notifications: công tắc lưu ngay khi đổi, gửi email thử.
import { api } from '../common/utils.js';

// khóa công tắc ở giao diện → cột của users
const COLUMNS = { day: 'remind_day_before', hour: 'remind_hour_before', at: 'remind_at_due', overdue: 'remind_overdue', daily: 'daily_digest', mentions: 'mention_digest', unblocked: 'notify_unblocked' };

export default function register(Alpine) {
    Alpine.data('notificationSettings', (s, email) => ({
        s,
        sending: false,
        async save(key, on) {
            this.s[key] = on;
            try {
                await api('PATCH', '/settings/notifications', { [COLUMNS[key]]: on });
                this.$dispatch('app-toast', 'Notification settings saved');
            } catch (e) {
                this.s[key] = !on; // lưu lỗi: trả công tắc về như cũ
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
        async test() {
            this.sending = true;
            try {
                await api('POST', '/settings/notifications/test');
                this.$dispatch('app-toast', `Test email sent to ${email}. It can take a minute to arrive`);
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            } finally {
                this.sending = false;
            }
        },
    }));
}
