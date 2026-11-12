{{-- ACTIVITY (UC39, FR41): a panel on the right opened from the project header (not a tab, decision 2026-10-28): the
     project's audit_logs, newest first, grouped by day, as GET /projects/{project}/activity returns them. Only the person
     filter, not saved. A row names what it touched: a live task opens in the details panel, a page in Documents, a message
     in Messages; one deleted for good keeps the title it had (old_values) but opens nothing (BR39). Something in a
     teammate's Trash: the owner restores it here (BR41). An import can be undone by whoever imported it or the owner
     (BR18). Sits inside taskView. --}}
@php
    $rows = [
        ['id' => 'a1', 'by' => 'Lan Pham', 'at' => '2026-10-19T09:02', 'act' => 'updated', 'kind' => 'task', 'ref' => 1, 'name' => 'Write chapter 2 draft', 'key' => 'f-sprint', 'old' => 's1', 'new' => 's2'],
        ['id' => 'a2', 'by' => 'Lan Pham', 'at' => '2026-10-19T08:40', 'act' => 'deleted', 'kind' => 'task', 'name' => 'Set up CI for the repo', 'state' => 'trash'],
        ['id' => 'a3', 'by' => 'Minh Tran', 'at' => '2026-10-19T08:15', 'act' => 'updated', 'kind' => 'task', 'ref' => 1, 'name' => 'Write chapter 2 draft', 'key' => 'title', 'old' => 'Chapter 2 draft', 'new' => 'Write chapter 2 draft'],
        ['id' => 'a4', 'by' => 'Minh Tran', 'at' => '2026-10-18T21:10', 'act' => 'imported', 'kind' => 'import', 'name' => 'sprint-3-tasks.csv', 'n' => 24, 'changed' => 3],
        ['id' => 'a5', 'by' => 'Lan Pham', 'at' => '2026-10-18T20:30', 'act' => 'created', 'kind' => 'task', 'ref' => 30, 'name' => 'Seed the demo data'],
        ['id' => 'a6', 'by' => 'Huy Le', 'at' => '2026-10-18T20:30', 'act' => 'updated', 'kind' => 'task', 'ref' => 1, 'name' => 'Write chapter 2 draft', 'key' => 'description'],
        ['id' => 'a7', 'by' => 'Huy Le', 'at' => '2026-10-17T16:05', 'act' => 'deleted', 'kind' => 'subtask', 'name' => 'Write the deploy script', 'state' => 'trash'],
        ['id' => 'a8', 'by' => 'Huy Le', 'at' => '2026-10-16T21:05', 'act' => 'completed', 'kind' => 'task', 'ref' => 26, 'name' => 'Build the register page'],
        ['id' => 'a9', 'by' => 'Huy Le', 'at' => '2026-10-16T10:00', 'act' => 'edited', 'kind' => 'page', 'ref' => 4, 'name' => 'Sprint 2 planning, Oct 14'],
        ['id' => 'a10', 'by' => 'Minh Tran', 'at' => '2026-10-15T19:00', 'act' => 'role', 'kind' => 'member', 'name' => 'An Vo', 'old' => 'Editor', 'new' => 'Viewer'],
        ['id' => 'a11', 'by' => 'Minh Tran', 'at' => '2026-10-15T08:30', 'act' => 'updated', 'kind' => 'task', 'ref' => 1, 'name' => 'Write chapter 2 draft', 'key' => 'due', 'old' => '2026-10-20T17:00', 'new' => '2026-10-24T17:00'],
        ['id' => 'a12', 'by' => 'Minh Tran', 'at' => '2026-10-14T16:00', 'act' => 'sent', 'kind' => 'message', 'name' => 'Sprint 2 kickoff'],
        ['id' => 'a13', 'by' => 'Huy Le', 'at' => '2026-10-13T11:20', 'act' => 'attached', 'kind' => 'task', 'ref' => 23, 'name' => 'Sketch the main screens', 'file' => 'wireframes-v2.pdf'],
        ['id' => 'a14', 'by' => 'Minh Tran', 'at' => '2026-10-13T09:10', 'act' => 'removed', 'kind' => 'member', 'name' => 'Bao Nguyen'],
        ['id' => 'a15', 'by' => 'An Vo', 'at' => '2026-10-01T09:40', 'act' => 'joined', 'kind' => 'member', 'name' => 'An Vo'],
        ['id' => 'a16', 'by' => 'Minh Tran', 'at' => '2026-09-30T22:05', 'act' => 'invited', 'kind' => 'member', 'name' => 'an.vo@example.edu', 'new' => 'Editor'],
        // deleted more than 30 days ago: the row keeps the title from old_values, the task itself is gone (BR39)
        ['id' => 'a17', 'by' => 'Lan Pham', 'at' => '2026-09-12T15:30', 'act' => 'deleted', 'kind' => 'task', 'name' => 'Old survey draft', 'state' => 'gone'],
        ['id' => 'a18', 'by' => 'Minh Tran', 'at' => '2026-09-02T08:00', 'act' => 'created', 'kind' => 'project', 'name' => 'Web Dev Group Project'],
    ];
@endphp
<template x-if="act">
    <aside id="project-activity" aria-label="Project activity" @keydown.escape.window="act = false" x-transition:enter.duration.150ms
           class="panel-slide fixed top-12 right-0 bottom-0 z-30 flex w-[440px] max-w-full min-h-0 flex-col border-l border-line bg-panel shadow-[-18px_0_40px_-20px_oklch(0_0_0/0.75)]"
           x-data="{ rows: window.taskSync ? [] : @js($rows), more: null, who: actWho, shown: 10, state: 'loading', mock: 'ok', ask: null, timer: null,
            load() {
                this.state = 'loading'; clearTimeout(this.timer);
                // The real app: GET /projects/{project}/activity, filtered by the person on the server, 50 rows a page
                if (window.taskSync) return window.taskSync.activity(this.code, this.who).then((p) => { this.rows = p.rows; this.more = p.next; this.shown = 1e9; this.state = 'ready' }, () => this.state = 'error');
                if (this.mock !== 'slow') this.timer = setTimeout(() => this.state = this.mock === 'fail' ? 'error' : 'ready', 450);
            },
            get people() { return [...new Set([...this.rows.map((r) => r.by), ...this.st.members(this.code), ...((this.st.project(this.code) || {}).former || [])])].sort() },
            get filtered() {
                if (this.mock === 'empty') return [];
                return this.rows.filter((r) => !this.who || r.by === this.who);
            },
            get days() {
                const out = [];
                this.filtered.slice(0, this.shown).forEach((r) => {
                    const d = r.at.slice(0, 10), last = out[out.length - 1];
                    last && last.d === d ? last.rows.push(r) : out.push({ d, rows: [r] });
                });
                return out;
            },
            get filtering() { return !!this.who },
            clear() { this.who = '' },
            dayLabel(d) {
                const s = this.st, days = Math.round((new Date(s.now.getFullYear(), s.now.getMonth(), s.now.getDate()) - new Date(d + 'T00:00')) / 864e5);
                return days === 0 ? 'Today' : days === 1 ? 'Yesterday' : new Date(d + 'T00:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
            },
            // What the row's name opens, if anything (UC39 step 4, 4a, 4c).
            canOpen(r) {
                if (r.state || !['task', 'subtask', 'page', 'message'].includes(r.kind)) return false;
                if (!window.taskSync) return true;
                return r.kind === 'page' ? this.st.pages.some((p) => p.id === r.ref) : r.kind === 'message' ? this.st.messages.some((m) => m.id === r.ref) : !!this.st.get(r.ref);
            },
            older() {
                if (!this.more) return this.shown += 10;
                window.taskSync.activity(this.code, this.who, this.more).then((p) => { this.rows.push(...p.rows); this.more = p.next }, (e) => this.$dispatch('app-toast', { kind: 'error', text: e.message }));
            },
            open(r) {
                this.act = false;
                if (r.kind === 'task' || r.kind === 'subtask') return (this.panel = r.ref);
                if (r.kind === 'page') return this.openPage(this.st.pages.find((p) => p.id === r.ref));
                if (r.kind === 'message') {
                    const m = this.views.find((v) => v.type === 'messages');
                    if (m) this.openView(m.id);
                }
            },
            // The way out when a teammate deleted something by mistake: it sits in their Trash, the owner restores it here.
            canRestore(r) { return r.state === 'trash' && (this.st.project(this.code) || {}).role === 'owner' },
            restore(r) {
                if (window.taskSync) return window.taskSync.restoreItem(r, this.code).then(() => { this.$dispatch('app-toast', '“' + r.name + '” restored to the project'); this.load() }, (e) => this.$dispatch('app-toast', { kind: 'error', text: e.message }));
                r.state = 'restored';
                this.rows.unshift({ id: 'a' + Date.now(), by: this.st.me, at: new Date(this.st.now - this.st.now.getTimezoneOffset() * 6e4).toISOString().slice(0, 16), act: 'restored', kind: r.kind, name: r.name, fresh: true });
                this.$dispatch('app-toast', '“' + r.name + '” restored to the project. It left ' + r.by + '’s Trash');
            },
            canUndo(r) {
                const role = (this.st.project(this.code) || {}).role;
                return r.act === 'imported' && !r.undone && role !== 'viewer' && (r.by === this.st.me || role === 'owner');
            },
            undoImport(r) {
                if (window.taskSync) return window.taskSync.undoBatch(r.batch).then(() => { this.ask = null; this.$dispatch('app-toast', 'The imported tasks moved to Trash'); this.load() }, (e) => this.$dispatch('app-toast', { kind: 'error', text: e.message }));
                const row = { id: 'a' + Date.now(), by: this.st.me, at: new Date(this.st.now - this.st.now.getTimezoneOffset() * 6e4).toISOString().slice(0, 16), act: 'undid', kind: 'import', name: r.name, n: r.n, fresh: true };
                r.undone = true; this.ask = null;
                this.rows.unshift(row);
                this.$dispatch('app-toast', { text: r.n + ' imported tasks moved to Trash', done: 'Import is back', undo: () => { r.undone = false; this.rows = this.rows.filter((x) => x.id !== row.id) } });
            } }"
         x-init="load(); actWho = ''; $watch('who', () => window.taskSync && load()); $watch('actWho', (v) => { if (v) { who = v; actWho = ''; } })">
        <div class="flex h-12 shrink-0 items-center gap-2 border-b border-line px-5">
            <h2 class="text-[15px] font-semibold">Activity</h2>
            <label class="sr-only" for="act-who">Person</label>
            <select id="act-who" class="input ml-auto h-8 w-40" x-model="who"><option value="">Everyone</option><template x-for="p in people" :key="p"><option :value="p" x-text="p === st.me ? p + ' (you)' : p"></option></template></select>
            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="act = false" aria-label="Close activity"><x-icon name="x" :size="16" /></button>
        </div>
        <div class="flex min-h-0 flex-1 flex-col overflow-y-auto px-5 pb-24 pt-1">

            <div x-show="state === 'loading'" class="mt-6 flex flex-col gap-4" aria-busy="true" aria-label="Loading activity">
                <div class="skeleton h-3 w-24"></div>
                @foreach ([58, 44, 66, 38, 52] as $w)
                    <div class="flex gap-2.5"><div class="skeleton size-[26px] rounded-full"></div><div class="flex flex-1 flex-col gap-2 pt-1"><div class="skeleton h-3" style="width: {{ $w }}%"></div><div class="skeleton h-3 w-1/4"></div></div></div>
                @endforeach
            </div>

            <div x-show="state === 'error'" x-cloak role="alert" class="mt-6 flex items-start gap-3 rounded-lg border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3.5">
                <x-icon name="triangle-alert" :size="16" class="mt-0.5 text-warn" />
                <div class="text-[13px]"><p class="font-semibold">The activity could not be loaded</p><p class="mt-0.5 text-fg-2">Check your connection. The project itself is up to date.</p>
                    <x-btn size="sm" icon="refresh-cw" class="mt-2.5" @click="load()">Try again</x-btn></div>
            </div>

            <div x-show="state === 'ready'" x-cloak x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0">
                <p x-show="!filtered.length && !filtering" class="py-12 text-center text-[13px] text-fg-3">Nothing has happened in this project yet. Changes to tasks, members and documents show up here.</p>
                <p x-show="!filtered.length && filtering" class="py-12 text-center text-[13px] text-fg-3"><span x-text="who"></span> has made no changes here. <button type="button" class="text-accent-text hover:underline" @click="clear()">Show everyone</button></p>

                <template x-for="g in days" :key="g.d">
                    <section class="mt-6" :aria-label="dayLabel(g.d)">
                        <h3 class="sticky top-0 z-[1] -mx-2 mb-2 bg-panel/95 px-2 py-1 text-[12px] font-semibold text-fg-3" x-text="dayLabel(g.d)"></h3>
                        <ol class="flex flex-col">
                            <template x-for="r in g.rows" :key="r.id">
                                <li class="flex gap-2.5 rounded-md px-2 py-2 -mx-2 row-hover" :class="r.fresh && 'hist-new'">
                                    <x-avatar-js expr="r.by" :size="26" />
                                    <div class="min-w-0 flex-1 text-[13px]">
                                        <p class="flex min-h-[26px] items-baseline gap-1.5 pt-[3px]">
                                            <span class="min-w-0">
                                                <span class="font-semibold" x-text="r.by === st.me ? 'You' : r.by"></span>
                                                <span class="text-fg-2" x-text="r.verb ?? { created: r.kind === 'project' ? 'created the project' : 'created', completed: 'completed', reopened: 'reopened', updated: 'changed ' + st.histLabel(r.key) + ' on',
                                                    deleted: 'deleted ' + (r.kind === 'subtask' ? 'the subtask' : 'the task'), restored: 'restored', edited: 'edited the page', sent: 'sent the message', attached: 'attached ' + r.file + ' to',
                                                    invited: 'invited ' + r.name + ' as ' + r.new, joined: 'joined the project with the invite link', role: 'changed the role of ' + r.name, removed: 'removed ' + r.name + ' from the project',
                                                    imported: 'imported ' + r.n + ' tasks from ' + r.name, undid: 'undid the import of ' + r.n + ' tasks from ' + r.name }[r.act]"></span>
                                                <template x-if="canOpen(r)">
                                                    <button type="button" class="font-medium text-fg hover:underline underline-offset-2" @click="open(r)" x-text="r.name" :aria-label="'Open ' + r.name + (r.state === 'trash' ? ' in Trash' : '')"></button>
                                                </template>
                                                <template x-if="!canOpen(r)"><span class="font-medium text-fg-2" x-text="r.name"></span></template>
                                                <span x-show="r.state === 'trash'" class="badge ml-1 align-middle" :title="'In ' + r.by + '’s Trash for 30 days'">In Trash</span>
                                                <span x-show="r.state === 'restored'" class="badge badge-ok ml-1 align-middle">Restored</span>
                                                <span x-show="r.state === 'gone'" class="badge ml-1 align-middle" title="Deleted for good after 30 days in Trash">Permanently deleted</span>
                                                <span x-show="r.undone" class="badge ml-1 align-middle">Undone</span>
                                            </span>
                                            <time class="ml-auto shrink-0 pl-3 text-[12px] text-fg-3 num" :datetime="r.at" x-text="r.at.slice(11, 16)"></time>
                                        </p>
                                        {{-- old → new for one field, or a role --}}
                                        <template x-if="(r.act === 'updated' && r.key !== 'description') || r.act === 'role' || r.plain">
                                            <p class="mt-1 flex flex-wrap items-center gap-1.5">
                                                <span class="text-fg-3" x-text="r.act === 'role' || r.plain ? r.old : st.histValue(r.key, r.old)"></span><x-icon name="arrow-right" :size="13" class="text-fg-3" />
                                                <span x-text="r.act === 'role' || r.plain ? r.new : st.histValue(r.key, r.new)"></span>
                                            </p>
                                        </template>
                                        <p x-show="r.act === 'updated' && r.key === 'description'" class="mt-1 text-fg-3">The earlier text is in the task's History.</p>

                                        {{-- BR41: the owner gets back what a teammate deleted; others see who has it in their Trash --}}
                                        <x-btn size="sm" icon="rotate-ccw" class="mt-2" x-show="canRestore(r)" @click="restore(r)">Restore</x-btn>
                                        <p x-show="r.state === 'trash' && !canRestore(r)" class="mt-1 text-[12px] text-fg-3" x-text="'In ' + (r.by === st.me ? 'your' : r.by + '’s') + ' Trash. ' + (r.by === st.me ? 'Restore it from Trash in the sidebar.' : 'Ask them or the project owner to restore it.')"></p>
                                        {{-- BR18: undo a whole import --}}
                                        <x-btn size="sm" icon="undo-2" class="mt-2" x-show="canUndo(r) && ask !== r.id" @click="ask = r.id">Undo import</x-btn>
                                        <div x-show="ask === r.id" x-cloak x-transition:enter="transition duration-150" x-transition:enter-start="opacity-0 -translate-y-1" role="group" aria-label="Confirm undoing the import" @keydown.escape.stop="ask = null"
                                             class="mt-2 flex items-start gap-2 rounded-md border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3">
                                            <x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" />
                                            <div class="min-w-0">
                                                <p class="text-fg-2">This moves the <span x-text="r.n"></span> imported tasks to Trash. <span x-show="r.changed"><span class="font-semibold text-fg" x-text="r.changed + ' of them ' + (r.changed === 1 ? 'was' : 'were') + ' changed after the import'"></span>; those changes go to Trash with them.</span></p>
                                                <div class="mt-2.5 flex gap-2"><x-btn variant="primary" size="sm" @click="undoImport(r)">Undo import anyway</x-btn><x-btn size="sm" @click="ask = null">Cancel</x-btn></div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            </template>
                        </ol>
                    </section>
                </template>

                <div x-show="filtered.length" class="mt-4 flex items-center justify-between text-[12px] text-fg-3">
                    <span x-text="'Showing ' + Math.min(shown, filtered.length) + (more ? '' : ' of ' + filtered.length) + ' changes'"></span>
                    <x-btn size="sm" x-show="shown < filtered.length || more" @click="older()">Show older changes</x-btn>
                </div>
            </div>
        </div>

        {{-- Mockup only, not part of the design: look at it as an editor or a viewer, make it slow, fail or empty. --}}
        <div x-show="!window.taskSync" class="fixed bottom-5 left-5 z-[55] flex items-center gap-2 rounded-lg border border-dashed border-line-strong bg-raised/95 px-3 py-2 text-[12px] text-fg-3" aria-label="Mockup controls">
            <span class="font-semibold uppercase tracking-wide">Mockup</span>
            <label class="flex items-center gap-1.5">Role
                <select class="input h-7 w-24 py-0 text-[12px]" @change="st.project(code).role = $event.target.value">
                    <option value="owner">Owner</option><option value="editor">Editor</option><option value="viewer">Viewer</option>
                </select>
            </label>
            <label class="flex items-center gap-1.5">Load
                <select class="input h-7 w-32 py-0 text-[12px]" @change="mock = $event.target.value; load()">
                    <option value="ok">Loads</option><option value="slow">Keeps loading</option><option value="fail">Fails</option><option value="empty">Empty</option>
                </select>
            </label>
        </div>
    </aside>
</template>
