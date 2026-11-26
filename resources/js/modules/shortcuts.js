// Đợt 25: phím tắt như Asana, chỉ những phím Kairo làm được (bảng: components/shortcuts.blade.php, mở bằng Ctrl+/ hoặc nút ?).
// Tab+phím như Asana: giữ Tab rồi bấm phím. Tab vẫn chuyển ô như thường (không chặn), nên bàn phím vẫn dùng được.
// Phần tử đích có data-sc trong panel việc đang mở (detail-panel), nút Create (create.js nghe quick-add).
const visible = (el) => el && el.offsetParent !== null;
const inPanel = (sc) => [...document.querySelectorAll(`[data-sc="${sc}"]`)].find(visible);
const typing = (el) => el && (el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName));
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
const deleteTask = () => {
    if (bar()) return press('delete');
    const t = openTask();
    if (!t || !window.Alpine.store('tasks').canDoc(t.project)) return;
    // mục Delete task nằm trong menu "…" đang đóng: bấm thẳng (cùng toast Undo như bấm tay)
    [...document.querySelectorAll('[data-sc="delete"]')].find((el) => window.Alpine.$data(el).t?.id === t.id)?.click();
};

const TAB_KEYS = {
    q: () => window.dispatchEvent(new CustomEvent('quick-add')),
    d: () => press('due'),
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
        // Ctrl+Enter: Mark complete the open task (in a text box Ctrl+Enter sends the comment instead)
        if (mod && e.key === 'Enter' && !typing(e.target)) {
            const b = inPanel('done');
            if (b) {
                e.preventDefault();
                b.click();
            }
        }
    });
}
