// taskView: Filter, Sort, Group, cột của List, tùy chọn Board, Timeline, Calendar, việc con (Đợt 20).
import { api } from '../common/utils.js';
import { iso, flip, DAY, DATE_GROUPS, dateBucket, dayNum, mondayOf, filterRule, FILTER_OPS, KIND_OPS, DATE_PRESETS, ruleActive, matchDate, matchNumber, matchOptions, matchText, fmtNumber, FIELD_TYPES, COLUMNS, DOC_COLUMNS, KIND_NAMES, TL_COLUMNS, moveKey, merged, CARD_SIZES, NAME_MIN, NAME_MAX, COL_MIN, COL_MAX, clampW, AGGREGATES, aggregate, toastOf } from './helpers.js';

export default () => ({
    // ---- filters: quick filters, then the rows of "Add filter" (filterDefs), each an operator and its choices.
    // Documents: the kind, the source, who attached it and (My tasks) the project.
    get quickFilters() {
        if (this.type === 'documents') return [['page', 'Pages', 'notebook-pen'], ['image', 'Images', 'image'], ['pdf', 'PDFs', 'file-text'], ['file', 'Files', 'file'], ['link', 'Links', 'link']];
        const q = [['incomplete', 'Incomplete tasks', 'circle'], ['completed', 'Completed tasks', 'circle-check']];
        if (this.mode === 'project') q.push(['mine', 'Just my tasks', 'user']);
        return [...q, ['week', 'Due this week', 'calendar'], ['nextweek', 'Due next week', 'calendar-range']];
    },
    // What "Add filter" offers (Asana's list, Đợt 3). kind: option (chips), date (presets or a range) or status (one of
    // two), number or text (a field of that type); ops: the operators the row's menu shows.
    get filterDefs() {
        const optOps = ['is', 'not', 'empty', 'notEmpty'];
        const opt = (key, label, icon, options, ops = optOps) => ({ key, label, icon, kind: 'option', ops, options });
        const date = (key, label, icon, presets = 'ahead') => ({ key, label, icon, kind: 'date', ops: KIND_OPS.date, presets: DATE_PRESETS[presets] });
        const defs = (fields) => fields.map((f) => (f.type === 'date' ? date(f.id, f.name, 'calendar') : f.type === 'people' ? { ...opt(f.id, f.name, 'user', [{ id: 'me', name: 'Me' }, ...this.st.pickList(f)], KIND_OPS.people), people: true } : KIND_OPS[f.type] ? { key: f.id, label: f.name, icon: FIELD_TYPES[f.type].icon, kind: f.type, ops: KIND_OPS[f.type], options: [] } : opt(f.id, f.name, FIELD_TYPES[f.type].icon, f.options)));
        const projectOpt = opt('project', 'Project', 'folder-kanban', [{ id: '', name: 'Only me' }, ...this.st.projects.map((p) => ({ id: p.code, name: p.name, color: p.route }))], ['is', 'not']);
        if (this.type === 'documents')
            return [
                opt('kind', 'Attachment type', 'file', Object.entries(KIND_NAMES).map(([id, name]) => ({ id, name })), ['is', 'not']),
                opt('source', 'Attachment source', 'folder', this.sources, ['is', 'not']),
                // getter: docPeople đọc mọi tệp, page; chỉ tính khi menu Filter vẽ lựa chọn, không theo từng phím gõ tiêu đề page
                Object.defineProperty(opt('by', 'Attached by', 'user', [], ['is', 'not']), 'options', { get: () => this.docPeople.map((n) => ({ id: n, name: n })), enumerable: true }),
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
        const keys = Object.keys(this.cfg.filters);
        // Không lọc gì thì khỏi tính filterDefs: ở Documents nó đọc mọi page, mọi tệp, nên mọi view (cả view ẩn) gọi
        // rowsMatch sẽ vẽ lại theo từng phím gõ tiêu đề page (2026-12-05: ~240 ms mỗi phím)
        if (!keys.length) return [];
        const defs = this.filterDefs;
        return keys.map((k) => defs.find((d) => d.key === k)).filter(Boolean);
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
        this.cfg.filters[key] = { op: (d && d.ops[0]) || 'is', v: d && d.kind === 'status' ? ['incomplete'] : [] };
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
    // P1 (2026-11-19): còn việc đã xong chưa nạp và view không chỉ hiện việc chưa xong: hiện "Load more completed tasks"
    get moreDone() {
        const q = this.cfg.quick || [];
        const rule = this.cfg.filters?.status;
        const onlyOpen = (q.includes('incomplete') && !q.includes('completed')) || (rule && (rule.op || 'is') === 'is' && rule.v?.length === 1 && rule.v[0] === 'incomplete');
        return !!this.st.doneNext && !onlyOpen;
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
        const by = { date: matchDate, number: matchNumber, text: matchText };
        return this.filterRows.every((d) => {
            const rule = filterRule(this.cfg.filters[d.key]);
            // A People row keeps "Me" as it is, so a shared view shows each viewer their own
            const r = d.people ? { ...rule, v: rule.v.map((x) => (x === 'me' ? this.st.meId : x)) } : rule;
            return (by[d.kind] || matchOptions)(r, get(d.key), today);
        });
    },

    // ---- sort (plan 6): rules { key, dir }, the first decides and the next ones break ties; none = Custom order
    // (the drag order). The built-in columns, then fields (by option order for a single-select). Documents keeps one
    // choice of its own three (its first is the default).
    // [key, label] in menu order (see groupList)
    get sortList() {
        if (this.type === 'documents') return [['new', 'Newest first'], ['old', 'Oldest first'], ['name', 'Name'], ['by', 'Attached by'], ['kind', 'File type'], ['category', 'Category'], ...(this.mode === 'my' ? [['project', 'Project']] : [])];
        const built = [['start', 'Start date'], ['due', 'Due date'], ['alpha', 'Alphabetical'], this.mode === 'my' ? ['project', 'Project'] : ['assignee', 'Assignee'], ['created', 'Created on'], ['modified', 'Last modified on'], ['completed', 'Completed on'], ['estimate', 'Estimated time'], ...(this.colList.some((c) => c.key === 'actual') ? [['actual', 'Actual time']] : [])];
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
    // The toolbar badge "Sorts: n": Documents is always sorted (Newest first by default), a task view only when sorted.
    get sortCount() {
        return this.type === 'documents' ? 1 : this.sortRules.length;
    },
    // Sorted some other way than the default: the ✕ that goes back to it shows.
    get sortSet() {
        return this.type === 'documents' ? this.sortKey !== 'new' : this.sortRules.length > 0;
    },
    // The sort a column heading stands for (Name is Alphabetical), or null.
    colSort(c) {
        if (this.type === 'documents') return this.docColSort(c);
        const k = { name: 'alpha', projects: 'project' }[c.key] || c.key;
        return this.sorts[k] ? k : null;
    },
    sortDir(k) {
        if (this.type === 'documents') return this.docDir(k);
        return (this.sortRules.find((r) => r.key === k) || {}).dir || '';
    },
    // A click on a heading (plan 3.2): ascending (it becomes the only sort), descending, then off.
    cycleSort(k) {
        if (this.type === 'documents') return this.docCycle(k);
        const d = this.sortDir(k);
        if (!d) this.setSort([{ key: k, dir: 'asc' }]);
        else if (d === 'asc') this.setSort(this.sortRules.map((r) => (r.key === k ? { ...r, dir: 'desc' } : r)));
        else this.setSort(this.sortRules.filter((r) => r.key !== k));
    },
    // Ascending/Descending ở menu ∨ của cột
    sortTo(k, dir) {
        this.type === 'documents' ? this.docSortTo(k, dir) : this.setSort([{ key: k, dir }]);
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
                estimate: (t) => t.estimate || null,
                actual: (t) => t.actual || null,
            }[k];
            if (by || !f) return by;
            return (t) => {
                const v = t.values[f.id];
                if (f.type === 'single_select') return f.options.findIndex((o) => o.id === v) + 1 || null;
                if (f.type === 'people') return this.peopleLabel(f, v).toLowerCase() || null;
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
        const single = this.customFields.filter((f) => f.type === 'single_select').map((f) => [f.id, f.name, 'circle-chevron-down']);
        const fields = this.type === 'board' ? single : [...single, ...this.customFields.filter((f) => f.type === 'people').map((f) => [f.id, f.name, 'user'])];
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
    // The toolbar badge (Asana's "Groups: n"): how many levels group the view, the default Sections included; the ✕
    // shows only when there is something to clear (groupCleared).
    get groupCount() {
        if (this.groupKey === 'none') return 0;
        return this.subKey ? 2 : 1;
    },
    // Nothing left to clear: the state clearGroup(false) leads to.
    get groupCleared() {
        return this.groupKey === ('none' in this.groupOptions ? 'none' : this.groupList[0][0]) && !this.subKey;
    },
    get bySection() {
        return this.groupKey === 'section';
    },
    // Subgroup (plan 7; List, Board, Timeline since 2026-11-05, Documents since 2026-11-29): any other way of grouping,
    // inside each group. Board takes it from its own groupList (Sections and single-select fields), so its subgroups are swimlanes.
    get subgroupList() {
        if (!['list', 'board', 'timeline', 'documents'].includes(this.type) || this.groupKey === 'none') return [];
        return this.groupList.filter(([k]) => k !== 'none' && k !== this.groupKey);
    },
    get subgroupOptions() {
        return Object.fromEntries(this.subgroupList);
    },
    get subKey() {
        return this.subgroupOptions[this.cfg.subgroup] ? this.cfg.subgroup : '';
    },
    peopleLabel(f, v) {
        return this.st.options(f, [].concat(v || [])).map((o) => o.name).sort((a, b) => a.localeCompare(b)).join(', ');
    },
    // The value a group stands for, set on a task dropped or added in it
    groupValue(f, key) {
        if (key === '_none') return f.type === 'people' ? [] : '';
        return f.type === 'people' ? key.split(',') : key;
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
        if (f?.type === 'people') {
            // One group per person (several people: per set of them, so a drop gives that same set), then Nobody (Asana)
            const of = (t) => [].concat(t.values[f.id] || []).filter(Boolean).sort().join(',') || '_none';
            const keys = [...new Set(all.map(of))].filter((k) => k !== '_none');
            const list = make(keys.map((k) => [k, this.peopleLabel(f, k.split(','))]), of).map((x) => ({ ...x, people: this.st.options(f, x.key.split(',')).map((o) => o.name) }));
            list.sort((a, b) => a.label.localeCompare(b.label) * (dir === 'desc' ? -1 : 1));
            return [...list, ...make([['_none', 'Nobody']], of)];
        }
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
    // Các nhóm trước khi lọc ẩn tường minh (hiddenGroups) và ẩn nhóm rỗng (hideEmpty)
    get allBuckets() {
        const all = this.sorted(this.tasks.filter((t) => this.match(t)));
        return this.bucketsOf(this.groupKey, all, this.cfg.groupDir);
    },
    get hiddenSet() {
        return Array.isArray(this.cfg.hiddenGroups) ? this.cfg.hiddenGroups.map(String) : [];
    },
    get hiddenGroupsList() {
        if (this.groupKey === 'none' || !this.hiddenSet.length) return [];
        const set = new Set(this.hiddenSet);
        return this.allBuckets.filter((g) => set.has(String(g.key)));
    },
    hideGroup(key) {
        this.menu = null;
        if (this.groupKey === 'none') return;
        const k = String(key);
        const cur = this.hiddenSet;
        if (cur.includes(k)) return;
        const label = this.allBuckets.find((g) => String(g.key) === k)?.label || 'Group';
        this.cfg.hiddenGroups = [...cur, k];
        this.$dispatch('app-toast', { text: '“' + label + '” hidden in this view', undo: () => this.showGroup(k), done: 'Shown again' });
    },
    showGroup(key) {
        const k = String(key);
        this.cfg.hiddenGroups = this.hiddenSet.filter((x) => x !== k);
        if (!this.hiddenGroupsList.length && this.menu === 'hidden') this.menu = null;
    },
    showAllGroups() {
        this.cfg.hiddenGroups = [];
        if (this.menu === 'hidden') this.menu = null;
    },
    // With a subgroup a group also has `subs`; its tasks are theirs, in that order. Only a field keeps empty groups:
    // the other kinds never have any, and None is always its one group. Hide empty groups: cfg.hideEmpty, cfg.subHideEmpty.
    // Explicit per-view hidden groups: cfg.hiddenGroups.
    get groups() {
        const hidden = new Set(this.hiddenSet);
        const groups = this.allBuckets.filter((g) => {
            if (this.groupKey !== 'none' && hidden.has(String(g.key))) return false;
            return !this.groupField || !this.cfg.hideEmpty || g.tasks.length || this.newSection?.after === g.key; // the row "Add section" types in stays
        });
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
        // BR07.01: dự án bật Time tracking (My tasks: bật Time tracking của My tasks) thì hiện sẵn Estimated, Actual; không thì không
        // có cột Actual. My tasks còn có cột Actual khi một dự án bật
        const own = this.tracking;
        const timed = own || (this.mode === 'my' && this.st.projects.some((p) => p.timeTracking));
        const built = Object.entries(COLUMNS).filter(([key, c]) => (!c.only || c.only === this.mode) && (key !== 'actual' || timed))
            .map(([key, c]) => ({ key, ...c, on: c.on === true || c.on === this.mode || (own && ['estimate', 'actual'].includes(key)) }));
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
    // Export CSV of the List (UC13.11, FR17): the tasks that match (or all of them), in the order on screen, with the
    // columns shown (or all); dates in ISO 8601; subtasks on their own rows after their task when asked for.
    // A cell as text: ISO dates for a CSV, or as the List writes them for Print (human)
    cellText(t, c, human = false) {
        const st = this.st;
        const ts = (v) => (!v ? '' : human ? st.fmtWhen(new Date(v)) : v.slice(0, 16));
        if (c.field?.type === 'number' && !human) return String(t.values[c.key] ?? ''); // CSV: số thô
        if (c.field) return t.values[c.key] == null || t.values[c.key] === '' ? '' : st.histValue(c.key, t.values[c.key]);
        return {
            assignee: () => t.assignee || '',
            due: () => (human ? (t.start ? st.fmtDue(t.start) + ' – ' : '') + st.fmtDue(t.due) : (t.start ? t.start + '/' : '') + t.due),
            plan: () => '',
            estimate: () => st.fmtMins(t.estimate),
            actual: () => (st.timed(t) ? st.fmtSpent(t.actual) : ''),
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
        const cols = (o.cols === 'all' ? this.colList : this.visibleCols).filter((c) => c.key !== 'plan');
        const rows = o.rows === 'all' ? this.sorted(this.tasks) : this.groups.flatMap((g) => g.tasks);
        // Đợt 25: the current view, grouped: a column with each task's group ("To do › Frontend" with a subgroup)
        const grouped = o.rows === 'view' && this.groupKey !== 'none';
        const groupOf = {};
        if (grouped) for (const g of this.groups) for (const x of g.subs || [{ tasks: g.tasks }]) for (const t of x.tasks) groupOf[t.id] = x.label ? g.label + ' › ' + x.label : g.label;
        const groupHead = grouped ? this.groupOptions[this.groupKey] + (this.subKey ? ' › ' + this.subgroupOptions[this.subKey] : '') : '';
        // The server builds the file from the tasks in this order and these columns (BR13.13)
        const names = [...new Set(Object.values(groupOf))];
        window.taskSync.exportCsv({ project: this.mode === 'my' ? '' : this.code, rows: o.rows, columns: o.cols, subtasks: o.subs ? 1 : 0,
            ids: rows.map((t) => t.id).join(','), cols: cols.map((c) => c.key).join(','),
            ...(grouped ? { group: groupHead, gn: JSON.stringify(names), gi: rows.map((t) => names.indexOf(groupOf[t.id])).join(',') } : {}) });
        this.menu = null;
        this.$dispatch('app-toast', rows.length ? `Exported ${rows.length} task${rows.length === 1 ? '' : 's'} to CSV` : 'Exported the column names only: no task matches the filters');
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
        const tail = this.type === 'documents' ? '' : ' 2.75rem';
        return `grid-template-columns: ${this.nameCol} ${this.visibleCols.map((c) => c.w).join(' ')}${tail}`;
    },
    // An object, not a string: a string :style would wipe x-show's display: none.
    get listMinWidth() {
        const tail = this.type === 'documents' ? '' : ' + 2.75rem';
        return { minWidth: `calc(3rem + ${this.cfg.nameW ? clampW(this.cfg.nameW, NAME_MIN, NAME_MAX) : NAME_MIN}px${tail} + ${this.visibleCols.map((c) => c.w).join(' + ') || '0rem'})` };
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
        this.dragWidth(e, c
            ? (w) => this.setCols(this.colList.map((x) => (x.key === c.key ? { ...x, px: clampW(w, COL_MIN, COL_MAX) } : x)))
            : (w) => (this.cfg.nameW = clampW(w, NAME_MIN, NAME_MAX)));
    },
    // Gantt: drag the right edge of Name (key 'name') or a column; widths in cfg.timeline.widths, same bounds as the List
    tlResize(e, key) {
        const [lo, hi] = key === 'name' ? [NAME_MIN, NAME_MAX] : [COL_MIN, COL_MAX];
        const from = key === 'name' ? this.cfg.timeline?.widths?.name || 272 : this.tlShown.find((c) => c.key === key).w; // not the box: it counts the border
        this.dragWidth(e, (w) => this.setTl({ widths: { ...(this.cfg.timeline || {}).widths, [key]: clampW(w, lo, hi) } }), from);
    },
    tlFit(key) {
        const { [key]: _, ...widths } = (this.cfg.timeline || {}).widths || {};
        this.setTl({ widths });
    },
    // A drag on the edge of a heading (its parent): set(width in px) on every move
    dragWidth(e, set, from) {
        if (e.button !== 0) return;
        e.preventDefault();
        const [x0, w0] = [e.clientX, from ?? e.currentTarget.parentElement.getBoundingClientRect().width];
        this.colSizing = true;
        const move = (ev) => set(w0 + ev.clientX - x0);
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
        if (f.type.endsWith('select') || f.type === 'people') return this.st.options(f, [].concat(v)).map((o) => ({ name: o.name, color: o.color }));
        return [{ name: f.type === 'date' ? this.st.fmtDue(v) : f.type === 'number' ? fmtNumber(v, f.format) : String(v), color: 0 }];
    },
    boardSubsOpen(t) {
        return (this.tabData.boardSubtasks === 'expanded') !== this.subFlip.includes(t.id);
    },

    // ---- Timeline options (plan 10): its table's columns, in cfg.timeline
    get tlCols() {
        return merged(TL_COLUMNS, (this.cfg.timeline || {}).columns);
    },
    get tlShown() {
        const widths = (this.cfg.timeline || {}).widths || {};
        return this.tlCols.filter((c) => c.show).map((c) => ({ ...c, w: widths[c.key] || c.w }));
    },
    // Days from the start date (or the due date) to the due date
    duration(t) {
        const s = this.st.span(t);
        if (!s || t.milestone) return '';
        const n = dayNum(s.to) - dayNum(s.from) + 1;
        return n + (n === 1 ? ' day' : ' days');
    },

    // ---- Calendar options (plan 11): color tasks by a field with colors, narrow weekends, show subtasks (project); in cfg.calendar
    get calOpts() {
        return { colorBy: '', narrowWeekends: true, subtasks: true, ...this.cfg.calendar };
    },
    setCal(patch) {
        this.cfg.calendar = { ...this.calOpts, ...patch };
    },
    get colorFields() {
        return [['section', this.sectionField.name], ...this.customFields.filter((f) => f.type === 'single_select').map((f) => [f.id, f.name])];
    },
    calColor(t) {
        const f = this.tabData.calColorField;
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
        if (!(await window.taskSync.setShift(this.code, v))) this.project.shift = before;
    },
    setTl(patch) {
        this.cfg.timeline = { ...this.cfg.timeline, ...patch };
    },
    get tlColorLabel() {
        return (this.colorFields.find(([k]) => k === this.tlOpts.colorBy) || ['', 'Theme color'])[1];
    },
    // The color of the task's option in the chosen field; null keeps the project's color
    tlColor(t) {
        const f = this.tabData.tlColorField;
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
        return (this.tabData.listSubtasks === 'expanded') !== this.subFlip.includes(t.id);
    },
    tlSubsOpen(t) {
        return (this.tabData.tlSubtasks === 'expanded') !== this.subFlip.includes(t.id);
    },
    // 2026-12-01, như Asana: việc con (List, Board, Gantt) cũng qua bộ lọc; việc con bị ẩn gom thành dòng "Load more subtasks",
    // bấm thì hiện hết. Việc cha không khớp thì cả cây ẩn (đã có: chỉ việc cha khớp mới vẽ). My tasks giữ nguyên.
    subsShown(t) {
        const all = this.st.subsOf(t);
        return this.mode === 'my' || this.moreSubs.includes(t.id) ? all : all.filter((s) => !this.st.get(s.id) || this.match(this.st.get(s.id)));
    },
    subsHidden(t) {
        return t.subtasks.length - this.subsShown(t).length;
    },
    // Như Asana: việc cha đang thu gọn hiện tổng phút của nó và mọi việc con (Estimated, Actual); mở ra thì mỗi dòng giờ riêng
    rolled(t, key) {
        return t.subtasks.length && !this.subsOpen(t) && this.tabData.listSubTotals ? this.st.sumMins(t, key) : t[key] || 0;
    },
    // Dòng tổng ở hàng Add task cuối mỗi nhóm (như Asana): Estimated, Actual, field số; mặc định Sum. Lưu theo view: cfg.totals[cột],
    // cfg.subTotals (false = Hide subtask totals: dòng việc cha và tổng chỉ tính giờ của chính việc)
    aggregates: AGGREGATES,
    totalable(c) {
        return c.key === 'estimate' || c.key === 'actual' || c.field?.type === 'number';
    },
    totalKind(c) {
        return this.tabData.listTotals[c.key] || 'sum';
    },
    setTotal(c, kind) {
        this.cfg.totals = { ...(this.cfg.totals || {}), [c.key]: kind };
    },
    total(g, c) {
        const kind = this.totalKind(c);
        const subs = this.tabData.listSubTotals;
        const val = (t) => (c.field ? t.values[c.key] : c.key === 'actual' && !this.st.timed(t) ? null : (subs ? this.st.sumMins(t, c.key) : t[c.key]) || null);
        const v = aggregate(g.tasks.map(val), kind);
        if (v === null) return '';
        if (kind === 'count') return String(v);
        if (c.field?.format) return fmtNumber(v, c.field.format);
        return c.field ? (+v.toFixed(2)).toLocaleString('en-US') : (c.key === 'actual' ? this.st.fmtSpent : this.st.fmtMins)(Math.round(v)) || '0m';
    },
    setSubtasks(v) {
        this.cfg.subtasks = v;
        this.subFlip = [];
    },
    // 2026-11-30, như Asana: Time tracking của My tasks; cập nhật tại chỗ không cần tải lại trang
    async setMyTracking(on, col = false) {
        try {
            await api('PATCH', '/settings/display', { time_tracking: on });
            if (col && this.cfg.columns?.some((c) => c.key === 'actual')) {
                this.cfg.columns = this.cfg.columns.map((c) => (c.key === 'actual' ? { ...c, show: on } : c));
                await this.$nextTick();
                await window.taskSync?.flushViews(this.scope);
            }
            window.dispatchEvent(new CustomEvent('prefs-changed', { detail: { time_tracking: on } }));
            await window.taskSync?.reload().catch(() => {});
            window.dispatchEvent(new CustomEvent('time-changed'));
        } catch (e) {
            toastOf({ kind: 'error', text: e.message });
        }
    },
    // BR07.01: Time tracking của chỗ này (dự án, hoặc My tasks)
    get tracking() {
        const myOn = window.Alpine?.store?.('prefs')?.timeTracking ?? window.kairoPrefs?.timeTracking;
        return !!(this.mode === 'project' ? this.project?.timeTracking : myOn);
    },
    async trackProject(on = true) {
        try {
            await api('PATCH', `/projects/${this.code}`, { time_tracking: on });
        } catch (e) {
            toastOf({ kind: 'error', text: e.message });
            return false;
        }
        this.st.project(this.code).timeTracking = on;
        dispatchEvent(new CustomEvent('time-tracking', { detail: on })); // không $dispatch: nút của hộp hỏi đã bị gỡ; // công tắc ở Project settings (projectHead)
        await window.taskSync?.reload().catch(() => {});
        return true;
    },
    // 2026-12-02, như Asana: dòng Time tracking ở nút + thêm field, bật một chạm và hiện cột Actual time
    get trackingShown() {
        return this.tracking && this.visibleCols.some((c) => c.key === 'actual');
    },
    get canTrack() {
        return this.mode === 'my' || this.tracking || this.st.isOwner(this.code);
    },
    async addTimeTracking() {
        this.menu = null;
        if (!this.tracking && this.mode === 'my') return this.setMyTracking(true, true);
        if (!this.tracking && !(await this.trackProject())) return;
        if (this.colList.some((c) => c.key === 'actual' && !c.show)) this.toggleCol('actual', true);
    },
    // Delete field của cột Actual time; My tasks đang tắt mà có cột (một dự án bật): chỉ ẩn cột
    async removeTime() {
        this.askTime = false;
        if (this.mode === 'project') return this.trackProject(false);
        if (this.tracking) return this.setMyTracking(false, true);
        this.toggleCol('actual', false);
    },
});
