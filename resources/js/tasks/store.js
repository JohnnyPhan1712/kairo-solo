// Store "tasks": việc, field, tệp, page, bình luận, lịch sử, mốc và phụ thuộc mà mọi màn hình cùng đọc (Đợt 20).
import { fmtMins, fmtSpent, parseMins } from '../planner-days.js';
import { pickDrive } from './drive.js';
import { pad, iso, stamp, clone, flip, MONTHS, WEEKDAYS, DAY, dayNum, dayIso, webUrl, fileKind, FILE_ICONS, isPageLink, isHtml, isTaskOwner, fmtSize, planOf, FIELD_TYPES, fmtNumber, parseNumber, toastOf, autoInk, snapshot, changedOf, undoValues } from './helpers.js';

export default function register(Alpine, cfg) {
    // Chỉ mục O(1) theo id cho st.get(id), tránh quét tuyến tính O(N) toàn bộ reactive items (WS4)
    let byId = new Map();
    let byIdLen = -1;
    let byIdDirty = true;
    const rebuildById = (items) => {
        byId = new Map();
        byIdLen = items.length;
        byIdDirty = false;
        for (let i = 0; i < items.length; i++) byId.set(items[i].id, items[i]);
    };
    // Bản gốc việc cho tiến độ dự án ở My tasks Dashboard (không reactive; baseRev báo khi đặt lại)
    const countEntry = (t) => ({ project: t.project || '', counts: !t.parent && !t.milestone, done: t.status === 'done' });
    let baseCounts = new Map();
    const resetBase = (list) => {
        baseCounts = new Map();
        for (const t of list || []) baseCounts.set(t.id, countEntry(t));
    };
    resetBase(cfg.tasks);

    Alpine.store('tasks', {
        me: cfg.me,
        meId: String(cfg.meId ?? ''),
        now: new Date(cfg.now),
        items: cfg.tasks,
        doneNext: cfg.doneNext ?? null, // P1 (2026-11-19): con trỏ trang việc đã xong kế tiếp, null là đã nạp hết
        doneLoading: false,
        blocks: cfg.blocks || [], // time blocks as placed in Schedule: { task, start, end }
        tz: cfg.tz || '', // the Profile's time zone (the real app); the date picker's "today" follows it
        people: cfg.people || {}, // id -> nhãn người (trang thật); Field access chọn người theo nhãn, gửi id
        projects: cfg.projects,
        fields: cfg.fields || [], // field definitions; a task keeps its values in t.values (field_values, D1)
        library: cfg.library || [], // my saved fields for Add field > Saved fields (2026-11-05)
        pages: cfg.pages || [], // pages (plan 2.8): scope 'my' (mine) or a project code
        messages: cfg.messages || [], // Messages tab of a project: { id, project, by, at, title, body, replies }
        mine: { files: cfg.myFiles || [] }, // files added in Documents of My tasks: they belong to me
        docCategories: cfg.docCategories || [], // Đợt 19: option Category của Documents ở My tasks (dự án: project.docCategories)
        splitPanel: false, // side-by-side detail panel on Schedule and Calendar tabs (2026-11-08)
        seq: 5000,
        baseRev: 0,

        baseCounts() {
            return baseCounts;
        },
        resetBaseCounts(list, extra) {
            resetBase(list);
            if (extra) for (const [t, entry] of extra) if (t && !baseCounts.has(t.id)) baseCounts.set(t.id, entry || countEntry(t));
            this.baseRev++;
        },
        recordBaseCount(t, entry) {
            if (t && !baseCounts.has(t.id)) {
                baseCounts.set(t.id, entry || countEntry(t));
                this.baseRev++;
            }
        },

        get(id) {
            if (byIdDirty || byIdLen !== this.items.length) rebuildById(this.items);
            const hit = byId.get(id);
            if (hit !== undefined && hit.id === id) return hit;
            return this.items.find((t) => t.id === id);
        },
        project(code) {
            return this.projects.find((p) => p.code === code);
        },
        // Đợt 19: option Category của một nơi ('' = My tasks), và ai đặt được Category cho tài liệu của nơi đó
        docCats(code) {
            return code ? (this.project(code) || {}).docCategories || [] : this.docCategories;
        },
        canDoc(code) {
            return !code || this.canEdit(code);
        },
        pname(code) {
            return code ? (this.project(code) || {}).name || code : 'Only me';
        },
        route(code) {
            return (this.project(code) || {}).route || 3;
        },
        // People who can be given a task: the project's members, or only me for a personal task.
        members(code) {
            return (this.project(code) || { members: [this.me] }).members;
        },
        // Commenters and viewers can't be given tasks (decided 2026-10-31, like BR13.14 of Import)
        assignable(code) {
            const readers = (this.project(code) || {}).readers || [];
            return this.members(code).filter((n) => !readers.includes(n));
        },
        initials(name) {
            return (name || '').split(' ').map((p) => p[0]).slice(0, 2).join('');
        },

        // ---- fields. scope 'my' = my personal fields, otherwise a project code.
        field(id) {
            return this.fields.find((f) => f.id === id);
        },
        scopeFields(scope) {
            return this.fields.filter((f) => f.scope === scope);
        },
        sectionField(scope) {
            return this.fields.find((f) => f.scope === scope && f.system === 'section');
        },
        // Story points: the other system field, one per project (a number, how big a task is next to the others). Its
        // column is hidden until a view shows it; the project Dashboard adds the points up per member.
        pointsField(code) {
            return this.fields.find((f) => f.scope === code && f.system === 'points');
        },
        // The blocks of a task's details: My tasks (my section and personal fields, only I see them) when it is mine, and its
        // project (section and fields every member sees; Story points first, not on a milestone).
        taskBlocks(t) {
            const custom = (scope) => this.fields.filter((f) => !f.system && f.scope === scope);
            const mine = t.assignee === this.me;
            const my = { scope: 'my', fields: mine ? custom('my') : [] };
            if (!t.project) return [my];
            const project = { scope: t.project, fields: [...(t.milestone ? [] : [this.pointsField(t.project)].filter(Boolean)), ...custom(t.project)] };
            return mine ? [my, project] : [project];
        },
        option(f, id) {
            return f.options.find((o) => o.id === id);
        },
        // What a People field can hold: the project's members; a personal field: everyone I share a project with
        pickList(f) {
            if (f.type !== 'people') return f.options;
            const names = f.scope === 'my' ? [this.me, ...this.projects.flatMap((p) => p.members)] : this.members(f.scope);
            return Object.entries(this.people).filter(([, name]) => names.includes(name)).map(([id, name]) => ({ id, name, color: 0 })).sort((a, b) => a.name.localeCompare(b.name));
        },
        options(f, ids) {
            if (f.type === 'people') {
                const list = this.pickList(f);
                // Someone who left the project stays in the value
                return (ids || []).filter(Boolean).map((id) => list.find((o) => o.id === id) || { id, name: this.people[id] ? this.people[id] + ' (former member)' : 'Former member', color: 0 });
            }
            return f.options.filter((o) => (ids || []).includes(o.id));
        },
        setValue(t, f, v) {
            if (this.fieldLocked(f)) return; // Đợt 20: máy chủ cũng chặn
            t.values[f.id] = v;
            this.touch(t);
        },
        // A number typed in a cell; text that is not a number keeps the old value. Story points are never below 0
        setNumber(t, f, text) {
            const v = parseNumber(text);
            if (v === null) return;
            this.setValue(t, f, f.system === 'points' && v !== '' ? Math.max(0, v) : v);
        },
        fmtNum: (f, v) => fmtNumber(v, f.format),
        // Đợt 20: Field access. locked = field dự án bị giới hạn mà mình không có quyền (máy chủ tính cho người xem)
        // Đổi được field: tên, option, quyền (không tính giá trị)
        canField(f) {
            return !f.locked && (f.scope === 'my' || this.canEdit(f.scope));
        },
        // Giá trị chỉ xem: field bị giới hạn, hoặc mình không sửa được dự án (Commenter, Viewer, dự án đã lưu trữ)
        fieldLocked(f) {
            return !this.canField(f);
        },
        lockHint(f) {
            if (f.scope && !f.locked) return 'You can’t edit this project';
            return f.access === 'owner' ? 'Only the project owner can edit ' + f.name : 'Only the project owner and the people they chose can edit ' + f.name;
        },
        // Đợt 20 bổ sung: Field access của cột có sẵn (assignee, due) của dự án; máy chủ chặn, đây chỉ để báo sớm
        colRule(code, key) {
            return ((this.project(code) || {}).columns || {})[key] || null;
        },
        colLocked(code, key) {
            return !!code && (!this.canEdit(code) || !!(this.colRule(code, key) || {}).locked);
        },
        colHint(code, key) {
            if (!this.canEdit(code)) return 'You can’t edit this project';
            return this.lockHint({ access: (this.colRule(code, key) || {}).access, name: { due: 'the dates', assignee: 'the assignee', estimate: 'the estimate' }[key] });
        },
        // G4, C2: ai sửa được việc thì đặt được Estimate, trừ khi cột bị khóa; cả milestone (như Asana)
        canEstimate(t) {
            return this.canRestore(t) && !this.colLocked(t.project, 'estimate');
        },
        // BR07.01: việc của dự án bật Time tracking, hoặc việc mình phụ trách khi bật Time tracking của My tasks (như Asana; khớp
        // Task::tracksTimeFor) có Actual time; ghi giờ khi sửa được việc
        timed(t) {
            const myOn = Alpine.store('prefs')?.timeTracking ?? window.kairoPrefs?.timeTracking;
            return !!(this.project(t.project) || {}).timeTracking || (!!myOn && t.assignee === this.me);
        },
        canLog(t) {
            return this.timed(t) && this.canRestore(t);
        },
        isOwner(code) {
            return (this.project(code) || {}).role === 'owner' && this.canEdit(code);
        },
        toggleValue(t, f, id) {
            this.setValue(t, f, flip(t.values[f.id] || [], id));
        },
        // A task always sits in a section: in My tasks when it is mine, and in its project (D2). A missing or deleted
        // section falls back to the first one.
        fillSections(t) {
            for (const scope of [t.assignee === this.me && 'my', t.project].filter(Boolean)) {
                const f = this.sectionField(scope);
                if (f && !f.options.some((o) => o.id === t.values[f.id])) t.values[f.id] = (f.options[0] || {}).id || '';
            }
        },
        // Same rule as FieldPolicy::manage. Section options are managed as sections.
        canAddOption(f) {
            return !f.system && this.canField(f);
        },
        // Enter in a field's dropdown: picks the option of that name, or creates it (POST /fields/{field}/options) and picks it.
        addOptionTo(t, f, name) {
            let o = f.options.find((x) => x.name.toLowerCase() === name.toLowerCase());
            if (!o) {
                o = { id: 'o' + Math.random().toString(36).slice(2, 7), name, color: autoInk(f.options.length) };
                window.taskSync.options(f, [...f.options, o]);
            }
            this.setValue(t, f, f.type === 'multi_select' ? [...new Set([...(t.values[f.id] || []), o.id])] : o.id);
        },
        addField(scope, def) {
            this.fields.push({ id: 'f' + ++this.seq, scope, lib: def.lib || '', name: def.name, type: def.type, options: clone(def.options || []), format: def.format ? { ...def.format } : null });
            const f = this.fields[this.fields.length - 1]; // the reactive one, which taskSync gives the real id
            window.taskSync.createField(f);
            return f;
        },
        // UC04.04 1b: the server clears the field on every task itself, so the tasks send nothing
        deleteField(f) {
            this.fields = this.fields.filter((x) => x.id !== f.id);
            window.taskSync.deleteField(f, () => this.valued().forEach((t) => delete t.values[f.id]));
        },
        // Everything that holds field values: tasks only (documents have no custom fields, Đợt 6).
        valued() {
            return this.items;
        },

        // ---- attachments (plan 2.7). A task, a page, a project or me (owner(scope)) keeps its own in owner.files:
        // { id, kind: file | link, name, url, size, by, at }.
        owner(scope) {
            return scope === 'my' ? this.mine : this.project(scope);
        },
        fileKind,
        fileIcon(a) {
            if (a.kind === 'link' && isPageLink(a.url)) return 'file-text';
            // 2026-11-29: một logo Drive chung cho link Drive, Docs (chọn bằng Picker hoặc dán tay)
            if (a.kind === 'link' && /^https:\/\/(drive|docs)\.google\.com\//.test(a.url || '')) return 'google-drive';
            return FILE_ICONS[fileKind(a)];
        },
        fmtSize,
        host(url) {
            return isPageLink(url) ? 'Page' : new URL(url, location.href).hostname;
        },
        // Đợt 14: gắn một Page thành liên kết (tệp đính kèm của việc, hoặc Documents của dự án); Page vẫn thuộc chủ cũ,
        // gắn là chia sẻ: ai xem được nơi gắn thì đọc được Page
        attachPage(owner, p) {
            const url = `/pages/${p.id}/view`; // máy chủ đưa người sửa được về chỗ soạn, người khác xem bản chỉ đọc
            const a = this.attach(owner, { kind: 'link', name: p.title || 'Untitled page', url });
            window.taskSync?.attachPage(owner, a, p.id);
            this.toast('“' + a.name + '” attached');
            return a;
        },
        attach(owner, a) {
            owner.files.push({ id: 'a' + ++this.seq, size: 0, by: this.me, at: stamp(this.now), ...a });
            if ('updatedAt' in owner) this.touch(owner);
            return owner.files[owner.files.length - 1];
        },
        // inline (Đợt 23): ảnh chèn vào văn bản không thành tệp đính kèm
        upload(owner, files, where = 'task', inline = false) {
            return window.taskSync.upload(owner, files, where, inline);
        },
        // null when the address is not a web address. Without a title the link shows its address.
        addLink(owner, url, name) {
            const href = webUrl(url);
            if (!href) return null;
            const a = this.attach(owner, { kind: 'link', name: (name || '').trim() || href, url: href });
            window.taskSync?.addLink(owner, a);
            return a;
        },
        // 2026-11-29: chọn tệp Drive (nhiều tệp một lần), lưu mỗi tệp thành link; xin quyền xong quay về đúng việc đang mở
        async pickDrive(owner) {
            const back = new URL(location.href);
            if (isTaskOwner(owner)) back.searchParams.set('task', owner.id);
            try {
                const docs = (await pickDrive(back.pathname + back.search)).filter((d) => this.addLink(owner, d.url, d.name));
                if (docs.length) this.toast(docs.length === 1 ? '“' + docs[0].name + '” attached' : docs.length + ' files attached');
            } catch (e) {
                toastOf({ kind: 'error', text: e.message });
            }
        },
        detach(owner, a) {
            const at = owner.files.indexOf(a);
            owner.files = owner.files.filter((x) => x.id !== a.id);
            if ('updatedAt' in owner) this.touch(owner);
            const back = () => owner.files.splice(at, 0, a);
            return window.taskSync.remove(a, back, isTaskOwner(owner) ? `/tasks/${owner.id}/attachments/${a.id}` : `/attachments/${a.id}`);
        },

        // ---- pages (plan 2.8). A page has the custom fields of its scope (D11), with values in p.values like a task;
        // they are set in the Documents list, not inside the page.
        // The page's files that its text still shows: an image deleted from the text leaves Documents too (and comes
        // back with Undo).
        pageFiles(p) {
            if (!p.loaded) return p.files; // P1: chưa tải nội dung thì chưa biết ảnh nào còn trong văn bản
            const text = JSON.stringify(p.content);
            return p.files.filter((a) => text.includes(a.url));
        },
        editorsOf(p) {
            return p.editors || [];
        },
        // Its images and files go with it (they are attachments of the page).
        removePage(p, backExtra) {
            const at = this.pages.indexOf(p);
            this.pages = this.pages.filter((x) => x.id !== p.id);
            const back = () => {
                this.pages.splice(at, 0, p);
                backExtra?.();
            };
            return window.taskSync.remove(p, back, `/pages/${p.id}`);
        },

        // ---- comments and messages. A comment is { id, by, at, body, mentions, edited } in a task's t.comments or a
        // message's m.replies; only project tasks have them. The owner, editors and commenters write; viewers only read.
        // Keep Tab inside a dialog (aria-modal): wrap from the last focusable to the first and back.
        trapTab(e, root) {
            const f = [...root.querySelectorAll('a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])')].filter((el) => !el.disabled && el.offsetParent !== null);
            if (!f.length) return;
            const first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        },
        canEdit(code) {
            const p = this.project(code);
            return !!p && ['owner', 'editor'].includes(p.role) && !p.archived; // an archived project is read-only (BR03.04)
        },
        // BR09.01: Commenter cũng bình luận, trả lời message (không sửa gì khác)
        canComment(code) {
            const p = this.project(code);
            return this.canEdit(code) || (p?.role === 'commenter' && !p.archived);
        },
        // Đợt 24: bình luận soạn bằng editor là HTML (bắt đầu bằng thẻ khối), bình luận cũ là chữ thường
        isHtmlBody: isHtml, // 2026-11-22: dùng chung với editor (bình luận mở đầu bằng khối công thức là <div>)
        mentionsIn(body, code) {
            return this.members(code).filter((n) => body.includes('@' + n));
        },
        // The text cut into plain runs, @mentions of members and web links, so the template can draw each one.
        textParts(body, code) {
            const names = this.members(code).map((n) => n.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
            const re = new RegExp(`(https?:\\/\\/[^\\s]*[^\\s.,;:!?)]${names.length ? '|@(?:' + names.join('|') + ')' : ''})`);
            return body.split(re).filter(Boolean).map((text) => (text[0] === '@' && this.members(code).includes(text.slice(1)) ? { text, at: true } : /^https?:/.test(text) && webUrl(text) ? { text, href: webUrl(text) } : { text }));
        },
        // Members to offer while the text ends in "@" plus the start of a name.
        mentionPicks(text, code) {
            const m = /(?:^|\s)@([^@\n]{0,20})$/.exec(text);
            return m ? this.members(code).filter((n) => n !== this.me && n.toLowerCase().startsWith(m[1].toLowerCase())) : [];
        },
        fieldIcon(f) {
            return FIELD_TYPES[f.type]?.icon || 'type';
        },
        pickMention(text, name) {
            return text.replace(/@([^@\n]{0,20})$/, '@' + name + ' ');
        },
        // Saved to url (POST), PATCH /comments/{id} and DELETE /comments/{id} (window.taskSync).
        // extra (Đợt 24): thread, quote của bình luận gắn chữ trên page
        addComment(list, body, code, url, extra = {}) {
            const text = body.trim();
            if (text) list.push({ id: 'c' + ++this.seq, by: this.me, at: stamp(this.now), body: text, mentions: this.mentionsIn(text, code), ...extra });
            if (text && url) window.taskSync.addComment(list, list[list.length - 1], url);
            return !!text;
        },
        editComment(c, body, code) {
            const text = body.trim();
            if (text && text !== c.body) {
                Object.assign(c, { body: text, mentions: this.mentionsIn(text, code), edited: true });
                window.taskSync?.editComment(c);
            }
            return !!text;
        },
        removeComment(list, c) {
            const at = list.indexOf(c);
            list.splice(at, 1);
            const back = () => list.splice(at, 0, c);
            return window.taskSync.remove(c, back, `/comments/${c.id}`);
        },

        // ---- History (UC15.02): a task's audit_logs, newest first: { id, by, at, action, key, old, new }. action is created,
        // updated, completed, reopened or restored; key is title, description, start, due, assignee or a field id.
        history: cfg.history || {},
        histOf(t) {
            return this.history[t.id] || []; // filled from GET /tasks/{task}/history
        },
        // All activity (like Asana's): the changes and, on a project task, its comments, in time order. Rows are
        // history rows or { id, at, comment }.
        activity(t, comments, newest) {
            const rows = [...this.histOf(t), ...(comments ? t.comments.map((c) => ({ id: 'c' + c.id, at: c.at, comment: c })) : [])];
            rows.sort((a, b) => new Date(b.at) - new Date(a.at));
            return newest ? rows : rows.reverse();
        },
        histLabel(key) {
            return { title: 'Title', description: 'Description', start: 'Start date', due: 'Due date', assignee: 'Assignee', project: 'Project', parent: 'Parent task', milestone: 'Milestone', estimate: 'Estimated time' }[key] || (this.field(key) || {}).name || 'A field';
        },
        histValue(key, v) {
            if (v === '' || v == null || (Array.isArray(v) && !v.length)) return { start: 'No start date', due: 'No due date', assignee: 'Unassigned', estimate: 'No estimate', parent: 'No parent task' }[key] || 'Empty';
            if (key === 'start' || key === 'due') return this.fmtDue(v);
            if (key === 'estimate') return fmtMins(+v);
            if (key === 'project') return this.pname(v);
            if (key === 'milestone') return v ? 'Milestone' : 'Task';
            // Đợt 14: mô tả là HTML của editor, History chỉ hiện chữ (DOMParser không chạy script)
            if (key === 'description' && /^\s*</.test(v)) return new DOMParser().parseFromString(v, 'text/html').body.textContent || 'Empty';
            const f = this.field(key);
            if (f && (f.type === 'people' || f.options?.length)) return this.options(f, [].concat(v)).map((o) => o.name).join(', ') || 'A deleted option';
            return f?.type === 'number' ? fmtNumber(v, f.format) : String(v);
        },
        // Export CSV (UC13.11, BR13.13): UTF-8 with a BOM so Excel reads the accents; a cell that starts like a formula gets a
        // leading apostrophe. rows: arrays of cells, the first one the column names. Returns the file name.
        csv(place, rows) {
            const esc = (v) => {
                let s = v == null ? '' : String(v);
                if (/^[=+\-@]/.test(s)) s = "'" + s;
                return /[",\n\r]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s;
            };
            const name = `${place.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')}-${iso(this.now)}.csv`;
            const blob = new Blob(['\uFEFF' + rows.map((r) => r.map(esc).join(',')).join('\r\n')], { type: 'text/csv;charset=utf-8' });
            const a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(blob), download: name });
            a.click();
            setTimeout(() => URL.revokeObjectURL(a.href), 1000);
            return name;
        },
        histNow(t, key) {
            return key in t ? t[key] : t.values[key];
        },
        // The newest change of the same field when it came after this row: restoring then overwrites it (UC15.02 3a).
        histLater(t, row) {
            const last = this.histOf(t).find((r) => r.key === row.key);
            return last === row ? null : last;
        },
        // Why the old value can no longer be set (UC15.02 4a), or ''.
        histInvalid(t, row) {
            const v = row.old;
            if (row.key === 'assignee' && v && !this.members(t.project).includes(v)) return `${v} is no longer a member of this project.`;
            const f = this.field(row.key);
            if (f?.type === 'people') return [].concat(v || []).some((id) => !this.pickList(f).some((o) => o.id === id)) ? 'Someone in it is no longer a member.' : '';
            if (f && f.options && f.options.length && [].concat(v).some((id) => id && !this.option(f, id))) return 'That option was deleted from the field.';
            return '';
        },
        // A task in Trash shows its History but changes nothing until it is restored (UC15.04).
        canRestore(t) {
            return !t.deleted && (!t.project || this.canEdit(t.project));
        },
        // Sets the old value back and logs it as a new row; no row is ever removed (BR15.04).
        restore(t, row) {
            return window.taskSync.restore(t, row); // POST /audit-logs/{log}/restore (a promise)
        },
        addMessage(code, title, body) {
            const [t, text] = [title.trim(), body.trim()];
            if (!t || !text) return null;
            this.messages.unshift({ id: 'm' + ++this.seq, project: code, by: this.me, at: stamp(this.now), title: t, body: text, mentions: this.mentionsIn(text, code), replies: [] });
            window.taskSync?.addMessage(this.messages, this.messages[0]); // the real app: POST /projects/{project}/messages
            return this.messages[0];
        },
        // A project's messages, the one with the latest post (the message or a reply) first, like Asana's.
        projectMessages(code) {
            const last = (m) => (m.replies.length ? m.replies[m.replies.length - 1].at : m.at);
            return this.messages.filter((m) => m.project === code).sort((a, b) => last(b).localeCompare(last(a)));
        },
        // Its replies go with it. Returns the Undo (the real app: DELETE /messages/{id}, then POST /undo/{batch}).
        removeMessage(m) {
            const at = this.messages.indexOf(m);
            this.messages.splice(at, 1);
            const back = () => this.messages.splice(at, 0, m);
            return window.taskSync.remove(m, back, `/messages/${m.id}`);
        },

        // due is '' | 'YYYY-MM-DD' | 'YYYY-MM-DDTHH:MM'; a date without a time counts until the end of that day.
        dueDate(due) {
            return due ? new Date(due.length > 10 ? due : due + 'T23:59') : null;
        },
        fmtDue(due) {
            if (!due) return '';
            const [d, time] = due.split('T');
            const [y, m, day] = d.split('-').map(Number);
            return `${MONTHS[m - 1].slice(0, 3)} ${day}${y === this.now.getFullYear() ? '' : ' ' + y}${time ? ', ' + time : ''}`;
        },
        isOverdue(t) {
            const d = this.dueDate(t.due);
            return !!d && t.status !== 'done' && d < this.now;
        },
        // BR06.01: the last day a task can be planned on (before its due date; a 00:00 due date means the day before)
        // Task visibility (Asana): a subtask follows its parent; a personal task only its assignee sees; a project task its members.
        visibility(t) {
            return t.parent ? 'See parent' : t.project ? 'Project members' : 'Only me';
        },
        maxPlanDay(t) {
            const d = t && this.dueDate(t.due);
            if (!d || d <= this.now) return '';
            return t.due.endsWith('T00:00') ? dayIso(dayNum(t.due.slice(0, 10)) - 1) : t.due.slice(0, 10);
        },
        // The days a task covers, as 'YYYY-MM-DD': from its start date (or its due date) to its due date; null without a due date.
        span(t) {
            if (!t.due) return null;
            const to = t.due.slice(0, 10);
            return { from: (t.start ? t.start.slice(0, 10) : '') || to, to };
        },
        fmtMins,
        fmtSpent,
        // Estimate ở panel (el: ô nhập hoặc { value } của nút chọn nhanh): gõ 45m, 1h 30m hoặc 90; để trống là bỏ; ngoài 5 phút đến 24 giờ thì trả lại giá trị cũ
        setEstimate(t, el) {
            if (this.colLocked(t.project, 'estimate')) return toastOf({ kind: 'error', text: this.colHint(t.project, 'estimate') });
            const m = parseMins(el.value);
            if (m !== null && !(m >= 5 && m <= 1440)) {
                el.value = fmtMins(t.estimate);
                return toastOf({ kind: 'error', text: 'Type an estimate between 5m and 24h, for example 45m or 1h 30m' });
            }
            el.value = fmtMins(m);
            if (m === (t.estimate ?? null)) return;
            t.estimate = m;
            this.touch(t);
        },
        // Như Asana: hôm qua, hôm nay, ngày mai ghi bằng chữ (theo "hôm nay" của store), ngày khác như fmtDue
        relDue(due) {
            if (!due) return '';
            const k = dayNum(due.slice(0, 10)) - dayNum(iso(this.now));
            const word = { '-1': 'Yesterday', 0: 'Today', 1: 'Tomorrow' }[k];
            return word ? word + (due.length > 10 ? ', ' + due.slice(11) : '') : this.fmtDue(due);
        },
        // Màu hạn như Asana: quá hạn đỏ, hôm nay và ngày mai xanh lá, còn lại xám
        dueTone(t) {
            if (this.isOverdue(t)) return 'text-danger';
            const k = t.due && t.status !== 'done' ? dayNum(t.due.slice(0, 10)) - dayNum(iso(this.now)) : null;
            return k === 0 || k === 1 ? 'text-ok' : 'text-fg-2';
        },
        // "Oct 19, 09:00 → 24, 17:00", "Oct 30 → Nov 2", or the due date alone when there is no start date.
        fmtSpan(t) {
            if (!t.start || !t.due) return this.relDue(t.due);
            const [a, stime] = t.start.split('T');
            const b = t.due.slice(0, 10);
            const mon = (s) => MONTHS[+s.slice(5, 7) - 1].slice(0, 3);
            const end = a.slice(0, 7) === b.slice(0, 7) && !stime ? +b.slice(8) : `${mon(b)} ${+b.slice(8)}`;
            const year = +b.slice(0, 4) === this.now.getFullYear() ? '' : ' ' + b.slice(0, 4);
            return `${mon(a)} ${+a.slice(8)}${stime ? ', ' + stime : ''} → ${end}${year}${t.due.length > 10 ? ', ' + t.due.slice(11) : ''}`;
        },
        // Move both dates by n days; a start/due time stays.
        shiftDates(t, n) {
            if (t.due) t.due = dayIso(dayNum(t.due) + n) + t.due.slice(10);
            if (t.start) t.start = dayIso(dayNum(t.start.slice(0, 10)) + n) + t.start.slice(10);
        },
        // Schedule or move a task's time block directly from the Planned date+time picker in Detail Panel
        async scheduleAt(t, isoWhen) {
            if (!t || !isoWhen) return;
            const start = new Date(isoWhen);
            const dur = (t.estimate || 60) * 60000;
            const end = new Date(+start + dur);
            const due = this.dueDate(t.due);
            if (due && due > this.now && end > due) {
                toastOf({ kind: 'error', text: `“${t.title}” is due ${this.fmtDue(t.due)}: plan it to end before then` });
                return false;
            }
            if (end <= this.now) {
                toastOf({ kind: 'error', text: 'This time has already passed. Pick a later time.' });
                return false;
            }
            // With a Schedule grid on the page the grid owns the blocks (refresh() rewrites this.blocks from it)
            const grid = Alpine.store('planner')?.grid;
            if (grid) return grid.place(t.id, start), true;
            const ahead = this.plan(t).ahead;
            if (ahead && String(ahead.id).startsWith('b')) return false; // khối vừa tạo chưa có id máy chủ: không gửi thêm khối
            if (ahead && ahead.id) {
                const b = this.blocks.find((x) => String(x.id) === String(ahead.id));
                if (b) {
                    const oldS = b.start, oldE = b.end;
                    b.start = start.toISOString();
                    b.end = end.toISOString();
                    if (window.plannerSync) window.plannerSync.move({ id: b.id, start, end }, () => { b.start = oldS; b.end = oldE; });
                    else window.taskSync.planBlock(t, start, end, b);
                }
            } else {
                const b = { id: 'b' + Date.now(), task: t.id, start: start.toISOString(), end: end.toISOString() };
                this.blocks.push(b);
                t.planned = '';
                if (window.plannerSync) window.plannerSync.add({ id: '', start, end, extendedProps: { taskId: t.id }, setProp: (_, v) => (b.id = v), remove: () => (this.blocks = this.blocks.filter((x) => x !== b)) });
                else window.taskSync.planBlock(t, start, end, b);
            }
            return true;
        },
        clearPlan(t) {
            if (!t) return;
            if (t.planned) {
                t.planned = '';
                this.touch(t);
            }
            const ahead = this.plan(t).ahead;
            const grid = Alpine.store('planner')?.grid;
            if (ahead && grid) grid.remove(ahead.id);
            else if (ahead) {
                this.blocks = this.blocks.filter((x) => String(x.id) !== String(ahead.id));
                if (window.plannerSync && ahead.id) window.plannerSync.remove({ id: ahead.id }, () => this.blocks.push(ahead));
                else if (ahead.id) window.taskSync.unplanBlock(ahead.id);
            }
        },

        // ---- milestones (D9) and dependencies (D7). blockedBy = ids of the tasks this one waits for (finish to start).
        setMilestone(t, on) {
            t.milestone = on;
            if (on) t.start = '';
            this.touch(t);
        },
        blockers(t) {
            return t.blockedBy.map((id) => this.get(id)).filter(Boolean);
        },
        blocking(t) {
            return this.items.filter((o) => o.blockedBy.includes(t.id));
        },
        // The tasks t waits for that are still open.
        waitingFor(t) {
            return this.blockers(t).filter((b) => b.status !== 'done');
        },
        // Blocked: a task it waits for is still open. Its check turns into an hourglass (it can still be completed).
        isBlocked(t) {
            return t.status !== 'done' && this.waitingFor(t).length > 0;
        },
        // t waits for b but starts on or before the day b is due (and b is still open): the Timeline arrow turns red.
        // Đợt 16: the server may move t along (project's dependency date shifting); this only draws the warning.
        conflict(t, b) {
            const [s, e] = [this.span(t), this.span(b)];
            return !!(s && e && b.status !== 'done' && s.from <= e.to);
        },
        // a waits for b, directly or through other tasks. Checked before a new link so links never make a loop.
        waitsOn(a, b, seen = new Set()) {
            return a.blockedBy.some((id) => id === b.id || (!seen.has(id) && seen.add(id) && this.waitsOn(this.get(id) || { blockedBy: [] }, b, seen)));
        },
        // Make t wait for b. Returns why not, or '' when linked.
        addDep(t, b) {
            if (t.id === b.id) return 'A task cannot wait for itself';
            if (!t.project || t.project !== b.project) return 'Only tasks of the same project can depend on each other';
            if (t.blockedBy.includes(b.id) || b.blockedBy.includes(t.id)) return 'These two tasks are already linked';
            if (this.waitsOn(b, t)) return `That would make a loop: “${b.title}” already waits for “${t.title}”`;
            t.blockedBy.push(b.id);
            this.touch(t);
            return '';
        },
        removeDep(t, b) {
            t.blockedBy = t.blockedBy.filter((id) => id !== b.id);
            this.touch(t);
        },
        // Tasks that can be linked to t in the detail panel ("Blocked by" or "Blocking"), matching the search.
        depOptions(t, dir, q) {
            q = (q || '').trim().toLowerCase();
            return this.items.filter(
                (o) =>
                    o.project === t.project &&
                    o.id !== t.id &&
                    !t.blockedBy.includes(o.id) &&
                    !o.blockedBy.includes(t.id) &&
                    o.title.toLowerCase().includes(q) &&
                    !(dir === 'blocking' ? this.waitsOn(t, o) : this.waitsOn(o, t)),
            );
        },
        // The round check of a task (sprite icon name): a diamond for a milestone, an hourglass while it is blocked.
        checkIcon(t) {
            if (t.status === 'done') return t.milestone ? 'diamond' : 'circle-check';
            return this.isBlocked(t) ? 'hourglass' : t.milestone ? 'diamond' : 'circle';
        },
        checkHint(t) {
            if (this.isBlocked(t)) return 'Waiting for ' + this.waitingFor(t).map((b) => '“' + b.title + '”').join(', ') + '. Mark complete anyway';
            return (t.status === 'done' ? 'Mark as not done' : 'Mark complete') + (t.milestone ? ' (milestone)' : '');
        },
        // "Today 10:30", "Tomorrow 12:00", "Wed 13:00", "Oct 28 09:00"
        fmtWhen(d) {
            const days = Math.round((new Date(d.getFullYear(), d.getMonth(), d.getDate()) - new Date(this.now.getFullYear(), this.now.getMonth(), this.now.getDate())) / DAY);
            const day = days === 0 ? 'Today' : days === 1 ? 'Tomorrow' : days > 1 && days < 7 ? WEEKDAYS[d.getDay()] : `${MONTHS[d.getMonth()].slice(0, 3)} ${d.getDate()}`;
            return `${day} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
        },
        // 2026-11-19: một khối máy chủ đã tạo (Convert sự kiện lịch); có lưới Schedule thì lưới giữ khối (refresh() chép lại)
        adoptBlock(b) {
            const grid = Alpine.store('planner')?.grid;
            if (grid) return grid.adopt(b);
            if (!this.blocks.some((x) => String(x.id) === String(b.id))) this.blocks.push(b);
        },
        // The Planned column: the next block, or "Missed" (hint says which); date opens Schedule on that day.
        plan(t) {
            const none = { label: '', hint: '', missed: false, date: '', ahead: null };
            if (t.status === 'done') return none;
            const { ahead, missed } = planOf(this.blocks.filter((b) => b.task === t.id).map((b) => ({ start: new Date(b.start), end: new Date(b.end), b })), this.now);
            const at = ahead || missed;
            if (!at) return none;
            // ahead: the stored block itself (with its id), which Planned and Clear plan move or delete
            return { label: missed ? 'Missed' : this.fmtWhen(at.start), hint: missed ? `Missed: planned ${this.fmtWhen(at.start)}, not completed` : `Planned ${this.fmtWhen(at.start)}`, missed: !!missed, date: iso(at.start), ahead: ahead ? ahead.b : null };
        },

        touch(t) {
            t.updatedAt = stamp(this.now);
        },
        create(over) {
            const at = stamp(this.now);
            const t = { id: ++this.seq, title: '', project: '', status: 'todo', start: '', due: '', planned: '', estimate: null, assignee: this.me, milestone: false, blockedBy: [], collaborators: [], subtasks: [], description: '', files: [], comments: [], createdBy: this.me, createdAt: at, updatedAt: at, completedAt: '', ...over, values: { ...over.values } };
            this.fillSections(t);
            t.pos = t.myPos = Math.max(0, ...this.items.map((x) => Math.max(x.pos, x.myPos))) + 1; // a new task goes last
            this.items.push(t);
            return t;
        },
        // #13 Duplicate task (2026-11-08): copies title, description, dates, estimate, project, fields and subtasks
        duplicate(t) {
            return window.taskSync.duplicate(t);
        },
        // 2026-11-19: Convert to › Subtask, Remove as subtask, kéo thả vào việc khác (parentId null: thành việc thường)
        setParent(t, parentId, undo = true) {
            return window.taskSync?.setParent(t, parentId, undo);
        },
        // Its links go with it (task_dependencies cascade). Returns the Undo (UC15.01): the task and its links come back
        // where they were.
        remove(t) {
            const at = this.items.indexOf(t), waiting = this.items.filter((o) => o.blockedBy.includes(t.id));
            this.items = this.items.filter((x) => x.id !== t.id);
            waiting.forEach((o) => (o.blockedBy = o.blockedBy.filter((id) => id !== t.id)));
            const back = () => {
                this.items.splice(at, 0, t);
                waiting.forEach((o) => o.blockedBy.push(t.id));
            };
            // Deleted on the server; Undo calls POST /undo/{batch} before putting it back
            return window.taskSync.remove(t, back);
        },
        // Q1 (kế hoạch Undo bước 5): tick hoàn thành hiện toast Undo (quiet: người gọi gộp một toast, bulkComplete); bỏ tick
        // thì không. Trả { t, blocks, sent } của lần hoàn thành cho doneToast, null khi bỏ tick.
        toggleDone(t, quiet = false) {
            if (!this.canRestore(t)) return;
            const log = this.histOf(t); // before the change, or the made-up history would already hold it
            const blocks = this.blocks.filter((b) => b.task === t.id).map((b) => ({ ...b }));
            t.status = t.status === 'done' ? 'todo' : 'done';
            t.completedAt = t.status === 'done' ? stamp(this.now) : '';
            if (t.status === 'done' && !Alpine.store('planner')?.grid) {
                const cut = new Date(Math.ceil(+this.now / 900000) * 900000);
                this.blocks = this.blocks
                    .filter((b) => b.task !== t.id || new Date(b.start) < this.now)
                    .map((b) => (b.task === t.id && new Date(b.end) > cut ? { ...b, end: cut.toISOString() } : b));
            }
            this.touch(t);
            log.unshift({ id: 'h' + ++this.seq, by: this.me, at: stamp(this.now), action: t.status === 'done' ? 'completed' : 'reopened', fresh: true });
            if (t.status !== 'done') return null;
            const done = { t, blocks, sent: window.taskSync?.completed(t) };
            if (!quiet) this.doneToast([done], 'Task completed');
            return done;
        },
        // Undo chờ PATCH status xong rồi gỡ lô trên máy chủ (trạng thái, lặp lại, khối giờ, lần kế tiếp, Inbox); khối giờ trên
        // trang về như lúc tick (có lưới Schedule thì lưới giữ khối). Không có máy chủ (bản thử) thì chỉ bỏ tick.
        doneToast(list, text) {
            const undo = async () => {
                const sync = window.taskSync;
                const ok = sync ? (await Promise.all(list.map((d) => d.sent))).map((r, i) => r && { r, d: list[i] }).filter(Boolean) : list.map((d) => ({ d }));
                if (!ok.length) throw new Error('Nothing to undo: the task was not saved as completed');
                if (sync) await sync.undoDone(ok.map((x) => x.r));
                else ok.forEach(({ d }) => d.t.status === 'done' && ((d.t.status = 'todo'), (d.t.completedAt = ''), this.touch(d.t)));
                const grid = Alpine.store('planner')?.grid;
                ok.forEach(({ d }) => d.blocks.forEach((b) => (grid ? grid.adopt(b) : (this.blocks = [...this.blocks.filter((x) => String(x.id) !== String(b.id)), b]))));
            };
            toastOf({ text, undo, done: 'Undone' });
        },
        // Moving a task to another project (or to "Only me"): the old project's field values and its links to the old
        // project's tasks stay behind, the assignee and subtask people must be members, the task lands in the new project's
        // first section. A milestone stays one (a personal task can be a milestone too).
        // Undo plan step 6: shows "Moved to … · Undo" (quiet: the caller shows one toast, bulkProject); returns { t, sent }.
        setProject(t, code, quiet = false) {
            if (code === t.project) return null;
            const sent = window.taskSync?.moved(t);
            this.scopeFields(t.project).forEach((f) => delete t.values[f.id]);
            t.blockedBy = [];
            this.items.forEach((o) => o.blockedBy.includes(t.id) && (o.blockedBy = o.blockedBy.filter((id) => id !== t.id)));
            t.project = code;
            const members = this.assignable(code);
            if (!members.includes(t.assignee)) t.assignee = this.me;
            t.subtasks.forEach((s) => {
                if (s.assignee && !members.includes(s.assignee)) s.assignee = '';
            });
            this.fillSections(t);
            this.touch(t);
            const move = { t, sent };
            if (!quiet) this.moveToast([move], `“${t.title}” moved to ${code ? this.pname(code) : 'Only me'}`);
            return move;
        },
        // Undo waits for the PATCHes, then the server takes back each move (newest first: links, people, blocks, place)
        moveToast(list, text) {
            const sync = window.taskSync;
            if (!sync) return toastOf(text);
            const undo = async () => {
                const batches = (await Promise.all(list.map((m) => m.sent))).filter(Boolean);
                if (!batches.length) throw new Error('Nothing to undo: the task was not moved');
                await sync.undoBatch(...batches);
            };
            toastOf({ text, undo, done: 'Undone' });
        },
        // BR02.03 (2026-11-19, như Asana): giao là vào thẳng My tasks người được giao, họ thấy dòng "assigned" ở Inbox.
        setAssignee(t, name) {
            if (this.colLocked(t.project, 'assignee')) return window.dispatchEvent(new CustomEvent('app-toast', { detail: { kind: 'error', text: this.colHint(t.project, 'assignee') } }));
            t.assignee = name;
            this.fillSections(t);
            this.touch(t);
        },
        // Kế hoạch Undo bước 2: chạy change(), việc nào đổi khóa trong keys thì toast Undo trả lại (không gì đổi thì không toast).
        // Toast "việc chờ dời theo" tới sau (organize.js shifted) gộp vào lastUndo: Undo đặt lại ngày của cả hai, không dời theo lần nữa.
        // text có thể là hàm: đọc sau change() (câu theo ngày mới, kéo thả Calendar/Timeline)
        undoable(tasks, keys, text, change) {
            const snaps = snapshot(tasks, keys);
            change();
            const moved = changedOf(snaps);
            if (!moved.length) return false;
            if (typeof text === 'function') text = text();
            moved.forEach((m) => 'values' in m.was && (m.now = clone(m.t.values ?? {})));
            const shifted = [];
            const undo = async () => {
                const sync = window.taskSync;
                const dated = sync && shifted.length;
                const dateKey = (k) => dated && (k === 'due' || k === 'start');
                const cur = moved.map(({ t, was }) => [t, Object.keys(was).filter(dateKey).map((k) => [k, t[k]])]);
                moved.forEach(({ t, was, now }) => {
                    Object.entries(was).forEach(([k, v]) => (dateKey(k) ? sync.mirror(t, k, clone(v)) : (t[k] = k === 'values' ? undoValues(t.values, v, now) : clone(v))));
                    this.touch(t);
                });
                if (dated) {
                    const own = moved.filter(({ was }) => 'due' in was || 'start' in was).map(({ t }) => ({ task: t, before: { start_date: t.start || null, due: t.due || null } }));
                    // Máy chủ từ chối (đã báo lỗi): ngày trong store về như máy chủ đang giữ
                    if (!(await sync.restoreShifted([...shifted, ...own]))) cur.forEach(([t, kv]) => kv.forEach(([k, v]) => sync.mirror(t, k, v)));
                }
            };
            this.lastUndo = { at: Date.now(), text, undo, shifted };
            toastOf({ text, undo, done: 'Undone' });
            return true;
        },
        // Câu toast khi kéo đổi ngày (Calendar, Timeline)
        datesText(t) {
            return '“' + t.title + (t.start ? '” now runs ' + this.fmtSpan(t) : '” is due ' + this.fmtDue(t.due));
        },
        toast(text) {
            window.dispatchEvent(new CustomEvent('app-toast', { detail: text }));
        },
        // Đợt 24, Print của menu việc (như Asana): trang in riêng gồm tên, thuộc tính, mô tả, việc con, bình luận.
        // Mô tả, bình luận là HTML đã lọc ở máy chủ; chữ khác thoát ký tự.
        printTask(t) {
            const e = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
            const html = (v) => (/^\s*</.test(v || '') ? v : `<p>${e(v).replace(/\n/g, '<br>')}</p>`);
            const rows = [
                ['Project', t.project ? this.pname(t.project) : 'My tasks'],
                ['Assignee', t.assignee || 'No assignee'],
                ['Due date', (t.start ? this.fmtDue(t.start) + ' – ' : '') + (this.fmtDue(t.due) || 'No due date')],
                ['Status', t.status === 'done' ? 'Completed' : 'Not completed'],
            ];
            const w = window.open('', '_blank');
            if (!w) return this.toast('Allow pop-ups to print');
            w.document.write(`<!doctype html><meta charset="utf-8"><title>${e(t.title)}</title>
<style>body{font:14px/1.5 system-ui,sans-serif;max-width:760px;margin:32px auto;color:#111}h1{font-size:24px;margin:0 0 16px}h2{font-size:15px;margin:24px 0 8px}
td{padding:4px 16px 4px 0;vertical-align:top}td:first-child{color:#666}img{max-width:100%}.c{border-top:1px solid #ddd;padding:8px 0}.m{color:#666;font-size:12px}</style>
<h1>${e(t.title)}</h1><table>${rows.map(([k, v]) => `<tr><td>${k}</td><td>${e(v)}</td></tr>`).join('')}</table>
${t.description ? `<h2>Description</h2>${html(t.description)}` : ''}
${(t.subtasks || []).length ? `<h2>Subtasks</h2><ul>${t.subtasks.map((s) => `<li>${s.done ? '☑' : '☐'} ${e(s.title)}</li>`).join('')}</ul>` : ''}
${(t.comments || []).length ? `<h2>Comments</h2>${t.comments.map((c) => `<div class="c"><div class="m">${e(c.by)} · ${e(this.fmtWhen(new Date(c.at)))}</div>${html(c.body)}</div>`).join('')}` : ''}`);
            w.document.close();
            let done = false;
            const go = () => !done && (done = true) && w.print(); // load không chắc bắn sau document.write: in một lần
            w.addEventListener('load', go);
            setTimeout(go, 500);
        },
        // 2026-11-22: việc con theo thứ tự trong việc cha (pos của item riêng; chưa lưu thì đứng cuối)
        subsOf(t) {
            const at = (s) => this.get(s.id)?.pos ?? 1e15;
            return [...t.subtasks].sort((a, b) => at(a) - at(b));
        },
        // Phút của việc và mọi việc con của nó (key: estimate, actual)
        sumMins(t, key) {
            return (t[key] || 0) + t.subtasks.reduce((n, s) => n + (this.get(s.id) ? this.sumMins(this.get(s.id), key) : 0), 0);
        },
        addSubtask(t, title, over = {}) {
            title = title.trim();
            if (title) t.subtasks.push({ id: ++this.seq, title, done: false, due: '', assignee: '', ...over });
        },
    });

    // The clock moves with the page: a page left open still finds free slots from the real now and turns ended blocks
    // into "missed" (BR06.02, BR06.07). The server's now plus the time spent on the page, so the mock clock moves too.
    const skew = +Alpine.store('tasks').now - Date.now();
    setInterval(() => (Alpine.store('tasks').now = new Date(Date.now() + skew)), 60000);

    // Custom order (BR04.02): pos is the order in the project (shared), myPos the order in the assignee's My tasks (own).
    // The mock starts both from the order of the data.
    Alpine.store('tasks').items.forEach((t, i) => {
        t.pos ??= i;
        t.myPos ??= i;
    });

    // The rule a CHECK constraint keeps on tasks: a start date needs a due date on or after it, and a milestone has none.
    // Whatever breaks it (a due date moved before the start, cleared, a task made a milestone) drops the start date.
    Alpine.effect(() => {
        const items = Alpine.store('tasks').items;
        items.length;
        byIdDirty = true;
        for (const t of items) {
            t.id;
            if (t.start && (t.milestone || !t.due || t.start.slice(0, 10) >= t.due.slice(0, 10))) t.start = '';
        }
    });
}
