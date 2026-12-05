{{-- Trash (UC15.04, BR15.07, FR42). Chép từ mockup/trash; dữ liệu AuditService::trash, logic trashPage ở modules/history.js.
     Mục người dùng đã xóa ở My tasks và mọi dự án; mục người khác xóa thì Chủ dự án khôi phục từ Activity. Việc mở panel
     chỉ đọc: History chỉ xem (t.deleted nên không có Restore this value). --}}
@php
    $types = ['task' => ['Task', 'square-check'], 'subtask' => ['Subtask', 'corner-down-right'], 'page' => ['Page', 'file-text'], 'comment' => ['Comment', 'message-square'],
        'message' => ['Message', 'message-square'], 'status_update' => ['Status update', 'info'], 'file' => ['File', 'paperclip'], 'link' => ['Link', 'link'], 'project' => ['Project', 'folder-kanban'], 'calendar_source' => ['Calendar', 'calendar']];
    $wherePrefix = ['task' => 'in', 'subtask' => 'of', 'page' => 'in', 'comment' => 'on', 'message' => 'in', 'status_update' => 'in', 'file' => 'on', 'link' => 'on', 'project' => 'in', 'calendar_source' => 'in'];
@endphp
<x-app-shell title="Trash" active="trash">
    <script>window.taskState = @js($state);</script>
<div class="flex h-full flex-col" x-data="trashPage(@js($items))">

    {{-- Bố cục như Inbox: tiêu đề, đường kẻ hết bề ngang, thanh công cụ, đường kẻ, rồi bảng. --}}
    <x-page-head title="Trash" sub="What you deleted, in My tasks and in your projects. It stays here 30 days, then it is deleted for good. Something a teammate deleted is in their Trash; the project owner can also restore it from Activity." class="border-b border-line" />
    <div class="flex items-center gap-2 border-b border-line px-6 py-2 max-md:flex-wrap max-md:px-4" role="toolbar" aria-label="Find and filter Trash">
        <label class="relative max-md:w-full">
            <x-icon name="search" :size="15" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-fg-3" />
            <input type="search" class="input w-64 pl-8 max-md:w-full" placeholder="Search by name" aria-label="Search Trash by name" x-model="q">
        </label>
        <label class="sr-only" for="trash-place">Where</label>
        <select id="trash-place" x-model="place" class="input w-56 max-md:w-full">
            <option value="all">Everywhere</option>
            <template x-for="[k, n] in places" :key="k"><option :value="k" x-text="n"></option></template>
        </select>
    </div>

    <div class="min-h-0 flex-1 overflow-auto px-6 pb-8">
        <p x-show="!shown.length && !q && place === 'all'" class="py-10 text-center text-[13px] text-fg-3">Trash is empty. What you delete in the next 30 days can be restored from here.</p>
        <p x-show="!shown.length && (q || place !== 'all')" x-cloak class="py-10 text-center text-[13px] text-fg-3">Nothing in Trash matches. <button type="button" class="underline underline-offset-2 hover:text-fg-2" @click="q = ''; place = 'all'">Show everything</button></p>

        <div class="max-lg:overflow-x-auto"><table x-show="shown.length" class="tbl">
            <thead><tr><th>Name</th><th class="w-52">Where</th><th class="w-32">Deleted</th><th class="w-32">Deleted for good</th><th class="w-24"><span class="sr-only">Actions</span></th></tr></thead>
            <template x-for="i in shown" :key="i.key">
                <tbody>
                    <tr class="row-hover" :class="panel === i.key && 'bg-hover'">
                        <td>
                            <div class="flex items-start gap-2.5">
                                @foreach ($types as $type => [$label, $icon])
                                    <template x-if="i.kind === '{{ $type }}'"><x-icon :name="$icon" :size="15" class="mt-0.5 shrink-0 text-fg-3" /></template>
                                @endforeach
                                <div class="min-w-0">
                                    <template x-if="i.task"><button type="button" class="text-left font-medium hover:underline underline-offset-2" @click="panel = i.key" x-text="i.name" :aria-label="'Open ' + i.name + ', read only'"></button></template>
                                    <template x-if="!i.task"><span class="font-medium" x-text="i.name"></span></template>
                                    <p class="text-[12px] text-fg-3">
                                        <span x-text="@js(collect($types)->map(fn ($t) => $t[0]))[i.kind] + (@js($wherePrefix)[i.kind] === 'in' ? (i.where ? ' · ' + i.where : '') : ' ' + @js($wherePrefix)[i.kind] + ' “' + i.where + '”')"></span><span x-show="i.with" x-text="' · with ' + i.with"></span>
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td><span class="flex items-center gap-2 text-fg-2"><x-icon name="list-checks" :size="15" class="text-fg-3" x-show="!i.placeKey" /><x-icon name="folder-kanban" :size="15" class="text-fg-3" x-show="i.project_id" /><span class="truncate" x-text="placeName(i)"></span></span></td>
                        <td class="num text-fg-2"><time :datetime="i.at" x-text="$store.tasks.fmtWhen(new Date(i.at))"></time></td>
                        <td class="num" :class="i.left <= 3 ? 'text-warn' : 'text-fg-2'" x-text="i.left <= 1 ? 'Tomorrow' : 'In ' + i.left + ' days'"></td>
                        <td class="text-right">
                            <x-btn size="sm" icon="rotate-ccw" x-bind:disabled="!i.can_restore" @click="restore(i)" x-bind:aria-label="'Restore ' + i.name">Restore</x-btn>
                        </td>
                    </tr>
                    {{-- UC15.04 3a: lý do không khôi phục được (hết quyền Biên tập, dự án lưu trữ) --}}
                    <tr x-show="!i.can_restore && i.reason">
                        <td colspan="5" class="!pt-0 text-[12px] text-fg-3" x-text="i.reason"></td>
                    </tr>
                </tbody>
            </template>
        </table></div>
    </div>

    {{-- A task in Trash, read only: the band says who deleted it and when it goes for good; History reads but restores nothing. --}}
    <aside x-cloak x-show="items.some((i) => i.key === panel)" class="panel-slide fixed bottom-0 right-0 top-12 z-30 flex w-[440px] max-w-full min-h-0 flex-col border-l border-line bg-panel shadow-[-18px_0_40px_-20px_var(--shade)]" aria-label="Deleted task, read only">
        <template x-for="i in items.filter((i) => i.task)" :key="i.key">
            <section x-show="panel === i.key" x-data="{ t: { id: i.id, title: i.name, project: i.project_id ? String(i.project_id) : '', values: {}, deleted: true, ...i.task } }" class="flex h-full min-h-0 flex-col">
                <div class="flex h-12 shrink-0 items-center gap-2 border-b border-line px-5">
                    <span class="text-[13px] font-semibold text-fg-2">Deleted task</span>
                    <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="panel = null" aria-label="Close" title="Close"><x-icon name="x" :size="16" /></button>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
                    <div class="flex items-center gap-3 rounded-lg border border-line-strong bg-raised px-3.5 py-2.5 text-[13px]">
                        <x-icon name="trash-2" :size="15" class="shrink-0 text-fg-3" />
                        <p class="min-w-0 flex-1 text-fg-2">Deleted by <span class="font-semibold text-fg">you</span> · <span :class="i.left <= 3 && 'text-warn'" x-text="i.left <= 1 ? 'deleted for good tomorrow' : i.left + ' days left'"></span></p>
                        <x-btn variant="primary" size="sm" icon="rotate-ccw" x-show="i.can_restore" @click="restore(i)">Restore</x-btn>
                    </div>

                    <h2 class="mt-4 text-lg font-semibold tracking-tight" x-text="i.name"></h2>
                    <dl class="mt-3 grid grid-cols-[7rem_1fr] gap-y-2 text-[13px]">
                        <dt class="text-fg-3">Assignee</dt><dd class="flex items-center gap-2"><template x-if="t.assignee"><x-avatar-js expr="t.assignee" :size="20" /></template><span x-text="t.assignee || 'Unassigned'"></span></dd>
                        <dt class="text-fg-3">Due date</dt><dd class="num" x-text="$store.tasks.histValue('due', t.due)"></dd>
                        <dt class="text-fg-3">Section</dt><dd x-text="i.where || '—'"></dd>
                        <dt class="text-fg-3">Where</dt><dd x-text="placeName(i)"></dd>
                    </dl>
                    <p x-show="t.description" class="mt-4 whitespace-pre-wrap text-[13px] text-fg-2" x-text="t.description"></p>
                    <template x-if="t.subtasks.length">
                        <div class="mt-4">
                            <p class="text-[12px] font-semibold text-fg-3">Subtasks · come back with it</p>
                            <ul class="mt-1.5 flex flex-col gap-1 text-[13px] text-fg-2"><template x-for="(s, n) in t.subtasks" :key="n"><li class="flex items-center gap-2"><x-icon name="circle" :size="14" class="text-fg-3" /><span x-text="s"></span></li></template></ul>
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
                                <template x-for="(c, n) in t.comments" :key="n">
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
</div>
</x-app-shell>
