// Đợt 25: phím tắt như Asana, chỉ những phím Kairo làm được (bảng: components/shortcuts.blade.php, mở bằng Ctrl+/ hoặc nút ?).
// Tab+phím như Asana: giữ Tab rồi bấm phím. Tab vẫn chuyển ô như thường (không chặn), nên bàn phím vẫn dùng được.
// Phần tử đích có data-sc trong panel việc đang mở (detail-panel), nút Create (create.js nghe quick-add).
const visible = (el) => el && el.offsetParent !== null;
const inPanel = (sc) => [...document.querySelectorAll(`[data-sc="${sc}"]`)].find(visible);
const shown = (el) => el.getClientRects().length > 0; // cả phần tử position: fixed (offsetParent luôn null)
// Phím tắt nhóm 2: đang gõ (ô nhập, editor Tiptap, danh sách @mention) hoặc đang mở popover, menu, hộp thoại thì phím
// điều hướng để yên cho chúng
export const typing = (e) => {
    const el = e.target;
    if (el?.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el?.tagName)) return true;
    if (el?.closest?.('.ProseMirror, [role=dialog], [role=menu], [role=listbox], [x-ref=pop]')) return true;
    return [...document.querySelectorAll('[aria-modal=true], [role=menu], [role=listbox], [x-ref=pop]')].some(shown);
};
const go = (path) => location.pathname !== path && (location.href = path);
// 2026-11-27, như Asana: đang chọn nhiều việc (thanh nổi "Selected tasks") thì phím tác động lên các việc đã chọn,
// không thì lên việc đang mở trong panel. Thanh nổi là position: fixed nên không xét offsetParent của chính nó.
const bar = () => {
    const b = document.querySelector('[aria-label="Selected tasks"]');
    return b && b.getClientRects().length ? b : null;
};
const target = (sc) => {
    const b = bar();
    return b ? [...b.querySelectorAll(`[data-sc="${sc}"]`)].find(visible) : inPanel(sc);
};
const press = (sc) => {
    const el = target(sc);
    if (el && !el.disabled) el.click();
};
// Việc đang mở trong panel (nút Mark complete luôn hiện ở đầu panel)
const openTask = () => {
    const el = inPanel('done');
    return el ? window.Alpine.$data(el).t : null;
};
const focusSearch = () => {
    const s = document.querySelector('input[aria-label="Search tasks and projects"]');
    if (!s) return false;
    s.focus();
    s.select();
    return true;
};
const assignToMe = () => {
    const st = window.Alpine.store('tasks');
    const b = bar();
    if (b) {
        const v = window.Alpine.$data(b);
        return v.bulkPeople?.includes(st.me) && v.bulkAssign(st.me);
    }
    const t = openTask();
    // việc cá nhân luôn là của mình; việc dự án cần quyền sửa và mình phải giao được (không là Viewer)
    if (t && t.project && t.assignee !== st.me && st.canDoc(t.project) && st.assignable(t.project).includes(st.me)) {
        st.setAssignee(t, st.me);
        st.toast('Assigned to you');
    }
};
const docBar = () => [...document.querySelectorAll('[aria-label="Selected documents"]')].find(shown) || null;
const deleteTask = () => {
    const b = bar() || docBar();
    if (b) return [...b.querySelectorAll('[data-sc="delete"]')].find(visible)?.click();
    const t = openTask();
    if (!t || !window.Alpine.store('tasks').canDoc(t.project)) return;
    // mục Delete task nằm trong menu "…" đang đóng: bấm thẳng (cùng toast Undo như bấm tay)
    [...document.querySelectorAll('[data-sc="delete"]')].find((el) => window.Alpine.$data(el).t?.id === t.id)?.click();
};

// List (My tasks, dự án) đang hiện: component taskView của nó
const listView = () => {
    const el = [...document.querySelectorAll('[role=table][aria-label="Tasks"]')].find(visible);
    return el ? window.Alpine.$data(el) : null;
};

const TAB_KEYS = {
    n: () => listView()?.sectionAfterCursor(),
    enter: () => {
        const v = listView();
        if (!v?.cursor) return;
        v.panel = v.cursor.id;
        if (document.activeElement?.closest?.('[role=table][aria-label="Tasks"]')) document.activeElement.blur(); // Tab đã đưa focus vào nút của hàng: trả về trang để ↑/↓ chạy tiếp
    },
    q: () => window.dispatchEvent(new CustomEvent('quick-add')),
    d: () => press('due'),
    e: () => press('estimate'),
    l: () => press('planned'),
    m: assignToMe,
    a: () => press('assign'),
    p: () => press('project'),
    delete: deleteTask,
    '/': focusSearch,
    z: () => go('/my-tasks'),
    i: () => go('/inbox'),
    h: () => go('/schedule'),
    o: () => document.querySelector('.rail-toggle')?.click(),
    x: () => inPanel('full')?.click(),
    r: () => {
        const el = inPanel('desc');
        if (!el) return;
        el.scrollIntoView({ block: 'center' });
        el.querySelector('.ProseMirror')?.focus();
    },
    c: () => {
        const el = inPanel('comment');
        if (!el) return;
        el.scrollIntoView({ block: 'nearest' });
        (el.querySelector('.ProseMirror') || el.querySelector('button'))?.focus();
        el.querySelector('button:not(.tb-btn)')?.click();
    },
    s: () => {
        const el = inPanel('sub');
        if (!el) return;
        el.scrollIntoView({ block: 'center' });
        el.focus();
    },
};

// Phím của List (P1–P3): ↑/↓ đi hàng, Shift chọn thêm, Ctrl dời việc, Ctrl+Shift sang nhóm khác; Enter sửa tên; Ctrl+Enter
// hoàn thành rồi xuống việc kế tiếp. Trả true khi đã xử lý phím. Chỉ khi focus ở trang (body) hoặc trên hàng List, không ở
// nút, tab, thanh trượt, ô điều khiển khác hay panel chi tiết (phím của chúng giữ nguyên).
const CONTROL = 'button, a[href], [tabindex], [role=button], [role=tab], [role=slider], [role=checkbox], [role=switch], summary';
const listKeys = (e, mod) => {
    const el = e.target;
    if (el !== document.body && (!el.closest?.('[role=table][aria-label="Tasks"]') || el.closest(CONTROL))) return false;
    const v = listView();
    if (!v) return false;
    const d = { ArrowUp: -1, ArrowDown: 1 }[e.key];
    if (d) return mod ? v.moveCursor(d, e.shiftKey) : v.cursorBy(d, e.shiftKey);
    if (e.key !== 'Enter' || e.shiftKey) return false;
    if (e.repeat) return true; // giữ phím: không hoàn thành cả danh sách
    return mod ? v.completeCursor() : v.editCursor();
};

// Inbox (P6): component inbox, chỉ khi trang có danh sách thông báo
const inboxKeys = (e) => {
    const k = e.key.toLowerCase();
    if (e.shiftKey || !/^(j|k|e|i|u|a|d|enter)$/.test(k) || (k === 'enter' && e.target.closest?.('button, a, [role=button]'))) return false;
    const el = document.querySelector('[x-data^="inbox("]');
    if (!el) return false;
    if (!e.repeat || k === 'j' || k === 'k') window.Alpine.$data(el).key(k); // giữ E/U/Enter: không lưu trữ cả tab
    return true;
};

export default function register() {
    let tab = false;
    addEventListener('blur', () => (tab = false));
    addEventListener('keyup', (e) => e.key === 'Tab' && (tab = false));
    addEventListener('keydown', (e) => {
        if (e.key === 'Tab') return void (tab = true);
        const mod = e.ctrlKey || e.metaKey;
        const key = (e.key || '').toLowerCase(); // tự điền của trình duyệt phát keydown không có key
        if (tab && !mod && !e.altKey && TAB_KEYS[key]) {
            e.preventDefault();
            return TAB_KEYS[key]();
        }
        if (mod && !e.shiftKey && !e.altKey && key === '/') {
            e.preventDefault();
            return window.dispatchEvent(new CustomEvent('open-shortcuts'));
        }
        if (mod && !e.shiftKey && !e.altKey && key === 'k' && !e.target.closest?.('.ProseMirror')) {
            if (focusSearch()) e.preventDefault();
            return;
        }
        if (!e.altKey && !typing(e) && listKeys(e, mod)) return e.preventDefault();
        if (!mod && !e.altKey && !typing(e) && inboxKeys(e)) return e.preventDefault();
        // Ctrl+Enter: Mark complete the open task (in a text box Ctrl+Enter sends the comment instead)
        if (mod && e.key === 'Enter' && !e.repeat && !typing(e)) {
            const b = inPanel('done');
            if (b) {
                e.preventDefault();
                b.click();
            }
        }
    });
}
