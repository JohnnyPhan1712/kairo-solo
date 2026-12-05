// Module Thông báo (UC12.01). Trang Settings → Notifications: công tắc lưu ngay khi đổi, gửi email thử.
import { api } from '../common/utils.js';

// Đợt 26: khóa ở giao diện là tên cột của users (Settings › Notifications như Asana)

export default function register(Alpine) {
    Alpine.data('notificationSettings', (s, email) => ({
        s,
        sending: false,
        perm: 'Notification' in window ? Notification.permission : 'denied',
        // Đợt 25: Browser notifications như Asana: xin quyền của trình duyệt rồi bật
        async allowBrowser() {
            if (!('Notification' in window)) return this.$dispatch('app-toast', { kind: 'error', text: 'This browser has no notifications' });
            this.perm = await Notification.requestPermission();
            if (this.perm === 'granted') await this.save('browser_notify', true);
        },
        // Do not disturb › Pause notifications, mốc như Asana (null: resume)
        async pause(k) {
            const now = new Date();
            const until = k === 'tomorrow' ? new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1, 9) : k ? new Date(+now + k * 6e4) : null;
            const before = this.s.paused;
            this.s.paused = until && until.toISOString();
            try {
                await api('PATCH', '/settings/notifications', { notify_paused_until: this.s.paused });
                this.$dispatch('app-toast', until ? 'Notifications paused' : 'Notifications are on again');
            } catch (e) {
                this.s.paused = before;
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
        async save(key, on) {
            const before = this.s[key];
            this.s[key] = on;
            try {
                await api('PATCH', '/settings/notifications', { [key]: on });
                this.$dispatch('app-toast', 'Notification settings saved');
            } catch (e) {
                this.s[key] = before; // lưu lỗi: trả về như cũ
                this.$dispatch('app-toast', { kind: 'error', text: e.message });
            }
        },
        // Do not disturb › ngày nghỉ (0 là Chủ nhật)
        day(d) {
            this.save('quiet_days', this.s.quiet_days.includes(d) ? this.s.quiet_days.filter((x) => x !== d) : [...this.s.quiet_days, d]);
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
