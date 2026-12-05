// BR10.02 (2026-11-30): page lưu kèm mã phiên bản; lưu trên bản cũ bị máy chủ từ chối (409). p.conflict giữ bản của máy chủ, tự lưu
// dừng tới khi người sửa chọn ở hộp thoại (shared/page-conflict.blade.php). Documents (organize.js) và biên bản họp dùng chung.
import { api } from '../common/utils.js';

export const choices = {}; // take(p), copy(p), overwrite(p): module của trang đặt
const token = () => Array.from(crypto.getRandomValues(new Uint8Array(6)), (n) => n.toString(16).padStart(2, '0')).join('');

// Gọi lần lượt cho mỗi page. p.next là mã đặt cho lần lưu đang gửi: mất phản hồi rồi gửi lại, máy chủ trả đúng mã đó thì là bản
// của chính mình, không phải xung đột.
export async function savePage(p, patch) {
    if (!('title' in patch) && !('content' in patch)) return api('PATCH', `/pages/${p.id}`, patch);
    p.next ||= token();
    try {
        const r = await api('PATCH', `/pages/${p.id}`, { ...patch, version: p.version ?? null, next_version: p.next });
        p.version = r.page.version;
        p.next = null;
        return r;
    } catch (e) {
        const now = e.status === 409 && e.data?.page;
        if (!now) throw e;
        const mine = now.version === p.next;
        p.next = null;
        if (mine) {
            p.version = now.version;
            return savePage(p, patch);
        }
        p.conflict = { page: now, by: e.data.by };
        window.Alpine.store('pageConflict').show(p);
        throw Object.assign(e, { shown: true });
    }
}

// Đóng trang trong lúc lần lưu trước chưa xong: gửi ngay phần gõ thêm, nối sau bản mà lần lưu đó sẽ tạo (p.next)
export const saveOnExit = (p, patch) => p.conflict || api('PATCH', `/pages/${p.id}`, { ...patch, version: p.next || (p.version ?? null), next_version: token() }).catch(() => {});

// Chữ đang sửa (đã gom tới lúc bấm) thành page mới; trả page mới
export const copyMine = async (p) => (await api('POST', `/pages/${p.id}/duplicate`, {
    title: (p.title || 'Untitled page').slice(0, 240) + ' (my version)',
    doc: p.content,
})).page;

export default function register(Alpine) {
    Alpine.store('pageConflict', {
        p: null, // page đang hỏi
        busy: false,
        show(p) {
            this.p = p;
        },
        async choose(kind) {
            if (this.busy) return;
            this.busy = true;
            const p = this.p;
            try {
                await choices[kind](p);
                if (!p.conflict) this.p = null; // ghi đè gặp bản mới hơn nữa thì hỏi lại
            } catch (e) {
                if (!e.shown) window.dispatchEvent(new CustomEvent('app-toast', { detail: { kind: 'error', text: e.message } }));
            } finally {
                this.busy = false;
            }
        },
    });
}
