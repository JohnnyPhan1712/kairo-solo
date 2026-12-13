// The rich text editor (plan D10) of a page and of a project's description, as an Alpine component:
//   x-data="editor(target, { field, text, placeholder, label })"
// The document is target[field]: HTML at first, the editor's JSON once edited (the JSON column); its
// plain text goes to target[text] for search (content_text). Images and files put in it become attachments of target
// (target.files), so they also show in the Files tab. The markup (toolbar, "/" menu) is shared/editor-bar.blade.php,
// the document goes in the element marked data-editor-mount.
// Đợt 14, mô tả của việc: { html: true } giữ target[field] là chuỗi HTML (mô tả chữ thường cũ đổi thành đoạn văn khi mở),
// { lazy: true } chỉ lưu khi rời ô (commit) hoặc khi đóng; focused cho biết đang trong ô để hiện thanh công cụ.
import { findEmoji } from './emoji.js';
import { toMarkdown } from './markdown.js';
import { isHtml, iso, webUrl } from './tasks/helpers.js';

const LIST_NAMES = ['bulletList', 'orderedList', 'taskList'];
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const asHtml = (v) => (!v ? '' : isHtml(v) ? v : v.split('\n').map((l) => `<p>${esc(l)}</p>`).join(''));

// The blocks of the "/" menu and of the + button: run gets a Tiptap chain; pick opens the file chooser instead.
// Đợt 24, như Asana: nhóm có vạch chia (group), thêm Mention và Emoji. 2026-11-24: "Heading 1/2/3" cho khớp thanh công cụ và Turn into.
export const HEADINGS = { 1: 'Heading 1', 2: 'Heading 2', 3: 'Heading 3' };
const BLOCKS = [
    { key: 'h1 heading 1', label: HEADINGS[1], icon: 'heading-1', group: 1, run: (c) => c.toggleHeading({ level: 1 }) },
    { key: 'h2 heading 2', label: HEADINGS[2], icon: 'heading-2', group: 1, run: (c) => c.toggleHeading({ level: 2 }) },
    { key: 'h3 heading 3', label: HEADINGS[3], icon: 'heading-3', group: 1, run: (c) => c.toggleHeading({ level: 3 }) },
    { key: 'bullet', label: 'Bulleted list', icon: 'list', group: 2, run: (c) => c.toggleBulletList() },
    { key: 'numbered', label: 'Numbered list', icon: 'list-ordered', group: 2, run: (c) => c.toggleOrderedList() },
    { key: 'checklist todo', label: 'Checklist', icon: 'list-todo', group: 2, run: (c) => c.toggleTaskList() },
    { key: 'mention at person', label: 'Mention', icon: 'at-sign', group: 3, run: (c) => c.insertContent('@') }, // "@" mở danh sách người
    { key: 'emoji', label: 'Emoji', icon: 'smile', group: 3, emoji: true },
    { key: 'table', label: 'Table', icon: 'table', group: 4, run: (c) => c.insertTable({ rows: 3, cols: 3, withHeaderRow: true }) },
    { key: '2 columns two layout', label: '2 columns', icon: 'columns-2', group: 4, run: (c) => c.insertColumns(2) },
    { key: '3 columns three layout', label: '3 columns', icon: 'columns-3', group: 4, run: (c) => c.insertColumns(3) },
    { key: 'divider hr', label: 'Divider', icon: 'separator-horizontal', group: 4, run: (c) => c.setHorizontalRule() },
    { key: 'quote', label: 'Quote', icon: 'text-quote', group: 4, run: (c) => c.toggleBlockquote() },
    { key: 'callout note tip warning caution alert', label: 'Callout', icon: 'info', group: 4, run: (c) => c.toggleCallout() },
    { key: 'code', label: 'Code block', icon: 'square-code', group: 4, run: (c) => c.toggleCodeBlock() },
    { key: 'equation math latex formula tex', label: 'Equation', icon: 'sigma', group: 4, math: 'blockMath' }, // 2026-11-22
    { key: 'inline equation math latex formula tex', label: 'Inline equation', icon: 'sigma', group: 4, math: 'inlineMath' },
    { key: 'image picture', label: 'Image', icon: 'image', group: 4, pick: 'image' },
    { key: 'file attachment', label: 'File', icon: 'paperclip', group: 4, pick: 'file' },
];

// 2026-11-24, menu 6 chấm như Asana: Turn into đổi khối dưới nút (clearNodes đưa về đoạn văn, ra khỏi danh sách/trích dẫn,
// rồi đặt loại mới). Kairo có thêm Checklist.
const TURN = [
    { key: 'p', label: 'Paragraph', icon: 'pilcrow', group: 1, run: (c) => c.clearNodes() },
    { key: 'h1', label: 'Heading 1', icon: 'heading-1', group: 1, run: (c) => c.clearNodes().setHeading({ level: 1 }) },
    { key: 'h2', label: 'Heading 2', icon: 'heading-2', group: 1, run: (c) => c.clearNodes().setHeading({ level: 2 }) },
    { key: 'h3', label: 'Heading 3', icon: 'heading-3', group: 1, run: (c) => c.clearNodes().setHeading({ level: 3 }) },
    { key: 'bulletList', label: 'Bulleted list', icon: 'list', group: 2, run: (c) => c.clearNodes().toggleBulletList() },
    { key: 'orderedList', label: 'Numbered list', icon: 'list-ordered', group: 2, run: (c) => c.clearNodes().toggleOrderedList() },
    { key: 'taskList', label: 'Checklist', icon: 'list-todo', group: 2, run: (c) => c.clearNodes().toggleTaskList() },
    { key: 'blockquote', label: 'Quote', icon: 'text-quote', group: 3, run: (c) => c.clearNodes().toggleBlockquote() },
    { key: 'callout', label: 'Callout', icon: 'info', group: 3, run: (c) => c.clearNodes().toggleCallout() },
];

// Page templates (plan 2.8), offered while a page is empty, like Asana's row of templates.
const TEMPLATES = [
    {
        key: 'lecture',
        label: 'Lecture notes',
        icon: 'notebook-pen',
        html: '<h2>Key ideas</h2><ul><li><p></p></li></ul><h2>Examples</h2><p></p><h2>Questions to ask</h2><ul data-type="taskList"><li data-type="taskItem" data-checked="false"><p></p></li></ul><h2>Review before the exam</h2><ul><li><p></p></li></ul>',
    },
    {
        key: 'meeting',
        label: 'Group meeting notes',
        icon: 'users',
        html: '<p><strong>Attendees:</strong> </p><h2>Agenda</h2><ol><li><p></p></li></ol><h2>Decisions</h2><ul><li><p></p></li></ul><h2>Action items</h2><ul data-type="taskList"><li data-type="taskItem" data-checked="false"><p></p></li></ul>',
    },
    { key: 'blank', label: 'Blank page', icon: 'file-text' },
];

export default function register(Alpine) {
    Alpine.store('emoji', { find: findEmoji }); // bảng emoji (components/emoji-picker)
    // 2026-11-22: công thức trong HTML đã lưu (bình luận vẽ bằng x-html): tải KaTeX chỉ khi có công thức
    window.kairoTex = (el, html) => /data-latex/.test(html || '') && import('./tex.js').then((m) => m.renderMathIn(el));
    Alpine.data('editor', (target, o = {}) => {
        // Kept out of Alpine's reactive data: ProseMirror breaks when its objects are wrapped in a proxy.
        let ed = null;
        let tip = null; // module tiptap.js (find, matches)
        let lookFx = null; // Đợt 24: effect tô luồng bình luận
        let gone = false;
        let suggest = null; // the "/" suggestion while its menu is open
        let root = null; // this component's element ($root is a popover's own when a method is called from one)
        let editTimer = null;
        let dirty = false; // lazy: đã sửa từ lần lưu trước
        let saveTimer = null; // page (JSON): gom các phím gõ, lưu khi ngừng gõ
        let blockNode = null; // khối của menu 6 chấm lúc mở (ngoài Alpine: node ProseMirror không bọc proxy)
        const flush = () => dirty && root && Alpine.$data(root).save?.();
        let last = target[o.field]; // giá trị đang hiện, để biết khi nó đổi từ ngoài (History, máy chủ)
        const st = () => Alpine.store('tasks');
        const blocks = o.files === false ? BLOCKS.filter((b) => !b.pick) : BLOCKS; // 2026-11-26: biên bản meeting không có tệp, ảnh
        const onRestore = (e) => {
            if (ed && !o.html && e.detail === target.id) {
                dirty = false; // chữ đang chờ lưu thuộc bản vừa bị thay
                clearTimeout(saveTimer);
                ed.commands.setContent(JSON.parse(JSON.stringify(target[o.field] || '')), { emitUpdate: false });
                if (o.text) target[o.text] = ed.getText({ blockSeparator: '\n' }).replace(/\n\s*\n/g, '\n').trim();
                ed.view.updateState(ed.state);
            }
        };

        return {
            tick: 0, // bumped on every change, so the toolbar reads again what is active
            ready: false,
            focused: false, // đang trong ô (kể cả thanh công cụ, popover của nó)
            blank: false, // "Blank page" was picked: the templates go away
            slash: null, // the "/" menu, or the "@" list (kind: 'mention'): { items, i, pos, kind }
            emojiAt: null, // Đợt 24: bảng emoji mở ở chỗ con trỏ (style vị trí)
            link: '',
            seek: { open: false, q: '', i: 0 }, // Đợt 23: Search this page
            // Đợt 24, bình luận gắn chữ của page dự án (o.pageComments): ngăn Comments, lọc, luồng đang chọn, luồng đang viết
            cmt: { open: false, filter: 'open', active: null, draft: null },
            blocks,
            templates: TEMPLATES,

            async init() {
                root = this.$el;
                window.addEventListener('page-restored', onRestore);
                window.addEventListener('beforeunload', flush); // trước pagehide của organize.js (nó gửi nốt hàng chờ)
                if (window.taskSync && target.scope && target.scope !== 'my' && !o.readOnly) {
                    window.taskSync.pingEditing(target);
                    editTimer = setInterval(() => window.taskSync.pingEditing(target), 30000);
                }
                tip = await import('./tiptap.js');
                if (gone) return;
                ed = tip.createEditor({
                    element: root.querySelector('[data-editor-mount]'),
                    content: o.html ? asHtml(target[o.field]) : JSON.parse(JSON.stringify(target[o.field] || '')),
                    placeholder: o.placeholder || 'Type / for menu', // như Asana, chỉ hiện ở dòng đang gõ
                    // Như Asana: menu 6 chấm chỉ ở Page; ô mô tả bấm 6 chấm thì chọn khối; ô bình luận (có submit) không có 6 chấm
                    blockMenu: o.html ? null : (pos, r) => this.openBlock(pos, r),
                    handle: !o.submit,
                    codeLang: (pos, r, cur) => this.openLang(pos, r, cur),
                    label: o.label || 'Text',
                    fold: o.pageComments && target.id ? 'kairo.fold.' + target.id : null, // P8: page của dự án, My tasks nhớ tiêu đề đã gập
                    editable: !o.readOnly,
                    tick: () => this.tick++,
                    // Page (JSON) gom 300 ms: mỗi lần lưu chép cả tài liệu vào store và tuần tự hóa nó, gõ từng phím thì chậm
                    change: () => {
                        if (o.lazy) return (dirty = true);
                        if (o.html) return this.save(); // ô bình luận: Ctrl+Enter đọc ngay giá trị
                        dirty = true;
                        clearTimeout(saveTimer);
                        saveTimer = setTimeout(() => this.save(), 300);
                    },
                    files: (list, pos) => this.insertFiles(list, pos),
                    math: (node, pos) => this.openMath(node, pos), // 2026-11-22: bấm vào công thức
                    submit: o.submit && (() => o.submit()), // Đợt 24: ô bình luận, Ctrl/Cmd+Enter gửi
                    // Đợt 24: "@" + tên thành viên của dự án (việc dự án, page dự án) thành mention
                    mention: {
                        items: (q) => this.people(q),
                        show: (props) => this.showSlash(props, 'mention'),
                        key: (e) => this.slashKey(e),
                        hide: () => {
                            suggest = null;
                            this.slash = null;
                        },
                    },
                    slash: o.simple ? null : {
                        items: (q) => blocks.filter((b) => (b.label + ' ' + b.key).toLowerCase().includes(q.toLowerCase())),
                        run: (item, chain) => this.insert(item, chain),
                        show: (props) => this.showSlash(props),
                        key: (e) => this.slashKey(e),
                        hide: () => {
                            suggest = null;
                            this.slash = null;
                        },
                    },
                });
                this.ready = true;
                if (o.pageComments) {
                    if (!Array.isArray(target.comments)) target.comments = [];
                    window.taskSync?.pageComments(target);
                    // bấm vào chữ đang được bình luận thì mở luồng đó
                    ed.view.dom.addEventListener('click', (e) => {
                        const th = e.target.closest?.('[data-thread]');
                        if (th) this.goThread(th.getAttribute('data-thread'), false);
                    });
                    // tô lại khi luồng mở/Resolve, đổi luồng đang chọn (không đọc tick, nên không tự kích lại)
                    lookFx = Alpine.effect(() => {
                        this.cmt.active, this.cmt.draft;
                        (target.comments || []).forEach((c) => (c.thread, c.resolved));
                        this.look();
                    });
                }
            },
            destroy() {
                gone = true;
                clearTimeout(saveTimer);
                window.removeEventListener('page-restored', onRestore);
                window.removeEventListener('beforeunload', flush);
                if (editTimer) {
                    clearInterval(editTimer);
                    window.taskSync?.pingEditing(target, true);
                }
                if (lookFx) Alpine.release(lookFx);
                if (ed && dirty) this.save();
                if (ed) ed.destroy();
            },
            // lazy: rời ô thì lưu; gọi từ @focusout của khung
            leave(e) {
                if (root.contains(e.relatedTarget)) return;
                this.focused = false;
                if (dirty) this.save();
            },
            // Giá trị đổi từ ngoài khi đang không gõ (khôi phục ở History, máy chủ trả bản khác): vẽ lại
            sync(v) {
                if (!ed || this.focused || dirty || v === last) return;
                last = v;
                ed.commands.setContent(asHtml(v), { emitUpdate: false });
            },
            // Đợt 24: ô bình luận làm trống sau khi gửi; ids người được nhắc trong văn bản
            reset() {
                if (!ed) return;
                ed.commands.clearContent(true);
                this.save();
            },
            flushDirty() {
                if (dirty) this.save();
            },
            save() {
                dirty = false;
                clearTimeout(saveTimer);
                if (o.html) {
                    target[o.field] = last = ed.isEmpty ? '' : ed.getHTML();
                    return;
                }
                target[o.field] = ed.getJSON();
                if (o.text) target[o.text] = ed.getText({ blockSeparator: '\n' }).replace(/\n\s*\n/g, '\n').trim(); // a line per block, none empty
                if ('updatedAt' in target) st().touch(target);
            },

            // ---- toolbar state (reads tick, so it follows the cursor)
            is(name, attrs) {
                this.tick;
                return !!ed && ed.isActive(name, attrs);
            },
            can(cmd) {
                this.tick;
                return !!ed && ed.can()[cmd]();
            },
            get empty() {
                this.tick;
                return !!ed && ed.isEmpty;
            },
            // ---- outline (Asana's page outline): the headings of the text, worked out on every change, nothing stored
            get outline() {
                this.tick, this.ready; // ready: the editor loads after the first draw
                const list = [];
                if (ed)
                    ed.state.doc.descendants((n, pos) => {
                        if (n.type.name === 'heading' && n.textContent.trim()) list.push({ level: n.attrs.level, text: n.textContent, pos });
                        return n.type.name !== 'heading';
                    });
                // indent from the biggest heading the page uses, so a page of H2s is not all pushed in
                const top = Math.min(...list.map((h) => h.level));
                return list.map((h) => ({ ...h, depth: h.level - top }));
            },
            // open or folded, remembered by the browser for every page
            outlineOpen: (() => {
                try {
                    return localStorage.getItem('kairo.outline') !== 'closed';
                } catch {
                    return true;
                }
            })(),
            toggleOutline() {
                this.outlineOpen = !this.outlineOpen;
                try {
                    localStorage.setItem('kairo.outline', this.outlineOpen ? 'open' : 'closed');
                } catch {}
            },
            goTo(h) {
                if (!ed || ed.isDestroyed) return;
                tip?.unfoldPos?.(ed.view, h.pos);
                ed.chain().focus().setTextSelection(h.pos + 1).run();
                const dom = ed.view.nodeDOM(h.pos);
                if (dom instanceof HTMLElement) dom.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            },
            get style() {
                if (this.is('codeBlock')) return 'Code block'; // như Asana; nút định dạng chữ ẩn đi (editor-bar)
                const level = [1, 2, 3].find((l) => this.is('heading', { level: l }));
                return level ? 'Heading ' + level : 'Normal text'; // tên ngắn, không bị cắt trên thanh công cụ
            },
            run(fn) {
                if (ed) fn(ed.chain().focus()).run();
            },
            focus(at = 'start') {
                if (ed) ed.commands.focus(at);
            },

            // ---- blocks: from the "/" menu (its chain has the "/" already removed) or from the + button
            insert(item, chain) {
                if (!ed) return;
                chain = chain || ed.chain().focus();
                if (item.emoji) {
                    chain.run();
                    return this.openEmoji();
                }
                if (item.math) {
                    // công thức trống rồi mở ô sửa; Cancel khi chưa nhập gì thì bỏ công thức đó
                    chain.insertContent({ type: item.math, attrs: { latex: '' } }).run();
                    let at = null;
                    ed.state.doc.descendants((n, p) => (at === null && n.type.name === item.math && !n.attrs.latex ? ((at = p), false) : at === null));
                    if (at !== null) this.openMath(ed.state.doc.nodeAt(at), at);
                    return;
                }
                if (!item.pick) return item.run(chain).run();
                chain.run();
                const input = root.querySelector('[data-editor-pick]');
                input.accept = item.pick === 'image' ? 'image/*' : '';
                input.click();
            },
            // Files from the chooser, pasted or dropped (at pos): attachments of the page (or project), then an image or a
            // link to the file in the text.
            async insertFiles(list, pos) {
                if (!ed || !list.length || o.files === false) return;
                const owner = o.owner ? o.owner() : target; // ô bình luận: tệp thuộc việc, page hay dự án (Đợt 24)
                const added = window.taskSync ? await window.taskSync.upload(owner, list, undefined, true) : st().upload(owner, list, undefined, true); // ảnh: inline
                if (!added.length) return;
                const nodes = added.flatMap((a) =>
                    st().fileKind(a) === 'image'
                        ? [{ type: 'image', attrs: { src: a.url, alt: a.name } }]
                        : [{ type: 'text', text: a.name, marks: [{ type: 'link', attrs: { href: a.url } }] }, { type: 'text', text: ' ' }],
                );
                const c = ed.chain().focus();
                (pos == null ? c.insertContent(nodes) : c.insertContentAt(pos, nodes)).run();
            },

            // ---- Đợt 24: người nhắc được (thành viên dự án của việc hay page, trừ mình): { key, label, id }
            people(q) {
                if (o.people) return o.people(q); // 2026-11-30: Draft message của nút Create, trang có thể không có store tasks
                const code = o.code !== undefined ? o.code : target.project || (target.scope && target.scope !== 'my' ? target.scope : null);
                if (!code) return [];
                const s = (q || '').toLowerCase();
                return st()
                    .members(code)
                    .filter((n) => n !== st().me && n.toLowerCase().includes(s))
                    .slice(0, 8)
                    .map((n) => ({ key: 'p:' + n, label: n, id: String(window.taskSync?.personId(n) ?? n), person: true }));
            },
            // ---- 2026-11-22: ô sửa công thức (LaTeX) cạnh công thức, xem trước bằng KaTeX; Enter lưu, Shift+Enter xuống dòng
            math: null, // { pos, block, latex, fresh, style }
            openMath(node, pos) {
                const r = ed.view.coordsAtPos(pos);
                const x = Math.max(8, Math.min(r.left, innerWidth - 340));
                const style = `left:${x}px;` + (r.bottom + 220 < innerHeight ? `top:${r.bottom + 8}px` : `bottom:${innerHeight - r.top + 8}px`);
                this.math = { pos, block: node.type.name === 'blockMath', latex: node.attrs.latex || '', fresh: !node.attrs.latex, style };
            },
            texPreview(el, latex) {
                if (tip) tip.renderTex(el, latex, !!this.math?.block);
            },
            saveMath() {
                const m = this.math;
                if (!m) return;
                const latex = m.latex.trim();
                if (!latex) return this.removeMath();
                this.math = null;
                ed.chain().focus().command(({ tr }) => {
                    const node = tr.doc.nodeAt(m.pos);
                    if (!node || !/Math$/.test(node.type.name)) return false;
                    tr.setNodeMarkup(m.pos, null, { ...node.attrs, latex });
                    return true;
                }).run();
            },
            closeMath() {
                if (this.math?.fresh) return this.removeMath();
                this.math = null;
                ed?.commands.focus();
            },
            removeMath() {
                const m = this.math;
                this.math = null;
                const node = m && ed.state.doc.nodeAt(m.pos);
                if (node && /Math$/.test(node.type.name)) ed.chain().focus().deleteRange({ from: m.pos, to: m.pos + node.nodeSize }).run();
            },
            // Bảng emoji ở chỗ con trỏ (từ "/" Emoji); nút emoji của ô bình luận dùng popover riêng
            openEmoji() {
                const r = ed.view.coordsAtPos(ed.state.selection.from);
                const x = Math.max(8, Math.min(r.left, innerWidth - 300));
                this.emojiAt = `left:${x}px;` + (r.bottom + 320 < innerHeight ? `top:${r.bottom + 6}px` : `bottom:${innerHeight - r.top + 6}px`);
            },
            insertEmoji(e) {
                this.emojiAt = null;
                if (ed) ed.chain().focus().insertContent(e).run();
            },

            // ---- 2026-11-24, menu của nút 6 chấm (như Asana): bên trái nút, mép trên ngang nút; hẹp thì sang phải
            block: null, // { pos, current (key của TURN, null: khối không đổi được như bảng, ảnh), style, turn (menu con mở) }
            turns: TURN,
            openBlock(pos, r) {
                if (this.block?.pos === pos) return (this.block = null); // bấm lại nút thì đóng
                const node = ed.state.doc.nodeAt(pos);
                if (!node) return;
                const $p = ed.state.doc.resolve(pos);
                const name = node.type.name;
                const current =
                    name === 'paragraph' ? 'p'
                    : name === 'heading' ? 'h' + node.attrs.level
                    : name === 'listItem' || name === 'taskItem' ? $p.parent.type.name
                    : LIST_NAMES.includes(name) || name === 'blockquote' || name === 'callout' ? name
                    : null;
                const x = r.left - 168 >= 8 ? r.left - 168 : r.right + 8;
                const up = r.top + 140 >= innerHeight; // gần đáy: lật lên, menu con canh theo đáy (items-end) để menu chính không nhảy
                blockNode = node;
                this.block = { pos, current, up, turn: false, style: `left:${x}px;` + (up ? `bottom:${innerHeight - r.bottom}px` : `top:${r.top}px`) };
            },
            // Khối của menu, chỉ khi tài liệu chưa đổi chỗ đó từ lúc mở menu (vị trí cũ có thể đã trỏ sang khối khác)
            takeBlock() {
                const b = this.block;
                this.block = null;
                const node = b && ed?.state.doc.nodeAt(b.pos);
                return node && node === blockNode ? { ...b, node } : null;
            },
            // Đóng menu, trả con trỏ về chỗ cũ trong editor (sau khi Alpine gỡ menu, kẻo tiêu điểm rơi về body)
            closeBlock() {
                this.block = null;
                this.refocus();
            },
            // view.focus() ngay, không qua commands.focus (lệnh đó chờ requestAnimationFrame, có lúc bị trễ nên phím gõ rơi mất)
            refocus() {
                this.$nextTick(() => ed && !ed.isDestroyed && ed.view.focus());
            },
            // Con trỏ vào khối chữ đầu tiên của khối (đoạn trong mục danh sách, trích dẫn), rồi đổi loại
            turnInto(t) {
                const b = this.takeBlock();
                if (!b || t.key === b.current) return this.refocus();
                let at = b.node.isTextblock ? b.pos + 1 : null;
                b.node.descendants((n, off) => (at === null && n.isTextblock ? ((at = b.pos + 2 + off), false) : at === null));
                if (at !== null) t.run(ed.chain().focus().setTextSelection(at)).run();
            },
            duplicateBlock() {
                const b = this.takeBlock();
                if (b) ed.chain().focus().insertContentAt(b.pos + b.node.nodeSize, b.node.toJSON()).run();
                else this.refocus();
            },
            deleteBlock() {
                const b = this.takeBlock();
                if (b) ed.chain().focus().deleteRange({ from: b.pos, to: b.pos + b.node.nodeSize }).run();
                else this.refocus();
            },
            // Bàn phím trong menu 6 chấm: ↑ ↓ chuyển mục (vòng), → hoặc Enter ở Turn into mở menu con, ← quay về
            blockKey(e) {
                const ul = e.target.closest('ul');
                const items = [...ul.querySelectorAll('[role^=menuitem]')].filter((b) => b.offsetParent);
                const i = items.indexOf(e.target);
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    items[(i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus({ preventScroll: true });
                } else if (e.key === 'ArrowLeft' && this.block?.turn && ul.getAttribute('aria-label') === 'Turn into') {
                    e.preventDefault();
                    this.block.turn = false;
                    ul.parentElement.querySelector('[aria-haspopup=menu]')?.focus({ preventScroll: true });
                } else if ((e.key === 'ArrowRight' || e.key === 'Enter' || e.key === ' ') && e.target.getAttribute('aria-haspopup') === 'menu') {
                    e.preventDefault();
                    this.block.turn = true;
                    this.$nextTick(() => (ul.parentElement.querySelector('[role=menuitemradio][aria-checked=true]') || ul.parentElement.querySelector('[role=menuitemradio]'))?.focus({ preventScroll: true }));
                }
            },

            // ---- 2026-11-24, ngôn ngữ của code block (như Asana): ô tìm ở trên, None đầu tiên; ↑ ↓ Enter chọn, Esc đóng
            lang: null, // { pos, cur, q, i, style }
            get langList() {
                const q = (this.lang?.q || '').trim().toLowerCase();
                // khớp đúng tên trước, rồi tên bắt đầu bằng chữ tìm ("java" ra Java trước JavaScript), rồi chỗ khác
                const rank = (l) => { const s = l.label.toLowerCase(); return s === q ? 0 : s.startsWith(q) ? 1 : 2; };
                return (tip?.LANGS || []).filter((l) => l.label.toLowerCase().includes(q)).sort((a, b) => (q ? rank(a) - rank(b) : 0));
            },
            openLang(pos, r, cur) {
                if (this.lang?.pos === pos) return (this.lang = null); // bấm lại ô thì đóng
                const x = Math.max(8, Math.min(r.right - 224, innerWidth - 232));
                this.lang = { pos, cur, q: '', i: 0, style: `left:${x}px;` + (r.bottom + 340 < innerHeight ? `top:${r.bottom + 6}px` : `bottom:${innerHeight - r.top + 6}px`) };
            },
            langStep(d) {
                const n = this.langList.length;
                if (n) this.lang.i = (this.lang.i + d + n) % n;
            },
            pickLang(l) {
                const p = this.lang?.pos;
                this.lang = null;
                if (!ed || !l || p == null) return this.refocus();
                ed.commands.command(({ tr }) => {
                    const n = tr.doc.nodeAt(p);
                    if (!n || n.type.name !== 'codeBlock') return false;
                    tr.setNodeMarkup(p, null, { ...n.attrs, language: l.id === 'plaintext' ? null : l.id });
                    return true;
                });
                this.refocus();
            },

            // ---- the "/" menu, next to the cursor (above it near the bottom of the window)
            showSlash(props, kind = 'block') {
                suggest = props;
                const r = props.clientRect && props.clientRect();
                if (!r) return;
                const x = Math.max(8, Math.min(r.left, innerWidth - 248));
                const h = Math.min(320, Math.max(1, props.items.length) * 32 + 10); // max-h-80, rows of h-8
                this.slash = { kind, items: props.items, i: 0, pos: `left:${x}px;` + (r.bottom + h + 12 < innerHeight ? `top:${r.bottom + 6}px` : `bottom:${innerHeight - r.top + 6}px`) };
            },
            slashKey(e) {
                const s = this.slash;
                if (!s || !s.items.length) return false;
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    s.i = (s.i + (e.key === 'ArrowDown' ? 1 : s.items.length - 1)) % s.items.length;
                    return true;
                }
                if (e.key !== 'Enter' && e.key !== 'Tab') return false;
                this.slashPick(s.i);
                return true;
            },
            slashPick(i) {
                if (suggest) suggest.command(this.slash.items[i]);
            },

            // ---- Đợt 24, bình luận gắn chữ (như Asana)
            // Bóng nhỏ trên chữ đang bôi đen: vị trí (fixed) hoặc null
            get bubble() {
                this.tick;
                if (!ed || !o.pageComments) return null;
                const { from, to, empty } = ed.state.selection;
                if (empty || (ed.isEditable && !ed.view.hasFocus()) || !ed.state.doc.textBetween(from, to, ' ').trim()) return null;
                const a = ed.view.coordsAtPos(from);
                return `left:${Math.max(8, Math.min(a.left, innerWidth - 260))}px;top:${Math.max(8, a.top - 46)}px`;
            },
            get canComment() {
                return o.pageComments && target.scope !== 'my' && st().canComment(target.scope);
            },
            get canEdit() {
                return o.pageComments && !o.readOnly && (target.scope === 'my' || st().canEdit(target.scope));
            },
            // Các luồng: { thread, quote, comments, resolved, draft }, theo thứ tự chữ trong page (chữ đã xóa xếp cuối)
            get threads() {
                this.tick;
                const map = new Map();
                for (const c of target.comments || []) {
                    if (!c.thread) continue;
                    if (!map.has(c.thread)) map.set(c.thread, { thread: c.thread, quote: c.quote || '', comments: [], resolved: false });
                    const t = map.get(c.thread);
                    t.comments.push(c);
                    if (c.quote && !t.quote) t.quote = c.quote;
                    t.resolved = !!c.resolved;
                }
                const d = this.cmt.draft;
                if (d && !map.has(d.thread)) map.set(d.thread, { thread: d.thread, quote: d.quote, mark: d.mark, comments: [], resolved: false, draft: true });
                const pos = (t) => (ed && tip.threadPos(ed.state.doc, t.thread)) ?? Infinity;
                return [...map.values()].sort((a, b) => pos(a) - pos(b));
            },
            get shownThreads() {
                return this.threads.filter((t) => t.draft || (this.cmt.filter === 'resolved') === t.resolved);
            },
            get openCount() {
                return this.threads.filter((t) => !t.resolved && !t.draft).length;
            },
            look() {
                if (!ed || !o.pageComments) return;
                const open = new Set((target.comments || []).filter((c) => c.thread && !c.resolved).map((c) => c.thread));
                if (this.cmt.draft) open.add(this.cmt.draft.thread);
                tip.lookComments(ed, [...open], this.cmt.active);
            },
            startComment() {
                if (!ed || ed.isDestroyed) return;
                const { from, to } = ed.state.selection;
                if (from === to) return;
                const thread = Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
                this.cancelDraft();
                // Commenter không lưu page: tô tại chỗ (không sinh lần lưu), máy chủ tô thật khi gửi bình luận đầu (DocumentService::markThread)
                const mark = ed.isEditable ? null : tip.textSpan(ed.state.doc, from, to);
                ed.chain().setTextSelection({ from, to }).setMark('comment', { thread }).setTextSelection(to).setMeta('preventUpdate', !!mark).run();
                Object.assign(this.cmt, { open: true, filter: 'open', active: thread, draft: { thread, mark, quote: ed.state.doc.textBetween(from, to, ' ').slice(0, 500) } });
            },
            // Bỏ luồng đang viết dở: gỡ dấu tô của nó khỏi chữ
            cancelDraft() {
                const d = this.cmt.draft;
                if (!d) return;
                this.cmt.draft = null;
                const type = ed.schema.marks.comment;
                const tr = ed.state.tr;
                ed.state.doc.descendants((n, pos) => {
                    if (n.isText && n.marks.some((m) => m.type === type && m.attrs.thread === d.thread)) tr.removeMark(pos, pos + n.nodeSize, type.create({ thread: d.thread }));
                });
                if (tr.docChanged) ed.view.dispatch(tr.setMeta('preventUpdate', !ed.isEditable));
            },
            goThread(thread, scroll = true) {
                Object.assign(this.cmt, { open: true, active: thread });
                const t = this.threads.find((x) => x.thread === thread);
                if (t) this.cmt.filter = t.resolved ? 'resolved' : 'open';
                const pos = ed && tip ? tip.threadPos(ed.state.doc, thread) : null;
                if (scroll && pos !== null) {
                    tip.unfoldPos?.(ed.view, pos);
                    const { node } = ed.view.domAtPos(pos + 1);
                    (node.nodeType === 3 ? node.parentElement : node)?.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                }
            },
            resolveThread(t, resolved) {
                for (const c of target.comments) if (c.thread === t.thread) c.resolved = resolved;
                window.taskSync?.resolveThread(target, t.thread, resolved);
                this.cmt.active = null;
                this.$dispatch('app-toast', resolved ? 'Comment resolved' : 'Comment reopened');
            },
            copyMarkdown() {
                const slice = ed.state.selection.content();
                const md = toMarkdown({ type: 'doc', content: slice.content.toJSON() }, '', location.origin).trim();
                navigator.clipboard?.writeText(md).then(() => this.$dispatch('app-toast', 'Copied as Markdown'), () => this.$dispatch('app-toast', 'Could not copy'));
            },
            // Create task: việc mới ở dự án của page (page cá nhân vào My tasks), tên là chữ đã chọn; chữ thành link tới việc
            async taskFromSelection() {
                const { from, to } = ed.state.selection;
                const title = ed.state.doc.textBetween(from, to, ' ').replace(/\s+/g, ' ').trim().slice(0, 255);
                const code = target.scope === 'my' ? '' : target.scope;
                const id = window.taskSync ? await window.taskSync.createFromPage(title, code) : st().create({ title, project: code, assignee: code ? '' : st().me }).id;
                if (!id) return;
                const href = location.origin + (code ? '/projects/' + code : '/my-tasks') + '?task=' + id;
                ed.chain().focus().setTextSelection({ from, to }).setLink({ href }).setTextSelection(to).run();
                this.$dispatch('app-toast', { text: '“' + title + '” created', href });
            },

            // ---- Đợt 23, Search this page (như Asana): ô trên thanh công cụ, "1 of 2", ↑ ↓, Enter tới chỗ kế, Esc đóng
            get seekCount() {
                this.tick;
                return ed && this.seek.q ? tip.matches(ed.state.doc, this.seek.q).length : 0;
            },
            seekGo(step = 0) {
                if (!ed) return;
                const n = this.seekCount;
                this.seek.i = n ? (((this.seek.i + step) % n) + n) % n : 0;
                tip.find(ed, this.seek.q, this.seek.i);
            },
            seekClose() {
                this.seek = { open: false, q: '', i: 0 };
                if (ed) tip.find(ed, '', 0);
            },
            // ---- Đợt 23, Export as Markdown: tải tệp .md của page (ảnh, link trong site thành địa chỉ đầy đủ)
            exportMarkdown() {
                if (!ed) return;
                const name = (target.title || 'Untitled page').replace(/[\\/:*?"<>|]+/g, ' ').trim() || 'page';
                const url = URL.createObjectURL(new Blob([toMarkdown(ed.getJSON(), target.title, location.origin)], { type: 'text/markdown' }));
                Object.assign(document.createElement('a'), { href: url, download: name + '.md' }).click();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
            },
            // 2026-11-30, Export as PDF: trang in như đang thấy (công thức, ảnh, bảng), giấy trắng; hộp in của trình duyệt lưu PDF
            exportPdf() {
                if (!ed) return;
                const w = window.open('', '_blank');
                if (!w) return this.$dispatch('app-toast', 'Allow pop-ups to export as PDF');
                const doc = w.document;
                doc.write('<!doctype html><html lang="en" data-theme="light"><head><meta charset="utf-8"></head><body></body></html>');
                doc.close();
                doc.title = target.title || 'Untitled page';
                const base = Object.assign(doc.createElement('base'), { href: location.origin + '/' });
                const css = [...document.querySelectorAll('link[rel=stylesheet], style')].map((n) => doc.importNode(n, true));
                const own = Object.assign(doc.createElement('style'), { textContent: 'html,body{background:#fff;height:auto;overflow:visible}body{max-width:820px;margin:24px auto;padding:0 16px}.rte button,.rte .column-resize-handle,.rte .rte-tbl-ctrl,.rte-tbl-menu{display:none!important}.rte .tableWrapper{overflow:visible!important;padding:0!important}@media print{body{margin:0;max-width:none;padding:0}}@page{margin:16mm}' });
                doc.head.append(base, ...css, own);
                const body = Object.assign(doc.createElement('div'), { className: 'rte rte-page text-[15px]' });
                const text = doc.importNode(ed.view.dom, true);
                const boxes = ed.view.dom.querySelectorAll('input[type=checkbox]'); // bản sao không giữ trạng thái đã đánh dấu
                text.querySelectorAll('input[type=checkbox]').forEach((n, i) => (n.checked = boxes[i].checked));
                text.removeAttribute('contenteditable');
                text.removeAttribute('tabindex');
                body.append(text);
                doc.body.append(Object.assign(doc.createElement('h1'), { className: 'mb-6 text-[28px] font-medium leading-tight', textContent: doc.title }), body);
                // chờ CSS, phông, ảnh rồi mới in
                const loaded = [...css, ...doc.images].filter((n) => n.tagName === 'LINK' || (n.tagName === 'IMG' && !n.complete)).map((n) => new Promise((ok) => (n.onload = n.onerror = ok)));
                Promise.race([Promise.all(loaded).then(() => doc.fonts.ready), new Promise((ok) => setTimeout(ok, 5000))]).then(() => !w.closed && w.print());
            },

            // ---- links: http(s) only (webUrl). With nothing selected the address itself becomes the link text.
            openLink() {
                this.link = (ed && ed.getAttributes('link').href) || '';
            },
            applyLink() {
                if (!ed) return false;
                const href = webUrl((this.link || '').trim());
                if (!href) {
                    this.$dispatch('app-toast', 'Enter a web address, such as https://example.com');
                    return false;
                }
                const c = ed.chain().focus().extendMarkRange('link');
                if (ed.state.selection.empty && !ed.isActive('link')) c.insertContent({ type: 'text', text: href, marks: [{ type: 'link', attrs: { href } }] }).run();
                else c.setLink({ href }).run();
                return true;
            },
            unlink() {
                if (ed) ed.chain().focus().extendMarkRange('link').unsetLink().run();
            },

            // ---- templates: fill an empty page and name it ("Lecture notes, Oct 19") when it has no title yet
            useTemplate(t) {
                if (!t.html) {
                    this.blank = true;
                    return this.focus();
                }
                if (!target.title) target.title = t.label + ', ' + st().fmtDue(iso(st().now));
                target.icon = t.icon;
                ed.chain().setContent(t.html).focus('start').run();
            },
        };
    });
}
