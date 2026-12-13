// Hằng số và hàm thuần dùng chung của store "tasks" và component taskView (tách từ tasks.js, Đợt 20).

export const pad = (n) => String(n).padStart(2, '0');
export const iso =(d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
export const stamp = (d) => `${iso(d)}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
export const clone = (o) => JSON.parse(JSON.stringify(o));
export const flip = (list, v) => (list.includes(v) ? list.filter((x) => x !== v) : [...list, v]);
// P8: trạng thái thu gọn nhớ trong trình duyệt này; localStorage có thể bị chặn (chế độ riêng tư) hay đầy. keep(k, null) xóa khóa
export const recall = (key) => {
    try {
        return JSON.parse(localStorage.getItem(key));
    } catch {
        return null;
    }
};
export const keep = (key, v) => {
    try {
        v == null ? localStorage.removeItem(key) : localStorage.setItem(key, JSON.stringify(v));
    } catch {}
};
// P8: tiêu đề Page đã gập lưu { i: thứ tự trong các tiêu đề, text }; khớp theo chữ, nhiều tiêu đề cùng chữ thì lấy cái gần i nhất,
// không còn tiêu đề cùng chữ thì bỏ (thà mở ra còn hơn gập nhầm). heads: chữ các tiêu đề theo thứ tự; trả về thứ tự đã khớp
export const foldMatch = (heads, saved) => {
    const used = new Set();
    for (const s of Array.isArray(saved) ? saved : []) {
        let best = -1;
        heads.forEach((t, i) => {
            if (t === s?.text && !used.has(i) && (best < 0 || Math.abs(i - s.i) < Math.abs(best - s.i))) best = i;
        });
        if (best >= 0) used.add(best);
    }
    return [...used];
};
export const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
export const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
export const DAY = 864e5;
// Group by a date (as Asana's date groups): [the task's date, the name of the group of tasks without one]
export const DATE_GROUPS = {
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
export const dayNum = (s) => Date.UTC(+s.slice(0, 4), +s.slice(5, 7) - 1, +s.slice(8, 10)) / DAY;
export const dayIso = (n) => new Date(n * DAY).toISOString().slice(0, 10);
// Gantt (type 'timeline'): pixels per day for each zoom, đo theo Gantt của Asana (2026-11-28).
export const TL_DAY_PX = { day: 40, week: 24, month: 12, quarter: 4, half: 2, year: 1 };
// Gantt: the days drawn, as day numbers { from, days }. from is a Monday (weekends are shaded from it). At least about
// three screens wide (280 days zoomed in), from a fifth of that before today and before the first task, to as far
// after the last task. first, last: day numbers of the tasks' dates, or null without any.
export const tlAxis = (today, first, last, px) => {
    const span = Math.max(280, Math.ceil(4800 / px));
    const pad = Math.ceil(span / 5);
    const start = Math.min(today, first ?? today) - pad;
    const from = start - ((start + 3) % 7); // day 0 (1970-01-01) was a Thursday, so Mondays are 4 mod 7
    return { from, days: Math.max(span, (last ?? today) + pad - from) };
};
// G5, Asana's "Auto-schedule tasks" (surveyed 2026-11-28): a new task starts the day after the task above it is due, or
// today when nothing is above it, and runs 3 days; with business only Monday to Friday count (a weekend start moves to
// Monday). aboveDue: undefined = no task above; '' = the task above has no date, so neither does the new one (null).
export const autoDates = (aboveDue, today, business) => {
    if (aboveDue === '') return null;
    const off = (n) => business && (n % 7 === 2 || n % 7 === 3); // day 0 is a Thursday
    let n = aboveDue === undefined ? dayNum(today) : dayNum(aboveDue.slice(0, 10)) + 1;
    while (off(n)) n++;
    const start = n;
    for (let left = 2; left; ) if (!off(++n)) left--;
    return { start: dayIso(start), due: dayIso(n) };
};
// G3, Asana's "Highlight critical path": the tasks that would make the last one end later if they ran a day late. From
// the tasks that end last, back through each task it waits for when no free day lies between that one's due date and
// this one's start (only Monday to Friday count when business; a clash counts too). items: [{ id, from, to, blockedBy }]
// with dates 'YYYY-MM-DD' (tasks without dates left out). Returns { ids, links ('waitedFor-waiting', as tlArrows keys),
// end }. Links never loop (the server refuses them), but each task is visited once anyway.
export const criticalPath = (items, business) => {
    const by = new Map(items.map((x) => [x.id, x]));
    const end = items.reduce((m, x) => (x.to > m ? x.to : m), '');
    const tight = (a, b) => {
        for (let d = dayNum(a) + 1; d < dayNum(b); d++) if (!business || (d % 7 !== 2 && d % 7 !== 3)) return false; // day 0 was a Thursday
        return true;
    };
    const ids = new Set();
    const links = new Set();
    const todo = items.filter((x) => x.to === end);
    while (todo.length) {
        const t = todo.pop();
        if (ids.has(t.id)) continue;
        ids.add(t.id);
        for (const id of t.blockedBy) {
            const b = by.get(id);
            if (!b || !tight(b.to, t.from)) continue;
            links.add(b.id + '-' + t.id);
            todo.push(b);
        }
    }
    return { ids, links, end: end || null };
};
// Gantt's header, like Asana's: month over days or weeks, quarter over months (Months, Quarters), year over quarters
// (Half-year, Years). Each run is { k, x, w, label, off } (off: a weekend day); fine: x of a faint line per month under
// the quarters. One pass over the days, each day's date made once (Years draws some 5000 days).
// ISO week number of the week holding day number n (the week of its Thursday; day 0 is a Thursday)
export const isoWeek = (n) => {
    const thu = n - ((n + 3) % 7) + 3;
    return Math.floor((thu - dayNum(dayIso(thu).slice(0, 4) + '-01-01')) / 7) + 1;
};
export const tlHeader = (from, days, zoom, px) => {
    const d = Array.from({ length: days + 7 }, (_, i) => dayIso(from + i));
    const mon = (i) => MONTHS[+d[i].slice(5, 7) - 1];
    const year = (i) => d[i].slice(0, 4);
    const q = (i) => 'Q' + Math.ceil(+d[i].slice(5, 7) / 3);
    const month = (i) => d[i].slice(0, 7);
    const quarter = (i) => year(i) + q(i);
    const runs = (key, label) => {
        const out = [];
        for (let i = 0; i < days; i++) {
            const k = key(i);
            const last = out[out.length - 1];
            if (last && last.k === k) last.w += px;
            else out.push({ k, x: i * px, w: px, label: label(i), off: zoom === 'day' && i % 7 > 4 });
        }
        return out;
    };
    if (zoom === 'half' || zoom === 'year') return { top: runs(year, year), bottom: runs(quarter, q), fine: runs(month, () => '').map((r) => r.x) };
    // Months: a faint line each Monday too (Asana); from is a Monday (tlAxis)
    const weeks = zoom === 'month' ? Array.from({ length: Math.ceil(days / 7) }, (_, w) => w * 7 * px) : [];
    if (zoom === 'month' || zoom === 'quarter') return { top: runs(quarter, (i) => q(i) + ' ' + year(i)), bottom: runs(month, mon), fine: weeks };
    const top = runs(month, (i) => mon(i) + ' ' + year(i));
    if (zoom === 'day') return { top, bottom: runs((i) => i, (i) => +d[i].slice(8)), fine: [] };
    // Weeks (Asana): "W52" then the days, the month's name before them when the week runs into the next month
    const span = (i) => (d[i].slice(5, 7) === d[i + 6].slice(5, 7) ? '' : mon(i).slice(0, 3) + ' ') + `${+d[i].slice(8)} – ${+d[i + 6].slice(8)}`;
    return { top, bottom: runs((i) => Math.floor(i / 7), span).map((r) => ({ ...r, wk: 'W' + isoWeek(from + r.x / px) })), fine: [] };
};
export const reduceMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
// Calendar month: a week shows at most this many lanes; the rest fold into "N more" under each day (Asana shows 4).
export const CAL_LANES = 4;
// A week's placed items folded to max lanes unless open: more[c] = items hidden on day column c (kept when open,
// so "Show less" knows where to sit).
export const calFold = (items, lanes, max, open) => {
    const more = Array(7).fill(0);
    if (lanes <= max) return { items, lanes, more, open: false };
    for (const it of items) if (it.lane >= max) for (let c = it.col; c < it.col + it.span; c++) more[c]++;
    return open ? { items, lanes, more, open } : { items: items.filter((it) => it.lane < max), lanes: max, more, open };
};

// Phím tắt nhóm 2: thứ tự hàng List như đang vẽ. Bỏ nhóm, nhóm con đã thu gọn (shut(key)), việc con đang mở (open(t))
// ngay sau việc cha. Việc con có hàng riêng (My tasks) thì chỉ tính hàng riêng, bỏ bản lồng dưới việc cha (kể cả khi
// hàng riêng nằm trong nhóm thu gọn: Enter sửa tên ở hàng riêng).
export const listOrder = (groups, shut, open) => {
    const own = new Set(groups.flatMap((g) => (g.subs ? g.subs.flatMap((s) => s.tasks) : g.tasks)).map((t) => t.id));
    return groups
        .filter((g) => !shut(String(g.key)))
        .flatMap((g) => (g.subs ? g.subs.filter((s) => !shut(g.key + '/' + s.key)).flatMap((s) => s.tasks) : g.tasks))
        .flatMap((t) => [t, ...open(t).filter((s) => !own.has(s.id))]);
};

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
export const FILE_ICONS = { image: 'image', pdf: 'file-text', file: 'file', link: 'link' };
// Mô tả, bình luận soạn bằng editor bắt đầu bằng một thẻ khối; chữ cũ, từ email, .ics là chữ thường (cùng luật với App\Support\Html).
// div: khối công thức (2026-11-22). Một chỗ dùng chung cho editor.js và store.js (isHtmlBody).
export const isHtml = (v) => /^\s*<(p|h[1-6]|ul|ol|blockquote|pre|table|hr|img|div)[\s>\/]/i.test(v || '');
// Liên kết tới một Page trong Kairo (Đợt 14): đường dẫn trong site có ?page=
export const isPageLink = (url) => /^\/pages\/\d+\/view$/.test(url || '');
// Dòng tổng cuối section (như Asana): kiểu tính và kết quả của các giá trị có số; không có giá trị nào hoặc None thì null
export const AGGREGATES = { none: 'None', sum: 'Sum', avg: 'Average', count: 'Count', min: 'Minimum', max: 'Maximum' };
export const aggregate = (vals, kind) => {
    vals = vals.filter((v) => v !== null && v !== undefined && v !== '' && !Number.isNaN(+v)).map(Number);
    if (!vals.length || !AGGREGATES[kind] || kind === 'none') return null;
    const sum = vals.reduce((a, b) => a + b, 0);
    return { sum, avg: sum / vals.length, count: vals.length, min: Math.min(...vals), max: Math.max(...vals) }[kind];
};
export const fmtSize = (n) => (n < 1024 ? n + ' B' : n < 1048576 ? Math.round(n / 1024) + ' KB' : (n / 1048576).toFixed(1) + ' MB');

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
export const weekStart = () => (globalThis.kairoPrefs?.weekStart === 0 ? 0 : 1);
export const mondayOf = (d) => {
    const m = new Date(d.getFullYear(), d.getMonth(), d.getDate());
    m.setDate(m.getDate() - ((m.getDay() - weekStart() + 7) % 7));
    return m;
};

// ---- Add filter rows (like Asana, Đợt 3). A row is { op, v, date, from, to }; an older saved row is a plain list of
// option ids, read as "is" that list. op: is, not, empty, notEmpty, and for dates also between, notBetween.
export const filterRule = (r) => (Array.isArray(r) ? { op: 'is', v: r } : { op: 'is', v: [], ...r });
export const FILTER_OPS = { is: 'is', not: 'is not', any: 'contains any', all: 'contains all', notAny: 'does not contain any', notAll: 'does not contain all', gt: 'is greater than', lt: 'is less than', contains: 'contains', notContains: 'does not contain', empty: 'is empty', notEmpty: 'is not empty', between: 'is between', notBetween: 'is not between' };
// The operators of each kind of row (an option row lists its own). Number and Text: 2026-11-30, as decided; Asana's list filter has neither.
export const KIND_OPS = {
    date: ['is', 'not', 'empty', 'notEmpty', 'between', 'notBetween'],
    number: ['is', 'not', 'gt', 'lt', 'between', 'empty', 'notEmpty'],
    text: ['contains', 'notContains', 'empty', 'notEmpty'],
    people: ['any', 'all', 'notAny', 'notAll', 'empty', 'notEmpty'], // Asana's
};
// Dates ahead (start, due) and behind (created, modified, completed) get Asana's presets; `specific` takes a date.
export const DATE_PRESETS = {
    ahead: [['past', 'Before today'], ['today', 'Today'], ['tomorrow', 'Tomorrow'], ['week', 'This week'], ['nextweek', 'Next week'], ['next14', 'Next 14 days'], ['specific', 'Specific date']],
    behind: [['today', 'Today'], ['yesterday', 'Yesterday'], ['week', 'This week'], ['lastweek', 'Last week'], ['last14', 'Last 14 days'], ['month', 'In the last month'], ['older', 'Over one month ago'], ['specific', 'Specific date']],
};
// The days a preset covers, [first, last] as day numbers; today is 'YYYY-MM-DD', a week starts on Monday.
export const presetDays = (p, today, date) => {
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
    if (r.op === 'contains' || r.op === 'notContains') return !!(r.text || '').trim();
    if (r.op === 'gt' || r.op === 'lt') return !!r.n;
    return !!r.n || r.v.some((p) => p !== 'specific' || r.date);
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
    const hit = r.v[r.op === 'all' || r.op === 'notAll' ? 'every' : 'some']((x) => (x === '' ? !have.length : have.includes(x)));
    return ['not', 'notAny', 'notAll'].includes(r.op) ? !hit : hit;
};

// A number row: r.n (or r.from, r.to) is what was typed, so '0' filters and '' does not. A task with no value is never "is",
// "greater", "less" or "between" anything; it stays under "is not".
export const matchNumber = (rule, value) => {
    const r = filterRule(rule);
    const none = value === '' || value === null || value === undefined;
    if (r.op === 'empty') return none;
    if (r.op === 'notEmpty') return !none;
    if (!ruleActive(r)) return true;
    const v = +value;
    if (r.op === 'between') return !none && (!r.from || v >= +r.from) && (!r.to || v <= +r.to);
    if (r.op === 'gt') return !none && v > +r.n;
    if (r.op === 'lt') return !none && v < +r.n;
    const hit = !none && v === +r.n;
    return r.op === 'not' ? !hit : hit;
};
export const matchText = (rule, value) => {
    const r = filterRule(rule);
    const s = String(value ?? '').trim().toLowerCase();
    if (r.op === 'empty') return !s;
    if (r.op === 'notEmpty') return !!s;
    if (!ruleActive(r)) return true;
    const hit = s.includes(r.text.trim().toLowerCase());
    return r.op === 'notContains' ? !hit : hit;
};
// How a Number field shows (Asana's Format): { kind, decimals, currency }; null = the number as it is. Only the display
// changes: 50 in a percent field reads 50%.
export const NUMBER_FORMATS = { number: ['Number', 1], percent: ['Percent', 0], currency: ['Currency', 2], none: ['None', 0] };
export const newFormat = (type, kind = 'number') => (type !== 'number' || kind === 'none' ? null : { kind, decimals: NUMBER_FORMATS[kind][1], ...(kind === 'currency' && { currency: 'USD' }) });
export const fmtNumber = (v, format) => {
    if (v === '' || v === null || v === undefined) return '';
    if (!format || Number.isNaN(+v)) return String(v);
    const d = { minimumFractionDigits: format.decimals, maximumFractionDigits: format.decimals };
    if (format.kind === 'currency') return (+v).toLocaleString('en-US', { style: 'currency', currency: format.currency, ...d });
    return (+v).toLocaleString('en-US', d) + (format.kind === 'percent' ? '%' : '');
};
// What was typed in a number cell ("1,234.5", "$12", "50%") as a number; null when it is not one, '' when it was cleared.
export const parseNumber = (s) => {
    s = String(s).replace(/[,\s%$€₫]/g, '');
    if (!s) return '';
    return Number.isFinite(+s) ? +s : null;
};

// The six field types a person can add (plan 2.1). Section is a single-select field the system makes (D2).
// Màu tự gán cho tùy chọn hoặc nhóm thứ n: 14 màu có sắc theo thứ tự Project::INKS, bỏ hai màu xám (7, 16).
export const autoInk = (n) => [8, 1, 9, 10, 2, 3, 11, 4, 12, 13, 5, 14, 6, 15][n % 14];
export const FIELD_TYPES = {
    single_select: { label: 'Single-select', icon: 'circle-chevron-down' },
    multi_select: { label: 'Multi-select', icon: 'square-check' },
    number: { label: 'Number', icon: 'hash' },
    text: { label: 'Text', icon: 'type' },
    date: { label: 'Date', icon: 'calendar' },
    people: { label: 'People', icon: 'user' },
};

// Tab types (D12). `many`: can be added again and again; the others show fixed content, so one of each at most.
// A Page tab is one page pinned to the tab bar (config.page, like an Asana Page tab): adding one makes a new page,
// removing it only unpins the page. Removing a Documents or the Dashboard tab deletes nothing either.
export const VIEW_TYPES = {
    overview: { label: 'Overview', icon: 'info', hint: 'Align your team on project details', project: true }, // BR03.06
    list: { label: 'List', icon: 'list', hint: 'Organize tasks in a table', many: true },
    board: { label: 'Board', icon: 'columns-3', hint: 'Track work in a Kanban view', many: true },
    timeline: { label: 'Gantt', icon: 'chart-gantt', hint: 'Plan dates and dependencies', project: true, many: true },
    calendar: { label: 'Calendar', icon: 'calendar', hint: 'Plan weekly or monthly work', many: true },
    page: { label: 'Page', icon: 'file-text', hint: 'Write notes, a brief or meeting minutes', many: true, single: true },
    documents: { label: 'Documents', icon: 'paperclip', hint: 'Every file, link and page in one place', many: true },
    dashboard: { label: 'Dashboard', icon: 'layout-dashboard', hint: 'Charts made from your tasks' },
    messages: { label: 'Messages', icon: 'message-square', hint: 'Talk with the team about the project', project: true },
    embed: { label: 'Embed', icon: 'globe', hint: 'Add external content to see it here', project: true, many: true },
    meetings: { label: 'Meetings', icon: 'video', hint: 'Minutes and suggested tasks from your meetings' }, // 2026-11-26
    timesheets: { label: 'Timesheets', icon: 'clock', hint: 'Track time spent on tasks in this project', project: true, timed: true }, // 2026-11-30, chỉ dự án bật Time tracking
    workload: { label: 'Workload', icon: 'gauge', hint: 'See how busy your team is based on tasks and subtasks', project: true }, // BR05.02
};
// Đợt 19: nguồn tab Embed nhúng được (khớp App\Support\Embed): tên, gợi ý, icon
export const EMBED_SOURCES = [['YouTube', 'Add a video', 'play'], ['Vimeo', 'Add a video', 'play'], ['Google Docs', 'Add a document', 'file-text'], ['Google Sheets', 'Add a spreadsheet', 'sheet'],
    ['Google Slides', 'Add a deck', 'presentation'], ['Figma', 'Add designs', 'pen-tool'], ['Canva', 'Add designs', 'palette'], ['Loom', 'Add a Loom', 'play'], ['tldraw', 'Add a whiteboard', 'pencil']];
export const DEFAULT_TABS = {
    my: ['list', 'board', 'calendar', 'dashboard', 'documents', 'meetings'],
    project: ['overview', 'list', 'board', 'timeline', 'calendar', 'dashboard', 'documents', 'messages', 'meetings'],
};
// Tabs saved before Documents and Page tabs: Files became Documents; the Pages list is gone. A config key
// the saved tab lacks takes its default.
export const migrateTab = (v) => {
    if (['pages', 'activity'].includes(v.type)) return null; // Activity is a panel now (decision 2026-10-28)
    const docs = v.type === 'files' ? { type: 'documents', name: v.name === 'Files' ? 'Documents' : v.name } : {};
    // An empty object comes back from the server as [], and field ids as its indexes would leave holes
    const filters = Object.fromEntries(Object.entries(v.config?.filters || {}).filter(([, r]) => r));
    const hiddenGroups = Array.isArray(v.config?.hiddenGroups) ? v.config.hiddenGroups.map(String) : [];
    return { ...v, ...docs, config: { ...newConfig(), ...v.config, filters, hiddenGroups } };
};

// Columns that are real task columns (plan 2.1); custom fields come after them. only: My tasks or a project.
// on: shown in a new view.
export const COLUMNS = {
    assignee: { label: 'Assignee', icon: 'user', w: '12rem', only: 'project', on: true },
    due: { label: 'Due date', icon: 'calendar', w: '9.5rem', on: true },
    // Đợt 17: của người phụ trách (người khác thấy ô trống). on: 'my' = bật sẵn ở My tasks, dự án tự bật trong Show/hide columns
    plan: { label: 'Planned', icon: 'calendar-clock', w: '9.5rem', on: 'my' },
    // G4: của việc, mọi người xem được việc đều thấy
    estimate: { label: 'Estimated time', icon: 'hourglass', w: '8.5rem', on: 'my' },
    actual: { label: 'Actual time', icon: 'clock', w: '8.5rem' }, // BR07.01: chỉ khi dự án bật Time tracking (columnDefs)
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
export const DOC_COLUMNS = {
    by: { label: 'Attached by', icon: 'user', w: '11rem', on: true },
    kind: { label: 'File type', icon: 'file', w: '8rem', on: true },
    from: { label: 'Attached to', icon: 'link', w: '14rem', on: true },
    modified: { label: 'Last modified', icon: 'pencil', w: '8rem', on: true },
    project: { label: 'Project', icon: 'folder-kanban', w: '12rem', only: 'my', on: true },
    category: { label: 'Category', icon: 'tag', w: '10rem', on: true }, // Đợt 19: field hệ thống duy nhất của Documents
};
export const KIND_NAMES = { image: 'Image', pdf: 'PDF', file: 'File', link: 'Link', page: 'Page' };
// Columns of the Timeline's table (plan 10), w in px; on: shown in a new view. Người phụ trách nằm trong cột Name (như Gantt
// của Asana), không còn cột riêng; cấu hình cũ có khóa assignee thì merged bỏ qua.
export const TL_COLUMNS = [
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
export const merged = (defs, saved) => {
    const kept = (saved || []).filter((c) => defs.some((d) => d.key === c.key));
    const rest = defs.filter((d) => !kept.some((c) => c.key === d.key)).map((d) => ({ key: d.key, show: !!d.on }));
    return [...kept, ...rest].map((c) => ({ ...defs.find((d) => d.key === c.key), show: !!c.show }));
};
export const CARD_SIZES = { small: 'gap-1.5 px-2 py-1.5 text-[12px]', medium: 'gap-2 px-2.5 py-2 text-[13px]', large: 'gap-2.5 px-3 py-2.5 text-[13px]' };

// One tab = one row of `views` (D12). config (plan 2.2): quick filters, filter rows (key -> filterRule), sort rules
// ([{ key, dir }], [] = Custom order), group and subgroup ('' = none) with their order (groupDir, subgroupDir: custom,
// asc, desc; missing = custom), columns ([{ key, show, w }], null = the defaults until someone changes them; w in px) and
// whether subtasks start open.
export const newConfig = () => ({ quick: [], filters: {}, sort: [], group: 'section', subgroup: '', columns: null, subtasks: 'collapsed', hiddenGroups: [] });
export const newView = (type, name) => ({ id: 'v' + Math.random().toString(36).slice(2, 8), type, name: name || VIEW_TYPES[type].label, icon: VIEW_TYPES[type].icon, config: newConfig() });
// A Page tab keeps the whole config too: the hidden toolbar still reads it.
export const pageView = (page) => ({ ...newView('page'), config: { ...newConfig(), page } });

// Tabs live on the server (modules/organize.js): window.taskState.views holds them. My tasks keeps every change; a
// project only what "Save view" saved (its other changes stay in the page until then).
export const loadViews = (scope) => window.taskState?.views?.[scope] || null;
// Column widths of the list, like Asana: every column has a floor and a ceiling (ViewService::WIDTHS keeps the same).
// Name (cfg.nameW) fills the free space until it is resized; the other columns keep their px in cfg.columns.
export const NAME_MIN = 240;
export const NAME_MAX = 800;
export const COL_MIN = 80;
export const COL_MAX = 600;
export const clampW = (w, lo, hi) => Math.min(hi, Math.max(lo, Math.round(w)));

// view: the taskView component (its views and def); the real app sends each change of a tab (rà soát L3, Đợt 18)
export const saveViews = (scope, view) => window.taskSync.saveViews(scope, view);

// A toast (the app-toast event of the page): a text, or { kind, text, done, undo }
// Undo của thao tác sửa (kế hoạch Undo bước 2): chụp các khóa của từng việc trước khi đổi, rồi lọc việc thật sự đã đổi
export const snapshot = (tasks, keys) => tasks.map((t) => ({ t, was: clone(Object.fromEntries(keys.map((k) => [k, t[k] ?? null]))) }));
export const changedOf = (snaps) => snaps.filter(({ t, was }) => Object.keys(was).some((k) => JSON.stringify(t[k] ?? null) !== JSON.stringify(was[k])));
// Undo của values: chỉ trả lại field thao tác đã đổi (was → now), field người dùng sửa sau đó giữ nguyên
export const undoValues = (cur, was, now) => {
    const out = { ...cur };
    new Set([...Object.keys(was || {}), ...Object.keys(now || {})]).forEach((k) => {
        if (JSON.stringify(was?.[k]) === JSON.stringify(now?.[k])) return;
        if (was?.[k] === undefined) delete out[k];
        else out[k] = clone(was[k]);
    });
    return out;
};
// Kế hoạch Undo bước 5: lời hứa theo khóa (id việc), giải một lần; toast "Task completed" chờ PATCH status xong mới Undo
export const pending = () => {
    const m = new Map();
    return {
        wait(key) {
            if (!m.has(key)) {
                let resolve;
                const p = new Promise((r) => (resolve = r));
                m.set(key, { p, resolve });
            }
            return m.get(key).p;
        },
        settle(key, value) {
            const w = m.get(key);
            if (w) m.delete(key), w.resolve(value);
        },
        // Lấy lời hứa ra lúc gửi: thao tác sau đó chờ lần gửi sau, không nhận nhầm kết quả của lần này
        take(key) {
            const w = m.get(key);
            m.delete(key);
            return (value) => w?.resolve(value);
        },
    };
};
export const toastOf = (detail) => window.dispatchEvent(new CustomEvent('app-toast', { detail }));
// Phân biệt chủ tệp đính kèm là Task với Project (cũng có status), Page (có content) hay mine ({ files })
export const isTaskOwner = (owner) => !!owner && !('code' in owner) && 'milestone' in owner;
