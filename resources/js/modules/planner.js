// Module Lập kế hoạch (UC22–UC24). Phụ trách: Khang.
// Trang Schedule thật dùng lại thẳng lưới của mockup (resources/js/planner.js, mockup/_planner) với dữ liệu của
// PlannerService::schedule; file này truyền vào `sync` để khối giờ lưu về máy chủ (/time-blocks) và Convert to task gọi
// /calendar-events/{event}/convert. Thanh đang làm (nowBar) có sẵn trong store "tasks" (tasks.js).
import { api } from '../common/utils.js';

const fail = (e) => window.dispatchEvent(new CustomEvent('app-toast', { detail: { kind: 'error', text: e.message } }));
const times = (e) => ({ start: e.start.toISOString(), end: e.end.toISOString() });

const sync = {
    // UC23: máy chủ từ chối (việc không còn todo, là mốc...) thì gỡ khối khỏi lưới
    add(e) {
        api('POST', '/time-blocks', { task_id: e.extendedProps.taskId, ...times(e) }).then((j) => e.setProp('id', j.id), (err) => {
            e.remove();
            fail(err);
        });
    },
    // UC24: dời, đổi độ dài; lỗi thì khối về chỗ cũ (2d)
    move(e, revert) {
        api('PATCH', `/time-blocks/${e.id}`, times(e)).catch((err) => {
            revert();
            fail(err);
        });
    },
    // UC24, US34: xóa hẳn nhưng Undo được trong lúc toast còn hiện; restore() đặt khối lại lên lưới
    remove(e, restore) {
        api('DELETE', `/time-blocks/${e.id}`).then(({ batch_id }) => window.dispatchEvent(new CustomEvent('app-toast', {
            detail: { text: `Block removed: “${e.title}”`, undo: async () => { await api('POST', `/undo/${batch_id}`); restore(); }, done: 'Restored' },
        })), (err) => {
            restore();
            fail(err);
        });
    },
    // UC27 từ khối bận: trả id việc để mở panel ("Added to My tasks. Open it")
    async convert(busy) {
        try {
            const { task } = await api('POST', `/calendar-events/${busy.eventId}/convert`);
            window.taskSync.adopt(task);
            return task.id;
        } catch (e) {
            fail(e);
            return false;
        }
    },
};

export default function register() {
    const root = document.querySelector('[data-planner]');
    if (!root || !window.taskState) return; // trang mockup tự khởi động planner trong app.js
    window.plannerSync = sync;
    // FullCalendar (~280 KB) chỉ tải ở trang có lưới
    const ready = new Promise((ok) => document.addEventListener('alpine:initialized', ok));
    Promise.all([import('../planner.js'), ready]).then(([m]) => m.default(root, sync));
}
