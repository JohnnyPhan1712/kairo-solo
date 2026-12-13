// Tiptap set up for Kairo (plan D10): the editor of pages and of a project's description. The editor component
// (editor.js) loads this file the first time an editor opens, so screens without one never download it.
import { Editor, Extension, InputRule, Mark, Node, generateJSON, mergeAttributes } from '@tiptap/core';
import Highlight from '@tiptap/extension-highlight';
import Image from '@tiptap/extension-image';
import { TaskItem, TaskList } from '@tiptap/extension-list';
import { TableCell, TableHeader, TableKit } from '@tiptap/extension-table';
import { Placeholder } from '@tiptap/extensions';
import { closeHistory } from '@tiptap/pm/history';
import { Fragment, Slice } from '@tiptap/pm/model';
import { NodeSelection, Plugin, PluginKey, Selection, TextSelection } from '@tiptap/pm/state';
import { TableMap } from '@tiptap/pm/tables';
import { Decoration, DecorationSet } from '@tiptap/pm/view';
import StarterKit from '@tiptap/starter-kit';
import Suggestion from '@tiptap/suggestion';
import { BlockMath, InlineMath } from '@tiptap/extension-mathematics';
import { CodeBlockLowlight } from '@tiptap/extension-code-block-lowlight';
import { createLowlight } from 'lowlight';
import plaintext from 'highlight.js/lib/languages/plaintext';
import javascript from 'highlight.js/lib/languages/javascript';
import typescript from 'highlight.js/lib/languages/typescript';
import python from 'highlight.js/lib/languages/python';
import java from 'highlight.js/lib/languages/java';
import sql from 'highlight.js/lib/languages/sql';
import xml from 'highlight.js/lib/languages/xml';
import css from 'highlight.js/lib/languages/css';
import json from 'highlight.js/lib/languages/json';
import yaml from 'highlight.js/lib/languages/yaml';
import bash from 'highlight.js/lib/languages/bash';
import go from 'highlight.js/lib/languages/go';
import csharp from 'highlight.js/lib/languages/csharp';
import kotlin from 'highlight.js/lib/languages/kotlin';
import scala from 'highlight.js/lib/languages/scala';
import swift from 'highlight.js/lib/languages/swift';
import cpp from 'highlight.js/lib/languages/cpp';
import php from 'highlight.js/lib/languages/php';
import { markdownHtml, pasteAsMarkdown } from './markdown-read.js';
import { renderTex } from './tex.js';
import { foldMatch, keep, recall } from './tasks/helpers.js';

export { renderTex };

// ---- 2026-11-22, công thức toán như Notion (KaTeX). Bản 3.32 gõ $$x$$ ra công thức trong dòng; Kairo đổi theo Notion/Pandoc:
// $x$ trong dòng (sau $ mở và trước $ đóng không có dấu cách, nên "giá $5 và $10" vẫn là chữ), $$x$$ đứng riêng một dòng là
// khối công thức. getText (tìm kiếm, content_text) lấy mã LaTeX.
const findDollar = (text) => {
    const m = /(^|[^\w$\\])\$([^\s$](?:[^$\n]*?[^\s$\\])?)\$$/.exec(text);
    return m ? { index: m.index + m[1].length, text: m[0].slice(m[1].length), data: { latex: m[2] } } : null;
};
const MathInline = InlineMath.extend({
    renderText: ({ node }) => node.attrs.latex,
    addInputRules() {
        return [
            new InputRule({
                find: findDollar,
                handler: ({ state, range, match }) => {
                    state.tr.replaceWith(range.from, range.to, this.type.create({ latex: match.data.latex }));
                },
            }),
        ];
    },
});
const MathBlock = BlockMath.extend({
    renderText: ({ node }) => node.attrs.latex,
    addInputRules() {
        return [
            new InputRule({
                find: /^\$\$([^$]+)\$\$$/,
                handler: ({ state, range, match }) => {
                    const $from = state.doc.resolve(range.from);
                    if ($from.parent.textContent !== match[0]) return null; // chỉ khi cả dòng là $$...$$
                    state.tr.replaceWith($from.before(), $from.after(), this.type.create({ latex: match[1].trim() }));
                },
            }),
        ];
    },
});

// Công thức dán từ trang đã vẽ bằng KaTeX (ChatGPT, Wikipedia...): HTML mang mã gốc trong <annotation encoding="application/x-tex">
function katexPaste(html) {
    if (!html.includes('katex')) return html;
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const swap = (el, block) => {
        const tex = el.querySelector('annotation[encoding="application/x-tex"]')?.textContent;
        if (tex == null) return;
        const n = doc.createElement(block ? 'div' : 'span');
        n.dataset.type = block ? 'block-math' : 'inline-math';
        n.dataset.latex = tex.trim();
        el.replaceWith(n);
    };
    doc.querySelectorAll('.katex-display').forEach((el) => swap(el, true));
    doc.querySelectorAll('.katex').forEach((el) => swap(el, false));
    return doc.body.innerHTML;
}

// An icon from the sprite of the shell (app-shell, shell)
const icon = (name, size = 16) =>
    `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="#i-${name}"></use></svg>`;
const make = (tag, cls, html = '') => Object.assign(document.createElement(tag), { className: cls, innerHTML: html });

// Đợt 23, ảnh như Asana: căn giữa; hai thanh hai bên kéo để đổi độ rộng (đối xứng vì ảnh căn giữa, lưu width theo px,
// không quá khung); Download ở góc trên phải, nút xóa bên phải ảnh; bấm ảnh xem lớn (<x-lightbox>, các ảnh khác của văn
// bản xem bằng ← →). Chỉ đọc thì còn Download và xem lớn.
const Picture = Image.extend({
    addNodeView() {
        return ({ node, getPos, editor }) => {
            const edit = editor.isEditable;
            const dom = make('div', 'rte-img');
            dom.contentEditable = 'false';
            const frame = make('div', 'rte-img-frame');
            const img = make('img', '');
            img.draggable = false;
            const dl = make('a', 'rte-img-dl', icon('download'));
            dl.title = 'Download image';
            dl.setAttribute('aria-label', 'Download image');
            frame.append(img, dl);
            dom.append(frame);
            const draw = (n) => {
                img.src = dl.href = n.attrs.src;
                img.alt = n.attrs.alt || '';
                dl.download = n.attrs.alt || '';
                frame.style.width = n.attrs.width ? n.attrs.width + 'px' : '';
            };
            draw(node);

            img.addEventListener('click', () => {
                const items = [];
                let i = 0;
                editor.state.doc.descendants((n, p) => {
                    if (n.type.name !== 'image') return;
                    if (p === getPos()) i = items.length;
                    items.push({ url: n.attrs.src, name: n.attrs.alt || 'Image' });
                });
                window.dispatchEvent(new CustomEvent('open-lightbox', { detail: { items, i } }));
            });

            if (edit) {
                const del = make('button', 'rte-img-del', icon('x', 18));
                del.type = 'button';
                del.title = 'Delete image';
                del.setAttribute('aria-label', 'Delete image');
                del.addEventListener('click', () => {
                    const p = getPos();
                    if (p != null) editor.chain().focus().deleteRange({ from: p, to: p + node.nodeSize }).run();
                });
                frame.append(del);
                for (const side of ['left', 'right']) {
                    const bar = make('div', 'rte-img-bar rte-img-bar-' + side);
                    bar.setAttribute('aria-hidden', 'true');
                    bar.addEventListener('pointerdown', (e) => {
                        e.preventDefault();
                        bar.setPointerCapture(e.pointerId);
                        const x0 = e.clientX;
                        const w0 = frame.offsetWidth;
                        const max = dom.clientWidth - 2 * parseFloat(getComputedStyle(dom).paddingLeft);
                        let w = w0;
                        const move = (ev) => {
                            w = Math.round(Math.min(max, Math.max(80, w0 + (ev.clientX - x0) * (side === 'right' ? 2 : -2))));
                            frame.style.width = w + 'px';
                        };
                        const endDrag = (commit) => {
                            bar.removeEventListener('pointermove', move);
                            bar.removeEventListener('pointerup', onUp);
                            bar.removeEventListener('pointercancel', onCancel);
                            if (!commit) {
                                frame.style.width = node.attrs.width ? node.attrs.width + 'px' : '';
                                return;
                            }
                            const p = getPos();
                            if (p != null && w !== w0) editor.view.dispatch(editor.state.tr.setNodeMarkup(p, null, { ...node.attrs, width: w >= max ? null : w }));
                        };
                        const onUp = () => endDrag(true);
                        const onCancel = () => endDrag(false);
                        bar.addEventListener('pointermove', move);
                        bar.addEventListener('pointerup', onUp, { once: true });
                        bar.addEventListener('pointercancel', onCancel, { once: true });
                    });
                    frame.append(bar);
                }
            }

            return {
                dom,
                update(n) {
                    if (n.type !== node.type) return false;
                    node = n;
                    draw(n);
                    return true;
                },
                selectNode: () => dom.classList.add('is-selected'),
                deselectNode: () => dom.classList.remove('is-selected'),
                stopEvent: (e) => !!e.target.closest?.('.rte-img-bar, .rte-img-dl, .rte-img-del'),
                ignoreMutation: () => true,
            };
        };
    },
});

// ---- 2026-11-24, code block như Asana: tô màu cú pháp (lowlight), số dòng, nền dòng đang gõ, Tab thụt 2 dấu cách; rê chuột
// thì góc trên phải có ô ngôn ngữ và nút Copy. Danh sách ngôn ngữ theo Asana, thêm C++ và PHP (sinh viên hay dùng). "None"
// lưu language = null và tô như chữ thường (không đoán ngôn ngữ). Mermaid chỉ là chữ thường, không vẽ sơ đồ.
const lowlight = createLowlight({ plaintext, javascript, typescript, python, java, sql, xml, css, json, yaml, bash, go, csharp, kotlin, scala, swift, cpp, php });
lowlight.registerAlias({ plaintext: ['mermaid', 'text', 'txt'], bash: ['shell'] });
export const LANGS = [
    ['plaintext', 'None'], ['javascript', 'JavaScript'], ['typescript', 'TypeScript'], ['python', 'Python'], ['java', 'Java'], ['sql', 'SQL'],
    ['html', 'HTML'], ['xml', 'XML'], ['css', 'CSS'], ['json', 'JSON'], ['yaml', 'YAML'], ['bash', 'Shell'], ['go', 'Go'], ['csharp', 'C#'],
    ['kotlin', 'Kotlin'], ['mermaid', 'Mermaid'], ['scala', 'Scala'], ['swift', 'Swift'], ['cpp', 'C++'], ['php', 'PHP'],
].map(([id, label]) => ({ id, label }));
// Tên ngắn (Markdown hay dùng) về id của danh sách, để hiện đúng tên và dấu ✓
const LANG_ALIAS = { js: 'javascript', jsx: 'javascript', mjs: 'javascript', ts: 'typescript', tsx: 'typescript', py: 'python', sh: 'bash', zsh: 'bash', shell: 'bash', yml: 'yaml', cs: 'csharp', 'c#': 'csharp', kt: 'kotlin', 'c++': 'cpp', cc: 'cpp', golang: 'go', text: 'plaintext', txt: 'plaintext' };
export const langId = (l) => (l ? LANG_ALIAS[l.toLowerCase()] || l.toLowerCase() : 'plaintext');
const langLabel = (l) => LANGS.find((x) => x.id === langId(l))?.label || l; // ngôn ngữ lạ (từ Markdown) hiện nguyên tên

const codeLineKey = new PluginKey('codeLine');
const Code = CodeBlockLowlight.extend({
    addOptions() {
        return { ...this.parent?.(), pick: null }; // pick(pos, rect, langId): mở danh sách ngôn ngữ (editor.js)
    },
    // Dòng đang có con trỏ: decoration của khối mang số dòng (spec.line) cho node view tô nền
    addProseMirrorPlugins() {
        return [
            ...(this.parent?.() || []),
            new Plugin({
                key: codeLineKey,
                props: {
                    decorations(state) {
                        const { $head } = state.selection;
                        if ($head.parent.type.name !== 'codeBlock') return null;
                        const line = $head.parent.textBetween(0, $head.parentOffset).split('\n').length - 1;
                        const pos = $head.before();
                        return DecorationSet.create(state.doc, [Decoration.node(pos, pos + $head.parent.nodeSize, { class: 'is-active' }, { line })]);
                    },
                },
            }),
        ];
    },
    addNodeView() {
        const pick = this.options.pick;
        return ({ node, getPos, editor }) => {
            const dom = make('div', 'rte-code');
            const bar = make('div', 'rte-code-bar');
            bar.contentEditable = 'false';
            const lang = make('button', 'rte-code-lang');
            lang.type = 'button';
            const copy = make('button', 'rte-code-copy', icon('copy'));
            copy.type = 'button';
            copy.title = 'Copy code';
            copy.setAttribute('aria-label', 'Copy code');
            bar.append(lang, copy);
            const body = make('div', 'rte-code-body');
            const hl = make('div', 'rte-code-hl');
            hl.hidden = true;
            const nums = make('div', 'rte-code-nums');
            nums.contentEditable = 'false';
            nums.setAttribute('aria-hidden', 'true');
            const pre = make('pre', '');
            const code = make('code', '');
            pre.append(code);
            body.append(hl, nums, pre);
            dom.append(bar, body);
            let active = -1;
            const draw = () => {
                const label = langLabel(node.attrs.language);
                lang.replaceChildren(document.createTextNode(label));
                if (editor.isEditable) lang.insertAdjacentHTML('beforeend', icon('chevron-down', 14));
                lang.disabled = !editor.isEditable;
                lang.setAttribute('aria-label', 'Language: ' + label);
                lang.title = editor.isEditable ? 'Change the language' : '';
                const lines = node.textContent.split('\n').length;
                if (nums.childElementCount !== lines) nums.innerHTML = Array.from({ length: lines }, (_, i) => `<div>${i + 1}</div>`).join('');
                [...nums.children].forEach((d, i) => d.classList.toggle('is-active', i === active));
                const row = nums.children[active];
                hl.hidden = !row;
                if (row) Object.assign(hl.style, { top: row.offsetTop + 'px', height: row.offsetHeight + 'px' });
            };
            lang.addEventListener('click', () => pick?.(getPos(), lang.getBoundingClientRect(), langId(node.attrs.language)));
            copy.addEventListener('click', () => {
                const say = (text) => dom.dispatchEvent(new CustomEvent('app-toast', { detail: text, bubbles: true }));
                navigator.clipboard?.writeText(node.textContent).then(() => say('Code copied'), () => say('Could not copy'));
            });
            draw();
            return {
                dom,
                contentDOM: code,
                update(n, decorations) {
                    if (n.type !== node.type) return false;
                    node = n;
                    active = decorations.find((d) => d.spec.line != null)?.spec.line ?? -1;
                    draw();
                    return true;
                },
                stopEvent: (e) => bar.contains(e.target),
                ignoreMutation: (m) => m.type !== 'selection' && !code.contains(m.target),
            };
        };
    },
});

// Đợt 23, như Asana và Notion: rê chuột lên một khối (đoạn, tiêu đề, mục danh sách, bảng, ảnh) thì hiện nút 6 chấm bên
// trái, kéo nút để đưa khối tới chỗ khác. Nút nằm trong khung chứa editor (.rte, position: relative).
// 2026-11-24, như Asana: dòng trống đang gõ có nút + cả khi không rê chuột; bấm 6 chấm mở menu khối (menu(pos, rect):
// Turn into, Duplicate, Delete); rê lên khối thì nền khối sáng nhẹ (.rte-hover); tiêu đề có nút thu gọn (.rte-fold, Fold).
const LISTS = ['bulletList', 'orderedList', 'taskList'];

// 2026-11-24, thu gọn theo tiêu đề như Asana: tiêu đề cấp ngoài cùng ẩn các khối sau nó tới tiêu đề cùng cấp hoặc lớn hơn.
// P8: o.fold là khóa localStorage (kairo.fold.<pageId>): nạp khi dựng editor (trạng thái plugin, không phải giao dịch, nên không
// làm tài liệu "đã sửa"), lưu lại mỗi khi tiêu đề gập đổi (thứ tự + chữ, khớp bằng foldMatch)
const foldKey = new PluginKey('fold');
// Vị trí tiêu đề thu gọn đang ẩn khối cấp ngoài cùng thứ idx, false khi khối đó đang hiện
const hiddenBy = (doc, list, idx) => {
    let level = 0;
    let head = false;
    for (let i = 0, off = 0; i <= idx && i < doc.childCount; off += doc.child(i).nodeSize, i++) {
        const n = doc.child(i);
        if (n.type.name === 'heading' && n.attrs.level <= level) level = 0;
        if (level) {
            if (i === idx) return head;
            continue;
        }
        if (n.type.name === 'heading' && list.includes(off)) [level, head] = [n.attrs.level, off];
    }
    return false;
};
// Tiêu đề cấp ngoài cùng của tài liệu: { pos, text }
const heads = (doc) => {
    const out = [];
    doc.forEach((n, pos) => n.type.name === 'heading' && out.push({ pos, text: n.textContent }));
    return out;
};
// Tiêu đề đang gập (vị trí trong list) như sẽ lưu: { i, text }
const folded = (doc, list) => heads(doc).flatMap((h, i) => (list.includes(h.pos) ? [{ i, text: h.text }] : []));
const Fold = Extension.create({
    name: 'fold',
    addOptions: () => ({ store: null }),
    addProseMirrorPlugins() {
        const { store } = this.options;
        let saved = null; // chuỗi đã lưu sau cùng: chỉ ghi localStorage khi nó đổi
        return [
            new Plugin({
                key: foldKey,
                view: () => ({
                    update(view) {
                        if (!store) return;
                        const v = folded(view.state.doc, foldKey.getState(view.state));
                        const json = JSON.stringify(v);
                        if (json !== saved) keep(store, v.length ? v : null);
                        saved = json;
                    },
                }),
                state: {
                    init(config, state) {
                        if (!store) return [];
                        const hs = heads(state.doc);
                        return foldMatch(hs.map((h) => h.text), recall(store)).map((i) => hs[i].pos);
                    },
                    apply(tr, list, old, state) {
                        const t = tr.getMeta(foldKey);
                        // tiêu đề bị xóa hay kéo đi: bỏ khỏi danh sách, đừng để rơi sang tiêu đề kế tiếp (đổi cấp tiêu đề thì ruột còn nguyên)
                        let next = list.filter((p) => !tr.mapping.mapResult(p + 1).deletedAcross).map((p) => tr.mapping.map(p)).filter((p) => state.doc.nodeAt(p)?.type.name === 'heading');
                        if (t != null) return next.includes(t) ? next.filter((p) => p !== t) : [...next, t];
                        // Con trỏ đi vào phần đang ẩn (Enter ở cuối tiêu đề thu gọn, Outline, tìm kiếm): mở phần đó ra
                        if (!tr.docChanged && !tr.selectionSet) return next;
                        // tiêu đề thu gọn lồng nhau: mở dần từ ngoài vào tới khi khối có con trỏ hiện ra
                        for (let hid; (hid = hiddenBy(state.doc, next, state.selection.$head.index(0))) !== false; ) next = next.filter((p) => p !== hid);
                        return next;
                    },
                },
                props: {
                    decorations(state) {
                        const list = foldKey.getState(state);
                        if (!list.length) return null;
                        const deco = [];
                        let level = 0; // cấp của tiêu đề đang thu gọn, 0 khi không
                        state.doc.forEach((n, off) => {
                            const head = n.type.name === 'heading';
                            if (head && n.attrs.level <= level) level = 0;
                            if (level) return deco.push(Decoration.node(off, off + n.nodeSize, { class: 'rte-folded' }));
                            if (head && list.includes(off)) {
                                level = n.attrs.level;
                                deco.push(Decoration.node(off, off + n.nodeSize, { class: 'is-folded' }));
                            }
                        });
                        return DecorationSet.create(state.doc, deco);
                    },
                },
            }),
        ];
    },
});

const NO_IMAGE = Object.assign(new window.Image(), { src: 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==' });
const DragHandle = Extension.create({
    name: 'dragHandle',
    addOptions: () => ({ plus: null, menu: null }), // plus(pos): dòng trống hiện + thay 6 chấm, bấm để chèn khối (như Asana)
    addProseMirrorPlugins() {
        const editor = this.editor;
        const { plus, menu } = this.options;
        let dropAt = null; // drop() của view bên dưới, cho handleDrop
        let sync = null; // đặt lại nút theo con trỏ sau mỗi lần đổi trạng thái
        return [
            new Plugin({
                view(view) {
                    const host = view.dom.parentElement;
                    const h = make('div', 'rte-handle', icon('grip-vertical'));
                    h.draggable = true;
                    h.hidden = true;
                    h.setAttribute('role', 'button');
                    host.append(h);
                    const bg = make('div', 'rte-hover');
                    bg.hidden = true;
                    host.append(bg);
                    const fb = make('button', 'rte-fold');
                    fb.type = 'button';
                    fb.hidden = true;
                    host.append(fb);
                    let at = null; // { pos, dom } của khối dưới con trỏ
                    let hovering = false;
                    let lastY = 0; // chuột ở đâu, để tìm lại khối khi tài liệu đổi dưới chuột

                    // Khối con của node chứa y; danh sách thì đi vào từng mục (mục lồng nhau thắng)
                    const hit = (parent, start, y) => {
                        let res = null;
                        parent.forEach((child, off) => {
                            if (res) return;
                            const pos = start + off;
                            const dom = view.nodeDOM(pos);
                            if (!(dom instanceof HTMLElement)) return;
                            const r = dom.getBoundingClientRect();
                            if (y < r.top - 4 || y > r.bottom + 4) return;
                            if (LISTS.includes(child.type.name)) res = hit(child, pos + 1, y) || { pos, dom };
                            else if (child.type.name === 'listItem' || child.type.name === 'taskItem') {
                                let inner = null;
                                child.forEach((g, o) => {
                                    const d = !inner && LISTS.includes(g.type.name) && view.nodeDOM(pos + 1 + o);
                                    const rr = d && d.getBoundingClientRect();
                                    if (rr && y >= rr.top && y <= rr.bottom) inner = hit(g, pos + 2 + o, y);
                                });
                                res = inner || { pos, dom, item: true };
                            } else res = { pos, dom };
                        });
                        return res;
                    };
                    const hide = () => {
                        h.hidden = bg.hidden = fb.hidden = true;
                        at = null;
                    };
                    // Dòng trống đang gõ (đoạn văn cấp ngoài cùng): + đứng sẵn như Asana
                    const cursor = () => {
                        if (!plus || !editor.isEditable || !view.hasFocus()) return null;
                        const { $from, empty } = view.state.selection;
                        if (!empty || $from.depth !== 1 || $from.parent.type.name !== 'paragraph' || $from.parent.content.size) return null;
                        const dom = view.nodeDOM($from.before());
                        return dom instanceof HTMLElement ? { pos: $from.before(), dom } : null;
                    };
                    const rest = () => {
                        const c = cursor();
                        c ? show(c, false) : hide();
                    };

                    // Chỗ thả (Notion): mục danh sách thả trước/sau mục dưới con trỏ, khối khác (hoặc mục ra ngoài danh sách)
                    // thả giữa các khối cấp ngoài cùng, không chui vào trong khối khác. Vạch xanh báo trước chỗ đó.
                    const line = make('div', 'rte-dropline');
                    line.hidden = true;
                    host.append(line);
                    let moving = null; // khối đang kéo { pos, list, itemType }; nhóm đang chọn thêm { group (runs), end, items, blocks }
                    const spot = (y) => {
                        const box = host.getBoundingClientRect();
                        const at = (pos, dom, after) => {
                            const r = dom.getBoundingClientRect();
                            return { pos, top: (after ? r.bottom : r.top) - box.top, left: r.left - box.left, width: r.width };
                        };
                        const over = moving.list && hit(view.state.doc, 0, y);
                        if (over && over.item && view.state.doc.nodeAt(over.pos).type === moving.itemType) {
                            const r = over.dom.getBoundingClientRect();
                            const after = y > r.top + r.height / 2;
                            return { ...at(over.pos, over.dom, after), pos: after ? over.pos + view.state.doc.nodeAt(over.pos).nodeSize : over.pos, list: false };
                        }
                        let res = null;
                        let last = false; // khối hiện ngay trước đang là chỗ thả (sau nó)
                        view.state.doc.forEach((n, off) => {
                            const dom = view.nodeDOM(off);
                            if (!(dom instanceof HTMLElement)) return;
                            const r = dom.getBoundingClientRect();
                            if (!r.height) return last && (res.pos = off + n.nodeSize); // thả sau tiêu đề thu gọn: sau cả phần đang ẩn
                            last = y > r.top + r.height / 2;
                            if (!res || last) res = last ? { ...at(off, dom, true), pos: off + n.nodeSize } : at(off, dom, false);
                        });
                        return res && { ...res, list: !!moving.list };
                    };
                    const over = (e) => {
                        if (!moving) return;
                        e.preventDefault();
                        const s = spot(e.clientY);
                        if (!s) return;
                        Object.assign(line.style, { top: s.top - 1 + 'px', left: s.left + 'px', width: s.width + 'px' });
                        line.hidden = false;
                    };
                    const drop = (e) => {
                        const m = moving;
                        const s = m && spot(e.clientY);
                        end();
                        if (!s) return false;
                        e.preventDefault();
                        const node = view.state.doc.nodeAt(m.pos);
                        const stop = m.group ? m.end : m.pos + node.nodeSize;
                        if (s.pos >= m.pos && s.pos <= stop) return true; // thả lại chỗ cũ
                        // Đóng nhóm Undo trước khi kéo thả khối để Ctrl+Z chỉ hoàn tác thao tác kéo, không nuốt chữ vừa gõ
                        view.dispatch(closeHistory(view.state.tr));
                        const tr = m.group ? removeRuns(view.state.tr, m.group) : view.state.tr.deleteRange(m.pos, stop);
                        const to = tr.mapping.map(s.pos);
                        if (m.group) {
                            const content = Fragment.from(m.list && !s.list ? m.items : m.blocks); // giữa các mục cùng loại: chèn mục
                            tr.insert(to, content).setSelection(Selection.near(tr.doc.resolve(to)));
                            tr.setMeta(pickKey, picked(units(tr.doc).filter((u) => u.pos >= to && u.end <= to + content.size))); // vẫn chọn nhóm ở chỗ mới
                        } else {
                            tr.insert(to, s.list ? m.list.create(null, node) : node); // mục đưa ra ngoài thành danh sách riêng
                            try {
                                tr.setSelection(NodeSelection.create(tr.doc, s.list ? to + 1 : to));
                            } catch {}
                        }
                        view.dispatch(tr.scrollIntoView());
                        view.focus();
                        return true;
                    };
                    // Hình mờ như Notion: bản sao các khối đang kéo, đúng cỡ chữ và bề rộng, đi theo con trỏ.
                    // Không dùng ảnh kéo của trình duyệt: Chrome cắt và làm nhạt ảnh lớn, chỉ chụp được một phần tử
                    let ghost = null; // { el, x, y (con trỏ lúc bắt đầu kéo) }
                    const follow = (e) => (ghost.el.style.transform = `translate(${e.clientX - ghost.x}px, ${e.clientY - ghost.y}px)`);
                    const lift = (doms, e) => {
                        land();
                        const el = make('div', host.className + ' rte-ghost');
                        const body = make('div', view.dom.className);
                        el.append(body);
                        el.setAttribute('aria-hidden', 'true');
                        const src = doms.map((d) => (d.tagName === 'LI' ? d.parentElement : d)); // mục đi kèm danh sách chứa nó
                        doms.forEach((d, i) => {
                            const copy = d.cloneNode(true);
                            if (src[i] === d) return body.append(copy);
                            if (src[i] !== src[i - 1]) {
                                const list = src[i].cloneNode(false);
                                if (list.tagName === 'OL') list.start = src[i].start + [...src[i].children].indexOf(d);
                                body.append(list);
                            }
                            body.lastElementChild.append(copy);
                        });
                        body.classList.remove('is-picking');
                        for (const n of body.querySelectorAll('*')) {
                            n.classList.remove('is-picked', 'ProseMirror-selectednode', 'is-selected');
                            n.removeAttribute('id');
                            if (n.tagName === 'IFRAME') n.removeAttribute('src'); // không tải lại nội dung nhúng
                        }
                        const r = src.map((d) => d.getBoundingClientRect());
                        const left = Math.min(...r.map((b) => b.left));
                        const { color, fontSize } = getComputedStyle(view.dom);
                        Object.assign(el.style, { left: left + 'px', top: doms[0].getBoundingClientRect().top + 'px', width: Math.max(...r.map((b) => b.right)) - left + 'px', color, fontSize });
                        document.body.append(el);
                        ghost = { el, x: e.clientX, y: e.clientY };
                        document.addEventListener('dragover', follow);
                        e.dataTransfer.setDragImage(NO_IMAGE, 0, 0);
                    };
                    const land = () => {
                        document.removeEventListener('dragover', follow);
                        ghost?.el.remove();
                        ghost = null;
                    };
                    const end = () => {
                        land();
                        moving = null;
                        view.dragging = null; // ProseMirror chỉ tự xóa khi thả trong văn bản; thả ở lề thì còn, place() bỏ qua mãi và mất nút
                        line.hidden = true;
                        host.classList.remove('is-moving');
                        hide();
                    };
                    dropAt = (e) => drop(e);
                    const hostDrop = (e) => moving && !view.dom.contains(e.target) && drop(e); // thả vào lề, ngoài văn bản
                    // Đặt nút cạnh khối a; hover: chuột đang trên khối (thêm nền sáng và nút thu gọn của tiêu đề)
                    const show = (a, hover) => {
                        at = a;
                        const box = host.getBoundingClientRect();
                        const r = at.dom.getBoundingClientRect();
                        // mục danh sách: bên trái dấu đầu dòng (nằm trong lề của ul/ol)
                        const left = at.dom.tagName === 'LI' ? at.dom.parentElement.getBoundingClientRect().left : r.left;
                        const line = Math.min(r.height, parseFloat(getComputedStyle(at.dom).lineHeight) || 20);
                        const top = r.top - box.top + (at.dom.classList.contains('rte-img') ? 4 : line / 2 - 11);
                        h.style.left = left - box.left - 24 + 'px';
                        h.style.top = top + 'px';
                        // mục có dấu đầu dòng đã có sẵn lề tới dấu, CSS lùi ít hơn khối thường (app.css, .rte-page)
                        h.classList.toggle('is-item', at.dom.tagName === 'LI' && at.dom.parentElement.dataset.type !== 'taskList');
                        look();
                        h.hidden = false;
                        bg.hidden = !hover;
                        if (hover) Object.assign(bg.style, { top: r.top - box.top - 3 + 'px', height: r.height + 6 + 'px', left: left - box.left - 48 + 'px', width: r.right - left + 56 + 'px' });
                        const n = view.state.doc.nodeAt(at.pos);
                        fb.hidden = !(hover && n?.type.name === 'heading' && n.content.size && view.state.doc.resolve(at.pos).depth === 0);
                        if (!fb.hidden) {
                            const folded = foldKey.getState(view.state).includes(at.pos);
                            fb.innerHTML = icon(folded ? 'chevron-right' : 'chevron-down');
                            fb.title = folded ? 'Expand section' : 'Collapse section';
                            fb.setAttribute('aria-label', fb.title);
                            fb.setAttribute('aria-expanded', String(!folded));
                            Object.assign(fb.style, { left: r.left - box.left - 22 + 'px', top: top + 'px' });
                        }
                    };
                    const place = (e) => {
                        if (!editor.isEditable || view.dragging) return;
                        if (h.contains(e.target) || fb.contains(e.target) || e.target.closest?.('.rte-tbl-ctrl, .rte-tbl-menu, .column-resize-handle')) return;
                        lastY = e.clientY;
                        const a = hit(view.state.doc, 0, e.clientY);
                        hovering = !!a;
                        a ? show(a, true) : rest();
                    };
                    // Dòng trống: + (bấm mở menu chèn khối), không kéo. Như Asana: chỉ đoạn văn, tiêu đề trống vẫn là 6 chấm
                    const empty = () => {
                        const n = at && view.state.doc.nodeAt(at.pos);
                        return !!(plus && n && n.type.name === 'paragraph' && !n.content.size);
                    };
                    let shown = '';
                    const look = () => {
                        const kind = empty() ? 'plus' : 'grip-vertical';
                        if (kind === shown) return;
                        shown = kind;
                        h.innerHTML = icon(kind);
                        h.draggable = kind !== 'plus';
                        h.title = kind === 'plus' ? 'Insert a block' : menu ? 'Drag to move, click for options' : 'Drag to move';
                        h.setAttribute('aria-label', kind === 'plus' ? 'Insert a block' : 'Block options');
                    };
                    h.addEventListener('mousedown', (e) => empty() && e.preventDefault()); // giữ con trỏ trong văn bản
                    h.addEventListener('click', () => {
                        if (!at) return;
                        if (empty()) return plus(at.pos);
                        if (menu) return menu(at.pos, h.getBoundingClientRect());
                        // Không có menu (ô mô tả của việc), như Asana: bấm 6 chấm thì chọn cả khối, con trỏ ở lại trong ô
                        const n = view.state.doc.nodeAt(at.pos);
                        const { doc } = view.state;
                        const sel = n.isAtom || n.type.name === 'table' || n.type.name === 'columns' ? NodeSelection.create(doc, at.pos) // ảnh, công thức, bảng, cột: chọn cả khối
                            : TextSelection.between(doc.resolve(at.pos + 1), doc.resolve(at.pos + n.nodeSize - 1));
                        view.dispatch(view.state.tr.setSelection(sel));
                        view.focus();
                    });
                    fb.addEventListener('mousedown', (e) => e.preventDefault());
                    fb.addEventListener('click', () => {
                        if (!at) return;
                        view.dispatch(view.state.tr.setMeta(foldKey, at.pos).setMeta('addToHistory', false));
                        show(at, true);
                    });
                    const leave = (e) => {
                        if (host.contains(e.relatedTarget)) return;
                        hovering = false;
                        rest();
                    };
                    sync = () => (hovering ? at && look() : !moving && rest()); // gõ chữ vào dòng trống thì + thành 6 chấm
                    const blur = () => setTimeout(() => sync?.());
                    const start = (e) => {
                        if (!at) return e.preventDefault();
                        // như Notion: nút 6 chấm của một khối đang chọn (BoxSelect) thì cả nhóm đi theo
                        const p = pickKey.getState(view.state);
                        const group = p && at.pos >= p.from && at.pos < p.to ? runs(view.state.doc, p.units) : null;
                        const blocks = group?.flatMap((r) => (r.list ? [r.list.type.create(r.list.attrs, r.nodes)] : r.nodes));
                        const sel = group ? null : NodeSelection.create(view.state.doc, at.pos);
                        if (sel) view.dispatch(view.state.tr.setSelection(sel));
                        const slice = sel ? sel.content() : new Slice(Fragment.from(blocks), 0, 0);
                        const { dom, text } = view.serializeForClipboard(slice);
                        e.dataTransfer.clearData();
                        e.dataTransfer.setData('text/html', dom.innerHTML);
                        e.dataTransfer.setData('text/plain', text);
                        e.dataTransfer.effectAllowed = 'copyMove';
                        // Nhóm quá dài: 50 khối đầu đã cao hơn màn hình; mọi khối của nhóm đang bị ẩn (trong tiêu đề gập) thì lấy khối có nút
                        const shown = group ? p.units.map((u) => view.nodeDOM(u.pos)).filter((d) => d instanceof HTMLElement && d.getClientRects().length).slice(0, 50) : [];
                        lift(shown.length ? shown : [at.dom], e);
                        view.dragging = { slice, move: true, node: sel };
                        if (group) {
                            const type = group[0].list?.type;
                            const items = group.flatMap((r) => r.nodes);
                            // toàn mục của cùng một loại danh sách thì thả được giữa các mục như kéo một mục
                            moving = { group, pos: group[0].from, end: group.at(-1).to, blocks, items, itemType: items[0].type, list: type && group.every((r) => r.list?.type === type) ? type : null };
                        } else {
                            moving = { pos: at.pos, list: at.item ? view.state.doc.resolve(at.pos).parent.type : null, itemType: view.state.doc.nodeAt(at.pos).type };
                        }
                        host.classList.add('is-moving');
                    };
                    host.addEventListener('mousemove', place);
                    host.addEventListener('mouseleave', leave);
                    host.addEventListener('dragover', over);
                    host.addEventListener('drop', hostDrop);
                    h.addEventListener('dragstart', start);
                    h.addEventListener('dragend', end);
                    view.dom.addEventListener('focus', blur);
                    view.dom.addEventListener('blur', blur);
                    return {
                        // Tài liệu đổi (gõ, xóa, Ctrl+A Delete) khi chuột đang trên khối: at.pos cũ có thể đã ra ngoài tài liệu, tìm lại khối dưới chuột
                        update: (v, prev) => {
                            if (hovering && !moving && v.state.doc !== prev.doc) {
                                const a = hit(v.state.doc, 0, lastY);
                                hovering = !!a;
                                return a ? show(a, true) : rest();
                            }
                            sync();
                        },
                        destroy() {
                            host.removeEventListener('mousemove', place);
                            host.removeEventListener('mouseleave', leave);
                            host.removeEventListener('dragover', over);
                            host.removeEventListener('drop', hostDrop);
                            land();
                            view.dom.removeEventListener('focus', blur);
                            view.dom.removeEventListener('blur', blur);
                            h.remove();
                            bg.remove();
                            fb.remove();
                            line.remove();
                            dropAt = sync = null;
                        },
                    };
                },
                // Thả trong văn bản: ProseMirror hỏi handleDrop trước khi tự chèn
                props: { handleDrop: (view, e) => (dropAt ? dropAt(e) : false) },
            }),
        ];
    },
});

// 2026-11-30, như Notion: giữ chuột ở chỗ trống của Page (lề, ngoài chữ) rồi kéo thành khung, các khối khung chạm vào được chọn
// (mục danh sách tính từng mục). Đang chọn: Delete/Backspace xóa, Ctrl+C/X chép/cắt, kéo nút 6 chấm của một khối
// trong nhóm thì cả nhóm đổi chỗ (DragHandle), Esc hoặc bấm chỗ khác thì bỏ chọn.
// Chỉ bật khi editor nằm trong vùng có data-box-select (task-view.blade.php, Page).
const pickKey = new PluginKey('boxSelect');
// Các khối chọn được, theo thứ tự trong tài liệu: khối cấp ngoài cùng, danh sách thì từng mục của nó
const units = (doc) => {
    const out = [];
    doc.forEach((n, off) => {
        if (LISTS.includes(n.type.name)) n.forEach((item, o) => out.push({ pos: off + 1 + o, end: off + 1 + o + item.nodeSize }));
        else out.push({ pos: off, end: off + n.nodeSize });
    });
    return out;
};
const picked = (list) => (list.length ? { from: list[0].pos, to: list.at(-1).end, units: list } : null);
// Các khối đang chọn gom thành đoạn liền nhau cùng nơi chứa: { from, to, list (danh sách chứa, null là cấp ngoài cùng), nodes };
// chọn hết mục của danh sách thì đoạn là cả danh sách
const runs = (doc, list) => {
    const out = [];
    for (const u of list) {
        const $p = doc.resolve(u.pos);
        const at = $p.depth ? $p.before() : -1;
        if (out.at(-1)?.at !== at) out.push({ at, list: $p.depth ? $p.parent : null, from: u.pos, nodes: [] });
        Object.assign(out.at(-1), { to: u.end }).nodes.push(doc.nodeAt(u.pos));
    }
    return out.map((r) => (r.list?.childCount === r.nodes.length ? { ...r, from: r.at, to: r.at + r.list.nodeSize } : r));
};
// Xóa từng đoạn, từ cuối lên: hai danh sách ở hai đầu không bị nối vào nhau
const removeRuns = (tr, list) => list.reduceRight((t, r) => t.delete(r.from, r.to), tr);
const removePicked = (view, p) => view.dispatch(removeRuns(view.state.tr, runs(view.state.doc, p.units)).scrollIntoView());
const BoxSelect = Extension.create({
    name: 'boxSelect',
    addProseMirrorPlugins() {
        const editor = this.editor;
        const clear = (view) => pickKey.getState(view.state) && view.dispatch(view.state.tr.setMeta(pickKey, null));
        return [
            new Plugin({
                key: pickKey,
                state: {
                    init: () => null,
                    // { from, to, units }: bỏ chọn khi tài liệu hoặc con trỏ đổi (trừ đoạn trống cuối trang editor tự thêm sau khi thả nhóm)
                    apply: (tr, v) => {
                        if (tr.getMeta(pickKey) !== undefined) return tr.getMeta(pickKey);
                        if (!tr.docChanged && !tr.selectionSet) return v;
                        if (!v || !tr.getMeta('appendedTransaction')) return null;
                        return picked(v.units.map((u) => ({ pos: tr.mapping.map(u.pos), end: tr.mapping.map(u.end, -1) })));
                    },
                },
                props: {
                    decorations: (state) => {
                        const p = pickKey.getState(state);
                        return p ? DecorationSet.create(state.doc, p.units.map((u) => Decoration.node(u.pos, u.end, { class: 'is-picked' }))) : null;
                    },
                    attributes: (state) => (pickKey.getState(state) ? { class: 'is-picking' } : {}),
                    handleKeyDown: (view, e) => {
                        const p = pickKey.getState(view.state);
                        if (!p) return false;
                        if (e.key === 'Escape') return clear(view), true;
                        if (e.key !== 'Backspace' && e.key !== 'Delete') return false;
                        removePicked(view, p);
                        return true;
                    },
                    handleDOMEvents: {
                        mousedown: (view) => (clear(view), false), // bấm vào chữ đúng chỗ con trỏ cũ thì không có giao dịch đổi chọn
                        copy: (view, e) => copy(view, e, false),
                        cut: (view, e) => copy(view, e, true),
                    },
                },
                view(view) {
                    const area = view.dom.closest('[data-box-select]');
                    if (!area) return {};
                    const host = view.dom.parentElement;
                    const box = make('div', 'rte-box');
                    box.hidden = true;
                    document.body.append(box);
                    let drag = null; // { x, y (theo nội dung vùng cuộn), cx, cy, moved, raf }
                    const SKIP = 'button, a, input, textarea, select, label, aside, [role=button], [role=menu], [role=dialog], .rte-tbl-ctrl, .rte-tbl-menu, .column-resize-handle';
                    const pick = () => {
                        const top = Math.min(drag.y - area.scrollTop, drag.cy), bottom = Math.max(drag.y - area.scrollTop, drag.cy);
                        const left = Math.min(drag.x, drag.cx), right = Math.max(drag.x, drag.cx);
                        Object.assign(box.style, { left: left + 'px', top: top + 'px', width: right - left + 'px', height: bottom - top + 'px' });
                        const col = host.getBoundingClientRect(); // chạm cột chữ ở bất kỳ đâu theo chiều ngang (mục danh sách thụt vào)
                        const hit = left <= col.right && right >= col.left;
                        const all = units(view.state.doc);
                        const rects = all.map((u) => {
                            const d = view.nodeDOM(u.pos);
                            return d instanceof HTMLElement ? d.getBoundingClientRect() : null;
                        });
                        const shown = (k) => rects[k] && rects[k].height;
                        const on = all.map((u, k) => hit && shown(k) && rects[k].top <= bottom && rects[k].bottom >= top);
                        const i = on.indexOf(true);
                        let j = on.lastIndexOf(true);
                        // khối ẩn sau tiêu đề đang thu gọn đi cùng tiêu đề, kẻo xóa tiêu đề mà phần thân lòi ra mục trên
                        while (i >= 0 && j + 1 < all.length && !shown(j + 1)) j++;
                        const list = i < 0 ? [] : all.slice(i, j + 1);
                        const now = pickKey.getState(view.state);
                        const same = now ? list.length && now.from === list[0].pos && now.to === list.at(-1).end : !list.length;
                        if (same) return;
                        const tr = view.state.tr.setMeta(pickKey, picked(list));
                        if (list.length) tr.setSelection(Selection.near(tr.doc.resolve(list[0].pos)));
                        view.dispatch(tr.setMeta('addToHistory', false));
                    };
                    // Kéo sát mép trên/dưới thì cuộn vùng theo
                    const loop = () => {
                        const r = area.getBoundingClientRect();
                        const step = drag.cy > r.bottom - 40 ? 12 : drag.cy < r.top + 40 ? -12 : 0;
                        if (step) area.scrollTop += step;
                        pick();
                        drag.raf = requestAnimationFrame(loop);
                    };
                    const down = (e) => {
                        if (e.button !== 0 || !editor.isEditable || view.dom.contains(e.target) || e.target.closest(SKIP)) return;
                        const a = area.getBoundingClientRect();
                        if (e.clientX >= a.left + area.clientLeft + area.clientWidth || e.clientY >= a.top + area.clientTop + area.clientHeight) return; // thanh cuộn
                        clear(view);
                        e.preventDefault(); // không bôi đen chữ của trình duyệt
                        const hr = host.getBoundingClientRect();
                        const below = e.clientY >= hr.bottom - 4 && e.clientX >= hr.left - 32 && e.clientX <= hr.right + 32;
                        drag = { x: e.clientX, y: e.clientY + area.scrollTop, cx: e.clientX, cy: e.clientY, moved: false, below };
                        document.addEventListener('mousemove', move);
                        document.addEventListener('mouseup', up);
                    };
                    const move = (e) => {
                        Object.assign(drag, { cx: e.clientX, cy: e.clientY });
                        if (drag.moved || Math.hypot(e.clientX - drag.x, e.clientY + area.scrollTop - drag.y) < 4) return;
                        drag.moved = true;
                        box.hidden = false;
                        host.classList.add('is-boxing'); // ẩn nút 6 chấm, nền khối dưới chuột trong lúc kéo
                        loop();
                    };
                    const stop = () => {
                        document.removeEventListener('mousemove', move);
                        document.removeEventListener('mouseup', up);
                        cancelAnimationFrame(drag.raf);
                        box.hidden = true;
                        host.classList.remove('is-boxing');
                    };
                    const up = () => {
                        const wasMove = drag.moved;
                        const wasBelow = drag.below;
                        if (wasMove) pick(); // lần di chuột cuối có thể chưa kịp vẽ (thả ngay)
                        stop();
                        drag = null;
                        if (pickKey.getState(view.state)) {
                            view.focus(); // phím Delete, Ctrl+C đi vào editor
                            return;
                        }
                        // Click-Below-Content: nhấp đơn vào vùng đệm đáy (Scroll Past End) đặt con trỏ vào dòng cuối
                        if (!wasMove && wasBelow && editor.isEditable) {
                            const last = view.state.doc.lastChild;
                            if (!last || last.type.name !== 'paragraph') {
                                const endPos = view.state.doc.content.size;
                                const pType = view.state.schema.nodes.paragraph;
                                if (pType) {
                                    const tr = view.state.tr.insert(endPos, pType.create());
                                    tr.setSelection(TextSelection.create(tr.doc, endPos + 1));
                                    view.dispatch(tr.scrollIntoView());
                                    view.focus();
                                }
                            } else {
                                const endPos = Math.max(1, view.state.doc.content.size - 1);
                                view.dispatch(view.state.tr.setSelection(TextSelection.near(view.state.doc.resolve(endPos), -1)));
                                view.focus();
                            }
                        }
                    };
                    area.addEventListener('mousedown', down);
                    return {
                        destroy() {
                            area.removeEventListener('mousedown', down);
                            if (drag) stop();
                            box.remove();
                        },
                    };
                },
            }),
        ];
    },
});
// Chép (cắt) các khối đang chọn như ProseMirror tự chép: HTML cho editor, chữ thường cho chỗ khác
const copy = (view, e, cut) => {
    const p = pickKey.getState(view.state);
    if (!p || !e.clipboardData) return false;
    e.preventDefault();
    const { dom, text } = view.serializeForClipboard(view.state.doc.slice(p.from, p.to));
    e.clipboardData.setData('text/html', dom.innerHTML);
    e.clipboardData.setData('text/plain', text);
    if (cut) removePicked(view, p);
    return true;
};

// Đợt 23, Search this page như Asana: mọi chỗ khớp (không phân biệt hoa thường) được tô, chỗ đang chọn đậm hơn.
// Tìm trong từng khối chữ, nên khớp được qua chỗ đổi kiểu chữ (đậm, link...).
export function matches(doc, q) {
    const out = [];
    const ql = (q || '').toLowerCase();
    if (!ql) return out;
    doc.descendants((n, pos) => {
        if (!n.isTextblock) return true;
        let text = '';
        const at = []; // vị trí trong văn bản của từng ký tự
        n.forEach((c, off) => {
            const s = c.isText ? c.text : '\n';
            for (let k = 0; k < s.length; k++) at.push(pos + 1 + off + (c.isText ? k : 0));
            text += s;
        });
        text = text.toLowerCase();
        for (let i = text.indexOf(ql); i >= 0; i = text.indexOf(ql, i + ql.length)) out.push({ from: at[i], to: at[i + ql.length - 1] + 1 });
        return false;
    });
    return out;
}
const findKey = new PluginKey('find');
const Find = Extension.create({
    name: 'find',
    addProseMirrorPlugins() {
        return [
            new Plugin({
                key: findKey,
                state: { init: () => ({ q: '', i: 0 }), apply: (tr, v) => tr.getMeta(findKey) || v },
                props: {
                    decorations(state) {
                        const { q, i } = findKey.getState(state);
                        const list = matches(state.doc, q);
                        if (!list.length) return null;
                        const cur = ((i % list.length) + list.length) % list.length;
                        return DecorationSet.create(state.doc, list.map((m, k) => Decoration.inline(m.from, m.to, { class: k === cur ? 'rte-find is-current' : 'rte-find' })));
                    },
                },
            }),
        ];
    },
});
// Mở mọi tiêu đề đang thu gọn che mất vị trí pos (dùng cho Search this page, Outline, Comment thread — WS5)
export function unfoldPos(view, pos) {
    if (!view || pos == null) return;
    const list = foldKey.getState(view.state);
    if (!list?.length) return;
    const clamped = Math.max(0, Math.min(pos, view.state.doc.content.size));
    const idx = view.state.doc.resolve(clamped).index(0);
    for (let guard = 0; guard < 12; guard++) {
        const cur = foldKey.getState(view.state);
        const hid = hiddenBy(view.state.doc, cur, idx);
        if (hid === false) break;
        view.dispatch(view.state.tr.setMeta(foldKey, hid).setMeta('addToHistory', false));
    }
}

// Đặt chữ cần tìm và chỗ thứ i (vòng quanh), cuộn tới chỗ đó; trả số chỗ khớp
export function find(editor, q, i) {
    editor.view.dispatch(editor.state.tr.setMeta(findKey, { q, i }));
    const list = matches(editor.state.doc, q);
    const cur = list[((i % list.length) + list.length) % list.length];
    if (cur) {
        unfoldPos(editor.view, cur.from);
        const { node } = editor.view.domAtPos(cur.from);
        (node.nodeType === 3 ? node.parentElement : node)?.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    }
    return list.length;
}

// Đợt 24, Mention như Asana: "@" + tên thành viên thành một khối nhỏ <span data-mention="id">@Tên</span> (máy chủ giữ
// data-mention là số để biết ai được nhắc)
const Mention = Node.create({
    name: 'mention',
    group: 'inline',
    inline: true,
    atom: true,
    selectable: false,
    addAttributes: () => ({
        id: { default: null, parseHTML: (el) => el.getAttribute('data-mention'), renderHTML: (a) => ({ 'data-mention': a.id }) },
        label: { default: '', parseHTML: (el) => (el.textContent || '').replace(/^@/, ''), renderHTML: () => ({}) },
    }),
    parseHTML: () => [{ tag: 'span[data-mention]' }],
    renderHTML: ({ node, HTMLAttributes }) => ['span', mergeAttributes(HTMLAttributes), '@' + node.attrs.label],
    renderText: ({ node }) => '@' + node.attrs.label,
});

// Đợt 24, bình luận gắn chữ của Page (như Asana): đoạn chữ được bình luận mang mark comment (span data-comment = id
// luồng), lưu cùng nội dung page. Chỉ luồng còn mở mới được tô (lớp trang trí, theo danh sách luồng mở), luồng đang chọn
// tô đậm hơn; Resolve hay xóa hết bình luận thì chữ trở lại bình thường mà không phải sửa nội dung.
const CommentMark = Mark.create({
    name: 'comment',
    inclusive: false,
    excludes: '', // chồng được nhiều luồng lên cùng chữ
    addAttributes: () => ({ thread: { default: null, parseHTML: (el) => el.getAttribute('data-comment'), renderHTML: (a) => ({ 'data-comment': a.thread }) } }),
    parseHTML: () => [{ tag: 'span[data-comment]' }],
    renderHTML: ({ HTMLAttributes }) => ['span', mergeAttributes(HTMLAttributes), 0],
});
const lookKey = new PluginKey('commentLook');
const CommentLook = Extension.create({
    name: 'commentLook',
    addProseMirrorPlugins() {
        return [
            new Plugin({
                key: lookKey,
                state: { init: () => ({ open: [], active: null }), apply: (tr, v) => tr.getMeta(lookKey) || v },
                props: {
                    decorations(state) {
                        const { open, active } = lookKey.getState(state);
                        if (!open.length) return null;
                        const list = [];
                        state.doc.descendants((n, pos) => {
                            if (!n.isText) return;
                            for (const m of n.marks)
                                if (m.type.name === 'comment' && open.includes(m.attrs.thread))
                                    list.push(Decoration.inline(pos, pos + n.nodeSize, { class: 'rte-cmt' + (m.attrs.thread === active ? ' is-active' : ''), 'data-thread': m.attrs.thread }));
                        });
                        return DecorationSet.create(state.doc, list);
                    },
                },
            }),
        ];
    },
});
// Luồng còn mở (được tô) và luồng đang chọn
export function lookComments(editor, open, active) {
    editor.view.dispatch(editor.state.tr.setMeta(lookKey, { open, active }).setMeta('addToHistory', false));
}
// Vị trí đầu tiên của chữ thuộc luồng (để cuộn tới), null khi chữ đã bị xóa
// Đoạn chữ from..to đếm theo ký tự qua các text node (máy chủ đếm cùng cách, DocumentService::markNode)
export function textSpan(doc, from, to) {
    const span = { from: 0, to: 0, text: '' };
    doc.descendants((n, pos) => {
        if (!n.isText) return;
        const cut = (at) => n.text.slice(0, Math.max(0, at - pos));
        span.from += [...cut(from)].length;
        span.to += [...cut(to)].length;
        span.text += n.text.slice(Math.max(0, from - pos), Math.max(0, to - pos));
    });
    return span;
}
export function threadPos(doc, thread) {
    let at = null;
    doc.descendants((n, pos) => {
        if (at === null && n.isText && n.marks.some((m) => m.type.name === 'comment' && m.attrs.thread === thread)) at = pos;
        return at === null;
    });
    return at;
}

// Bảng nâng cao: 8 màu nền semantic (Light/Dark tự thích ứng qua data-bg) + căn lề trái/giữa/phải (khớp GFM)
const CELL_BGS = ['gray', 'blue', 'green', 'amber', 'red', 'purple', 'pink', 'teal'];
const CELL_BG_LABELS = { gray: 'Gray', blue: 'Blue', green: 'Green', amber: 'Amber', red: 'Red', purple: 'Purple', pink: 'Pink', teal: 'Teal' };
const CELL_ALIGNS = ['left', 'center', 'right'];
const cellExtraAttrs = () => ({
    align: {
        default: null,
        parseHTML: (el) => {
            const v = (el.getAttribute('data-align') || el.style?.textAlign || el.getAttribute('align') || '').toLowerCase();
            return CELL_ALIGNS.includes(v) ? v : null;
        },
        renderHTML: (a) => (CELL_ALIGNS.includes(a.align) ? { 'data-align': a.align } : {}),
    },
    bg: {
        default: null,
        parseHTML: (el) => {
            const v = (el.getAttribute('data-bg') || '').toLowerCase();
            return CELL_BGS.includes(v) ? v : null;
        },
        renderHTML: (a) => (CELL_BGS.includes(a.bg) ? { 'data-bg': a.bg } : {}),
    },
});
const CustomTableCell = TableCell.extend({
    addAttributes() {
        return { ...this.parent?.(), ...cellExtraAttrs() };
    },
});
const CustomTableHeader = TableHeader.extend({
    addAttributes() {
        return { ...this.parent?.(), ...cellExtraAttrs() };
    },
});

// WS5: Điều khiển bảng trực tiếp kiểu Notion — thanh + cạnh phải/đáy để thêm cột/hàng và tay nắm hàng/cột mở menu
// ngữ cảnh (chèn trước/sau, nhân bản, bật/tắt tiêu đề, xóa). Chỉ gắn khi editor chỉnh sửa được, ẩn hoàn toàn ở bản chỉ đọc & PDF.
const tableCtrlKey = new PluginKey('tableControls');
const TableControls = Extension.create({
    name: 'tableControls',
    addProseMirrorPlugins() {
        const editor = this.editor;
        return [
            new Plugin({
                key: tableCtrlKey,
                view(view) {
                    const host = view.dom.parentElement;
                    if (!host || !editor.isEditable) return {};

                    const mkBtn = (cls, label, html, attr) => {
                        const b = make('button', 'rte-tbl-ctrl ' + cls, html);
                        b.type = 'button';
                        b.hidden = true;
                        b.title = label;
                        b.setAttribute('aria-label', label);
                        b.setAttribute(attr, '');
                        b.addEventListener('mousedown', (e) => e.preventDefault());
                        host.append(b);
                        return b;
                    };
                    const addCol = mkBtn('rte-tbl-add-col', 'Add column', icon('plus', 13), 'data-tbl-add-col');
                    const addRow = mkBtn('rte-tbl-add-row', 'Add row', icon('plus', 13), 'data-tbl-add-row');
                    const rowGrip = mkBtn('rte-tbl-row-grip', 'Row actions', icon('grip-vertical', 12), 'data-tbl-row-grip');
                    const colGrip = mkBtn('rte-tbl-col-grip', 'Column actions', icon('grip-vertical', 12), 'data-tbl-col-grip');
                    rowGrip.setAttribute('aria-haspopup', 'menu');
                    colGrip.setAttribute('aria-haspopup', 'menu');

                    let cur = null; // { tableEl, wrapEl, tablePos, rowIdx, colIdx, rowEl, cellEl }
                    let menuEl = null;
                    let menuKind = null;
                    let hideTimer = null;
                    let drag = null; // kéo tay nắm hàng/cột để đổi vị trí
                    const dropLine = make('div', 'rte-tbl-drop');
                    dropLine.hidden = true;
                    host.append(dropLine);

                    const closeMenu = () => {
                        if (menuEl) {
                            menuEl.remove();
                            menuEl = null;
                        }
                        menuKind = null;
                        rowGrip.removeAttribute('aria-expanded');
                        colGrip.removeAttribute('aria-expanded');
                    };
                    const hide = () => {
                        closeMenu();
                        cur = null;
                        addCol.hidden = addRow.hidden = rowGrip.hidden = colGrip.hidden = true;
                    };
                    const cancelHide = () => {
                        if (hideTimer) {
                            clearTimeout(hideTimer);
                            hideTimer = null;
                        }
                    };
                    const scheduleHide = () => {
                        if (menuEl) return;
                        cancelHide();
                        hideTimer = setTimeout(() => {
                            if (!menuEl) hide();
                        }, 180);
                    };

                    // Tìm bảng, hàng, cột logic qua TableMap của ProseMirror (đúng cả khi có ô gộp)
                    const resolveFromCell = (cellEl) => {
                        if (!cellEl || !view.dom.contains(cellEl)) return null;
                        const tableEl = cellEl.closest('table');
                        const rowEl = cellEl.closest('tr');
                        if (!tableEl || !rowEl) return null;
                        let domPos;
                        try {
                            domPos = view.posAtDOM(cellEl, 0);
                        } catch {
                            return null;
                        }
                        const $p = view.state.doc.resolve(Math.min(domPos, view.state.doc.content.size));
                        let tableDepth = -1;
                        let cellDepth = -1;
                        for (let d = $p.depth; d > 0; d--) {
                            const name = $p.node(d).type.name;
                            if (cellDepth < 0 && (name === 'tableCell' || name === 'tableHeader')) cellDepth = d;
                            if (name === 'table') {
                                tableDepth = d;
                                break;
                            }
                        }
                        if (tableDepth < 0 || cellDepth < 0) return null;
                        const tablePos = $p.before(tableDepth);
                        const tableNode = $p.node(tableDepth);
                        const map = TableMap.get(tableNode);
                        const cellOff = $p.before(cellDepth) - (tablePos + 1);
                        let rect;
                        try {
                            rect = map.findCell(cellOff);
                        } catch {
                            return null;
                        }
                        return {
                            tableEl,
                            wrapEl: tableEl.closest('.tableWrapper') || tableEl,
                            tablePos,
                            rowIdx: rect.top,
                            colIdx: rect.left,
                            rowEl,
                            cellEl,
                        };
                    };

                    const resolveFromSelection = () => {
                        const { $from } = view.state.selection;
                        let cellDepth = -1;
                        for (let d = $from.depth; d > 0; d--) {
                            const name = $from.node(d).type.name;
                            if (name === 'tableCell' || name === 'tableHeader') {
                                cellDepth = d;
                                break;
                            }
                        }
                        if (cellDepth < 0) return null;
                        const dom = view.nodeDOM($from.before(cellDepth));
                        return dom instanceof HTMLElement ? resolveFromCell(dom) : null;
                    };

                    const layout = () => {
                        if (!cur || !editor.isEditable || !cur.tableEl.isConnected || !cur.rowEl.isConnected || !cur.cellEl.isConnected) return hide();
                        if (view.dom.classList.contains('resize-cursor')) {
                            addCol.hidden = addRow.hidden = rowGrip.hidden = colGrip.hidden = true;
                            return;
                        }
                        const box = host.getBoundingClientRect();
                        const tr = cur.tableEl.getBoundingClientRect();
                        const wr = cur.wrapEl.getBoundingClientRect();
                        const rr = cur.rowEl.getBoundingClientRect();
                        const cr = cur.cellEl.getBoundingClientRect();
                        if (!tr.width || !tr.height) return hide();
                        const visL = Math.max(tr.left, wr.left);
                        const visR = Math.min(tr.right, wr.right);

                        Object.assign(addCol.style, {
                            left: visR - box.left + 4 + 'px',
                            top: tr.top - box.top + 'px',
                            height: tr.height + 'px',
                        });
                        Object.assign(addRow.style, {
                            left: visL - box.left + 'px',
                            top: tr.bottom - box.top + 4 + 'px',
                            width: Math.max(40, visR - visL) + 'px',
                        });
                        Object.assign(rowGrip.style, {
                            left: visL - box.left - 9 + 'px',
                            top: rr.top - box.top + rr.height / 2 - 11 + 'px',
                        });
                        const colCenter = Math.max(visL + 11, Math.min(visR - 11, cr.left + cr.width / 2));
                        Object.assign(colGrip.style, {
                            left: colCenter - box.left - 11 + 'px',
                            top: tr.top - box.top - 9 + 'px',
                        });
                        addCol.hidden = addRow.hidden = rowGrip.hidden = colGrip.hidden = false;
                    };

                    // Đặt con trỏ vào đúng ô (rowIdx, colIdx) trước khi chạy lệnh bảng
                    const focusLogicalCell = (tablePos, rIdx, cIdx) => {
                        const tableNode = view.state.doc.nodeAt(tablePos);
                        if (!tableNode || tableNode.type.name !== 'table') return false;
                        const map = TableMap.get(tableNode);
                        const rr = Math.max(0, Math.min(rIdx, map.height - 1));
                        const cc = Math.max(0, Math.min(cIdx, map.width - 1));
                        const off = map.map[rr * map.width + cc];
                        const pos = tablePos + 1 + off + 1;
                        view.dispatch(view.state.tr.setSelection(TextSelection.near(view.state.doc.resolve(pos))));
                        view.focus();
                        return true;
                    };

                    const duplicateRow = (tablePos, rIdx) => {
                        const tableNode = view.state.doc.nodeAt(tablePos);
                        if (!tableNode || tableNode.type.name !== 'table' || rIdx < 0 || rIdx >= tableNode.childCount) return;
                        const map = TableMap.get(tableNode);
                        // Nếu có ô gộp dọc (rowspan > 1) xuyên ranh giới hàng rIdx -> rIdx+1, giao cho prosemirror-tables thêm hàng chuẩn rồi chép nội dung ô
                        const crosses =
                            rIdx + 1 < map.height &&
                            Array.from({ length: map.width }, (_, c) => map.map[rIdx * map.width + c] === map.map[(rIdx + 1) * map.width + c]).some(Boolean);
                        if (crosses) {
                            if (focusLogicalCell(tablePos, rIdx, 0)) editor.chain().focus().addRowAfter().run();
                            return;
                        }
                        const rowNode = tableNode.child(rIdx);
                        const seen = new Set();
                        const cells = [];
                        for (let c = 0; c < map.width; c++) {
                            const off = map.map[rIdx * map.width + c];
                            if (seen.has(off)) continue;
                            seen.add(off);
                            const cell = tableNode.nodeAt(off);
                            if (!cell) continue;
                            const attrs = cell.attrs.rowspan > 1 ? { ...cell.attrs, rowspan: 1 } : cell.attrs;
                            cells.push(cell.type.create(attrs, cell.content));
                        }
                        const copy = rowNode.type.create(rowNode.attrs, Fragment.fromArray(cells));
                        let insertPos = tablePos + 1;
                        for (let i = 0; i <= rIdx; i++) insertPos += tableNode.child(i).nodeSize;
                        const tr = view.state.tr.insert(insertPos, copy);
                        tr.setSelection(TextSelection.near(tr.doc.resolve(insertPos + 2)));
                        view.dispatch(tr.scrollIntoView());
                        view.focus();
                    };

                    const duplicateColumn = (tablePos, cIdx) => {
                        const tableNode = view.state.doc.nodeAt(tablePos);
                        if (!tableNode || tableNode.type.name !== 'table') return;
                        const map = TableMap.get(tableNode);
                        if (cIdx < 0 || cIdx >= map.width) return;
                        const newRows = [];
                        let rowRel = 0;
                        for (let r = 0; r < tableNode.childCount; r++) {
                            const row = tableNode.child(r);
                            const cells = [];
                            let cellRel = rowRel + 1;
                            row.forEach((cell) => {
                                const rect = map.findCell(cellRel);
                                const covers = rect.left <= cIdx && cIdx < rect.right;
                                const spansAcross = covers && cIdx + 1 < rect.right;
                                if (spansAcross) {
                                    // Ô gộp ngang đi xuyên qua vết cắt cIdx -> cIdx+1: tăng colspan thêm 1 để giữ vững cấu trúc lưới
                                    const cw = Array.isArray(cell.attrs.colwidth)
                                        ? [...cell.attrs.colwidth.slice(0, cIdx - rect.left + 1), cell.attrs.colwidth[cIdx - rect.left] ?? cell.attrs.colwidth[0], ...cell.attrs.colwidth.slice(cIdx - rect.left + 1)]
                                        : null;
                                    cells.push(cell.type.create({ ...cell.attrs, colspan: (cell.attrs.colspan || 1) + 1, colwidth: cw }, cell.content));
                                } else {
                                    cells.push(cell);
                                    if (covers) {
                                        const sub = cIdx - rect.left;
                                        const w = Array.isArray(cell.attrs.colwidth) ? [cell.attrs.colwidth[sub] ?? cell.attrs.colwidth[0]] : null;
                                        // Giữ nguyên rowspan của ô gốc để bản sao khớp trọn các hàng bên dưới trong 1 giao dịch nguyên tử
                                        cells.push(cell.type.create({ ...cell.attrs, colspan: 1, colwidth: w }, cell.content));
                                    }
                                }
                                cellRel += cell.nodeSize;
                            });
                            newRows.push(row.type.create(row.attrs, Fragment.fromArray(cells)));
                            rowRel += row.nodeSize;
                        }
                        const nextTable = tableNode.type.create(tableNode.attrs, Fragment.fromArray(newRows));
                        const tr = view.state.tr.replaceWith(tablePos, tablePos + tableNode.nodeSize, nextTable);
                        view.dispatch(tr.scrollIntoView());
                        view.focus();
                    };

                    // Đặt màu nền cho toàn bộ ô bắt đầu ở hàng rIdx trong 1 giao dịch nguyên tử
                    const setRowBg = (tablePos, rIdx, bg) => {
                        const tableNode = view.state.doc.nodeAt(tablePos);
                        if (!tableNode || tableNode.type.name !== 'table') return;
                        const map = TableMap.get(tableNode);
                        if (rIdx < 0 || rIdx >= map.height) return;
                        const seen = new Set();
                        const tr = view.state.tr;
                        for (let c = 0; c < map.width; c++) {
                            const off = map.map[rIdx * map.width + c];
                            if (seen.has(off)) continue;
                            seen.add(off);
                            const rect = map.findCell(off);
                            if (rect.top !== rIdx) continue;
                            const cell = tableNode.nodeAt(off);
                            if (cell) tr.setNodeMarkup(tablePos + 1 + off, null, { ...cell.attrs, bg: bg || null });
                        }
                        if (tr.docChanged) view.dispatch(tr);
                        view.focus();
                    };

                    // Đặt thuộc tính (align hoặc bg) cho toàn bộ ô thuộc cột cIdx
                    const setColAttr = (tablePos, cIdx, key, val) => {
                        const tableNode = view.state.doc.nodeAt(tablePos);
                        if (!tableNode || tableNode.type.name !== 'table') return;
                        const map = TableMap.get(tableNode);
                        if (cIdx < 0 || cIdx >= map.width) return;
                        const seen = new Set();
                        const tr = view.state.tr;
                        for (let r = 0; r < map.height; r++) {
                            const off = map.map[r * map.width + cIdx];
                            if (seen.has(off)) continue;
                            seen.add(off);
                            const cell = tableNode.nodeAt(off);
                            if (cell) tr.setNodeMarkup(tablePos + 1 + off, null, { ...cell.attrs, [key]: val || null });
                        }
                        if (tr.docChanged) view.dispatch(tr);
                        view.focus();
                    };

                    // Kiểm tra an toàn TableMap trước khi kéo đổi vị trí hàng/cột (khóa nếu cắt ngang ô rowspan/colspan)
                    const rowBoundarySafe = (map, b) => {
                        if (b <= 0 || b >= map.height) return true;
                        for (let c = 0; c < map.width; c++) {
                            if (map.map[(b - 1) * map.width + c] === map.map[b * map.width + c]) return false;
                        }
                        return true;
                    };
                    const canMoveRow = (map, rIdx) => map.height > 1 && rIdx >= 0 && rIdx < map.height && rowBoundarySafe(map, rIdx) && rowBoundarySafe(map, rIdx + 1);
                    const colBoundarySafe = (map, b) => {
                        if (b <= 0 || b >= map.width) return true;
                        for (let r = 0; r < map.height; r++) {
                            if (map.map[r * map.width + (b - 1)] === map.map[r * map.width + b]) return false;
                        }
                        return true;
                    };
                    const canMoveCol = (map, cIdx) => map.width > 1 && cIdx >= 0 && cIdx < map.width && colBoundarySafe(map, cIdx) && colBoundarySafe(map, cIdx + 1);

                    const moveRow = (tablePos, fromRow, toBoundary) => {
                        const tableNode = view.state.doc.nodeAt(tablePos);
                        if (!tableNode || tableNode.type.name !== 'table') return;
                        const map = TableMap.get(tableNode);
                        if (!canMoveRow(map, fromRow) || !rowBoundarySafe(map, toBoundary)) return;
                        if (toBoundary === fromRow || toBoundary === fromRow + 1) return;
                        const rows = [];
                        tableNode.forEach((r) => rows.push(r));
                        const [picked] = rows.splice(fromRow, 1);
                        const dest = toBoundary > fromRow ? toBoundary - 1 : toBoundary;
                        rows.splice(dest, 0, picked);
                        view.dispatch(closeHistory(view.state.tr));
                        const nextTable = tableNode.type.create(tableNode.attrs, Fragment.fromArray(rows));
                        const tr = view.state.tr.replaceWith(tablePos, tablePos + tableNode.nodeSize, nextTable);
                        view.dispatch(tr.scrollIntoView());
                        focusLogicalCell(tablePos, dest, cur?.colIdx ?? 0);
                    };

                    const moveCol = (tablePos, fromCol, toBoundary) => {
                        const tableNode = view.state.doc.nodeAt(tablePos);
                        if (!tableNode || tableNode.type.name !== 'table') return;
                        const map = TableMap.get(tableNode);
                        if (!canMoveCol(map, fromCol) || !colBoundarySafe(map, toBoundary)) return;
                        if (toBoundary === fromCol || toBoundary === fromCol + 1) return;
                        const order = Array.from({ length: map.width }, (_, i) => i);
                        order.splice(fromCol, 1);
                        const dest = toBoundary > fromCol ? toBoundary - 1 : toBoundary;
                        order.splice(dest, 0, fromCol);
                        const newRows = [];
                        for (let r = 0; r < map.height; r++) {
                            const row = tableNode.child(r);
                            const cells = [];
                            const seen = new Set();
                            for (const origC of order) {
                                const off = map.map[r * map.width + origC];
                                if (seen.has(off)) continue;
                                const rect = map.findCell(off);
                                if (rect.top === r && rect.left === origC) {
                                    seen.add(off);
                                    const cell = tableNode.nodeAt(off);
                                    if (cell) cells.push(cell);
                                }
                            }
                            newRows.push(row.type.create(row.attrs, Fragment.fromArray(cells)));
                        }
                        view.dispatch(closeHistory(view.state.tr));
                        const nextTable = tableNode.type.create(tableNode.attrs, Fragment.fromArray(newRows));
                        const tr = view.state.tr.replaceWith(tablePos, tablePos + tableNode.nodeSize, nextTable);
                        view.dispatch(tr.scrollIntoView());
                        focusLogicalCell(tablePos, cur?.rowIdx ?? 0, dest);
                    };

                    const refreshAfterAction = () => {
                        cancelAnimationFrame(menuRaf);
                        menuRaf = requestAnimationFrame(() => {
                            if (editor.isDestroyed) return;
                            const next = resolveFromSelection();
                            if (next) {
                                cur = next;
                                layout();
                            } else hide();
                        });
                    };

                    let menuRaf = 0;
                    let menuOpenedAt = 0;
                    const openMenu = (kind, anchor) => {
                        if (!cur) return;
                        if (menuEl && menuKind === kind) return closeMenu();
                        closeMenu();
                        const snap = { ...cur };
                        const tableNode = view.state.doc.nodeAt(snap.tablePos);
                        if (!tableNode) return;
                        const map = TableMap.get(tableNode);
                        const canDel = kind === 'row' ? map.height > 1 : map.width > 1;
                        const curCell = tableNode.nodeAt(map.map[snap.rowIdx * map.width + snap.colIdx]);
                        const curBg = curCell?.attrs?.bg || null;
                        const curAlign = curCell?.attrs?.align || null;
                        const items = kind === 'row'
                            ? [
                                  { label: 'Insert row above', run: () => focusLogicalCell(snap.tablePos, snap.rowIdx, snap.colIdx) && editor.chain().focus().addRowBefore().run() },
                                  { label: 'Insert row below', run: () => focusLogicalCell(snap.tablePos, snap.rowIdx, snap.colIdx) && editor.chain().focus().addRowAfter().run() },
                                  { label: 'Duplicate row', run: () => duplicateRow(snap.tablePos, snap.rowIdx) },
                                  { sep: true },
                                  { label: 'Toggle header row', run: () => focusLogicalCell(snap.tablePos, snap.rowIdx, snap.colIdx) && editor.chain().focus().toggleHeaderRow().run() },
                                  { swatches: true, title: 'Row background', active: curBg, pick: (bg) => setRowBg(snap.tablePos, snap.rowIdx, bg) },
                                  { sep: true },
                                  { label: 'Delete row', danger: true, disabled: !canDel, run: () => focusLogicalCell(snap.tablePos, snap.rowIdx, snap.colIdx) && editor.chain().focus().deleteRow().run() },
                              ]
                            : [
                                  { label: 'Insert column left', run: () => focusLogicalCell(snap.tablePos, snap.rowIdx, snap.colIdx) && editor.chain().focus().addColumnBefore().run() },
                                  { label: 'Insert column right', run: () => focusLogicalCell(snap.tablePos, snap.rowIdx, snap.colIdx) && editor.chain().focus().addColumnAfter().run() },
                                  { label: 'Duplicate column', run: () => duplicateColumn(snap.tablePos, snap.colIdx) },
                                  { sep: true },
                                  { label: 'Toggle header column', run: () => focusLogicalCell(snap.tablePos, snap.rowIdx, snap.colIdx) && editor.chain().focus().toggleHeaderColumn().run() },
                                  { aligns: true, active: curAlign, pick: (a) => setColAttr(snap.tablePos, snap.colIdx, 'align', a === curAlign ? null : a) },
                                  { swatches: true, title: 'Column background', active: curBg, pick: (bg) => setColAttr(snap.tablePos, snap.colIdx, 'bg', bg) },
                                  { sep: true },
                                  { label: 'Delete column', danger: true, disabled: !canDel, run: () => focusLogicalCell(snap.tablePos, snap.rowIdx, snap.colIdx) && editor.chain().focus().deleteColumn().run() },
                              ];

                        const ul = make('ul', 'rte-tbl-menu');
                        ul.setAttribute('role', 'menu');
                        ul.setAttribute('aria-label', kind === 'row' ? 'Row actions' : 'Column actions');
                        for (const it of items) {
                            const li = document.createElement('li');
                            if (it.sep) {
                                li.className = 'rte-tbl-menu-sep';
                                li.setAttribute('role', 'separator');
                                ul.append(li);
                                continue;
                            }
                            li.setAttribute('role', 'none');
                            if (it.aligns) {
                                li.className = 'rte-tbl-section';
                                const lbl = make('div', 'rte-tbl-section-lbl');
                                lbl.textContent = 'Alignment';
                                lbl.setAttribute('aria-hidden', 'true');
                                const bar = make('div', 'rte-tbl-aligns');
                                bar.setAttribute('role', 'group');
                                bar.setAttribute('aria-label', 'Alignment');
                                for (const [k, label, ic] of [['left', 'Align left', 'align-left'], ['center', 'Align center', 'align-center'], ['right', 'Align right', 'align-right']]) {
                                    const b = make('button', 'rte-tbl-align-btn' + (it.active === k ? ' is-active' : ''), icon(ic, 14));
                                    b.type = 'button';
                                    b.setAttribute('role', 'menuitem');
                                    b.setAttribute('aria-label', label);
                                    b.title = label;
                                    b.addEventListener('mousedown', (e) => e.preventDefault());
                                    b.addEventListener('click', () => {
                                        closeMenu();
                                        it.pick(k);
                                        refreshAfterAction();
                                    });
                                    bar.append(b);
                                }
                                li.append(lbl, bar);
                                ul.append(li);
                                continue;
                            }
                            if (it.swatches) {
                                li.className = 'rte-tbl-section';
                                const lbl = make('div', 'rte-tbl-section-lbl');
                                lbl.textContent = it.title;
                                lbl.setAttribute('aria-hidden', 'true');
                                const grid = make('div', 'rte-tbl-swatches');
                                grid.setAttribute('role', 'group');
                                grid.setAttribute('aria-label', it.title);
                                const clr = make('button', 'rte-tbl-swatch is-clear' + (!it.active ? ' is-active' : ''), icon('x', 11));
                                clr.type = 'button';
                                clr.setAttribute('role', 'menuitem');
                                clr.setAttribute('aria-label', 'Default background');
                                clr.title = 'Default';
                                clr.addEventListener('mousedown', (e) => e.preventDefault());
                                clr.addEventListener('click', () => {
                                    closeMenu();
                                    it.pick(null);
                                    refreshAfterAction();
                                });
                                grid.append(clr);
                                for (const bg of CELL_BGS) {
                                    const b = make('button', 'rte-tbl-swatch' + (it.active === bg ? ' is-active' : ''));
                                    b.type = 'button';
                                    b.dataset.bg = bg;
                                    b.setAttribute('role', 'menuitem');
                                    b.setAttribute('aria-label', `${CELL_BG_LABELS[bg]} background`);
                                    b.title = CELL_BG_LABELS[bg];
                                    b.addEventListener('mousedown', (e) => e.preventDefault());
                                    b.addEventListener('click', () => {
                                        closeMenu();
                                        it.pick(bg);
                                        refreshAfterAction();
                                    });
                                    grid.append(b);
                                }
                                li.append(lbl, grid);
                                ul.append(li);
                                continue;
                            }
                            const b = make('button', 'rte-tbl-menu-item' + (it.danger ? ' is-danger' : ''));
                            b.type = 'button';
                            b.setAttribute('role', 'menuitem');
                            b.textContent = it.label;
                            if (it.disabled) b.disabled = true;
                            b.addEventListener('mousedown', (e) => e.preventDefault());
                            b.addEventListener('click', () => {
                                closeMenu();
                                it.run();
                                refreshAfterAction();
                            });
                            li.append(b);
                            ul.append(li);
                        }
                        document.body.append(ul);
                        const ar = anchor.getBoundingClientRect();
                        const mw = ul.offsetWidth || 200;
                        const mh = ul.offsetHeight || 280;
                        const left = Math.max(8, Math.min(kind === 'row' ? ar.left - mw - 6 : ar.left, innerWidth - mw - 8));
                        const top = ar.bottom + mh + 12 > innerHeight ? Math.max(8, ar.top - mh - 6) : ar.bottom + 6;
                        Object.assign(ul.style, { left: left + 'px', top: top + 'px' });
                        menuEl = ul;
                        menuKind = kind;
                        menuOpenedAt = Date.now();
                        (kind === 'row' ? rowGrip : colGrip).setAttribute('aria-expanded', 'true');
                        ul.querySelector('button:not(:disabled)')?.focus({ preventScroll: true });
                    };

                    // Kéo tay nắm hàng/cột đổi vị trí trực tiếp; nhấn ngắn (< 5px) mở menu ngữ cảnh như cũ
                    const stopDrag = () => {
                        if (!drag) return;
                        document.removeEventListener('pointermove', onDragMove);
                        document.removeEventListener('pointerup', onDragUp);
                        document.removeEventListener('pointercancel', stopDrag);
                        dropLine.hidden = true;
                        host.classList.remove('is-tbl-dragging');
                        drag = null;
                    };
                    const onDragMove = (e) => {
                        if (!drag) return;
                        if (!drag.moved) {
                            if (Math.hypot(e.clientX - drag.x, e.clientY - drag.y) < 5) return;
                            if (!drag.canDrag) return;
                            drag.moved = true;
                            closeMenu();
                            host.classList.add('is-tbl-dragging');
                        }
                        const box = host.getBoundingClientRect();
                        const tr = drag.tableEl.getBoundingClientRect();
                        const wr = drag.wrapEl.getBoundingClientRect();
                        const visL = Math.max(tr.left, wr.left);
                        const visR = Math.min(tr.right, wr.right);
                        let best = drag.boundaries[0];
                        for (const b of drag.boundaries) {
                            const dist = Math.abs((drag.kind === 'row' ? e.clientY : e.clientX) - b.coord);
                            const bestDist = Math.abs((drag.kind === 'row' ? e.clientY : e.clientX) - best.coord);
                            if (dist < bestDist) best = b;
                        }
                        drag.target = best.index;
                        if (drag.kind === 'row') {
                            Object.assign(dropLine.style, {
                                left: visL - box.left + 'px',
                                top: best.coord - box.top - 1 + 'px',
                                width: Math.max(40, visR - visL) + 'px',
                                height: '2px',
                            });
                        } else {
                            Object.assign(dropLine.style, {
                                left: best.coord - box.left - 1 + 'px',
                                top: tr.top - box.top + 'px',
                                width: '2px',
                                height: tr.height + 'px',
                            });
                        }
                        dropLine.hidden = false;
                    };
                    const onDragUp = () => {
                        if (!drag) return;
                        const d = drag;
                        stopDrag();
                        if (!d.moved) {
                            openMenu(d.kind, d.anchor);
                            return;
                        }
                        if (d.target != null) {
                            if (d.kind === 'row') moveRow(d.tablePos, d.fromIdx, d.target);
                            else moveCol(d.tablePos, d.fromIdx, d.target);
                            refreshAfterAction();
                        }
                    };
                    const startGrip = (kind, anchor) => (e) => {
                        if (e.button !== 0 || !cur) return;
                        e.preventDefault();
                        e.stopPropagation();
                        const tableNode = view.state.doc.nodeAt(cur.tablePos);
                        if (!tableNode || tableNode.type.name !== 'table') return;
                        const map = TableMap.get(tableNode);
                        const fromIdx = kind === 'row' ? cur.rowIdx : cur.colIdx;
                        const canDrag = kind === 'row' ? canMoveRow(map, fromIdx) : canMoveCol(map, fromIdx);
                        const boundaries = [];
                        if (canDrag && kind === 'row') {
                            const trs = [...cur.tableEl.querySelectorAll(':scope > tbody > tr, :scope > thead > tr, :scope > tr')];
                            for (let b = 0; b <= map.height; b++) {
                                if (!rowBoundarySafe(map, b)) continue;
                                const coord = b < trs.length ? trs[b].getBoundingClientRect().top : trs[trs.length - 1]?.getBoundingClientRect().bottom;
                                if (coord != null) boundaries.push({ index: b, coord });
                            }
                        } else if (canDrag && kind === 'col') {
                            const colEdges = new Array(map.width + 1).fill(null);
                            for (let r = 0; r < map.height; r++) {
                                for (let c = 0; c < map.width; c++) {
                                    const off = map.map[r * map.width + c];
                                    const rect = map.findCell(off);
                                    if (rect.right - rect.left !== 1) continue;
                                    const dom = view.nodeDOM(cur.tablePos + 1 + off);
                                    if (!(dom instanceof HTMLElement)) continue;
                                    const cr = dom.getBoundingClientRect();
                                    if (colEdges[c] == null) colEdges[c] = cr.left;
                                    if (colEdges[c + 1] == null) colEdges[c + 1] = cr.right;
                                }
                            }
                            for (let b = 0; b <= map.width; b++) {
                                if (colBoundarySafe(map, b) && colEdges[b] != null) boundaries.push({ index: b, coord: colEdges[b] });
                            }
                        }
                        drag = { kind, anchor, tablePos: cur.tablePos, tableEl: cur.tableEl, wrapEl: cur.wrapEl, fromIdx, canDrag: canDrag && boundaries.length >= 2, boundaries, x: e.clientX, y: e.clientY, moved: false, target: null };
                        document.addEventListener('pointermove', onDragMove);
                        document.addEventListener('pointerup', onDragUp);
                        document.addEventListener('pointercancel', stopDrag);
                    };

                    addCol.addEventListener('click', () => {
                        if (!cur) return;
                        const tableNode = view.state.doc.nodeAt(cur.tablePos);
                        if (!tableNode) return;
                        const map = TableMap.get(tableNode);
                        if (focusLogicalCell(cur.tablePos, 0, map.width - 1)) editor.chain().focus().addColumnAfter().run();
                    });
                    addRow.addEventListener('click', () => {
                        if (!cur) return;
                        const tableNode = view.state.doc.nodeAt(cur.tablePos);
                        if (!tableNode) return;
                        const map = TableMap.get(tableNode);
                        if (focusLogicalCell(cur.tablePos, map.height - 1, 0)) editor.chain().focus().addRowAfter().run();
                    });
                    rowGrip.addEventListener('pointerdown', startGrip('row', rowGrip));
                    colGrip.addEventListener('pointerdown', startGrip('col', colGrip));

                    for (const btn of [addCol, addRow, rowGrip, colGrip]) {
                        btn.addEventListener('mouseenter', cancelHide);
                        btn.addEventListener('mouseleave', scheduleHide);
                    }

                    const onMove = (e) => {
                        if (!editor.isEditable || menuEl || view.dragging) return;
                        if (e.target.closest?.('.rte-tbl-ctrl')) {
                            cancelHide();
                            return;
                        }
                        const cell = e.target.closest?.('td, th');
                        if (!cell || !view.dom.contains(cell)) {
                            if (cur) scheduleHide();
                            return;
                        }
                        cancelHide();
                        if (cur && cur.cellEl === cell) return layout();
                        const next = resolveFromCell(cell);
                        if (next) {
                            cur = next;
                            layout();
                        }
                    };
                    const onLeave = (e) => {
                        if (menuEl || host.contains(e.relatedTarget)) return;
                        scheduleHide();
                    };
                    const onDocDown = (e) => {
                        if (!menuEl) return;
                        if (menuEl.contains(e.target) || e.target.closest?.('.rte-tbl-row-grip, .rte-tbl-col-grip')) return;
                        closeMenu();
                    };
                    const onKeyDown = (e) => {
                        if (menuEl && e.key === 'Escape') {
                            e.stopPropagation();
                            e.preventDefault();
                            closeMenu();
                            view.focus();
                        }
                    };
                    const onScroll = () => {
                        if (menuEl && Date.now() - menuOpenedAt > 150) closeMenu();
                        if (cur) layout();
                    };

                    host.addEventListener('mousemove', onMove);
                    host.addEventListener('mouseleave', onLeave);
                    document.addEventListener('mousedown', onDocDown, true);
                    document.addEventListener('keydown', onKeyDown, true);
                    window.addEventListener('scroll', onScroll, true);
                    window.addEventListener('resize', onScroll);

                    return {
                        update(v) {
                            if (!editor.isEditable) return hide();
                            const selCell = resolveFromSelection();
                            if (selCell && (!cur || v.state.doc !== cur._doc || cur.tableEl !== selCell.tableEl)) {
                                cur = { ...selCell, _doc: v.state.doc };
                                layout();
                            } else if (cur && cur.cellEl.isConnected) {
                                const refreshed = resolveFromCell(cur.cellEl);
                                if (refreshed) {
                                    cur = { ...refreshed, _doc: v.state.doc };
                                    layout();
                                } else hide();
                            } else if (cur) {
                                hide();
                            }
                        },
                        destroy() {
                            cancelAnimationFrame(menuRaf);
                            cancelHide();
                            stopDrag();
                            closeMenu();
                            host.removeEventListener('mousemove', onMove);
                            host.removeEventListener('mouseleave', onLeave);
                            document.removeEventListener('mousedown', onDocDown, true);
                            document.removeEventListener('keydown', onKeyDown, true);
                            window.removeEventListener('scroll', onScroll, true);
                            window.removeEventListener('resize', onScroll);
                            addCol.remove();
                            addRow.remove();
                            rowGrip.remove();
                            colGrip.remove();
                            dropLine.remove();
                        },
                    };
                },
            }),
        ];
    },
});

// Khối Callout 4 kiểu chuẩn GitHub Alert (Note, Tip, Warning, Caution): dùng SVG inline để giữ icon trên cả bản in PDF
const CALLOUT_KINDS = [
    { key: 'note', label: 'Note', svg: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>' },
    { key: 'tip', label: 'Tip', svg: '<path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"/><path d="M20 2v4"/><path d="M22 4h-4"/><circle cx="4" cy="20" r="2"/>' },
    { key: 'warning', label: 'Warning', svg: '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>' },
    { key: 'caution', label: 'Caution', svg: '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>' },
];
const calloutSvg = (kind, size = 18) => {
    const it = CALLOUT_KINDS.find((k) => k.key === kind) || CALLOUT_KINDS[0];
    return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${it.svg}</svg>`;
};
const validCallout = (v) => (CALLOUT_KINDS.some((k) => k.key === v) ? v : 'note');
const Callout = Node.create({
    name: 'callout',
    group: 'block',
    content: 'block+',
    defining: true,
    addAttributes() {
        return {
            kind: {
                default: 'note',
                parseHTML: (el) => validCallout((el.getAttribute('data-callout') || 'note').toLowerCase()),
                renderHTML: (a) => ({ 'data-callout': validCallout(a.kind) }),
            },
        };
    },
    parseHTML() {
        return [{ tag: 'div[data-type="callout"]' }];
    },
    renderHTML({ node, HTMLAttributes }) {
        return ['div', mergeAttributes(HTMLAttributes, { 'data-type': 'callout', 'data-callout': validCallout(node.attrs.kind) }), 0];
    },
    addCommands() {
        return {
            setCallout: (kind = 'note') => ({ commands }) => commands.wrapIn(this.name, { kind: validCallout(kind) }),
            toggleCallout: (kind = 'note') => ({ commands }) => commands.toggleWrap(this.name, { kind: validCallout(kind) }),
        };
    },
    addInputRules() {
        return [
            new InputRule({
                find: /^>\s*\[!(NOTE|TIP|WARNING|CAUTION)\]\s$/i,
                handler: ({ state, range, match }) => {
                    const kind = validCallout(match[1].toLowerCase());
                    const $from = state.doc.resolve(range.from);
                    if ($from.parent.type.name !== 'paragraph') return null;
                    const start = $from.before();
                    const end = $from.after();
                    const p = state.schema.nodes.paragraph.create();
                    const node = this.type.create({ kind }, p);
                    state.tr.replaceWith(start, end, node).setSelection(TextSelection.create(state.tr.doc, start + 2));
                },
            }),
        ];
    },
    addKeyboardShortcuts() {
        return {
            Backspace: ({ editor }) => {
                const { $from, empty } = editor.state.selection;
                if (!empty || $from.parentOffset !== 0) return false;
                for (let d = $from.depth; d > 0; d--) {
                    if ($from.node(d).type.name === 'callout') {
                        const co = $from.node(d);
                        if (co.childCount === 1 && !co.textContent.length) return editor.commands.lift('callout');
                        break;
                    }
                }
                return false;
            },
        };
    },
    addNodeView() {
        return ({ node, getPos, editor }) => {
            const dom = make('div', 'rte-callout');
            dom.dataset.type = 'callout';
            const iconEl = make('span', 'rte-callout-icon');
            iconEl.contentEditable = 'false';
            const body = make('div', 'rte-callout-body');
            dom.append(iconEl, body);

            let curNode = node;
            let menu = null;
            let openedAt = 0;
            const onScroll = () => {
                if (menu && Date.now() - openedAt > 150) close();
            };
            const close = () => {
                if (menu) {
                    menu.remove();
                    menu = null;
                }
                iconEl.removeAttribute('aria-expanded');
                document.removeEventListener('mousedown', onDocDown, true);
                document.removeEventListener('keydown', onKey, true);
                window.removeEventListener('scroll', onScroll, true);
            };
            const onDocDown = (e) => {
                if (menu && !menu.contains(e.target) && !iconEl.contains(e.target)) close();
            };
            const onKey = (e) => {
                if (menu && e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    close();
                    editor.view.focus();
                }
            };
            const draw = (n) => {
                curNode = n;
                const k = validCallout(n.attrs.kind);
                dom.dataset.callout = k;
                iconEl.innerHTML = calloutSvg(k, 18);
                const info = CALLOUT_KINDS.find((x) => x.key === k) || CALLOUT_KINDS[0];
                if (editor.isEditable) {
                    iconEl.setAttribute('role', 'button');
                    iconEl.tabIndex = 0;
                    iconEl.title = `Callout: ${info.label} (click to change)`;
                    iconEl.setAttribute('aria-label', `Change callout type (${info.label})`);
                    iconEl.setAttribute('aria-haspopup', 'menu');
                }
            };
            const openMenu = (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (!editor.isEditable) return;
                if (menu) return close();
                const ul = make('ul', 'rte-tbl-menu rte-callout-menu');
                ul.setAttribute('role', 'menu');
                ul.setAttribute('aria-label', 'Callout type');
                const curKind = validCallout(curNode.attrs.kind);
                for (const it of CALLOUT_KINDS) {
                    const li = document.createElement('li');
                    const b = make('button', 'rte-tbl-menu-item gap-2');
                    b.type = 'button';
                    b.setAttribute('role', 'menuitemradio');
                    b.setAttribute('aria-checked', String(it.key === curKind));
                    b.innerHTML = `<span class="rte-callout-opt-ico" data-callout="${it.key}">${calloutSvg(it.key, 15)}</span><span>${it.label}</span>` + (it.key === curKind ? `<span class="ml-auto text-fg-3">${icon('check', 13)}</span>` : '');
                    b.addEventListener('mousedown', (ev) => ev.preventDefault());
                    b.addEventListener('click', () => {
                        const pos = typeof getPos === 'function' ? getPos() : null;
                        close();
                        if (pos != null) {
                            const target = editor.state.doc.nodeAt(pos);
                            if (target?.type.name === 'callout') {
                                editor.view.dispatch(editor.state.tr.setNodeMarkup(pos, null, { ...target.attrs, kind: it.key }));
                            }
                        }
                        editor.view.focus();
                    });
                    li.append(b);
                    ul.append(li);
                }
                document.body.append(ul);
                const r = iconEl.getBoundingClientRect();
                const mw = ul.offsetWidth || 168;
                const mh = ul.offsetHeight || 152;
                const left = Math.max(8, Math.min(r.left, innerWidth - mw - 8));
                const top = r.bottom + mh + 12 > innerHeight ? Math.max(8, r.top - mh - 6) : r.bottom + 6;
                Object.assign(ul.style, { left: left + 'px', top: top + 'px' });
                menu = ul;
                openedAt = Date.now();
                iconEl.setAttribute('aria-expanded', 'true');
                document.addEventListener('mousedown', onDocDown, true);
                document.addEventListener('keydown', onKey, true);
                window.addEventListener('scroll', onScroll, true);
                ul.querySelector('button')?.focus({ preventScroll: true });
            };
            if (editor.isEditable) {
                iconEl.addEventListener('mousedown', (e) => e.preventDefault());
                iconEl.addEventListener('click', openMenu);
                iconEl.addEventListener('keydown', (e) => (e.key === 'Enter' || e.key === ' ') && openMenu(e));
            }
            draw(node);
            return {
                dom,
                contentDOM: body,
                stopEvent: (e) => iconEl.contains(e.target),
                ignoreMutation: (m) => iconEl.contains(m.target) || m.target === dom,
                update: (next) => {
                    if (next.type.name !== 'callout') return false;
                    draw(next);
                    return true;
                },
                destroy: close,
            };
        };
    },
});

// Bố cục 2-3 cột song song: chặn cột lồng cột và bảng rộng trong cột ở ngay tầng Schema
const findAncestor = ($pos, name) => {
    for (let d = $pos.depth; d > 0; d--) {
        if ($pos.node(d).type.name === name) return { depth: d, pos: $pos.before(d), node: $pos.node(d) };
    }
    return null;
};
const Column = Node.create({
    name: 'column',
    content: '(paragraph | heading | bulletList | orderedList | taskList | blockquote | callout | codeBlock | image | horizontalRule | blockMath)+',
    defining: true,
    isolating: true,
    parseHTML() {
        return [{ tag: 'div[data-type="column"]' }];
    },
    renderHTML({ HTMLAttributes }) {
        return ['div', mergeAttributes(HTMLAttributes, { 'data-type': 'column' }), 0];
    },
});
const Columns = Node.create({
    name: 'columns',
    group: 'block',
    content: 'column{2,3}',
    defining: true,
    isolating: true,
    addAttributes() {
        return {
            cols: {
                default: 2,
                parseHTML: (el) => (Number(el.getAttribute('data-cols')) === 3 ? 3 : 2),
                renderHTML: (a) => ({ 'data-cols': a.cols === 3 ? 3 : 2 }),
            },
        };
    },
    parseHTML() {
        return [{ tag: 'div[data-type="columns"]' }];
    },
    renderHTML({ node, HTMLAttributes }) {
        return ['div', mergeAttributes(HTMLAttributes, { 'data-type': 'columns', 'data-cols': node.childCount === 3 ? 3 : 2 }), 0];
    },
    addCommands() {
        return {
            insertColumns: (count = 2) => ({ state, tr, dispatch, commands }) => {
                const n = count === 3 ? 3 : 2;
                const { $from } = state.selection;
                // Đang ở trong khối cột: đổi số cột thay vì lồng cột
                if (findAncestor($from, 'columns')) return commands.setColumnCount(n);
                const colType = state.schema.nodes.column;
                const colsType = state.schema.nodes.columns;
                const pType = state.schema.nodes.paragraph;
                if (!colType || !colsType || !pType) return false;
                const firstBlocks = $from.depth === 1 && $from.parent.type.name === 'paragraph' && $from.parent.content.size ? [$from.parent.copy($from.parent.content)] : [pType.create()];
                const cols = [colType.create(null, firstBlocks)];
                for (let i = 1; i < n; i++) cols.push(colType.create(null, [pType.create()]));
                const node = colsType.create({ cols: n }, cols);
                if (dispatch) {
                    const start = $from.depth >= 1 ? $from.before(1) : $from.pos;
                    const end = $from.depth >= 1 ? $from.after(1) : $from.pos;
                    const replaceBlock = $from.depth === 1 && $from.parent.type.name === 'paragraph';
                    if (replaceBlock) tr.replaceWith(start, end, node);
                    else tr.insert(end, node);
                    const focusPos = (replaceBlock ? start : end) + 3;
                    tr.setSelection(TextSelection.near(tr.doc.resolve(Math.min(focusPos, tr.doc.content.size))));
                    dispatch(tr.scrollIntoView());
                }
                return true;
            },
            setColumnCount: (count) => ({ state, tr, dispatch }) => {
                const n = count === 3 ? 3 : 2;
                const found = findAncestor(state.selection.$from, 'columns');
                if (!found) return false;
                const { pos, node } = found;
                if (node.childCount === n && node.attrs.cols === n) return true;
                const colType = state.schema.nodes.column;
                const pType = state.schema.nodes.paragraph;
                const kids = [];
                node.forEach((c) => kids.push(c));
                if (n === 3 && kids.length === 2) {
                    kids.push(colType.create(null, [pType.create()]));
                } else if (n === 2 && kids.length === 3) {
                    const extra = kids.pop();
                    // Bảo toàn nội dung cột 3 bằng cách nối vào cuối cột 2 nếu cột 3 có nội dung thật
                    const hasContent = extra.childCount > 1 || extra.firstChild?.type.name !== 'paragraph' || extra.textContent.trim().length > 0;
                    if (hasContent) {
                        const merged = [];
                        kids[1].forEach((b) => merged.push(b));
                        extra.forEach((b) => merged.push(b));
                        kids[1] = colType.create(kids[1].attrs, Fragment.fromArray(merged));
                    }
                }
                if (dispatch) {
                    const next = node.type.create({ cols: n }, Fragment.fromArray(kids));
                    tr.replaceWith(pos, pos + node.nodeSize, next);
                    tr.setSelection(TextSelection.near(tr.doc.resolve(Math.min(pos + 3, tr.doc.content.size))));
                    dispatch(tr.scrollIntoView());
                }
                return true;
            },
            deleteCurrentColumn: () => ({ state, tr, dispatch }) => {
                const colFound = findAncestor(state.selection.$from, 'column');
                const colsFound = findAncestor(state.selection.$from, 'columns');
                if (!colFound || !colsFound) return false;
                const idx = state.selection.$from.index(colsFound.depth);
                const kids = [];
                colsFound.node.forEach((c, _o, i) => {
                    if (i !== idx) kids.push(c);
                });
                if (dispatch) {
                    if (kids.length <= 1) {
                        // Còn 1 cột: tự bung nội dung cột còn lại thành khối cấp ngoài
                        const blocks = [];
                        kids[0]?.forEach((b) => blocks.push(b));
                        const frag = Fragment.fromArray(blocks.length ? blocks : [state.schema.nodes.paragraph.create()]);
                        tr.replaceWith(colsFound.pos, colsFound.pos + colsFound.node.nodeSize, frag);
                        tr.setSelection(TextSelection.near(tr.doc.resolve(Math.min(colsFound.pos + 1, tr.doc.content.size))));
                    } else {
                        const next = colsFound.node.type.create({ cols: kids.length }, Fragment.fromArray(kids));
                        tr.replaceWith(colsFound.pos, colsFound.pos + colsFound.node.nodeSize, next);
                        tr.setSelection(TextSelection.near(tr.doc.resolve(Math.min(colsFound.pos + 3, tr.doc.content.size))));
                    }
                    dispatch(tr.scrollIntoView());
                }
                return true;
            },
            unwrapColumns: () => ({ state, tr, dispatch }) => {
                const colsFound = findAncestor(state.selection.$from, 'columns');
                if (!colsFound) return false;
                const blocks = [];
                colsFound.node.forEach((col) => {
                    const empty = col.childCount === 1 && col.firstChild?.type.name === 'paragraph' && !col.textContent.length;
                    if (!empty) col.forEach((b) => blocks.push(b));
                });
                if (!blocks.length) blocks.push(state.schema.nodes.paragraph.create());
                if (dispatch) {
                    tr.replaceWith(colsFound.pos, colsFound.pos + colsFound.node.nodeSize, Fragment.fromArray(blocks));
                    tr.setSelection(TextSelection.near(tr.doc.resolve(Math.min(colsFound.pos + 1, tr.doc.content.size))));
                    dispatch(tr.scrollIntoView());
                }
                return true;
            },
            deleteColumns: () => ({ state, tr, dispatch }) => {
                const colsFound = findAncestor(state.selection.$from, 'columns');
                if (!colsFound) return false;
                if (dispatch) {
                    tr.delete(colsFound.pos, colsFound.pos + colsFound.node.nodeSize);
                    dispatch(tr.scrollIntoView());
                }
                return true;
            },
        };
    },
    addKeyboardShortcuts() {
        return {
            Backspace: ({ editor }) => {
                const { $from, empty } = editor.state.selection;
                if (!empty || $from.parentOffset !== 0) return false;
                const colsFound = findAncestor($from, 'columns');
                if (!colsFound) return false;
                // Nếu toàn bộ khối cột đều trống và con trỏ ở đầu cột 1 -> bung về đoạn văn thường
                if ($from.index(colsFound.depth) === 0 && !colsFound.node.textContent.length) {
                    return editor.commands.unwrapColumns();
                }
                return false;
            },
        };
    },
});

// 2026-11-21: Markdown thành nội dung editor (JSON): marked ra HTML, đọc lại theo đúng các khối editor có. Link javascript: và
// thẻ lạ (script, onclick...) bị bỏ ở bước này; HTML được đọc trong tài liệu tách rời nên không chạy gì.
let mdExtensions = null;
export function markdownDoc(text) {
    mdExtensions ||= [StarterKit.configure({ link: { defaultProtocol: 'https' } }), Highlight, Image, Callout, Column, Columns, TaskList, TaskItem.configure({ nested: true }), TableKit.configure({ table: { resizable: true, cellMinWidth: 64 }, tableCell: false, tableHeader: false }), CustomTableCell, CustomTableHeader, InlineMath, BlockMath];
    const doc = generateJSON(markdownHtml(text), mdExtensions);
    if (!doc.content?.length) doc.content = [{ type: 'paragraph' }];
    return doc;
}

// o: element, content (HTML or JSON), placeholder, label, tick() after every change of state, change() after every change
// of the document, files(list, pos) for files pasted or dropped in, and slash: the "/" menu the component draws
// (items(query), run(item, chain), show(props), key(event), hide()).
export function createEditor(o) {
    const Slash = Extension.create({
        name: 'slash',
        addProseMirrorPlugins() {
            if (!o.slash) return []; // ô bình luận đơn giản (Đợt 24): không có menu "/"
            return [
                Suggestion({
                    editor: this.editor,
                    char: '/',
                    allow: ({ editor }) => !editor.isActive('codeBlock'), // a "/" in code is just a slash
                    items: ({ query }) => o.slash.items(query),
                    command: ({ editor, range, props }) => o.slash.run(props, editor.chain().focus().deleteRange(range)),
                    render: () => ({ onStart: o.slash.show, onUpdate: o.slash.show, onKeyDown: ({ event }) => o.slash.key(event), onExit: exit }),
                }),
            ];
        },
    });
    const People = Extension.create({
        name: 'people',
        addProseMirrorPlugins() {
            return o.mention
                ? [
                      Suggestion({
                          editor: this.editor,
                          char: '@',
                          pluginKey: new PluginKey('mentionSuggest'),
                          allow: ({ editor }) => !editor.isActive('codeBlock'),
                          items: ({ query }) => o.mention.items(query),
                          command: ({ editor, range, props }) =>
                              editor.chain().focus().insertContentAt(range, [{ type: 'mention', attrs: { id: props.id, label: props.label } }, { type: 'text', text: ' ' }]).run(),
                          render: () => ({ onStart: o.mention.show, onUpdate: o.mention.show, onKeyDown: ({ event }) => o.mention.key(event), onExit: o.mention.hide }),
                      }),
                  ]
                : [];
        },
    });
    const files = (list) => [...(list || [])];
    // 2026-11-21, như Notion: dán chữ Markdown (từ VS Code, ChatGPT, tệp .md) thì ra định dạng luôn. Bỏ qua khi bản dán đã có
    // HTML có định dạng thật (trang web, Word, chính editor này: ProseMirror tự dán đúng), khi đang trong khối code, và khi
    // dán chữ thuần Ctrl+Shift+V (view.input.shiftKey là cờ nội bộ ProseMirror dùng cho đúng việc này).
    const pasteMarkdown = (view, e) => {
        const text = e.clipboardData?.getData('text/plain');
        const html = e.clipboardData?.getData('text/html') || '';
        if (!text || view.input?.shiftKey || ed.isActive('codeBlock') || !pasteAsMarkdown(text, html)) return false;
        const doc = markdownDoc(text).content;
        // Một đoạn thì chèn vào giữa dòng đang gõ (giữ dấu cách hai đầu); nhiều khối thì Tiptap tự thay dòng trống hoặc tách dòng
        const space = (s) => (s ? [{ type: 'text', text: s }] : []);
        const inline = () => [...space(text.match(/^[ \t]*/)[0]), ...(doc[0].content || []), ...space(text.match(/[ \t]*$/)[0])];
        ed.commands.insertContent(doc.length === 1 && doc[0].type === 'paragraph' ? inline() : doc);
        return true;
    };
    // Nút + của dòng trống: gõ "/" vào dòng đó để mở menu chèn khối; đóng menu mà không chọn thì bỏ dấu "/" đó
    let plusAt = null;
    const plus = (pos) => {
        plusAt = pos;
        ed.chain().focus().setTextSelection(pos + 1).insertContent('/').run();
    };
    const exit = () => {
        o.slash.hide();
        const pos = plusAt;
        plusAt = null;
        if (pos != null)
            setTimeout(() => {
                if (ed.isDestroyed) return;
                const n = ed.state.doc.nodeAt(pos);
                if (n && n.textContent === '/') ed.commands.deleteRange({ from: pos + 1, to: pos + 2 });
            });
    };

    const isPageCanvas = !!o.element?.closest?.('[data-box-select]');
    const ed = new Editor({
        element: o.element,
        content: o.content,
        editable: o.editable !== false, // Page được chia sẻ chỉ đọc (Đợt 14)
        extensions: [
            // blob: is where an upload lives without a server (no window.taskSync); every other link goes through Tiptap's own
            // check, which refuses javascript: and the like.
            StarterKit.configure({
                link: { defaultProtocol: 'https', isAllowedUri: (url, ctx) => url.startsWith('blob:') || ctx.defaultValidate(url) },
                dropcursor: { class: 'rte-dropcursor', color: 'var(--accent)', width: 2 }, // ẩn khi kéo bằng nút 6 chấm (có vạch riêng)
                codeBlock: false, // thay bằng Code (tô màu, số dòng, ô ngôn ngữ)
            }),
            Code.configure({ lowlight, defaultLanguage: 'plaintext', enableTabIndentation: true, tabSize: 2, pick: o.codeLang }),
            Highlight,
            Picture,
            Callout,
            Column,
            Columns,
            // Ô bình luận như Asana: không có 6 chấm và nút + (o.handle === false); trang chỉ đọc không gắn tay nắm & điều khiển bảng
            ...(o.handle === false || o.editable === false ? [] : [DragHandle.configure({ plus, menu: o.blockMenu }), TableControls]),
            BoxSelect, // Page: kéo khung từ chỗ trống chọn nhiều khối (tự tắt nếu không có data-box-select)
            Fold.configure({ store: o.fold || null }),
            Find,
            Mention,
            People,
            CommentMark,
            CommentLook,
            TaskList,
            TaskItem.configure({ nested: true }),
            TableKit.configure({ table: { resizable: true, cellMinWidth: 64 }, tableCell: false, tableHeader: false }),
            CustomTableCell,
            CustomTableHeader,
            // 2026-11-24, như Asana: dòng trống đang gõ gợi ý theo loại khối ("Heading 1" cùng cỡ tiêu đề), không phải câu dài
            // (ô mô tả truyền hàm: gợi ý khác nhau khi đang gõ và khi không)
            Placeholder.configure({
                placeholder: (a) =>
                    a.node.type.name === 'heading' ? 'Heading ' + a.node.attrs.level
                    : a.node.type.name === 'codeBlock' ? 'Code'
                    : typeof o.placeholder === 'function' ? o.placeholder(a)
                    : o.placeholder,
            }),
            Slash,
            // 2026-11-22: công thức; bấm vào thì mở ô sửa LaTeX của component (o.math), chỉ đọc thì không
            MathInline.configure({ onClick: (node, pos) => ed.isEditable && o.math?.(node, pos) }),
            MathBlock.configure({ katexOptions: { displayMode: true }, onClick: (node, pos) => ed.isEditable && o.math?.(node, pos) }),
            // Dòng chỉ có "$$" rồi Enter: thành khối công thức trống và mở ô sửa (như Notion)
            Extension.create({
                name: 'mathEnter',
                addKeyboardShortcuts: () => ({
                    Enter: ({ editor }) => {
                        const { $from, empty } = editor.state.selection;
                        if (!empty || $from.parent.type.name !== 'paragraph' || $from.parent.textContent !== '$$') return false;
                        const at = $from.before();
                        editor.chain().deleteRange({ from: at, to: $from.after() }).insertContentAt(at, { type: 'blockMath', attrs: { latex: '' } }).run();
                        const node = editor.state.doc.nodeAt(at);
                        if (node?.type.name === 'blockMath') o.math?.(node, at);
                        return true;
                    },
                }),
            }),
        ],
        editorProps: {
            attributes: { 'aria-label': o.label },
            ...(isPageCanvas ? { scrollThreshold: { top: 64, bottom: 150, left: 0, right: 0 }, scrollMargin: { top: 64, bottom: 150, left: 0, right: 0 } } : {}),
            transformPastedHTML: katexPaste, // 2026-11-22: công thức đã vẽ (ChatGPT, web) thành nút công thức
            handleKeyDown: (view, e) => {
                if (!o.submit || e.key !== 'Enter' || !(e.ctrlKey || e.metaKey)) return false;
                o.submit();
                return true;
            },
            // Images and files pasted or dropped in become attachments, then images or links in the text.
            handlePaste: (view, e) => {
                const list = files(e.clipboardData?.files);
                if (list.length) {
                    o.files(list);
                    return true;
                }
                return pasteMarkdown(view, e);
            },
            handleDrop: (view, e, slice, moved) => {
                const list = files(e.dataTransfer?.files);
                if (moved || !list.length) return false;
                o.files(list, view.posAtCoords({ left: e.clientX, top: e.clientY })?.pos);
                return true;
            },
        },
        onTransaction: o.tick,
        onFocus: o.tick, // bóng chọn chữ (Đợt 24) ẩn khi rời ô
        onBlur: o.tick,
        onUpdate: o.change,
    });
    return ed;
}
