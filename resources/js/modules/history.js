// Lịch sử và khôi phục (UC15.01–UC15.04). Trang Trash: chép từ mockup/trash, dữ liệu AuditService::trash (GET /trash).
import { api } from '../common/utils.js';

// placeKey để lọc theo nơi: id dự án hoặc '' (My tasks)
const shape = (i) => ({ ...i, key: `${i.type}:${i.id}`, at: i.deleted_at, left: i.days_left, placeKey: i.project_id ? String(i.project_id) : '' });

export default function register(Alpine) {
    Alpine.data('trashPage', (items) => ({
        items: items.map(shape),
        q: '',
        place: 'all',

        init() {
            this._unsub = window.kairoSync?.subscribe(async (changed) => {
                if (!changed.some((s) => s.startsWith('user:'))) return;
                try {
                    this.items = (await api('GET', '/trash')).map(shape);
                } catch {}
            });
        },
        destroy() {
            this._unsub?.();
        },

        get shown() {
            const q = this.q.trim().toLowerCase();
            return this.items.filter((i) => (!q || i.name.toLowerCase().includes(q)) && (this.place === 'all' || i.placeKey === this.place));
        },
        // Nơi có mục trong Trash, cho ô lọc
        get places() {
            return [...new Map(this.items.map((i) => [i.placeKey, i.place])).entries()].sort((a, b) => a[1].localeCompare(b[1]));
        },
        placeName(i) { return i.kind === 'project' ? 'Projects' : i.place },
        // BR15.07: khôi phục cả lô; mục xóa kèm hoặc mục con trước đó bị ẩn thì hiện lại nên lấy lại cả danh sách
        async restore(i) {
            try {
                await api('POST', `/trash/${i.type}/${i.id}/restore`);
                if (this.panel === i.key) this.panel = null;
                this.$dispatch('app-toast', '“' + i.name + '” restored' + (i.kind === 'task' && i.where ? ' to ' + i.where : ''));
                this.items = (await api('GET', '/trash')).map(shape);
            } catch (e) {
                this.$dispatch('app-toast', { kind: 'error', text: e.message }); // UC15.04 3a, 4a: lý do của máy chủ
            }
        },
    }));
}
