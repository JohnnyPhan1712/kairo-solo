// Shared task state and the components that edit it. The "tasks" store is filled from MyTasksService::state()
// (window.taskState, written by the page), so the detail panel, My tasks and the project views all read
// the same tasks and an edit made in one place shows up in the others.
import { buildDays, clock, fmtMins, parseMins } from './planner-days.js';

const pad = (n) => String(n).padStart(2, '0');
export const iso =(d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const stamp = (d) => `${iso(d)}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
const clone = (o) => JSON.parse(JSON.stringify(o));
const flip = (list, v) => (list.includes(v) ? list.filter((x) => x !== v) : [...list, v]);
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const DAY = 864e5;
// Group by a date (as Asana's date groups): [the task's date, the name of the group of tasks without one]
const DATE_GROUPS = {
    start: [(t, st) => st.dueDate(t.start), 'No start date'],
    created: [(t) => t.createdAt && new Date(t.createdAt), 'No creation time'],
    modified: [(t) => t.updatedAt && new Date(t.updatedAt), 'No modified time'],
    completed: [(t) => t.completedAt && new Date(t.completedAt), 'Not completed'],
};
// The date group a day falls in (keys of dateBuckets in the view): days around today, then whole months.
export const dateBucket = (d, now) => {
    if (!d || isNaN(d)) return 'none';
    const day0 = (x) => new Date(x.getFullYear(), x.getMonth(), x.getDate());
    const n = Math.round((day0(d) - day0(now)) / DAY);
    const month = (k) => new Date(now.getFullYear(), now.getMonth() + k, 1);
    if (Math.abs(n) <= 1) return ['yesterday', 'today', 'tomorrow'][n + 1];
    if (n < 0) return n >= -7 ? 'd7' : n >= -30 ? 'd30' : d >= month(-1) ? 'm-1' : d >= month(-2) ? 'm-2' : 'before';
    return n <= 7 ? 'n7' : n <= 30 ? 'n30' : d < month(2) ? 'm+1' : d < month(3) ? 'm+2' : 'after';
};
// 'YYYY-MM-DD' <-> a whole day number (UTC, so the gap between two dates is always a whole number of days).
const dayNum = (s) => Date.UTC(+s.slice(0, 4), +s.slice(5, 7) - 1, +s.slice(8, 10)) / DAY;
const dayIso = (n) => new Date(n * DAY).toISOString().slice(0, 10);
// Timeline: pixels per day for each zoom, and how many days it draws (from 8 weeks before today).
// ponytail: a fixed 40-week window; widen it, or grow it while scrolling, if projects run longer than a semester.
const TL_DAY_PX = { day: 40, week: 18, month: 5 };
const TL_DAYS = 280;
const reduceMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

// A web address someone typed, as an absolute http(s) URL, or '' when it is not one. Links are only ever made from this,
// so an href can never run javascript:.
export const webUrl = (s) => {
    s = (s || '').trim();
    try {
        const u = new URL(/^[a-z][a-z\d+.-]*:\/\//i.test(s) ? s : 'https://' + s);
        return s && /^https?:$/.test(u.protocol) && u.hostname.includes('.') ? u.href : '';
    } catch {
        return '';
    }
};
// What an attachment is (plan 2.7), for its icon and the Files filters: image, pdf, file (any other file) or link.
export const fileKind = (a) => (a.kind === 'link' ? 'link' : /\.(png|jpe?g|gif|webp|avif|svg)$/i.test(a.name) ? 'image' : /\.pdf$/i.test(a.name) ? 'pdf' : 'file');
const FILE_ICONS = { image: 'image', pdf: 'file-text', file: 'file', link: 'link' };
// Liên kết tới một Page trong Kairo (Đợt 14): đường dẫn trong site có ?page=
const isPageLink = (url) => /^\/pages\/\d+\/view$/.test(url || '');
const fmtSize = (n) => (n < 1024 ? n + ' B' : n < 1048576 ? Math.round(n / 1024) + ' KB' : (n / 1048576).toFixed(1) + ' MB');

// Where an open task stands in the plan, from its time blocks ({ start, end } as Dates). Schedule and My tasks share
// this one rule: `ahead` is the next block that has not ended yet (it may be under way); a task is `missed` when every
// block has ended, and the miss is the last one. A task with blocks still ahead is not missed, even if an earlier
// session of it ended (big tasks are worked on over several sessions).
export const planOf = (blocks, now) => {
    const ahead = blocks.filter((b) => b.end > now).sort((a, b) => a.start - b.start)[0] || null;
    const ended = blocks.filter((b) => b.end <= now).sort((a, b) => b.end - a.end)[0] || null;
    return { ahead, missed: ahead ? null : ended };
};
// Đợt 25: ngày đầu tuần theo Settings › Display (1 thứ Hai, 0 Chủ nhật)
const weekStart = () => (globalThis.kairoPrefs?.weekStart === 0 ? 0 : 1);
const mondayOf = (d) => {
    const m = new Date(d.getFullYear(), d.getMonth(), d.getDate());
    m.setDate(m.getDate() - ((m.getDay() - weekStart() + 7) % 7));
    return m;
};

// ---- Add filter rows (like Asana, Đợt 3). A row is { op, v, date, from, to }; an older saved row is a plain list of
// option ids, read as "is" that list. op: is, not, empty, notEmpty, and for dates also between, notBetween.
export const filterRule = (r) => (Array.isArray(r) ? { op: 'is', v: r } : { op: 'is', v: [], ...r });
const FILTER_OPS = { is: 'is', not: 'is not', empty: 'is empty', notEmpty: 'is not empty', between: 'is between', notBetween: 'is not between' };
// Dates ahead (start, due) and behind (created, modified, completed) get Asana's presets; `specific` takes a date.
const DATE_PRESETS = {
    ahead: [['past', 'Before today'], ['today', 'Today'], ['tomorrow', 'Tomorrow'], ['week', 'This week'], ['nextweek', 'Next week'], ['next14', 'Next 14 days'], ['specific', 'Specific date']],
    behind: [['today', 'Today'], ['yesterday', 'Yesterday'], ['week', 'This week'], ['lastweek', 'Last week'], ['last14', 'Last 14 days'], ['month', 'In the last month'], ['older', 'Over one month ago'], ['specific', 'Specific date']],
};
// The days a preset covers, [first, last] as day numbers; today is 'YYYY-MM-DD', a week starts on Monday.
const presetDays = (p, today, date) => {
    const n = dayNum(today);
    const mon = n - ((new Date(n * DAY).getUTCDay() + 6) % 7);
    const days = { past: [-Infinity, n - 1], today: [n, n], tomorrow: [n + 1, n + 1], yesterday: [n - 1, n - 1], week: [mon, mon + 6], nextweek: [mon + 7, mon + 13], lastweek: [mon - 7, mon - 1], next14: [n, n + 13], last14: [n - 13, n], month: [n - 30, n], older: [-Infinity, n - 31] };
    return p === 'specific' ? (date ? [dayNum(date), dayNum(date)] : null) : days[p] || null;
};
// Does a row filter anything yet? (A row still being filled in keeps every task.)
export const ruleActive = (rule) => {
    const r = filterRule(rule);
    if (r.op === 'empty' || r.op === 'notEmpty') return true;
    if (r.op === 'between' || r.op === 'notBetween') return !!(r.from || r.to);
    return r.v.some((p) => p !== 'specific' || r.date);
};
// A date row against one value ('YYYY-MM-DD', maybe with a time, or ''). A task with no date is never "is" or "between"
// anything, so it stays under "is not" and "is not between".
export const matchDate = (rule, value, today) => {
    const r = filterRule(rule);
    const day = (value || '').slice(0, 10);
    if (r.op === 'empty') return !day;
    if (r.op === 'notEmpty') return !!day;
    if (!ruleActive(r)) return true;
    let hit;
    if (r.op === 'between' || r.op === 'notBetween') hit = !!day && (!r.from || day >= r.from) && (!r.to || day <= r.to);
    else hit = !!day && r.v.some((p) => { const s = presetDays(p, today, r.date); return s && dayNum(day) >= s[0] && dayNum(day) <= s[1]; });
    return r.op === 'not' || r.op === 'notBetween' ? !hit : hit;
};
// An option row against a value or a list of them; the option id '' stands for "none" (Unassigned, Only me).
export const matchOptions = (rule, value) => {
    const r = filterRule(rule);
    const have = (Array.isArray(value) ? value : [value]).filter((x) => x !== undefined && x !== null && x !== '');
    if (r.op === 'empty') return !have.length;
    if (r.op === 'notEmpty') return have.length > 0;
    if (!r.v.length) return true;
    const hit = r.v.some((x) => (x === '' ? !have.length : have.includes(x)));
    return r.op === 'not' ? !hit : hit;
};

// The five field types a person can add (plan 2.1). Section is a single-select field the system makes (D2).
const FIELD_TYPES = {
    single_select: { label: 'Single-select', icon: 'circle-chevron-down' },
    multi_select: { label: 'Multi-select', icon: 'square-check' },
    number: { label: 'Number', icon: 'hash' },
    text: { label: 'Text', icon: 'type' },
    date: { label: 'Date', icon: 'calendar' },
};

// Tab types (D12). `many`: can be added again and again; the others show fixed content, so one of each at most.
// A Page tab is one page pinned to the tab bar (config.page, like an Asana Page tab): adding one makes a new page,
// removing it only unpins the page. Removing a Documents or the Dashboard tab deletes nothing either.
const VIEW_TYPES = {
    list: { label: 'List', icon: 'list', hint: 'Organize tasks in a table', many: true },
    board: { label: 'Board', icon: 'columns-3', hint: 'Track work in a Kanban view', many: true },
    timeline: { label: 'Timeline', icon: 'chart-gantt', hint: 'Plan dates and dependencies', project: true, many: true },
    calendar: { label: 'Calendar', icon: 'calendar', hint: 'Plan weekly or monthly work', many: true },
    page: { label: 'Page', icon: 'file-text', hint: 'Write notes, a brief or meeting minutes', many: true, single: true },
    documents: { label: 'Documents', icon: 'paperclip', hint: 'Every file, link and page in one place', many: true },
    dashboard: { label: 'Dashboard', icon: 'layout-dashboard', hint: 'Charts made from your tasks' },
    messages: { label: 'Messages', icon: 'message-square', hint: 'Talk with the team about the project', project: true },
    embed: { label: 'Embed', icon: 'globe', hint: 'Add external content to see it here', project: true, many: true },
};
// Đợt 19: nguồn tab Embed nhúng được (khớp App\Support\Embed): tên, gợi ý, icon
const EMBED_SOURCES = [['YouTube', 'Add a video', 'play'], ['Vimeo', 'Add a video', 'play'], ['Google Docs', 'Add a document', 'file-text'], ['Google Sheets', 'Add a spreadsheet', 'sheet'],
    ['Google Slides', 'Add a deck', 'presentation'], ['Figma', 'Add designs', 'pen-tool'], ['Canva', 'Add designs', 'palette'], ['Loom', 'Add a Loom', 'play']];
const DEFAULT_TABS = {
    my: ['list', 'board', 'calendar', 'dashboard', 'documents'],
    project: ['list', 'board', 'timeline', 'calendar', 'dashboard', 'documents', 'messages'],
};
// Tabs saved before Documents and Page tabs: Files became Documents; the Pages list and Overview are gone. A config key
// the saved tab lacks takes its default.
const migrateTab = (v) => {
    if (['pages', 'overview', 'activity'].includes(v.type)) return null; // Activity is a panel now (decision 2026-10-28)
    const docs = v.type === 'files' ? { type: 'documents', name: v.name === 'Files' ? 'Documents' : v.name } : {};
    return { ...v, ...docs, config: { ...newConfig(), ...v.config } };
};

// Columns that are real task columns (plan 2.1); custom fields come after them. only: My tasks or a project.
// on: shown in a new view.
const COLUMNS = {
    assignee: { label: 'Assignee', icon: 'user', w: '12rem', only: 'project', on: true },
    due: { label: 'Due date', icon: 'calendar', w: '9.5rem', on: true },
    plan: { label: 'Planned', icon: 'calendar-clock', w: '9.5rem', only: 'my', on: true },
    estimate: { label: 'Estimate', icon: 'hourglass', w: '7rem', only: 'my', on: true }, // Đợt 17: của người phụ trách
    // Like Asana's My tasks: Project (where the task is, a subtask's comes from its parent) apart from who can see it
    projects: { label: 'Project', icon: 'folder-kanban', w: '13rem', only: 'my', on: true },
    visibility: { label: 'Task visibility', icon: 'eye', w: '11rem', only: 'my', on: true },
    createdBy: { label: 'Created by', icon: 'user', w: '10rem' },
    created: { label: 'Created on', icon: 'clock', w: '8.5rem' },
    modified: { label: 'Last modified on', icon: 'pencil', w: '10rem' },
    completed: { label: 'Completed on', icon: 'circle-check', w: '9rem' },
    blockedBy: { label: 'Blocked by', icon: 'hourglass', w: '12rem' },
    blocking: { label: 'Blocking', icon: 'circle-minus', w: '12rem' },
    files: { label: 'Attachments', icon: 'paperclip', w: '8rem' },
};
// Columns of the Documents list (Asana's Files list: Attached by, File type, Attached to, Last modified); no custom fields
// (Đợt 6), only the Category every place has (Đợt 19). My tasks adds Project, since its documents come from every project.
const DOC_COLUMNS = {
    by: { label: 'Attached by', icon: 'user', w: '11rem', on: true },
    kind: { label: 'File type', icon: 'file', w: '8rem', on: true },
    from: { label: 'Attached to', icon: 'link', w: '14rem', on: true },
    modified: { label: 'Last modified', icon: 'pencil', w: '8rem', on: true },
    project: { label: 'Project', icon: 'folder-kanban', w: '12rem', only: 'my', on: true },
    category: { label: 'Category', icon: 'tag', w: '10rem', on: true }, // Đợt 19: field hệ thống duy nhất của Documents
};
const KIND_NAMES = { image: 'Image', pdf: 'PDF', file: 'File', link: 'Link', page: 'Page' };
// Columns of the Timeline's table (plan 10), w in px; on: shown in a new view. Người phụ trách nằm trong cột Name (như Gantt
// của Asana), không còn cột riêng; cấu hình cũ có khóa assignee thì merged bỏ qua.
const TL_COLUMNS = [
    { key: 'dates', label: 'Dates', icon: 'calendar', w: 128, on: true },
    { key: 'duration', label: 'Duration', icon: 'clock', w: 80 },
    { key: 'blockedBy', label: 'Blocked by', icon: 'hourglass', w: 160, on: true },
    { key: 'blocking', label: 'Blocking', icon: 'circle-minus', w: 160 },
];
// Move the item with key `from` next to the one with key `to`: after it when `after`, else before it. Without `after` it
// lands where `to` was (after it when dragged down, before it when dragged up). Returns a new list.
export const moveKey = (list, from, to, after) => {
    const keys = list.map((c) => c.key);
    const [a, b] = [keys.indexOf(from), keys.indexOf(to)];
    if (a < 0 || b < 0 || a === b) return list;
    const rest = list.filter((c) => c.key !== from);
    rest.splice(rest.findIndex((c) => c.key === to) + ((after ?? a < b) ? 1 : 0), 0, list[a]);
    return rest;
};
// A view's saved { key, show } list over what exists now: the saved order first, then the rest with their default.
const merged = (defs, saved) => {
    const kept = (saved || []).filter((c) => defs.some((d) => d.key === c.key));
    const rest = defs.filter((d) => !kept.some((c) => c.key === d.key)).map((d) => ({ key: d.key, show: !!d.on }));
    return [...kept, ...rest].map((c) => ({ ...defs.find((d) => d.key === c.key), show: !!c.show }));
};
const CARD_SIZES = { small: 'gap-1.5 px-2 py-1.5 text-[12px]', medium: 'gap-2 px-2.5 py-2 text-[13px]', large: 'gap-2.5 px-3 py-2.5 text-[13px]' };

// One tab = one row of `views` (D12). config (plan 2.2): quick filters, filter rows (key -> filterRule), sort rules
// ([{ key, dir }], [] = Custom order), group and subgroup ('' = none) with their order (groupDir, subgroupDir: custom,
// asc, desc; missing = custom), columns ([{ key, show, w }], null = the defaults until someone changes them; w in px) and
// whether subtasks start open.
const newConfig = () => ({ quick: [], filters: {}, sort: [], group: 'section', subgroup: '', columns: null, subtasks: 'collapsed' });
const newView = (type, name) => ({ id: 'v' + Math.random().toString(36).slice(2, 8), type, name: name || VIEW_TYPES[type].label, icon: VIEW_TYPES[type].icon, config: newConfig() });
// A Page tab keeps the whole config too: the hidden toolbar still reads it.
const pageView = (page) => ({ ...newView('page'), config: { ...newConfig(), page } });

// Without a server (no window.taskSync) tabs live in localStorage. My tasks keeps every change; a project only what
// "Save view" saved (its other changes stay in the page until then).
// The real app (window.taskSync, modules/organize.js) keeps tabs on the server: window.taskState.views holds them.
const viewsKey = (scope) => 'kairo.views.v1.' + scope;
const loadViews = (scope) => {
    if (window.taskState?.views) return window.taskState.views[scope] || null;
    try {
        return JSON.parse(localStorage.getItem(viewsKey(scope)));
    } catch {
        return null;
    }
};
// Column widths of the list, like Asana: every column has a floor and a ceiling (ViewController::WIDTHS keeps the same).
// Name (cfg.nameW) fills the free space until it is resized; the other columns keep their px in cfg.columns.
export const NAME_MIN = 240;
export const NAME_MAX = 800;
export const COL_MIN = 80;
export const COL_MAX = 600;
export const clampW = (w, lo, hi) => Math.min(hi, Math.max(lo, Math.round(w)));

// view: the taskView component (its views and def); the real app sends each change of a tab (rà soát L3, Đợt 18)
const saveViews = (scope, view) => {
    if (window.taskSync) return window.taskSync.saveViews(scope, view);
    try {
        localStorage.setItem(viewsKey(scope), JSON.stringify({ tabs: view.views, def: view.def }));
    } catch {}
};

export default function register(Alpine) {
    const cfg = window.taskState || { me: '', now: new Date().toISOString(), tasks: [], blocks: [], projects: [], fields: [], library: [], pages: [], myFiles: [] };

    Alpine.store('tasks', {
        me: cfg.me,
        now: new Date(cfg.now),
        items: cfg.tasks,
        blocks: cfg.blocks || [], // time blocks as placed in Schedule: { task, start, end }
        pageHist: false, // the History drawer of the open page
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

        get(id) {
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
            return !code || this.canTalk(code);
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
        // Viewers can't be given tasks (decided 2026-10-31, like BR18 of Import)
        assignable(code) {
            const viewers = (this.project(code) || {}).viewers || [];
            return this.members(code).filter((n) => !viewers.includes(n));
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
        options(f, ids) {
            return f.options.filter((o) => (ids || []).includes(o.id));
        },
        setValue(t, f, v) {
            if (f.locked) return; // Đợt 20: máy chủ cũng chặn
            t.values[f.id] = v;
            this.touch(t);
        },
        // Đợt 20: Field access. locked = field dự án bị giới hạn mà mình không có quyền (máy chủ tính cho người xem)
        lockHint(f) {
            return f.access === 'owner' ? 'Only the project owner can edit ' + f.name : 'Only the project owner and the people they chose can edit ' + f.name;
        },
        // Đợt 20 bổ sung: Field access của cột có sẵn (assignee, due) của dự án; máy chủ chặn, đây chỉ để báo sớm
        colRule(code, key) {
            return ((this.project(code) || {}).columns || {})[key] || null;
        },
        colLocked(code, key) {
            return !!(code && (this.colRule(code, key) || {}).locked);
        },
        colHint(code, key) {
            return this.lockHint({ access: (this.colRule(code, key) || {}).access, name: key === 'due' ? 'the dates' : 'the assignee' });
        },
        isOwner(code) {
            return (this.project(code) || {}).role === 'owner' && this.canTalk(code);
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
            return !f.system && !f.locked && (f.scope === 'my' || this.canTalk(f.scope));
        },
        // Enter in a field's dropdown: picks the option of that name, or creates it (sent by PATCH /fields/{field}) and picks it.
        addOptionTo(t, f, name) {
            let o = f.options.find((x) => x.name.toLowerCase() === name.toLowerCase());
            if (!o) {
                o = { id: 'o' + Math.random().toString(36).slice(2, 7), name, color: (f.options.length % 6) + 1 };
                f.options.push(o);
            }
            this.setValue(t, f, f.type === 'multi_select' ? [...new Set([...(t.values[f.id] || []), o.id])] : o.id);
        },
        addField(scope, def) {
            const f = { id: 'f' + ++this.seq, scope, lib: def.lib || '', name: def.name, type: def.type, options: clone(def.options || []) };
            this.fields.push(f);
            return f;
        },
        deleteField(f) {
            this.fields = this.fields.filter((x) => x.id !== f.id);
            this.valued().forEach((t) => delete t.values[f.id]);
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
            return a.kind === 'link' && isPageLink(a.url) ? 'file-text' : FILE_ICONS[fileKind(a)];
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
        // Without a server (no window.taskSync) an upload stays in this browser tab (an object URL) until the page reloads.
        // inline (Đợt 23): ảnh chèn vào văn bản không thành tệp đính kèm
        upload(owner, files, where = 'task', inline = false) {
            if (window.taskSync) return window.taskSync.upload(owner, files, where, inline);
            return [...files].map((f) =>
                inline && /^image\//.test(f.type)
                    ? { id: 'a' + ++this.seq, kind: 'file', name: f.name, url: URL.createObjectURL(f), size: f.size, inline: true }
                    : this.attach(owner, { kind: 'file', name: f.name, url: URL.createObjectURL(f), size: f.size }),
            );
        },
        // null when the address is not a web address. Without a title the link shows its address.
        addLink(owner, url, name) {
            const href = webUrl(url);
            if (!href) return null;
            const a = this.attach(owner, { kind: 'link', name: (name || '').trim() || href, url: href });
            window.taskSync?.addLink(owner, a);
            return a;
        },
        detach(owner, a) {
            const at = owner.files.indexOf(a);
            owner.files = owner.files.filter((x) => x.id !== a.id);
            if ('updatedAt' in owner) this.touch(owner);
            const back = () => owner.files.splice(at, 0, a);
            return window.taskSync ? window.taskSync.remove(a, back, 'status' in owner ? `/tasks/${owner.id}/attachments/${a.id}` : `/attachments/${a.id}`) : back;
        },

        // ---- pages (plan 2.8). A page has the custom fields of its scope (D11), with values in p.values like a task;
        // they are set in the Documents list, not inside the page.
        // The page's files that its text still shows: an image deleted from the text leaves Documents too (and comes
        // back with Undo).
        pageFiles(p) {
            const text = JSON.stringify(p.content);
            return p.files.filter((a) => text.includes(a.url));
        },
        editorsOf(p) {
            return p.editors || [];
        },
        addPage(scope) {
            const at = stamp(this.now);
            this.pages.push({ id: ++this.seq, scope, title: '', icon: 'file-text', content: '', contentText: '', files: [], wide: false, createdBy: this.me, createdAt: at, updatedAt: at });
            return this.pages[this.pages.length - 1];
        },
        // Its images and files go with it (they are attachments of the page).
        removePage(p, backExtra) {
            const at = this.pages.indexOf(p);
            this.pages = this.pages.filter((x) => x.id !== p.id);
            const back = () => {
                this.pages.splice(at, 0, p);
                backExtra?.();
            };
            return window.taskSync ? window.taskSync.remove(p, back, `/pages/${p.id}`) : back;
        },

        // ---- comments and messages. A comment is { id, by, at, body, mentions, edited } in a task's t.comments or a
        // message's m.replies; only project tasks have them. The project owner and editors write; viewers only read.
        // Keep Tab inside a dialog (aria-modal): wrap from the last focusable to the first and back.
        trapTab(e, root) {
            const f = [...root.querySelectorAll('a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])')].filter((el) => !el.disabled && el.offsetParent !== null);
            if (!f.length) return;
            const first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        },
        canTalk(code) {
            const p = this.project(code);
            return !!p && p.role !== 'viewer' && !p.archived; // an archived project is read-only (BR15)
        },
        // Đợt 24: bình luận soạn bằng editor là HTML (bắt đầu bằng thẻ khối), bình luận cũ là chữ thường
        isHtmlBody: (v) => /^\s*<(p|h[1-6]|ul|ol|blockquote|pre|table|hr|img)[\s>\/]/i.test(v || ''),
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
        // The real app (window.taskSync) also saves to url (POST), PATCH /comments/{id} and DELETE /comments/{id}.
        // extra (Đợt 24): thread, quote của bình luận gắn chữ trên page
        addComment(list, body, code, url, extra = {}) {
            const text = body.trim();
            if (text) list.push({ id: 'c' + ++this.seq, by: this.me, at: stamp(this.now), body: text, mentions: this.mentionsIn(text, code), ...extra });
            if (text && url && window.taskSync) window.taskSync.addComment(list, list[list.length - 1], url);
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
            return window.taskSync ? window.taskSync.remove(c, back, `/comments/${c.id}`) : back;
        },

        // ---- History (UC38): a task's audit_logs, newest first: { id, by, at, action, key, old, new }. action is created,
        // updated, completed, reopened or restored; key is title, description, start, due, assignee or a field id.
        history: cfg.history || {},
        histOf(t) {
            if (window.taskSync) return this.history[t.id] || []; // the real app fills it from GET /tasks/{task}/history
            return (this.history[t.id] ||= [
                ...(t.completedAt ? [{ id: 'hd' + t.id, by: t.assignee, at: t.completedAt, action: 'completed' }] : []),
                { id: 'hc' + t.id, by: t.createdBy, at: t.createdAt, action: 'created' },
            ]);
        },
        // All activity (like Asana's): the changes and, on a project task, its comments, in time order. Rows are
        // history rows or { id, at, comment }.
        activity(t, comments, newest) {
            const rows = [...this.histOf(t), ...(comments ? t.comments.map((c) => ({ id: 'c' + c.id, at: c.at, comment: c })) : [])];
            rows.sort((a, b) => new Date(b.at) - new Date(a.at));
            return newest ? rows : rows.reverse();
        },
        histLabel(key) {
            return { title: 'Title', description: 'Description', start: 'Start date', due: 'Due date', assignee: 'Assignee', project: 'Project', milestone: 'Milestone', estimate: 'Estimate' }[key] || (this.field(key) || {}).name || 'A field';
        },
        histValue(key, v) {
            if (v === '' || v == null || (Array.isArray(v) && !v.length)) return { start: 'No start date', due: 'No due date', assignee: 'Unassigned', estimate: 'No estimate' }[key] || 'Empty';
            if (key === 'start' || key === 'due') return this.fmtDue(v);
            if (key === 'estimate') return fmtMins(+v);
            if (key === 'project') return this.pname(v);
            if (key === 'milestone') return v ? 'Milestone' : 'Task';
            // Đợt 14: mô tả là HTML của editor, History chỉ hiện chữ (DOMParser không chạy script)
            if (key === 'description' && /^\s*</.test(v)) return new DOMParser().parseFromString(v, 'text/html').body.textContent || 'Empty';
            const f = this.field(key);
            if (f && f.options && f.options.length) return this.options(f, [].concat(v)).map((o) => o.name).join(', ') || 'A deleted option';
            return String(v);
        },
        // Export CSV (UC15, BR12): UTF-8 with a BOM so Excel reads the accents; a cell that starts like a formula gets a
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
        // The newest change of the same field when it came after this row: restoring then overwrites it (UC38 3a).
        histLater(t, row) {
            const last = this.histOf(t).find((r) => r.key === row.key);
            return last === row ? null : last;
        },
        // Why the old value can no longer be set (UC38 4a), or ''.
        histInvalid(t, row) {
            const v = row.old;
            if (row.key === 'assignee' && v && !this.members(t.project).includes(v)) return `${v} is no longer a member of this project.`;
            const f = this.field(row.key);
            if (f && f.options && f.options.length && [].concat(v).some((id) => id && !this.option(f, id))) return 'That option was deleted from the field.';
            return '';
        },
        // A task in Trash shows its History but changes nothing until it is restored (UC40).
        canRestore(t) {
            return !t.deleted && (!t.project || this.canTalk(t.project));
        },
        // Sets the old value back and logs it as a new row; no row is ever removed (BR40).
        restore(t, row) {
            if (window.taskSync) return window.taskSync.restore(t, row); // POST /audit-logs/{log}/restore (a promise)
            const was = clone(this.histNow(t, row.key) ?? '');
            const v = clone(row.old ?? '');
            if (row.key === 'assignee') this.setAssignee(t, v);
            else if (row.key in t) (t[row.key] = v), this.touch(t);
            else this.setValue(t, this.field(row.key), v);
            this.histOf(t).unshift({ id: 'h' + ++this.seq, by: this.me, at: stamp(this.now), action: 'restored', key: row.key, old: was, new: v, fresh: true });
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
            return window.taskSync ? window.taskSync.remove(m, back, `/messages/${m.id}`) : back;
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
        // BR30: the last day a task can be planned on (before its due date; a 00:00 due date means the day before)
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
        // Estimate ở panel (el: ô nhập hoặc { value } của nút chọn nhanh): gõ 45m, 1h 30m hoặc 90; để trống là bỏ; ngoài 5 phút đến 24 giờ thì trả lại giá trị cũ
        setEstimate(t, el) {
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
                    else if (window.taskSync?.planBlock) window.taskSync.planBlock(t, start, end, b);
                }
            } else {
                const b = { id: 'b' + Date.now(), task: t.id, start: start.toISOString(), end: end.toISOString() };
                this.blocks.push(b);
                t.planned = '';
                if (window.plannerSync) window.plannerSync.add({ id: '', start, end, extendedProps: { taskId: t.id }, setProp: (_, v) => (b.id = v), remove: () => (this.blocks = this.blocks.filter((x) => x !== b)) });
                else if (window.taskSync?.planBlock) window.taskSync.planBlock(t, start, end, b);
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
                else if (window.taskSync?.unplanBlock && ahead.id) window.taskSync.unplanBlock(ahead.id);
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
            const t = { id: ++this.seq, title: '', project: '', status: 'todo', start: '', due: '', planned: '', estimate: null, assignee: this.me, milestone: false, blockedBy: [], subtasks: [], description: '', files: [], comments: [], createdBy: this.me, createdAt: at, updatedAt: at, completedAt: '', ...over, values: { ...over.values } };
            this.fillSections(t);
            t.pos = t.myPos = Math.max(0, ...this.items.map((x) => Math.max(x.pos, x.myPos))) + 1; // a new task goes last
            this.items.push(t);
            return t;
        },
        // #13 Duplicate task (2026-11-08): copies title, description, dates, estimate, project, fields and subtasks
        duplicate(t) {
            if (window.taskSync?.duplicate) return window.taskSync.duplicate(t);
            const copy = this.create({
                title: t.title + ' (copy)',
                description: t.description,
                project: t.project,
                assignee: !t.project || t.assignee === this.me ? this.me : '',
                start: t.start,
                due: t.due,
                estimate: t.estimate,
                milestone: t.milestone,
                values: clone(t.values),
                subtasks: t.subtasks.map((s) => ({ id: ++this.seq, title: s.title, done: false, due: s.due, assignee: !t.project || s.assignee === this.me ? this.me : '' })),
            });
            this.toast(`Duplicated “${t.title}”`);
            return copy;
        },
        // Its links go with it (task_dependencies cascade). Returns the Undo (UC37): the task and its links come back
        // where they were.
        remove(t) {
            const at = this.items.indexOf(t), waiting = this.items.filter((o) => o.blockedBy.includes(t.id));
            this.items = this.items.filter((x) => x.id !== t.id);
            waiting.forEach((o) => (o.blockedBy = o.blockedBy.filter((id) => id !== t.id)));
            const back = () => {
                this.items.splice(at, 0, t);
                waiting.forEach((o) => o.blockedBy.push(t.id));
            };
            // The real app deletes on the server and its Undo calls POST /undo/{batch} before putting it back
            return window.taskSync ? window.taskSync.remove(t, back) : back;
        },
        toggleDone(t) {
            const log = this.histOf(t); // before the change, or the made-up history would already hold it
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
        },
        // Moving a task to another project (or to "Only me"): the old project's field values and its links to the old
        // project's tasks stay behind, the assignee and subtask people must be members, the task lands in the new project's
        // first section. A milestone stays one (a personal task can be a milestone too).
        setProject(t, code) {
            if (code === t.project) return;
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
        },
        // BR03: a task given to someone else waits for them (Pending); giving it to myself or to no one needs no answer.
        setAssignee(t, name) {
            if (this.colLocked(t.project, 'assignee')) return window.dispatchEvent(new CustomEvent('app-toast', { detail: { kind: 'error', text: this.colHint(t.project, 'assignee') } }));
            const toOther = !!(name && name !== this.me && t.project);
            if (toOther && name !== t.assignee) {
                Object.assign(t, { pending: true, assignedBy: this.me, assignedAt: stamp(this.now) });
                this.toast(name + ' gets this in their Inbox. It stays Pending until they accept it.');
            } else if (!toOther) Object.assign(t, { pending: false, assignedBy: '', assignedAt: '' });
            t.assignee = name;
            this.fillSections(t);
            this.touch(t);
        },
        // The person it was given to answers: Accept puts it in their My tasks, Decline leaves it in the project with no one on it.
        accept(t) {
            Object.assign(t, { pending: false, assignedBy: '', assignedAt: '' });
            this.fillSections(t);
            this.touch(t);
            this.toast('“' + t.title + '” is in My tasks');
        },
        decline(t) {
            Object.assign(t, { pending: false, assignedBy: '', assignedAt: '', assignee: '' });
            this.touch(t);
            this.toast('“' + t.title + '” declined. It stays in the project with no one on it');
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
        pendingDays(t) {
            // whole calendar days, like "yesterday" in the rest of the app
            const day = (d) => new Date(d.getFullYear(), d.getMonth(), d.getDate());
            return t.pending ? Math.round((day(this.now) - day(new Date(t.assignedAt))) / 864e5) : 0;
        },
        // Who it waits for and since when; past 2 days the person who gave it gets it in the morning email (BR03, BR37).
        pendingNote(t) {
            const d = this.pendingDays(t), ago = d === 0 ? 'today' : d === 1 ? 'yesterday' : d + ' days ago';
            const by = t.assignedBy ? ' by ' + (t.assignedBy === this.me ? 'you' : t.assignedBy) : ''; // unknown giver: leave "by" out
            if (t.assignee === this.me) return 'Given to you' + by + ' ' + ago + '. It stays out of My tasks and Schedule until you accept it.';
            return 'Waiting for ' + t.assignee + ' to accept. Given' + by + ' ' + ago + '.' + (d > 2 && t.assignedBy === this.me ? ' It is in your morning email.' : '');
        },
        addSubtask(t, title, over = {}) {
            title = title.trim();
            if (title) t.subtasks.push({ id: ++this.seq, title, done: false, due: '', assignee: '', ...over });
        },
    });

    // Planner and Schedule (2026-11-07): what the board, the grid (planner.js) and the calendars drawer share. `busy` holds
    // the page's calendar events (cfg.events of kind busy) with their Hide flag; `grid` is the handle planner.js sets once
    // FullCalendar is up. The real app saves through window.plannerSync (modules/planner.js); without it only the store changes.
    const toastOf = (detail) => window.dispatchEvent(new CustomEvent('app-toast', { detail }));
    Alpine.store('planner', {
        showHidden: false,
        hours: {},
        busy: [],
        inbox: [], // my Inbox items with a due date (cfg.inbox): only shown in the board's Due part, with Convert (chốt Q1)
        grid: null,
        loaded: false,
        // The Schedule page's mode: ?view= on the URL, else the one used last time, else Week
        startMode() {
            let m = new URLSearchParams(location.search).get('view');
            if (!m) {
                try {
                    m = localStorage.getItem('kairo.schedule.view');
                } catch {}
            }
            return ['day', 'week', 'month'].includes(m) ? m : 'week';
        },
        load(cfg) {
            if (this.loaded) return;
            this.loaded = true;
            this.hours = cfg.hours || {};
            this.inbox = (cfg.inbox || []).map((j) => ({ ...j, project: '', inbox: true }));
            this.busy = (cfg.events || []).filter((e) => e.extendedProps?.kind === 'busy').map((e) => {
                const p = e.extendedProps;
                const point = p.point ?? !!e.allDay; // no `point` sent: an all-day event is a deadline
                const day = e.start.slice(0, 10);
                return { id: e.id, eventId: p.eventId, title: e.title, point, hidden: !!p.hidden, converted: !!p.converted, task: p.task || null, inboxTask: p.inboxTask || null, at: p.at || '',
                    start: new Date(point ? `${day}T${p.at || '00:00'}` : e.start), end: point ? null : new Date(e.end),
                    due: day + (p.at ? 'T' + p.at : ''), code: p.code, route: p.route, source: p.source, calendar: p.sourceCode || '',
                    location: p.location || '', course: p.course || '', url: p.url || '', description: p.description || '', organizer: p.organizer || '', attendees: p.attendees || '' };
            });
        },
        find(id) {
            return this.busy.find((b) => b.id === id);
        },
        // "Hide this event": off the board and the grid, and no longer busy time. Undo, or "Show hidden" in the calendars drawer.
        async hide(b, on = true) {
            if (!b) return;
            b.hidden = on;
            try {
                await window.plannerSync?.hide(b.eventId, on);
            } catch (e) {
                b.hidden = !on;
                return toastOf({ kind: 'error', text: e.message });
            }
            toastOf(on ? { text: `Hidden “${b.title}”`, done: 'Shown again', undo: async () => {
                b.hidden = false;
                try {
                    await window.plannerSync?.hide(b.eventId, false);
                } catch (e) {
                    b.hidden = true;
                    toastOf({ kind: 'error', text: e.message });
                }
            } } : `“${b.title}” shows again`);
        },
        // A deadline-like event becomes a task of mine due when the event is (UC30); one that already is a task gives it back
        async convert(b) {
            const r = window.plannerSync ? await window.plannerSync.convert(b) : { task: Alpine.store('tasks').create({ title: b.title, due: b.due, calendar: b.calendar }), created: true };
            if (!r) return false;
            const e = this.find(b.id);
            if (e) Object.assign(e, { converted: true, task: r.task.id });
            this.inbox = this.inbox.filter((x) => x.id !== r.task.id); // an event already in the Inbox moved to My tasks
            toastOf(r.created ? `“${r.task.title}” is in My tasks` : `Already a task: “${r.task.title}”`);
            return { id: r.task.id, created: r.created };
        },
        // An Inbox item of the board's Due part goes to My tasks, like Convert in the Inbox (UC10)
        async convertInbox(t) {
            const j = window.plannerSync ? await window.plannerSync.convertInbox(t.id) : Alpine.store('tasks').create({ title: t.title, due: t.due });
            if (!j) return;
            this.inbox = this.inbox.filter((x) => x.id !== t.id);
            toastOf(`“${t.title}” is in My tasks`);
        },
        // The Unscheduled tray of Planner and Schedule (2026-11-15, one list for both): open tasks of mine with no day plan
        // from today on, no upcoming block, and not in Planner's "From previous days"
        unscheduled({ filter = { projects: [], calendars: [] }, sort = 'due' } = {}) {
            const st = Alpine.store('tasks');
            const today = iso(st.now);
            const prev = new Set(buildDays({ items: st.items, blocks: st.blocks, now: st.now, me: st.me, days: 1 }).previous.items.map((r) => r.t.id));
            const keep = (t) => (!filter.projects.length || filter.projects.includes(t.project)) && (!filter.calendars.length || filter.calendars.includes(t.calendar));
            const dueMs = (t) => +(st.dueDate(t.due) || Infinity);
            const cmp = (x, y) => (x > y) - (x < y);
            const key = { alpha: (t) => (t.title || '').toLowerCase(), project: (t) => (t.project ? st.pname(t.project).toLowerCase() : '~') }[sort];
            return st.items
                .filter((t) => t.assignee === st.me && t.status !== 'done' && !t.pending && !t.inbox && !t.milestone && !(t.planned && t.planned >= today) && !st.plan(t).ahead && !prev.has(t.id) && keep(t))
                .sort((a, b) => (key && cmp(key(a), key(b))) || cmp(dueMs(a), dueMs(b)));
        },
        // Plan a task for today; it flows into today's free time on Schedule
        planToday(t) {
            const st = Alpine.store('tasks');
            const key = iso(st.now);
            const due = st.dueDate(t.due);
            if (due && due > st.now && new Date(key + 'T00:00') >= due) return toastOf({ kind: 'error', text: `Plan “${t.title}” before its due date (${st.fmtDue(t.due)})` });
            t.planned = key;
            st.touch(t);
        },
        // A task of mine from the board's + Add or a click on the grid; resolves to the task in the store (null if refused)
        async createTask(over) {
            return window.plannerSync ? window.plannerSync.createTask(over) : Alpine.store('tasks').create(over);
        },
    });

    // The Planner board (planner/partials/board): day columns rebuilt from the stores whenever they change.
    const LEN_HINT = 'Type a length like 45m or 1h 15m (5 minutes to 24 hours)';
    Alpine.data('plannerBoard', () => ({
        view: { previous: { total: 0, items: [] }, days: [] },
        dayCount: window.innerWidth < 768 ? 5 : 15, // SP: 15 days, 5 on a phone
        tray: false, // the Unscheduled tray on the right
        adding: null, // the day whose + Add box is open
        draft: { title: '', project: '', estimate: '' },
        edit: null, // the row whose length is being typed
        len: '',
        over: null, // the column a row is dragged over
        dragTask: null, // the task currently being dragged (for BR30 column dimming)
        fmt: fmtMins,
        clock,
        init() {
            const st = Alpine.store('tasks');
            const pl = Alpine.store('planner');
            st.splitPanel = false;
            pl.load(JSON.parse(this.$el.closest('[data-planner]').dataset.planner));
            Alpine.effect(() => (this.view = buildDays({ items: st.items, inbox: pl.inbox, blocks: st.blocks, busy: pl.busy, hours: pl.hours, now: st.now, me: st.me, showHidden: pl.showHidden, days: this.dayCount })));
            // The last column in view adds 7 days, like SP's planner.service.ts (loadMoreDays); watched again after each render
            const io = new IntersectionObserver((es) => es.some((e) => e.isIntersecting) && (this.dayCount += 7), { root: this.$refs.days, rootMargin: '0px 200px 0px 0px' });
            const watchLast = () => this.$nextTick(() => {
                io.disconnect();
                const last = this.$refs.days?.querySelector('[data-last]');
                if (last) io.observe(last);
            });
            watchLast();
            this.$watch('view', watchLast);
        },
        // Projects a new task can go in: mine as Owner or Editor, not archived
        get projects() {
            return Alpine.store('tasks').projects.filter((p) => ['owner', 'editor'].includes(p.role) && !p.archived);
        },
        // BR30: whether day column `key` starts at or after the dragged task's future due date
        offDay(key) {
            const st = Alpine.store('tasks');
            const due = this.dragTask && st.dueDate(this.dragTask.due);
            return Boolean(due && due > st.now && new Date(key + 'T00:00') >= due);
        },
        open(key) {
            this.adding = key;
            this.draft = { title: '', project: '', estimate: '' };
        },
        // Enter adds the task and keeps the box open for the next one
        async add(key) {
            const title = this.draft.title.trim();
            const estimate = parseMins(this.draft.estimate);
            if (!title) return;
            if (Number.isNaN(estimate) || (estimate !== null && (estimate < 5 || estimate > 1440))) return toastOf({ kind: 'error', text: LEN_HINT });
            // the title stays when the server refuses, so it can be fixed and sent again
            if (await Alpine.store('planner').createTask({ title, project: this.draft.project, planned: key, estimate })) Object.assign(this.draft, { title: '', estimate: '' });
        },
        // Độ dài hiện trên dòng: khối giờ theo khối, sự kiện bận theo sự kiện, việc theo ước lượng (estimate)
        lenOf(r) {
            return r.kind === 'block' || r.kind === 'busy' ? r.mins : r.t && !r.t.inbox && !r.t.milestone ? r.t.estimate : null;
        },
        lenEditable(r) {
            return r.kind === 'block' ? !!r.id : r.kind === 'task' && !r.t.milestone && r.t.status !== 'done';
        },
        editLen(r) {
            this.edit = r.key;
            this.len = fmtMins(this.lenOf(r));
        },
        // A task's estimate, or a block's length (its end moves, saved directly or through the grid)
        saveLen(r) {
            if (this.edit !== r.key) return; // Enter then blur
            this.edit = null;
            const st = Alpine.store('tasks');
            const m = parseMins(this.len);
            if (m === null && r.kind === 'task') return r.t.estimate !== null && ((r.t.estimate = null), st.touch(r.t));
            if (!(m >= 5 && m <= 1440)) return toastOf({ kind: 'error', text: LEN_HINT });
            if (r.kind === 'block') {
                const grid = Alpine.store('planner').grid;
                if (grid) return grid.resize(r.id, m);
                const b = st.blocks.find((x) => String(x.id) === String(r.id));
                if (!b) return;
                const start = new Date(b.start), end = new Date(+start + m * 60000), old = b.end;
                const due = st.dueDate(r.t.due);
                if (due && due > st.now && end > due) return toastOf({ kind: 'error', text: `“${r.t.title}” is due ${st.fmtDue(r.t.due)}: plan it to end before then` });
                b.end = end.toISOString();
                return window.plannerSync?.move({ id: b.id, start, end }, () => (b.end = old));
            }
            if (r.t.estimate !== m) (r.t.estimate = m), st.touch(r.t);
        },
        canDrag(r) {
            return (r.kind === 'task' || (r.kind === 'block' && !!r.id)) && r.t.status !== 'done' && !r.t.inbox && !r.t.milestone; // Inbox: sort it first
        },
        drag(e, r) {
            this.dragTask = r.t || null;
            e.dataTransfer.setData('text/plain', JSON.stringify(r.kind === 'block' ? { block: r.id } : { task: r.t.id }));
            e.dataTransfer.effectAllowed = 'move';
        },
        // A task (a row of the board, Due or Unscheduled) gets planned for that day; a block moves there at the same time
        drop(e, key) {
            this.over = null;
            this.dragTask = null;
            let p;
            try {
                p = JSON.parse(e.dataTransfer.getData('text/plain'));
            } catch {
                return;
            }
            const st = Alpine.store('tasks');
            if (p.block) {
                const grid = Alpine.store('planner').grid;
                if (grid) return grid.moveDay(p.block, key);
                const b = st.blocks.find((x) => String(x.id) === String(p.block));
                if (!b) return;
                const oldStart = b.start, oldEnd = b.end, s = new Date(b.start), dur = new Date(b.end) - s;
                s.setFullYear(+key.slice(0, 4), +key.slice(5, 7) - 1, +key.slice(8, 10));
                if (+s === +new Date(oldStart)) return;
                const end = new Date(+s + dur);
                const t = st.get(b.task), due = t && st.dueDate(t.due);
                if (due && due > st.now && end > due) return toastOf({ kind: 'error', text: `“${t.title}” is due ${st.fmtDue(t.due)}: plan it to end before then` });
                b.start = s.toISOString();
                b.end = end.toISOString();
                return window.plannerSync?.move({ id: b.id, start: s, end }, () => {
                    b.start = oldStart;
                    b.end = oldEnd;
                });
            }
            const t = st.get(Number(p.task));
            if (!t || t.inbox || t.planned === key) return;
            if (t.milestone) return toastOf(`“${t.title}” is a milestone: a date to reach, it needs no plan`);
            // the server's rule too (TaskService::setPlanned): the day starts before the due date, unless it is overdue
            const due = st.dueDate(t.due);
            if (due && due > st.now && new Date(key + 'T00:00') >= due) return toastOf({ kind: 'error', text: `Plan “${t.title}” before its due date (${st.fmtDue(t.due)})` });
            t.planned = key;
            st.touch(t);
        },
    }));

    // The clock moves with the page: a page left open still finds free slots from the real now and turns ended blocks
    // into "missed" (BR23, BR27). The server's now plus the time spent on the page, so the mock clock moves too.
    const skew = +Alpine.store('tasks').now - Date.now();
    setInterval(() => (Alpine.store('tasks').now = new Date(Date.now() + skew)), 60000);

    // Custom order (BR22): pos is the order in the project (shared), myPos the order in the assignee's My tasks (own).
    // The mock starts both from the order of the data.
    Alpine.store('tasks').items.forEach((t, i) => {
        t.pos ??= i;
        t.myPos ??= i;
    });

    // The rule a CHECK constraint keeps on tasks: a start date needs a due date on or after it, and a milestone has none.
    // Whatever breaks it (a due date moved before the start, cleared, a task made a milestone) drops the start date.
    Alpine.effect(() => {
        for (const t of Alpine.store('tasks').items) if (t.start && (t.milestone || !t.due || t.start.slice(0, 10) >= t.due.slice(0, 10))) t.start = '';
    });

    // The "now" bar in the top bar: the time block of an open task under way, counting down to its end. Green while
    // more than a quarter of the planned time is left, yellow after. Nothing under way: the next block. A missed block
    // only shows in Schedule. The clock starts at the page's "now" and runs from there.
    Alpine.data('nowBar', () => ({
        clock: +Alpine.store('tasks').now,
        init() {
            const from = Date.now() - this.clock;
            const id = setInterval(() => (this.clock = Date.now() - from), 1000);
            this.destroy = () => clearInterval(id);
        },
        get plan() {
            const st = Alpine.store('tasks');
            return st.blocks
                .map((b) => ({ t: st.get(b.task), start: +new Date(b.start), end: +new Date(b.end) }))
                .filter((b) => b.t && b.t.status !== 'done' && b.end > this.clock);
        },
        get active() {
            return this.plan.filter((b) => b.start <= this.clock).sort((a, b) => a.end - b.end);
        },
        get next() {
            return this.plan.filter((b) => b.start > this.clock).sort((a, b) => a.start - b.start)[0] || null;
        },
        get cur() {
            return this.active[0] || null;
        },
        get share() {
            const b = this.cur;
            return b ? (b.end - this.clock) / (b.end - b.start) : 0;
        },
        get left() {
            const s = Math.max(0, Math.floor((this.cur.end - this.clock) / 1000));
            const p = (n) => String(n).padStart(2, '0');
            return `${Math.floor(s / 3600)}:${p(Math.floor(s / 60) % 60)}:${p(s % 60)}`;
        },
        get nextAt() {
            const d = new Date(this.next.start);
            const time = `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
            return d.toDateString() === new Date(this.clock).toDateString() ? time : `${MONTHS[d.getMonth()].slice(0, 3)} ${d.getDate()}, ${time}`;
        },
    }));

    // A small floating panel next to its trigger: closes on outside click and Escape, and opens upwards when
    // there is no room below (rows near the bottom of a list).
    // The panel is position: fixed so no scrolling parent (a list, the details panel) can clip it. It opens below the
    // trigger on its left edge (or its right edge for `right`), flips above when there is no room below, and is kept
    // inside the window. Scrolling or resizing closes it (see the popover and date picker templates).
    const place = (c, tries = 0) => {
        const p = c.$refs.pop;
        if (!p) return;
        // x-show only displays the panel on the next animation frame: measure it once it is there.
        if (!p.offsetWidth) return tries < 3 && requestAnimationFrame(() => c.open && place(c, tries + 1));
        const a = c.$root.getBoundingClientRect();
        const w = p.offsetWidth;
        const h = p.offsetHeight + (c.extraH || 0); // bộ chọn ngày: tính cả mục Repeats có thể bật thêm
        const left = Math.max(8, Math.min(c.right ? a.right - w : a.left, innerWidth - w - 8));
        const below = innerHeight - a.bottom - 14;
        const above = a.top - 14;
        // Chọn hướng một lần lúc mở. Bật lên trên thì neo mép dưới (bottom) để bảng cao lên hay thấp đi chỉ giãn lên trên,
        // không nhảy.
        // Không đủ chỗ cả trên lẫn dưới cho bản dài nhất (bộ chọn ngày: kể cả mục Repeats): đặt bảng trong cửa sổ sao cho bản dài
        // nhất vẫn nằm trọn, sát nút mở nhất có thể; không cuộn bên trong (người dùng chốt)
        if (h > below && h > above) {
            const top = Math.max(8, Math.min(a.bottom + 6, innerHeight - h - 8));
            c.pos = `top:${top}px;left:${left}px`;
            return;
        }
        const up = h > below;
        c.pos = (up ? `bottom:${innerHeight - a.top + 6}px` : `top:${a.bottom + 6}px`) + `;left:${left}px`;
    };

    Alpine.data('popover', (opts = {}) => ({
        open: false,
        pos: '',
        right: opts.right === true,
        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            this.$dispatch('popover-open', this.$root); // Đợt 26: popup khác (popover, date picker) tự đóng
            this.$nextTick(() => place(this));
        },
        close() {
            this.open = false;
        },
    }));

    // Task details width (plan 4): drag the left edge from 440px to half the window; this browser keeps it (storage may
    // be off, then 440px). `full`: full screen, laid out as `layout` (Asana's view menu, kept in this browser):
    // wide = two columns (plan 8), narrow = one centred column, desc = only the title and the description.
    const PANEL_KEY = 'kairo.panel.w';
    const LAYOUT_KEY = 'kairo.panel.layout';
    Alpine.data('panelSize', () => ({
        w: 440,
        full: false,
        layout: 'wide',
        init() {
            try {
                this.w = this.fit(+localStorage.getItem(PANEL_KEY) || 440);
                this.layout = ['wide', 'narrow', 'desc'].find((l) => l === localStorage.getItem(LAYOUT_KEY)) || 'wide';
            } catch {}
        },
        get wide() {
            return this.full && this.layout === 'wide';
        },
        get descOnly() {
            return this.full && this.layout === 'desc';
        },
        setLayout(l) {
            this.layout = l;
            try {
                localStorage.setItem(LAYOUT_KEY, l);
            } catch {}
        },
        fit(w) {
            return Math.round(Math.max(440, Math.min(w, innerWidth / 2)));
        },
        vw: innerWidth, // so the 50vw limit follows a resized window
        get style() {
            return this.full ? {} : { width: `${Math.round(Math.max(440, Math.min(this.w, this.vw / 2)))}px` };
        },
        keep() {
            try {
                localStorage.setItem(PANEL_KEY, this.w);
            } catch {}
        },
        nudge(d) {
            this.w = this.fit(this.w + d);
            this.keep();
        },
        grab(e) {
            if (e.button !== 0) return;
            e.preventDefault();
            const move = (ev) => (this.w = this.fit(innerWidth - ev.clientX));
            const up = () => {
                removeEventListener('pointermove', move);
                removeEventListener('pointerup', up);
                removeEventListener('pointercancel', up);
                document.body.style.cursor = '';
                this.keep();
            };
            document.body.style.cursor = 'col-resize';
            addEventListener('pointermove', move);
            addEventListener('pointerup', up);
            addEventListener('pointercancel', up);
        },
    }));

    // Date (and optional time) picker (plan 2, like Asana's). The value is one string, '' | 'YYYY-MM-DD' |
    // 'YYYY-MM-DDTHH:MM', bound with x-model; every pick applies at once. With `task` (the due date of a task) it also
    // sets the start date (date only, BR06; none for a milestone) and shows the range (decision 2026-10-28). The box in
    // focus (edge) takes the next day picked. "Today" is today in the Profile's time zone (taskState.tz).
    const SLOTS = Array.from({ length: 48 }, (_, i) => `${pad(Math.floor(i / 2))}:${i % 2 ? '30' : '00'}`);
    Alpine.data('datePicker', (opts = {}) => ({
        value: '',
        open: false,
        pos: '',
        right: opts.right === true,
        withTime: opts.time !== false,
        allowPast: opts.past !== false,
        max: opts.max || null, // () => 'YYYY-MM-DD', the last day that can be picked
        task: opts.task || null, // () => the task whose start date this picker also edits
        planTask: opts.planTask || null, // () => the task whose Planned date/time this picker edits
        slots: SLOTS,
        draft: { date: '', time: '', timeOn: false, start: '', startTime: '', hasStart: false, edge: 'due' },
        year: 0,
        month: 0,

        // Now as the wall clock of the Profile's time zone (the browser's when it has none)
        nowDate() {
            const st = Alpine.store('tasks');
            const n = new Date(st.now);
            if (!st.tz) return n;
            try {
                const p = Object.fromEntries(new Intl.DateTimeFormat('en-US', { timeZone: st.tz, hourCycle: 'h23', year: 'numeric', month: 'numeric', day: 'numeric', hour: 'numeric', minute: 'numeric' }).formatToParts(n).map((x) => [x.type, +x.value]));
                return new Date(p.year, p.month - 1, p.day, p.hour, p.minute);
            } catch {
                return n;
            }
        },
        addDays(n) {
            const d = this.nowDate();
            d.setDate(d.getDate() + n);
            return iso(d);
        },
        get today() {
            return this.addDays(0);
        },
        get tomorrow() {
            return this.addDays(1);
        },
        get monthLabel() {
            return `${MONTHS[this.month]} ${this.year}`;
        },
        // 6 weeks, from the first day of the week (Settings › Display); out: a day of the month before or after.
        get grid() {
            const lead = (new Date(this.year, this.month, 1).getDay() - weekStart() + 7) % 7;
            return Array.from({ length: 42 }, (_, i) => {
                const d = new Date(this.year, this.month, i - lead + 1);
                return { day: d.getDate(), iso: iso(d), out: d.getMonth() !== this.month };
            });
        },
        // A date field that was never set has no value yet, so read it as ''.
        get parts() {
            const v = this.value || '';
            return { date: v.slice(0, 10), time: v.length > 10 ? v.slice(11, 16) : '' };
        },
        // "Today", "Tomorrow 09:00", "Oct 25"
        get label() {
            const { date, time } = this.parts;
            if (!date) return '';
            const [y, m, d] = date.split('-').map(Number);
            const day = date === this.today ? 'Today' : date === this.tomorrow ? 'Tomorrow' : `${MONTHS[m - 1].slice(0, 3)} ${d}${y === this.nowDate().getFullYear() ? '' : ' ' + y}`;
            return time ? `${day} ${time}` : day;
        },
        // "Oct 24, 17:00", the same style as the Due date column
        get short() {
            return Alpine.store('tasks').fmtDue(this.value);
        },
        get canStart() {
            const t = this.task && this.task();
            return !!t && !t.milestone;
        },
        // Đợt 10: a milestone has its Due date box and, always under it, its Due time list; no Start date, no clock button
        get isMs() {
            return !!(this.task && this.task()?.milestone);
        },
        // Đợt 9: việc nào có hạn cũng lặp được, kể cả việc con (máy chủ bỏ lặp khi bỏ hạn)
        get canRepeat() {
            return !!(this.task && this.task());
        },
        setRepeat(v) {
            const t = this.task && this.task();
            if (t) t.repeat = v;
        },
        // Chỗ dành sẵn cho mục Repeats khi chưa bật, để place() chọn hướng một lần lúc mở, bật lên không phải nhảy
        get extraH() {
            return this.canRepeat && !this.rep.kind ? 150 : 0;
        },
        // Chuỗi lặp (TaskService::REPEAT_RULE) tách ra: kind, days (0 = CN) của weekly, n của periodic
        get rep() {
            const [kind = '', arg = ''] = ((this.task && this.task()?.repeat) || '').split(':');
            return { kind, days: kind === 'weekly' ? arg.split(',').map(Number) : [], n: kind === 'periodic' ? +arg : 0 };
        },
        dow() {
            return new Date(`${this.draft.date || this.today}T00:00`).getDay();
        },
        // Nút lặp ở chân: bật thì Weekly vào thứ của hạn (như Asana), chưa có hạn thì lấy hôm nay; tắt thì bỏ lặp
        toggleRepeat() {
            if (this.rep.kind) return this.setRepeat('');
            if (!this.draft.date) {
                this.draft.date = this.today;
                this.apply();
            }
            this.setRepeat('weekly:' + this.dow());
        },
        setRepeatKind(k) {
            this.setRepeat({ daily: 'daily', weekly: 'weekly:' + this.dow(), monthly: 'monthly', yearly: 'yearly', periodic: 'periodic:7' }[k]);
        },
        // Bỏ chọn thứ cuối cùng thì giữ lại (weekly cần ít nhất một thứ)
        toggleDay(d) {
            const s = new Set(this.rep.days);
            s.has(d) ? s.delete(d) : s.add(d);
            if (s.size) this.setRepeat('weekly:' + [...s].sort().join(','));
        },
        setPeriod(n) {
            this.setRepeat('periodic:' + Math.max(1, Math.min(999, Math.round(+n) || 1)));
        },
        // Ô lịch là một lần lặp tới (sau hạn)
        repeatHit(c) {
            const { kind, days } = this.rep;
            const d = this.draft.date;
            if (!kind || !d || c.iso <= d) return false;
            if (kind === 'daily') return true;
            if (kind === 'weekly') return days.includes(new Date(`${c.iso}T00:00`).getDay());
            if (kind === 'monthly') return c.iso.slice(8) === d.slice(8);
            return kind === 'yearly' && c.iso.slice(5) === d.slice(5);
        },

        show(date) {
            const d = date ? new Date(`${date}T00:00`) : this.nowDate();
            this.year = d.getFullYear();
            this.month = d.getMonth();
        },
        toggle() {
            if (this.open) return (this.open = false);
            const t = this.task && this.task();
            const st0 = Alpine.store('tasks');
            if (t && st0.colLocked(t.project, 'due')) return this.$dispatch('app-toast', { kind: 'error', text: st0.colHint(t.project, 'due') }); // Đợt 20
            const pt = this.planTask && this.planTask();
            if (pt) {
                const ahead = Alpine.store('tasks').plan(pt).ahead;
                const d = ahead ? iso(new Date(ahead.start)) : (this.parts.date || '');
                const tm = ahead ? `${pad(new Date(ahead.start).getHours())}:${pad(new Date(ahead.start).getMinutes())}` : '';
                // Planned: ô giờ hiện sẵn (chọn giờ là đặt khối giờ trên Schedule)
                this.draft = { date: d, time: tm, timeOn: true, start: '', startTime: '', hasStart: false, edge: 'due' };
            } else {
                const rawStart = (t && t.start) || '';
                const start = rawStart.slice(0, 10);
                const startTime = rawStart.length > 10 ? rawStart.slice(11, 16) : '';
                this.draft = { ...this.parts, timeOn: !!this.parts.time || !!startTime, start, startTime, hasStart: !!start, edge: 'due' };
            }
            this.show(this.draft.date);
            this.open = true;
            this.$dispatch('popover-open', this.$root); // Đợt 26: mỗi lúc chỉ một popup mở
            this.$nextTick(() => place(this));
        },
        // The draft becomes the value (and the task's start date) at once. A start date on or after the due date is dropped.
        apply() {
            const d = this.draft;
            const max = this.max && this.max(); // '' = không giới hạn
            if (max && d.date > max) d.date = max;
            const pt = this.planTask && this.planTask();
            if (pt) {
                if (d.date && this.withTime && d.time) {
                    this.value = '';
                    Alpine.store('tasks').scheduleAt(pt, `${d.date}T${d.time}`);
                } else {
                    this.value = d.date || '';
                    pt.planned = this.value;
                    Alpine.store('tasks').touch(pt);
                }
                return;
            }
            this.value = d.date ? (this.withTime && d.time ? `${d.date}T${d.time}` : d.date) : '';
            const t = this.task && this.task();
            if (t) {
                t.due = this.value; // directly too, so the start date never meets the old due date (the BR06 check clears it)
                t.start = d.date && d.hasStart && d.start && d.start < d.date ? (d.timeOn && d.startTime ? `${d.start}T${d.startTime}` : d.start) : '';
            }
        },
        // The start box in focus: the day is the start date (the due date moves up to it if earlier), then the due box
        // takes focus. Otherwise the day is the due date (a later start date comes down to it).
        pick(date, edge = this.draft.edge) {
            const d = this.draft;
            if (d.hasStart && edge === 'start') {
                d.start = date;
                if (!d.date || d.date < date) d.date = date;
                d.edge = 'due';
            } else {
                d.date = date;
                if (d.hasStart && d.start > date) d.start = date;
            }
            this.show(date);
            this.apply();
        },
        // "30/10/26" in a box
        dmy(date) {
            return date ? `${date.slice(8, 10)}/${date.slice(5, 7)}/${date.slice(2, 4)}` : '';
        },
        // A date typed in a box: DD/MM/YY or DD/MM/YYYY. Empty removes it; anything else puts the box back.
        typed(edge, el) {
            const text = el.value.trim();
            if (!text) return edge === 'start' ? this.removeStart() : this.clear(false);
            const m = text.match(/^(\d{1,2})[/.-](\d{1,2})[/.-](\d{2}|\d{4})$/);
            const date = m && `${m[3].length === 2 ? '20' + m[3] : m[3]}-${pad(+m[2])}-${pad(+m[1])}`;
            if (!date || iso(new Date(date + 'T00:00')) !== date || this.off({ iso: date })) return (el.value = this.dmy(edge === 'start' ? this.draft.start : this.draft.date));
            this.pick(date, edge);
        },
        addStart() {
            Object.assign(this.draft, { hasStart: true, start: '', startTime: '', edge: 'start' });
            this.$nextTick(() => this.$refs.pop.querySelector('[aria-label^="Start date"]')?.focus());
        },
        removeStart() {
            Object.assign(this.draft, { hasStart: false, start: '', startTime: '', edge: 'due' });
            this.apply();
        },
        toggleTime() {
            this.draft.timeOn = !this.draft.timeOn;
            if (!this.draft.timeOn && (this.draft.time || this.draft.startTime)) {
                this.draft.time = '';
                this.draft.startTime = '';
                this.apply();
            }
        },
        setTime(time) {
            this.draft.time = time;
            if (time && !this.draft.date) this.draft.date = this.today;
            this.apply();
        },
        setStartTime(time) {
            this.draft.startTime = time;
            this.apply();
        },
        // A day between the two ends of the range, and the ends themselves
        inRange(c) {
            const d = this.draft;
            return d.hasStart && !!d.start && c.iso > d.start && c.iso < d.date;
        },
        isEnd(c) {
            const d = this.draft;
            return c.iso === d.date || (d.hasStart && c.iso === d.start);
        },
        step(n) {
            const m = new Date(this.year, this.month + n, 1);
            this.year = m.getFullYear();
            this.month = m.getMonth();
        },
        off(c) {
            const max = this.max && this.max(); // '' = không giới hạn (việc chưa có hạn)
            return (!this.allowPast && c.iso < this.today) || (!!max && c.iso > max);
        },
        // Clear: no start date, due date or time (the ✕ of the due box keeps the picker open).
        clear(close = true) {
            const pt = this.planTask && this.planTask();
            if (pt && close) {
                Object.assign(this.draft, { date: '', time: '', start: '', startTime: '', hasStart: false, edge: 'due', timeOn: false });
                this.value = '';
                Alpine.store('tasks').clearPlan(pt);
                this.open = false;
                return;
            }
            Object.assign(this.draft, { date: '', time: '', start: '', startTime: '', hasStart: false, edge: 'due', timeOn: close ? false : this.draft.timeOn });
            this.apply();
            if (close) this.open = false;
        },
    }));

    // My tasks and a project share this component: the tabs (views), and for List and Board the sections, filter, sort,
    // group, columns, quick edit of a field in a row, add task and section, drag between groups, subtasks, fields.
    // mode 'my': my tasks (assignee is me), My tasks sections and my personal fields; mode 'project': one project.
    Alpine.data('taskView', (conf) => {
        const scope = conf.mode === 'my' ? 'my' : conf.code;
        const stored = loadViews(scope);
        const here = (cfg.pages || []).filter((p) => p.scope === scope);
        // A new place gets the default tabs, plus a Page tab for each page the mock data pins (the project's background).
        const fresh = () => [
            ...DEFAULT_TABS[conf.mode].map((type) => ({ ...newView(type), id: type })),
            ...here.filter((p) => p.pinned).map((p) => ({ ...pageView(p.id), id: 'page' + p.id })),
        ];
        // Page tabs of pages that no longer exist go (pages come back from window.taskState on every load).
        const kept = stored && stored.tabs ? stored.tabs.map(migrateTab).filter((v) => v && (v.type !== 'page' || here.some((p) => p.id === v.config.page))) : [];
        const views = kept.some((v) => v.type === 'list') ? kept : fresh();
        const def = views.some((v) => v.id === (stored || {}).def) ? stored.def : views.find((v) => v.type === 'list').id;
        const params = new URLSearchParams(location.search);
        const want = params.get('view');
        // ?view=activity and the like open a one-of-a-kind tab the place has not added yet (it is not saved until it is).
        if (VIEW_TYPES[want] && !VIEW_TYPES[want].many && (!VIEW_TYPES[want].project || conf.mode === 'project') && !views.some((v) => v.type === want)) views.push({ ...newView(want), id: want });
        const first = views.find((v) => v.id === want) || views.find((v) => v.type === want) || views.find((v) => v.id === def);
        // This component's element. A method called from inside a popover gets the popover's $root, so keep our own.
        let root;

        return {
            mode: conf.mode,
            code: conf.code || '',
            evidenceUrl: conf.evidence || '',
            act: false, // the Activity panel of the project is open (UC39)
            imp: false, // the Import CSV dialog is open (UC21)
            exp: null, // the Export CSV dialog: { rows: 'view' | 'all', cols: 'shown' | 'all', subs } (UC15)
            actWho: '', // the person Activity opens filtered to (from a Contribution row)
            types: VIEW_TYPES,
            fieldTypes: FIELD_TYPES,
            views, // the tabs, as saved
            def, // the tab that opens first ("Set as default", project only)
            activeId: first.id,
            pasteAsk: null, // Đợt 25: { key, draft, lines } while "Create N tasks?" is open
            drafts: {}, // tab id -> the config on screen: My tasks edits the saved one, a project a copy until "Save view"
            tabMenu: null,
            tabRename: null,
            tabDrag: null,
            opts: null, // Options panel page: null (closed), main, columns, filters, sorts, groups
            fieldForm: null, // Add or Edit field dialog: { id, name, type, options }
            accessForm: null, // Đợt 20: hộp Field access { f, access, editors: [nhãn] }
            fieldFor: '', // the Add field dialog was opened from Timeline > Color tasks by ('tlColor'), Group ('group') or Add subgroup ('subgroup')
            askDelete: false,
            q: '',
            searching: false,
            menu: null, // which toolbar popover is open
            adding: null, // group key whose "Add task" row is being typed in ('_top': the row above the list)
            addMs: false, // that row makes a milestone (Add task menu > Milestone, project only)
            draft: '',
            newSection: null, // { after: sectionId } while the "new section" row is open
            renaming: null,
            editing: null, // id of the task whose title is being edited in the list
            collapsed: [],
            subFlip: [], // tasks whose subtasks show the other way round from the view's setting (not saved)
            drag: null,
            over: null,
            colDrag: null,
            colOver: null, // { key, after }: where a dragged column heading would land
            colSizing: false, // a heading's edge is being dragged
            sortDrag: null, // index of the Sorts row being dragged
            listDrag: null, // key of the Board field or Timeline column being dragged in Options
            calAt: iso(new Date(window.taskState ? window.taskState.now : Date.now())), // a day inside the week or month the Calendar shows
            tray: false, // the "No date" tray of the Calendar and the Timeline
            grab: null, // the day a Calendar task was picked up by
            tlNarrow: false, // the Timeline table shows only the names
            rowOver: null, // { id, after }: the row or card a dragged task would be dropped above or below (BR22)
            tlDrag: null, // id of the task whose bar is being dragged
            tlVx: 0, // Timeline: scrollLeft and clientWidth of the scroll box (bars out of view get a < or > button)
            tlVw: 0,
            tlMenu: null, // { t, x, y }: the right-click menu of a bar or a task's row
            tlBarHot: null, // id of the bar under the pointer: its dates show on the axis (Asana)
            pick: null, // the task last clicked: stays lit (and its dates on the Timeline axis) after its panel closes, like Asana
            tlLink: null, // { x1, y1, x2, y2 } while a link is drawn from a bar
            tlSkip: false, // a bar was just dragged: the click that ends the drag does not open it
            tlGhost: null, // { id, from, to, span } the outlined bar under the pointer on the row of a task with no date
            tlHot: null, // id of the task row under the pointer: the row lights up, its bar shows its handles and dates (Asana's Gantt)
            sel: [], // Đợt 12: id các việc đang chọn (Ctrl/Cmd+click, Shift+click), như Asana; Esc không bỏ chọn, bỏ bằng ✕
            selAt: null, // việc bấm sau cùng: đầu dải của Shift+click
            bulkDue: '', // ngày của nút "Set due date" trên thanh chọn nhiều
            dueSkip: false,
            pageId: null, // a page opened from Documents (a Page tab shows its own page instead)
            linkDraft: { url: '', name: '' }, // "Add a link" in Documents
            drill: null, // Dashboard: the tasks behind a number, a bar or a cell, { title, ids } (Asana's "Chart data")
            embedSources: EMBED_SOURCES,
            embedEdit: false, // Đợt 19: panel Embed (View name, Embed link) đang mở
            embedDraft: { name: '', url: '' },
            embedErr: '',
            embedBusy: false,

            init() {
                root = this.$root;
                // Đợt 26: đang chọn việc thì bấm chỗ khác (không giữ Ctrl/Cmd/Shift: việc khác, nút bất kỳ) hay bấm chuột phải là
                // bỏ chọn; trừ thanh nổi "Selected tasks" và các menu, hộp nó mở
                const unpick = (e) => {
                    if (!this.sel.length || e.target.closest?.('[aria-label="Selected tasks"], [role=menu], [role=dialog], [x-ref=pop]')) return;
                    if (e.type === 'mousedown' && (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey)) return;
                    this.sel = [];
                };
                addEventListener('mousedown', unpick, true);
                addEventListener('contextmenu', unpick, true);
                this.openView(this.activeId);
                // ?view=documents&page=3 opens that page from Documents (a document card links to its page this way)
                const p = this.pages.find((x) => x.id === +params.get('page'));
                if (p) this.openPage(p);
                // A Viewer (or anyone in an archived project) can change a view on screen but never saves it (PUT /views)
                window.taskSync?.showTabs(this.scope, this);
                this.$watch('views', () => this.canSave && saveViews(this.scope, this));
                this.$watch('def', () => this.canSave && saveViews(this.scope, this));
                // The task details and the Options panel take the same place on the right.
                this.$watch('panel', (id) => id !== null && (this.opts = null));
                this.$watch('bulkDue', (v) => (this.dueSkip ? (this.dueSkip = false) : this.sel.length && this.bulkSetDue(v)));
            },

            // ---- tabs (D12)
            get st() {
                return this.$store.tasks;
            },
            get scope() {
                return this.mode === 'my' ? 'my' : this.code;
            },
            get active() {
                return this.views.find((v) => v.id === this.activeId) || this.views[0];
            },
            get type() {
                return this.active.type;
            },
            get cfg() {
                return this.drafts[this.activeId] || this.active.config;
            },
            // Who can save the tabs: me in My tasks, owners and editors of a project that is not archived.
            get canSave() {
                return this.mode === 'my' || this.st.canTalk(this.code);
            },
            // A project view has unsaved changes: show "Save view".
            get dirty() {
                return this.mode === 'project' && JSON.stringify(this.cfg) !== JSON.stringify(this.active.config);
            },
            openView(id) {
                const v = this.views.find((x) => x.id === id) || this.views[0];
                this.activeId = v.id;
                this.st.splitPanel = v.type === 'calendar';
                if (!this.drafts[v.id]) this.drafts[v.id] = this.mode === 'my' ? v.config : clone(v.config);
                this.tabMenu = this.menu = this.pageId = this.drill = null;
                this.embedEdit = false;
                this.embedErr = '';
                this.subFlip = [];
                this.sel = [];
                this.pick = null;
                if (!this.tooled) this.opts = null;
                if (v.type === 'timeline') this.$nextTick(() => this.navToday(false));
                history.replaceState(null, '', v.id === this.def ? location.pathname : '?view=' + v.id);
            },
            // The tabs as the server has them (rà soát L3): others' new, removed or renamed tabs; all: after a 409, their
            // configs too (a project's unsaved changes are dropped).
            takeTabs(list, def, all) {
                const mine = new Map(this.views.map((v) => [v.id, v]));
                this.views = list.map(migrateTab).filter(Boolean).map((j) => (mine.has(j.id) && !all ? Object.assign(mine.get(j.id), { name: j.name }) : j));
                this.def = def;
                if (all) this.drafts = {};
                if (all || !this.views.some((v) => v.id === this.activeId)) this.openView(this.views.some((v) => v.id === this.activeId) ? this.activeId : this.def);
            },
            // Click a tab to open it; click the open tab for its menu (like Asana).
            tabClick(v) {
                if (v.id !== this.activeId) return this.openView(v.id);
                this.tabMenu = this.tabMenu === v.id ? null : v.id;
            },
            // The + menu: List, Board, Calendar, Timeline any number of times; the others only when they were removed.
            // A one-of-a-kind view (Dashboard, Messages) stays in the menu when it is already a tab: `tab` is that
            // tab's id and picking it opens it, so people always know where to get it back after removing it.
            get addTypes() {
                return Object.entries(this.types)
                    .filter(([k, t]) => !t.project || this.mode === 'project')
                    .map(([k, t]) => ({ type: k, ...t, tab: t.many ? null : (this.views.find((v) => v.type === k) || {}).id || null }));
            },
            // A Page tab is a new page of this place, pinned: its title is the tab's name (typed in the editor).
            async addView(type) {
                if (type === 'page' && window.taskSync) {
                    const p = await window.taskSync.createPage(this.scope);
                    if (!p) return;
                    const v = pageView(p.id);
                    this.views.push(v);
                    this.menu = null;
                    this.openView(v.id);
                    return this.focusIn('[data-page-title]');
                }
                const v = type === 'page' ? pageView(this.st.addPage(this.scope).id) : newView(type);
                this.views.push(v);
                this.menu = null;
                this.openView(v.id);
                if (type === 'page') this.focusIn('[data-page-title]');
                else if (type === 'embed') this.openEmbed();
                else if (this.types[type].many) this.startTabRename(v);
            },
            // ---- Embed (Đợt 19): lưu thẳng vào tab (không qua Save view), máy chủ kiểm link rồi trả link nhúng
            openEmbed() {
                this.embedDraft = { name: this.active.name, url: this.cfg.url || '' };
                this.embedErr = '';
                this.embedEdit = true;
                this.focusIn('[data-embed-url]');
            },
            setEmbed(url, src) {
                const config = { ...this.active.config, url, src };
                this.active.config = config;
                this.drafts[this.activeId] = clone(config);
            },
            async saveEmbed() {
                const url = this.embedDraft.url.trim();
                this.embedErr = '';
                if (this.embedDraft.name.trim()) this.active.name = this.embedDraft.name.trim();
                if (!url) return this.setEmbed('', '');
                this.embedBusy = true;
                try {
                    if (!window.taskSync) throw new Error('Embeds need the real app.'); // không có máy chủ đổi link
                    const { src } = await window.taskSync.checkEmbed(url);
                    this.setEmbed(url, src);
                    this.embedEdit = false;
                } catch (e) {
                    this.embedErr = e.message;
                } finally {
                    this.embedBusy = false;
                }
            },
            deleteEmbed() {
                this.setEmbed('', '');
                this.embedDraft.url = '';
                this.embedErr = '';
            },
            // The page a Page tab shows; its title and icon are the tab's.
            pageOf(v) {
                return v.type === 'page' ? this.st.pages.find((p) => p.id === v.config.page) || null : null;
            },
            tabName(v) {
                const p = this.pageOf(v);
                return p ? p.title || 'Untitled page' : v.name;
            },
            tabIcon(v) {
                const p = this.pageOf(v);
                return p ? p.icon : v.icon;
            },
            // Pin a page to the tab bar (or open its tab), right after the open tab.
            pinPage(p) {
                const had = this.views.find((v) => v.type === 'page' && v.config.page === p.id);
                if (had) return this.openView(had.id);
                const v = pageView(p.id);
                this.views.splice(this.views.findIndex((x) => x.id === this.activeId) + 1, 0, v);
                this.openView(v.id);
                this.$dispatch('app-toast', '“' + (p.title || 'Untitled page') + '” pinned to the tabs');
            },
            pinnedTab(p) {
                return this.views.some((v) => v.type === 'page' && v.config.page === p.id);
            },
            lastList(v) {
                return v.type === 'list' && this.views.filter((x) => x.type === 'list').length < 2;
            },
            removeView(v) {
                this.tabMenu = null;
                if (this.lastList(v)) return this.$dispatch('app-toast', 'Keep at least one List view');
                this.views = this.views.filter((x) => x.id !== v.id);
                delete this.drafts[v.id];
                if (this.def === v.id) this.def = this.views.find((x) => x.type === 'list').id;
                if (this.activeId === v.id) this.openView(this.def);
                this.$dispatch('app-toast', v.type === 'page' ? '“' + this.tabName(v) + '” unpinned. It stays in Documents' : '“' + v.name + '” removed. Nothing in it was deleted: add it back with +');
            },
            setDefault(v) {
                this.def = v.id;
                this.tabMenu = null;
                this.$dispatch('app-toast', '“' + this.tabName(v) + '” now opens first for everyone in the project');
            },
            startTabRename(v) {
                this.stopEditing();
                this.tabMenu = null;
                this.tabRename = v.id;
                this.draft = this.tabName(v);
                this.focusIn('[data-tab-input]', true);
            },
            commitTabRename() {
                const v = this.views.find((x) => x.id === this.tabRename);
                const p = v && this.pageOf(v);
                if (p) {
                    p.title = this.draft.trim();
                    this.st.touch(p);
                } else if (v && this.draft.trim()) v.name = this.draft.trim();
                this.tabRename = null;
                this.draft = '';
            },
            dropTab(id) {
                const list = [...this.views];
                const from = list.findIndex((v) => v.id === this.tabDrag);
                const to = list.findIndex((v) => v.id === id);
                this.tabDrag = null;
                if (from < 0 || to < 0 || from === to) return;
                list.splice(to, 0, list.splice(from, 1)[0]);
                this.views = list;
            },
            // "Save view" (project): the changes become the view everyone sees. My tasks never needs it.
            saveView() {
                this.active.config = clone(this.cfg);
                this.menu = null;
                this.$dispatch('app-toast', 'View saved for everyone in the project');
            },
            revertView() {
                this.drafts[this.activeId] = clone(this.active.config);
                this.menu = null;
                this.subFlip = [];
            },
            // Save as a new tab: this tab goes back to its last save, the changes live on in a copy.
            saveAsNewTab() {
                const v = newView(this.active.type);
                v.config = clone(this.cfg);
                this.drafts[this.activeId] = clone(this.active.config);
                this.views.push(v);
                this.openView(v.id);
                this.startTabRename(v);
            },

            // ---- what is shown
            // The views of tasks. Files and Pages show other things but share the toolbar's Filter, Sort, Group and Options
            // (the getters below answer for the view on screen); an open page has the editor's toolbar instead.
            get forTasks() {
                return ['list', 'board', 'calendar', 'timeline'].includes(this.type);
            },
            // Documents has the toolbar too, but not while one of its pages is open in the editor.
            get tooled() {
                return this.forTasks || (this.type === 'documents' && !this.page);
            },
            // Calendar and Timeline place tasks by date: no Sort or Group, a zoom, a "No date" tray.
            get dated() {
                return this.type === 'calendar' || this.type === 'timeline';
            },
            get project() {
                return this.st.project(this.code) || {};
            },
            get tasks() {
                const { items, me } = this.st;
                // Việc con (Đợt 5) có dòng riêng ở My tasks; ở dự án chỉ hiện dưới việc cha
                return items.filter((t) => (this.mode === 'my' ? t.assignee === me && !t.pending : t.project === this.code && !t.parent));
            },
            get sectionField() {
                return this.st.sectionField(this.scope);
            },
            get skey() {
                return this.sectionField.id;
            },
            get sections() {
                return this.sectionField.options;
            },
            get customFields() {
                return this.st.scopeFields(this.scope).filter((f) => !f.system);
            },
            // Link from the Planned cell to Schedule: that day when the task has a block, else the week.
            planHref(t) {
                const d = this.st.plan(t).date;
                return `${conf.schedule}?view=${d ? 'day&date=' + d : 'week'}`;
            },
            toggleMenu(m) {
                this.menu = this.menu === m ? null : m;
            },
            toggle(list, v) {
                this[list] = flip(this[list], v);
            },

            // ---- filters: quick filters, then the rows of "Add filter" (filterDefs), each an operator and its choices.
            // Documents: the kind, the source, who attached it and (My tasks) the project.
            get quickFilters() {
                if (this.type === 'documents') return [['page', 'Pages', 'notebook-pen'], ['image', 'Images', 'image'], ['pdf', 'PDFs', 'file-text'], ['file', 'Files', 'file'], ['link', 'Links', 'link']];
                const q = [['incomplete', 'Incomplete tasks', 'circle'], ['completed', 'Completed tasks', 'circle-check']];
                if (this.mode === 'project') q.push(['mine', 'Just my tasks', 'user']);
                return [...q, ['week', 'Due this week', 'calendar'], ['nextweek', 'Due next week', 'calendar-range']];
            },
            // What "Add filter" offers (Asana's list, Đợt 3). kind: option (chips), date (presets or a range) or status (one of
            // two); ops: the operators the row's menu shows.
            get filterDefs() {
                const optOps = ['is', 'not', 'empty', 'notEmpty'];
                const opt = (key, label, icon, options, ops = optOps) => ({ key, label, icon, kind: 'option', ops, options });
                const date = (key, label, icon, presets = 'ahead') => ({ key, label, icon, kind: 'date', ops: Object.keys(FILTER_OPS), presets: DATE_PRESETS[presets] });
                const defs = (fields) => fields.filter((f) => f.type.endsWith('select') || f.type === 'date').map((f) => (f.type === 'date' ? date(f.id, f.name, 'calendar') : opt(f.id, f.name, FIELD_TYPES[f.type].icon, f.options)));
                const projectOpt = opt('project', 'Project', 'folder-kanban', [{ id: '', name: 'Only me' }, ...this.st.projects.map((p) => ({ id: p.code, name: p.name, color: p.route }))], ['is', 'not']);
                if (this.type === 'documents')
                    return [
                        opt('kind', 'Attachment type', 'file', Object.entries(KIND_NAMES).map(([id, name]) => ({ id, name })), ['is', 'not']),
                        opt('source', 'Attachment source', 'folder', this.sources, ['is', 'not']),
                        opt('by', 'Attached by', 'user', this.docPeople.map((n) => ({ id: n, name: n })), ['is', 'not']),
                        opt('category', 'Category', 'tag', this.catNames.map(([name, color]) => ({ id: name, name, color }))),
                        ...(this.mode === 'my' ? [projectOpt] : []),
                    ];
                const base =
                    this.mode === 'my'
                        ? projectOpt
                        : opt('assignee', 'Assignee', 'user', [...this.st.members(this.code).map((n) => ({ id: n, name: n })), { id: '', name: 'Unassigned' }]);
                const creators = [...new Set(this.tasks.map((t) => t.createdBy).filter(Boolean))].sort().map((n) => ({ id: n, name: n }));
                return [
                    { key: 'status', label: 'Completion status', icon: 'circle-check', kind: 'status', ops: [], options: [{ id: 'incomplete', name: 'Incomplete tasks' }, { id: 'completed', name: 'Completed tasks' }] },
                    base,
                    date('start', 'Start date', 'calendar-range'),
                    date('due', 'Due date', 'calendar'),
                    opt('createdBy', 'Created by', 'user', creators, ['is', 'not']),
                    date('created', 'Created on', 'calendar-clock', 'behind'),
                    date('modified', 'Last modified on', 'pencil', 'behind'),
                    date('completed', 'Completed on', 'circle-check', 'behind'),
                    opt('type', 'Task type', 'diamond', [{ id: 'task', name: 'Tasks' }, { id: 'milestone', name: 'Milestones' }], ['is', 'not']),
                    ...defs(this.st.scopeFields(this.scope)),
                ];
            },
            // The rows in the order they were added (like Asana).
            // shortcut: JS lists integer-like keys (field ids) first, so field rows go on top; keep an order list if that matters.
            get filterRows() {
                const defs = this.filterDefs;
                return Object.keys(this.cfg.filters).map((k) => defs.find((d) => d.key === k)).filter(Boolean);
            },
            // One per quick filter and per row that filters something (Asana counts rows, not values)
            get activeFilters() {
                return this.cfg.quick.length + this.filterRows.filter((d) => ruleActive(this.cfg.filters[d.key])).length;
            },
            opLabel(op) {
                return FILTER_OPS[op];
            },
            rule(key) {
                return filterRule(this.cfg.filters[key]);
            },
            // Change part of a row (op, v, date, from, to); an old list row becomes { op, v } on the first change.
            setRule(key, part) {
                this.cfg.filters[key] = { ...this.rule(key), ...part };
            },
            toggleQuick(k) {
                this.cfg.quick = flip(this.cfg.quick, k);
            },
            addFilter(key) {
                const d = this.filterDefs.find((x) => x.key === key);
                this.cfg.filters[key] = { op: 'is', v: d && d.kind === 'status' ? ['incomplete'] : [] };
            },
            removeFilter(key) {
                delete this.cfg.filters[key];
            },
            // Completion status holds one choice; the other rows any number.
            toggleFilter(key, id) {
                const d = this.filterDefs.find((x) => x.key === key);
                this.setRule(key, { v: d && d.kind === 'status' ? [id] : flip(this.rule(key).v, id) });
            },
            clearFilters() {
                this.cfg.quick = [];
                this.cfg.filters = {};
                this.q = '';
            },
            match(t) {
                if (this.q && !t.title.toLowerCase().includes(this.q.toLowerCase())) return false;
                const quick = this.cfg.quick;
                const inc = quick.includes('incomplete');
                const comp = quick.includes('completed');
                if (inc && !comp && t.status === 'done') return false;
                if (comp && !inc && t.status !== 'done') return false;
                if (quick.includes('mine') && t.assignee !== this.st.me) return false;
                const ranges = [];
                const mon = mondayOf(this.st.now);
                const week = (n) => [new Date(mon.getTime() + n * 7 * DAY), new Date(mon.getTime() + (n + 1) * 7 * DAY)];
                if (quick.includes('week')) ranges.push(week(0));
                if (quick.includes('nextweek')) ranges.push(week(1));
                if (ranges.length) {
                    const d = this.st.dueDate(t.due);
                    if (!d || !ranges.some(([a, b]) => d >= a && d < b)) return false;
                }
                const own = { project: t.project, assignee: t.assignee, status: t.status === 'done' ? 'completed' : 'incomplete', start: t.start, due: t.due, createdBy: t.createdBy, created: t.createdAt, modified: t.updatedAt, completed: t.completedAt, type: t.milestone ? 'milestone' : 'task' };
                return this.rowsMatch((k) => (k in own ? own[k] : t.values[k]));
            },
            // Every row must hold: an item's value (get(key) reads it) against the row's operator and choices.
            rowsMatch(get) {
                const today = iso(this.st.now);
                return this.filterRows.every((d) => (d.kind === 'date' ? matchDate(this.cfg.filters[d.key], get(d.key), today) : matchOptions(this.cfg.filters[d.key], get(d.key))));
            },

            // ---- sort (plan 6): rules { key, dir }, the first decides and the next ones break ties; none = Custom order
            // (the drag order). The built-in columns, then fields (by option order for a single-select). Documents keeps one
            // choice of its own three (its first is the default).
            // [key, label] in menu order (see groupList)
            get sortList() {
                if (this.type === 'documents') return [['new', 'Newest first'], ['old', 'Oldest first'], ['name', 'Name'], ['by', 'Attached by'], ['category', 'Category'], ...(this.mode === 'my' ? [['project', 'Project']] : [])];
                const built = [['start', 'Start date'], ['due', 'Due date'], ['alpha', 'Alphabetical'], this.mode === 'my' ? ['project', 'Project'] : ['assignee', 'Assignee'], ['created', 'Created on'], ['modified', 'Last modified on'], ['completed', 'Completed on']];
                return [...built, ...[this.pointsField, ...this.customFields].filter((f) => f && f.type !== 'multi_select').map((f) => [f.id, f.name])];
            },
            get sorts() {
                return Object.fromEntries(this.sortList);
            },
            // A tab saved before multi-level sort holds one key ('custom' = none).
            get sortRules() {
                const v = this.cfg.sort;
                const list = Array.isArray(v) ? v : v && v !== 'custom' ? [{ key: v, dir: 'asc' }] : [];
                return list.filter((r) => r && this.sorts[r.key]);
            },
            setSort(list) {
                this.cfg.sort = list.map(({ key, dir }) => ({ key, dir }));
            },
            get sortKey() {
                return (this.sortRules[0] || {}).key || (this.type === 'documents' ? 'new' : 'custom');
            },
            // Sorted some other way than the default: the toolbar says so.
            get sortSet() {
                return this.type === 'documents' ? this.sortKey !== 'new' : this.sortRules.length > 0;
            },
            // The sort a column heading stands for (Name is Alphabetical), or null.
            colSort(c) {
                if (this.type === 'documents') return null;
                const k = { name: 'alpha', projects: 'project' }[c.key] || c.key;
                return this.sorts[k] ? k : null;
            },
            sortDir(k) {
                return (this.sortRules.find((r) => r.key === k) || {}).dir || '';
            },
            // A click on a heading (plan 3.2): ascending (it becomes the only sort), descending, then off.
            cycleSort(k) {
                const d = this.sortDir(k);
                if (!d) this.setSort([{ key: k, dir: 'asc' }]);
                else if (d === 'asc') this.setSort(this.sortRules.map((r) => (r.key === k ? { ...r, dir: 'desc' } : r)));
                else this.setSort(this.sortRules.filter((r) => r.key !== k));
            },
            // Sorts popover: + Add sort takes the first field not used yet; a row's field can be any field not used by another.
            sortChoices(r) {
                return this.sortList.filter(([k]) => k === r.key || !this.sortRules.some((x) => x.key === k));
            },
            addSort() {
                const k = this.sortChoices({}).map(([k]) => k)[0];
                if (k) this.setSort([...this.sortRules, { key: k, dir: 'asc' }]);
            },
            changeSort(i, patch) {
                this.setSort(this.sortRules.map((r, j) => (j === i ? { ...r, ...patch } : r)));
            },
            dropSort(i) {
                const list = [...this.sortRules];
                const from = this.sortDrag;
                this.sortDrag = null;
                if (from === null || from === i) return;
                list.splice(i, 0, list.splice(from, 1)[0]);
                this.setSort(list);
            },
            // Empty values go last whichever way; ties keep the custom order.
            sorted(list) {
                const st = this.st;
                const get = (k) => {
                    const f = st.field(k);
                    const by = {
                        start: (t) => t.start || null,
                        due: (t) => (t.due ? +st.dueDate(t.due) : null),
                        alpha: (t) => t.title.toLowerCase(),
                        project: (t) => (t.project ? st.pname(t.project).toLowerCase() : null),
                        assignee: (t) => (t.assignee ? t.assignee.toLowerCase() : null),
                        created: (t) => t.createdAt,
                        modified: (t) => t.updatedAt,
                        completed: (t) => t.completedAt || null,
                    }[k];
                    if (by || !f) return by;
                    return (t) => {
                        const v = t.values[f.id];
                        if (f.type === 'single_select') return f.options.findIndex((o) => o.id === v) + 1 || null;
                        if (f.type === 'number') return v === '' || v == null ? null : +v;
                        return v ? String(v).toLowerCase() : null;
                    };
                };
                const rules = this.sortRules.map((r) => ({ get: get(r.key), d: r.dir === 'desc' ? -1 : 1 })).filter((r) => r.get);
                const pos = (t) => (this.mode === 'my' ? t.myPos : t.pos);
                return [...list].sort((a, b) => {
                    for (const r of rules) {
                        const [x, y] = [r.get(a), r.get(b)];
                        if (x === y) continue;
                        if (x === null) return 1;
                        if (y === null) return -1;
                        return (x < y ? -1 : 1) * r.d;
                    }
                    return pos(a) - pos(b);
                });
            },

            // ---- group: Sections or another single-select field (Board only groups by these), dates, people, project.
            // Files: the source or a field; Pages: a field. The first one is the default.
            // [key, label, icon] in menu order (as Asana's): field ids are numbers, which an object would list first.
            get groupList() {
                const fields = this.customFields.filter((f) => f.type === 'single_select').map((f) => [f.id, f.name, 'circle-chevron-down']);
                if (this.type === 'documents') return [['none', 'None'], ['kind', 'File type'], ['source', 'Attachment source'], ['by', 'Attached by'], ['category', 'Category'], ...(this.mode === 'my' ? [['project', 'Project']] : [])];
                if (this.type === 'board') return [['section', 'Sections', 'list'], ...fields];
                const my = this.mode === 'my';
                const built = [['start', 'Start date', 'calendar'], ['due', 'Due date', 'calendar'], ...(my ? [] : [['assignee', 'Assignee', 'user']]), ['createdBy', 'Created by', 'user'],
                    ['created', 'Created on', 'clock'], ['modified', 'Last modified on', 'clock'], ['completed', 'Completed on', 'clock'], ...(my ? [['project', 'Project', 'folder-kanban']] : [])];
                return [['section', 'Sections', 'list'], ...built, ...fields, ['none', 'None']];
            },
            get groupOptions() {
                return Object.fromEntries(this.groupList);
            },
            get groupKey() {
                return this.groupOptions[this.cfg.group] ? this.cfg.group : this.groupList[0][0];
            },
            // The toolbar badge: how many levels differ from the plain view (Sections by default, or no group at all).
            get groupCount() {
                if (this.groupKey === 'none' || (this.groupKey === this.groupList[0][0] && !this.subKey)) return 0;
                return this.subKey ? 2 : 1;
            },
            // Nothing left to clear: the state clearGroup(false) leads to.
            get groupCleared() {
                return this.groupKey === ('none' in this.groupOptions ? 'none' : this.groupList[0][0]) && !this.subKey;
            },
            get bySection() {
                return this.groupKey === 'section';
            },
            // Subgroup (plan 7; List, Board, Timeline since 2026-11-05): any other way of grouping, inside each group. Board
            // takes it from its own groupList (Sections and single-select fields), so its subgroups are swimlanes.
            get subgroupList() {
                if (!['list', 'board', 'timeline'].includes(this.type) || this.groupKey === 'none') return [];
                return this.groupList.filter(([k]) => k !== 'none' && k !== this.groupKey);
            },
            get subgroupOptions() {
                return Object.fromEntries(this.subgroupList);
            },
            get subKey() {
                return this.subgroupOptions[this.cfg.subgroup] ? this.cfg.subgroup : '';
            },
            // The single-select field a key groups by (Sections is one): dragging or adding a task sets it.
            fieldOf(key) {
                return key === 'section' ? this.sectionField : this.st.field(key) || null;
            },
            get groupField() {
                return this.fieldOf(this.groupKey);
            },
            get subField() {
                return this.subKey ? this.fieldOf(this.subKey) : null;
            },
            bucket(t) {
                const d = this.st.dueDate(t.due);
                if (!d) return 'none';
                if (t.status !== 'done' && d < this.st.now) return 'overdue';
                const mon = mondayOf(this.st.now);
                if (d < new Date(mon.getTime() + 7 * DAY)) return d.toDateString() === this.st.now.toDateString() ? 'today' : 'week';
                return d < new Date(mon.getTime() + 14 * DAY) ? 'nextweek' : 'later';
            },
            // The groups of one kind over tasks already sorted: every option of a field (even an empty one, something can be
            // dragged into it) plus "No <field>", else only the groups that have tasks. dir: custom (their own order), asc, desc.
            bucketsOf(key, all, dir) {
                const make = (defs, of) => defs.map(([key, label, color]) => ({ key, label, color, tasks: all.filter((t) => of(t) === key) }));
                const f = this.fieldOf(key);
                let g;
                if (f) {
                    const defs = f.options.map((o) => [o.id, o.name, o.color]);
                    g = make(f.system ? defs : [...defs, ['_none', 'No ' + f.name]], (t) => (f.options.some((o) => o.id === t.values[f.id]) ? t.values[f.id] : '_none'));
                } else if (key === 'due') g = make([['overdue', 'Overdue'], ['today', 'Today'], ['week', 'This week'], ['nextweek', 'Next week'], ['later', 'Later'], ['none', 'No due date']], (t) => this.bucket(t));
                else if (key === 'project') g = make([...this.st.projects.map((p) => [p.code, p.name]), ['_me', 'Only me']], (t) => t.project || '_me');
                else if (key === 'assignee') g = make([...this.st.members(this.code).map((n) => [n, n]), ['_none', 'Unassigned']], (t) => t.assignee || '_none');
                else if (key === 'createdBy') g = make([...new Set(all.map((t) => t.createdBy).filter(Boolean))].map((n) => [n, n]).concat([['_none', 'No creator']]), (t) => t.createdBy || '_none');
                else if (DATE_GROUPS[key]) {
                    const [of, none] = DATE_GROUPS[key];
                    g = make(this.dateBuckets(none), (t) => this.dateBucket(of(t, this.st)));
                } else return [{ key: 'all', label: 'All tasks', tasks: all }];
                if (!f) g = g.filter((x) => x.tasks.length);
                // groups of dates keep their time order (descending turns it round), the others go by name
                if (key === 'due' || DATE_GROUPS[key]) return dir === 'desc' ? [...g].reverse() : g;
                return dir === 'asc' || dir === 'desc' ? [...g].sort((a, b) => a.label.localeCompare(b.label) * (dir === 'desc' ? -1 : 1)) : g;
            },
            // Like Asana's date groups: days around today, then whole months, two before and two after this one.
            dateBuckets(none) {
                const now = this.st.now;
                const name = (k) => new Date(now.getFullYear(), now.getMonth() + k, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
                return [['before', 'Before ' + name(-2)], ['m-2', name(-2)], ['m-1', name(-1)], ['d30', 'Last 30 days'], ['d7', 'Last 7 days'], ['yesterday', 'Yesterday'], ['today', 'Today'],
                    ['tomorrow', 'Tomorrow'], ['n7', 'Next 7 days'], ['n30', 'Next 30 days'], ['m+1', name(1)], ['m+2', name(2)], ['after', 'After ' + name(2)], ['none', none]];
            },
            dateBucket(d) {
                return dateBucket(d, this.st.now);
            },
            // With a subgroup a group also has `subs`; its tasks are theirs, in that order. Only a field keeps empty groups:
            // the other kinds never have any, and None is always its one group. Hide empty groups: cfg.hideEmpty, cfg.subHideEmpty.
            get groups() {
                const all = this.sorted(this.tasks.filter((t) => this.match(t)));
                const groups = this.bucketsOf(this.groupKey, all, this.cfg.groupDir).filter((g) => !this.groupField || !this.cfg.hideEmpty || g.tasks.length || this.newSection?.after === g.key); // the row "Add section" types in stays
                if (!this.subKey) return groups;
                return groups.map((g) => {
                    const subs = this.bucketsOf(this.subKey, g.tasks, this.cfg.subgroupDir).filter((x) => !this.subField || !this.cfg.subHideEmpty || x.tasks.length);
                    return { ...g, subs, tasks: subs.flatMap((x) => x.tasks) };
                });
            },
            // Board with a subgroup: swimlanes, one per option of the subgroup field (even empty, a card can be dropped in),
            // across every column. cellOf: the tasks of one column in one lane, in view order.
            get boardLanes() {
                if (this.type !== 'board' || !this.subKey) return [];
                return this.bucketsOf(this.subKey, this.groups.flatMap((g) => g.tasks), this.cfg.subgroupDir).filter((x) => !this.cfg.subHideEmpty || x.tasks.length);
            },
            cellOf(g, lane) {
                return { key: lane.key, tasks: (g.subs || []).find((x) => x.key === lane.key)?.tasks || [] };
            },
            // The ✕ of the toolbar badge, the Clear button and the ✕ of the group row all come here (back to None, or to the default where there is no None).
            clearGroup(sub) {
                if (sub) return (this.cfg.subgroup = '');
                this.cfg.group = 'none' in this.groupOptions ? 'none' : this.groupList[0][0];
                this.cfg.subgroup = '';
            },
            get total() {
                return this.groups.reduce((n, g) => n + g.tasks.length, 0);
            },
            subCount(t) {
                return `${t.subtasks.filter((s) => s.done).length}/${t.subtasks.length}`;
            },

            // ---- columns (List): the view's order and switches; a column the view never saw takes its default.
            // Section is a field like the others (D2): hidden at first since the List is grouped by it. Story points
            // (project) is hidden at first too: a team that does not size its tasks never sees it.
            // Documents uses the same custom fields as the tasks of this place (a Course groups tasks, files and pages), but
            // not Section or Story points, which only tasks have.
            get columnDefs() {
                const custom = this.customFields.map((f) => ({ key: f.id, label: f.name, icon: FIELD_TYPES[f.type].icon, w: f.type === 'multi_select' ? '12rem' : '10rem', on: f.type === 'single_select', field: f }));
                if (this.type === 'documents') return Object.entries(DOC_COLUMNS).filter(([, c]) => !c.only || c.only === this.mode).map(([key, c]) => ({ key, ...c }));
                const built = Object.entries(COLUMNS).filter(([, c]) => !c.only || c.only === this.mode).map(([key, c]) => ({ key, ...c }));
                const [sec, pts] = [this.sectionField, this.pointsField];
                const points = pts ? [{ key: pts.id, label: pts.name, icon: FIELD_TYPES.number.icon, w: '8rem', field: pts }] : [];
                return [...built, { key: sec.id, label: sec.name, icon: FIELD_TYPES.single_select.icon, w: '11rem', field: sec }, ...points, ...custom];
            },
            get colList() {
                const defs = this.columnDefs;
                const saved = (this.cfg.columns || []).filter((c) => defs.some((d) => d.key === c.key));
                const rest = defs.filter((d) => !saved.some((c) => c.key === d.key)).map((d) => ({ key: d.key, show: !!d.on }));
                // px: a width set by dragging the heading's edge (plan 3.4)
                return [...saved, ...rest].map((c) => {
                    const px = c.w && clampW(c.w, COL_MIN, COL_MAX); // a width saved before the limits came in
                    return { ...defs.find((d) => d.key === c.key), show: c.show, ...(px ? { w: px + 'px', px } : {}) };
                });
            },
            get visibleCols() {
                return this.colList.filter((c) => c.show);
            },
            // Export CSV of the List (UC15, FR17): the tasks that match (or all of them), in the order on screen, with the
            // columns shown (or all); dates in ISO 8601; subtasks on their own rows after their task when asked for.
            // A cell as text: ISO dates for a CSV, or as the List writes them for Print (human)
            cellText(t, c, human = false) {
                const st = this.st;
                const ts = (v) => (!v ? '' : human ? st.fmtWhen(new Date(v)) : v.slice(0, 16));
                if (c.field) return t.values[c.key] == null || t.values[c.key] === '' ? '' : st.histValue(c.key, t.values[c.key]);
                return {
                    assignee: () => (t.assignee || '') + (t.pending ? ' (pending)' : ''),
                    due: () => (human ? (t.start ? st.fmtDue(t.start) + ' – ' : '') + st.fmtDue(t.due) : (t.start ? t.start + '/' : '') + t.due),
                    plan: () => '',
                    projects: () => (t.project ? st.pname(t.project) : ''),
                    visibility: () => st.visibility(t),
                    createdBy: () => t.createdBy,
                    created: () => ts(t.createdAt),
                    modified: () => ts(t.updatedAt),
                    completed: () => ts(t.completedAt),
                    blockedBy: () => t.blockedBy.map((id) => (st.get(id) || {}).title).join('; '),
                    blocking: () => st.items.filter((o) => o.blockedBy.includes(t.id)).map((o) => o.title).join('; '),
                    files: () => t.files.length || '',
                }[c.key]?.() ?? '';
            },
            // Đợt 25, Export or sync › Print (Asana): the tasks of this view as the List shows them (filters, sort, groups,
            // shown columns), in a printable page like printTask.
            printView() {
                const st = this.st;
                const e = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
                const cols = this.visibleCols.filter((c) => c.key !== 'plan');
                const table = (tasks) => `<table><tr><th>Name</th>${cols.map((c) => `<th>${e(c.label)}</th>`).join('')}</tr>${tasks
                    .map((t) => `<tr><td>${t.status === 'done' ? '☑' : '☐'} ${e(t.title)}</td>${cols.map((c) => `<td>${e(this.cellText(t, c, true))}</td>`).join('')}</tr>`).join('')}</table>`;
                const body = this.groupKey === 'none' ? table(this.groups.flatMap((g) => g.tasks))
                    : this.groups.map((g) => `<h2>${e(g.label)} <small>${g.tasks.length}</small></h2>${(g.subs || [g]).map((x) => (g.subs ? `<h3>${e(x.label)}</h3>` : '') + table(x.tasks)).join('')}`).join('');
                const place = this.mode === 'my' ? 'My tasks' : st.pname(this.code);
                const w = window.open('', '_blank');
                if (!w) return this.$dispatch('app-toast', 'Allow pop-ups to print');
                w.document.write(`<!doctype html><meta charset="utf-8"><title>${e(place)} · ${e(this.active.name)}</title>
<style>body{font:13px/1.45 system-ui,sans-serif;margin:24px;color:#111}h1{font-size:20px;margin:0 0 4px}.m{color:#666;margin-bottom:16px}h2{font-size:15px;margin:20px 0 6px}h3{font-size:13px;margin:12px 0 4px;color:#444}
small{color:#888;font-weight:400}table{border-collapse:collapse;width:100%}th,td{border-bottom:1px solid #ddd;padding:5px 8px;text-align:left;vertical-align:top}th{font-size:12px;color:#666;font-weight:600}</style>
<h1>${e(place)}</h1><div class="m">${e(this.active.name)} · ${e(st.fmtWhen(st.now))}</div>${body}`);
                w.document.close();
                let done = false;
                const go = () => !done && (done = true) && w.print();
                w.addEventListener('load', go);
                setTimeout(go, 500);
                this.menu = null;
            },
            exportList(o = { rows: 'view', cols: 'shown', subs: false }) {
                const st = this.st;
                const text = (t, c) => this.cellText(t, c);
                const cols = (o.cols === 'all' ? this.colList : this.visibleCols).filter((c) => c.key !== 'plan' && c.key !== 'estimate');
                const rows = o.rows === 'all' ? this.sorted(this.tasks) : this.groups.flatMap((g) => g.tasks);
                // Đợt 25: the current view, grouped: a column with each task's group ("To do › Frontend" with a subgroup)
                const grouped = o.rows === 'view' && this.groupKey !== 'none';
                const groupOf = {};
                if (grouped) for (const g of this.groups) for (const x of g.subs || [{ tasks: g.tasks }]) for (const t of x.tasks) groupOf[t.id] = x.label ? g.label + ' › ' + x.label : g.label;
                const groupHead = grouped ? this.groupOptions[this.groupKey] + (this.subKey ? ' › ' + this.subgroupOptions[this.subKey] : '') : '';
                if (window.taskSync) {
                    // The app: the server builds the file from the tasks in this order and these columns (BR12)
                    const names = [...new Set(Object.values(groupOf))];
                    window.taskSync.exportCsv({ project: this.mode === 'my' ? '' : this.code, rows: o.rows, columns: o.cols, subtasks: o.subs ? 1 : 0,
                        ids: rows.map((t) => t.id).join(','), cols: cols.map((c) => c.key).join(','),
                        ...(grouped ? { group: groupHead, gn: JSON.stringify(names), gi: rows.map((t) => names.indexOf(groupOf[t.id])).join(',') } : {}) });
                    this.menu = null;
                    return this.$dispatch('app-toast', rows.length ? `Exported ${rows.length} task${rows.length === 1 ? '' : 's'} to CSV` : 'Exported the column names only: no task matches the filters');
                }
                const place = this.mode === 'my' ? 'My tasks' : st.pname(this.code);
                const sub = (s, t) => [s.title, ...cols.map((c) => ({ assignee: s.assignee, due: s.due, completed: s.done ? 'done' : '' })[c.key] || ''), t.title];
                const g = (t) => (grouped ? [groupOf[t.id] || ''] : []);
                const lines = rows.flatMap((t) => [[t.title, ...g(t), ...cols.map((c) => text(t, c)), ...(o.subs ? [''] : [])], ...(o.subs ? t.subtasks.map((s) => { const [n, ...rest] = sub(s, t); return [n, ...g(t), ...rest] }) : [])]);
                const file = st.csv(place, [['Name', ...(grouped ? [groupHead] : []), ...cols.map((c) => c.label), ...(o.subs ? ['Parent task'] : [])], ...lines]);
                this.menu = null;
                this.$dispatch('app-toast', rows.length ? `Exported ${rows.length} task${rows.length === 1 ? '' : 's'} to ${file}` : `Exported ${file} with the column names only: no task matches the filters`);
            },
            // Đợt 25, Show row numbers: số thứ tự của việc theo thứ tự đang hiện (mọi nhóm)
            get rowNo() {
                const m = {};
                this.groups.flatMap((g) => g.tasks).forEach((t, i) => (m[t.id] = i + 1));
                return m;
            },
            get hiddenCount() {
                return this.colList.length - this.visibleCols.length;
            },
            // Name, the visible columns, then the + (add field) column. Name fills the free space until it is resized
            // (cfg.nameW, NAME_MIN–NAME_MAX px like Asana); double-click its edge to let it fill again.
            get nameCol() {
                return this.cfg.nameW ? `${clampW(this.cfg.nameW, NAME_MIN, NAME_MAX)}px` : `minmax(${NAME_MIN}px, 1fr)`;
            },
            get gridStyle() {
                return `grid-template-columns: ${this.nameCol} ${this.visibleCols.map((c) => c.w).join(' ')} 2.75rem`;
            },
            // An object, not a string: a string :style would wipe x-show's display: none.
            get listMinWidth() {
                return { minWidth: `calc(3rem + ${this.cfg.nameW ? clampW(this.cfg.nameW, NAME_MIN, NAME_MAX) : NAME_MIN}px + 2.75rem + ${this.visibleCols.map((c) => c.w).join(' + ') || '0rem'})` };
            },
            setCols(list) {
                this.cfg.columns = list.map((c) => ({ key: c.key, show: c.show, ...(c.px ? { w: c.px } : {}) }));
            },
            toggleCol(key, show) {
                this.setCols(this.colList.map((c) => (c.key === key ? { ...c, show: show ?? !c.show } : c)));
            },
            // Drop a column on another one: the heading says before or after (its half); the Options list leaves it to moveKey.
            dropCol(key, after) {
                const from = this.colDrag;
                this.colDrag = this.colOver = null;
                this.setCols(moveKey(this.colList, from, key, after));
            },
            // Move column (heading menu): one place left or right among the shown columns.
            shiftCol(key, d) {
                const shown = this.visibleCols;
                const i = shown.findIndex((c) => c.key === key);
                const other = shown[i + d];
                if (!other) return;
                this.colDrag = key;
                this.dropCol(other.key, d > 0);
            },
            // Drag the right edge of a heading (plan 3.4): COL_MIN–COL_MAX, or NAME_MIN–NAME_MAX for Name (c = null).
            colResize(e, c) {
                if (e.button !== 0) return;
                e.preventDefault();
                const [x0, w0] = [e.clientX, e.currentTarget.parentElement.getBoundingClientRect().width];
                this.colSizing = true;
                const move = c
                    ? (ev) => this.setCols(this.colList.map((x) => (x.key === c.key ? { ...x, px: clampW(w0 + ev.clientX - x0, COL_MIN, COL_MAX) } : x)))
                    : (ev) => (this.cfg.nameW = clampW(w0 + ev.clientX - x0, NAME_MIN, NAME_MAX));
                const up = () => {
                    removeEventListener('pointermove', move);
                    removeEventListener('pointerup', up);
                    removeEventListener('pointercancel', up);
                    document.body.style.cursor = '';
                    setTimeout(() => (this.colSizing = false)); // the click that ends the drag does not sort
                };
                document.body.style.cursor = 'col-resize';
                addEventListener('pointermove', move);
                addEventListener('pointerup', up);
                addEventListener('pointercancel', up);
            },
            // Heading menu (plan 3.3): a quick filter on this column, or group by it.
            colFilter(c) {
                const k = c.key === 'projects' ? 'project' : c.key;
                return this.filterDefs.some((d) => d.key === k) ? k : null;
            },
            colGroup(c) {
                const k = c.field && c.field.system === 'section' ? 'section' : c.key === 'projects' ? 'project' : c.key;
                return this.groupOptions[k] ? k : null;
            },
            filterBy(k) {
                if (!(k in this.cfg.filters)) this.addFilter(k);
                this.menu = 'filter';
            },
            // Delete field from the heading menu: the field dialog, already asking (Undo is in its toast)
            askDeleteField(f) {
                this.openField(f);
                this.askDelete = true;
            },

            // ---- Board options (plan 9): cfg.board holds only the keys of 9.4
            get board() {
                return { cardSize: 'large', colorColumns: true, wrapTaskName: true, subtasks: 'collapsed', fields: [], ...this.cfg.board };
            },
            setBoard(patch) {
                this.cfg.board = { ...this.board, ...patch };
            },
            get cardClass() {
                return CARD_SIZES[this.board.cardSize] || CARD_SIZES.large;
            },
            // What a card shows under its name, in order: Project in My tasks, then the fields (hidden at first). Assignee and
            // Due date are always in its footer, so they are not listed (a saved key of theirs is dropped by merged).
            get cardFieldDefs() {
                const built = this.mode === 'my' ? [{ key: 'project', label: 'Project', icon: 'folder-kanban', on: true }] : [];
                const fields = [this.pointsField, ...this.customFields].filter(Boolean).map((f) => ({ key: f.id, label: f.name, icon: FIELD_TYPES[f.type].icon, field: f }));
                return [...built, ...fields];
            },
            get cardFields() {
                return merged(this.cardFieldDefs, this.board.fields);
            },
            // A field's value on a card: option pills, or the text
            cardValue(t, f) {
                const v = t.values[f.id];
                if (v == null || v === '' || (Array.isArray(v) && !v.length) || (t.milestone && f.system === 'points')) return [];
                if (f.type.endsWith('select')) return this.st.options(f, [].concat(v)).map((o) => ({ name: o.name, color: o.color }));
                return [{ name: f.type === 'date' ? this.st.fmtDue(v) : String(v), color: 0 }];
            },
            boardSubsOpen(t) {
                return (this.board.subtasks === 'expanded') !== this.subFlip.includes(t.id);
            },

            // ---- Timeline options (plan 10): its table's columns, in cfg.timeline
            get tlCols() {
                return merged(TL_COLUMNS, (this.cfg.timeline || {}).columns);
            },
            get tlShown() {
                return this.tlCols.filter((c) => c.show);
            },
            // Days from the start date (or the due date) to the due date
            duration(t) {
                const s = this.st.span(t);
                if (!s || t.milestone) return '';
                const n = dayNum(s.to) - dayNum(s.from) + 1;
                return n + (n === 1 ? ' day' : ' days');
            },

            // ---- Calendar options (plan 11): color tasks by a field with colors, narrow weekends; in cfg.calendar
            get calOpts() {
                return { colorBy: '', narrowWeekends: true, ...this.cfg.calendar };
            },
            setCal(patch) {
                this.cfg.calendar = { ...this.calOpts, ...patch };
            },
            get colorFields() {
                return [['section', this.sectionField.name], ...this.customFields.filter((f) => f.type === 'single_select').map((f) => [f.id, f.name])];
            },
            calColor(t) {
                const f = this.calOpts.colorBy && this.fieldOf(this.calOpts.colorBy);
                const o = f && f.options.find((x) => x.id === t.values[f.id]);
                return o ? o.color : null;
            },

            // ---- Timeline Layout options (2026-11-05): only Color tasks by, in cfg.timeline.colorBy; '' = Theme color (the project's ink)
            get tlOpts() {
                return { ...this.cfg.timeline, colorBy: (this.cfg.timeline || {}).colorBy || '' }; // the server saves '' as null
            },
            // Đợt 16: chế độ dời theo phụ thuộc của dự án (lưu ở máy chủ, không theo view)
            async setShift(v) {
                const before = this.project.shift || 'none';
                this.project.shift = v;
                if (window.taskSync && !(await window.taskSync.setShift(this.code, v))) this.project.shift = before;
            },
            setTl(patch) {
                this.cfg.timeline = { ...this.cfg.timeline, ...patch };
            },
            get tlColorLabel() {
                return (this.colorFields.find(([k]) => k === this.tlOpts.colorBy) || ['', 'Theme color'])[1];
            },
            // The color of the task's option in the chosen field; null keeps the project's color
            tlColor(t) {
                const f = this.tlOpts.colorBy && this.fieldOf(this.tlOpts.colorBy);
                const o = f && f.options.find((x) => x.id === t.values[f.id]);
                return o ? o.color : null;
            },

            // Show/hide lists of Options (Board fields, Timeline columns): flip a switch, drag to reorder.
            listOf(kind) {
                return kind === 'card' ? this.cardFields : this.tlCols;
            },
            setList(kind, list) {
                const v = list.map(({ key, show }) => ({ key, show }));
                if (kind === 'card') this.setBoard({ fields: v });
                else this.cfg.timeline = { ...this.cfg.timeline, columns: v };
            },
            flipIn(kind, key) {
                this.setList(kind, this.listOf(kind).map((c) => (c.key === key ? { ...c, show: !c.show } : c)));
            },
            dropIn(kind, key) {
                const from = this.listDrag;
                this.listDrag = null;
                this.setList(kind, moveKey(this.listOf(kind), from, key));
            },

            // ---- subtasks in the List (plan 2.3): the view says collapsed or expanded, the arrow on a row flips it for now
            get hasSubtasks() {
                return this.tasks.some((t) => t.subtasks.length);
            },
            subsOpen(t) {
                return (this.cfg.subtasks === 'expanded') !== this.subFlip.includes(t.id);
            },
            setSubtasks(v) {
                this.cfg.subtasks = v;
                this.subFlip = [];
            },

            // ---- fields: Add (a new field or one from the library), edit, delete. My tasks makes personal fields,
            // a project makes fields every member sees.
            // ---- Field access (Đợt 20): Chủ dự án chọn ai sửa được field (giá trị và định nghĩa)
            openAccess(f) {
                const label = (id) => this.st.people[id];
                this.accessForm = { f, access: f.access || 'all', editors: (f.editors || []).map(label).filter(Boolean) };
            },
            // Cột có sẵn Assignee, Due date (như Asana): cùng hộp, lưu vào dự án
            openColAccess(c) {
                const rule = this.st.colRule(this.code, c.key) || { access: 'all', editors: [] };
                this.openAccess({ col: c.key, name: c.label, ...rule });
            },
            // Người chọn được: Biên tập của dự án (Chủ dự án luôn sửa được, Chỉ xem không bao giờ)
            get accessEditors() {
                const p = this.st.project(this.code) || {};
                return (p.members || []).filter((n) => !(p.viewers || []).includes(n) && n !== this.st.me);
            },
            async saveAccess() {
                const { f, access, editors } = this.accessForm;
                const idOf = (n) => Object.keys(this.st.people).find((id) => this.st.people[id] === n);
                const ids = access === 'selected' ? editors.map(idOf).filter(Boolean) : [];
                if (access === 'selected' && !ids.length) return this.$dispatch('app-toast', { kind: 'error', text: 'Pick at least one editor, or choose another option.' });
                this.accessForm = null;
                if (!window.taskSync) return Object.assign(f, { access, editors: ids });
                const saved = f.col ? await window.taskSync.setColumnAccess(this.code, f.col, access, ids) : await window.taskSync.setFieldAccess(f, access, ids);
                if (saved && f.col) (this.st.project(this.code).columns ||= {})[f.col] = saved;
                else if (saved) Object.assign(f, { access: saved.access, editors: saved.editors, locked: saved.locked });
                this.$dispatch('app-toast', access === 'all' ? 'Every project member can edit ' + f.name + ' again' : f.name + ' is now locked for the others');
            },
            openField(f, name = '', tab = 'new') {
                this.menu = null;
                this.fieldFor = '';
                this.askDelete = false;
                this.fieldForm = typeof f === 'string' ? { id: '', name: name.trim(), type: f, options: [], tab } : { id: f.id, system: f.system, name: f.name, type: f.type, options: clone(f.options), tab: 'new' };
                if (this.fieldForm.type.endsWith('select') && !this.fieldForm.options.length) this.addOption(false);
                this.focusIn('[data-field-name]');
            },
            // "+ Add custom field" at the end of the Group or Subgroup dropdown (Asana): the dropdown keeps its value until the field is saved
            newGroupField(which, el) {
                el.value = which === 'group' ? this.groupKey : this.subKey;
                this.openField('single_select');
                this.fieldFor = which;
            },
            addOption(focus = true) {
                const n = this.fieldForm.options.length;
                this.fieldForm.options.push({ id: 'o' + Math.random().toString(36).slice(2, 7), name: '', color: (n % 6) + 1 });
                if (focus) this.$nextTick(() => [...root.querySelectorAll('[data-option-input]')].pop()?.focus());
            },
            saveField() {
                const form = this.fieldForm;
                const name = form.name.trim();
                if (!name) return this.focusIn('[data-field-name]');
                const options = form.type.endsWith('select') ? form.options.filter((o) => o.name.trim()).map((o) => ({ ...o, name: o.name.trim() })) : [];
                if (form.system === 'section' && !options.length) return this.$dispatch('app-toast', 'Keep at least one section');
                if (form.id) {
                    const f = this.st.field(form.id);
                    f.name = name;
                    // A value whose option was removed is cleared (on tasks and pages); a task always has a section, so it
                    // goes to the first.
                    const ok = (id) => options.some((o) => o.id === id);
                    const clear = () => this.st.valued().forEach((t) => {
                        const v = t.values[f.id];
                        if (Array.isArray(v)) t.values[f.id] = v.filter(ok);
                        else if (f.type === 'single_select' && v && !ok(v)) t.values[f.id] = f.system ? options[0].id : '';
                    });
                    if (f.system === 'section') this.saveSections(f, options, clear);
                    else (f.options = options), clear();
                    this.$dispatch('app-toast', 'Field saved');
                } else {
                    const f = this.st.addField(this.scope, { name, type: form.type, options });
                    this.showNewField(f);
                    // Added from Timeline > Color tasks by, Group or Add subgroup: use it there straight away (Asana)
                    if (f.type === 'single_select' && this.fieldFor === 'tlColor') this.setTl({ colorBy: f.id });
                    if (f.type === 'single_select' && this.fieldFor === 'group') this.cfg.group = f.id;
                    if (f.type === 'single_select' && this.fieldFor === 'subgroup') this.cfg.subgroup = f.id;
                    this.$dispatch('app-toast', this.mode === 'my' ? '“' + name + '” added. Only you see it.' : '“' + name + '” added for everyone in the project');
                }
                this.fieldForm = null;
                this.fieldFor = '';
            },
            // A new field is a visible column, and on a Board also a visible card field (there it is hidden by default)
            showNewField(f) {
                this.toggleCol(f.id, true);
                if (this.type === 'board') this.flipIn('card', f.id);
            },
            deleteField() {
                const f = this.st.field(this.fieldForm.id);
                this.st.deleteField(f);
                this.fieldForm = null;
                this.$dispatch('app-toast', '“' + f.name + '” deleted from every task');
            },
            // Saved fields not in this place yet (same name = already here)
            get libraryLeft() {
                const has = (l) => this.customFields.some((f) => f.lib === l.lib || f.name.toLowerCase() === l.name.toLowerCase());
                return this.st.library.filter((l) => !has(l));
            },
            // 2026-11-05: keep a field (name, type, options with colors) among my saved fields; the same name replaces it
            async saveFieldTemplate(f) {
                const def = { name: f.name, type: f.type, options: clone(f.options || []) };
                try {
                    const item = window.taskSync ? await window.taskSync.saveFieldTemplate(def) : { ...def, lib: f.name.toLowerCase(), hint: '' };
                    this.st.library = [...this.st.library.filter((l) => l.lib !== item.lib), item];
                    this.$dispatch('app-toast', '“' + f.name + '” saved to your fields. Add it to any project from Add field');
                } catch (e) {
                    this.$dispatch('app-toast', { kind: 'error', text: e.message });
                }
            },
            async forgetFieldTemplate(l) {
                try {
                    if (window.taskSync && l.id) await window.taskSync.forgetFieldTemplate(l.id);
                    this.st.library = this.st.library.filter((x) => x.lib !== l.lib);
                    this.$dispatch('app-toast', '“' + l.name + '” removed from your saved fields');
                } catch (e) {
                    this.$dispatch('app-toast', { kind: 'error', text: e.message });
                }
            },
            addFromLibrary(l) {
                const f = this.st.addField(this.scope, l);
                this.menu = this.fieldForm = null;
                this.showNewField(f);
                this.$dispatch('app-toast', '“' + l.name + '” added' + (l.options.length ? '' : '. Click its column name to add options'));
            },

            // ---- inline editors (one open at a time)
            // List and Board each have their own inputs; focus the one that is on screen.
            focusIn(selector, select = false) {
                // A row of a freshly grouped list can show its input a few frames later, so wait for it.
                const go = (frames) => {
                    const el = [...root.querySelectorAll(selector)].find((e) => e.offsetParent);
                    if (el) select ? el.select() : el.focus();
                    else if (frames) requestAnimationFrame(() => go(frames - 1));
                };
                this.$nextTick(() => go(30));
            },
            stopEditing() {
                this.adding = this.newSection = this.renaming = this.editing = this.tabRename = null;
                this.draft = '';
            },

            // ---- tasks
            // The toolbar "Add task": into the first group when the tasks are grouped by a field, else a row above the list.
            addTop(milestone = false) {
                if (this.type === 'calendar') {
                    this.navToday();
                    this.startAdd('d:' + this.calAt);
                } else this.startAdd(this.groupField && this.groups[0] ? this.groups[0].key : '_top');
                this.addMs = milestone;
            },
            startAdd(key) {
                this.stopEditing();
                this.addMs = false;
                this.menu = null;
                // key: a group, or `group|lane` for a cell of a Board with swimlanes
                const lane = String(key).includes('|') ? 'lane:' + String(key).split('|')[1] : null;
                this.collapsed = this.collapsed.filter((k) => k !== key && k !== lane);
                this.adding = key;
                this.focusIn('[data-add-input]');
            },
            // Where a new task goes: the open project, or mine in My tasks. A milestone in a project starts unassigned; in
            // My tasks it stays mine (a personal milestone), or it would leave the list it was added to.
            get newWhere() {
                const ms = this.addMs ? { milestone: true } : {};
                return this.mode === 'project' ? { project: this.code, assignee: '', ...ms } : ms; // BR04: a new project task has no one on it
            },
            // keep (Enter): the input stays open under the new task for the next one, like Asana; blur or Esc closes it.
            // Đợt 25 (Asana: paste tasks, one per line): 2+ lines pasted into an Add task row ask first (pasteAsk), then each
            // line is a task in that group; one toast with Undo. The draft is set aside so the blur of the row adds nothing.
            pasteTasks(e) {
                const lines = (e.clipboardData?.getData('text') || '').split(/\r?\n/).map((s) => s.trim()).filter(Boolean);
                if (lines.length < 2 || this.adding === null) return;
                e.preventDefault();
                this.pasteAsk = { key: this.adding, draft: this.draft, lines: lines.slice(0, 100) };
                this.draft = '';
            },
            pasteCreate() {
                const { key, lines } = this.pasteAsk;
                this.pasteAsk = null;
                const made = lines.map((title) => ((this.adding = key), (this.draft = title), this.addTask(false, true))).filter(Boolean);
                this.$dispatch('app-toast', { text: `Created ${made.length} tasks`, undo: () => made.forEach((t) => this.st.remove(t)), done: `Removed the ${made.length} tasks` });
            },
            pasteCancel() {
                const { key, draft } = this.pasteAsk;
                this.pasteAsk = null;
                this.adding = key;
                this.draft = draft;
                this.focusIn('[data-add-input]');
            },
            addTask(keep = false, quiet = false) {
                const key = this.adding;
                const title = this.draft.trim();
                this.adding = null;
                this.draft = '';
                if (!title || key === null) return;
                const [gk, sk] = String(key).split('|'); // sk: the swimlane of a Board cell
                const f = key === '_top' ? null : this.groupField;
                // Đợt 20: field bị khóa thì việc mới không nhận giá trị của nhóm (máy chủ sẽ từ chối)
                const values = f && !f.locked && gk !== '_none' ? { [f.id]: gk } : {};
                if (sk !== undefined && this.subField && !this.subField.locked && sk !== '_none') values[this.subField.id] = sk;
                // My tasks nhóm theo Project: thêm trong nhóm một dự án thì việc thuộc dự án đó, giao cho mình (như Asana)
                const inProject = this.mode === 'my' && this.groupKey === 'project' && gk && gk !== '_me' ? { project: gk, assignee: this.st.me } : {};
                const t = this.st.create({ title, values, ...this.newWhere, ...inProject });
                if (quiet) return t;
                const where = inProject.project ? this.st.pname(gk) : f ? (f.options.find((o) => o.id === gk) || { name: 'No ' + f.name }).name : this.sections[0].name;
                this.$dispatch('app-toast', 'Added ' + (t.milestone ? 'milestone ' : '') + '“' + title + '” to ' + where + (t.milestone ? '. Give it a due date' : ''));
                // A new milestone has no date yet: open it so the due date is the next thing to set (as from the Overview).
                if (t.milestone) this.panel = t.id;
                else if (keep) {
                    // From the toolbar row (above the list) go on at the end of the group the task went to
                    this.adding = key === '_top' ? this.groups.find((g) => g.tasks.some((x) => x.id === t.id))?.key ?? key : key;
                    this.focusIn('[data-add-input]');
                }
            },
            startEdit(t) {
                this.stopEditing();
                this.editing = t.id;
                this.draft = t.title;
                this.focusIn('[data-title-input]', true);
            },
            commitEdit(t) {
                if (this.editing !== t.id) return;
                const title = this.draft.trim();
                if (title) t.title = title;
                this.editing = null;
                this.draft = '';
            },
            // Dropped on a group (or a subgroup in it): the task takes its value of each field the list is grouped by.
            move(to, sub = null) {
                const list = this.dragged();
                this.drag = this.over = this.rowOver = null;
                if ([this.groupField, sub && this.subField].some((f) => f && f.locked)) return this.$dispatch('app-toast', this.st.lockHint([this.groupField, this.subField].find((f) => f && f.locked)));
                list.forEach((t) => {
                    if (this.groupField) this.st.setValue(t, this.groupField, to === '_none' ? '' : to);
                    if (sub && this.subField) this.st.setValue(t, this.subField, sub === '_none' ? '' : sub);
                });
            },
            // Đợt 12: kéo một việc đang chọn thì kéo cả nhóm đã chọn (theo thứ tự hàng), như Asana
            dragged() {
                const t = this.st.get(this.drag);
                if (!t) return [];
                return this.sel.length > 1 && this.sel.includes(t.id) ? this.visibleOrder.filter((x) => this.sel.includes(x.id)) : [t];
            },

            // ---- custom order (BR22): drag a row or card onto another one, or Move up / Move down from the grip menu.
            // The project order is shared, so only owners and editors change it; My tasks is mine.
            get canOrder() {
                return this.mode === 'my' || this.st.canTalk(this.code);
            },
            orderHint() {
                this.$dispatch('app-toast', `Sorted by ${this.sorts[this.sortKey]}. Clear the sort to drag tasks into your own order.`);
            },
            // Above or below the middle of the row or card under the pointer
            rowAt(e, t) {
                const r = e.currentTarget.getBoundingClientRect();
                this.rowOver = { id: t.id, after: e.clientY > r.top + r.height / 2 };
            },
            // Put t into list (the tasks of one group, in view order) at index i of the list without t.
            place(t, list, i) {
                const rest = list.filter((x) => x.id !== t.id);
                const k = this.mode === 'my' ? 'myPos' : 'pos';
                const a = rest[i - 1], b = rest[i];
                t[k] = a && b ? (a[k] + b[k]) / 2 : a ? a[k] + 1 : b ? b[k] - 1 : 0;
            },
            // s: the subgroup the target row is in (List with a subgroup)
            dropRow(target, g, s = null) {
                const moving = this.dragged();
                const after = this.rowOver && this.rowOver.after;
                this.drag = this.over = this.rowOver = null;
                if (!moving.length || moving.some((x) => x.id === target.id)) return;
                let changed = false;
                const locked = [this.groupField, s && this.subField].find((f) => f && f.locked);
                if (locked && moving.some((t) => !g.tasks.some((x) => x.id === t.id) || (s && !s.tasks.some((x) => x.id === t.id)))) return this.$dispatch('app-toast', this.st.lockHint(locked));
                moving.forEach((t) => {
                    const other = !g.tasks.some((x) => x.id === t.id);
                    const otherSub = !!s && !s.tasks.some((x) => x.id === t.id);
                    if (other && this.groupField) this.st.setValue(t, this.groupField, g.key === '_none' ? '' : g.key);
                    if (otherSub && this.subField) this.st.setValue(t, this.subField, s.key === '_none' ? '' : s.key);
                    changed = changed || other || otherSub;
                });
                if (this.sortKey !== 'custom') return changed || this.orderHint();
                // Các việc đang kéo nằm liền nhau ngay trên/dưới target, chia đều khoảng giữa hai việc đứng yên kề bên
                const k = this.mode === 'my' ? 'myPos' : 'pos';
                const rest = (s || g).tasks.filter((x) => !moving.includes(x));
                const i = rest.findIndex((x) => x.id === target.id) + (after ? 1 : 0);
                const [a, b] = [rest[i - 1], rest[i]];
                const lo = a ? a[k] : b ? b[k] - moving.length - 1 : 0;
                const hi = b ? b[k] : lo + moving.length + 1;
                moving.forEach((t, j) => (t[k] = lo + ((hi - lo) * (j + 1)) / (moving.length + 1)));
            },
            moveBy(t, g, d) {
                if (this.sortKey !== 'custom') return this.orderHint();
                const i = g.tasks.findIndex((x) => x.id === t.id) + d;
                if (i < 0 || i >= g.tasks.length) return;
                this.place(t, g.tasks, i);
                this.$nextTick(() => document.querySelector(`[data-grip="${t.id}"]`)?.focus());
            },

            // ---- Calendar (plan 2.4): tasks on their due date, a week or a month at a time, Monday first like Schedule.
            // The zoom is part of the view's config; the shown week or month is not.
            get zoom() {
                return this.cfg.zoom || 'week';
            },
            get calDays() {
                const a = new Date(this.calAt + 'T00:00');
                const first = this.zoom === 'week' ? mondayOf(a) : mondayOf(new Date(a.getFullYear(), a.getMonth(), 1));
                const last = this.zoom === 'week' ? 7 : Math.ceil((Math.round((new Date(a.getFullYear(), a.getMonth() + 1, 0) - first) / DAY) + 1) / 7) * 7;
                const today = iso(this.st.now);
                return Array.from({ length: last }, (_, i) => {
                    const d = new Date(first.getFullYear(), first.getMonth(), first.getDate() + i);
                    return { iso: iso(d), day: d.getDate(), wd: WEEKDAYS[d.getDay()], today: iso(d) === today, out: this.zoom === 'month' && d.getMonth() !== a.getMonth() };
                });
            },
            // Weekends get narrower columns, like Asana (Options > Layout options can turn it off).
            get calCols() {
                return this.calOpts.narrowWeekends ? 'grid-template-columns: repeat(5, minmax(8.5rem, 1fr)) repeat(2, minmax(7rem, 0.7fr))' : 'grid-template-columns: repeat(7, minmax(8.5rem, 1fr))';
            },
            get calTitle() {
                const days = this.calDays;
                const [a, b] = this.zoom === 'week' ? [days[0].iso, days[6].iso] : [this.calAt, this.calAt];
                const name = (s) => MONTHS[+s.slice(5, 7) - 1];
                return a.slice(0, 7) === b.slice(0, 7) ? `${name(a)} ${a.slice(0, 4)}` : `${name(a)} – ${name(b)} ${b.slice(0, 4)}`;
            },
            get zooms() {
                return this.type === 'timeline' ? { day: 'Days', week: 'Weeks', month: 'Months' } : { week: 'Week', month: 'Month' };
            },
            // Timeline: the day in the middle stays in the middle.
            setZoom(z) {
                const el = this.type === 'timeline' && this.$refs.tl;
                const mid = el && (el.scrollLeft + (el.clientWidth - this.tlLeft) / 2) / this.dayW;
                this.cfg.zoom = z;
                if (el) this.$nextTick(() => (el.scrollLeft = mid * this.dayW - (el.clientWidth - this.tlLeft) / 2));
            },
            // Calendar: the week or month before or after. Timeline: scroll a week, four weeks or a quarter.
            navStep(n) {
                if (this.type === 'timeline') return this.$refs.tl.scrollBy({ left: n * { day: 7, week: 28, month: 91 }[this.zoom] * this.dayW, behavior: reduceMotion() ? 'auto' : 'smooth' });
                const a = new Date(this.calAt + 'T00:00');
                this.calAt = iso(this.zoom === 'week' ? new Date(a.getFullYear(), a.getMonth(), a.getDate() + 7 * n) : new Date(a.getFullYear(), a.getMonth() + n, 1));
            },
            // Timeline: now a quarter of the way into the chart.
            navToday(smooth = true) {
                if (this.type !== 'timeline') return (this.calAt = iso(this.st.now));
                const el = this.$refs.tl;
                el.scrollTo({ left: this.tlNowX - (el.clientWidth - this.tlLeft) / 4, behavior: smooth && !reduceMotion() ? 'smooth' : 'auto' });
                this.tlSeen();
            },
            tlSeen() {
                const el = this.$refs.tl;
                if (el) [this.tlVx, this.tlVw] = [el.scrollLeft, el.clientWidth];
            },
            // A bar wholly out of view: -1 left of it, 1 right of it, 0 in view (or no bar)
            tlOff(t) {
                const b = this.tlBar(t);
                if (!b || !this.tlVw) return 0;
                // A milestone counts its name after the diamond (about 7px a letter), so the button never covers it
                const [x, w] = b.ms ? [b.x - 9, 36 + t.title.length * 7] : [b.x, b.w];
                return x + w < this.tlVx ? -1 : x > this.tlVx + this.tlVw - this.tlLeft ? 1 : 0;
            },
            // The grey bracket on a group's row (Asana's Gantt): from the first to the last day of its tasks with dates
            tlSpanBar(list) {
                const spans = list.map((x) => this.st.span(x)).filter(Boolean);
                if (!spans.length) return null;
                const from = spans.map((x) => x.from).sort()[0];
                const to = spans.map((x) => x.to).sort().pop();
                const fmt = (d) => this.st.fmtDue(d);
                return { x: this.tlX(from), w: this.tlX(to) - this.tlX(from) + this.dayW, label: from === to ? fmt(to) : fmt(from) + ' – ' + fmt(to) };
            },
            // Right click on a bar or a task's row: its menu at the pointer (Asana)
            tlMenuAt(e, t) {
                this.tlMenu = { t, x: Math.min(e.clientX, innerWidth - 232), y: Math.min(e.clientY, innerHeight - 300) };
            },
            async tlCopyLink(t) {
                try {
                    await navigator.clipboard.writeText(`${location.origin}${location.pathname}?task=${t.id}`);
                    this.$dispatch('app-toast', 'Task link copied');
                } catch {
                    this.$dispatch('app-toast', { kind: 'error', text: 'Could not copy to the clipboard' });
                }
            },
            // The < or > button (Asana's Gantt): scroll the bar into the middle, or its start near the left when it is too long
            tlJump(t) {
                const b = this.tlBar(t);
                const vw = this.tlVw - this.tlLeft;
                const [x, w] = b.ms ? [b.x - 9, 18] : [b.x, b.w];
                this.$refs.tl.scrollTo({ left: x - Math.max(48, (vw - w) / 2), behavior: reduceMotion() ? 'auto' : 'smooth' });
            },
            // The weeks shown, each with its tasks placed in lanes: a task covers the columns from its start date (or its due
            // date) to its due date, cut at the week's edges, and takes the first lane free on all of them. Earlier and longer
            // tasks first, then by due time (a date without a time after the timed ones).
            get calWeeks() {
                const days = this.calDays;
                const spans = this.tasks
                    .filter((t) => t.due && this.match(t))
                    .map((t) => ({ t, ...this.st.span(t) }))
                    .sort((x, y) => x.from.localeCompare(y.from) || y.to.localeCompare(x.to) || this.st.dueDate(x.t.due) - this.st.dueDate(y.t.due));
                const weeks = [];
                for (let i = 0; i < days.length; i += 7) {
                    const wk = days.slice(i, i + 7);
                    const [a, b] = [wk[0].iso, wk[6].iso];
                    const lanes = []; // the last column used in each lane
                    const items = spans
                        .filter((s) => s.from <= b && s.to >= a)
                        .map((s) => {
                            const col = s.from < a ? 0 : wk.findIndex((d) => d.iso === s.from);
                            const end = s.to > b ? 6 : wk.findIndex((d) => d.iso === s.to);
                            let lane = lanes.findIndex((last) => last < col);
                            if (lane < 0) lane = lanes.length;
                            lanes[lane] = end;
                            return { t: s.t, col, span: end - col + 1, lane, cutL: s.from < a, cutR: s.to > b };
                        });
                    weeks.push({ days: wk, items, lanes: lanes.length });
                }
                return weeks;
            },
            // Grid rows of a week: the day number (month) or a little space, one row per lane, then room for "Add task".
            calRows(w) {
                return `${this.calCols}; grid-template-rows: ${this.zoom === 'month' ? '2.25rem' : '0.375rem'} ${'auto '.repeat(w.lanes)}minmax(2.5rem, 1fr); min-height: ${this.zoom === 'month' ? '7.5rem' : '20rem'}`;
            },
            // The day under the pointer (tasks lie over the days, so look through them).
            dayAt(e) {
                const el = document.elementsFromPoint(e.clientX, e.clientY).find((x) => x.dataset && x.dataset.day);
                return el ? el.dataset.day : null;
            },
            get noDate() {
                return this.tasks.filter((t) => !t.due && this.match(t));
            },
            // Drop on a day. A task from the "No date" tray gets that due date; a task on the calendar moves so that the day it
            // was picked up by lands there (start and due date move together; a due time stays).
            dropDay(day) {
                const t = this.st.get(this.drag);
                const n = t && t.due && day ? dayNum(day) - dayNum(this.grab || t.due) : 0;
                this.drag = this.over = this.grab = null;
                if (!t || !day || (t.due && !n)) return;
                if (t.due) this.st.shiftDates(t, n);
                else t.due = day;
                this.st.touch(t);
                this.$dispatch('app-toast', '“' + t.title + (t.start ? '” now runs ' + this.st.fmtSpan(t) : '” is due ' + this.st.fmtDue(t.due)));
            },
            addOnDay(day) {
                const title = this.draft.trim();
                this.adding = null;
                this.draft = '';
                if (!title) return;
                const t = this.st.create({ title, due: day, ...this.newWhere });
                this.$dispatch('app-toast', 'Added ' + (t.milestone ? 'milestone ' : '') + '“' + title + '”, due ' + this.st.fmtDue(day));
            },

            // ---- Timeline (plan 2.5). x is in pixels from the first day drawn (tlStart, a Monday 8 weeks before this week).
            get dayW() {
                return TL_DAY_PX[this.zoom] || TL_DAY_PX.week;
            },
            get tlStart() {
                return dayNum(iso(mondayOf(this.st.now))) - 56;
            },
            // The table: the name (272px) and the columns shown; folded, the names only.
            get tlLeft() {
                return this.tlNarrow ? 260 : 272 + this.tlShown.reduce((w, c) => w + c.w, 0);
            },
            get tlWidth() {
                return TL_DAYS * this.dayW;
            },
            tlX(day) {
                return (dayNum(day) - this.tlStart) * this.dayW;
            },
            get tlNowX() {
                const n = this.st.now;
                return this.tlX(iso(n)) + ((n.getHours() * 60 + n.getMinutes()) / 1440) * this.dayW;
            },
            // Header: months over days or weeks; years over months when zoomed out. off = a weekend day.
            get tlHead() {
                const day = (i) => dayIso(this.tlStart + i);
                const mon = (i, long) => MONTHS[+day(i).slice(5, 7) - 1].slice(0, long ? 99 : 3);
                const runs = (key, label) => {
                    const out = [];
                    for (let i = 0; i < TL_DAYS; i++) {
                        const k = key(i);
                        const last = out[out.length - 1];
                        if (last && last.k === k) last.w += this.dayW;
                        else out.push({ k, x: i * this.dayW, w: this.dayW, label: label(i), off: this.zoom === 'day' && i % 7 > 4 });
                    }
                    return out;
                };
                const month = (i) => day(i).slice(0, 7);
                if (this.zoom === 'month') return { top: runs((i) => day(i).slice(0, 4), (i) => day(i).slice(0, 4)), bottom: runs(month, (i) => mon(i)) };
                const top = runs(month, (i) => mon(i, true) + ' ' + day(i).slice(0, 4));
                if (this.zoom === 'day') return { top, bottom: runs((i) => i, (i) => +day(i).slice(8)) };
                return { top, bottom: runs((i) => Math.floor(i / 7), (i) => `${+day(i).slice(8)} – ${+day(i + 6).slice(8)}`) };
            },
            // x of each Saturday (weekends are shaded when the days are wide enough to see).
            get tlWeekends() {
                return this.zoom === 'month' ? [] : Array.from({ length: Math.floor(TL_DAYS / 7) }, (_, w) => (w * 7 + 5) * this.dayW);
            },
            // Rows top to bottom with their y: a group (section by default, or what Group picks), its tasks, and its
            // "Add task" row when the group is a section or a single-select option (heights match h-10 and h-9).
            get tlRows() {
                const rows = [];
                let y = 0;
                for (const g of this.groups) {
                    rows.push({ key: 'g' + g.key, kind: 'group', g, y });
                    y += 40;
                    if (this.collapsed.includes(g.key)) continue; // folded: no task rows, so no bars or arrows for them
                    // With a subgroup: a smaller heading per subgroup (same list feeds the table and the chart, so they stay in line)
                    for (const sg of g.subs || [null]) {
                        if (sg) {
                            rows.push({ key: 'h' + g.key + '/' + sg.key, kind: 'subgroup', g, sg, y });
                            y += 36;
                            if (this.collapsed.includes(g.key + '/' + sg.key)) continue;
                        }
                        for (const t of sg ? sg.tasks : g.tasks) {
                            rows.push({ key: t.id, kind: 'task', t, g, sg, y }); // g, sg: the group and subgroup, for reordering (BR22)
                            y += 36;
                            if (!this.subsOpen(t)) continue; // Options > Subtasks: Expanded, a row and a one-day bar each
                            for (const s of t.subtasks) {
                                rows.push({ key: 's' + s.id, kind: 'sub', t, s, g, y });
                                y += 36;
                            }
                        }
                    }
                    rows.push({ key: 'a' + g.key, kind: 'add', g, y });
                    y += 36;
                }
                return rows;
            },
            // A bar from the first to the last day, or the centre of a milestone's diamond (ms); null without a due date.
            tlBar(t) {
                const s = this.st.span(t);
                if (!s) return null;
                if (t.milestone) return { ms: true, x: this.tlX(s.to) + this.dayW / 2 };
                const x = this.tlX(s.from);
                return { x, w: Math.max(this.tlX(s.to) + this.dayW - x, 6) };
            },
            // One arrow per link, from the end of the task waited for to the start of the one that waits. With room it turns
            // down right after the first task, otherwise it loops back along the row border. bad: red (conflict).
            get tlArrows() {
                const rows = new Map(this.tlRows.filter((r) => r.kind === 'task').map((r) => [r.t.id, r]));
                const ends = (r) => {
                    const b = this.tlBar(r.t);
                    return b && (b.ms ? { out: b.x + 9, in: b.x - 9, y: r.y + 18 } : { out: b.x + b.w, in: b.x, y: r.y + 18 });
                };
                const out = [];
                for (const r of rows.values()) {
                    const to = ends(r);
                    for (const id of r.t.blockedBy) {
                        const from = to && rows.has(id) && ends(rows.get(id));
                        if (!from) continue;
                        const [x1, y1, x2, y2, g] = [from.out, from.y, to.in, to.y, 8];
                        const room = x2 - x1 >= 2 * g;
                        const my = y1 + (y2 > y1 ? 18 : -18);
                        out.push({
                            key: id + '-' + r.t.id,
                            t: r.t,
                            b: rows.get(id).t,
                            d: room ? `M${x1} ${y1}H${x1 + g}V${y2}H${x2}` : `M${x1} ${y1}H${x1 + g}V${my}H${x2 - g}V${y2}H${x2}`,
                            head: `M${x2 - 6} ${y2 - 4}L${x2} ${y2}L${x2 - 6} ${y2 + 4}Z`,
                            bad: this.st.conflict(r.t, rows.get(id).t),
                        });
                    }
                }
                return out;
            },
            // Drag a bar to move it, its ends to change the start or the due date (a milestone only moves). Dates follow the
            // pointer in whole days and never cross; a due time stays.
            tlDown(e, t, edge) {
                if (!this.canOrder || e.button !== 0 || e.ctrlKey || e.metaKey) return; // Ctrl/Cmd+click chọn thanh (tlOpen)
                if (edge === 'move' && this.sel.length > 1 && this.sel.includes(t.id)) return this.tlGroupDown(e, t);
                e.preventDefault();
                const s = this.st.span(t);
                const [from0, to0, time, x0] = [dayNum(s.from), dayNum(s.to), t.due.slice(10), e.clientX];
                let n = 0;
                const move = (ev) => {
                    const k = Math.round((ev.clientX - x0) / this.dayW);
                    if (k === n) return;
                    n = k;
                    const from = edge === 'end' ? from0 : edge === 'start' ? Math.min(from0 + n, to0) : from0 + n;
                    const to = edge === 'start' ? to0 : edge === 'end' ? Math.max(to0 + n, from0) : to0 + n;
                    t.start = from < to ? dayIso(from) : '';
                    t.due = dayIso(to) + time;
                };
                const up = () => {
                    removeEventListener('pointermove', move);
                    removeEventListener('pointerup', up);
                    this.tlDrag = null;
                    if (!n) return;
                    this.tlSkip = true;
                    setTimeout(() => (this.tlSkip = false));
                    this.st.touch(t);
                    this.$dispatch('app-toast', '“' + t.title + '”: ' + this.st.fmtSpan(t));
                };
                this.tlDrag = t.id;
                addEventListener('pointermove', move);
                addEventListener('pointerup', up);
            },
            tlOpen(e, t) {
                if (!this.tlSkip) this.rowClick(e, t, false);
            },
            // Đợt 12: kéo một thanh đang chọn thì cả nhóm dời cùng số ngày. Thả xong mới kiểm: phụ thuộc mới bị ngược
            // (việc bắt đầu trước khi việc nó chờ tới hạn) hoặc hạn mới sớm hơn khối giờ sắp tới (BR25) thì cả nhóm về chỗ cũ.
            tlGroupDown(e, t) {
                e.preventDefault();
                const list = this.selTasks.filter((x) => x.due);
                const orig = list.map((x) => ({ x, start: x.start, due: x.due }));
                // Trang thật: đổi store bằng mirror (không sinh PATCH lẻ từng việc), lưu cả nhóm một lần bằng saveDates
                const sync = window.taskSync;
                const set = (x, start, due) => (sync ? (sync.mirror(x, 'start', start), sync.mirror(x, 'due', due)) : ((x.start = start), (x.due = due)));
                const put = (k) =>
                    orig.forEach((o) => {
                        const c = { start: o.start, due: o.due };
                        if (k) this.st.shiftDates(c, k);
                        set(o.x, c.start, c.due);
                    });
                let moved = []; // Đợt 16: việc chờ ngoài nhóm bị dời theo
                const save = async (k) => {
                    put(k);
                    if (!sync) return list.forEach((x) => this.st.touch(x)), true;
                    const res = await sync.saveDates(list, k !== 0);
                    if (res) return k ? (moved = res) : await sync.restoreShifted(moved), true;
                    put(k ? 0 : n); // máy chủ từ chối: về như trước lần lưu này
                    return false;
                };
                const before = this.depClashes(list);
                const x0 = e.clientX;
                let n = 0;
                const move = (ev) => {
                    const k = Math.round((ev.clientX - x0) / this.dayW);
                    if (k !== n) put((n = k));
                };
                const up = () => {
                    removeEventListener('pointermove', move);
                    removeEventListener('pointerup', up);
                    this.tlDrag = null;
                    if (!n) return;
                    this.tlSkip = true;
                    setTimeout(() => (this.tlSkip = false));
                    const why = this.groupProblem(list, before);
                    if (why) {
                        put(0);
                        return this.$dispatch('app-toast', { kind: 'error', text: why + ' No task was moved.' });
                    }
                    save(n).then((ok) => ok && this.$dispatch('app-toast', {
                        text: `${list.length} tasks rescheduled` + (moved.length ? `, ${moved.length} waiting ${moved.length === 1 ? 'task' : 'tasks'} moved with them` : ''),
                        undo: async () => {
                            if (!(await save(0))) throw new Error('Could not move the tasks back');
                        },
                        done: 'Dates restored',
                    }));
                };
                this.tlDrag = t.id;
                addEventListener('pointermove', move);
                addEventListener('pointerup', up);
            },
            // Cặp "a chờ b" đang ngược ngày (khóa 'a-b'), giữa các việc trong list và việc chúng chờ hoặc chờ chúng
            depClashes(list) {
                const out = new Set();
                list.forEach((x) => {
                    this.st.blockers(x).forEach((b) => this.st.conflict(x, b) && out.add(x.id + '-' + b.id));
                    this.st.blocking(x).forEach((w) => this.st.conflict(w, x) && out.add(w.id + '-' + x.id));
                });
                return out;
            },
            groupProblem(list, before) {
                // Đợt 16: dự án bật dời theo thì máy chủ tự dời việc chờ, không chặn ở đây
                const shifts = (this.st.project(list[0]?.project) || {}).shift;
                const clash = shifts && shifts !== 'none' ? null : [...this.depClashes(list)].find((k) => !before.has(k));
                if (clash) {
                    const [a, b] = clash.split('-').map((id) => this.st.get(+id));
                    return `“${a.title}” would start before “${b.title}” is due.`;
                }
                // BR25: một khối giờ sắp tới kết thúc sau hạn mới
                const late = list.find((x) => this.st.blocks.some((b) => b.task === x.id && new Date(b.end) > this.st.now && new Date(b.end) > this.st.dueDate(x.due)));
                return late ? `“${late.title}” has a time block planned after its new due date.` : '';
            },

            // ---- chọn nhiều (Đợt 12, như Asana): Ctrl/Cmd+click thêm hoặc bỏ, Shift+click chọn dải (List, Timeline;
            // Board mở panel), bấm thường bỏ chọn rồi mở panel. Việc đang mở panel tính là đã chọn; chọn thì panel đóng.
            get selTasks() {
                return this.sel.map((id) => this.st.get(id)).filter(Boolean);
            },
            // Thứ tự hàng đang hiện (để chọn dải và nối phụ thuộc theo thứ tự hàng)
            get visibleOrder() {
                if (this.type === 'timeline') return this.tlRows.filter((r) => r.kind === 'task').map((r) => r.t);
                return this.groups.filter((g) => this.groupKey === 'none' || !this.collapsed.includes(g.key)).flatMap((g) => g.tasks);
            },
            pickRow(t) {
                if (!this.sel.length && this.panel && this.panel !== t.id && this.visibleOrder.some((x) => x.id === this.panel)) this.sel = [this.panel];
                this.sel = this.sel.includes(t.id) ? this.sel.filter((id) => id !== t.id) : [...this.sel, t.id];
                this.selAt = t.id;
                this.panel = null;
            },
            pickRange(t) {
                const list = this.visibleOrder;
                const [a, b] = [list.findIndex((x) => x.id === (this.selAt ?? this.panel)), list.findIndex((x) => x.id === t.id)];
                if (a < 0 || b < 0) return this.pickRow(t);
                this.sel = [...new Set([...this.sel, ...list.slice(Math.min(a, b), Math.max(a, b) + 1).map((x) => x.id)])];
                this.panel = null;
            },
            rowClick(e, t, range = true) {
                this.pick = null;
                if (e.ctrlKey || e.metaKey) return this.pickRow(t);
                if (e.shiftKey && range) return this.pickRange(t);
                this.sel = [];
                this.pick = t.id;
                this.selAt = t.id;
                this.panel = t.id;
            },
            // Có Ctrl/Cmd/Shift: chọn, kể cả khi bấm trúng nút trong ô (bắt ở pha capture nên nút không chạy); trừ ô đang gõ.
            // Board không chọn dải (range = false): Shift+click mở panel như bấm thường.
            modClick(e, t, range = true) {
                if (!(e.ctrlKey || e.metaKey || (e.shiftKey && range)) || e.target.closest('input, textarea, [contenteditable]')) return;
                e.stopPropagation();
                e.preventDefault();
                this.rowClick(e, t, range);
            },
            // Hàng List: bấm thường vào ô sửa được (data-edit), nút, ô nhập thì để chúng làm việc của mình
            listClick(e, t) {
                if (!e.target.closest('[data-edit], button, input, select, textarea, a')) this.rowClick(e, t);
            },
            // Dải xanh trên trục ngày: từ ngày đầu tới ngày cuối của các việc đang chọn
            get tlSelBand() {
                return this.tlSpanBar(this.selTasks);
            },
            // Thanh chọn nhiều: chuyển section (của nơi đang xem) hoặc dự án, giao người, đặt hạn, xóa, hoàn thành, sao chép link
            bulkSection(key, label) {
                const list = this.selTasks;
                list.forEach((t) => this.st.setValue(t, this.sectionField, key));
                this.$dispatch('app-toast', `${list.length} tasks moved to ${label}`);
            },
            bulkProject(code) {
                const list = this.selTasks.filter((t) => !t.parent); // việc con theo dự án của việc cha
                list.forEach((t) => this.st.setProject(t, code));
                this.$dispatch('app-toast', `${list.length} tasks moved to ${code ? this.st.pname(code) : 'Only me'}`);
                if (this.mode === 'project') this.sel = this.sel.filter((id) => this.st.get(id)?.project === this.code);
            },
            // Người giao được cho mọi việc đang chọn
            get bulkPeople() {
                const lists = this.selTasks.map((t) => this.st.assignable(t.project));
                return lists.length ? lists[0].filter((n) => lists.every((l) => l.includes(n))) : [];
            },
            bulkAssign(name) {
                const list = this.selTasks;
                list.forEach((t) => this.st.setAssignee(t, name));
                this.$dispatch('app-toast', name ? `${list.length} tasks assigned to ${name}` : `${list.length} tasks unassigned`);
            },
            bulkSetDue(v) {
                const list = this.selTasks;
                list.forEach((t) => {
                    t.due = v;
                    if (!v || (t.start && t.start.slice(0, 10) >= v.slice(0, 10))) t.start = '';
                    this.st.touch(t);
                });
                this.$dispatch('app-toast', v ? `${list.length} tasks due ${this.st.fmtDue(v)}` : `${list.length} tasks have no due date now`);
                // Về rỗng để lần sau chọn lại đúng ngày này vẫn áp dụng (dueSkip: lần đổi về rỗng này không phải người chọn)
                if (v) (this.dueSkip = true), (this.bulkDue = '');
            },
            bulkDelete() {
                const list = this.selTasks;
                const undos = list.map((t) => this.st.remove(t));
                this.sel = [];
                this.$dispatch('app-toast', { text: `${list.length} tasks deleted`, undo: async () => { for (const u of undos) await u() }, done: `${list.length} tasks restored` });
            },
            bulkComplete() {
                const list = this.selTasks.filter((t) => t.status !== 'done');
                list.forEach((t) => this.st.toggleDone(t));
                this.$dispatch('app-toast', `${list.length} tasks completed`);
            },
            async bulkCopyLinks() {
                const links = this.sel.map((id) => `${location.origin}${location.pathname}?task=${id}`).join('\n');
                try {
                    await navigator.clipboard.writeText(links);
                    this.$dispatch('app-toast', `${this.sel.length} task links copied`);
                } catch {
                    this.$dispatch('app-toast', { kind: 'error', text: 'Could not copy to the clipboard' });
                }
            },
            // Timeline: nối các việc đã chọn theo thứ tự hàng, việc dưới chờ việc trên
            bulkDeps() {
                const list = this.visibleOrder.filter((t) => this.sel.includes(t.id));
                const errs = list.slice(1).map((t, i) => this.st.addDep(t, list[i])).filter(Boolean);
                const made = list.length - 1 - errs.length;
                this.$dispatch('app-toast', errs.length && !made ? { kind: 'error', text: errs[0] } : `${made} dependencies created${errs.length ? `, ${errs.length} skipped: ${errs[0]}` : ''}`);
            },
            // The dates of the bar being dragged, else of the selected task (its details open, or the only one picked), like
            // Asana's Gantt: blue badges on the date axis over a grey bracket as wide as the bar, a thin line down to the bar.
            // Hovering only lights the row. Nothing while the bar is out of view. A long bar puts its start date at the left
            // and its due date at the right; a short one gets "Today – 16 Nov" at its left, cut if it does not fit.
            get tlHotBar() {
                const t = this.st.get(this.tlDrag || this.tlBarHot || this.panel || this.pick || (this.sel.length === 1 && this.sel[0]));
                const b = t && this.tlBar(t);
                if (!b || (!this.tlDrag && this.tlOff(t))) return null;
                const s = this.st.span(t);
                const today = iso(this.st.now);
                const day = (d) => (d === today ? 'Today' : +d.slice(8, 10) + ' ' + MONTHS[+d.slice(5, 7) - 1].slice(0, 3));
                const [x, w] = b.ms ? [b.x - 9, 18] : [b.x, b.w];
                const row = this.tlRows.find((r) => r.kind === 'task' && r.t.id === t.id);
                const one = s.from === s.to;
                return { x, w, y: row ? row.y + 6 : 0, from: day(s.from), to: day(s.to), long: !one && w >= 150, label: one ? day(s.to) : day(s.from) + ' – ' + day(s.to) };
            },
            // Drag from the dot after a bar onto another task: that task now waits for this one. From the dot before it
            // (before = true): this task now waits for the other one.
            tlLinkDown(e, t, before = false) {
                if (!this.canOrder || e.button !== 0) return;
                e.preventDefault();
                const at = (ev) => {
                    const r = this.$refs.tlChart.getBoundingClientRect();
                    return [ev.clientX - r.left, ev.clientY - r.top];
                };
                const [x1, y1] = at(e);
                this.tlLink = { x1, y1, x2: x1, y2: y1 };
                const move = (ev) => ([this.tlLink.x2, this.tlLink.y2] = at(ev));
                const up = (ev) => {
                    removeEventListener('pointermove', move);
                    removeEventListener('pointerup', up);
                    this.tlLink = null;
                    const hit = document.elementsFromPoint(ev.clientX, ev.clientY).find((x) => x.dataset && x.dataset.bar);
                    const other = hit && this.st.get(+hit.dataset.bar);
                    if (!other || other === t) return;
                    const [waiter, blocker] = before ? [t, other] : [other, t];
                    this.$dispatch('app-toast', this.st.addDep(waiter, blocker) || '“' + waiter.title + '” now waits for “' + blocker.title + '”');
                };
                addEventListener('pointermove', move);
                addEventListener('pointerup', up);
            },
            // A task with no date (like Asana's Gantt, Đợt 3): an outlined bar with a + follows the pointer along its row, about
            // 36px wide (one day zoomed in, a week zoomed out); a click gives the task those days as start and due date
            // (one day: a due date only, BR06). A milestone gets one day.
            tlHover(e, t) {
                const span = t.milestone ? 1 : Math.max(1, Math.round(36 / this.dayW));
                const at = this.tlStart + Math.floor((e.clientX - this.$refs.tlChart.getBoundingClientRect().left) / this.dayW);
                const from = dayIso(at - Math.floor((span - 1) / 2));
                if (!this.tlGhost || this.tlGhost.id !== t.id || this.tlGhost.from !== from) this.tlGhost = { id: t.id, from, to: dayIso(dayNum(from) + span - 1), span };
            },
            tlSetDay(t) {
                const g = this.tlGhost;
                if (!this.canOrder || t.due || !g || g.id !== t.id) return;
                t.due = g.to;
                t.start = g.span > 1 ? g.from : '';
                this.tlGhost = null;
                this.st.touch(t);
                this.$dispatch('app-toast', '“' + t.title + (t.start ? '” now runs ' + this.st.fmtSpan(t) : '” is due ' + this.st.fmtDue(t.due)));
            },
            // The x on the Dates cell: no start or due date any more (the bar goes, the row takes a date again by a click).
            tlClear(t) {
                t.due = t.start = '';
                this.st.touch(t);
                this.$dispatch('app-toast', '“' + t.title + '” has no dates now');
            },
            // A task from the "No date" tray dropped on the chart: due that day.
            tlDrop(e) {
                const t = this.st.get(this.drag);
                this.drag = this.over = null;
                const x = e.clientX - this.$refs.tlChart.getBoundingClientRect().left;
                if (!this.canOrder || !t || t.due || x < 0 || e.target.closest('[data-tl-left]')) return;
                t.due = dayIso(this.tlStart + Math.floor(x / this.dayW));
                this.st.touch(t);
                this.$dispatch('app-toast', '“' + t.title + '” is due ' + this.st.fmtDue(t.due));
            },

            // ---- Documents: grouped by file type, source, who attached it or (My tasks) the project (empty groups left
            // out), or one group without a heading.
            groupItems(list) {
                const k = this.groupKey;
                const defs = {
                    kind: () => Object.entries(KIND_NAMES),
                    source: () => this.sources.map((s) => [s.id, s.name]),
                    by: () => this.docPeople.map((n) => [n, n]),
                    project: () => [['', 'Only me'], ...this.st.projects.map((p) => [p.code, p.name, p.route])],
                    category: () => [...this.catNames.map(([n, c]) => [n, n, c]), ['', 'No category']],
                }[k]?.(); // a task view's group (section, a field) means nothing here: Documents is computed under every view
                if (!defs) return list.length ? [{ key: 'all', label: '', items: list }] : [];
                const of = (x) => (k === 'category' ? this.catName(x) : x[{ kind: 'kind', source: 'src', by: 'by', project: 'project' }[k]]);
                return defs.map(([key, label, color]) => ({ key, label, color, items: list.filter((x) => of(x) === key) })).filter((g) => g.items.length);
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
                if (window.taskSync && Number.isInteger(x.a.id)) window.taskSync.setDocCategory(x.page ? 'pages' : 'attachments', x.a.id, id);
            },
            // Enter trong ô Category: chọn option trùng tên, không có thì thêm vào danh sách của nơi đó rồi chọn
            async addCat(x, name) {
                const list = this.st.docCats(x.project);
                const hit = list.find((o) => o.name.toLowerCase() === name.toLowerCase());
                if (hit) return this.setCat(x, hit.id);
                const next = [...list, { name, color: (list.length % 6) + 1 }];
                const saved = window.taskSync ? await window.taskSync.saveDocCategories(x.project || 'my', next) : next.map((o) => ({ id: o.id || 'c' + ++this.st.seq, ...o }));
                if (!saved) return;
                if (x.project) this.st.project(x.project).docCategories = saved;
                else this.st.docCategories = saved;
                this.setCat(x, saved[saved.length - 1].id);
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
                const pageRows = (p) => [{ key: 'p' + p.id, kind: 'page', name: p.title || 'Untitled page', by: p.createdBy, at: p.updatedAt, src: 'page', of: null, page: p, a: p, project: code(p) }, ...this.st.pageFiles(p).map((a) => file(a, 'page', p, code(p)))];
                const mine = this.mode === 'my';
                return [
                    ...this.st.owner(this.scope).files.map((a) => file(a, 'space', null, mine ? '' : this.code)),
                    ...(mine ? this.st.projects.flatMap((p) => (p.files || []).filter((a) => a.by === me).map((a) => file(a, 'project', null, p.code, p))) : []),
                    ...this.tasks.flatMap((t) => t.files.map((a) => file(a, 'task', t, t.project))),
                    ...this.pages.flatMap(pageRows),
                    ...(mine ? this.st.pages.filter((p) => p.scope !== 'my' && p.createdBy === me && this.st.project(p.scope)).flatMap(pageRows) : []),
                ];
            },
            get fileGroups() {
                const q = this.q.toLowerCase();
                const quick = this.cfg.quick;
                const list = this.fileItems.filter((x) => x.name.toLowerCase().includes(q) && (!quick.length || quick.includes(x.kind)) && this.rowsMatch((k) => (k === 'category' ? this.catName(x) : x[k === 'source' ? 'src' : k])));
                const pname = (x) => (x.project ? this.st.pname(x.project) : '');
                // Category: theo tên, chưa phân loại xếp cuối
                const cat = (a, b) => !this.catName(a) - !this.catName(b) || this.catName(a).localeCompare(this.catName(b));
                const by = { new: (a, b) => b.at.localeCompare(a.at), old: (a, b) => a.at.localeCompare(b.at), name: (a, b) => a.name.localeCompare(b.name), by: (a, b) => (a.by || '').localeCompare(b.by || ''), project: (a, b) => pname(a).localeCompare(pname(b)), category: cat }[this.sortKey];
                return this.groupItems(list.sort(by));
            },
            // Open a file or link in a new tab; a page opens in the editor. href also works in a new tab.
            fileHref(x) {
                if (x.page && x.page.scope !== this.scope) return '/projects/' + x.page.scope + '?view=documents&page=' + x.page.id; // a project page listed in My tasks
                return x.page ? '?view=documents&page=' + x.page.id : x.url;
            },
            fileClick(e, x) {
                if (!x.page || x.page.scope !== this.scope) return;
                e.preventDefault();
                this.openPage(x.page);
            },
            // The task (details) or the page a file belongs to.
            openFrom(x) {
                if (x.src === 'task') this.panel = x.of.id;
                else if (x.of.scope !== this.scope) location.href = '/projects/' + x.of.scope + '?view=documents&page=' + x.of.id;
                else this.openPage(x.of);
            },
            uploadHere(files) {
                if (!files.length) return;
                if (window.taskSync) return window.taskSync.upload(this.st.owner(this.scope), files, this.sources[0].name);
                const added = this.st.upload(this.st.owner(this.scope), files);
                this.$dispatch('app-toast', (added.length === 1 ? '“' + added[0].name + '”' : added.length + ' files') + ' added to ' + this.sources[0].name);
            },
            addLinkHere() {
                const a = this.st.addLink(this.st.owner(this.scope), this.linkDraft.url, this.linkDraft.name);
                if (!a) return this.$dispatch('app-toast', 'Enter a web address, such as https://example.com');
                this.menu = null;
                this.linkDraft = { url: '', name: '' };
                this.$dispatch('app-toast', 'Link “' + a.name + '” added to ' + this.sources[0].name);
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
                const pin = this.views.find((v) => v.type === 'page' && v.config.page === p.id);
                if (pin) return this.openView(pin.id);
                let docs = this.type === 'documents' ? this.active : this.views.find((v) => v.type === 'documents');
                if (!docs) this.views.push((docs = newView('documents')));
                this.openView(docs.id);
                this.pageId = p.id;
                this.opts = null;
                history.replaceState(null, '', '?view=' + this.activeId + '&page=' + p.id);
            },
            // Back from a page to the Documents list.
            closePage() {
                this.openView(this.activeId);
            },
            async newPage() {
                this.menu = null;
                const p = window.taskSync ? await window.taskSync.createPage(this.scope) : this.st.addPage(this.scope);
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
                const c = window.taskSync
                    ? await window.taskSync.duplicatePage(src, title, d.content)
                    : Object.assign(this.st.addPage(src.scope), { title, icon: src.icon, wide: !!src.wide, ...(d.content ? { content: JSON.parse(JSON.stringify(src.content || '')), contentText: src.contentText } : {}) });
                if (!c) return;
                this.openPage(c);
                this.$dispatch('app-toast', '“' + title + '” created');
            },
            // Deleting a page also unpins it from the tabs.
            deletePage(p) {
                const n = this.st.pageFiles(p).length;
                const oldViews = [...this.views], oldDef = this.def, oldActive = this.activeId, oldPage = this.pageId;
                const pinned = this.views.filter((v) => v.type === 'page' && v.config.page === p.id).map((v) => v.id);
                this.views = this.views.filter((v) => !pinned.includes(v.id));
                if (pinned.includes(this.def)) this.def = this.views.find((v) => v.type === 'list').id;
                if (pinned.includes(this.activeId)) this.openView((this.views.find((v) => v.type === 'documents') || {}).id || this.def);
                else this.closePage();
                const undo = this.st.removePage(p, () => {
                    this.views = oldViews;
                    this.def = oldDef;
                    this.openView(oldActive);
                    if (oldPage) this.pageId = oldPage;
                });
                this.$dispatch('app-toast', {
                    text: '“' + (p.title || 'Untitled page') + '” deleted' + (n ? ' with its ' + n + (n === 1 ? ' file' : ' files') : ''),
                    undo,
                });
            },

            // ---- Dashboard (plan 2.6): ready-made, worked out from the tasks on every change (nothing is stored), as the queries
            // of a server would. Only tasks count: a milestone is a date to reach, not work, so it has its own list (project)
            // and no part in the numbers. Subtasks do not count either.
            get work() {
                return this.tasks.filter((t) => !t.milestone);
            },
            get pointsField() {
                return (this.mode === 'project' && this.st.pointsField(this.code)) || null;
            },
            // A task's story points, 0 when it has none.
            pts(t) {
                const v = this.pointsField ? +t.values[this.pointsField.id] : 0;
                return v > 0 ? v : 0;
            },
            // Once a task here has story points the work is weighed by them; until then the Dashboard counts tasks.
            get usesPoints() {
                return this.work.some((t) => this.pts(t));
            },
            // 'YYYY-MM-DD' n days from today.
            dayFrom(n) {
                return dayIso(dayNum(iso(this.st.now)) + n);
            },
            // Open, not overdue yet, and due from today to 7 days ahead.
            dueSoon(t) {
                return t.status !== 'done' && !!t.due && !this.st.isOverdue(t) && t.due.slice(0, 10) <= this.dayFrom(7);
            },
            // The four numbers on top; bad: red while not 0. "Completed" in My tasks counts today and the 6 days before, so it
            // does not drop to 0 every Monday.
            get dashCards() {
                const w = this.work;
                const open = w.filter((t) => t.status !== 'done');
                const late = open.filter((t) => this.st.isOverdue(t));
                if (this.mode === 'project')
                    return [
                        { label: 'Completed tasks', hint: 'Marked complete', list: w.filter((t) => t.status === 'done') },
                        { label: 'Incomplete tasks', hint: 'Still to do', list: open },
                        { label: 'Overdue tasks', hint: 'Incomplete, past the due date', list: late, bad: true },
                        { label: 'Total tasks', hint: 'Milestones are not counted', list: w },
                    ];
                const from = this.dayFrom(-6);
                return [
                    { label: 'Overdue', hint: 'Incomplete, past the due date', list: late, bad: true },
                    { label: 'Due in 7 days', hint: 'From today to ' + this.st.fmtDue(this.dayFrom(7)), list: open.filter((t) => this.dueSoon(t)) },
                    { label: 'Missed blocks', hint: 'Planned in Schedule, not completed', list: open.filter((t) => this.st.plan(t).missed), bad: true },
                    { label: 'Completed in 7 days', hint: 'From ' + this.st.fmtDue(from) + ' to today', list: w.filter((t) => t.completedAt.slice(0, 10) >= from) },
                ];
            },
            // My tasks: incomplete tasks per project ("Only me" for personal ones) and per section of My tasks. Both are
            // built in (the Dashboard cannot be set up, so it never counts by a field people add); a section people add is
            // one more bar. defs: [key, label, color, lock]; w = bar length against the longest.
            barRows(defs, of) {
                const open = this.work.filter((t) => t.status !== 'done');
                const rows = defs.map(([key, label, color, lock]) => ({ key, label, color, lock, list: open.filter((t) => of(t) === key) }));
                const most = Math.max(1, ...rows.map((r) => r.list.length));
                return rows.map((r) => ({ ...r, w: (r.list.length / most) * 100 }));
            },
            get byProject() {
                return this.barRows([...this.st.projects.map((p) => [p.code, p.name, p.route]), ['', 'Only me', 0, true]], (t) => t.project);
            },
            get sectionBars() {
                return this.barRows(this.sections.map((o) => [o.id, o.name]), (t) => t.values[this.skey]);
            },
            // My tasks: tasks completed on each of the last 14 days, today last; h = bar height against the busiest day.
            get daily() {
                const days = Array.from({ length: 14 }, (_, i) => {
                    const day = this.dayFrom(i - 13);
                    return { day, list: this.work.filter((t) => t.completedAt.slice(0, 10) === day) };
                });
                const most = Math.max(1, ...days.map((d) => d.list.length));
                return days.map((d) => ({ ...d, h: (d.list.length / most) * 100, wd: WEEKDAYS[new Date(d.day + 'T00:00').getDay()], n: +d.day.slice(8) }));
            },
            // Project: task completion over the last 28 days (a burn-up). Each day: the tasks there were (created by then) and
            // how many of them were completed; the gap between the two is the work still open. For an SVG whose x is the day
            // (0 to n - 1) and y the distance from the top of the scale (top - count).
            get burn() {
                const n = 28;
                const days = Array.from({ length: n }, (_, i) => {
                    const day = this.dayFrom(i - n + 1);
                    return { day, total: this.work.filter((t) => t.createdAt.slice(0, 10) <= day).length, done: this.work.filter((t) => t.completedAt && t.completedAt.slice(0, 10) <= day).length };
                });
                const most = Math.max(...days.map((d) => d.total));
                const top = [2, 4, 6, 8, 10, 20, 30, 40, 50, 100, 200, 500].find((s) => s >= most) || Math.ceil(most / 1000) * 1000;
                const line = (k) => days.map((d, i) => `${i ? 'L' : 'M'}${i} ${top - d[k]}`).join('');
                const area = (k) => `${line(k)}L${n - 1} ${top}L0 ${top}Z`;
                return { n, days, top, totalLine: line('total'), totalArea: area('total'), doneLine: line('done'), doneArea: area('done') };
            },
            // Project: what each member was given and has done (tasks and story points), what is overdue or due soon, and their
            // share of the work: of the story points, or of the tasks while nobody uses points. With Updates and Comments it is
            // the Contribution table (BR42): someone who left keeps a row as a former member; "Unassigned" shows while a task
            // has nobody. w = story points bar against the most.
            get team() {
                const w = this.work;
                const p = this.st.project(this.code) || {};
                const counts = p.counts || {};
                const sum = (list) => list.reduce((s, t) => s + this.pts(t), 0);
                const whole = this.usesPoints ? sum(w) : w.length;
                const row = (name, list) => {
                    const done = list.filter((t) => t.status === 'done');
                    const points = sum(list);
                    const share = whole ? Math.round(((this.usesPoints ? points : list.length) / whole) * 100) : 0;
                    const [updates, comments] = counts[name] || [0, 0];
                    return { name, list, done, points, donePts: sum(done), share, updates, comments, former: (p.former || []).includes(name), late: list.filter((t) => this.st.isOverdue(t)), soon: list.filter((t) => this.dueSoon(t)) };
                };
                const names = [...new Set([...this.st.members(this.code), ...(p.former || []), ...w.map((t) => t.assignee).filter(Boolean)])];
                const rows = [...names.map((n) => row(n, w.filter((t) => t.assignee === n))), row('', w.filter((t) => !t.assignee))].filter((r) => r.name || r.list.length);
                const most = Math.max(1, ...rows.map((r) => r.points));
                const total = { ...row('Total', w), updates: rows.reduce((s, r) => s + r.updates, 0), comments: rows.reduce((s, r) => s + r.comments, 0) };
                return { rows: rows.map((r) => ({ ...r, w: (r.points / most) * 100 })), total, unsized: w.filter((t) => !this.pts(t)) };
            },
            // Export CSV of the table (UC41, BR12): the same numbers as on screen, one row per person, then Total.
            exportTeam() {
                const head = ['Member', 'Former member', 'Assigned', 'Done', ...(this.usesPoints ? ['Story points done'] : []), 'Updates', 'Comments'];
                const line = (r) => [r.name || 'Unassigned', r.former ? 'yes' : '', r.list.length, r.done.length, ...(this.usesPoints ? [r.donePts] : []), r.updates, r.comments];
                const file = this.st.csv('contribution ' + this.st.pname(this.code), [head, ...this.team.rows.map(line), line(this.team.total)]);
                this.$dispatch('app-toast', 'Downloaded ' + file);
            },
            // Export evidence (UC41): a printable page the server renders (ProjectController::exportContribution).
            exportEvidence() {
                window.open(this.evidenceUrl, '_blank');
            },
            // A member's name opens their tasks and a way to their lines in Activity (UC41 step 3).
            showActivity(name) {
                this.actWho = name || '';
                this.opts = this.panel = null;
                this.act = true;
            },
            // Project: open milestones, soonest first, with the tasks they still wait for. At risk: it waits for an open task
            // and is due within 7 days, or a task it waits for is overdue or due on or after its day (the Timeline's red arrow).
            // why: the reason, shown under it.
            get milestoneRows() {
                const days = (due) => dayNum(due) - dayNum(iso(this.st.now));
                return this.tasks
                    .filter((t) => t.milestone && t.status !== 'done')
                    .sort((a, b) => (a.due || '~').localeCompare(b.due || '~'))
                    .map((m) => {
                        const wait = this.st.waitingFor(m);
                        const late = wait.find((b) => this.st.isOverdue(b));
                        const after = wait.find((b) => this.st.conflict(m, b));
                        const near = !!m.due && days(m.due) <= 7;
                        const n = wait.length + (wait.length === 1 ? ' task' : ' tasks');
                        const why = !wait.length
                            ? 'Nothing left to wait for'
                            : late
                              ? '“' + late.title + '” is overdue'
                              : after
                                ? '“' + after.title + '” is due ' + (after.due.slice(0, 10) === m.due.slice(0, 10) ? 'the same day' : 'after it')
                                : near && days(m.due) >= 0
                                  ? (days(m.due) ? 'Due in ' + days(m.due) + (days(m.due) === 1 ? ' day' : ' days') : 'Due today') + ', waiting for ' + n
                                  : 'Waiting for ' + n;
                        const state = this.st.isOverdue(m) ? 'overdue' : wait.length && (late || after || near) ? 'risk' : '';
                        return { m, n: wait.length, why, state };
                    });
            },
            // A number, a bar or a cell opens the tasks behind it, like Asana's "Chart data".
            openDrill(title, list, person) {
                this.drill = { title, ids: list.map((t) => t.id), person };
            },
            // The list keeps the tasks it was opened with, so completing one here does not make it vanish. Open ones first by
            // due date (no date last), then the completed ones, latest first.
            get drillTasks() {
                const due = (t) => (t.due ? +this.st.dueDate(t.due) : Infinity);
                const done = (t) => t.status === 'done';
                const list = this.drill ? this.drill.ids.map((id) => this.st.get(id)).filter(Boolean) : [];
                return list.sort((a, b) => done(a) - done(b) || (done(a) ? b.completedAt.localeCompare(a.completedAt) : due(a) - due(b) || 0));
            },

            // ---- sections: the options of the Section field (D2)
            // Rà soát L3 (Đợt 17): every change of the list goes through here; the real app sends each added, renamed,
            // recolored or deleted section at once (taskSync.sections). move: what the change does to tasks.
            saveSections(f, next, move = () => {}) {
                if (window.taskSync) return window.taskSync.sections(f, next, move);
                f.options = next;
                move();
            },
            startSection(after) {
                this.stopEditing();
                this.menu = null;
                this.newSection = { after };
                this.focusIn('[data-section-input]');
            },
            addSection() {
                const name = this.draft.trim();
                if (name && this.newSection) {
                    const i = this.sections.findIndex((s) => s.id === this.newSection.after);
                    const next = [...this.sections];
                    // random id: two people adding a section at once must not pick the same one
                    next.splice(i < 0 ? next.length : i + 1, 0, { id: 's' + Math.random().toString(36).slice(2, 8), name, color: 3 });
                    this.saveSections(this.sectionField, next);
                }
                this.newSection = null;
                this.draft = '';
            },
            startRename(s) {
                this.stopEditing();
                this.menu = null;
                this.renaming = s.id;
                this.draft = s.name;
                this.focusIn('[data-rename-input]', true);
            },
            rename() {
                const s = this.sections.find((x) => x.id === this.renaming);
                const name = this.draft.trim();
                if (s && name && name !== s.name) this.saveSections(this.sectionField, this.sections.map((x) => (x.id === s.id ? { ...x, name } : x)));
                this.renaming = null;
                this.draft = '';
            },
            // The field has no foreign key, so the app moves the section's tasks to the first section left (BR09).
            removeSection(s) {
                this.menu = null;
                if (this.sections.length < 2) return this.$dispatch('app-toast', 'Keep at least one section');
                const rest = this.sections.filter((x) => x.id !== s.id);
                const moved = this.st.items.filter((t) => t.values[this.skey] === s.id);
                this.saveSections(this.sectionField, rest, () => moved.forEach((t) => (t.values[this.skey] = rest[0].id)));
                this.$dispatch('app-toast', '“' + s.name + '” deleted. Its tasks moved to ' + rest[0].name);
            },
        };
    });
}
