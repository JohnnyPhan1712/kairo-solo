// Popup Time entries (UC68, BR105): ghi, sửa, xóa giờ của một việc; nạp khi mở. Ô Actual time của List và dòng Actual của panel dùng chung.
import { api } from '../common/utils.js';
import { fmtMins, parseMins } from '../planner-days.js';
import { toastOf } from './helpers.js';

const fail = (e) => toastOf({ kind: 'error', text: e.message });

// Phút gõ vào ô (45m, 1h 30m, 90); ngoài 1 phút tới 24 giờ thì báo và trả null
export const loggedMins = (text) => {
    const m = parseMins(text);
    if (m >= 1 && m <= 1440) return m;
    toastOf({ kind: 'error', text: 'Type a time between 1m and 24h, for example 45m or 1h 30m' });
    return null;
};

// Dashboard, Timesheets đang mở tính lại
export const timeChanged = () => window.dispatchEvent(new CustomEvent('time-changed'));

export default function register(Alpine) {
    Alpine.data('timeEntries', (t) => ({
        state: 'loading', // loading, ready, error
        list: [],
        len: '',
        date: '',
        edit: null, // { id, len, date } của dòng đang sửa
        busy: false,
        fmt: fmtMins,
        init() {
            this.date = this.today;
            this.load();
        },
        get today() {
            return new Date().toLocaleDateString('en-CA', { timeZone: Alpine.store('tasks').tz || undefined });
        },
        get canLog() {
            return Alpine.store('tasks').canLog(t);
        },
        who: (e) => window.taskState?.people?.[e.user.id] || e.user.name,
        take(j) {
            this.list = j.entries;
            t.actual = j.actual;
        },
        load() {
            api('GET', `/tasks/${t.id}/time`).then((j) => (this.take(j), (this.state = 'ready')), () => (this.state = 'error'));
        },
        async send(method, url, body) {
            if (this.busy) return false;
            this.busy = true;
            try {
                this.take(await api(method, url, body));
                timeChanged();
                return true;
            } catch (e) {
                fail(e);
                return false;
            } finally {
                this.busy = false;
            }
        },
        async add() {
            const minutes = loggedMins(this.len);
            if (minutes && (await this.send('POST', `/tasks/${t.id}/time`, { minutes, date: this.date || this.today }))) this.len = '';
            this.$refs.len?.focus();
        },
        startEdit(e) {
            this.edit = { id: e.id, len: fmtMins(e.minutes), date: e.date };
        },
        async saveEdit() {
            const minutes = loggedMins(this.edit.len);
            if (minutes && (await this.send('PATCH', `/time/${this.edit.id}`, { minutes, date: this.edit.date }))) this.edit = null;
        },
        async remove(e) {
            if (this.busy) return;
            this.busy = true;
            try {
                const j = await api('DELETE', `/time/${e.id}`);
                this.take(j);
                timeChanged();
                toastOf({
                    text: `${fmtMins(e.minutes)} deleted`, done: 'Restored',
                    undo: async () => {
                        await api('POST', `/undo/${j.batch_id}`);
                        this.take(await api('GET', `/tasks/${t.id}/time`));
                        timeChanged();
                    },
                });
            } catch (err) {
                fail(err);
            } finally {
                this.busy = false;
            }
        },
    }));
}
