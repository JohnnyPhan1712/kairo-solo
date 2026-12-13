// taskView: tab Documents, category tài liệu, Page (Đợt 20).
import { pageFromMarkdown } from '../markdown.js';
import { KIND_NAMES, isPageLink, newView, toastOf, autoInk } from './helpers.js';

export default () => ({
    // ---- Documents: grouped by file type, source, who attached it or (My tasks) the project (empty groups left
    // out), or one group without a heading. Also the subgroups (2026-11-29, like List's): k = subKey, pre = 'd:<group>/'.
    groupItems(list, k = this.groupKey, pre = 'd:') {
        const defs = {
            kind: () => Object.entries(KIND_NAMES),
            source: () => this.sources.map((s) => [s.id, s.name]),
            by: () => this.docPeople.map((n) => [n, n]),
            project: () => [['', 'Only me'], ...this.st.projects.map((p) => [p.code, p.name, p.route])],
            category: () => [...this.catNames.map(([n, c]) => [n, n, c]), ['', 'No category']],
        }[k]?.(); // a task view's group (section, a field) means nothing here: Documents is computed under every view
        if (!defs) return list.length ? [{ key: 'all', label: '', items: list }] : [];
        const of = (x) => (k === 'category' ? this.catName(x) : x[{ kind: 'kind', source: 'src', by: 'by', project: 'project' }[k]]);
        // Nhóm đã thu gọn xuống cuối (như cất đi), mở lại thì về chỗ cũ; sort ổn định nên giữ thứ tự trong mỗi phần.
        const shut = (g) => this.collapsed.includes(pre + g.key);
        return defs
            .map(([key, label, color]) => ({ key, label, color, items: list.filter((x) => of(x) === key) }))
            .filter((g) => g.items.length)
            .sort((a, b) => shut(a) - shut(b));
    },

    // ---- Documents (plan 2.7): the files and links of this place (the project, or mine in My tasks), of its tasks
    // and its pages, and the pages themselves (like Asana's Files). Add puts a file, a link or a new page here.
    get sources() {
        const project = { id: 'project', name: 'Project files' };
        return [...(this.mode === 'my' ? [{ id: 'space', name: 'My files' }, project] : [{ id: 'space', name: 'Project files' }]), { id: 'task', name: 'Task attachments' }, { id: 'page', name: 'Pages' }];
    },
    // ---- Category (Đợt 19): option của nơi chứa tài liệu (dự án, '' = My tasks). My tasks gom nhiều nơi nên lọc,
    // nhóm, sắp theo tên option.
    get catNames() {
        const lists = this.mode === 'my' ? [this.st.docCategories, ...this.st.projects.map((p) => p.docCategories || [])] : [this.st.docCats(this.code)];
        const seen = new Map();
        lists.flat().forEach((o) => seen.has(o.name) || seen.set(o.name, o.color));
        return [...seen];
    },
    catOf(x) {
        return this.st.docCats(x.project).find((o) => o.id === x.a.category) || null;
    },
    catName(x) {
        return (this.catOf(x) || {}).name || '';
    },
    setCat(x, id) {
        x.a.category = id;
        if (Number.isInteger(x.a.id)) window.taskSync.setDocCategory(x.page ? 'pages' : 'attachments', x.a.id, id);
    },
    // Enter trong ô Category: chọn option trùng tên, không có thì thêm vào danh sách của nơi đó rồi chọn
    async addCat(x, name) {
        const list = this.st.docCats(x.project);
        const hit = list.find((o) => o.name.toLowerCase() === name.toLowerCase());
        if (hit) return this.setCat(x, hit.id);
        // Rà soát L3 (Đợt 19): thêm một option; máy chủ trả danh sách mới nhất (có option người khác vừa thêm)
        const r = await window.taskSync.addDocCategory(x.project || 'my', name, autoInk(list.length));
        if (!r) return;
        if (x.project) this.st.project(x.project).docCategories = r.options;
        else this.st.docCategories = r.options;
        this.setCat(x, r.id);
    },
    // ---- 2026-11-19, Edit field của cột Category (menu ∨): hộp field sẵn có, sửa danh sách option của nơi này. My tasks gom
    // nhiều nơi nên chỉ sửa danh sách của My files; danh sách của dự án sửa trong dự án đó. Quyền như thêm option (canDoc).
    get catScope() {
        return this.mode === 'my' ? '' : this.code;
    },
    get canEditCats() {
        return this.st.canDoc(this.catScope);
    },
    openCats() {
        this.openField({ id: 'doc-category', system: 'category', name: 'Category', type: 'single_select', options: this.st.docCats(this.catScope) });
    },
    async saveCats(form) {
        const code = this.catScope;
        const options = form.options.filter((o) => o.name.trim()).map(({ id, name, color }) => ({ id, name: name.trim(), color: +color || 1 }));
        const removed = this.st.docCats(code).map((o) => o.id).filter((id) => !options.some((o) => o.id === id));
        const r = await window.taskSync.saveDocCategories(code || 'my', options, removed);
        if (!r?.options) return; // lỗi: taskSync đã báo, hộp thoại giữ nguyên để sửa
        if (code) this.st.project(code).docCategories = r.options;
        else this.st.docCategories = r.options;
        // tài liệu mang option vừa bỏ về "No category" (máy chủ đã xóa)
        const ok = new Set(r.options.map((o) => o.id));
        this.fileItems.forEach((x) => x.project === code && x.a.category && !ok.has(x.a.category) && (x.a.category = ''));
        this.fieldForm = null;
        this.$dispatch('app-toast', 'Category saved');
    },
    // ---- 2026-11-19: bấm tiêu đề cột để sắp xếp như List của Task (một cách sắp, tăng, giảm, tắt). Last modified dùng
    // Oldest first / Newest first sẵn có (Newest first là mặc định nên "tắt" cũng là Newest first).
    docColSort(c) {
        return { by: 'by', kind: 'kind', category: 'category', project: 'project', modified: 'modified' }[c.key] || null;
    },
    get docSortDir() {
        return (this.sortRules[0] || {}).dir === 'desc' ? 'desc' : 'asc';
    },
    docDir(k) {
        const key = this.sortKey;
        if (k === 'modified') return key === 'old' ? 'asc' : key === 'new' && this.sortRules.length ? 'desc' : '';
        return key === k ? this.docSortDir : '';
    },
    docSortTo(k, dir) {
        this.setSort(k === 'modified' ? [{ key: dir === 'asc' ? 'old' : 'new', dir: 'asc' }] : [{ key: k, dir }]);
    },
    docCycle(k) {
        const d = this.docDir(k);
        d === 'desc' ? this.setSort([]) : this.docSortTo(k, d ? 'desc' : 'asc');
    },
    get docPeople() {
        return [...new Set(this.fileItems.map((x) => x.by).filter(Boolean))].sort();
    },
    kindName(x) {
        return KIND_NAMES[x.kind];
    },
    get layout() {
        return this.cfg.layout || 'grid';
    },
    // x.a is the file or the page itself, x.of is where a file sits (its task or page), x.owner a project whose own
    // file it is, x.project the project code ('' = personal). My tasks (Đợt 6, Asana + more): files of my tasks, my own
    // files and pages, and the pages and files I added in projects I can still see (state only holds those projects).
    get fileItems() {
        const me = this.st.me;
        const code = (p) => (p.scope === 'my' ? '' : p.scope);
        const file = (a, src, of, project, owner = null) => ({ key: a.id, kind: this.st.fileKind(a), name: a.name, url: a.url, size: a.size, by: a.by, at: a.updatedAt || a.at, src, of, owner, a, project });
        const mine = this.mode === 'my';
        const pages = [...this.pages, ...(mine ? this.st.pages.filter((p) => p.scope !== 'my' && p.createdBy === me && this.st.project(p.scope)) : [])];
        // 2026-11-19: page gắn vào việc (liên kết /pages/{id}/view) chỉ một dòng: dòng Page ghi "Task: …" (via); page không có
        // ở danh sách này (page cá nhân gắn vào việc dự án) thì dòng liên kết hiện kiểu Page
        // liên kết /pages/{id}/view, hoặc dạng cũ trong site ?view=documents&page={id}
        const pageId = (a) => (isPageLink(a.url) ? +a.url.split('/')[2] : +(/^\/(?:projects\/\d+|my-tasks)\?(?:.*&)?page=(\d+)/.exec(a.url || '')?.[1] || 0) || null);
        const listed = new Set(pages.map((p) => p.id));
        const via = new Map();
        const taskFiles = this.tasks.flatMap((t) =>
            t.files.flatMap((a) => {
                const id = pageId(a);
                if (listed.has(id)) {
                    if (!via.has(id)) via.set(id, t);
                    return [];
                }
                const row = file(a, 'task', t, t.project);
                return [id ? { ...row, kind: 'page' } : row];
            }),
        );
        const pageRows = (p) => [{ key: 'p' + p.id, kind: 'page', name: p.title || 'Untitled page', by: p.createdBy, at: p.updatedAt, src: 'page', of: null, via: via.get(p.id) || null, page: p, a: p, project: code(p) }, ...this.st.pageFiles(p).map((a) => file(a, 'page', p, code(p)))];
        return [
            ...this.st.owner(this.scope).files.map((a) => file(a, 'space', null, mine ? '' : this.code)),
            ...(mine ? this.st.projects.flatMap((p) => (p.files || []).filter((a) => a.by === me).map((a) => file(a, 'project', null, p.code, p))) : []),
            ...taskFiles,
            ...pages.flatMap(pageRows),
        ];
    },
    get fileGroups() {
        const q = this.q.toLowerCase();
        const quick = this.cfg.quick;
        const list = this.fileItems.filter((x) => x.name.toLowerCase().includes(q) && (!quick.length || quick.includes(x.kind)) && this.rowsMatch((k) => (k === 'category' ? this.catName(x) : x[k === 'source' ? 'src' : k])));
        const pname = (x) => (x.project ? this.st.pname(x.project) : '');
        // Category: theo tên, chưa phân loại xếp cuối
        const cat = (a, b) => !this.catName(a) - !this.catName(b) || this.catName(a).localeCompare(this.catName(b));
        const kind = (a, b) => KIND_NAMES[a.kind].localeCompare(KIND_NAMES[b.kind]);
        const by = { new: (a, b) => b.at.localeCompare(a.at), old: (a, b) => a.at.localeCompare(b.at), name: (a, b) => a.name.localeCompare(b.name), by: (a, b) => (a.by || '').localeCompare(b.by || ''), project: (a, b) => pname(a).localeCompare(pname(b)), category: cat, kind }[this.sortKey];
        const desc = this.docSortDir === 'desc' && !['new', 'old'].includes(this.sortKey);
        const groups = this.groupItems(list.sort(desc ? (a, b) => by(b, a) : by));
        return this.subKey ? groups.map((g) => ({ ...g, subs: this.groupItems(g.items, this.subKey, 'd:' + g.key + '/') })) : groups;
    },
    // Open a file or link in a new tab; a page opens in the editor. href also works in a new tab.
    fileHref(x) {
        if (x.page && x.page.scope !== this.scope) return '/projects/' + x.page.scope + '?view=documents&page=' + x.page.id; // a project page listed in My tasks
        return x.page ? '?view=documents&page=' + x.page.id : x.url;
    },
    fileClick(e, x) {
        this.docSel = [];
        this.docMenu = null;
        if (!x.page || x.page.scope !== this.scope) return;
        e.preventDefault();
        this.openPage(x.page);
    },
    openDoc(x) {
        this.docSel = [];
        if (x.page) {
            if (x.page.scope !== this.scope) location.href = this.fileHref(x);
            else this.openPage(x.page);
            return;
        }
        window.open(this.fileHref(x), '_blank', 'noopener,noreferrer');
    },
    // The task (details) or the page a file belongs to.
    openFrom(x) {
        if (x.src === 'task') this.panel = x.of.id;
        else if (x.of.scope !== this.scope) location.href = '/projects/' + x.of.scope + '?view=documents&page=' + x.of.id;
        else this.openPage(x.of);
    },
    // 2026-11-21, như Notion Import: tệp .md thành page (tiêu đề "# ..." đầu tệp hoặc tên tệp), tệp khác là tệp đính kèm
    async uploadHere(files) {
        if (this.docDrag !== null || !files.length) return;
        const md = files.filter((f) => /\.(md|markdown)$/i.test(f.name));
        const rest = files.filter((f) => !md.includes(f));
        let last = null;
        const { markdownDoc } = md.length ? await import('../tiptap.js') : {}; // tiptap.js tải lười, như editor
        for (const f of md) {
            const { title, markdown } = pageFromMarkdown(await f.text(), f.name);
            last = (await window.taskSync.createPage(this.scope, { title, content: markdownDoc(markdown) })) || last;
        }
        if (md.length > 1 && last) toastOf(md.length + ' pages created from Markdown files'); // sau await: phần tử gọi có thể đã gỡ, $dispatch không tới
        if (rest.length) await window.taskSync.upload(this.st.owner(this.scope), rest, this.sources[0].name);
        if (last && md.length === 1 && !rest.length) this.openPage(last);
    },
    addLinkHere() {
        const a = this.st.addLink(this.st.owner(this.scope), this.linkDraft.url, this.linkDraft.name);
        if (!a) return this.$dispatch('app-toast', 'Enter a web address, such as https://example.com');
        this.menu = null;
        this.linkDraft = { url: '', name: '' };
        this.$dispatch('app-toast', 'Link “' + a.name + '” added to ' + this.sources[0].name);
    },
    // ---- 2026-11-21: Rename tại dòng (menu ⋯). Tệp giữ đuôi: ô sửa bôi sẵn phần tên, lỡ xóa đuôi thì thêm lại. Đổi a.name là
    // đủ, đồng bộ (organize.js pushFile) tự gửi PATCH.
    renaming: null, // key của dòng đang đổi tên
    extOf(x) {
        return x.a.kind === 'link' ? '' : /\.[^.\s]{1,10}$/.exec(x.name)?.[0] || '';
    },
    startDocRename(x) {
        this.docSel = [];
        this.renaming = x.key;
        this.$nextTick(() => {
            const el = [...document.querySelectorAll('[data-rename]')].find((e) => e.offsetParent && !e.closest('[inert]'));
            if (!el) return;
            el.value = x.name;
            el.focus();
            el.setSelectionRange(0, x.name.length - this.extOf(x).length);
        });
    },
    saveRename(x, value) {
        if (this.renaming !== x.key) return; // Esc đã hủy
        this.renaming = null;
        const ext = this.extOf(x);
        let v = value.replace(/[\/\\]/g, '-').trim(); // / \ máy chủ từ chối (làm hỏng tên tệp tải về)
        if (ext && v && !v.toLowerCase().endsWith(ext.toLowerCase())) v += ext;
        if (!v || v === ext || v === x.name) return;
        x.a.name = v.slice(0, 255);
        this.$dispatch('app-toast', 'Renamed to “' + x.a.name + '”');
    },
    // ---- 2026-11-21: Move to… cho tệp/link nằm thẳng ở dự án hoặc My files (tệp gắn việc/page đi theo việc/page). Đích: My
    // files (chỉ tệp mình thêm) và dự án mình là Biên tập trở lên, chưa lưu trữ.
    fileHome(x) {
        return x.src === 'space' ? this.scope : x.src === 'project' ? x.project : null;
    },
    moveTargets(x) {
        const from = this.fileHome(x);
        return from ? this.targetsFrom(from, x.a.by === this.st.me) : [];
    },
    // Đích của Move to… (tệp, link, page): My files khi mình đã thêm/tạo nó, và dự án mình là Biên tập trở lên, chưa lưu trữ
    targetsFrom(from, mine) {
        return [
            ...(from !== 'my' && mine ? [{ to: 'my', name: 'My files', route: null }] : []),
            ...this.st.projects.filter((p) => !p.archived && ['owner', 'editor'].includes(p.role) && p.code !== from).map((p) => ({ to: p.code, name: p.name, route: p.route })),
        ];
    },
    moveFile(x, to) {
        return window.taskSync.moveFile(x.a, this.fileHome(x), to);
    },
    removeFile(x) {
        const undo = this.st.detach(x.of || x.owner || this.st.owner(this.scope), x.a);
        this.$dispatch('app-toast', { text: '“' + x.name + '” removed', undo });
    },

    // ---- Pages (plan 2.8): a page opens full width in the editor, in its own Page tab or inside Documents
    get pages() {
        return this.st.pages.filter((p) => p.scope === this.scope);
    },
    get page() {
        if (this.type === 'page') return this.pageOf(this.active);
        return (this.type === 'documents' && this.pageId !== null && this.pages.find((p) => p.id === this.pageId)) || null;
    },
    // In its pinned tab when it has one, else in Documents (the open Documents tab, or the first one).
    openPage(p) {
        this.docSel = [];
        this.docSelAt = null;
        this.docMenu = null;
        const pin = this.views.find((v) => v.type === 'page' && v.config.page === p.id);
        if (pin) return this.openView(pin.id);
        let docs = this.type === 'documents' ? this.active : this.views.find((v) => v.type === 'documents');
        if (!docs) this.views.push((docs = newView('documents')));
        this.openView(docs.id);
        this.pageId = p.id;
        this.opts = null;
        history.replaceState(null, '', '?view=' + this.activeId + '&page=' + p.id);
    },
    // 2026-11-24: Full screen của Page: page phủ cả cửa sổ (không phải F11), ẩn thanh bên, thanh trên, đầu dự án và tab;
    // &full=1 trên địa chỉ để tải lại vẫn giữ. openView tắt nó (đổi tab, quay về Documents).
    pageFull: false,
    setFull(on) {
        this.pageFull = on;
        const u = new URL(location.href);
        on ? u.searchParams.set('full', '1') : u.searchParams.delete('full');
        history.replaceState(null, '', u.search || location.pathname);
    },
    // Back from a page to the Documents list.
    closePage() {
        this.openView(this.activeId);
    },
    async newPage() {
        this.menu = null;
        const p = await window.taskSync.createPage(this.scope);
        if (!p) return;
        this.openPage(p);
        this.focusIn('[data-page-title]');
    },
    // ---- Đợt 23, menu "..." của Page như Asana (đầu page và thẻ Documents)
    pageDlg: null, // { kind: 'attach' | 'dup', p, q, title, content }
    openPageDlg(kind, p) {
        this.pageDlg = { kind, p, q: '', title: 'Duplicate of ' + (p.title || 'untitled page'), content: true };
        this.focusIn(kind === 'dup' ? '[data-dup-title]' : '[data-attach-q]');
    },
    // Việc gắn được (như Attach a page ở panel việc): Page dự án vào việc của chính dự án; Page cá nhân vào việc bất kỳ
    attachCandidates(p, q) {
        const s = (q || '').trim().toLowerCase();
        const on = this.attachedTo(p).map((x) => x.t.id);
        return this.st.items
            .filter((t) => !t.parent && (p.scope === 'my' || t.project === p.scope) && !on.includes(t.id) && t.title.toLowerCase().includes(s))
            .slice(0, 8);
    },
    attachedTo(p) {
        const url = `/pages/${p.id}/view`;
        return this.st.items.flatMap((t) => (t.files || []).filter((a) => a.url === url).map((a) => ({ t, a })));
    },
    detachPage(x) {
        this.$dispatch('app-toast', { text: 'Page detached from “' + x.t.title + '”', undo: this.st.detach(x.t, x.a) });
    },
    // 2026-11-21: Copy link của tệp/link ở Documents: link là địa chỉ của nó, tệp là đường dẫn tải (cần đăng nhập, có quyền xem)
    copyFileLink(x) {
        navigator.clipboard?.writeText(new URL(x.a.url, location.origin).href).then(
            () => this.$dispatch('app-toast', 'Link copied'),
            () => this.$dispatch('app-toast', 'Could not copy the link'),
        );
    },
    copyPageLink(p) {
        navigator.clipboard?.writeText(location.origin + `/pages/${p.id}/view`).then(
            () => this.$dispatch('app-toast', 'Link copied'),
            () => this.$dispatch('app-toast', 'Could not copy the link'),
        );
    },
    async duplicatePage() {
        const d = this.pageDlg;
        const title = d.title.trim();
        if (!title) return this.$dispatch('app-toast', 'Give the page a name');
        this.pageDlg = null;
        const src = d.p;
        const c = await window.taskSync.duplicatePage(src, title, d.content);
        if (!c) return;
        this.openPage(c);
        this.$dispatch('app-toast', '“' + title + '” created');
    },
    // 2026-11-21, Move to… của page: My files (chỉ page mình tạo) hoặc dự án mình là Biên tập trở lên, chưa lưu trữ. Tab ghim ở
    // đây gỡ như khi xóa page; Undo (lô ở máy chủ) đưa page về và ghim lại tab.
    pageMoveTargets(p) {
        return this.targetsFrom(p.scope, p.createdBy === this.st.me);
    },
    async movePage(p, to) {
        const from = p.scope, cat = p.category;
        const oldViews = [...this.views], oldDef = this.def, oldActive = this.activeId, oldPage = this.pageId;
        const pinned = oldViews.some((v) => v.type === 'page' && v.config.page === p.id);
        const batch = await window.taskSync.movePage(p, to, this.scope);
        if (!batch) return;
        const onTab = oldViews.find((v) => v.id === oldActive && v.type === 'page' && v.config.page === p.id);
        if (onTab) this.openView((this.views.find((v) => v.type === 'documents') || {}).id || this.def); // đang ở tab ghim của page: về Documents
        else if (this.pageId === p.id && this.mode !== 'my') this.closePage(); // My tasks vẫn liệt kê page dự án mình tạo
        const name = to === 'my' ? 'My files' : this.st.pname(String(to));
        // toastOf, không $dispatch: sau await thẻ/dòng/tab của page đã gỡ khỏi trang nên sự kiện không lan tới toast
        toastOf({
            text: '“' + (p.title || 'Untitled page') + '” moved to ' + name,
            undo: async () => {
                await window.taskSync.undoBatch(batch); // máy chủ đưa page về, liên kết Add page trở lại; rồi tải lại dữ liệu
                Object.assign(p, { scope: from, category: cat });
                if (pinned) {
                    await window.taskSync.refreshTabs(this.scope);
                    this.views = oldViews; // tab ghim gửi lại như thêm tab (tab không ghi nhật ký nên lô không có)
                    this.def = oldDef;
                }
                this.openView(oldActive);
                if (oldPage) this.pageId = oldPage;
            },
            done: 'Moved back',
        });
    },
    // Deleting a page also unpins it from the tabs (máy chủ tự xóa tab ghim nên refreshTabs để không bị 409).
    deletePage(p) {
        const n = this.st.pageFiles(p).length;
        const oldViews = [...this.views], oldDef = this.def, oldActive = this.activeId, oldPage = this.pageId;
        const pinned = this.views.filter((v) => v.type === 'page' && v.config.page === p.id).map((v) => v.id);
        if (pinned.includes(this.activeId)) this.openView((this.views.find((v) => v.type === 'documents') || {}).id || this.def);
        else if (this.pageId === p.id) this.closePage();
        const undo = this.st.removePage(p);
        if (pinned.length) undo.done?.then(() => window.taskSync?.refreshTabs(this.scope, false), () => {});
        toastOf({
            text: '“' + (p.title || 'Untitled page') + '” deleted' + (n ? ' with its ' + n + (n === 1 ? ' file' : ' files') : ''),
            undo: async () => {
                await undo();
                if (pinned.length) {
                    await window.taskSync?.refreshTabs(this.scope, false);
                    this.views = oldViews;
                    this.def = oldDef;
                }
                if (pinned.includes(oldActive) || oldPage === p.id) {
                    this.openView(oldActive);
                    if (oldPage) this.pageId = oldPage;
                }
            },
        });
    },

    // ---- 2026-12-05: chọn nhiều tài liệu ở Documents (List & Cards) bằng Ctrl/Cmd+Click và Shift+Click (đồng bộ với Task)
    get docVisibleOrder() {
        if (this.type !== 'documents' || this.page) return [];
        const shut = (k) => this.collapsed.includes(k);
        const out = [];
        for (const g of this.fileGroups) {
            if (g.label && shut('d:' + g.key)) continue;
            for (const s of g.subs || [g]) {
                if (g.subs && shut('d:' + g.key + '/' + s.key)) continue;
                out.push(...s.items);
            }
        }
        return out;
    },
    get docSelItems() {
        if (!this.docSel.length || this.type !== 'documents' || this.page) return [];
        const byKey = new Map(this.fileItems.map((x) => [x.key, x]));
        return this.docSel.map((k) => byKey.get(k)).filter(Boolean);
    },
    docPickToggle(x) {
        this.docSel = this.docSel.includes(x.key) ? this.docSel.filter((k) => k !== x.key) : [...this.docSel, x.key];
        this.docSelAt = x.key;
    },
    docPickRange(x) {
        const list = this.docVisibleOrder;
        const [a, b] = [list.findIndex((i) => i.key === this.docSelAt), list.findIndex((i) => i.key === x.key)];
        if (a < 0 || b < 0) return this.docPickToggle(x);
        this.docSel = [...new Set([...this.docSel, ...list.slice(Math.min(a, b), Math.max(a, b) + 1).map((i) => i.key)])];
    },
    // Giống modClick của Task: giữ Ctrl/Cmd hoặc Shift rồi bấm ở bất kỳ đâu trên hàng/thẻ (trừ ô đang gõ) thì chọn
    docModClick(e, x) {
        if (!(e.ctrlKey || e.metaKey || e.shiftKey) || e.target.closest('input, textarea, select, [contenteditable]')) return;
        e.stopPropagation();
        e.preventDefault();
        if (e.ctrlKey || e.metaKey) return this.docPickToggle(x);
        this.docPickRange(x);
    },
    // Chuột phải lên hàng/thẻ Documents: mục thuộc nhóm đang chọn (>= 2) thì giữ nhóm mở menu nhóm; ngược lại mở menu 1 mục
    docMenuAt(e, x) {
        if (e.target.closest('input, textarea, [contenteditable]')) return;
        e.preventDefault();
        const multi = this.docSel.includes(x.key) && this.docSel.length > 1;
        if (!this.docSel.includes(x.key)) {
            this.docSel = [];
            this.docSelAt = null;
        }
        const mx = Math.max(8, Math.min(e.clientX, innerWidth - 232));
        const my = Math.max(8, Math.min(e.clientY, innerHeight - 330));
        this.docMenu = { multi, item: x, x: mx, y: my, toLeft: mx > innerWidth - 460, mv: false, sure: false };
    },
    fitDocMenu(el) {
        if (!this.docMenu || !el) return;
        const r = el.getBoundingClientRect();
        const nx = Math.max(8, Math.min(this.docMenu.x, innerWidth - r.width - 8));
        const ny = Math.max(8, Math.min(this.docMenu.y, innerHeight - r.height - 8));
        if (nx !== this.docMenu.x) this.docMenu.x = nx;
        if (ny !== this.docMenu.y) this.docMenu.y = ny;
        this.docMenu.toLeft = nx + r.width + 232 > innerWidth;
    },
    // Thao tác đơn trên thanh nổi khi chọn đúng 1 mục: tệp/link hiện thẳng nút Rename; Page mở menu ⋯ (Attach to, Duplicate, Pin/Go to tab)
    get docSingle() {
        return this.docSelItems.length === 1 ? this.docSelItems[0] : null;
    },
    get docCanRename() {
        const x = this.docSingle;
        return !!(x && !x.page && x.src !== 'page' && this.st.canDoc(x.project));
    },
    get docHasMore() {
        const x = this.docSingle;
        return !!(x?.page && (this.st.canDoc(x.project) || this.pinnedTab(x.page)));
    },
    // Kéo thả đổi nhóm Category (khi đang Group hoặc Subgroup theo Category; kéo 1 mục trong nhóm đang chọn thì đi cả nhóm)
    get docCatGrouped() {
        return this.groupKey === 'category' || this.subKey === 'category';
    },
    canDragDoc(x) {
        return this.tabData.docCatGrouped && this.st.canDoc(x.project) && this.renaming !== x.key;
    },
    get docDragItems() {
        if (this.docDrag === null) return [];
        if (this.docSel.includes(this.docDrag)) return this.docEditable;
        const hit = this.fileItems.find((x) => x.key === this.docDrag);
        return hit && this.st.canDoc(hit.project) ? [hit] : [];
    },
    async dropDocCat(catKey) {
        const items = this.docDragItems;
        this.docDrag = this.docOver = null;
        if (!items.length) return;
        const todo = items.filter((x) => this.catName(x) !== catKey);
        if (!todo.length) return;
        const prev = todo.map((x) => [x, x.a.category || '']);
        const idsByScope = new Map();
        for (const x of todo) {
            if (!catKey) {
                this.setCat(x, '');
                continue;
            }
            if (!idsByScope.has(x.project)) {
                const list = this.st.docCats(x.project);
                const hit = list.find((o) => o.name.toLowerCase() === catKey.toLowerCase());
                if (hit) {
                    idsByScope.set(x.project, hit.id);
                } else {
                    const r = await window.taskSync.addDocCategory(x.project || 'my', catKey, autoInk(list.length));
                    if (!r) continue;
                    if (x.project) this.st.project(x.project).docCategories = r.options;
                    else this.st.docCategories = r.options;
                    idsByScope.set(x.project, r.id);
                }
            }
            const id = idsByScope.get(x.project);
            if (id) this.setCat(x, id);
        }
        const n = todo.length;
        const label = n === 1 ? '“' + todo[0].name + '”' : `${n} items`;
        toastOf({
            text: catKey ? `${label} moved to ${catKey}` : `Category cleared on ${label}`,
            undo: () => prev.forEach(([x, old]) => this.setCat(x, old)),
            done: 'Category restored',
        });
    },
    get docEditable() {
        return this.docSelItems.filter((x) => this.st.canDoc(x.project));
    },
    // Category chỉ chọn option khi mọi mục sửa được thuộc cùng một nơi chứa (My files '' hoặc một dự án)
    get bulkDocCatScope() {
        const scopes = [...new Set(this.docEditable.map((x) => x.project))];
        return scopes.length === 1 ? scopes[0] : null;
    },
    bulkDocSetCat(id) {
        const list = this.docEditable;
        if (!list.length) return;
        const prev = list.map((x) => [x, x.a.category || '']);
        list.forEach((x) => this.setCat(x, id));
        const skipped = this.docSelItems.length - list.length;
        const opt = id && this.bulkDocCatScope !== null ? this.st.docCats(this.bulkDocCatScope).find((o) => o.id === id) : null;
        const n = list.length;
        const label = n === 1 ? '1 item' : `${n} items`;
        toastOf({
            text: (opt ? `${label} set to “${opt.name}”` : `Category cleared on ${label}`) + (skipped ? ` (${skipped} read-only skipped)` : ''),
            undo: () => prev.forEach(([x, old]) => this.setCat(x, old)),
            done: 'Category restored',
        });
    },
    async bulkDocAddCat(name) {
        const scope = this.bulkDocCatScope;
        if (scope === null) return;
        const list = this.st.docCats(scope);
        const hit = list.find((o) => o.name.toLowerCase() === name.toLowerCase());
        if (hit) return this.bulkDocSetCat(hit.id);
        const r = await window.taskSync.addDocCategory(scope || 'my', name, autoInk(list.length));
        if (!r) return;
        if (scope) this.st.project(scope).docCategories = r.options;
        else this.st.docCategories = r.options;
        this.bulkDocSetCat(r.id);
    },
    docTargetsOf(x) {
        if (!this.st.canDoc(x.project)) return [];
        return x.page ? this.pageMoveTargets(x.page) : this.moveTargets(x);
    },
    get bulkDocMoveTargets() {
        const seen = new Map();
        for (const x of this.docSelItems) {
            for (const t of this.docTargetsOf(x)) if (!seen.has(t.to)) seen.set(t.to, t);
        }
        return [...seen.values()];
    },
    async bulkDocMove(to) {
        const all = this.docSelItems;
        const toMove = all.filter((x) => this.docTargetsOf(x).some((t) => t.to === to));
        if (!toMove.length) return;
        const skipped = all.length - toMove.length;
        const oldViews = [...this.views], oldDef = this.def;
        const movedPages = [];
        const movedFiles = [];
        for (const x of toMove) {
            if (x.page) {
                const p = x.page, from = p.scope, cat = p.category;
                const pinned = oldViews.some((v) => v.type === 'page' && v.config.page === p.id);
                const batch = await window.taskSync.movePage(p, to, this.scope, false);
                if (batch) movedPages.push({ p, from, cat, batch, pinned });
            } else {
                const from = this.fileHome(x), cat = x.a.category;
                if (await window.taskSync.moveFile(x.a, from, to, false)) movedFiles.push({ a: x.a, from, cat });
            }
        }
        if (movedPages.length) await window.taskSync.refreshTabs(this.scope, false);
        const moved = movedPages.length + movedFiles.length;
        if (!moved) return;
        this.docSel = [];
        this.docSelAt = null;
        const name = to === 'my' ? 'My files' : this.st.pname(String(to));
        const hadPinned = movedPages.some((m) => m.pinned);
        const lead = moved === 1 && !skipped
            ? '“' + (movedPages[0] ? movedPages[0].p.title || 'Untitled page' : movedFiles[0].a.name) + '”'
            : `${moved} ${moved === 1 ? 'item' : 'items'}`;
        toastOf({
            text: `${lead} moved to ${name}` + (skipped ? ` (${skipped} skipped)` : ''),
            undo: async () => {
                // Chuyển tệp về trước khi undoBatch gọi reload() để tránh lệch tham chiếu object
                for (const m of movedFiles) {
                    if (await window.taskSync.moveFile(m.a, to, m.from, false) && m.cat) {
                        m.a.category = m.cat;
                        await window.taskSync.setDocCategory('attachments', m.a.id, m.cat);
                    }
                }
                if (movedPages.length) {
                    await window.taskSync.undoBatch(...movedPages.map((m) => m.batch));
                    movedPages.forEach((m) => Object.assign(m.p, { scope: m.from, category: m.cat }));
                    if (hadPinned) {
                        await window.taskSync.refreshTabs(this.scope, false);
                        this.views = oldViews;
                        this.def = oldDef;
                    }
                }
            },
            done: 'Moved back',
        });
    },
    get docDeletable() {
        return this.docSelItems.filter((x) => this.st.canDoc(x.project) && (x.page || x.src !== 'page'));
    },
    get docDeletablePages() {
        return this.docDeletable.filter((x) => x.page);
    },
    get docDeletePrompt() {
        const items = this.docDeletable;
        const pages = this.docDeletablePages;
        const filesInPages = pages.reduce((n, x) => n + this.st.pageFiles(x.page).length, 0);
        const pinned = pages.filter((x) => this.pinnedTab(x.page)).length;
        if (items.length === 1 && pages.length === 1) {
            return 'Delete this page' + ({ 0: '?', 1: ' and the file in it?' }[filesInPages] || ` and the ${filesInPages} files in it?`) + (pinned ? ' Its tab goes too.' : '');
        }
        const parts = [pages.length === 1 ? '1 page' : `${pages.length} pages`];
        if (filesInPages) parts.push(filesInPages === 1 ? '1 file in it' : `${filesInPages} files in them`);
        const extra = items.length > pages.length ? ` (including ${parts.join(' and ')})` : filesInPages ? ` and ${parts[1]}` : '';
        const head = items.length === pages.length ? `Delete ${parts[0]}` : `Delete ${items.length} items`;
        return `${head}${extra}?${pinned ? (pinned === 1 ? ' Its tab goes too.' : ' Their tabs go too.') : ''}`;
    },
    bulkDocDelete() {
        const all = this.docSelItems;
        const items = all.filter((x) => this.st.canDoc(x.project) && (x.page || x.src !== 'page'));
        if (!items.length) return;
        const delKeys = new Set(items.map((x) => x.key));
        const pageIds = new Set(items.filter((x) => x.page).map((x) => x.page.id));
        const skipped = all.filter((x) => !delKeys.has(x.key) && !(x.src === 'page' && !x.page && pageIds.has(x.of?.id))).length;
        const oldViews = [...this.views], oldDef = this.def;
        const pinnedIds = this.views.filter((v) => v.type === 'page' && pageIds.has(v.config.page)).map((v) => v.id);
        const filesInPages = items.filter((x) => x.page).reduce((n, x) => n + this.st.pageFiles(x.page).length, 0);
        const undos = items.map((x) => (x.page ? this.st.removePage(x.page) : this.st.detach(x.of || x.owner || this.st.owner(this.scope), x.a)));
        this.docSel = [];
        this.docSelAt = null;
        if (pinnedIds.length) {
            Promise.allSettled(undos.map((u) => u.done)).then(() => window.taskSync?.refreshTabs(this.scope, false));
        }
        const n = items.length;
        const text = (n === 1 && !skipped
            ? (items[0].page
                ? '“' + (items[0].page.title || 'Untitled page') + '” deleted' + (filesInPages ? ` with its ${filesInPages} ${filesInPages === 1 ? 'file' : 'files'}` : '')
                : '“' + items[0].name + '” removed')
            : `${n} ${n === 1 ? 'item' : 'items'} deleted` + (filesInPages ? ` (and ${filesInPages} ${filesInPages === 1 ? 'file' : 'files'} in pages)` : ''))
            + (skipped ? ` · ${skipped} skipped` : '');
        toastOf({
            text,
            undo: async () => {
                for (const u of [...undos].reverse()) await u();
                if (pinnedIds.length) {
                    await window.taskSync?.refreshTabs(this.scope, false);
                    this.views = oldViews;
                    this.def = oldDef;
                }
            },
            done: n === 1 ? 'Restored' : `${n} items restored`,
        });
    },
    async bulkDocCopyLinks() {
        const items = this.docSelItems;
        if (!items.length) return;
        const links = items.map((x) => (x.page ? location.origin + `/pages/${x.page.id}/view` : new URL(x.a.url, location.origin).href)).join('\n');
        try {
            await navigator.clipboard.writeText(links);
            toastOf(items.length === 1 ? 'Link copied' : `${items.length} links copied`);
        } catch {
            toastOf({ kind: 'error', text: 'Could not copy to the clipboard' });
        }
    },
});
