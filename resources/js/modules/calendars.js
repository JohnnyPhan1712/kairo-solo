// Module Nguồn lịch .ics (UC13.01–UC13.03). Phụ trách: Khang.
// Chép từ mockup: trang mockup/sources (calendarSources), ngăn Lịch components/calendar-drawer (calendarDrawer), nút đồng
// bộ trên thanh trên (calendarSyncAll). Một nguồn ở dạng CalendarSourceController::row (không bao giờ có link, NFR05).
import { api } from '../common/utils.js';

const toast = (el, detail) => el.dispatchEvent(new CustomEvent('app-toast', { detail, bubbles: true }));

// "12 minutes ago" cho lần đồng bộ cuối
const ago = (at) => {
    if (!at) return 'never';
    const m = Math.round((Date.now() - new Date(at)) / 6e4);
    if (m < 1) return 'just now';
    if (m < 60) return m + (m === 1 ? ' minute' : ' minutes') + ' ago';
    const h = Math.round(m / 60);
    return h < 48 ? h + (h === 1 ? ' hour' : ' hours') + ' ago' : Math.round(h / 24) + ' days ago';
};

// Đồng bộ lần lượt từng nguồn (UC13.02); trả số nguồn lỗi
async function syncAll(ids, onRow) {
    let failed = 0;
    for (const id of ids) {
        const row = await api('POST', `/calendar-sources/${id}/sync`);
        failed += !!row.error;
        onRow?.(row);
    }
    return failed;
}

export default function register(Alpine) {
    // Settings → Calendar sources (UC13.01)
    const blank = () => ({ name: '', url: '', google_calendar_id: '', color: 4, kind: 'event', sync_minutes: 30, only_words: '', skip_words: '' }); // rà soát N2: course 5, calendar 30
    Alpine.data('calendarSources', (rows, open = false) => ({
        rows,
        form: blank(),
        // Đợt 26: form thêm mở tại chỗ; 2026-11-29: chỉ mở sẵn khi có ?add=1 (Integrations gọn như Asana, bấm Add calendar mới mở)
        showAdd: open,
        errors: {},
        adding: false,
        mode: 'link', // 2026-11-27: 'google' = chọn lịch Google (Calendar API)
        google: null, // danh sách lịch Google, null = đang tải
        googleError: '',
        edit: null, // { id, name, color, kind, sync_minutes, only_words, skip_words } của dòng đang sửa
        busy: [],
        ago,

        async loadGoogle() {
            this.googleError = '';
            try {
                this.google = await api('GET', '/calendar-sources/google');
            } catch (e) {
                this.google = [];
                this.googleError = e.errors?.google?.[0] || e.message;
            }
        },
        async add() {
            this.adding = true;
            this.errors = {};
            const { url, google_calendar_id, ...rest } = this.form;
            try {
                this.rows.push(await api('POST', '/calendar-sources', this.mode === 'google' ? { ...rest, google_calendar_id } : { ...rest, url }));
                this.google = null;
                this.mode = 'link';
                this.rows.sort((a, b) => a.name.localeCompare(b.name));
                window.dispatchEvent(new CustomEvent('calendars-changed'));
                toast(this.$el, this.form.name + ' added');
                this.form = blank();
                this.showAdd = false;
            } catch (e) {
                this.errors = e.errors || { url: [e.message] }; // UC13.01 2a: lỗi kèm tên máy chủ
            } finally {
                this.adding = false;
            }
        },
        // 2026-11-27: link iCal của Google sang Calendar API, giữ sự kiện cũ
        async switchToGoogle(s) {
            this.busy = [s.id];
            try {
                this.put(await api('POST', `/calendar-sources/${s.id}/google`));
                window.dispatchEvent(new CustomEvent('calendars-changed'));
                toast(this.$el, s.name + ' now syncs through Google');
            } catch (e) {
                toast(this.$el, { kind: 'error', text: e.errors?.google?.[0] || e.message });
            } finally {
                this.busy = [];
            }
        },
        async save() {
            const { id, ...body } = this.edit;
            try {
                this.put(await api('PATCH', `/calendar-sources/${id}`, body));
                this.edit = null;
                window.dispatchEvent(new CustomEvent('calendars-changed'));
            } catch (e) {
                toast(this.$el, { kind: 'error', text: e.message });
            }
        },
        // UC13.01 1b: xóa ngay kèm Undo
        async remove(s) {
            try {
                const { batch_id } = await api('DELETE', `/calendar-sources/${s.id}`);
                this.rows = this.rows.filter((r) => r.id !== s.id);
                window.dispatchEvent(new CustomEvent('calendars-changed'));
                toast(this.$el, { text: s.name + ' deleted. Tasks made from it stay', done: 'Restored',
                    undo: async () => { await api('POST', `/undo/${batch_id}`); this.rows = await api('GET', '/calendar-sources'); window.dispatchEvent(new CustomEvent('calendars-changed')) } });
            } catch (e) {
                toast(this.$el, { kind: 'error', text: e.message });
            }
        },
        async sync(ids) {
            this.busy = ids;
            try {
                const failed = await syncAll(ids, (row) => this.put(row));
                window.dispatchEvent(new CustomEvent('calendars-changed'));
                toast(this.$el, failed ? { kind: 'error', text: failed + ' calendar' + (failed > 1 ? 's' : '') + ' could not sync. Earlier events are kept' } : 'Synced just now');
            } catch (e) {
                toast(this.$el, { kind: 'error', text: e.message });
            } finally {
                this.busy = [];
            }
        },
        put(row) {
            this.rows = this.rows.map((r) => (r.id === row.id ? row : r));
        },
    }));

    // Ngăn Lịch (FR33): nạp khi mở; đồng bộ, Convert to task (UC13.03), ẩn sự kiện (2026-11-07).
    // Trang Schedule có store planner: cờ ẩn và việc đã convert dùng chung với Planner và lưới. Sự kiện ẩn vẫn ở ngăn này (mờ).
    const planner = () => Alpine.store('planner');
    const mirror = (e, key, v) => planner()?.busy.forEach((b) => b.eventId === e.id && (b[key] = v));
    Alpine.data('calendarDrawer', () => ({
        sources: null,
        tab: null,
        syncing: false,
        ago,

        async load() {
            try {
                this.sources = await api('GET', '/calendar-sources');
                if (!this.sources.some((s) => s.id === this.tab)) this.tab = this.sources[0]?.id ?? null;
            } catch {
                this.sources ??= [];
            }
        },
        // Ngày → sự kiện, giữ thứ tự thời gian
        days(s) {
            const out = [];
            for (const e of s.events) {
                const last = out[out.length - 1];
                last && last.date === e.date ? last.items.push(e) : out.push({ date: e.date, items: [e] });
            }
            return out;
        },
        async sync(s) {
            this.syncing = true;
            try {
                const row = await api('POST', `/calendar-sources/${s.id}/sync`);
                Object.assign(s, row);
                window.dispatchEvent(new CustomEvent('calendars-changed'));
                toast(this.$el, row.error ? { kind: 'error', text: row.error } : s.name + ' synced just now');
            } catch (e) {
                toast(this.$el, { kind: 'error', text: e.message });
            } finally {
                this.syncing = false;
            }
        },
        // Đã có việc: máy chủ trả việc cũ (created false), mở nó trong panel nếu trang có store việc
        async convert(e) {
            try {
                const res = await api('POST', `/calendar-events/${e.id}/convert`);
                e.task = true;
                mirror(e, 'converted', true);
                window.taskSync?.adopt(res.task);
                if (res.block) Alpine.store('tasks')?.adoptBlock(res.block); // 2026-11-19: khối giờ theo giờ sự kiện
                toast(this.$el, res.created ? '“' + res.task.title + '” is in My tasks' : 'Already a task: “' + res.task.title + '”');
                if (!res.created && window.taskSync) Object.assign(Alpine.$data(document.body), { panel: res.task.id, drawer: false });
            } catch (err) {
                toast(this.$el, { kind: 'error', text: err.message });
            }
        },
        async hide(e, on) {
            try {
                await api('PATCH', `/calendar-events/${e.id}`, { hidden: on });
                e.hidden = on;
                mirror(e, 'hidden', on);
                toast(this.$el, on ? 'Hidden “' + e.title + '” from Planner and Schedule' : '“' + e.title + '” shows again');
            } catch (err) {
                toast(this.$el, { kind: 'error', text: err.message });
            }
        },
    }));

    // Nút đồng bộ mọi nguồn ở đầu ngăn Lịch (UC13.02)
    Alpine.data('calendarSyncAll', (ids) => ({
        syncing: false,
        async run() {
            if (!ids.length) return this.$dispatch('open-settings', 'integrations?add=1');
            this.syncing = true;
            try {
                const failed = await syncAll(ids);
                window.dispatchEvent(new CustomEvent('calendars-changed'));
                toast(this.$el, failed ? { kind: 'error', text: failed + ' calendar' + (failed > 1 ? 's' : '') + ' could not sync. See the warning on its tab' } : 'Calendars synced just now');
            } catch (e) {
                toast(this.$el, { kind: 'error', text: e.message });
            } finally {
                this.syncing = false;
            }
        },
    }));
}
