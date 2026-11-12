// The rich text editor (plan D10) of a page and of a project's description, as an Alpine component:
//   x-data="editor(target, { field, text, placeholder, label })"
// The document is target[field]: HTML from the mock data at first, the editor's JSON once edited (the JSON column); its
// plain text goes to target[text] for search (content_text). Images and files put in it become attachments of target
// (target.files), so they also show in the Files tab. The markup (toolbar, "/" menu) is mockup/_editor-bar.blade.php,
// the document goes in the element marked data-editor-mount.
// Đợt 14, mô tả của việc: { html: true } giữ target[field] là chuỗi HTML (mô tả chữ thường cũ đổi thành đoạn văn khi mở),
// { lazy: true } chỉ lưu khi rời ô (commit) hoặc khi đóng; focused cho biết đang trong ô để hiện thanh công cụ.
import { iso, webUrl } from './tasks.js';

// Mô tả soạn bằng editor bắt đầu bằng một thẻ khối; mô tả cũ, từ email, .ics là chữ thường (cùng luật với App\Support\Html)
export const isHtml = (v) => /^\s*<(p|h[1-6]|ul|ol|blockquote|pre|table|hr|img)[\s>\/]/i.test(v || '');
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const asHtml = (v) => (!v ? '' : isHtml(v) ? v : v.split('\n').map((l) => `<p>${esc(l)}</p>`).join(''));

// The blocks of the "/" menu and of the + button: run gets a Tiptap chain; pick opens the file chooser instead.
const BLOCKS = [
    { key: 'h1', label: 'Heading 1', icon: 'heading-1', run: (c) => c.toggleHeading({ level: 1 }) },
    { key: 'h2', label: 'Heading 2', icon: 'heading-2', run: (c) => c.toggleHeading({ level: 2 }) },
    { key: 'h3', label: 'Heading 3', icon: 'heading-3', run: (c) => c.toggleHeading({ level: 3 }) },
    { key: 'bullet', label: 'Bulleted list', icon: 'list', run: (c) => c.toggleBulletList() },
    { key: 'numbered', label: 'Numbered list', icon: 'list-ordered', run: (c) => c.toggleOrderedList() },
    { key: 'checklist todo', label: 'Checklist', icon: 'list-todo', run: (c) => c.toggleTaskList() },
    { key: 'table', label: 'Table', icon: 'table', run: (c) => c.insertTable({ rows: 3, cols: 3, withHeaderRow: true }) },
    { key: 'divider hr', label: 'Divider', icon: 'separator-horizontal', run: (c) => c.setHorizontalRule() },
    { key: 'quote', label: 'Quote', icon: 'text-quote', run: (c) => c.toggleBlockquote() },
    { key: 'code', label: 'Code block', icon: 'square-code', run: (c) => c.toggleCodeBlock() },
    { key: 'image picture', label: 'Image', icon: 'image', pick: 'image' },
    { key: 'file attachment', label: 'File', icon: 'paperclip', pick: 'file' },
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
    Alpine.data('editor', (target, o = {}) => {
        // Kept out of Alpine's reactive data: ProseMirror breaks when its objects are wrapped in a proxy.
        let ed = null;
        let gone = false;
        let suggest = null; // the "/" suggestion while its menu is open
        let root = null; // this component's element ($root is a popover's own when a method is called from one)
        let editTimer = null;
        let dirty = false; // lazy: đã sửa từ lần lưu trước
        let last = target[o.field]; // giá trị đang hiện, để biết khi nó đổi từ ngoài (History, máy chủ)
        const st = () => Alpine.store('tasks');
        const onRestore = (e) => {
            if (ed && !o.html && e.detail === target.id) {
                ed.commands.setContent(JSON.parse(JSON.stringify(target[o.field] || '')), false);
                if (o.text) target[o.text] = ed.getText({ blockSeparator: '\n' }).replace(/\n\s*\n/g, '\n').trim();
                ed.view.updateState(ed.state);
            }
        };

        return {
            tick: 0, // bumped on every change, so the toolbar reads again what is active
            ready: false,
            focused: false, // đang trong ô (kể cả thanh công cụ, popover của nó)
            blank: false, // "Blank page" was picked: the templates go away
            slash: null, // the "/" menu: { items, i, pos }
            link: '',
            blocks: BLOCKS,
            templates: TEMPLATES,

            async init() {
                root = this.$el;
                window.addEventListener('page-restored', onRestore);
                if (window.taskSync && target.scope && target.scope !== 'my' && !o.readOnly) {
                    window.taskSync.pingEditing(target);
                    editTimer = setInterval(() => window.taskSync.pingEditing(target), 30000);
                }
                const { createEditor } = await import('./tiptap.js');
                if (gone) return;
                ed = createEditor({
                    element: root.querySelector('[data-editor-mount]'),
                    content: o.html ? asHtml(target[o.field]) : JSON.parse(JSON.stringify(target[o.field] || '')),
                    placeholder: o.placeholder || 'Start typing, or type / for headings, lists, tables and images',
                    label: o.label || 'Text',
                    editable: !o.readOnly,
                    tick: () => this.tick++,
                    change: () => (o.lazy ? (dirty = true) : this.save()),
                    files: (list, pos) => this.insertFiles(list, pos),
                    slash: {
                        items: (q) => BLOCKS.filter((b) => (b.label + ' ' + b.key).toLowerCase().includes(q.toLowerCase())),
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
            },
            destroy() {
                gone = true;
                window.removeEventListener('page-restored', onRestore);
                if (editTimer) {
                    clearInterval(editTimer);
                    window.taskSync?.pingEditing(target, true);
                }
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
                ed.commands.setContent(asHtml(v), false);
            },
            save() {
                dirty = false;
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
                ed.chain().focus().setTextSelection(h.pos + 1).run();
                ed.view.nodeDOM(h.pos).scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            },
            get style() {
                const level = [1, 2, 3].find((l) => this.is('heading', { level: l }));
                return level ? 'Heading ' + level : 'Normal text';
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
                if (!item.pick) return item.run(chain).run();
                chain.run();
                const input = root.querySelector('[data-editor-pick]');
                input.accept = item.pick === 'image' ? 'image/*' : '';
                input.click();
            },
            // Files from the chooser, pasted or dropped (at pos): attachments of the page (or project), then an image or a
            // link to the file in the text.
            async insertFiles(list, pos) {
                if (!ed || !list.length) return;
                const added = window.taskSync ? await window.taskSync.upload(target, list) : st().upload(target, list);
                if (!added.length) return;
                const nodes = added.flatMap((a) =>
                    st().fileKind(a) === 'image'
                        ? [{ type: 'image', attrs: { src: a.url, alt: a.name } }]
                        : [{ type: 'text', text: a.name, marks: [{ type: 'link', attrs: { href: a.url } }] }, { type: 'text', text: ' ' }],
                );
                const c = ed.chain().focus();
                (pos == null ? c.insertContent(nodes) : c.insertContentAt(pos, nodes)).run();
            },

            // ---- the "/" menu, next to the cursor (above it near the bottom of the window)
            showSlash(props) {
                suggest = props;
                const r = props.clientRect && props.clientRect();
                if (!r) return;
                const x = Math.max(8, Math.min(r.left, innerWidth - 248));
                const h = Math.min(320, Math.max(1, props.items.length) * 32 + 10); // max-h-80, rows of h-8
                this.slash = { items: props.items, i: 0, pos: `left:${x}px;` + (r.bottom + h + 12 < innerHeight ? `top:${r.bottom + 6}px` : `bottom:${innerHeight - r.top + 6}px`) };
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

            // ---- links: http(s) only (webUrl). With nothing selected the address itself becomes the link text.
            openLink() {
                this.link = (ed && ed.getAttributes('link').href) || '';
            },
            applyLink() {
                const href = webUrl(this.link);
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
                ed.chain().focus().extendMarkRange('link').unsetLink().run();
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
