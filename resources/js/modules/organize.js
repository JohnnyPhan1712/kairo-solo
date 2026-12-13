// Module Tổ chức việc (UC04.01–UC04.04). Phụ trách: Chiến.
// Trang dùng store "tasks" và các view chung (resources/js/tasks.js và tasks/, shared/task-view, detail-panel).
// Máy chủ gửi window.taskState (MyTasksService) với việc ở dạng TaskPresenter::present; file này đổi việc sang dạng store.
// Danh sách (section, option, tab, category) và field gửi ngay tại thao tác (tasks/store.js, tasks/view.js gọi window.taskSync). Việc, page,
// tệp mỗi cái một effect riêng (rà soát P5): cái nào khác bản đã lưu thì gọi đúng route (tạo, sửa, trạng thái, phụ thuộc,
// việc con) và lấy lại bản của máy chủ, nên các ô x-model của view không phải sửa. Người được nhận diện bằng nhãn (state.people).
import registerTasks from '../tasks.js';
import registerEditor from '../editor.js';
import { savePage, saveOnExit, copyMine, choices } from './page-conflict.js';
import { api, iso, keepAlive, stamp } from '../common/utils.js';
import { isTaskOwner, pending } from '../tasks/helpers.js';

const local = (when) => (when ? stamp(new Date(when)) : '');

export default function register(Alpine) {
    const state = window.taskState;
    if (!state?.people) return; // chỉ trang mang dữ liệu việc (My tasks, trang dự án)

    const label = (p) => (p ? state.people[p.id] ?? p.name : '');
    let idOf = Object.fromEntries(Object.entries(state.people).map(([id, name]) => [name, +id]));
    const syncPeople = (people, me) => {
        if (people) {
            state.people = people;
            idOf = Object.fromEntries(Object.entries(people).map(([id, name]) => [name, +id]));
            if (st) st.people = people;
        }
        if (me && st) st.me = me;
    };
    const toFile = (a) => ({
        id: a.id, kind: a.kind, name: a.name, url: a.url, size: a.size || 0,
        by: state.people[a.creator_id] || a.by || '', at: local(a.at) || a.at, category: a.category || '', // Đợt 19
        inline: !!a.inline, // Đợt 23: ảnh trong văn bản, không là tệp đính kèm
    });
    // P1 (2026-11-19): page trong state không có nội dung (content null, contentText là đoạn trích): loaded false, nội dung tải
    // khi mở (taskSync.loadPage). Page từ GET/POST /pages/{id} có đủ: loaded true.
    const toPage = (p) => ({
        id: p.id, scope: p.scope, title: p.title || '', icon: p.icon || 'file-text', loaded: p.content != null,
        content: p.content || '', contentText: p.contentText || '', category: p.category || '', wide: !!p.wide, version: p.version ?? null,
        files: (p.files || []).map(toFile), createdBy: state.people[p.creator_id] || p.createdBy || '',
        createdAt: local(p.createdAt) || p.createdAt, updatedAt: local(p.updatedAt) || p.updatedAt,
        editors: [],
    });
    const toStore = (j) => ({
        id: j.id,
        title: j.title,
        description: j.description || '',
        project: j.project ? String(j.project.id) : '',
        calendar: j.calendar_source_id ? String(j.calendar_source_id) : '', // lọc Waiting theo nguồn lịch (FR27)
        status: j.status,
        calendarName: j.from || '', // nhãn tên lịch nguồn ở dòng Planner (Đợt 15)
        start: j.start, // '' | YYYY-MM-DD | YYYY-MM-DDTHH:MM (giờ bắt đầu lưu ở máy chủ, Đợt 9)
        due: j.due,
        repeat: j.repeat || '', // daily | weekdays | weekly | monthly | yearly (Đợt 9)
        planned: j.planned || '', // ngày định làm, chưa có giờ (Planner, 2026-11-07)
        estimate: j.estimate ?? null, // phút
        actual: j.actual || 0, // phút đã ghi (BR07.01), chỉ dùng khi store.timed(t)
        source: j.source || '',
        assignee: label(j.assignee),
        collaborators: (j.collaborators || []).map(label), // 2026-12-01, như Asana: người theo dõi việc dự án (BR02.05)
        milestone: j.is_milestone,
        blockedBy: j.blocked_by.map((b) => b.id),
        values: { ...j.field_values },
        parent: j.parent || null, // việc con (Đợt 5): { id, title } của việc cha, cho nhãn và breadcrumb
        subtasks: j.subtasks.map((s) => ({ id: s.id, title: s.title, done: s.status === 'done', due: s.due, assignee: label(s.assignee), comments: s.comments || 0 })),
        files: (j.files || []).map(toFile),
        ncomments: j.comments_count || 0, // số bình luận trên thẻ Board khi chưa nạp bình luận (Đợt 13)
        createdBy: label(j.creator),
        createdAt: local(j.created_at),
        updatedAt: local(j.updated_at),
        completedAt: local(j.completed_at),
        pos: j.position ?? 0,
        myPos: j.my_position ?? 0,
    });
    // Bình luận nạp riêng khi mở panel (taskSync.comments), nên toStore không ghi đè t.comments
    state.tasks = state.tasks.map((j) => ({ ...toStore(j), comments: [] }));
    state.projects = (state.projects || []).map((p) => ({ ...p, files: (p.files || []).map(toFile) }));
    state.myFiles = (state.myFiles || []).map(toFile);
    state.pages = (state.pages || []).map(toPage);
    // mentions không lấy từ máy chủ: store tính lại bằng mentionsIn mỗi lần thêm, sửa rồi mới gửi (commentBody)
    const toComment = (j) => ({ id: j.id, by: label(j.author), at: local(j.created_at), body: j.body, edited: j.edited, thread: j.thread || null, quote: j.quote || null, resolved: !!j.resolved });
    const commentBody = (c) => ({ body: c.body, mentions: c.mentions.map((n) => idOf[n]).filter(Boolean), ...(c.thread ? { thread: c.thread, quote: c.quote || null, ...(c.mark ? { mark: c.mark } : {}) } : {}) });
    // Message của tab Messages (UC09.02) ở dạng store: { id, project, by, at, title, body, replies }
    const toMessage = (j) => ({
        id: j.id, project: String(j.project_id), by: label(j.author), at: local(j.created_at), title: j.title, body: j.body,
        replies: j.replies.map(toComment),
    });
    state.messages = state.messages.map(toMessage);

    // Những gì đồng bộ về máy chủ; so chuỗi JSON để biết việc đã đổi
    const shape = (t) => ({
        title: t.title, description: t.description, start: t.start, due: t.due, repeat: t.repeat || '', planned: t.planned || '', estimate: t.estimate ?? null, project: t.project, assignee: t.assignee,
        milestone: t.milestone, status: t.status, values: t.values, blockedBy: [...t.blockedBy].sort(), collaborators: [...t.collaborators].sort(),
        subtasks: t.subtasks.map(({ id, title, done, due, assignee }) => ({ id, title, done, due, assignee })), pos: t.pos, myPos: t.myPos,
    });
    const synced = new Map();
    const remember = (t) => synced.set(t.id, JSON.stringify(shape(t)));
    const toast = (detail) => window.dispatchEvent(new CustomEvent('app-toast', { detail }));
    const fail = (e) => toast({ kind: 'error', text: e.message });
    let st;
    // Giá trị field đã đổi (bỏ giá trị thì gửi null), dùng chung cho việc, page và tệp
    const diffValues = (before, now) => {
        const out = {};
        for (const k of new Set([...Object.keys(before), ...Object.keys(now)]))
            if (JSON.stringify(before[k]) !== JSON.stringify(now[k])) out[k] = now[k] ?? null;
        return out;
    };

    // Lấy bản của máy chủ; người dùng gõ tiếp trong lúc chờ thì giữ chữ đang gõ (lần sau gửi lại)
    const apply = (t, j, sent) => {
        const fresh = toStore(j);
        if (JSON.stringify(shape(t)) === sent) Object.assign(t, fresh);
        // Đổi trong lúc gửi (vd. Undo về đúng bản cũ): watcher đã so với bản cũ nên không xếp hàng, phải xếp lại ở đây
        else queue.add(t);
        synced.set(t.id, JSON.stringify(shape(fresh)));
    };

    // Đợt 16: việc chờ máy chủ vừa dời theo (Maintain/Consume buffer của dự án): cập nhật store, toast kèm Undo đặt lại ngày cũ
    function shifted(list) {
        if (!list?.length) return;
        list.forEach((s) => window.taskSync.adopt(s.task));
        const last = st?.lastUndo; // vừa có toast Undo của thao tác gây ra lần dời này: gộp vào đó
        if (last && Date.now() - last.at < 3000) {
            last.shifted.push(...list);
            return toast({ text: `${last.text} · ${list.length === 1 ? '1 waiting task' : list.length + ' waiting tasks'} moved with it`, undo: last.undo, done: 'Undone' });
        }
        toast({
            text: list.length === 1 ? `“${list[0].task.title}” moved with the task it waits on` : `${list.length} waiting tasks moved with it`,
            undo: () => window.taskSync.restoreShifted(list),
            done: 'Dates restored',
        });
    }

    // Các route của việc theo phần đã đổi (TaskService giữ BR02.03, BR02.05, BR02.06, BR02.11...)
    async function push(t) {
        const sent = JSON.stringify(shape(t));
        const now = JSON.parse(sent);
        const before = synced.has(t.id) ? JSON.parse(synced.get(t.id)) : null;
        const person = (name) => (name ? idOf[name] ?? null : null);
        if (!before) {
            // Việc mới thêm trên trang (store.create đặt id tạm)
            // BR02.09: việc dự án tạo ra chưa giao ai. Thêm từ My tasks (nhóm theo Project) thì giao cho mình ngay sau đó, kèm
            // giá trị field cá nhân (section My tasks), vì field cá nhân chỉ gắn được khi mình phụ trách
            const later = now.project && now.assignee;
            const mine = new Set(st.fields.filter((f) => f.scope === 'my').map((f) => String(f.id)));
            const split = (keep) => Object.fromEntries(Object.entries(now.values).filter(([k]) => mine.has(String(k)) !== keep));
            let j = await api('POST', '/tasks', {
                title: now.title.trim() || 'Untitled task', project_id: now.project ? +now.project : null, due: now.due || null,
                ...(now.start ? { start_date: now.start } : {}), // G5: Auto-schedule gives a new task both dates
                is_milestone: now.milestone, field_values: later ? split(true) : now.values, estimate: now.estimate, ...(now.planned ? { planned: now.planned } : {}),
            });
            if (later && !j.assignee) j = await api('PATCH', `/tasks/${j.id}`, { assignee_id: person(now.assignee), field_values: split(false) });
            const shell = Alpine.$data(document.body); // panel đang mở theo id tạm thì chuyển sang id thật
            if (shell.panel === t.id) shell.panel = j.id;
            // hàng đang chọn, đang chọn nhiều của List theo id tạm cũng vậy (phím tắt nhóm 2)
            document.querySelectorAll('[x-data^="taskView("]').forEach((el) => {
                const v = Alpine.$data(el);
                if (v.pick === t.id) v.pick = j.id;
                if (v.selAt === t.id) v.selAt = j.id;
                if (v.sel?.includes(t.id)) v.sel = v.sel.map((x) => (x === t.id ? j.id : x));
            });
            // Phím tắt nhóm 2: việc tạo bằng Enter/Shift+Enter đứng ngay dưới/trên một hàng; POST luôn đặt cuối (TaskService::create)
            // nên giữ chỗ đứng trên trang: bản đã lưu là bản máy chủ, watcher thấy khác và gửi position bằng PATCH thường
            // (lỗi thì như mọi lần sửa khác, không POST lại)
            const placed = t.placed;
            t.placed = null;
            t.id = j.id;
            apply(t, j, JSON.stringify(shape(t)));
            if (placed) t[placed] = now[placed];
            return;
        }

        const patch = {};
        // planned, estimate chỉ gửi khi đổi (gửi lại planned cũ có thể bị 422 khi hạn đã dời sớm hơn)
        const keys = { title: 'title', description: 'description', start: 'start_date', due: 'due', repeat: 'repeat', planned: 'planned', estimate: 'estimate', milestone: 'is_milestone', pos: 'position', myPos: 'my_position' };
        for (const [k, name] of Object.entries(keys)) {
            const v = now[k];
            const b = before[k];
            if (v !== b) patch[name] = v === '' && k !== 'title' && k !== 'description' ? null : v;
        }
        if (now.project !== before.project) patch.project_id = now.project ? +now.project : null;
        if (now.assignee !== before.assignee) patch.assignee_id = person(now.assignee);
        const values = diffValues(before.values, now.values);
        if (Object.keys(values).length) patch.field_values = values;

        const url = `/tasks/${t.id}`;
        if (Object.keys(patch).length) {
            // toast chuyển dự án: lô để Undo (kế hoạch Undo bước 6); lấy ra trước khi gửi để lần chuyển tiếp theo chờ lô của nó
            const moved = 'project_id' in patch ? moves.take(t.id) : null;
            let r;
            try {
                r = await api('PATCH', url, patch);
            } catch (e) {
                moved?.(null);
                throw e;
            }
            moved?.(r.batch_id);
            shifted(r.shifted);
        }
        if (now.status !== before.status) {
            const r = await api('PATCH', url + '/status', { action: now.status === 'done' ? 'complete' : 'reopen' });
            if (r.next) window.taskSync.adopt(r.next); // việc lặp: lần kế tiếp (Đợt 9)
            if (now.status === 'done') completions.settle(t.id, r); // toast "Task completed" có batch_id để Undo
        }
        for (const id of now.blockedBy.filter((x) => !before.blockedBy.includes(x))) await api('POST', url + '/dependencies', { blocked_by_id: id });
        for (const id of before.blockedBy.filter((x) => !now.blockedBy.includes(x))) await api('DELETE', `${url}/dependencies/${id}`);
        for (const n of now.collaborators.filter((x) => !before.collaborators.includes(x))) await api('POST', url + '/collaborators', { user_id: person(n) });
        for (const n of before.collaborators.filter((x) => !now.collaborators.includes(x))) await api('DELETE', `${url}/collaborators/${person(n)}`);

        // Việc con (UC02.05): thêm, sửa, hoàn thành, bỏ
        const old = Object.fromEntries(before.subtasks.map((s) => [s.id, s]));
        for (const s of now.subtasks) {
            const o = old[s.id];
            const fields = { title: s.title.trim() || 'Untitled subtask', due: s.due || null, assignee_id: person(s.assignee) };
            const sid = o ? s.id : (await api('POST', '/tasks', { parent_id: t.id, ...fields })).id;
            if (o && (o.title !== s.title || o.due !== s.due || o.assignee !== s.assignee)) await api('PATCH', `/tasks/${sid}`, fields);
            if ((o ? o.done : false) !== s.done) {
                const r = await api('PATCH', `/tasks/${sid}/status`, { action: s.done ? 'complete' : 'reopen' });
                if (r.next) window.taskSync.adopt(r.next); // việc con lặp: lần kế tiếp (việc cha lấy lại ngay dưới đây)
            }
        }
        for (const id of Object.keys(old).filter((id) => !now.subtasks.some((s) => String(s.id) === id))) await api('DELETE', `/tasks/${id}`);

        apply(t, await api('GET', url), sent);
        // Việc con có hai bản trong store: dòng trong việc cha và item riêng (panel riêng, Đợt 5). Đổi bên nào thì lấy lại bên kia.
        if (t.parent) await refresh(t.parent.id);
        else if (JSON.stringify(before.subtasks) !== JSON.stringify(now.subtasks))
            for (const id of new Set([...Object.keys(old).map(Number), ...t.subtasks.map((s) => s.id)])) await refresh(id);
    }
    // Kế hoạch Undo bước 5: toast hoàn thành chờ kết quả PATCH status; gửi lỗi hoặc việc đã mở lại trước khi gửi thì null
    const completions = pending();
    // Kế hoạch Undo bước 6: toast chuyển dự án chờ batch_id của PATCH đổi project_id; dự án đã như máy chủ giữ thì null
    const moves = pending();
    async function pushTask(t) {
        const id = t.id; // việc mới đổi id tạm sang id thật trong push
        try {
            await push(t);
        } catch (e) {
            completions.settle(id, null), moves.settle(id, null);
            throw e;
        } finally {
            if (t.status !== 'done') completions.settle(id, null), completions.settle(t.id, null);
            if (t.project === JSON.parse(synced.get(t.id) ?? '{}').project) moves.settle(id, null), moves.settle(t.id, null);
        }
    }
    // Lấy lại một việc từ máy chủ (thêm nếu chưa có, bỏ nếu đã xóa hoặc hết quyền); việc đang chờ gửi thì để yên
    async function refresh(id) {
        const t = st.get(id);
        if (t && queue.has(t)) return;
        const j = await api('GET', `/tasks/${id}`).catch(() => null);
        if (!j) return t && st.items.splice(st.items.indexOf(t), 1);
        if (t) Object.assign(t, toStore(j)), remember(t);
        else st.items.push({ ...toStore(j), comments: [] }), remember(st.get(id));
    }

    // ---- Page và tệp (UC10.01, UC10.02): đồng bộ nội dung page và tên tệp (Documents không có custom field, Đợt 6)
    // P1: page chưa tải nội dung thì nội dung không nằm trong bản so (không bao giờ coi là đã đổi, không gửi)
    const pshape = (p) => JSON.stringify({ title: p.title, icon: p.icon, wide: !!p.wide, ...(p.loaded ? { content: p.content, contentText: p.contentText } : {}) });
    const psynced = new Map();
    const rememberPage = (p) => psynced.set(p.id, pshape(p));
    // Bản của máy chủ vào page đang có; bản danh sách (không nội dung) không xóa nội dung đã tải
    const mergePage = (p, j) => {
        const n = toPage(j);
        if (!n.loaded && p.loaded) {
            if (psynced.get(p.id) !== pshape(p)) return; // đang có chữ chưa lưu: giữ nguyên, lần lưu tự so phiên bản
            delete n.content, delete n.contentText, delete n.loaded, delete n.version; // version đi với nội dung đang cầm
        }
        Object.assign(p, n);
        rememberPage(p);
    };
    const extraDone = new Set(); // P1: việc đã xong nạp thêm qua GET /tasks/done (reload không bỏ chúng)

    const ashape = (a) => JSON.stringify({ name: a.name });
    const asynced = new Map();
    const rememberFile = (a) => asynced.set(a.id, ashape(a));
    const allFiles = () => [
        ...st.mine.files,
        ...st.projects.flatMap((p) => p.files || []),
        ...st.items.flatMap((t) => t.files || []),
        ...st.pages.flatMap((p) => p.files || []),
    ];
    const sending = new Map(); // page đang gửi -> bản đang gửi (pagehide gửi nốt phần gõ thêm)
    const pagePatch = (now, before) => {
        const patch = {};
        for (const [k, name] of [['title', 'title'], ['icon', 'icon'], ['content', 'content'], ['contentText', 'content_text'], ['wide', 'wide']])
            if (JSON.stringify(now[k]) !== JSON.stringify(before[k])) patch[name] = now[k];
        return patch;
    };
    async function pushPage(p) {
        if (p.conflict) return; // BR10.02: dừng tự lưu tới khi người sửa chọn
        const sent = pshape(p);
        const now = JSON.parse(sent);
        const before = psynced.has(p.id) ? JSON.parse(psynced.get(p.id)) : {};
        const patch = pagePatch(now, before);
        if (Object.keys(patch).length) {
            sending.set(p, sent);
            await savePage(p, patch).finally(() => sending.delete(p));
        }
        p.unsaved = false;
        psynced.set(p.id, sent);
    }
    // Bản của máy chủ thay hẳn bản đang mở, kể cả trong editor
    const adoptPage = (p, j) => {
        Object.assign(p, toPage(j), { editors: p.editors, conflict: null, next: null, unsaved: false });
        rememberPage(p);
        window.dispatchEvent(new CustomEvent('page-restored', { detail: p.id }));
    };
    // BR10.02: người khác vừa lưu mà mình chưa sửa gì và không đặt con trỏ trong page thì hiện luôn bản mới
    const idle = (p) => p.loaded && !p.conflict && !busy.has(p) && psynced.get(p.id) === pshape(p) && !document.activeElement?.closest('[data-editor-mount], [data-page-title]');
    async function refreshPage(p) {
        if (!idle(p)) return;
        const { page } = await api('GET', `/pages/${p.id}`);
        if (idle(p)) adoptPage(p, page);
    }
    Object.assign(choices, {
        async take(p) {
            adoptPage(p, (await api('GET', `/pages/${p.id}`)).page);
        },
        async copy(p) {
            const c = toPage(await copyMine(p));
            st.pages.push(c);
            rememberPage(c);
            toast('Your version is saved as “' + c.title + '”');
            await choices.take(p);
            const view = [...document.querySelectorAll('[x-data]')].map((el) => Alpine.$data(el)).find((d) => d && 'openPage' in d);
            if (view?.page?.id === p.id) view.openPage(c);
        },
        overwrite(p) {
            p.version = p.conflict.page.version;
            p.conflict = null;
            pqueue.add(p);
            return flush();
        },
    });
    addEventListener('beforeunload', (e) => st.pages.some((p) => p.conflict || p.unsaved) && e.preventDefault());
    addEventListener('online', () => {
        st.pages.forEach((p) => p.unsaved && pqueue.add(p));
        flush();
    });
    async function pushFile(a) {
        const sent = ashape(a);
        const now = JSON.parse(sent);
        const before = asynced.has(a.id) ? JSON.parse(asynced.get(a.id)) : {};
        const patch = {};
        if (now.name !== before.name) patch.name = now.name;
        if (Object.keys(patch).length) await api('PATCH', `/attachments/${a.id}`, patch);
        asynced.set(a.id, sent);
    }

    // ---- Field (UC04.04; rà soát P5, Đợt 19): tạo, đổi tên, xóa gửi ngay tại thao tác, lần lượt trong fieldChain; việc và
    // option chỉ gửi sau khi chuỗi này xong, nên giá trị của field mới luôn mang id thật.
    let fieldChain = Promise.resolve();
    let ops = 0; // lệnh field, option chưa xong
    const fieldOp = (run) => (ops++, (fieldChain = fieldChain.then(run).catch(async (e) => {
        fail(e);
        await reload().catch(() => {});
    }).finally(() => ops--)));
    // Đổi giá trị việc mà máy chủ đã tự đổi cùng lô (BR04.03, BR04.04, UC04.04 1b): việc đang khớp bản đã lưu thì không sinh PATCH
    const quietly = (change) => {
        const clean = st.items.filter((t) => synced.get(t.id) === JSON.stringify(shape(t)));
        change();
        clean.forEach(remember);
    };
    // Field mới: id tạm đổi sang id thật, đổi luôn khóa trong giá trị việc/page/tệp và trong cấu hình tab (sửa tại chỗ để
    // My tasks vẫn sửa đúng object cấu hình đã lưu)
    const remap = (from, to) => {
        for (const t of st.valued()) if (from in t.values) (t.values[to] = t.values[from]), delete t.values[from];
        const swap = (o) => {
            if (!o || typeof o !== 'object') return;
            for (const k of Object.keys(o)) {
                if (o[k] === from) o[k] = to;
                else swap(o[k]);
                if (k === from) (o[to] = o[k]), delete o[k];
            }
        };
        const tabs = [...document.querySelectorAll('[x-data]')].map((el) => Alpine.$data(el)).find((d) => d && 'drafts' in d && 'views' in d);
        if (tabs) tabs.views.forEach((v) => swap(v.config)), swap(tabs.drafts);
    };
    // Việc đang có con trỏ gõ của người dùng (ô tiêu đề inline hoặc trong panel chi tiết): không ghi đè khi đồng bộ nền
    const isTaskFocused = (id) => {
        const ae = document.activeElement;
        if (!ae || !ae.matches?.('input, textarea, select, [contenteditable="true"], .ProseMirror')) return false;
        for (const el of document.querySelectorAll('[x-data^="taskView("]')) {
            try {
                if (Alpine.$data(el)?.editing === id) return true;
            } catch {}
        }
        try {
            const shell = Alpine.$data(document.body);
            if (shell?.panel === id && ae.closest('[role="complementary"], [data-detail-panel], aside')) return true;
        } catch {}
        return false;
    };

    // Hòa nhập state máy chủ vào store hiện tại mà không ghi đè việc/page/mô tả đang chỉnh dở
    function applyState(s, opts = {}) {
        if (!s) return;
        const bg = !!opts.background;
        syncPeople(s.people, s.me);
        if (!ops && Array.isArray(s.fields)) st.fields.splice(0, st.fields.length, ...s.fields);
        const alive = new Set((s.tasks || []).map((j) => j.id));
        const keepDirty = (t) => queue.has(t) || busy.has(t) || inflight.has(t) || !synced.has(t.id) || (bg && (synced.get(t.id) !== JSON.stringify(shape(t)) || isTaskFocused(t.id)));
        st.items.splice(0, st.items.length, ...st.items.filter((t) => alive.has(t.id) || extraDone.has(t.id) || keepDirty(t)));
        for (const j of s.tasks || []) {
            const t = st.get(j.id);
            if (t) {
                if (bg && keepDirty(t)) continue;
                Object.assign(t, toStore(j));
                remember(t);
            } else {
                st.items.push({ ...toStore(j), comments: [] });
                remember(st.get(j.id));
            }
        }
        if (Array.isArray(s.blocks)) st.blocks = s.blocks;
        // Pages: cập nhật bản có sẵn (giữ nội dung chưa lưu), thêm page mới tạo, gỡ page đã xóa
        if (Array.isArray(s.pages)) {
            const pageIds = new Set(s.pages.map((j) => j.id));
            st.pages.splice(0, st.pages.length, ...st.pages.filter((p) => pageIds.has(p.id) || p.unsaved || p.conflict || pqueue.has(p) || busy.has(p)));
            for (const j of s.pages) {
                const p = st.pages.find((x) => x.id === j.id);
                if (p) mergePage(p, j);
                else {
                    const np = toPage(j);
                    st.pages.push(np);
                    rememberPage(np);
                }
            }
        }
        if (Array.isArray(s.messages)) {
            const msgIds = new Set(s.messages.map((j) => j.id));
            const keepPending = (m) => typeof m.id !== 'number';
            const nextList = [];
            for (const j of s.messages) {
                const fresh = toMessage(j);
                const cur = st.messages.find((x) => x.id === fresh.id);
                if (cur) {
                    Object.assign(cur, fresh);
                    nextList.push(cur);
                } else {
                    nextList.push(fresh);
                }
            }
            for (const m of st.messages) if (keepPending(m) && !msgIds.has(m.id)) nextList.unshift(m);
            st.messages.splice(0, st.messages.length, ...nextList);
        }
        if (s.myFiles) st.mine.files = s.myFiles.map(toFile);
        if (Array.isArray(s.docCategories)) st.docCategories = s.docCategories;
        // Đồng bộ đầy đủ siêu dữ liệu các dự án (tên, màu, quyền, thành viên, readers, cột khóa, tệp, đóng góp)
        if (Array.isArray(s.projects)) {
            const keepCodes = new Set(s.projects.map((pj) => pj.code));
            st.projects.splice(0, st.projects.length, ...st.projects.filter((p) => keepCodes.has(p.code)));
            for (const pj of s.projects) {
                const p = st.project(pj.code);
                const fresh = { ...pj, files: (pj.files || []).map(toFile) };
                if (p) {
                    const renamed = p.name !== fresh.name || p.route !== fresh.route || p.archived !== fresh.archived;
                    Object.assign(p, fresh);
                    if (renamed) {
                        window.dispatchEvent(new CustomEvent('project-updated', { detail: { id: Number(p.code), name: p.name, route: p.route, archived: p.archived } }));
                    }
                } else {
                    st.projects.push(fresh);
                }
            }
            const prevBase = st.baseCounts();
            const keptExtra = [];
            for (const id of extraDone) {
                if (alive.has(id)) continue;
                const t = st.get(id);
                if (t) keptExtra.push([t, prevBase.get(id)]);
            }
            st.resetBaseCounts((s.tasks || []).map(toStore), keptExtra);
        }
        // Tab Overview của trang dự án: thành viên, cập nhật trạng thái, nháp, mô tả (không đè khi đang gõ mô tả)
        const ov = Alpine.store('overview');
        if (ov && s.overview) {
            const descEl = document.activeElement?.closest?.('[data-editor-mount]');
            const descDirty = ov.description !== ov.saved || !!descEl;
            Object.assign(ov, {
                members: s.overview.members,
                updates: s.overview.updates,
                drafts: s.overview.drafts,
                status: s.overview.status,
                created: s.overview.created,
            });
            if (!descDirty) {
                ov.description = s.overview.description;
                ov.saved = s.overview.description;
            }
        }
        // Đồng bộ danh sách tab nếu có thay đổi từ nơi khác (adoptTabs tự bỏ qua nếu tab này đang sửa dở)
        if (s.views) {
            for (const [scope, v] of Object.entries(s.views)) adoptTabs(scope, v, false);
        }
        allFiles().forEach(rememberFile);

        // Nếu đang mở panel chi tiết một việc: nạp lại bình luận & lịch sử (bỏ qua nếu đang sửa bình luận hoặc có bình luận tạm đang gửi)
        try {
            const openId = Alpine.$data(document.body)?.panel;
            const openTask = openId && st.get(openId);
            if (openTask && openTask.project && synced.has(openTask.id)) {
                const editingComment = !!document.querySelector('[aria-label="Edit comment"]');
                const hasTempComment = (openTask.comments || []).some((c) => typeof c.id !== 'number');
                if (!editingComment && !hasTempComment) window.taskSync.comments(openTask);
                if (st.history[openTask.id]) window.taskSync.history(openTask);
            }
        } catch {}

        if (bg) {
            window.dispatchEvent(new CustomEvent('kairo-sync-meetings'));
            window.dispatchEvent(new CustomEvent('kairo-sync-workload'));
            window.dispatchEvent(new CustomEvent('time-changed'));
        }
    }

    // Sau Undo, Import, Share, hoặc đồng bộ nền (background=true): tải state mới rồi hòa nhập an toàn
    let reloading = null;
    async function reload(opts = {}) {
        if (reloading) return reloading;
        reloading = (async () => {
            const s = await api('GET', location.pathname + location.search);
            applyState(s, opts);
        })().finally(() => {
            reloading = null;
        });
        return reloading;
    }
    const undoToast = (text, batch) => toast({ text, undo: async () => { await api('POST', `/undo/${batch}`); await reload() }, done: 'Restored' });

    // ---- Option của field chọn, kể cả Section (UC04.03, UC04.04; rà soát L3, Đợt 17, 19): mỗi thao tác một request ngay lúc
    // làm, kèm version của field nên máy chủ không ghi đè thay đổi của người khác. Request của một field đi lần lượt (sau
    // fieldChain, field mới đã có id thật) để luôn gửi version mới nhất; hết hàng chờ thì lấy danh sách của máy chủ (có cả
    // option người khác vừa thêm). 409 hoặc lỗi: tải lại trang dữ liệu và báo.
    const chains = new Map(); // field -> lệnh cuối
    function optionOp(f, method, path, body) {
        ops++;
        const run = (chains.get(f) || fieldChain).then(async () => {
            const r = await api(method, `/fields/${f.id}/options${path}`, { ...body, version: f.version });
            f.version = r.field.version;
            if (chains.get(f) === run) f.options.splice(0, f.options.length, ...r.field.options);
            // UC04.03 3a: section bị xóa, việc đã về section đầu; option bị bỏ thì giá trị thành trống (BR04.03, BR04.04, BR15.04)
            if (r.batch_id) undoToast(f.system === 'section' ? 'Section deleted. Its tasks moved to the first section' : 'Options removed from tasks', r.batch_id);
        }).catch(async (e) => {
            toast(e.status === 409 ? e.message : { kind: 'error', text: e.message });
            await reload().catch(() => {});
        }).finally(() => ops--);
        chains.set(f, run);
    }
    // next: danh sách mới (tasks/view.js saveOptions); move: việc đổi theo, không sinh PATCH việc (máy chủ tự đổi trong cùng
    // lô với lệnh xóa, để Undo trả lại đủ)
    function options(f, next, move = () => {}) {
        const old = new Map(f.options.map((o) => [o.id, o]));
        const oldIds = [...old.keys()];
        quietly(() => {
            f.options.splice(0, f.options.length, ...next);
            move();
        });
        for (const id of oldIds) if (!next.some((o) => o.id === id)) optionOp(f, 'DELETE', `/${id}`, {});
        const expect = oldIds.filter((id) => next.some((o) => o.id === id));
        next.forEach((o, i) => {
            const was = old.get(o.id);
            if (!was) {
                const after = i ? next[i - 1].id : null;
                const at = after === null ? -1 : expect.indexOf(after);
                expect.splice(at < 0 ? expect.length : at + 1, 0, o.id);
                return optionOp(f, 'POST', '', { id: o.id, name: o.name, color: o.color ?? 3, after });
            }
            const patch = { ...(was.name !== o.name ? { name: o.name } : {}), ...((was.color ?? 3) !== (o.color ?? 3) ? { color: o.color } : {}) };
            if (Object.keys(patch).length) optionOp(f, 'PATCH', `/${o.id}`, patch);
        });
        const ids = next.map((o) => o.id);
        if (expect.join() !== ids.join()) optionOp(f, 'PUT', '/order', { ids });
    }

    // ---- Tab view (UC04.02; rà soát L3, Đợt 18): so danh sách tab của trang với bản đã gửi (tabsSent) rồi gửi từng thay đổi
    // (thêm, đổi tên hoặc config, xóa, mặc định, thứ tự) kèm version, lần lượt theo nơi; không gửi lại cả danh sách.
    // Hết hàng chờ thì nhận tab người khác vừa thêm, xóa, đổi tên. 409 hoặc lỗi: lấy danh sách của máy chủ và báo.
    const holders = new Map(); // scope -> component taskView
    const tabsSent = new Map();
    const tabVersion = new Map(Object.entries(window.taskState?.views || {}).map(([s, v]) => [s, v.version]));
    const tabChains = new Map();
    const tabGen = new Map(); // tăng khi lỗi: lệnh đang chờ của danh sách cũ bị bỏ
    let pendingTabs = null;
    const tabSnap = (view) => ({ def: view.def, order: view.views.map((t) => t.id), tabs: new Map(view.views.map((t) => [t.id, { name: t.name, cfg: JSON.stringify(t.config) }])) });
    const tabKey = (s) => JSON.stringify([s.def, s.order, [...s.tabs.values()]]);
    function adoptTabs(scope, s, all) {
        tabVersion.set(scope, s.version);
        const view = holders.get(scope);
        if (!view || (!all && (tabChains.has(scope) || pendingTabs || tabKey(tabSnap(view)) !== tabKey(tabsSent.get(scope))))) return;
        view.takeTabs(s.tabs, s.def, all);
        tabsSent.set(scope, tabSnap(view));
    }
    function tabOp(scope, method, path, body) {
        const g = tabGen.get(scope) || 0;
        const go = () => ((tabGen.get(scope) || 0) === g ? api(method, `/views${path}`, { ...body, scope, version: tabVersion.get(scope) }) : null);
        const prev = tabChains.get(scope);
        // ponytail: chỉ lệnh đầu tiên gửi ngay (keepalive lúc pagehide); lệnh sau chờ lệnh trước để mang version mới
        const run = (prev ? prev.then(go) : Promise.resolve(go())).then((r) => {
            const last = tabChains.get(scope) === run;
            if (last) tabChains.delete(scope);
            if (r) last ? adoptTabs(scope, r) : tabVersion.set(scope, r.version);
        }, async (e) => {
            if (tabChains.get(scope) === run) tabChains.delete(scope);
            tabGen.set(scope, g + 1);
            toast(e.status === 409 ? e.message : { kind: 'error', text: e.message });
            const s = await api('GET', location.pathname + location.search).catch(() => null);
            if (s?.views?.[scope]) adoptTabs(scope, s.views[scope], true);
        });
        tabChains.set(scope, run);
    }
    function pushTabs(scope, view) {
        const sent = tabsSent.get(scope);
        const ids = view.views.map((t) => t.id);
        const at = (id) => `/${encodeURIComponent(id)}`;
        for (const id of sent.order) if (!ids.includes(id)) tabOp(scope, 'DELETE', at(id), {});
        const expect = sent.order.filter((id) => ids.includes(id));
        view.views.forEach((t, i) => {
            const was = sent.tabs.get(t.id);
            if (!was) {
                const after = i ? ids[i - 1] : null;
                expect.splice(after === null ? expect.length : expect.indexOf(after) + 1, 0, t.id);
                return tabOp(scope, 'POST', '', { tab: { id: t.id, type: t.type, name: t.name, config: t.config }, after });
            }
            const patch = { ...(was.name !== t.name ? { name: t.name } : {}), ...(was.cfg !== JSON.stringify(t.config) ? { config: t.config } : {}) };
            if (Object.keys(patch).length) tabOp(scope, 'PATCH', at(t.id), patch);
        });
        if (view.def !== sent.def && ids.includes(view.def)) tabOp(scope, 'PATCH', at(view.def), { default: true });
        if (expect.join() !== ids.join()) tabOp(scope, 'PUT', '/order', { ids });
        tabsSent.set(scope, tabSnap(view));
    }

    const queue = new Set();
    const pqueue = new Set();
    const fqueue = new Set();
    const busy = new Set();
    const inflight = new Map();
    let timer;
    async function drain(set, send, recover) {
        for (const x of [...set]) {
            if (busy.has(x)) continue; // đang gửi: lần chạy sau lấy tiếp
            set.delete(x);
            busy.add(x);
            const run = (async () => {
                try {
                    await send(x);
                } catch (e) {
                    if (!e.shown) fail(e);
                    await recover(x, e);
                } finally {
                    busy.delete(x);
                    inflight.delete(x);
                }
            })();
            inflight.set(x, run);
            await run;
        }
    }
    async function flush() {
        // field mới có id thật, option mới đã có ở máy chủ; không chờ khi không có gì (pagehide chỉ giữ request gửi ngay)
        if (ops) await Promise.all([fieldChain, ...chains.values()]);
        // Máy chủ từ chối: về đúng bản của máy chủ
        await drain(queue, pushTask, async (t) => {
            if (synced.has(t.id)) await api('GET', `/tasks/${t.id}`).then((j) => Object.assign(t, toStore(j)) && remember(t), () => {});
        });
        await drain(pqueue, pushPage, async (p, e) => {
            if (p.conflict) return;
            // Mất mạng, máy chủ lỗi: giữ chữ ở editor, gửi lại khi có mạng hoặc khi gõ tiếp
            if (!e.status || e.status >= 500 || [419, 429].includes(e.status)) return void (p.unsaved = true);
            if (psynced.has(p.id)) await api('GET', `/pages/${p.id}`).then(({ page }) => Object.assign(p, toPage(page)) && rememberPage(p), () => {});
        });
        await drain(fqueue, pushFile, () => reload().catch(() => {}));
        if (queue.size || pqueue.size || fqueue.size) timer = setTimeout(flush, 300);
        else window.kairoSync?.flushDeferred?.();
    }

    // Bình luận, message đã hiện ngay; máy chủ từ chối thì gỡ đi
    const post = (list, item, url, body, to) =>
        api('POST', url, body).then((j) => Object.assign(item, to(j)), (e) => (list.splice(list.indexOf(item), 1), fail(e)));
    const ownerUrl = (owner) =>
        isTaskOwner(owner) ? `/tasks/${owner.id}/attachments` : 'content' in owner ? `/pages/${owner.id}/attachments` : '/documents';

    let saveTimer;
    window.taskSync = {
        options,
        // app-shell gọi khi panel đổi: việc chưa nạp trên trang này (Timesheets, việc cha, việc con của nó) thì lấy về
        async need(id) {
            if (typeof id !== 'number' || st.get(id)) return;
            await refresh(id);
            const t = st.get(id);
            if (t) return void (await Promise.all(t.subtasks.filter((s) => !st.get(s.id)).map((s) => refresh(s.id)))); // mở được từng việc con
            const shell = Alpine.$data(document.body);
            if (shell.panel === id) shell.panel = null;
            fail(new Error('This task could not be opened.'));
        },
        createField(f) {
            // body lấy ngay lúc tạo: option thêm sau đó đi đường optionOp (gửi trong body nữa thì trùng id)
            const body = { name: f.name, type: f.type, project_id: f.scope === 'my' ? null : +f.scope,
                options: (f.options || []).map(({ id, name, color }) => ({ id, name, color })), format: f.format };
            fieldOp(async () => {
                const j = await api('POST', '/fields', body);
                const from = f.id;
                Object.assign(f, { id: j.id, version: j.version });
                remap(from, j.id);
            });
        },
        renameField(f, name) {
            if (f.name === name) return;
            f.name = name;
            fieldOp(() => api('PATCH', `/fields/${f.id}`, { name }));
        },
        formatField(f, format) {
            if (JSON.stringify(f.format ?? null) === JSON.stringify(format ?? null)) return;
            f.format = format;
            fieldOp(() => api('PATCH', `/fields/${f.id}`, { format }));
        },
        deleteField(f, clear) {
            quietly(clear);
            fieldOp(async () => undoToast('Field deleted from every task', (await api('DELETE', `/fields/${f.id}`)).batch_id)); // UC04.04 1b
        },
        personId: (name) => idOf[name], // Đợt 24: id của thành viên cho mention trong editor
        async planBlock(t, start, end, b) {
            try {
                if (b.id && !String(b.id).startsWith('b')) {
                    await api('PATCH', `/time-blocks/${b.id}`, { start: start.toISOString(), end: end.toISOString() });
                } else {
                    const res = await api('POST', '/time-blocks', { task_id: t.id, start: start.toISOString(), end: end.toISOString() });
                    b.id = String(res.id);
                    window.taskSync?.mirror?.(t, { planned: '' });
                }
            } catch (e) {
                st.blocks = st.blocks.filter((x) => x !== b);
                fail(e);
            }
        },
        async unplanBlock(id) {
            if (!id || String(id).startsWith('b')) return;
            await api('DELETE', `/time-blocks/${id}`).catch(fail);
        },
        // UC04.02: tab trên trang lúc mở (tab chưa có ở máy chủ, như ?view=activity, được thêm ở lần đổi đầu tiên)
        showTabs(scope, view) {
            holders.set(scope, view);
            const known = new Set((window.taskState?.views?.[scope]?.tabs || []).map((t) => t.id));
            const s = tabSnap(view);
            s.order = s.order.filter((id) => known.has(id));
            for (const id of [...s.tabs.keys()]) if (!known.has(id)) s.tabs.delete(id);
            tabsSent.set(scope, s);
        },
        // UC04.02: tab đổi (My tasks mỗi khi đổi; dự án khi Save view): gom 600 ms rồi gửi từng thay đổi
        saveViews(scope, view) {
            clearTimeout(saveTimer);
            pendingTabs = () => pushTabs(scope, view);
            saveTimer = setTimeout(() => {
                const send = pendingTabs;
                pendingTabs = null;
                send?.();
            }, 600);
        },
        // Gửi ngay thay đổi tab đang gom, chờ máy chủ nhận (trước khi tải lại trang)
        flushViews(scope) {
            clearTimeout(saveTimer);
            const send = pendingTabs;
            pendingTabs = null;
            send?.();
            return tabChains.get(scope);
        },
        // Đợt 19: máy chủ kiểm link tab Embed, trả link nhúng (422 kèm câu báo khi không nhúng được)
        checkEmbed: (url) => api('POST', '/embeds/check', { url }),
        // Đợt 20: Field access (Chủ dự án); trả field mới (access, editors, locked)
        setColumnAccess: (code, key, access, ids) => api('PUT', `/projects/${code}/columns/${key}/access`, { edit_access: access, editor_ids: ids.map(Number) }).then((r) => r.column).catch(fail),
        setFieldAccess: (f, access, ids) => api('PUT', `/fields/${f.id}/access`, { edit_access: access, editor_ids: ids.map(Number) }).then((r) => r.field).catch(fail),
        // Đợt 19: Category của Documents. Thêm một option (rà soát L3: không gửi lại cả danh sách), trả { options, id };
        // giá trị của một page hoặc tệp, '' = bỏ
        addDocCategory: (scope, name, color) => api('POST', '/doc-categories', { scope, name, color }).catch(fail),
        saveDocCategories: (scope, options, removed) => api('PUT', '/doc-categories', { scope, options, removed }).catch(fail), // 2026-11-19: Edit field
        setDocCategory: (kind, id, category) => api('PATCH', `/${kind}/${id}`, { category: category || null }).catch(fail),
        // Mẫu thuộc tính tự lưu (2026-11-05): lưu theo tên (trùng tên thì thay), bỏ khỏi danh sách
        saveFieldTemplate: (def) => api('POST', '/field-templates', { name: def.name, type: def.type,
            options: (def.options || []).map(({ id, name, color }) => ({ id, name, color })), format: def.format }),
        forgetFieldTemplate: (id) => api('DELETE', `/field-templates/${id}`),
        // UC13.12: xem trước (máy chủ đọc, ghép cột, báo lỗi từng dòng) hoặc nhập; nhập xong lấy lại việc của trang
        async importCsv(code, body, confirm) {
            const res = await api('POST', `/projects/${code}/import${confirm ? '/confirm' : ''}`, body);
            if (confirm) await reload();
            return res;
        },
        reload,
        applyState,
        // UC15.01, UC15.03 4b: Undo cả lô (toast của Import, hoặc Undo import ở Activity), rồi lấy lại việc của trang.
        // Nhiều lô (chuyển dự án hàng loạt): gỡ ngược thứ tự, lấy lại một lần
        async undoBatch(...batches) {
            for (const b of batches.reverse()) {
                const res = await api('POST', `/undo/${b}`);
                if (res?.redirect) return void (location.href = res.redirect); // BR13.15: dự án tạo từ CSV đã vào Trash
            }
            await reload();
        },
        // Kế hoạch Undo bước 6: batch_id của lần chuyển dự án đang chờ gửi của t, null khi không có gì để Undo
        moved: (t) => moves.wait(t.id),
        // Kế hoạch Undo bước 5: kết quả PATCH status complete của t ({ id, batch_id, next }), null khi không có gì để Undo
        completed: (t) => completions.wait(t.id),
        // Undo các lần hoàn thành (ngược thứ tự), bỏ lần lặp kế tiếp (Q3: máy chủ đã xóa hẳn) khỏi store, lấy lại việc
        async undoDone(results) {
            for (const r of [...results].reverse()) await api('POST', `/undo/${r.batch_id}`);
            const gone = new Set(results.filter((r) => r.next).map((r) => r.next.id));
            if (gone.size) st.items.splice(0, st.items.length, ...st.items.filter((t) => !gone.has(t.id) && !gone.has(t.parent?.id)));
            for (const id of new Set(results.flatMap((r) => [r.id, r.parent?.id]).filter(Boolean))) await refresh(id); // việc con: dòng trong việc cha
        },
        // UC13.11, BR13.13: máy chủ dựng tệp từ id việc theo thứ tự đang hiện và khóa cột; trình duyệt chỉ tải về
        // Rà soát L4: gửi form POST (không phải link GET) để danh sách id dài không vượt giới hạn URL; tệp attachment nên trang không đổi
        exportCsv(params) {
            const form = Object.assign(document.createElement('form'), { method: 'POST', action: '/tasks/export', hidden: true });
            const fields = { ...params, _token: document.querySelector('meta[name=csrf-token]')?.content ?? '' };
            for (const [name, value] of Object.entries(fields)) form.append(Object.assign(document.createElement('input'), { type: 'hidden', name, value: value ?? '' }));
            document.body.append(form);
            form.submit();
            form.remove();
        },
        // UC02.08, UC09.01 3b, UC10.01, UC10.02: xóa trên máy chủ; Undo gọi POST /undo/{batch} rồi trả về chỗ cũ (UC15.01)
        remove(t, back, url = `/tasks/${t.id}`) {
            const done = api('DELETE', url);
            done.catch((e) => { back(); fail(e) });
            const undo = async () => {
                const { batch_id } = await done;
                await api('POST', `/undo/${batch_id}`);
                back();
            };
            undo.done = done; // để người gọi đồng bộ lại tab sau khi xóa page ghim
            return undo;
        },
        async duplicate(t) {
            try {
                const j = await api('POST', `/tasks/${t.id}/duplicate`);
                this.adopt(j);
                toast(`Duplicated “${t.title}”`);
                return st.get(j.id);
            } catch (e) {
                fail(e);
                return null;
            }
        },
        // 2026-11-19 (Convert to › Subtask, Remove as subtask, kéo thả): đổi việc cha ở máy chủ, lấy lại việc, cha cũ và cha mới.
        // Undo dùng batch_id của máy chủ (khôi phục đủ nơi chứa, field, phụ thuộc, vị trí, kiểm 409). Trả batch_id (hoặc true nếu không đổi).
        async setParent(t, parentId, undo = true) {
            await flush(); // sửa đang chờ của t gửi trước, không thì refresh bỏ qua việc đang chờ
            const old = t.parent?.id ?? null;
            if (old === parentId) return true;
            const snap = old ? {} : { project: t.project, assignee: t.assignee, pos: t.pos, myPos: t.myPos, values: { ...t.values } };
            let j;
            try {
                j = await api('PATCH', `/tasks/${t.id}/parent`, { parent_id: parentId });
            } catch (e) {
                fail(e);
                return false;
            }
            this.adopt(j);
            for (const id of [old, parentId]) if (id) await refresh(id);
            const batch = j.batch_id || null;
            if (undo) toast({
                text: parentId ? `“${j.title}” is now a subtask of “${j.parent.title}”` : `“${j.title}” is no longer a subtask`,
                undo: batch ? () => this.undoBatch(batch) : async () => (await this.setParent(t, old, false)) && Object.assign(t, snap),
                done: 'Undone',
            });
            return batch || true;
        },
        // UC10.01: tải tệp hoặc gắn liên kết vào việc, page, dự án hoặc My files
        // inline (Đợt 23): ảnh chèn vào văn bản, máy chủ lưu nhưng không là tệp đính kèm nên không vào owner.files
        async upload(owner, files, where, inline = false) {
            const added = [];
            for (const f of [...files]) { // a copy: the caller empties the input's live FileList right after calling
                const fd = new FormData();
                fd.append('file', f);
                if (owner.code) fd.append('project_id', owner.code);
                if (inline) fd.append('inline', '1');
                try {
                    const { attachment } = await api('POST', ownerUrl(owner), fd);
                    const a = toFile(attachment);
                    if (!a.inline) owner.files.push(a);
                    rememberFile(a);
                    added.push(a);
                } catch (e) {
                    fail(e);
                }
            }
            if (added.length && where) {
                const label = added.length === 1 ? '“' + added[0].name + '”' : added.length + ' files';
                toast(where === 'task' ? label + ' attached' : label + ' added to ' + where);
            }
            return added;
        },
        // 2026-11-21, Move to… ở Documents: tệp/link từ owner `from` sang `to` (scope: 'my' hoặc mã dự án), Category về trống.
        // Undo: chuyển ngược và đặt lại Category cũ (máy chủ không ghi nhật ký sửa tệp nên không Undo theo lô).
        async moveFile(a, from, to, undo = true) {
            const cat = a.category;
            try {
                await api('POST', `/attachments/${a.id}/move`, { to: String(to) });
            } catch (e) {
                fail(e);
                return false;
            }
            const src = st.owner(from);
            const dst = st.owner(to);
            if (src) src.files = src.files.filter((x) => x.id !== a.id);
            a.category = '';
            if (dst && !dst.files.some((x) => x.id === a.id)) dst.files.push(a);
            if (undo) toast({
                text: `“${a.name}” moved to ${to === 'my' ? 'My files' : st.pname(String(to))}`,
                undo: async () => {
                    if (!(await this.moveFile(a, to, from, false))) return;
                    if (cat) await api('PATCH', `/attachments/${a.id}`, { category: cat }).then(() => (a.category = cat), fail);
                },
                done: 'Moved back',
            });
            return true;
        },
        // 2026-11-21, Move to… của page: trả batch_id (Undo theo lô ở máy chủ) hoặc null khi lỗi. Máy chủ đã gỡ tab ghim ở nơi cũ
        // (đổi version danh sách tab) nên lấy lại tab của `scope` thay vì tự xóa ở đây (lệnh xóa sẽ gặp 409)
        async movePage(p, to, scope, refresh = true) {
            try {
                const { page, batch_id } = await api('POST', `/pages/${p.id}/move`, { to: String(to) });
                Object.assign(p, { scope: page.scope, category: page.category || '' });
                if (refresh) await this.refreshTabs(scope);
                return batch_id;
            } catch (e) {
                fail(e);
                return null;
            }
        },
        async refreshTabs(scope, all = true) {
            const s = await api('GET', location.pathname + location.search).catch(() => null);
            if (s?.views?.[scope]) adoptTabs(scope, s.views[scope], all);
        },
        // Đợt 14: POST cùng đường dẫn với tệp, kèm page_id
        attachPage(owner, a, pageId) {
            api('POST', ownerUrl(owner), { page_id: pageId, ...(owner.code ? { project_id: +owner.code } : {}) }).then(
                ({ attachment }) => Object.assign(a, toFile(attachment)) && rememberFile(a),
                (e) => { owner.files = owner.files.filter((x) => x !== a); fail(e) },
            );
        },
        addLink(owner, a) {
            const body = { url: a.url, name: a.name, ...(owner.code ? { project_id: +owner.code } : {}) };
            api('POST', ownerUrl(owner), body).then(
                ({ attachment }) => Object.assign(a, toFile(attachment)) && rememberFile(a),
                (e) => (owner.files.splice(owner.files.indexOf(a), 1), fail(e)),
            );
        },
        // UC10.02, BR10.02: tạo page, báo đang mở sửa, lịch sử phiên bản và khôi phục
        async createPage(scope, extra = {}) { // extra: { title, content } (tệp .md tải lên Documents)
            try {
                const { page } = await api('POST', '/pages', { project_id: scope === 'my' ? null : +scope, ...extra });
                const p = toPage(page);
                st.pages.push(p);
                rememberPage(p);
                return p;
            } catch (e) {
                fail(e);
                return null;
            }
        },
        // Đợt 24: bình luận gắn chữ của page dự án; Resolve cả luồng; Create task từ chữ đã chọn (trả id việc)
        async pageComments(p) {
            if (p.scope === 'my') return;
            try {
                p.comments = (await api('GET', `/pages/${p.id}/comments`)).map(toComment);
            } catch (e) {
                fail(e);
            }
        },
        resolveThread: (p, thread, resolved) => api('POST', `/pages/${p.id}/threads/${thread}/resolve`, { resolved }).catch(fail),
        async createFromPage(title, project) {
            try {
                const j = await api('POST', '/tasks', { title, project_id: project ? +project : null });
                this.adopt(j);
                return j.id;
            } catch (e) {
                fail(e);
                return null;
            }
        },
        // Đợt 23: Duplicate page (máy chủ chép cả ảnh trong văn bản)
        async duplicatePage(p, title, content) {
            try {
                const { page } = await api('POST', `/pages/${p.id}/duplicate`, { title, content });
                const c = toPage(page);
                st.pages.push(c);
                rememberPage(c);
                return c;
            } catch (e) {
                fail(e);
                return null;
            }
        },
        pingEditing(p, stop = false) {
            if (!st.canEdit(p.scope)) return;
            api('POST', `/pages/${p.id}/editing`, stop ? { stop: true } : {}).then((r) => {
                p.editors = r.editors || [];
                if (!stop && 'version' in r && r.version !== p.version) return refreshPage(p);
            }).catch(() => {});
        },
        // 2026-12-05: đẩy ngay thay đổi chưa lưu của page trước khi mở modal Version History
        async flushPage(p) {
            if (!p || p.conflict || !psynced.has(p.id)) return;
            if (inflight.has(p)) await inflight.get(p);
            if (psynced.get(p.id) !== pshape(p)) pqueue.add(p);
            clearTimeout(timer);
            await flush();
        },
        adoptPage,
        // UC09.01: chỉ đọc t.id, t.project trước await để x-effect của panel chỉ nạp lại khi đổi việc hoặc đổi dự án
        async comments(t) {
            const id = t.id;
            if (!t.project || !synced.has(id)) return void (t.comments = []); // việc cá nhân: bình luận ẩn (BR09.01)
            const rows = await api('GET', `/tasks/${id}/comments`).catch(() => []);
            if (t.id === id) t.comments = rows.map(toComment);
        },
        addComment: (list, c, url) => post(list, c, url, commentBody(c), toComment).then(() => {
            // Luồng mới của Commenter: máy chủ tô chữ trong page (hoặc từ chối), lấy lại nội dung page
            const p = c.mark && st.pages.find((x) => x.comments === list);
            if (p) api('GET', `/pages/${p.id}`).then(({ page }) => adoptPage(p, page), () => {});
        }),
        addMessage: (list, m) => post(list, m, `/projects/${m.project}/messages`, { title: m.title, ...commentBody(m) }, toMessage),
        editComment(c) {
            api('PATCH', `/comments/${c.id}`, commentBody(c)).then((j) => Object.assign(c, toComment(j)), fail);
        },
        // UC15.03: một trang Activity (50 dòng) ở dạng dòng shared/activity đọc; next là trang kế tiếp (Show older)
        async activity(code, who, page = 1) {
            const q = new URLSearchParams({ page, ...(idOf[who] ? { user: idOf[who] } : {}) });
            const res = await api('GET', `/projects/${code}/activity?${q}`);
            return { rows: res.data.flatMap(activityRows), next: res.next_page_url ? page + 1 : null };
        },
        // BR15.07: Chủ dự án khôi phục mục người khác xóa, rồi lấy lại việc, message, page hoặc tệp vào trang
        async restoreItem(r, code) {
            await api('POST', `/trash/${r.type}/${r.obj}/restore`);
            if (r.kind === 'message') {
                const list = (await api('GET', `/projects/${code}/messages`)).map(toMessage);
                st.messages.splice(0, st.messages.length, ...st.messages.filter((m) => m.project !== code), ...list);
            } else if (r.type === 'page' || r.kind === 'page') {
                const { page } = await api('GET', `/pages/${r.type === 'page' ? r.obj : r.ref}`);
                const p = toPage(page);
                const cur = st.pages.find((x) => x.id === p.id);
                cur ? Object.assign(cur, p) : st.pages.push(p);
                rememberPage(cur || p);
                (cur || p).files.forEach(rememberFile);
            } else if (r.ref && ['task', 'subtask'].includes(r.kind)) {
                this.adopt(await api('GET', `/tasks/${r.ref}`));
            } else if (r.type === 'attachment') {
                const d = await api('GET', `/documents?project=${code}`);
                const proj = st.project(code);
                if (proj) proj.files = d.files.map(toFile), proj.files.forEach(rememberFile);
            }
        },
        // Máy chủ đã tự đổi một trường (tạo khối giờ thì bỏ planned): đổi cả bản đã lưu lẫn store nên không sinh PATCH,
        // các sửa khác đang chờ gửi vẫn giữ
        // Đợt 12: lưu ngày của cả nhóm (đã đổi trong store bằng mirror) một lần; máy chủ từ chối thì không việc nào dời
        // Trả danh sách việc chờ bị dời theo (Đợt 16, có thể rỗng) hoặc false khi máy chủ từ chối. shift=false: Undo
        async saveDates(list, shift = true) {
            try {
                const res = await api('PATCH', '/tasks/dates', { shift, tasks: list.map((t) => ({ id: t.id, start_date: t.start || null, due: t.due || null })) });
                [...res.tasks, ...res.shifted.map((s) => s.task)].forEach((j) => this.adopt(j));
                return res.shifted;
            } catch (e) {
                fail(e);
                return false;
            }
        },
        async setShift(code, v) {
            try {
                await api('PATCH', `/projects/${code}`, { dependency_shift: v });
                return true;
            } catch (e) {
                fail(e);
                return false;
            }
        },
        // G4: kế hoạch lúc hết ngày date, { id: { start, due } }; lỗi thì báo và trả {} (Gantt không vẽ baseline)
        async baseline(code, date) {
            try {
                return (await api('GET', `/projects/${code}/baseline?date=${date}`)).tasks;
            } catch (e) {
                fail(e);
                return {};
            }
        },
        // Đợt 16: đặt lại ngày cũ của các việc đã bị dời theo, không dời theo lần nữa
        // Trả false khi máy chủ từ chối (đã báo lỗi)
        async restoreShifted(list) {
            if (!list?.length) return true;
            try {
                const res = await api('PATCH', '/tasks/dates', { shift: false, tasks: list.map((s) => ({ id: s.task.id, ...s.before })) });
                res.tasks.forEach((j) => this.adopt(j));
                return true;
            } catch (e) {
                fail(e);
                return false;
            }
        },
        mirror(t, key, value) {
            if (synced.has(t.id)) synced.set(t.id, JSON.stringify({ ...JSON.parse(synced.get(t.id)), [key]: value }));
            t[key] = value;
        },
        // P1 (2026-11-19): nội dung page tải khi mở; gọi nhiều lần chỉ một request
        loadPage(p) {
            if (p.loaded) return Promise.resolve(p);
            return (p._loading ??= api('GET', `/pages/${p.id}`).then(({ page }) => (mergePage(p, page), p), (e) => {
                delete p._loading;
                fail(e);
            }));
        },
        // P1: trang việc đã xong kế tiếp (st.doneNext là con trỏ máy chủ gửi; null là hết); all: tải tới hết (Dashboard)
        async loadDone(scope, all = false) {
            if (st.doneLoading) return;
            st.doneLoading = true;
            try {
                do {
                    const q = new URLSearchParams({ before: JSON.stringify(st.doneNext) });
                    if (scope && scope !== 'my') q.set('project', scope);
                    const res = await api('GET', '/tasks/done?' + q);
                    res.tasks.forEach((j) => {
                        extraDone.add(j.id);
                        this.adopt(j);
                        st.recordBaseCount(st.get(j.id));
                    });
                    st.doneNext = res.next;
                } while (all && st.doneNext);
            } catch (e) {
                fail(e);
            } finally {
                st.doneLoading = false;
            }
        },
        // Việc máy chủ vừa tạo hoặc trả lại (khôi phục, Convert to task) vào store như việc đã lưu
        adopt(j) {
            const t = st.get(j.id);
            t ? Object.assign(t, toStore(j)) : st.items.push({ ...toStore(j), comments: [] });
            remember(st.get(j.id));
            st.get(j.id).files.forEach(rememberFile);
        },
        adoptMessage(j) {
            if (!j?.id) return;
            const m = toMessage(j);
            const idx = st.messages.findIndex((x) => x.id === m.id);
            if (idx >= 0) Object.assign(st.messages[idx], m);
            else st.messages.unshift(m);
        },
        isDirty() {
            return queue.size > 0 || pqueue.size > 0 || fqueue.size > 0 || busy.size > 0 || ops > 0 || st.pages.some((p) => p.unsaved);
        },
        // UC15.02: History từ audit_logs, mỗi trường một dòng như store "tasks" đọc
        async history(t) {
            const rows = await api('GET', `/tasks/${t.id}/history`);
            st.history[t.id] = rows.flatMap((r) => {
                const base = { log: r.id, by: label(r.user) || 'System', at: local(r.at), action: r.action };
                if (r.action.startsWith('collaborator_')) return [{ id: 'h' + r.id, ...base, text: collabText(r, ' as a collaborator') }];
                if (!['updated', 'completed', 'reopened'].includes(r.action)) return ['created', 'restored'].includes(r.action) ? [{ id: 'h' + r.id, ...base }] : [];
                if (r.action !== 'updated') return [{ id: 'h' + r.id, ...base }];
                return Object.keys(r.new || r.old || {}).filter((k) => k !== 'status').map((k) => ({
                    id: `h${r.id}:${k}`, ...base, apiKey: k, key: histKey(k), old: histVal(k, r.old?.[k]), new: histVal(k, r.new?.[k]),
                }));
            });
        },
        async restore(t, row) {
            await api('POST', `/audit-logs/${row.log}/restore`, { key: row.apiKey, confirm: true });
            Object.assign(t, toStore(await api('GET', `/tasks/${t.id}`)));
            remember(t);
            await this.history(t);
        },
    };
    // Dòng Activity (UC15.03): verb là câu đứng giữa người làm và tên đối tượng; không có verb thì shared/activity tự đặt câu theo act
    // (việc: created, completed, reopened, restored, updated). Việc sửa nhiều trường tách mỗi trường một dòng như History.
    // Thêm, bỏ collaborator (2026-12-01): tự làm là Join / Leave như Asana
    const collabText = (r, tail) => {
        const id = (r.new || r.old)?.user_id;
        const self = r.user?.id === id;
        return r.action.endsWith('added') ? (self ? 'joined' : `added ${state.people[id] || 'someone'}${tail}`) : (self ? 'left' : `removed ${state.people[id] || 'someone'}${tail}`);
    };
    const STATE = { in_trash: 'trash', permanently_deleted: 'gone', restored: 'restored' };
    const tasksN = (n) => `${n} task${n === 1 ? '' : 's'}`;
    const ROLE = { owner: 'Owner', editor: 'Editor', commenter: 'Commenter', viewer: 'Viewer' };
    function activityRows(r) {
        // act của shared/activity chỉ dành cho việc (updated vẽ dòng cũ → mới); loại khác dùng act riêng để không vẽ nhầm
        const row = { id: 'a' + r.id, by: label(r.user) || 'System', at: local(r.at), act: r.type === 'task' ? r.action : `${r.type}.${r.action}`, kind: r.kind, ref: r.ref,
            name: r.name, type: r.type, obj: r.object_id, state: STATE[r.state] || null };
        const said = (verb, more) => [{ ...row, verb, ...more }];
        const self = r.user && (r.new?.user_id ?? r.old?.user_id) === r.user.id; // thành viên tự vào, tự rời
        switch (`${r.type}.${r.action}`) {
            case 'task.updated':
                return Object.keys(r.new || r.old || {}).filter((k) => k !== 'status').map((k) => ({
                    ...row, id: `a${r.id}:${k}`, key: histKey(k), old: histVal(k, r.old?.[k]), new: histVal(k, r.new?.[k]),
                }));
            case 'task.deleted': return said(r.kind === 'subtask' ? 'deleted the subtask' : 'deleted the task');
            case 'task.dependency_added': return said('linked a blocker to');
            case 'task.dependency_removed': return said('unlinked a blocker from');
            case 'task.collaborator_added': case 'task.collaborator_removed': return said(collabText(r, r.action.endsWith('added') ? ' as a collaborator on' : ' as a collaborator from'));
            case 'task.moved': return []; // chỗ cũ trong danh sách, để Undo chuyển dự án (đã có dòng đổi Project)
            case 'project.created': return said('created the project');
            // UC15.03 4b: act imported để shared/activity hiện Undo import (canUndo); tên tệp đứng sau câu nên câu không lặp lại tên
            case 'project.imported': return said(`imported ${tasksN(r.new?.count)} from`, { act: 'imported', kind: 'import', name: r.new?.file, n: r.new?.count, changed: r.changed, undone: r.undone, batch: r.batch_id });
            case 'project.import_undone': return said(`undid the import of ${tasksN(r.new?.count)} from`, { act: 'undid', kind: 'import', name: r.new?.file, n: r.new?.count });
            case 'project.updated':
                return r.new && 'name' in r.new ? said('renamed the project', { name: '', plain: true, old: r.old.name, new: r.new.name })
                    : r.new && 'archived_at' in r.new ? said(r.new.archived_at ? 'archived the project' : 'unarchived the project')
                    : said(`changed the project ${[['status', 'status'], ['due_date', 'due date'], ['color', 'color']].filter(([k]) => r.new && k in r.new).map(([, v]) => v).join(' and ') || 'settings'}`, { name: '' });
            case 'status_update.created': return said('posted the status update');
            case 'status_update.updated': return said('edited the status update');
            case 'status_update.deleted': return said('deleted the status update');
            case 'status_update.restored': return said('restored the status update');
            case 'project_member.created': return self ? said('joined the project', { name: '' }) : said('added');
            case 'project_member.updated': return said('changed the role of', { act: 'role', old: ROLE[r.old?.role], new: ROLE[r.new?.role] });
            case 'project_member.deleted': return self ? said('left the project', { name: '' }) : said('removed');
            case 'project_invitation.created': return r.name ? said('invited') : said('turned on an invite link', { name: '' });
            case 'project_invitation.deleted': return r.name ? said('revoked the invitation for') : said('turned off an invite link', { name: '' });
            case 'time_entry.updated':
                if (!r.new?.minutes && !r.new?.spent_on) return said('edited logged time on'); // Billing, Description
                return said(r.new?.minutes ? 'changed logged time on' : 'moved logged time on', { plain: true,
                    ...(r.new?.minutes ? { old: st.fmtMins(+r.old.minutes), new: st.fmtMins(+r.new.minutes) } : { old: st.fmtDue(String(r.old.spent_on).slice(0, 10)), new: st.fmtDue(String(r.new.spent_on).slice(0, 10)) }) });
            case 'time_entry.deleted': return said(`deleted ${st.fmtMins(+r.old.minutes)} logged${self ? '' : ` by ${state.people[r.old.user_id] || 'someone'}`} on`);
            case 'time_entry.restored': return said('restored logged time on');
            case 'comment.updated': return said('edited a comment on');
            case 'comment.deleted': return said('deleted a comment on');
            case 'page.created': return said('created the page');
            case 'page.updated': return said('edited the page');
            case 'page.deleted': return said('deleted the page');
            case 'attachment.created': return r.kind === 'attachment' ? said('added') : said(`attached ${r.new?.name || 'a file'} to`);
            case 'attachment.deleted': return r.kind === 'attachment' ? said('removed') : said(`removed ${r.old?.name || 'a file'} from`);
        }
        return r.type === 'task' ? said() : said(`${r.action.replace('_', ' ')} the ${r.type.replace('_', ' ')}`);
    }
    const histKey = (k) => ({ start_date: 'start', due_at: 'due', assignee_id: 'assignee', project_id: 'project', parent_id: 'parent', is_milestone: 'milestone', estimate_minutes: 'estimate' })[k] || k.replace('field_values.', '');
    const histVal = (k, v) => {
        if (v == null) return '';
        if (k === 'due_at') return /:59$/.test(v) ? iso(new Date(v.replace(' ', 'T') + 'Z')) : stamp(new Date(v.replace(' ', 'T') + 'Z')); // giây 59: hạn cả ngày
        if (k === 'start_date') return String(v).slice(0, 10); // nhật ký lưu "2026-11-15 00:00:00" (cast date): lấy ngày, tránh "Nov NaN"
        if (k === 'assignee_id') return state.people[v] || 'Someone';
        if (k === 'project_id') return String(v);
        if (k === 'parent_id') return st.get(v)?.title || 'Another task'; // nhật ký chỉ có id việc cha
        return v;
    };

    registerTasks(Alpine);
    registerEditor(Alpine);
    st = Alpine.store('tasks');
    st.items.forEach(remember);
    st.pages.forEach(rememberPage);
    allFiles().forEach(rememberFile);
    // Liên kết ?task=<id> (từ ô tìm kiếm trên thanh trên): mở sẵn panel chi tiết của việc đó
    const wanted = +new URLSearchParams(location.search).get('task');
    if (wanted) document.addEventListener('alpine:initialized', () => st.items.some((t) => t.id === wanted) && (Alpine.$data(document.body).panel = wanted));
    // Rà soát L3: đóng hoặc rời trang trong lúc chờ gửi thì gửi ngay; keepalive để request không bị hủy theo trang
    addEventListener('pagehide', () => {
        clearTimeout(timer);
        clearTimeout(saveTimer);
        const tabs = pendingTabs;
        pendingTabs = null;
        keepAlive(() => {
            for (const [p, sent] of sending) {
                const patch = pagePatch(JSON.parse(pshape(p)), JSON.parse(sent));
                if (Object.keys(patch).length) saveOnExit(p, patch);
            }
            flush();
            tabs?.();
        });
    });
    // Rà soát P5: mỗi việc, page, tệp một effect chỉ đọc chính nó, nên gõ một ô chỉ tuần tự hóa phần tử đó. Effect ngoài chỉ
    // theo dõi danh sách (thêm, bớt phần tử), không đọc nội dung.
    const watchers = new Map(); // phần tử -> effect
    const later = () => {
        clearTimeout(timer);
        timer = setTimeout(flush, 500);
    };
    const watch = (x, dirty, set) => watchers.has(x) || watchers.set(x, Alpine.effect(() => dirty(x) && (set.add(x), later())));
    Alpine.effect(() => {
        const live = new Set([...st.items, ...st.pages, ...allFiles()]);
        st.items.forEach((t) => watch(t, (t) => synced.get(t.id) !== JSON.stringify(shape(t)), queue));
        st.pages.forEach((p) => watch(p, (p) => psynced.has(p.id) && psynced.get(p.id) !== pshape(p), pqueue));
        allFiles().forEach((a) => watch(a, (a) => asynced.has(a.id) && asynced.get(a.id) !== ashape(a), fqueue));
        for (const [x, e] of watchers) if (!live.has(x)) Alpine.release(e), watchers.delete(x);
    });
    // Đăng ký đồng bộ trực tiếp cho My tasks và trang dự án (trang Schedule/Planner tự đồng bộ cùng lưới lịch)
    document.addEventListener('alpine:initialized', () => {
        if (location.pathname === '/my-tasks' || /^\/projects\/\d+$/.test(location.pathname)) {
            window.kairoSync?.subscribe((changed) => {
                // Chỉ tải lại state việc khi phạm vi việc/dự án/người dùng thay đổi (bỏ qua nếu chỉ inbox đổi)
                if (changed.some((s) => !s.startsWith('inbox:'))) {
                    reload({ background: true }).catch(() => {});
                }
            });
        }
    });
}
