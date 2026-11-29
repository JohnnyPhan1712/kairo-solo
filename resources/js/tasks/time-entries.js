// Popup Actual time (UC68, BR105) và đồng hồ (UC71, BR109) như Asana: ghi, sửa, xóa giờ của một việc; nạp khi mở.
// Ô Actual time của List và dòng Actual của panel dùng chung.
import { api } from '../common/utils.js';
import { fmtSpent, parseMins } from '../planner-days.js';
import { toastOf } from './helpers.js';

const fail = (e) => toastOf({ kind: 'error', text: e.message });

// Phút gõ vào ô (45m, 1h 30m, 90); ngoài 1 phút tới 24 giờ thì báo và trả null
export const loggedMins = (text) => {
    const m = parseMins(text);
    if (m >= 1 && m <= 1440) return m;
    toastOf({ kind: 'error', text: 'Type a time between 1m and 24h, for example 45m or 1h 30m' });
    return null;
};

// Dashboard, Timesheets đang mở tính lại; task: popup Actual time của việc đó nạp lại (đồng hồ vừa lưu giờ)
export const timeChanged = (task = null) => window.dispatchEvent(new CustomEvent('time-changed', { detail: task }));

export default function register(Alpine) {
    // Đồng hồ của mình (BR109): máy chủ giữ (chạy cả khi đóng trình duyệt), trang chỉ đếm; quay lại tab thì hỏi lại máy chủ
    Alpine.store('timer', {
        cur: window.kairoTimer || null, // { task, title, url, started_at }
        now: Date.now(),
        busy: false,
        addForm: false, // nút "+" ở panel: popup mở thẳng form Add time
        on(t) {
            return this.cur?.task === t.id;
        },
        get elapsed() {
            return this.cur ? fmtSpent(Math.floor((this.now - Date.parse(this.cur.started_at)) / 60000)) || '00m' : '';
        },
        take(j) {
            const was = this.cur;
            this.cur = j.timer;
            this.now = Date.now();
            const s = j.stopped;
            if (!s) return;
            const t = Alpine.store('tasks').get(s.task);
            if (t) t.actual = s.actual;
            timeChanged(s.task);
            const sub = t?.title || (was?.task === s.task ? was.title : '');
            toastOf(s.note ? { kind: 'error', text: s.note, sub } : { text: s.minutes ? `${fmtSpent(s.minutes)} recorded` : 'Less than a minute, so no time was recorded', sub });
        },
        async send(method, url) {
            if (this.busy) return;
            this.busy = true;
            try {
                this.take(await api(method, url));
            } catch (e) {
                fail(e);
            } finally {
                this.busy = false;
            }
        },
        start(t) {
            return this.send('POST', `/tasks/${t.id}/timer`);
        },
        stop() {
            return this.cur && this.send('DELETE', `/timer?task=${this.cur.task}`); // tab cũ không dừng nhầm đồng hồ mới
        },
        toggle(t) {
            return this.on(t) ? this.stop() : this.start(t);
        },
        // Bấm thẻ đồng hồ: trang có việc đó thì mở toàn trang, không thì sang trang dự án của việc
        open() {
            const c = this.cur;
            if (Alpine.store('tasks').get(c.task)) window.dispatchEvent(new CustomEvent('open-task', { detail: c.task }));
            else if (c.url) location.href = c.url;
        },
    });
    const timer = Alpine.store('timer');
    setInterval(() => timer.cur && (timer.now = Date.now()), 1000);
    document.addEventListener('visibilitychange', () => document.hidden || api('GET', '/timer').then((j) => (timer.cur = j.timer), () => {}));

    Alpine.data('timeEntries', (t) => ({
        state: 'loading', // loading, ready, error
        list: [],
        form: false, // đang hiện form Add time
        len: '',
        date: '',
        edit: null, // { id, len, date } của dòng đang sửa
        busy: false,
        fmt: fmtSpent,
        sug: false, // gợi ý thời lượng thả xuống dưới ô (như Asana)
        quick: [['15 min', '00:15'], ['30 min', '00:30'], ['45 min', '00:45'], ['1 hour', '01:00'], ['2 hours', '02:00']],
        init() {
            this.date = this.today;
            this.form = timer.addForm && this.canLog;
            timer.addForm = false;
            this.load(true);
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
        // Lần đầu: chưa có lần ghi nào thì mở thẳng form (như Asana)
        load(first = false) {
            api('GET', `/tasks/${t.id}/time`).then((j) => {
                this.take(j);
                this.state = 'ready';
                if (first && !j.entries.length && this.canLog) this.openForm();
            }, () => (this.state = 'error'));
        },
        openForm() {
            this.form = true;
            this.len = '';
            this.date = this.today;
            this.$nextTick(() => this.$refs.len?.focus());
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
        // Thêm xong thì popup đóng (như Asana): trả true để template gọi close()
        async add() {
            const minutes = loggedMins(this.len);
            if (minutes && (await this.send('POST', `/tasks/${t.id}/time`, { minutes, date: this.date || this.today }))) return true;
            this.$refs.len?.focus();
            return false;
        },
        startEdit(e) {
            this.edit = { id: e.id, len: fmtSpent(e.minutes), date: e.date };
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
                    text: `${fmtSpent(e.minutes)} deleted`, done: 'Restored',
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
