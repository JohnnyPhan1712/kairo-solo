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

window.avIndex = avIndex; // read by <x-avatar-js>

export default function register(Alpine) {
    Alpine.data('popover', (opts = {}) => ({
        open: false,
        pos: '',
        held: false, // x-popover stay: the last press was inside
        right: opts.right === true,
        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            this.$dispatch('popover-open', this.$root); // Đợt 26: popup khác (popover, date picker) tự đóng
            this.$nextTick(() => place(this));
        },
        follow() {
            place(this);
        },
        close() {
            this.open = false;
        },
    }));
}
