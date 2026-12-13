// Component behind the shared Blade component <x-popover> (shared file, owner: Phát). Copied from tasks.js.
// <x-date-picker> only sits on pages with the tasks store, so its component is the one in tasks/widgets.js (it reads the
// Profile's time zone from that store).

// The panel is position: fixed so no scrolling parent (a list, the details panel) can clip it. It opens below the
// trigger on its left edge (or its right edge for `right`), flips above when there is no room below, and is kept
// inside the window. Scrolling or resizing closes it (see the popover and date picker templates).
const place = (c, tries = 0) => {
    const p = c.$refs.pop;
    if (!p) return;
    // x-show only displays the panel on the next animation frame: measure it once it is there.
    if (!p.offsetWidth) return tries < 3 && requestAnimationFrame(() => c.open && place(c, tries + 1));
    const a = c.$root.getBoundingClientRect();
    const w = p.offsetWidth;
    const h = p.offsetHeight;
    const left = Math.max(8, Math.min(c.right ? a.right - w : a.left, innerWidth - w - 8));
    const top = a.bottom + h + 14 > innerHeight && a.top - h - 6 > 8 ? a.top - h - 6 : a.bottom + 6;
    c.pos = `top:${top}px;left:${left}px`;
};

import { avIndex } from './utils.js';
import { installLongPress } from './long-press.js';
import { popManager } from './popover-manager.js';

window.avIndex = avIndex; // read by <x-avatar-js>
installLongPress();

export default function register(Alpine) {
    // 2026-12-06: menu con mở cạnh dòng cha (Move to ›, Convert to ›...) luôn nằm trong cửa sổ: thấp hơn cửa sổ thì cuộn bên trong,
    // tràn mép thì dịch vào. ResizeObserver báo cả lúc x-show vừa hiện menu (cỡ 0 → cỡ thật).
    Alpine.directive('fit-sub', (el, _, { cleanup }) => {
        const M = 8;
        const fit = () => {
            el.style.translate = '';
            el.style.maxHeight = '';
            if (!el.getBoundingClientRect().height) return;
            if (el.scrollHeight > innerHeight - 2 * M) Object.assign(el.style, { maxHeight: `${innerHeight - 2 * M}px`, overflowY: 'auto' });
            const r = el.getBoundingClientRect();
            const shift = (lo, hi, max) => (hi > max - M ? max - M - hi : 0) || (lo < M ? M - lo : 0);
            const dx = shift(r.left, r.right, innerWidth);
            const dy = shift(r.top, r.bottom, innerHeight);
            if (dx || dy) el.style.translate = `${dx}px ${dy}px`;
        };
        const ro = new ResizeObserver(fit);
        ro.observe(el);
        cleanup(() => ro.disconnect());
    });

    Alpine.data('popover', (opts = {}) => ({
        open: false,
        pos: '',
        held: false, // x-popover stay: the last press was inside
        right: opts.right === true,
        stay: opts.stay === true,
        _pm: null,
        init() {
            this._pm = {
                root: this.$root,
                stay: this.stay,
                held: false,
                pop: () => this.$refs.pop,
                follow: () => this.follow(),
                close: () => this.close(),
            };
        },
        destroy() {
            popManager.close(this._pm);
        },
        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            if (this._pm) popManager.open(this._pm);
            this.$nextTick(() => place(this));
        },
        follow() {
            place(this);
        },
        close() {
            this.open = false;
            popManager.close(this._pm);
        },
    }));
}
