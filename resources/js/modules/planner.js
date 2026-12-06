// Module Lập kế hoạch (UC06.01–UC06.03). Phụ trách: Khang.
// Trang Schedule dùng lưới resources/js/planner.js và planner/partials/grid với dữ liệu của
// PlannerService::schedule; file này truyền vào `sync` để khối giờ lưu về máy chủ (/time-blocks) và Convert to task gọi
// /calendar-events/{event}/convert. Thanh đang làm (nowBar) có sẵn cùng store "tasks" (tasks/widgets.js).
import { api } from '../common/utils.js';

const fail = (e) => window.dispatchEvent(new CustomEvent('app-toast', { detail: { kind: 'error', text: e.message } }));
const times = (e) => ({ start: e.start.toISOString(), end: e.end.toISOString() });
// Ngăn Schedule ngày (iframe, Đợt 8): khối đổi thì store của trang ngoài cũng đổi theo (cột Planned, Now bar)
const mirror = (fn) => {
    try {
        const s = window.parent !== window && window.parent.Alpine?.store('tasks');
        if (s) fn(s);
    } catch {}
};

const sync = {
    // UC06.02: máy chủ từ chối (việc không còn todo, là mốc...) thì gỡ khối khỏi lưới. Tạo được thì máy chủ đã bỏ ngày kế hoạch
    // (PlannerService::create): store theo đó mà không gửi PATCH; bị từ chối thì kế hoạch ngày vẫn còn
    add(e) {
        api('POST', '/time-blocks', { task_id: e.extendedProps.taskId, ...times(e) }).then((j) => {
            e.setProp('id', j.id);
            mirror((s) => s.blocks.push({ id: j.id, task: e.extendedProps.taskId, ...times(e) }));
            const t = window.Alpine.store('tasks').get(e.extendedProps.taskId);
            if (t?.planned) window.taskSync.mirror(t, 'planned', '');
        }, (err) => {
            e.remove();
            fail(err);
        });
    },
    // UC06.03: dời, đổi độ dài; lỗi thì khối về chỗ cũ (2d)
    move(e, revert) {
        api('PATCH', `/time-blocks/${e.id}`, times(e)).then(() => mirror((s) => Object.assign(s.blocks.find((x) => String(x.id) === String(e.id)) || {}, times(e)))).catch((err) => {
            revert();
            fail(err);
        });
    },
    // UC06.03, US32: xóa hẳn nhưng Undo được trong lúc toast còn hiện; restore() đặt khối lại lên lưới
    remove(e, restore) {
        api('DELETE', `/time-blocks/${e.id}`).then(({ batch_id }) => (mirror((s) => (s.blocks = s.blocks.filter((x) => String(x.id) !== String(e.id)))), window.dispatchEvent(new CustomEvent('app-toast', {
            detail: { text: `Block removed: “${e.title}”`, undo: async () => { await api('POST', `/undo/${batch_id}`); restore(); }, done: 'Restored' },
        }))), (err) => {
            restore();
            fail(err);
        });
    },
    // UC13.03 từ một sự kiện lịch: trả { task, created } (đã có việc thì created false), lỗi thì null
    async convert(busy) {
        try {
            const res = await api('POST', `/calendar-events/${busy.eventId}/convert`);
            window.taskSync.adopt(res.task);
            if (res.block) window.Alpine.store('tasks').adoptBlock(res.block);
            return res;
        } catch (e) {
            fail(e);
            return null;
        }
    },
    // "Hide this event" (2026-11-07); store planner hoàn lại và báo lỗi
    hide: (eventId, hidden) => api('PATCH', `/calendar-events/${eventId}`, { hidden }),
    // + Add của Planner và bấm ô trống trên lưới: việc giao cho mình. Việc cấp trên của dự án tạo ra chưa giao ai
    // (TaskService::create), nên giao cho mình trước rồi mới đặt planned (luật planned cần mình phụ trách).
    async createTask({ title, project = '', planned = '', estimate = null }) {
        const st = window.Alpine.store('tasks');
        let j = null;
        try {
            // cột Estimated time bị khóa: việc vẫn tạo, không mang ước lượng
            const est = st.colLocked(project, 'estimate') ? null : estimate;
            if (est !== estimate) fail({ message: st.colHint(project, 'estimate') });
            // việc dự án tạo ra chưa giao ai: nhận về mình rồi mới đặt Planned (của người phụ trách, Đợt 17)
            j = await api('POST', '/tasks', { title, project_id: project ? +project : null, estimate: est, ...(!project && planned ? { planned } : {}) });
            if (project) {
                j = await api('PATCH', `/tasks/${j.id}`, { assignee_id: window.taskState.meId });
                if (planned) j = await api('PATCH', `/tasks/${j.id}`, { planned });
            }
        } catch (e) {
            fail(e);
        }
        if (!j) return null;
        window.taskSync.adopt(j);
        return st.get(j.id);
    },
};

export default function register() {
    const root = document.querySelector('[data-planner]');
    if (!root || !window.taskState) return; // trang không có lưới hoặc không có dữ liệu
    window.plannerSync = sync;

    let syncing = null;
    const reloadSchedule = () => {
        if (syncing) return syncing;
        syncing = api('GET', location.pathname + location.search).then((d) => {
            if (d?.state) window.taskSync?.applyState?.(d.state, { background: true });
            const pl = window.Alpine?.store('planner');
            if (d?.cfg && pl) {
                if (pl.grid?.syncFromServer) pl.grid.syncFromServer(d.cfg);
                else pl.applyCfg(d.cfg);
            }
        }).catch(() => {}).finally(() => {
            syncing = null;
        });
        return syncing;
    };

    const ready = new Promise((ok) => document.addEventListener('alpine:initialized', ok));
    ready.then(() => {
        window.kairoSync?.subscribe((changed) => {
            if (changed.some((s) => !s.startsWith('inbox:'))) reloadSchedule();
        });
        addEventListener('calendars-changed', () => reloadSchedule());
        addEventListener('schedule-refresh', () => reloadSchedule());
        addEventListener('schedule-settings-changed', (e) => {
            const pl = window.Alpine?.store('planner');
            if (pl && !pl.grid && e.detail?.hours) pl.hours = e.detail.hours;
        });
    });

    if (!root.querySelector('[data-grid]')) return;
    // FullCalendar (~280 KB) chỉ tải ở trang có lưới (/schedule)
    Promise.all([import('../planner.js'), ready]).then(([m]) => m.default(root, sync));
}
