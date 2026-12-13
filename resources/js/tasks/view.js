// Component taskView của My tasks và trang dự án: tab, phần hiển thị, field, sửa nhanh, việc, thứ tự, section.
// Các tab còn lại nằm ở view-*.js (Đợt 20).
import options from './view-options.js';
import calendar from './view-calendar.js';
import timeline from './view-timeline.js';
import select from './view-select.js';
import documents from './view-documents.js';
import dashboard from './view-dashboard.js';
import workload from './view-workload.js';
import { mix } from '../common/utils.js';
import { iso, dayNum, criticalPath, clone, flip, FIELD_TYPES, NUMBER_FORMATS, fmtNumber, newFormat, VIEW_TYPES, EMBED_SOURCES, DEFAULT_TABS, migrateTab, newView, pageView, loadViews, saveViews, autoInk, recall, keep } from './helpers.js';


// So sánh nông danh sách nhóm/cột/hàng để tab keep-alive không dựng lại x-for khi quay lại mà dữ liệu không đổi (WS4).
const sameGroups = (a, b) => !!a && a.length === b.length && a.every((x, i) => {
    const y = b[i];
    if (x.key !== y.key || x.label !== y.label || x.color !== y.color) return false;
    if (x.tasks.length !== y.tasks.length || !x.tasks.every((t, j) => t.id === y.tasks[j].id)) return false;
    if (!!x.subs !== !!y.subs) return false;
    return !x.subs || sameGroups(x.subs, y.subs);
});
const sameCols = (a, b) => !!a && a.length === b.length && a.every((x, i) => x.key === b[i].key && x.w === b[i].w && x.label === b[i].label && x.show === b[i].show);
const sameTlRows = (a, b) => !!a && a.length === b.length && a.every((x, i) => {
    const y = b[i];
    if (x.key !== y.key || x.kind !== y.kind || x.y !== y.y || x.t?.id !== y.t?.id) return false;
    if (x.g?.key !== y.g?.key || x.g?.label !== y.g?.label || x.g?.color !== y.g?.color) return false;
    if (x.g?.tasks?.length !== y.g?.tasks?.length) return false;
    if (x.g?.tasks && !x.g.tasks.every((t, j) => t.id === y.g.tasks[j]?.id)) return false;
    if (x.sg?.key !== y.sg?.key || x.sg?.label !== y.sg?.label || x.sg?.color !== y.sg?.color) return false;
    if (x.sg?.tasks?.length !== y.sg?.tasks?.length) return false;
    return !x.sg?.tasks || x.sg.tasks.every((t, j) => t.id === y.sg.tasks[j]?.id);
});
const sameTlArrows = (a, b) => !!a && a.length === b.length && a.every((x, i) => x.key === b[i].key && x.d === b[i].d && x.bad === b[i].bad);
const sameCalWeeks = (a, b) => !!a && a.length === b.length && a.every((x, i) => {
    const y = b[i];
    if (x.open !== y.open || x.lanes !== y.lanes || x.days.length !== y.days.length) return false;
    if (!x.days.every((d, j) => d.iso === y.days[j]?.iso && d.out === y.days[j]?.out)) return false;
    if (x.more.length !== y.more.length || !x.more.every((m, j) => m === y.more[j])) return false;
    if (x.items.length !== y.items.length) return false;
    return x.items.every((it, j) => it.t.id === y.items[j].t.id && it.col === y.items[j].col && it.span === y.items[j].span && it.lane === y.items[j].lane && it.cutL === y.items[j].cutL && it.cutR === y.items[j].cutR);
});
const sameDocGroups = (a, b) => !!a && a.length === b.length && a.every((x, i) => {
    const y = b[i];
    if (x.key !== y.key || x.label !== y.label || x.color !== y.color) return false;
    if (x.items.length !== y.items.length || !x.items.every((it, j) => it.key === y.items[j].key && it.name === y.items[j].name && it.at === y.items[j].at && it.a?.category === y.items[j].a?.category)) return false;
    if (!!x.subs !== !!y.subs) return false;
    return !x.subs || sameDocGroups(x.subs, y.subs);
});

export default function register(Alpine, cfg) {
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
        let urlTimer = null;
        // Bản lưu thường (không qua Proxy) cho so sánh nông trong Alpine.effect, tránh tracking/Proxy vòng lặp trên tabData
        const prev = {};

        return mix({
            mode: conf.mode,
            code: conf.code || '',
            evidenceUrl: conf.evidence || '',
            openMsg: +params.get('message') || null, // ?view=messages&message=3 (Inbox) scrolls to that message
            act: false, // the Activity panel of the project is open (UC15.03)
            imp: conf.mode === 'project' && params.get('import') === 'csv', // the Import CSV dialog is open (UC13.12); New project › Import CSV opens it (BR13.15)
            exp: null, // the Export CSV dialog: { rows: 'view' | 'all', cols: 'shown' | 'all', subs } (UC13.11)
            actWho: '', // the person Activity opens filtered to (from a Contribution row)
            types: VIEW_TYPES,
            fieldTypes: FIELD_TYPES,
            numberFormats: NUMBER_FORMATS,
            views, // the tabs, as saved
            def, // the tab that opens first ("Set as default", project only)
            tabScroll: {}, // lưu vị trí cuộn { top, left } theo từng tab id để phục hồi khi quay lại
            seen: { [first.type]: true }, // các loại tab đã mở ít nhất 1 lần (dựng lười rồi giữ sống với content-visibility: hidden)
            // Dữ liệu đã tính riêng từng tab: chỉ cập nhật khi tab đang hiện, tránh kích hoạt reactivity trên các tab đang ẩn (WS4)
            tabData: {
                listGroups: [], listCols: [], listGrid: '', listMinW: {}, listBySection: true, listGroupKey: 'section', listGroupField: null, listTotal: 0, listHidden: 0, listSubtasks: 'collapsed', listSubTotals: true, listTotals: {}, listMoreDone: false, listFiltered: false, listSortDir: {},
                boardGroups: [], boardLanes: [], boardShownFields: [], boardCardClass: '', boardWrap: true, boardColorCols: true, boardBySection: true, boardTotal: 0, boardHidden: 0, boardSubtasks: 'collapsed', boardMoreDone: false, boardFiltered: false,
                calDays: [], calWeeks: [], calCols: '', calTitle: '', calZoom: 'week', calColorField: null,
                tlRows: [], tlArrows: [], tlShown: [], tlLeft: 272, tlWidth: 0, tlHead: { top: [], bottom: [], fine: [] }, tlWeekends: [], tlZoom: 'week', tlBySection: true, tlHidden: 0, tlDayW: 18, tlStart: 0, tlColorField: null, tlBaseOn: false, tlBaseline: null, tlSubtasks: 'collapsed',
                docGroups: [], docCols: [], docGrid: '', docMinW: {}, docLayout: 'grid', docCount: 0, docSortDir: {}, docCatGrouped: false,
                dashCards: [], dashBurn: { n: 28, days: [], top: 2, totalLine: '', totalArea: '', doneLine: '', doneArea: '' },
                dashTeam: { rows: [], total: { name: 'Total', list: [], done: [], points: 0, donePts: 0, share: 0, updates: 0, comments: 0, late: [], soon: [] }, unsized: [] },
                dashMs: [], dashUsesPoints: false, dashProjects: [], dashSectionBars: [], dashDaily: [],
            },
            activeId: first.id,
            pasteAsk: null, // Đợt 25: { key, draft, lines } while "Create N tasks?" is open
            drafts: {}, // tab id -> the config on screen: My tasks edits the saved one, a project a copy until "Save view"
            tabMenu: null,
            tabPos: {}, // where the open tab menu sits: fixed, so the scrolling row does not cut it (an object: a string would undo x-show)
            tabEdge: { over: false, left: false, right: false }, // the row overflows; tabs hidden on each side
            tabRename: null,
            tabDrag: null,
            opts: null, // Options panel page: null (closed), main, columns, filters, sorts, groups
            fieldForm: null, // Add or Edit field dialog: { id, name, type, options }
            askTime: false, // hộp Remove Actual time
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
            moreSubs: [], // việc cha đã bấm "Load more subtasks": hiện cả việc con bộ lọc ẩn (2026-12-01)
            subFlip: [], // tasks whose subtasks show the other way round from the view's setting (P8: kept per tab in this browser)
            drag: null,
            over: null,
            secDrag: null,
            secOver: null, // { id, after }: vị trí thả khi kéo đổi thứ tự section (List, Board, Gantt)
            colDrag: null,
            colOver: null, // { key, after }: where a dragged column heading would land
            colSizing: false, // a heading's edge is being dragged
            sortDrag: null, // index of the Sorts row being dragged
            listDrag: null, // key of the Board field or Timeline column being dragged in Options
            calAt: iso(new Date(window.taskState ? window.taskState.now : Date.now())), // a day inside the week or month the Calendar shows
            tray: false, // the "No date" tray of the Calendar (Gantt has none, like Asana's)
            grab: null, // the day a Calendar task was picked up by
            calOpen: [], // Calendar month: weeks opened by "N more" (first day of the week)
            calWin: null, // Calendar month: the weeks drawn (calWinAt), null until it is shown
            tlNarrow: false, // the Timeline table shows only the names (P8: kept per place in this browser)
            rowOver: null, // { id, after, nest }: the row or card a dragged task would be dropped above or below (BR04.02), or into (nest)
            subDrag: false, // 2026-11-19: kéo một hàng việc con dưới việc cha (List, Timeline): thả ra là bỏ làm việc con
            tlDrag: null, // id of the task whose bar is being dragged
            tlPreview: null, // xem trước khi kéo thanh Gantt (tránh gửi PATCH giữa lúc kéo)
            tlDrop: null, // { kind, rowKey, groupKey, after, target, g, sg }: đích thả dọc trên Gantt
            tlVx: 0, // Timeline: scrollLeft and clientWidth of the scroll box (bars out of view get a < or > button)
            tlVw: 0,
            tlMid: null, // Gantt: the day (a day number, with a fraction) in the middle of the chart, kept across zooms (G1)
            tlHold: 0, // > 0 while the chart is laid out again (tlRecenter): scroll events do not move tlMid
            tlDates: { first: null, last: null }, // Gantt: the first and last day of the tasks' dates (tlAxis)
            tlCrit: { key: '', ids: [], links: [], end: null }, // G3: the critical path (criticalPath), empty when it is off
            tlBase: {}, // G4: the plan on the baseline day, { id: { start, due } } (taskSync.baseline), {} when there is none
            taskMenu: null, // 2026-12-05: menu chuột phải thống nhất cho Task (List, Board, Calendar, Gantt): { multi, t, x, y, toLeft, conv }
            tlBarHot: null, // id of the bar under the pointer: its dates show on the axis (Asana)
            pick: null, // the task last clicked: stays lit (and its dates on the Timeline axis) after its panel closes, like Asana
            tlLink: null, // { x1, y1, x2, y2 } while a link is drawn from a bar
            tlSkip: false, // a bar was just dragged: the click that ends the drag does not open it
            tlGhost: null, // { id, from, to, span } the outlined bar under the pointer on the row of a task with no date
            tlHot: null, // id of the task row under the pointer: the row lights up, its bar shows its handles and dates (Asana's Gantt)
            sel: [], // Đợt 12: id các việc đang chọn (Ctrl/Cmd+click, Shift+click), như Asana; Esc không bỏ chọn, bỏ bằng ✕
            selAt: null, // việc bấm sau cùng: đầu dải của Shift+click
            docSel: [], // 2026-12-05: key các tài liệu đang chọn ở Documents (Ctrl/Cmd+click, Shift+click)
            docSelAt: null, // key tài liệu neo của Shift+click
            docMenu: null, // 2026-12-05: menu chuột phải tài liệu { multi, item, x, y, toLeft, mv, sure }
            docDrag: null, // 2026-12-05: key tài liệu đang kéo để đổi nhóm Category
            docOver: null, // khóa nhóm Category đang rê chuột qua khi kéo
            bulkDue: '', // ngày của nút "Set due date" trên thanh chọn nhiều
            bulkPop: null, // 2026-12-05: popover mở từ menu ... thanh chọn nhiều ('fields' | 'collab')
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
                // Đợt 26: đang chọn việc/tài liệu thì bấm chỗ khác (không giữ Ctrl/Cmd/Shift: mục khác, nút bất kỳ) hay bấm chuột phải là
                // bỏ chọn; trừ thanh nổi ("Selected tasks" / "Selected documents") và các menu, hộp nó mở.
                // Hàng đang tô (pick) thì giữ như Asana: chỉ đổi khi bấm việc khác hoặc Add task (startAdd), đóng panel vẫn tô
                const unpick = (e) => {
                    if ((!this.sel.length && !this.docSel.length) || e.target.closest?.('[aria-label="Selected tasks"], [aria-label="Selected documents"], [role=menu], [role=dialog], [role=status], [x-ref=pop]')) return;
                    if (e.type === 'mousedown' && (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey)) return;
                    // Chuột phải lên mục Task / Documents: giữ lại vùng chọn để taskMenuAt / docMenuAt quyết định giữ nhóm hay mở menu 1 mục
                    if (!(e.type === 'contextmenu' && e.target.closest?.('[data-task-item]'))) this.sel = [];
                    if (!(e.type === 'contextmenu' && e.target.closest?.('[data-doc-item]'))) this.docSel = [];
                };
                addEventListener('mousedown', unpick, true);
                addEventListener('contextmenu', unpick, true);
                addEventListener('prefs-changed', (e) => {
                    if ('week_start' in (e.detail || {}) && this.calWin) this.calWin = this.calWinAt(this.calAt);
                });
                addEventListener('away-changed', () => {
                    if (this.type === 'workload' && this.wlRange) this.wlLoad();
                });
                addEventListener('kairo-sync-workload', () => {
                    if (this.type === 'workload' && this.wlRange) this.wlLoad();
                });
                // Nhóm đã thu gọn (List, Board, Timeline, Documents) nhớ theo nơi (My tasks, từng dự án) trong trình duyệt này
                const shutKey = 'kairo.collapsed.' + this.scope;
                const saved = recall(shutKey);
                if (Array.isArray(saved)) this.collapsed = saved.filter((k) => ['string', 'number'].includes(typeof k));
                this.$watch('collapsed', (v) => keep(shutKey, v));
                // P8: mũi tên việc con nhớ theo từng tab (openView nạp lại), Timeline "chỉ hiện tên" theo nơi; việc đã xóa thì bỏ
                // khỏi danh sách lúc lưu (việc đã xong chưa tải cũng bị bỏ: chỉ mất trạng thái mũi tên của nó)
                this.$watch('subFlip', (v) => {
                    const live = v.filter((id) => this.st.get(id));
                    keep(this.flipKey, live.length ? live : null);
                });
                const narrowKey = 'kairo.tlNarrow.' + this.scope;
                this.tlNarrow = recall(narrowKey) === true;
                this.$watch('tlNarrow', (v) => keep(narrowKey, v || null));
                // Gantt: ngày đầu, ngày cuối của các việc tính lại khi đang ở Timeline và ngày đổi; trục đổi thì giữ ngày giữa khung
                Alpine.effect(() => {
                    if (this.type !== 'timeline') return;
                    const spans = this.tlFamily(this.tasks).map((t) => this.st.span(t)).filter(Boolean);
                    const first = spans.length ? Math.min(...spans.map((s) => dayNum(s.from))) : null;
                    const last = spans.length ? Math.max(...spans.map((s) => dayNum(s.to))) : null;
                    if (first !== this.tlDates.first || last !== this.tlDates.last) this.tlDates = { first, last };
                });
                // G3: đường găng khi bật Highlight critical path (tính lại khi ngày, phụ thuộc hay ngày làm việc của dự án đổi)
                Alpine.effect(() => {
                    const on = this.type === 'timeline' && this.mode === 'project' && this.tlOpts.critical;
                    const list = on ? this.tlFamily(this.tasks).filter((t) => t.due) : [];
                    const cp = criticalPath(list.map((t) => ({ id: t.id, ...this.st.span(t), blockedBy: t.blockedBy })), on && this.project.workDays === 'business');
                    const key = [...cp.ids, '|', ...cp.links, cp.end].join();
                    if (key !== this.tlCrit.key) this.tlCrit = { key, ids: [...cp.ids], links: [...cp.links], end: cp.end };
                });
                // G4: baseline tải lại khi đổi ngày hay sang tab khác; lần tải cũ về muộn thì bỏ
                let baseKey = '';
                Alpine.effect(() => {
                    const date = this.type === 'timeline' && this.mode === 'project' ? this.tlOpts.baseline : null;
                    const key = date ? this.code + '|' + date : '';
                    if (key === baseKey) return;
                    baseKey = key;
                    this.tlBase = {};
                    if (date) window.taskSync?.baseline(this.code, date).then((m) => baseKey === key && (this.tlBase = m));
                });
                this.$watch('tabData.tlStart', () => this.type === 'timeline' && this.tlRecenter());
                // BR05.02: Workload dựng lại khi việc, bộ lọc hay khung đổi; đóng panel thì tải lại (Actual time, giờ làm có thể vừa đổi)
                Alpine.effect(() => this.type === 'workload' && this.wlBuild());
                this.$watch('wlRange', () => this.wlLoad());
                this.$watch('panel', (id) => id === null && this.wlLoad());
                // WS4: mỗi tab chỉ tính lại dữ liệu khi đang hiện; khi sang tab khác, giữ nguyên tham chiếu để DOM ẩn không phải diff
                const sortMapOf = (cols) => {
                    const out = { alpha: this.sortDir('alpha') };
                    for (const c of cols) {
                        const sk = this.colSort(c);
                        if (sk) out[c.key] = this.sortDir(sk);
                    }
                    return out;
                };
                const sameObj = (a, b) => {
                    const ka = Object.keys(a || {}), kb = Object.keys(b || {});
                    return ka.length === kb.length && ka.every((k) => a[k] === b[k]);
                };
                const setTab = (key, val, eq) => {
                    if (key in prev && (eq ? eq(prev[key], val) : prev[key] === val)) return;
                    prev[key] = val;
                    this.tabData[key] = val;
                };
                Alpine.effect(() => {
                    if (this.type !== 'list') return;
                    const cols = this.visibleCols;
                    setTab('listCols', cols, sameCols);
                    setTab('listGrid', this.gridStyle);
                    const mw = this.listMinWidth;
                    if (prev.listMinW?.minWidth !== mw.minWidth) { prev.listMinW = mw; this.tabData.listMinW = mw; }
                    setTab('listBySection', this.bySection);
                    setTab('listGroupKey', this.groupKey);
                    const gf = this.groupField;
                    if ((prev.listGroupField?.id ?? null) !== (gf?.id ?? null)) { prev.listGroupField = gf; this.tabData.listGroupField = gf; }
                    setTab('listSubtasks', this.cfg.subtasks || 'collapsed');
                    setTab('listSubTotals', this.cfg.subTotals !== false);
                    setTab('listTotals', { ...(this.cfg.totals || {}) }, sameObj);
                    setTab('listSortDir', sortMapOf(cols), sameObj);
                    setTab('listMoreDone', this.moreDone);
                    setTab('listFiltered', !!(this.activeFilters || this.q));
                    const groups = this.groups;
                    setTab('listGroups', groups, sameGroups);
                    setTab('listTotal', groups.reduce((n, g) => n + g.tasks.length, 0));
                    setTab('listHidden', this.hiddenGroupsList.length);
                });
                Alpine.effect(() => {
                    if (this.type !== 'board') return;
                    const b = this.board;
                    setTab('boardShownFields', this.cardFields.filter((c) => c.show), sameCols);
                    setTab('boardCardClass', this.cardClass);
                    setTab('boardWrap', !!b.wrapTaskName);
                    setTab('boardColorCols', !!b.colorColumns);
                    setTab('boardSubtasks', b.subtasks);
                    setTab('boardBySection', this.bySection);
                    setTab('boardMoreDone', this.moreDone);
                    setTab('boardFiltered', !!(this.activeFilters || this.q));
                    const groups = this.groups;
                    setTab('boardGroups', groups, sameGroups);
                    setTab('boardLanes', this.boardLanes, sameGroups);
                    setTab('boardTotal', groups.reduce((n, g) => n + g.tasks.length, 0));
                    setTab('boardHidden', this.hiddenGroupsList.length);
                });
                Alpine.effect(() => {
                    if (this.type !== 'calendar') return;
                    const cf = (this.calOpts.colorBy && this.fieldOf(this.calOpts.colorBy)) || null;
                    if ((prev.calColorField?.id ?? null) !== (cf?.id ?? null)) { prev.calColorField = cf; this.tabData.calColorField = cf; }
                    setTab('calCols', this.calCols);
                    setTab('calTitle', this.calTitle);
                    setTab('calZoom', this.zoom);
                    const days = this.calDays;
                    if (!prev.calDays || prev.calDays.length !== days.length || prev.calDays[0]?.iso !== days[0]?.iso) { prev.calDays = days; this.tabData.calDays = days; }
                    setTab('calWeeks', this.calWeeks, sameCalWeeks);
                });
                Alpine.effect(() => {
                    if (this.type !== 'timeline') return;
                    setTab('tlDayW', this.dayW);
                    setTab('tlStart', this.tlStart);
                    const cf = (this.tlOpts.colorBy && this.fieldOf(this.tlOpts.colorBy)) || null;
                    if ((prev.tlColorField?.id ?? null) !== (cf?.id ?? null)) { prev.tlColorField = cf; this.tabData.tlColorField = cf; }
                    setTab('tlBaseOn', this.tlOpts.showBaseline !== false);
                    setTab('tlBaseline', this.tlOpts.baseline || null);
                    setTab('tlSubtasks', this.cfg.subtasks || 'collapsed');
                    const shown = this.tlShown;
                    setTab('tlShown', shown, sameCols);
                    setTab('tlLeft', this.tlNarrow ? 260 : (this.cfg.timeline?.widths?.name || 272) + shown.reduce((w, c) => w + c.w, 0));
                    setTab('tlWidth', this.tlWidth);
                    setTab('tlHead', this.tlHead);
                    const wk = this.tlWeekends;
                    if (!prev.tlWeekends || prev.tlWeekends.length !== wk.length || prev.tlWeekends[0] !== wk[0]) { prev.tlWeekends = wk; this.tabData.tlWeekends = wk; }
                    setTab('tlZoom', this.zoom);
                    setTab('tlBySection', this.bySection);
                    const rows = this.tlRows;
                    setTab('tlRows', rows, sameTlRows);
                    setTab('tlArrows', this.tlArrowsOf(rows), sameTlArrows);
                    setTab('tlHidden', this.hiddenGroupsList.length);
                });
                Alpine.effect(() => {
                    if (this.type !== 'documents' || this.page) return;
                    const cols = this.visibleCols;
                    setTab('docCols', cols, sameCols);
                    setTab('docGrid', this.gridStyle);
                    const mw = this.listMinWidth;
                    if (prev.docMinW?.minWidth !== mw.minWidth) { prev.docMinW = mw; this.tabData.docMinW = mw; }
                    setTab('docLayout', this.layout);
                    setTab('docCatGrouped', this.docCatGrouped);
                    setTab('docSortDir', sortMapOf(cols), sameObj);
                    setTab('docCount', this.fileItems.length);
                    setTab('docGroups', this.fileGroups, sameDocGroups);
                });
                let dashSig = '';
                Alpine.effect(() => {
                    if (this.type !== 'dashboard') return;
                    const td = this.tabData;
                    const work = this.work;
                    const tw = this.mode === 'project' ? this.teamWork : [];
                    const p = this.mode === 'project' ? this.st.project(this.code) : null;
                    const sig = [
                        this.mode, work.length, tw.length, this.st.now.getTime(), this.st.blocks.length,
                        p?.counts ? JSON.stringify(p.counts) : '',
                        p?.members ? p.members.join(',') : '',
                        this.sections.map((s) => `${s.id}:${s.name}:${s.color ?? ''}`).join(','),
                        ...work.map((t) => `${t.id}:${t.status}:${t.due}:${t.completedAt}:${t.assignee}:${t.milestone}:${t.project}:${t.values?.[this.skey] ?? ''}:${this.pts(t)}`),
                        ...(this.mode === 'project' ? tw.map((t) => `${t.id}:${t.status}:${t.due}:${t.assignee}:${this.pts(t)}`) : []),
                        ...(this.mode === 'project' ? this.tasks.filter((t) => t.milestone).map((m) => `${m.id}:${m.due}:${m.status}:${m.blockedBy.join(',')}`) : []),
                        ...(this.mode === 'my'
                            ? [
                                  this.st.baseRev,
                                  this.st.projects.map((pj) => `${pj.code}:${pj.name}:${pj.route}:${pj.archived ? 1 : 0}:${pj.due || ''}:${pj.status || ''}:${pj.tasksDone ?? 0}:${pj.tasksTotal ?? 0}`).join(','),
                                  this.st.items.filter((t) => t.project && !t.parent && !t.milestone).map((t) => `${t.id}:${t.project}:${t.status}`).join(','),
                              ]
                            : []),
                    ].join('|');
                    if (sig === dashSig) return;
                    dashSig = sig;
                    td.dashCards = this.dashCards;
                    if (this.mode === 'project') {
                        td.dashUsesPoints = this.usesPoints;
                        td.dashBurn = this.burn;
                        td.dashTeam = this.team;
                        td.dashMs = this.milestoneRows;
                    } else {
                        td.dashProjects = this.projectRows;
                        td.dashSectionBars = this.sectionBars;
                        td.dashDaily = this.daily;
                    }
                });

                this.openView(this.activeId);
                // ?view=documents&page=3 opens that page from Documents (a document card links to its page this way)
                const p = this.pages.find((x) => x.id === +params.get('page'));
                if (p) this.openPage(p);
                if (params.get('full') === '1' && this.page) this.setFull(true);
                // A Viewer (or anyone in an archived project) can change a view on screen but never saves it (PUT /views)
                window.taskSync?.showTabs(this.scope, this);
                this.$watch('views', () => this.canSave && saveViews(this.scope, this));
                // P1 (2026-11-19): nội dung page tải khi page hiện ra; Dashboard, Workload, Overview (Milestones) cần đủ việc đã xong nên nạp tới hết
                const need = () => {
                    if (this.page) window.taskSync?.loadPage(this.page);
                    if (['dashboard', 'workload', 'overview'].includes(this.type) && this.st.doneNext) window.taskSync?.loadDone(this.scope, true);
                };
                this.$watch('page', need);
                this.$watch('type', need);
                need();
                this.$watch('def', () => this.canSave && saveViews(this.scope, this));
                // The task details and the Options panel take the same place on the right.
                this.$watch('panel', (id) => id !== null && (this.opts = null));
                this.$watch('bulkDue', (v) => (this.dueSkip ? (this.dueSkip = false) : this.sel.length && this.bulkSetDue(v)));
                this.$watch('sel', (v) => !v.length && (this.bulkPop = null));
            },

            // ---- tabs (D12)
            get st() {
                return this.$store.tasks;
            },
            get scope() {
                return this.mode === 'my' ? 'my' : this.code;
            },
            get flipKey() {
                return 'kairo.subflip.' + this.scope + '.' + this.activeId;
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
                return this.mode === 'my' || this.st.canEdit(this.code);
            },
            // A project view has unsaved changes: show "Save view".
            get dirty() {
                return this.mode === 'project' && JSON.stringify(this.cfg) !== JSON.stringify(this.active.config);
            },
            scrollElOf(t) {
                return { list: this.$refs.listScroll, board: this.$refs.boardScroll, calendar: this.$refs.cal, timeline: this.$refs.tl, documents: this.$refs.docScroll }[t] || null;
            },
            openView(id) {
                const prevEl = this.scrollElOf(this.type);
                if (prevEl && this.activeId) this.tabScroll[this.activeId] = { top: prevEl.scrollTop, left: prevEl.scrollLeft };
                const v = this.views.find((x) => x.id === id) || this.views[0];
                const firstVisit = !this.seen[v.type];
                if (firstVisit) this.seen[v.type] = true;
                this.activeId = v.id;
                const split = v.type === 'calendar' || v.type === 'timesheets';
                if (this.st.splitPanel !== split) this.st.splitPanel = split;
                if (!this.drafts[v.id]) this.drafts[v.id] = this.mode === 'my' ? v.config : clone(v.config);
                if (this.tabMenu !== null) this.tabMenu = null;
                if (this.menu !== null) this.menu = null;
                if (this.pageId !== null) this.pageId = null;
                if (this.drill !== null) this.drill = null;
                if (this.pageFull) this.pageFull = false;
                if (this.embedEdit) this.embedEdit = false;
                if (this.embedErr) this.embedErr = '';
                const flips = recall(this.flipKey);
                const nextFlips = Array.isArray(flips) ? flips.filter((k) => ['string', 'number'].includes(typeof k)) : [];
                if (this.subFlip.length !== nextFlips.length || this.subFlip.some((x, i) => x !== nextFlips[i])) this.subFlip = nextFlips;
                if (this.sel.length) this.sel = [];
                if (this.bulkPop !== null) this.bulkPop = null;
                if (this.taskMenu !== null) this.taskMenu = null;
                if (this.docSel.length) this.docSel = [];
                if (this.docSelAt !== null) this.docSelAt = null;
                if (this.docMenu !== null) this.docMenu = null;
                if (this.docDrag !== null) this.docDrag = null;
                if (this.docOver !== null) this.docOver = null;
                if (this.secDrag !== null) this.secDrag = null;
                if (this.secOver !== null) this.secOver = null;
                if (this.tlDrag !== null) this.tlDrag = null;
                if (this.tlPreview !== null) this.tlPreview = null;
                if (this.tlDrop !== null) this.tlDrop = null;
                if (this.pick !== null) this.pick = null;
                if (!this.tooled && this.opts !== null) this.opts = null;
                const savedScroll = this.tabScroll[v.id];
                if (v.type === 'timeline') {
                    this.$nextTick(() => {
                        const el = this.$refs.tl;
                        if (!el) return;
                        if (savedScroll) {
                            if (el.scrollTop !== savedScroll.top) el.scrollTop = savedScroll.top;
                            if (el.scrollLeft !== savedScroll.left) el.scrollLeft = savedScroll.left;
                            if (!this.tlVw || this.tlVx !== savedScroll.left) requestAnimationFrame(() => this.type === 'timeline' && this.tlSeen());
                        } else {
                            this.navToday(false);
                        }
                    });
                } else if (v.type === 'workload') {
                    this.$nextTick(() => this.navToday(false));
                } else if (v.type === 'calendar') {
                    this.$nextTick(() => {
                        const el = this.$refs.cal;
                        if (savedScroll && el) {
                            if (el.scrollTop !== savedScroll.top) el.scrollTop = savedScroll.top;
                            if (el.scrollLeft !== savedScroll.left) el.scrollLeft = savedScroll.left;
                        } else if (this.zoom === 'month') {
                            this.calGo(this.calAt);
                        }
                    });
                } else if (savedScroll) {
                    this.$nextTick(() => {
                        const el = this.scrollElOf(v.type);
                        if (el) {
                            if (el.scrollTop !== savedScroll.top) el.scrollTop = savedScroll.top;
                            if (el.scrollLeft !== savedScroll.left) el.scrollLeft = savedScroll.left;
                        }
                    });
                }
                const nextUrl = v.id === this.def ? location.pathname : '?view=' + v.id;
                clearTimeout(urlTimer);
                urlTimer = setTimeout(() => {
                    if (this.pageId !== null) return;
                    history.replaceState(null, '', nextUrl);
                }, 80);
            },
            setUrl(url) {
                clearTimeout(urlTimer);
                urlTimer = null;
                history.replaceState(null, '', url);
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
            // Click a tab to open it; click the open tab, or right-click any tab, for its menu (like Asana).
            tabClick(v, el) {
                if (v.id !== this.activeId) return this.openView(v.id);
                this.tabMenuFor(v, el, this.tabMenu !== v.id);
            },
            tabMenuFor(v, el, open = true) {
                if (!this.canSave) return;
                const r = el.getBoundingClientRect();
                this.tabPos = { top: r.bottom + 6 + 'px', left: Math.max(8, Math.min(r.left, innerWidth - 232)) + 'px' }; // 232: w-56 + 8
                this.tabMenu = open ? v.id : null;
            },
            // The row of tabs when it overflows (like Asana): which ends hide tabs, one page per arrow, the open tab in sight.
            tabEdges() {
                const el = this.$refs.tabs, max = el.scrollWidth - el.clientWidth;
                this.tabEdge = { over: max > 1, left: max > 1 && el.scrollLeft > 1, right: max > 1 && el.scrollLeft < max - 1 };
            },
            scrollTabs(dir) {
                const el = this.$refs.tabs;
                el.scrollBy({ left: dir * (el.clientWidth - 40), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            },
            showTab() {
                if (!this.tabEdge.over) return;
                requestAnimationFrame(() => {
                    const el = this.$refs.tabs, r = el?.getBoundingClientRect(), a = el?.querySelector('[aria-current]')?.getBoundingClientRect();
                    if (!a) return;
                    // not scrollIntoView: that also moves the page. 40: the faded end
                    if (a.left < r.left + 40) el.scrollLeft -= r.left + 40 - a.left;
                    else if (a.right > r.right - 40) el.scrollLeft += a.right - r.right + 40;
                });
            },
            // The + menu: List, Board, Calendar, Timeline any number of times; the others only when they were removed.
            // A one-of-a-kind view (Dashboard, Messages) stays in the menu when it is already a tab: `tab` is that
            // tab's id and picking it opens it, so people always know where to get it back after removing it.
            get addTypes() {
                return Object.entries(this.types)
                    .filter(([k, t]) => (!t.project || this.mode === 'project') && (!t.timed || this.tracking || this.st.isOwner(this.code)))
                    .map(([k, t]) => ({ type: k, ...t, tab: t.many ? null : (this.views.find((v) => v.type === k) || {}).id || null }));
            },
            // A Page tab is a new page of this place, pinned: its title is the tab's name (typed in the editor).
            async addView(type) {
                if (this.types[type].timed && !this.tracking && !(await this.trackProject())) return; // như Asana: thêm Timesheets là bật Time tracking
                if (type === 'page') {
                    const p = await window.taskSync.createPage(this.scope);
                    if (!p) return;
                    const v = pageView(p.id);
                    this.views.push(v);
                    this.menu = null;
                    this.openView(v.id);
                    return this.focusIn('[data-page-title]');
                }
                const v = newView(type);
                this.views.push(v);
                this.menu = null;
                this.openView(v.id);
                if (type === 'embed') this.openEmbed();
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
                return ['list', 'board', 'calendar', 'timeline', 'workload'].includes(this.type);
            },
            // Documents has the toolbar too, but not while one of its pages is open in the editor.
            get tooled() {
                return this.forTasks || (this.type === 'documents' && !this.page);
            },
            // Calendar and Gantt place tasks by date: a zoom; the Calendar also has a "No date" tray.
            get dated() {
                return this.type === 'calendar' || this.type === 'timeline';
            },
            get project() {
                return this.st.project(this.code) || {};
            },
            get tasks() {
                const { items, me } = this.st;
                // Việc con (Đợt 5) có dòng riêng ở My tasks; ở dự án chỉ hiện dưới việc cha
                return items.filter((t) => (this.mode === 'my' ? t.assignee === me : t.project === this.code && !t.parent));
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
                return (p.members || []).filter((n) => !(p.readers || []).includes(n) && n !== this.st.me);
            },
            async saveAccess() {
                const { f, access, editors } = this.accessForm;
                const idOf = (n) => Object.keys(this.st.people).find((id) => this.st.people[id] === n);
                const ids = access === 'selected' ? editors.map(idOf).filter(Boolean) : [];
                if (access === 'selected' && !ids.length) return this.$dispatch('app-toast', { kind: 'error', text: 'Pick at least one editor, or choose another option.' });
                this.accessForm = null;
                const saved = f.col ? await window.taskSync.setColumnAccess(this.code, f.col, access, ids) : await window.taskSync.setFieldAccess(f, access, ids);
                if (saved && f.col) (this.st.project(this.code).columns ||= {})[f.col] = saved;
                else if (saved) Object.assign(f, { access: saved.access, editors: saved.editors, locked: saved.locked });
                this.$dispatch('app-toast', access === 'all' ? 'Every project member can edit ' + f.name + ' again' : f.name + ' is now locked for the others');
            },
            openField(f, name = '', tab = 'new') {
                this.menu = null;
                this.fieldFor = '';
                this.askDelete = false;
                this.fieldForm = typeof f === 'string' ? { id: '', name: name.trim(), type: f, options: [], format: newFormat(f), tab } : { id: f.id, system: f.system, name: f.name, type: f.type, options: clone(f.options), format: f.format ? { ...f.format } : null, tab: 'new' };
                if (this.fieldForm.type.endsWith('select') && !this.fieldForm.options.length) this.addOption(false);
                this.focusIn('[data-field-name]');
            },
            // "+ Add custom field" at the end of the Group or Subgroup dropdown (Asana): the dropdown keeps its value until the field is saved
            newGroupField(which, el) {
                el.value = which === 'group' ? this.groupKey : this.subKey;
                this.openField('single_select');
                this.fieldFor = which;
            },
            // Format of a number field (Asana's dialog): Number, Percent, Currency or None, the decimals and an example
            setFormat(kind) {
                this.fieldForm.format = newFormat('number', kind);
            },
            get formatExample() {
                const f = this.fieldForm?.format;
                return f ? fmtNumber(f.kind === 'percent' ? 100 : 1000, f) : '1000';
            },
            addOption(focus = true) {
                const n = this.fieldForm.options.length;
                this.fieldForm.options.push({ id: 'o' + Math.random().toString(36).slice(2, 7), name: '', color: autoInk(n) });
                if (focus) this.$nextTick(() => [...root.querySelectorAll('[data-option-input]')].pop()?.focus());
            },
            saveField() {
                const form = this.fieldForm;
                if (form.system === 'category') return this.saveCats(form); // Category của Documents (view-documents.js)
                const name = form.name.trim();
                if (!name) return this.focusIn('[data-field-name]');
                const options = form.type.endsWith('select') ? form.options.filter((o) => o.name.trim()).map((o) => ({ ...o, name: o.name.trim() })) : [];
                if (form.system === 'section' && !options.length) return this.$dispatch('app-toast', 'Keep at least one section');
                if (form.id) {
                    const f = this.st.field(form.id);
                    window.taskSync.renameField(f, name);
                    if (f.type === 'number' && !f.system) window.taskSync.formatField(f, form.format);
                    // A value whose option was removed is cleared (on tasks and pages); a task always has a section, so it
                    // goes to the first.
                    const ok = (id) => options.some((o) => o.id === id);
                    const clear = () => this.st.valued().forEach((t) => {
                        const v = t.values[f.id];
                        if (Array.isArray(v)) t.values[f.id] = v.filter(ok);
                        else if (f.type === 'single_select' && v && !ok(v)) t.values[f.id] = f.system ? options[0].id : '';
                    });
                    this.saveOptions(f, options, clear);
                    this.$dispatch('app-toast', 'Field saved');
                } else {
                    const f = this.st.addField(this.scope, { name, type: form.type, options, format: form.type === 'number' ? form.format : null });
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
                const def = { name: f.name, type: f.type, options: clone(f.options || []), format: f.format };
                try {
                    const item = await window.taskSync.saveFieldTemplate(def);
                    this.st.library = [...this.st.library.filter((l) => l.lib !== item.lib), item];
                    this.$dispatch('app-toast', '“' + f.name + '” saved to your fields. Add it to any project from Add field');
                } catch (e) {
                    this.$dispatch('app-toast', { kind: 'error', text: e.message });
                }
            },
            async forgetFieldTemplate(l) {
                try {
                    if (l.id) await window.taskSync.forgetFieldTemplate(l.id);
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
                    const el = [...root.querySelectorAll(selector)].find((e) => e.offsetParent && !e.closest('[inert]'));
                    if (el) select ? el.select() : el.focus();
                    else if (frames) requestAnimationFrame(() => go(frames - 1));
                };
                this.$nextTick(() => go(30));
            },
            stopEditing() {
                this.adding = this.newSection = this.renaming = this.editing = this.tabRename = this.addAt = null;
                this.draft = '';
            },

            // ---- tasks
            // The toolbar "Add task": into the first group when the tasks are grouped by a field, else a row above the list.
            addTop(milestone = false) {
                if (!this.canOrder) return;
                if (this.type === 'calendar') {
                    this.navToday();
                    this.startAdd('d:' + iso(this.st.now)); // Month keeps the 1st in calAt
                } else if (this.type === 'workload') this.startAdd('_top');
                else this.startAdd(this.groupField && this.groups[0] ? this.groups[0].key : '_top');
                this.addMs = milestone;
            },
            startAdd(key) {
                if (!this.canOrder) return;
                this.stopEditing();
                this.addMs = false;
                this.menu = null;
                this.pick = null; // như Asana: tô chuyển sang ô nhập việc mới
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
                return this.mode === 'project' ? { project: this.code, assignee: '', ...ms } : ms; // BR02.09: a new project task has no one on it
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
                const values = f && !f.locked && gk !== '_none' ? { [f.id]: this.groupValue(f, gk) } : {};
                if (sk !== undefined && this.subField && !this.subField.locked && sk !== '_none') values[this.subField.id] = this.groupValue(this.subField, sk);
                // My tasks nhóm theo Project: thêm trong nhóm một dự án thì việc thuộc dự án đó, giao cho mình (như Asana)
                const inProject = this.mode === 'my' && this.groupKey === 'project' && gk && gk !== '_me' ? { project: gk, assignee: this.st.me } : {};
                const t = this.st.create({ title, values, ...this.newWhere, ...inProject });
                this.tlAutoDates(t);
                if (quiet) return t;
                const where = inProject.project ? this.st.pname(gk) : f ? this.groups.find((g) => g.key === gk)?.label || 'No ' + f.name : this.sections[0].name;
                this.$dispatch('app-toast', 'Added ' + (t.milestone ? 'milestone ' : '') + '“' + title + '” to ' + where + (t.milestone ? '. Give it a due date' : ''));
                // A new milestone has no date yet: open it so the due date is the next thing to set (as from the Overview).
                if (t.milestone) this.panel = t.id;
                else if (keep) {
                    // From the toolbar row (above the list) go on at the end of the group the task went to
                    this.adding = key === '_top' ? this.groups.find((g) => g.tasks.some((x) => x.id === t.id))?.key ?? key : key;
                    this.focusIn('[data-add-input]');
                }
            },
            // sub: hàng việc con dưới việc cha (khóa 's' + id), để hàng riêng của cùng việc con ở My tasks không mở ô theo
            startEdit(t, sub = false) {
                if (!this.st.canRestore(t)) return void (this.panel = t.id); // chỉ đọc: bấm tên mở chi tiết
                this.stopEditing();
                this.editing = sub ? 's' + t.id : t.id;
                this.draft = t.title;
                this.focusIn('[data-title-input]', true);
            },
            commitEdit(t) {
                if (this.editing !== t.id && this.editing !== 's' + t.id) return;
                const title = this.draft.trim();
                if (title) t.title = title;
                this.editing = null;
                this.draft = '';
            },
            // Dropped on a group (or a subgroup in it): the task takes its value of each field the list is grouped by.
            move(to, sub = null, list = this.dragged()) {
                const out = this.subDrag;
                this.drag = this.over = this.rowOver = null;
                this.subDrag = false;
                if (out) return this.st.setParent(list[0], null).then((ok) => ok && this.move(to, sub, list));
                if ([this.groupField, sub && this.subField].some((f) => f && f.locked)) return this.$dispatch('app-toast', this.st.lockHint([this.groupField, this.subField].find((f) => f && f.locked)));
                const g = this.groups.find((x) => x.key === to);
                const s = sub && (g?.subs || this.boardLanes || []).find((x) => x && x.key === sub);
                this.st.undoable(list, ['values'], () => this.movedText(list, g, s), () => list.forEach((t) => {
                    if (this.groupField) this.st.setValue(t, this.groupField, this.groupValue(this.groupField, to));
                    if (sub && this.subField) this.st.setValue(t, this.subField, this.groupValue(this.subField, sub));
                }));
            },
            // Câu của toast kéo sang nhóm khác (kế hoạch Undo bước 4)
            movedText(list, g, s) {
                return `${list.length === 1 ? '“' + list[0].title + '”' : list.length + ' tasks'} moved to ${[g?.label, s?.label].filter(Boolean).join(' · ')}`;
            },
            // Đợt 12: kéo một việc đang chọn thì kéo cả nhóm đã chọn (theo thứ tự hàng), như Asana
            dragged() {
                const t = this.st.get(this.drag);
                if (!t) return [];
                // Việc con đang chọn (Timeline) không đi theo khi kéo nhóm sang section khác: chúng theo việc cha
                return this.sel.length > 1 && this.sel.includes(t.id) && !this.subDrag ? this.visibleOrder.filter((x) => this.sel.includes(x.id) && (this.mode === 'my' || !x.parent)) : [t];
            },

            // ---- custom order (BR04.02): drag a row or card onto another one, or Move up / Move down from the grip menu.
            // The project order is shared, so only owners and editors change it; My tasks is mine.
            get canOrder() {
                return this.mode === 'my' || this.st.canEdit(this.code);
            },
            orderHint() {
                this.$dispatch('app-toast', `Sorted by ${this.sorts[this.sortKey]}. Clear the sort to drag tasks into your own order.`);
            },
            // Above or below the middle of the row or card under the pointer. nest (List, Timeline; 2026-11-19): the middle half
            // of a row makes the one dragged task a subtask of that row (of its parent when the row is a subtask in My tasks).
            rowAt(e, t, nest = false) {
                const r = e.currentTarget.getBoundingClientRect(), y = (e.clientY - r.top) / r.height;
                this.rowOver = { id: t.id, after: y > 0.5, nest: nest && y > 0.25 && y < 0.75 && this.dragged().length === 1 };
            },
            // Put t into list (the tasks of one group, in view order) at index i of the list without t.
            place(t, list, i) {
                const rest = list.filter((x) => x.id !== t.id);
                const k = this.mode === 'my' ? 'myPos' : 'pos';
                const a = rest[i - 1], b = rest[i];
                t[k] = a && b ? (a[k] + b[k]) / 2 : a ? a[k] + 1 : b ? b[k] - 1 : 0;
            },
            // s: the subgroup the target row is in (List with a subgroup)
            dropRow(target, g, s = null, moving = this.dragged(), over = this.rowOver) {
                const after = over && over.after, out = this.subDrag;
                this.drag = this.over = this.rowOver = null;
                this.subDrag = false;
                if (!moving.length || moving.some((x) => x.id === target.id)) return;
                if (over?.nest) return this.st.setParent(moving[0], target.parent ? target.parent.id : target.id);
                if (out) return this.st.setParent(moving[0], null).then((ok) => ok && this.dropRow(target, g, s, moving, { after }));
                const locked = [this.groupField, s && this.subField].find((f) => f && f.locked);
                if (locked && moving.some((t) => !g.tasks.some((x) => x.id === t.id) || (s && !s.tasks.some((x) => x.id === t.id)))) return this.$dispatch('app-toast', this.st.lockHint(locked));
                const k = this.mode === 'my' ? 'myPos' : 'pos';
                // Đổi nhóm (giá trị field) thì toast Undo trả cả nhóm lẫn thứ tự; chỉ đổi thứ tự trong nhóm thì không (Q2)
                const regroup = moving.some((t) => (this.groupField && !g.tasks.some((x) => x.id === t.id)) || (s && this.subField && !s.tasks.some((x) => x.id === t.id)));
                const run = () => this.placeRows(target, g, s, moving, after, k);
                if (!regroup) return run();
                this.st.undoable(moving, ['values', k], () => this.movedText(moving, g, s), run);
            },
            placeRows(target, g, s, moving, after, k) {
                let changed = false;
                moving.forEach((t) => {
                    const other = !g.tasks.some((x) => x.id === t.id);
                    const otherSub = !!s && !s.tasks.some((x) => x.id === t.id);
                    if (other && this.groupField) this.st.setValue(t, this.groupField, this.groupValue(this.groupField, g.key));
                    if (otherSub && this.subField) this.st.setValue(t, this.subField, this.groupValue(this.subField, s.key));
                    changed = changed || other || otherSub;
                });
                if (this.sortKey !== 'custom') return changed || this.orderHint();
                // Các việc đang kéo nằm liền nhau ngay trên/dưới target, chia đều khoảng giữa hai việc đứng yên kề bên
                const rest = (s || g).tasks.filter((x) => !moving.includes(x));
                const i = rest.findIndex((x) => x.id === target.id) + (after ? 1 : 0);
                const [a, b] = [rest[i - 1], rest[i]];
                const lo = a ? a[k] : b ? b[k] - moving.length - 1 : 0;
                const hi = b ? b[k] : lo + moving.length + 1;
                moving.forEach((t, j) => (t[k] = lo + ((hi - lo) * (j + 1)) / (moving.length + 1)));
            },
            // 2026-11-22: thả một việc lên hàng việc con. Cùng cha: đổi thứ tự (trên hoặc dưới hàng đích); khác: thành việc con của cha đó
            dropSub(target, over = this.rowOver) {
                const t = this.st.get(this.drag);
                this.drag = this.over = this.rowOver = null;
                this.subDrag = false;
                if (!t || t.id === target.id || !target.parent || t.id === target.parent.id) return; // việc cha thả lên việc con của chính nó: bỏ qua
                if (t.parent?.id !== target.parent.id) return this.st.setParent(t, target.parent.id);
                const rest = this.siblings(t).filter((x) => x.id !== t.id);
                this.placeSub(t, rest, rest.findIndex((x) => x.id === target.id) + (over?.after ? 1 : 0));
            },
            // Việc con cùng cha (item riêng trong store) theo thứ tự; pos là thứ tự trong việc cha, ở cả My tasks
            siblings(t) {
                const p = this.st.get(t.parent.id);
                return p ? this.st.subsOf(p).map((s) => this.st.get(s.id)).filter(Boolean) : [t];
            },
            placeSub(t, rest, i) {
                const [a, b] = [rest[i - 1], rest[i]];
                t.pos = a && b ? (a.pos + b.pos) / 2 : a ? a.pos + 1 : b ? b.pos - 1 : 0;
            },
            moveSub(t, d) {
                const list = this.siblings(t);
                const i = list.findIndex((x) => x.id === t.id) + d;
                if (i < 0 || i >= list.length) return;
                this.placeSub(t, list.filter((x) => x.id !== t.id), i);
                this.$nextTick(() => document.querySelector(`[data-grip="${t.id}"]`)?.focus());
            },
            moveBy(t, g, d) {
                if (this.sortKey !== 'custom') return this.orderHint();
                const i = g.tasks.findIndex((x) => x.id === t.id) + d;
                if (i < 0 || i >= g.tasks.length) return;
                this.place(t, g.tasks, i);
                this.$nextTick(() => document.querySelector(`[data-grip="${t.id}"]`)?.focus());
            },


            // ---- sections: the options of the Section field (D2)
            // Rà soát L3 (Đợt 17, 19): every change of a select field's options goes through here and is sent at once,
            // one option at a time (taskSync.options). move: what the change does to tasks.
            saveOptions(f, next, move = () => {}) {
                window.taskSync.options(f, next, move);
            },
            startSection(after) {
                if (!this.canOrder) return;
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
                    this.saveOptions(this.sectionField, next);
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
                if (s && name && name !== s.name) this.saveOptions(this.sectionField, this.sections.map((x) => (x.id === s.id ? { ...x, name } : x)));
                this.renaming = null;
                this.draft = '';
            },
            // The field has no foreign key, so the app moves the section's tasks to the first section left (BR04.03).
            removeSection(s) {
                this.menu = null;
                if (this.sections.length < 2) return this.$dispatch('app-toast', 'Keep at least one section');
                const rest = this.sections.filter((x) => x.id !== s.id);
                const moved = this.st.items.filter((t) => t.values[this.skey] === s.id);
                this.saveOptions(this.sectionField, rest, () => moved.forEach((t) => (t.values[this.skey] = rest[0].id)));
                this.$dispatch('app-toast', '“' + s.name + '” deleted. Its tasks moved to ' + rest[0].name);
            },
            // Đổi thứ tự section (BR04.03): kéo thả trực tiếp trên List, Board, Gantt hoặc nút Move up/down, Move left/right
            secDragStart(e, id) {
                if (!this.bySection || !this.canOrder || this.renaming === id) return e.preventDefault();
                this.secDrag = id;
                this.secOver = null;
                this.menu = null;
                try {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', 'sec:' + id);
                } catch {}
            },
            secAt(e, id, axis = 'y') {
                if (!this.secDrag || this.secDrag === id) return;
                const vis = this.groups.map((g) => g.key);
                const [from, to] = [vis.indexOf(this.secDrag), vis.indexOf(id)];
                let after = from >= 0 && to >= 0 ? from < to : true;
                if (e.clientX || e.clientY) {
                    const r = e.currentTarget.getBoundingClientRect();
                    if (axis === 'x') after = e.clientX > r.left + r.width / 2;
                    else after = e.clientY > r.top + Math.min(r.height / 2, 24);
                }
                if (this.secOver?.id !== id || this.secOver?.after !== after) this.secOver = { id, after };
            },
            dropSection(id) {
                const from = this.secDrag;
                const over = this.secOver;
                this.secDrag = this.secOver = null;
                if (!from || from === id) return;
                const vis = this.groups.map((g) => g.key);
                const [a, b] = [vis.indexOf(from), vis.indexOf(id)];
                const after = over?.id === id ? over.after : a < b;
                this.reorderSection(from, id, after);
            },
            reorderSection(fromId, toId, after) {
                if (!this.bySection || !this.canOrder || !fromId || !toId || fromId === toId) return;
                if ((this.cfg.groupDir || 'custom') !== 'custom') {
                    return this.$dispatch('app-toast', 'Switch group order to Custom order to reorder sections.');
                }
                const list = [...this.sections];
                const from = list.findIndex((s) => s.id === fromId);
                if (from < 0 || !list.some((s) => s.id === toId)) return;
                const [item] = list.splice(from, 1);
                const to = list.findIndex((s) => s.id === toId);
                list.splice(to + (after ? 1 : 0), 0, item);
                if (list.map((s) => s.id).join() === this.sections.map((s) => s.id).join()) return;
                this.saveOptions(this.sectionField, list);
            },
            canShiftSection(id, d) {
                if (!this.bySection || !this.canOrder) return false;
                const vis = this.groups.map((g) => g.key);
                const i = vis.indexOf(id);
                return i >= 0 && i + d >= 0 && i + d < vis.length;
            },
            shiftSection(id, d) {
                this.menu = null;
                if (!this.bySection || !this.canOrder) return;
                if ((this.cfg.groupDir || 'custom') !== 'custom') {
                    return this.$dispatch('app-toast', 'Switch group order to Custom order to reorder sections.');
                }
                const vis = this.groups.map((g) => g.key);
                const i = vis.indexOf(id);
                const target = vis[i + d];
                if (i < 0 || !target) return;
                this.reorderSection(id, target, d > 0);
            },
        }, options(), calendar(), timeline(), select(), documents(), dashboard(), workload());
    });
}
