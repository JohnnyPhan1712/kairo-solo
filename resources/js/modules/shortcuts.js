// Đợt 25: phím tắt như Asana, chỉ những phím Kairo làm được (bảng: components/shortcuts.blade.php, mở bằng Ctrl+/ hoặc nút ?).
// Tab+phím như Asana: giữ Tab rồi bấm phím. Tab vẫn chuyển ô như thường (không chặn), nên bàn phím vẫn dùng được.
// Phần tử đích có data-sc trong panel việc đang mở (detail-panel), nút Create (create.js nghe quick-add).
const visible = (el) => el && el.offsetParent !== null;
const inPanel = (sc) => [...document.querySelectorAll(`[data-sc="${sc}"]`)].find(visible);
const typing = (el) => el && (el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName));
const go = (path) => location.pathname !== path && (location.href = path);

const TAB_KEYS = {
    q: () => window.dispatchEvent(new CustomEvent('quick-add')),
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
        const key = e.key.toLowerCase();
        if (tab && !mod && !e.altKey && TAB_KEYS[key]) {
            e.preventDefault();
            return TAB_KEYS[key]();
        }
        if (mod && !e.shiftKey && !e.altKey && key === '/') {
            e.preventDefault();
            return window.dispatchEvent(new CustomEvent('open-shortcuts'));
        }
        if (mod && !e.shiftKey && !e.altKey && key === 'k' && !e.target.closest?.('.ProseMirror')) {
            const s = document.querySelector('input[aria-label="Search tasks and projects"]');
            if (!s) return;
            e.preventDefault();
            s.focus();
            return s.select();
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
