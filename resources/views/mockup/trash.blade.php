@php
    use App\Support\MockData;
    // Trash (UC40, BR41, FR42): one per person, a sidebar item, GET /trash. It holds what this person deleted, in My
    // tasks or in any project (decision 2026-10-28): a task Lan deleted is in Lan's Trash even when Minh made it, and the
    // project owner gets it back from Activity. Each item comes back with what was deleted along with it (with).
    // A task opens read-only in the side panel.
    $desc = "Run the tests and the linter on every push to main.\n\nUse the free GitHub Actions minutes; cache composer and npm.";
    $wdg = [
        ['id' => 'tr1', 'type' => 'task', 'name' => 'Set up CI for the repo', 'by' => 'Lan Pham', 'at' => '2026-10-19T08:40', 'left' => 30, 'where' => 'In progress', 'with' => '2 subtasks, 3 comments',
         'task' => ['assignee' => 'Huy Le', 'due' => '2026-11-04T17:00', 'description' => $desc, 'subtasks' => ['Add a GitHub Actions workflow', 'Cache composer and npm'],
             'comments' => [['by' => 'Huy Le', 'at' => '2026-10-14T10:12', 'body' => 'I can take this after the ERD is merged.'], ['by' => 'Lan Pham', 'at' => '2026-10-15T09:30', 'body' => 'Do we still need it? The teacher runs the code on his machine.'], ['by' => 'Minh Tran', 'at' => '2026-10-15T21:04', 'body' => 'Keep it small, tests only.']],
             'history' => [['by' => 'Lan Pham', 'at' => '2026-10-19T08:40', 'action' => 'deleted'], ['by' => 'Minh Tran', 'at' => '2026-10-15T19:30', 'action' => 'updated', 'key' => 'due', 'old' => '2026-10-30T17:00', 'new' => '2026-11-04T17:00'], ['by' => 'Huy Le', 'at' => '2026-10-12T14:00', 'action' => 'created']]]],
        // its parent was deleted later, so it cannot come back on its own (UC40 4a)
        ['id' => 'tr2', 'type' => 'subtask', 'name' => 'Write the deploy script', 'by' => 'Huy Le', 'at' => '2026-10-17T16:05', 'left' => 28, 'where' => 'Set up CI for the repo', 'needs' => 'tr1'],
        ['id' => 'tr3', 'type' => 'task', 'name' => 'Draft user flows v1', 'by' => 'Minh Tran', 'at' => '2026-10-18T22:15', 'left' => 29, 'where' => 'Backlog', 'with' => '',
         'task' => ['assignee' => 'Minh Tran', 'due' => '', 'description' => 'Replaced by the flows in chapter 2.', 'subtasks' => [], 'comments' => [],
             'history' => [['by' => 'Minh Tran', 'at' => '2026-10-18T22:15', 'action' => 'deleted'], ['by' => 'Minh Tran', 'at' => '2026-10-01T09:00', 'action' => 'created']]]],
        ['id' => 'tr4', 'type' => 'page', 'name' => 'Meeting notes, week 6', 'by' => 'Huy Le', 'at' => '2026-10-11T18:30', 'left' => 22, 'where' => 'Documents', 'with' => '2 files'],
        ['id' => 'tr5', 'type' => 'comment', 'name' => 'Can we move the demo to Friday?', 'by' => 'Minh Tran', 'at' => '2026-10-06T11:02', 'left' => 17, 'where' => 'Prepare demo slides'],
        ['id' => 'tr6', 'type' => 'message', 'name' => 'Sprint 1 retro', 'by' => 'Lan Pham', 'at' => '2026-09-24T20:45', 'left' => 5, 'where' => 'Messages', 'with' => '4 replies'],
        ['id' => 'tr7', 'type' => 'file', 'name' => 'erd-old.png', 'by' => 'Minh Tran', 'at' => '2026-09-21T15:20', 'left' => 2, 'where' => 'Design database schema'],
        ['id' => 'tr8', 'type' => 'link', 'name' => 'Figma: first wireframes', 'by' => 'Huy Le', 'at' => '2026-09-20T10:10', 'left' => 1, 'where' => 'Design the UI'],
    ];
    $mine = [
        ['id' => 'tr11', 'type' => 'task', 'name' => 'Buy printer ink', 'by' => 'Minh Tran', 'at' => '2026-10-18T19:02', 'left' => 29, 'where' => 'Recently assigned', 'with' => '',
         'task' => ['assignee' => 'Minh Tran', 'due' => '2026-10-17T12:00', 'description' => '', 'subtasks' => [], 'comments' => [],
             'history' => [['by' => 'Minh Tran', 'at' => '2026-10-18T19:02', 'action' => 'deleted'], ['by' => 'Minh Tran', 'at' => '2026-10-12T08:00', 'action' => 'created']]]],
        ['id' => 'tr12', 'type' => 'project', 'name' => 'Old practice project', 'by' => 'Minh Tran', 'at' => '2026-10-12T09:30', 'left' => 23, 'where' => '', 'with' => '6 tasks, 2 messages'],
        ['id' => 'tr13', 'type' => 'source', 'name' => 'Gym timetable (.ics)', 'by' => 'Minh Tran', 'at' => '2026-10-03T07:45', 'left' => 14, 'where' => '', 'with' => ''],
        ['id' => 'tr14', 'type' => 'page', 'name' => 'Reading list', 'by' => 'Minh Tran', 'at' => '2026-09-23T22:10', 'left' => 4, 'where' => 'My documents', 'with' => '1 file'],
    ];
    $me = MockData::user()['name'];
    $names = collect(MockData::projects())->pluck('name', 'code')->all();
    // Everything here was deleted by the signed-in user; place is the project code, '' for My tasks.
    $items = collect($wdg)->map(fn ($i) => ['place' => 'WDG'] + $i)
        ->merge($mine)->map(fn ($i) => array_merge(['place' => '', 'noEdit' => false], $i, ['by' => $me]))
        // UC40 3a: deleted while an editor; now a viewer there, so it cannot come back from here
        // BR41: an Inbox item that was not a task, deleted without asking (Undo was in the toast)
        ->push(['id' => 'tr22', 'type' => 'inbox', 'name' => 'Fwd: Room change for the Thursday lab', 'place' => 'inbox', 'by' => $me, 'at' => '2026-10-16T08:12', 'left' => 27, 'where' => 'Inbox', 'with' => '', 'noEdit' => false])
        ->push(['id' => 'tr21', 'type' => 'page', 'name' => 'Lab 3 notes', 'place' => 'NET', 'by' => $me, 'at' => '2026-10-02T16:20', 'left' => 13, 'where' => 'Documents', 'with' => '', 'noEdit' => true])
        ->sortByDesc('at')->values()->all();
    $types = ['task' => ['Task', 'square-check'], 'subtask' => ['Subtask', 'corner-down-right'], 'page' => ['Page', 'file-text'], 'comment' => ['Comment', 'message-square'],
        'message' => ['Message', 'message-square'], 'file' => ['File', 'paperclip'], 'link' => ['Link', 'link'], 'project' => ['Project', 'folder-kanban'], 'source' => ['Calendar', 'calendar'], 'inbox' => ['Inbox item', 'inbox']];
    $wherePrefix = ['task' => 'in', 'subtask' => 'of', 'page' => 'in', 'comment' => 'on', 'message' => 'in', 'file' => 'on', 'link' => 'on', 'project' => 'in', 'source' => 'in', 'inbox' => 'in'];
@endphp
<x-shell title="Trash" active="trash">
<div class="flex h-full flex-col" x-data="{ items: @js($items), q: '', place: 'all', state: 'loading', refused: null, timer: null, names: @js($names),
        load() {
            this.state = 'loading'; clearTimeout(this.timer);
            const mode = this.$store.mockup.load;
            if (mode !== 'slow') this.timer = setTimeout(() => this.state = mode === 'fail' ? 'error' : 'ready', 450);
        },
        get shown() {
            const q = this.q.trim().toLowerCase();
            return this.$store.mockup.load === 'empty' ? [] : this.items.filter((i) => (!q || i.name.toLowerCase().includes(q)) && (this.place === 'all' || i.place === this.place));
        },
        // UC40 3a: no longer an editor in that project, so Restore is off and says why
        can(i) { return !i.noEdit },
        placeName(i) { return i.type === 'project' ? 'Projects' : i.place === 'inbox' ? 'Inbox' : i.place ? this.names[i.place] : 'My tasks' },
        parent(i) { return i.needs && this.items.find((x) => x.id === i.needs) },
        restore(i) {
            if (this.parent(i)) return this.refused = i.id;
            this.items = this.items.filter((x) => x !== i);
            this.refused = null;
            if (this.panel === i.id) this.panel = null;
            this.$dispatch('app-toast', '“' + i.name + '” restored' + (i.type === 'task' ? ' to ' + i.where : ''));
        } }"
     x-init="load(); items.filter((i) => i.task).forEach((i) => $store.tasks.history[i.id] = i.task.history.map((r, n) => ({ id: i.id + 'h' + n, ...r })))"
     @mockup-reload.window="load()">

    <div class="flex items-end justify-between gap-4 px-6 pb-4 pt-5">
        <div class="min-w-0">
            <h1 class="text-xl font-semibold tracking-tight">Trash</h1>
            <p class="mt-1 text-[13px] text-fg-3">What you deleted, in My tasks and in your projects. It stays here 30 days, then it is deleted for good. Something a teammate deleted is in their Trash; the project owner can also restore it from Activity.</p>
        </div>
        <label class="sr-only" for="trash-place">Where</label>
        <select id="trash-place" x-model="place" class="input w-56 shrink-0">
            <option value="all">Everywhere</option><option value="inbox">Inbox</option><option value="">My tasks</option>
            @foreach ($names as $c => $n)<option value="{{ $c }}">{{ $n }}</option>@endforeach
        </select>
        <label class="relative shrink-0">
            <x-icon name="search" :size="15" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-fg-3" />
            <input type="search" class="input w-64 pl-8" placeholder="Search by name" aria-label="Search Trash by name" x-model="q">
        </label>
    </div>

    <div class="min-h-0 flex-1 overflow-auto px-6 pb-8">

        <div x-show="state === 'loading'" class="flex flex-col gap-5 pt-2" aria-busy="true" aria-label="Loading Trash">
            @foreach ([46, 30, 58, 38, 50] as $w)
                <div class="flex items-center gap-3"><div class="skeleton size-4"></div><div class="flex flex-1 flex-col gap-2"><div class="skeleton h-3" style="width: {{ $w }}%"></div><div class="skeleton h-3 w-1/5"></div></div><div class="skeleton h-3 w-24"></div><div class="skeleton h-7 w-20"></div></div>
            @endforeach
        </div>

        <div x-show="state === 'error'" x-cloak role="alert" class="flex max-w-xl items-start gap-3 rounded-lg border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3.5">
            <x-icon name="triangle-alert" :size="16" class="mt-0.5 text-warn" />
            <div class="text-[13px]"><p class="font-semibold">Trash could not be loaded</p><p class="mt-0.5 text-fg-2">Check your connection. Nothing in it was deleted for good.</p>
                <x-btn size="sm" icon="refresh-cw" class="mt-2.5" @click="load()">Try again</x-btn></div>
        </div>

        <div x-show="state === 'ready'" x-cloak x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0">
            <p x-show="!shown.length && !q && place === 'all'" class="py-10 text-center text-[13px] text-fg-3">Trash is empty. What you delete in the next 30 days can be restored from here.</p>
            <p x-show="!shown.length && (q || place !== 'all')" class="py-10 text-center text-[13px] text-fg-3">Nothing in Trash matches. <button type="button" class="underline underline-offset-2 hover:text-fg-2" @click="q = ''; place = 'all'">Show everything</button></p>

            <table x-show="shown.length" class="tbl">
                <thead><tr><th>Name</th><th class="w-52">Where</th><th class="w-32">Deleted</th><th class="w-32">Deleted for good</th><th class="w-24"><span class="sr-only">Actions</span></th></tr></thead>
                <template x-for="i in shown" :key="i.id">
                    <tbody>
                        <tr class="row-hover" :class="panel === i.id && 'bg-hover'">
                            <td>
                                <div class="flex items-start gap-2.5">
                                    @foreach ($types as $type => [$label, $icon])
                                        <template x-if="i.type === '{{ $type }}'"><x-icon :name="$icon" :size="15" class="mt-0.5 shrink-0 text-fg-3" /></template>
                                    @endforeach
                                    <div class="min-w-0">
                                        <template x-if="i.task"><button type="button" class="text-left font-medium hover:underline underline-offset-2" @click="panel = i.id" x-text="i.name" :aria-label="'Open ' + i.name + ', read only'"></button></template>
                                        <template x-if="!i.task"><span class="font-medium" x-text="i.name"></span></template>
                                        <p class="text-[12px] text-fg-3">
                                            <span x-text="@js(collect($types)->map(fn ($t) => $t[0]))[i.type] + (@js($wherePrefix)[i.type] === 'in' ? (i.where ? ' · ' + i.where : '') : ' ' + @js($wherePrefix)[i.type] + ' “' + i.where + '”')"></span><span x-show="i.with" x-text="' · with ' + i.with"></span>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td><span class="flex items-center gap-2 text-fg-2"><span x-show="i.place && i.place !== 'inbox'" class="badge num" x-text="i.place"></span><x-icon name="list-checks" :size="15" class="text-fg-3" x-show="!i.place" /><x-icon name="inbox" :size="15" class="text-fg-3" x-show="i.place === 'inbox'" /><span class="truncate" x-text="placeName(i)"></span></span></td>
                            <td class="num text-fg-2"><time :datetime="i.at" x-text="$store.tasks.fmtWhen(new Date(i.at))"></time></td>
                            <td class="num" :class="i.left <= 3 ? 'text-warn' : 'text-fg-2'" x-text="i.left === 1 ? 'Tomorrow' : 'In ' + i.left + ' days'"></td>
                            <td class="text-right">
                                <x-btn size="sm" icon="rotate-ccw" x-bind:disabled="!can(i)" @click="restore(i)" x-bind:aria-label="'Restore ' + i.name" x-bind:title="can(i) ? null : 'You are a viewer in ' + placeName(i) + ' now. Ask its owner to restore it from Activity.'">Restore</x-btn>
                            </td>
                        </tr>
                        {{-- UC40 4a: it belonged to something that is still in Trash --}}
                        <tr x-show="refused === i.id" x-cloak>
                            <td colspan="5" class="!pt-0">
                                <div role="alert" x-transition:enter="transition duration-150" x-transition:enter-start="opacity-0 -translate-y-1" class="flex items-start gap-2 rounded-md border border-line-strong bg-raised p-3 text-[13px]">
                                    <x-icon name="circle-minus" :size="15" class="mt-0.5 shrink-0 text-fg-3" />
                                    <p class="min-w-0 flex-1 text-fg-2"><span class="font-semibold text-fg">This subtask can't be restored on its own.</span> Its task “<span x-text="(parent(i) || {}).name"></span>” is in Trash too. Restore the task first, then this subtask.</p>
                                    <button type="button" class="btn btn-quiet btn-icon btn-sm -my-1 shrink-0" @click="refused = null" aria-label="Dismiss"><x-icon name="x" :size="14" /></button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </template>
            </table>
        </div>
    </div>

    {{-- A task in Trash, read only: the band says who deleted it and when it goes for good; History reads but restores nothing. --}}
    <aside x-cloak x-show="items.some((i) => i.id === panel)" class="panel-slide fixed bottom-0 right-0 top-12 z-30 flex w-[440px] max-w-full min-h-0 flex-col border-l border-line bg-panel shadow-[-18px_0_40px_-20px_oklch(0_0_0/0.75)]" aria-label="Deleted task, read only">
        <template x-for="i in items.filter((i) => i.task)" :key="i.id">
            <section x-show="panel === i.id" x-data="{ t: { id: i.id, title: i.name, project: i.place, values: {}, deleted: true, ...i.task } }" class="flex h-full min-h-0 flex-col">
                <div class="flex h-12 shrink-0 items-center gap-2 border-b border-line px-5">
                    <span class="text-[13px] font-semibold text-fg-2">Deleted task</span>
                    <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="panel = null" aria-label="Close" title="Close"><x-icon name="x" :size="16" /></button>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
                    <div class="flex items-center gap-3 rounded-lg border border-line-strong bg-raised px-3.5 py-2.5 text-[13px]">
                        <x-icon name="trash-2" :size="15" class="shrink-0 text-fg-3" />
                        <p class="min-w-0 flex-1 text-fg-2">Deleted by <span class="font-semibold text-fg">you</span> · <span :class="i.left <= 3 && 'text-warn'" x-text="i.left === 1 ? 'deleted for good tomorrow' : i.left + ' days left'"></span></p>
                        <x-btn variant="primary" size="sm" icon="rotate-ccw" x-show="can(i)" @click="restore(i)">Restore</x-btn>
                    </div>

                    <h2 class="mt-4 text-lg font-semibold tracking-tight" x-text="i.name"></h2>
                    <dl class="mt-3 grid grid-cols-[7rem_1fr] gap-y-2 text-[13px]">
                        <dt class="text-fg-3">Assignee</dt><dd class="flex items-center gap-2"><x-avatar-js expr="t.assignee" :size="20" /><span x-text="t.assignee"></span></dd>
                        <dt class="text-fg-3">Due date</dt><dd class="num" x-text="$store.tasks.histValue('due', t.due)"></dd>
                        <dt class="text-fg-3">Section</dt><dd x-text="i.where"></dd>
                        <dt class="text-fg-3">Where</dt><dd x-text="placeName(i)"></dd>
                    </dl>
                    <p x-show="t.description" class="mt-4 whitespace-pre-wrap text-[13px] text-fg-2" x-text="t.description"></p>
                    <template x-if="t.subtasks.length">
                        <div class="mt-4">
                            <p class="text-[12px] font-semibold text-fg-3">Subtasks · come back with it</p>
                            <ul class="mt-1.5 flex flex-col gap-1 text-[13px] text-fg-2"><template x-for="s in t.subtasks" :key="s"><li class="flex items-center gap-2"><x-icon name="circle" :size="14" class="text-fg-3" /><span x-text="s"></span></li></template></ul>
                        </div>
                    </template>

                    <div class="-mx-5 mt-5 border-t border-line px-5" x-data="{ tab: 'history', flip() { if (t.project) { this.tab = this.tab === 'comments' ? 'history' : 'comments'; this.$nextTick(() => this.$root.querySelector('[role=tab][aria-selected=true]').focus()) } } }">
                        <div role="tablist" aria-label="Comments and history" class="mb-4 flex gap-1 border-b border-line" @keydown.right.prevent="flip()" @keydown.left.prevent="flip()">
                            @foreach (['comments' => 'Comments', 'history' => 'History'] as $key => $label)
                                <button type="button" role="tab" :id="'tab-{{ $key }}-' + t.id" :aria-controls="'pane-{{ $key }}-' + t.id" :aria-selected="tab === '{{ $key }}'" :tabindex="tab === '{{ $key }}' ? 0 : -1" @click="tab = '{{ $key }}'"
                                        @if ($key === 'comments') x-show="t.project" @endif
                                        class="-mb-px flex h-10 items-center gap-1.5 border-b-2 border-transparent px-2.5 text-[13px] font-semibold text-fg-3 transition-colors duration-150 hover:text-fg-2 aria-selected:border-accent aria-selected:text-fg">
                                    {{ $label }}@if ($key === 'comments')<span class="font-normal text-fg-3 num" x-show="t.comments.length" x-text="t.comments.length"></span>@endif
                                </button>
                            @endforeach
                        </div>
                        <div role="tabpanel" :id="'pane-comments-' + t.id" :aria-labelledby="'tab-comments-' + t.id" x-show="tab === 'comments'" x-cloak x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0">
                            <p x-show="!t.comments.length" class="text-[13px] text-fg-3">No comments.</p>
                            <ul class="flex flex-col gap-3">
                                <template x-for="c in t.comments" :key="c.at">
                                    <li class="flex gap-2.5"><x-avatar-js expr="c.by" :size="26" class="mt-0.5" />
                                        <div class="min-w-0 flex-1"><p class="flex h-6 items-center gap-2 text-[12px] text-fg-3"><span class="text-[13px] font-semibold text-fg" x-text="c.by"></span><span class="num" x-text="$store.tasks.fmtWhen(new Date(c.at))"></span></p>
                                            <p class="whitespace-pre-wrap break-words text-[13px] text-fg-2" x-text="c.body"></p></div></li>
                                </template>
                            </ul>
                        </div>
                        <div role="tabpanel" :id="'pane-history-' + t.id" :aria-labelledby="'tab-history-' + t.id" x-show="tab === 'history'" x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0">
                            <x-history-list />
                        </div>
                    </div>
                </div>
            </section>
        </template>
    </aside>

    {{-- Mockup only, not part of the design: make it slow, fail or empty. --}}
    <script>
        document.addEventListener('alpine:init', () => Alpine.store('mockup', { role: 'owner', load: 'ok' }));
    </script>
    <div class="fixed bottom-5 left-5 z-[55] flex items-center gap-2 rounded-lg border border-dashed border-line-strong bg-raised/95 px-3 py-2 text-[12px] text-fg-3" aria-label="Mockup controls">
        <span class="font-semibold uppercase tracking-wide">Mockup</span>
        <label class="flex items-center gap-1.5">Load
            <select class="input h-7 w-32 py-0 text-[12px]" @change="$store.mockup.load = $event.target.value; $dispatch('mockup-reload')">
                <option value="ok">Loads</option><option value="slow">Keeps loading</option><option value="fail">Fails</option><option value="empty">Empty</option>
            </select>
        </label>
    </div>
</div>
</x-shell>
