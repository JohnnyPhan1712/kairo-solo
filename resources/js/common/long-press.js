// Nhấn giữ trên màn cảm ứng mở menu ngữ cảnh (Q5, 2026-12-06): iOS Safari không phát `contextmenu` khi nhấn giữ, nên
// sau HOLD_MS mà ngón tay chưa nhấc, chưa trượt quá MOVE_PX, ta phát một `contextmenu` tổng hợp tại chỗ chạm cho phần tử
// có [data-longpress]; handler @contextmenu sẵn có (hàng List, thẻ Board, Documents, thanh bên, tab) chạy như chuột phải.
// Android Chrome tự phát `contextmenu` thật: khi đó bỏ hẹn giờ để menu không mở hai lần. Lần chạm đã mở menu không
// tính là bấm (chặn click ngay sau đó).
const HOLD_MS = 500;
const MOVE_PX = 8;

export function installLongPress(root = document) {
    let press = null;
    const cancel = () => {
        if (press) clearTimeout(press.timer);
        press = null;
    };

    root.addEventListener('pointerdown', (e) => {
        cancel();
        if (e.pointerType !== 'touch' || !e.isPrimary) return;
        const el = e.target.closest?.('[data-longpress]');
        if (!el) return;
        const { clientX: x, clientY: y } = e;
        press = {
            x, y, fired: false,
            timer: setTimeout(() => {
                if (!press) return;
                press.fired = true;
                e.target.dispatchEvent(new MouseEvent('contextmenu', { bubbles: true, cancelable: true, clientX: x, clientY: y, button: 2 }));
            }, HOLD_MS),
        };
    }, { passive: true });

    root.addEventListener('pointermove', (e) => {
        if (press && Math.hypot(e.clientX - press.x, e.clientY - press.y) > MOVE_PX) cancel();
    }, { passive: true });

    for (const type of ['pointercancel', 'scroll']) root.addEventListener(type, cancel, { capture: true, passive: true });

    // contextmenu thật của trình duyệt (Android): đến trước hẹn giờ thì để nó lo; đến sau bản tổng hợp thì nuốt, tránh mở menu hai lần
    root.addEventListener('contextmenu', (e) => {
        if (!press || !e.isTrusted) return;
        if (press.fired) {
            e.preventDefault();
            e.stopImmediatePropagation();
            return;
        }
        cancel();
    }, true);

    // click sinh ra ngay sau khi nhấc tay (nếu có) không được mở việc / đổi tab; chỉ chặn trong CLICK_MS để lần chạm
    // kế tiếp (vào một mục của menu vừa mở) vẫn ăn
    let mutedUntil = 0;
    root.addEventListener('pointerup', () => {
        if (!press?.fired) return cancel();
        press = null;
        mutedUntil = performance.now() + CLICK_MS;
    }, true);
    root.addEventListener('click', (c) => {
        if (performance.now() > mutedUntil) return;
        mutedUntil = 0;
        c.preventDefault();
        c.stopPropagation();
    }, true);
}
const CLICK_MS = 400;
