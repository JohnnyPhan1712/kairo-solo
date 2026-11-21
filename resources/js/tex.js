// 2026-11-22: công thức toán (LaTeX) vẽ bằng KaTeX. editor (tiptap.js) và bình luận đã lưu (vẽ bằng x-html, xem
// renderMathIn) tải file này khi cần, nên trang không có công thức không tải KaTeX.
import katex from 'katex';
import 'katex/dist/katex.min.css';

// Vẽ latex vào el; mã sai thì hiện nguyên mã, tô đỏ (class tex-error) thay vì báo lỗi
export function renderTex(el, latex, block = false) {
    try {
        katex.render(latex || '', el, { displayMode: block, throwOnError: true });
        el.classList.remove('tex-error');
    } catch {
        el.textContent = latex || '';
        el.classList.add('tex-error');
    }
}

// Công thức trong HTML đã lưu (bình luận): <span data-type="inline-math" data-latex> và <div data-type="block-math" data-latex>
export function renderMathIn(root) {
    root.querySelectorAll('[data-type="inline-math"], [data-type="block-math"]').forEach((el) => {
        if (el.dataset.rendered === el.dataset.latex) return;
        renderTex(el, el.dataset.latex, el.dataset.type === 'block-math');
        el.dataset.rendered = el.dataset.latex;
    });
}
