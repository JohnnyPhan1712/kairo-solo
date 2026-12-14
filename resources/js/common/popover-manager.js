// Điều phối dùng chung cho mọi <x-popover> và <x-date-picker> (WS4):
// Chỉ đăng ký 1 bộ listener toàn cục thay vì gắn @click.outside / @scroll / @resize lên hàng nghìn phần tử ẩn,
// giúp tránh ép reflow (offsetWidth) trên mọi lần click.
const opened = new Set();
let installed = false;
const hit = (node, e, path) => !!node && (node.contains(e.target) || !!path?.includes(node));

const install = () => {
    if (installed) return;
    installed = true;
    document.addEventListener('mousedown', (e) => {
        if (!opened.size) return;
        for (const item of opened) {
            if (item.stay) item.held = item.root.contains(e.target) || !!item.pop?.()?.contains(e.target);
        }
    }, true);
    document.addEventListener('click', (e) => {
        if (!opened.size) return;
        // Dùng composedPath(): phần tử vừa bấm có thể bị Alpine x-if / x-for gỡ khỏi DOM trước khi click nổi tới document.
        const path = e.composedPath?.();
        for (const item of [...opened]) {
            if (item.opening) continue;
            if (hit(item.root, e, path) || hit(item.pop?.(), e, path)) continue;
            if (item.stay && item.held) continue;
            item.close();
        }
    });
    window.addEventListener('scroll', (e) => {
        if (!opened.size) return;
        const now = performance.now();
        for (const item of [...opened]) {
            if (item.opening || now - (item.openedAt || 0) < 150) continue;
            if (item.pop?.()?.contains(e.target)) continue;
            item.stay ? item.follow?.() : item.close();
        }
    }, true);
    window.addEventListener('resize', () => {
        if (!opened.size) return;
        for (const item of [...opened]) {
            item.stay ? item.follow?.() : item.close();
        }
    });
    // Bắt ở document (trước window của app-shell) để Escape đóng popup trên cùng mà không đóng panel chi tiết;
    // vẫn chạy sau @keydown.escape.stop trên menu con bên trong popup.
    document.addEventListener('keydown', (e) => {
        if (!opened.size || e.key !== 'Escape') return;
        const last = [...opened].pop();
        if (!last) return;
        e.stopPropagation();
        const root = last.root;
        last.close();
        root?.querySelector('button')?.focus();
    });
};

export const popManager = {
    open(entry) {
        install();
        for (const other of [...opened]) {
            if (other !== entry && !other.root.contains(entry.root) && !entry.root.contains(other.root)) {
                other.close();
            }
        }
        entry.opening = true;
        entry.openedAt = performance.now();
        opened.add(entry);
        queueMicrotask(() => { entry.opening = false; });
        window.dispatchEvent(new CustomEvent('popover-open', { detail: entry.root }));
    },
    close(entry) {
        if (entry) opened.delete(entry);
    },
};
