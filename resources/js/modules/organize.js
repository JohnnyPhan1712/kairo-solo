// Module Tổ chức việc (UC11–UC14). Phụ trách: Chiến.
// Trang thật dùng lại store "tasks" và các view của mockup (resources/js/tasks.js, mockup/_task-view, detail-panel).
// Máy chủ gửi window.taskState (MyTasksService) với việc ở dạng TaskService::present; file này đổi việc sang dạng store,
// rồi theo dõi store: việc nào khác bản đã lưu thì gọi đúng route (tạo, sửa, trạng thái, phụ thuộc, việc con) và lấy lại
// bản của máy chủ. Nhờ vậy các ô x-model của mockup không phải sửa. Người được nhận diện bằng nhãn (state.people).
import registerTasks from '../tasks.js';
import { api, iso, stamp } from '../common/utils.js';

const local = (when) => (when ? stamp(new Date(when)) : '');

export default function register(Alpine) {
    const state = window.taskState;
    if (!state?.people) return; // chỉ trang mang dữ liệu việc (My tasks, trang dự án)

    const label = (p) => (p ? state.people[p.id] ?? p.name : '');
    const idOf = Object.fromEntries(Object.entries(state.people).map(([id, name]) => [name, +id]));
    const toStore = (j) => ({
        id: j.id,
        title: j.title,
        description: j.description || '',
        project: j.project ? String(j.project.id) : '',
        calendar: '',
        status: j.status === 'done' ? 'done' : 'todo', // Pending là inbox ở máy chủ, todo + pending ở store
        pending: j.pending,
        assignedBy: j.pending ? j.from || '' : '',
        assignedAt: local(j.assigned_at),
        start: j.start,
        due: j.due,
        assignee: label(j.assignee),
        milestone: j.is_milestone,
        blockedBy: j.blocked_by.map((b) => b.id),
        values: { ...j.field_values },
        subtasks: j.subtasks.map((s) => ({ id: s.id, title: s.title, done: s.status === 'done', due: s.due, assignee: label(s.assignee) })),
        files: [],
        createdBy: label(j.creator),
        createdAt: local(j.created_at),
        updatedAt: local(j.updated_at),
        completedAt: local(j.completed_at),
        pos: j.position ?? 0,
        myPos: j.my_position ?? 0,
    });
    // Bình luận nạp riêng khi mở panel (taskSync.comments), nên toStore không ghi đè t.comments
    state.tasks = state.tasks.map((j) => ({ ...toStore(j), comments: [] }));
    const toComment = (j) => ({
        id: j.id, by: label(j.author), at: local(j.created_at), body: j.body, edited: j.edited,
        mentions: j.mentions.map((id) => state.people[id]).filter(Boolean),
    });
    const commentBody = (c) => ({ body: c.body, mentions: c.mentions.map((n) => idOf[n]).filter(Boolean) });
    // Message của tab Messages (UC19) ở dạng store: { id, project, by, at, title, body, mentions, replies }
    const toMessage = (j) => ({
        id: j.id, project: String(j.project_id), by: label(j.author), at: local(j.created_at), title: j.title, body: j.body,
        mentions: j.mentions.map((id) => state.people[id]).filter(Boolean), replies: j.replies.map(toComment),
    });
    state.messages = state.messages.map(toMessage);

    // Những gì đồng bộ về máy chủ; so chuỗi JSON để biết việc đã đổi
    const shape = (t) => ({
        title: t.title, description: t.description, start: t.start, due: t.due, project: t.project, assignee: t.assignee,
        milestone: t.milestone, status: t.status, pending: !!t.pending, values: t.values, blockedBy: [...t.blockedBy].sort(),
        subtasks: t.subtasks.map(({ id, title, done, due, assignee }) => ({ id, title, done, due, assignee })), pos: t.pos, myPos: t.myPos,
    });
    const synced = new Map();
    const remember = (t) => synced.set(t.id, JSON.stringify(shape(t)));
    const toast = (detail) => window.dispatchEvent(new CustomEvent('app-toast', { detail }));
    const fail = (e) => toast({ kind: 'error', text: e.message });
    let st;

    // Lấy bản của máy chủ; người dùng gõ tiếp trong lúc chờ thì giữ chữ đang gõ (lần sau gửi lại)
    const apply = (t, j, sent) => {
        const fresh = toStore(j);
        if (JSON.stringify(shape(t)) === sent) Object.assign(t, fresh);
        synced.set(t.id, JSON.stringify(shape(fresh)));
    };

    // Các route của việc theo phần đã đổi (TaskService giữ BR03, BR05, BR06, BR08...)
    async function push(t) {
        const sent = JSON.stringify(shape(t));
        const now = JSON.parse(sent);
        const before = synced.has(t.id) ? JSON.parse(synced.get(t.id)) : null;
        const person = (name) => (name ? idOf[name] ?? null : null);
        if (!before) {
            // Việc mới thêm trên trang (store.create đặt id tạm)
            const j = await api('POST', '/tasks', {
                title: now.title.trim() || 'Untitled task', project_id: now.project ? +now.project : null, due: now.due || null,
                is_milestone: now.milestone, field_values: now.values,
            });
            const shell = Alpine.$data(document.body); // panel đang mở theo id tạm thì chuyển sang id thật
            if (shell.panel === t.id) shell.panel = j.id;
            t.id = j.id;
            return apply(t, j, JSON.stringify(shape(t)));
        }

        const patch = {};
        const keys = { title: 'title', description: 'description', start: 'start_date', due: 'due', milestone: 'is_milestone', pos: 'position', myPos: 'my_position' };
        for (const [k, name] of Object.entries(keys)) if (now[k] !== before[k]) patch[name] = now[k] === '' && k !== 'title' && k !== 'description' ? null : now[k];
        if (now.project !== before.project) patch.project_id = now.project ? +now.project : null;
        const responded = before.pending && !now.pending;
        if (now.assignee !== before.assignee && !responded) patch.assignee_id = person(now.assignee);
        const values = {};
        for (const k of new Set([...Object.keys(before.values), ...Object.keys(now.values)]))
            if (JSON.stringify(before.values[k]) !== JSON.stringify(now.values[k])) values[k] = now.values[k] ?? null;
        if (Object.keys(values).length) patch.field_values = values;

        const url = `/tasks/${t.id}`;
        if (responded) await api('PATCH', url + '/status', { action: now.assignee ? 'accept' : 'decline' });
        if (Object.keys(patch).length) await api('PATCH', url, patch);
        if (now.status !== before.status) await api('PATCH', url + '/status', { action: now.status === 'done' ? 'complete' : 'reopen' });
        for (const id of now.blockedBy.filter((x) => !before.blockedBy.includes(x))) await api('POST', url + '/dependencies', { blocked_by_id: id });
        for (const id of before.blockedBy.filter((x) => !now.blockedBy.includes(x))) await api('DELETE', `${url}/dependencies/${id}`);

        // Việc con (UC07): thêm, sửa, hoàn thành, bỏ
        const old = Object.fromEntries(before.subtasks.map((s) => [s.id, s]));
        for (const s of now.subtasks) {
            const o = old[s.id];
            const fields = { title: s.title.trim() || 'Untitled subtask', due: s.due || null, assignee_id: person(s.assignee) };
            const sid = o ? s.id : (await api('POST', '/tasks', { parent_id: t.id, ...fields })).id;
            if (o && (o.title !== s.title || o.due !== s.due || o.assignee !== s.assignee)) await api('PATCH', `/tasks/${sid}`, fields);
            if ((o ? o.done : false) !== s.done) await api('PATCH', `/tasks/${sid}/status`, { action: s.done ? 'complete' : 'reopen' });
        }
        for (const id of Object.keys(old).filter((id) => !now.subtasks.some((s) => String(s.id) === id))) await api('DELETE', `/tasks/${id}`);

        apply(t, await api('GET', url), sent);
    }

    // ---- Section và field (UC13, UC14): store.fields so với bản đã lưu; đổi cả field lẫn việc thì gửi field trước
    const fshape = (f) => JSON.stringify({ name: f.name, options: (f.options || []).map(({ id, name, color }) => ({ id, name, color })) });
    const fsynced = new Map();
    const rememberField = (f) => fsynced.set(f.id, fshape(f));
    const fieldsDirty = () => st.fields.length !== fsynced.size || st.fields.some((f) => fsynced.get(f.id) !== fshape(f));
    // Field mới: id tạm đổi sang id thật, đổi luôn khóa trong giá trị việc và trong cấu hình tab (sửa tại chỗ để
    // My tasks vẫn sửa đúng object cấu hình đã lưu)
    const remap = (from, to) => {
        for (const t of st.items) if (from in t.values) (t.values[to] = t.values[from]), delete t.values[from];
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
    // Sau Undo (hoặc khi máy chủ từ chối): lấy lại field và việc của trang
    async function reload() {
        const s = await api('GET', location.pathname + location.search);
        st.fields.splice(0, st.fields.length, ...s.fields);
        st.fields.forEach(rememberField);
        for (const j of s.tasks) {
            const t = st.get(j.id);
            if (t) Object.assign(t, toStore(j)), remember(t);
        }
    }
    const undoToast = (text, batch) => toast({ text, undo: async () => { await api('POST', `/undo/${batch}`); await reload() }, done: 'Restored' });

    async function pushFields() {
        const here = new Set(st.fields.map((f) => f.id));
        for (const id of [...fsynced.keys()].filter((id) => !here.has(id))) {
            fsynced.delete(id);
            undoToast('Field deleted from every task', (await api('DELETE', `/fields/${id}`)).batch_id); // UC14 1b
        }
        for (const f of st.fields) {
            const body = JSON.parse(fshape(f));
            if (!fsynced.has(f.id)) {
                const j = await api('POST', '/fields', { ...body, type: f.type, project_id: f.scope === 'my' ? null : +f.scope });
                const from = f.id;
                f.id = j.id;
                remap(from, j.id);
                rememberField(f);
            } else if (fsynced.get(f.id) !== fshape(f)) {
                const r = await api('PATCH', `/fields/${f.id}`, f.system ? { options: body.options } : body);
                rememberField(f);
                // UC13 3a: section bị xóa, việc đã về section đầu; option bị bỏ thì giá trị thành trống (BR09, BR10, BR37)
                if (r.batch_id) undoToast(f.system === 'section' ? 'Section deleted. Its tasks moved to the first section' : 'Options removed from tasks', r.batch_id);
            }
        }
    }

    const queue = new Set();
    const busy = new Set();
    let timer;
    let fieldsBusy = false;
    async function flush() {
        if (fieldsDirty() && !fieldsBusy) {
            fieldsBusy = true;
            try {
                await pushFields();
            } catch (e) {
                fail(e);
                await reload().catch(() => {});
            } finally {
                fieldsBusy = false;
            }
        }
        for (const t of [...queue]) {
            if (busy.has(t)) continue; // đang gửi: lần chạy sau lấy tiếp
            queue.delete(t);
            busy.add(t);
            try {
                await push(t);
            } catch (e) {
                fail(e);
                // Máy chủ từ chối: về đúng bản của máy chủ
                if (synced.has(t.id)) await api('GET', `/tasks/${t.id}`).then((j) => Object.assign(t, toStore(j)) && remember(t), () => {});
            } finally {
                busy.delete(t);
            }
        }
        if (queue.size || fieldsDirty()) timer = setTimeout(flush, 300);
    }

    let saveTimer;
    window.taskSync = {
        // UC12: lưu cả danh sách tab (My tasks mỗi khi đổi; dự án khi Save view)
        saveViews(scope, data) {
            clearTimeout(saveTimer);
            saveTimer = setTimeout(() => api('PUT', '/views', {
                scope, def: data.def, tabs: data.tabs.map(({ id, type, name, config }) => ({ id, type, name, config })),
            }).catch(fail), 600);
        },
        // UC09, UC18 3b: xóa trên máy chủ; Undo gọi POST /undo/{batch} rồi trả về chỗ cũ (UC40)
        remove(t, back, url = `/tasks/${t.id}`) {
            const done = api('DELETE', url);
            done.catch((e) => { back(); fail(e) });
            return async () => {
                const { batch_id } = await done;
                await api('POST', `/undo/${batch_id}`);
                back();
            };
        },
        // UC18: chỉ đọc t.id, t.project trước await để x-effect của panel chỉ nạp lại khi đổi việc hoặc đổi dự án
        async comments(t) {
            const id = t.id;
            if (!t.project || !synced.has(id)) return void (t.comments = []); // việc cá nhân: bình luận ẩn (BR15)
            const rows = await api('GET', `/tasks/${id}/comments`).catch(() => []);
            if (t.id === id) t.comments = rows.map(toComment);
        },
        // Bình luận đã hiện ngay; máy chủ từ chối thì gỡ đi
        addComment(list, c, url) {
            api('POST', url, commentBody(c)).then((j) => Object.assign(c, toComment(j)), (e) => {
                list.splice(list.indexOf(c), 1);
                fail(e);
            });
        },
        addMessage(list, m) {
            api('POST', `/projects/${m.project}/messages`, { title: m.title, ...commentBody(m) }).then((j) => Object.assign(m, toMessage(j)), (e) => {
                list.splice(list.indexOf(m), 1);
                fail(e);
            });
        },
        editComment(c) {
            api('PATCH', `/comments/${c.id}`, commentBody(c)).then((j) => Object.assign(c, toComment(j)), fail);
        },
        // UC41: History từ audit_logs, mỗi trường một dòng như store của mockup đọc
        async history(t) {
            const rows = await api('GET', `/tasks/${t.id}/history`);
            st.history[t.id] = rows.flatMap((r) => {
                const base = { log: r.id, by: label(r.user) || 'System', at: local(r.at), action: r.action };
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
    const histKey = (k) => ({ start_date: 'start', due_at: 'due', assignee_id: 'assignee', project_id: 'project', is_milestone: 'milestone' })[k] || k.replace('field_values.', '');
    const histVal = (k, v) => {
        if (v == null) return '';
        if (k === 'due_at') return /:59$/.test(v) ? iso(new Date(v.replace(' ', 'T') + 'Z')) : stamp(new Date(v.replace(' ', 'T') + 'Z')); // giây 59: hạn cả ngày
        if (k === 'assignee_id') return state.people[v] || 'Someone';
        if (k === 'project_id') return String(v);
        return v;
    };

    registerTasks(Alpine);
    st = Alpine.store('tasks');
    st.items.forEach(remember);
    st.fields.forEach(rememberField);
    Alpine.effect(() => {
        for (const t of st.items) if (synced.get(t.id) !== JSON.stringify(shape(t))) queue.add(t);
        if (queue.size || fieldsDirty()) {
            clearTimeout(timer);
            timer = setTimeout(flush, 500);
        }
    });
}
