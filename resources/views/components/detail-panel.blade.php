{{-- Task details (right side panel). A section for the open task of the tasks store, so what you edit here is the same data
     the lists and boards show. A task is only to do or done (Mark complete); everything else is a field. --}}
@php
    $row = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
@endphp
{{-- Width: drag the left edge (440px to half the window, kept in this browser); ⤢ makes it full screen in two columns.
     Both only change classes on the same elements, so text being typed (title, description, a comment) stays. --}}
<aside x-cloak x-show="panel && $store.tasks.items.some((t) => t.id === panel)" x-data="panelSize" :style="style" @resize.window="panel && (vw = innerWidth)" x-effect="panel === null && (full = false)" @panel-full.window="full = true"
       class="panel-slide max-w-full border-l border-line bg-panel flex flex-col min-h-0"
       :class="full ? 'fixed inset-0 z-40 ' + (layout === 'narrow' ? '!bg-bg px-4 pt-3 ' : '') + 'shadow-[-18px_0_40px_-20px_var(--shade)]' : $store.tasks.splitPanel ? 'relative shrink-0 h-full z-20' : 'fixed right-0 bottom-0 top-12 z-30 shadow-[-18px_0_40px_-20px_var(--shade)]'" aria-label="Task details">
    <div x-show="!full" role="separator" aria-orientation="vertical" aria-label="Resize task details" tabindex="0" :aria-valuenow="w" aria-valuemin="440"
         class="absolute inset-y-0 -left-[3px] z-10 w-1.5 cursor-col-resize hover:bg-accent/40 focus-visible:bg-accent/60 focus-visible:outline-none"
         @pointerdown="grab($event)" @keydown.left.prevent="nudge(40)" @keydown.right.prevent="nudge(-40)" title="Drag to resize"></div>
    {{-- Chỉ dựng section của việc đang mở: dựng sẵn mỗi việc một bản (kèm editor) làm tab ngốn hàng GB RAM --}}
    <template x-for="t in $store.tasks.items.filter((x) => x.id === panel)" :key="t.id">
        <section x-show="panel === t.id" class="flex flex-col min-h-0 h-full" :class="full && layout === 'narrow' && 'mx-auto w-full max-w-[52rem] rounded-t-lg border border-b-0 border-line bg-panel'" :data-route="$store.tasks.route(t.project)"
                 x-data="{ newest: false, sub: '', dep: '', dq: '', fold: {}, tab: t.project ? 'comments' : 'history',
                     flip() { if (t.project) { this.tab = this.tab === 'comments' ? 'history' : 'comments'; this.$nextTick(() => this.$root.querySelector('[role=tab][aria-selected=true]').focus()) } } }"
                 x-effect="!t.project && (tab = 'history')">
            <div class="flex items-center gap-2 h-12 px-5 border-b border-line shrink-0">
                <button type="button" data-sc="done" class="btn" :disabled="!$store.tasks.canRestore(t)" :class="t.status === 'done' && 'btn-done'" :aria-pressed="t.status === 'done'" @click="$store.tasks.toggleDone(t)">
                    <x-icon name="check" :size="15" /><span x-text="t.status === 'done' ? 'Completed' : 'Mark complete'"></span>
                </button>
                <span class="ml-auto"></span>
                {{-- 2026-12-01, như Asana: collaborator (BR02.05) là chồng avatar ở thanh đầu; bấm mở hộp Members: ô chọn thành viên dự án
                     dạng chip, ✕ bỏ người, Join / Leave task. Commenter trở lên thêm, bỏ người khác; ai xem được việc cũng tự Join, Leave --}}
                <template x-if="t.project && !t.deleted">
                    <x-popover align="right" panel-class="w-80 p-3" :stay="true">
                        <x-slot:trigger>
                            <button type="button" class="flex h-8 items-center rounded-md px-1.5 hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" :aria-label="'Collaborators: ' + (t.collaborators.join(', ') || 'none')" title="Collaborators">
                                <span class="flex pl-1.5"><template x-for="n in t.collaborators.slice(0, 3)" :key="n"><x-avatar-js expr="n" :size="22" class="-ml-1.5 ring-2 ring-panel" /></template></span>
                                <span x-show="t.collaborators.length > 3" class="ml-1 text-[12px] text-fg-3" x-text="'+' + (t.collaborators.length - 3)"></span>
                                <span class="ml-1 grid size-[22px] place-items-center rounded-full border border-dashed border-line-strong text-fg-3"><x-icon name="plus" :size="12" /></span>
                            </button>
                        </x-slot:trigger>
                        <div x-data="{ q: '', get mine() { return t.collaborators.includes($store.tasks.me) }, get can() { return $store.tasks.canComment(t.project) },
                                get left() { return $store.tasks.members(t.project).filter((n) => !t.collaborators.includes(n) && n.toLowerCase().includes(this.q.trim().toLowerCase())) },
                                add(n) { t.collaborators.push(n); this.q = ''; this.$refs.who.focus() } }">
                            <div class="mb-2 flex items-center justify-between">
                                <h3 class="text-[14px] font-semibold">Members</h3>
                                <button type="button" class="btn btn-quiet btn-sm" @click="mine ? t.collaborators.splice(t.collaborators.indexOf($store.tasks.me), 1) : t.collaborators.push($store.tasks.me)">
                                    <x-icon name="bell" :size="14" /><span x-text="mine ? 'Leave task' : 'Join task'"></span></button>
                            </div>
                            <div class="flex flex-wrap items-center gap-1 rounded-md border border-line p-1 focus-within:border-accent" @click="can && $refs.who.focus()">
                                <template x-for="n in t.collaborators" :key="n">
                                    <span class="flex items-center gap-1 rounded-full bg-hover py-0.5 pl-0.5 pr-1 text-[12px]"><x-avatar-js expr="n" :size="18" /><span x-text="n"></span>
                                        <button type="button" x-show="can || n === $store.tasks.me" class="grid size-4 place-items-center rounded-full text-fg-3 hover:text-fg" @click.stop="t.collaborators.splice(t.collaborators.indexOf(n), 1)" :aria-label="'Remove ' + n"><x-icon name="x" :size="11" /></button></span>
                                </template>
                                <input x-show="can" x-ref="who" x-model="q" class="min-w-24 flex-1 border-0 bg-transparent px-1 py-0.5 text-[13px] focus:outline-none focus:ring-0" placeholder="Add a project member" aria-label="Add a collaborator"
                                       @keydown.enter.prevent="left[0] && add(left[0])" @keydown.backspace="!q && can && t.collaborators.pop()">
                            </div>
                            <ul x-show="can && q.trim()" class="mt-1 max-h-48 overflow-auto" role="listbox" aria-label="Project members">
                                <template x-for="n in left" :key="n">
                                    <li><button type="button" role="option" class="{{ $row }}" @click="add(n)"><x-avatar-js expr="n" :size="20" /><span x-text="n"></span></button></li>
                                </template>
                                <li x-show="!left.length" class="px-2 py-1.5 text-[13px] text-fg-3">No project member matches.</li>
                            </ul>
                        </div>
                    </x-popover>
                </template>
                {{-- Như Asana: ai xem được việc là nút ở thanh đầu (thay dòng "Visible to…"), Copy link ngay cạnh --}}
                <x-popover align="right" panel-class="w-64 p-3">
                    <x-slot:trigger>
                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" :aria-label="t.project ? 'Who can see this task: project members' : 'Who can see this task: only you'" :title="t.project ? 'Visible to project members' : 'Only you can see this task'">
                            <span x-show="t.project"><x-icon name="users" :size="15" /></span><span x-show="!t.project"><x-icon name="lock" :size="15" /></span>
                        </button>
                    </x-slot:trigger>
                    <p class="text-[13px] text-fg-2" x-text="t.parent ? 'Visible to people who can see its parent task.' : t.project ? 'Visible to the members of ' + $store.tasks.pname(t.project) + '.' : 'Only you can see this task.'"></p>
                </x-popover>
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="navigator.clipboard.writeText(location.origin + location.pathname + '?task=' + t.id).then(() => $dispatch('app-toast', 'Task link copied'), () => $dispatch('app-toast', 'Could not copy the link'))" aria-label="Copy task link" title="Copy task link"><x-icon name="link" :size="15" /></button>
                {{-- Like Asana's "Convert to": any task, a personal one too, can be a milestone (D9) --}}
                <x-popover align="right" panel-class="w-56 p-1">
                    <x-slot:trigger>
                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More task actions" title="More task actions"><x-icon name="ellipsis" :size="16" /></button>
                    </x-slot:trigger>
                    <ul role="menu" aria-label="Task actions">
                        {{-- 2026-11-19, như Asana: Convert to › Task / Milestone / Subtask (mở hộp chọn việc cha); Remove as subtask --}}
                        <li x-show="$store.tasks.canDoc(t.project)" class="relative" x-data="{ conv: false }" @mouseenter="conv = true" @mouseleave="conv = false" @keydown.escape.stop="conv = false">
                            <button type="button" role="menuitem" class="{{ $row }}" aria-haspopup="menu" :aria-expanded="conv" @click="conv = !conv" @keydown.left.prevent="conv = true; $nextTick(() => $el.nextElementSibling.querySelector('button').focus())">
                                <x-icon name="replace" :size="15" class="text-fg-3" /><span>Convert to</span><x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button>
                            <ul x-show="conv" x-cloak x-fit-sub role="menu" aria-label="Convert to" class="absolute right-full top-0 mr-1 w-44 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]">
                                <li><button type="button" role="menuitemradio" :aria-checked="!t.milestone && !t.parent" class="{{ $row }}" @click="close(); t.parent ? $store.tasks.setParent(t, null) : t.milestone && ($store.tasks.setMilestone(t, false), $dispatch('app-toast', '“' + t.title + '” is a task again'))">
                                    <span class="w-[15px] text-accent"><x-icon name="check" :size="15" x-show="!t.milestone && !t.parent" /></span><x-icon name="circle-check" :size="15" class="text-fg-3" />Task</button></li>
                                <li><button type="button" role="menuitemradio" :aria-checked="t.milestone" class="{{ $row }}" @click="close(); t.milestone || ($store.tasks.setMilestone(t, true), $dispatch('app-toast', '“' + t.title + '” is now a milestone'))">
                                    <span class="w-[15px] text-accent"><x-icon name="check" :size="15" x-show="t.milestone" /></span><x-icon name="diamond" :size="15" class="text-fg-3" />Milestone</button></li>
                                <li class="my-1 border-t border-line" role="separator"></li>
                                <li x-show="$store.tasks.canDoc(t.project)"><button type="button" role="menuitemradio" :aria-checked="!!t.parent" class="{{ $row }}" @click="close(); $dispatch('parent-picker', t)">
                                    <span class="w-[15px] text-accent"><x-icon name="check" :size="15" x-show="t.parent" /></span><x-icon name="list-tree" :size="15" class="text-fg-3" />Subtask</button></li>
                            </ul>
                        </li>
                        <li x-show="t.parent && $store.tasks.canDoc(t.project)"><button type="button" role="menuitem" class="{{ $row }}" @click="close(); $store.tasks.setParent(t, null)">
                            <x-icon name="list-x" :size="15" class="text-fg-3" /><span>Remove as subtask</span></button></li>
                        {{-- Đợt 24, như Asana: lối tắt tới Add subtask, Attach files; Copy task link; Print --}}
                        <li x-show="!t.parent && $store.tasks.canDoc(t.project)"><button type="button" role="menuitem" class="{{ $row }}" @click="close(); $nextTick(() => { const i = document.getElementById('sub-' + t.id); i.scrollIntoView({ block: 'center' }); i.focus() })">
                            <x-icon name="list-tree" :size="15" class="text-fg-3" /><span>Add subtask</span></button></li>
                        <li x-show="$store.tasks.canDoc(t.project)"><button type="button" role="menuitem" class="{{ $row }}" @click="close(); $refs.upload.click()"><x-icon name="paperclip" :size="15" class="text-fg-3" /><span>Attach files</span></button></li>
                        <li><button type="button" role="menuitem" class="{{ $row }}" @click="close(); navigator.clipboard.writeText(location.origin + location.pathname + '?task=' + t.id).then(() => $dispatch('app-toast', 'Task link copied'), () => $dispatch('app-toast', 'Could not copy the link'))"><x-icon name="link" :size="15" class="text-fg-3" /><span>Copy task link</span></button></li>
                        <li><button type="button" role="menuitem" class="{{ $row }}" @click="close(); $store.tasks.printTask(t)"><x-icon name="printer" :size="15" class="text-fg-3" /><span>Print</span></button></li>
                        <li x-show="$store.tasks.canDoc(t.project)" class="my-1 border-t border-line" role="separator"></li>
                        <li x-show="!t.parent && $store.tasks.canDoc(t.project)"><button type="button" role="menuitem" class="{{ $row }}" @click="close(); Promise.resolve($store.tasks.duplicate(t)).then((c) => c && (panel = c.id))">
                            <x-icon name="copy" :size="15" class="text-fg-3" /><span>Duplicate task</span></button></li>
                        <li x-show="$store.tasks.canDoc(t.project)" class="my-1 border-t border-line"></li>
                        {{-- Goes to Trash; the toast has Undo (UC15.01), so no confirm step. Chủ dự án và Biên tập xóa được (chốt 2026-11-24) --}}
                        <li x-show="$store.tasks.canDoc(t.project)"><button type="button" role="menuitem" data-sc="delete" class="{{ $row }} text-danger" @click="close(); $dispatch('app-toast', { text: '“' + t.title + '” deleted', undo: $store.tasks.remove(t), done: '“' + t.title + '” restored' }); panel = null; full = false">
                            <x-icon name="trash-2" :size="15" />Delete task</button></li>
                    </ul>
                </x-popover>
                {{-- Như menu view của Asana khi full màn: Wide (hai cột), Narrow (một cột giữa), Description (chỉ tên và mô tả) --}}
                <x-popover x-show="full" x-cloak align="right" panel-class="w-48 p-1">
                    <x-slot:trigger>
                        <button type="button" class="btn btn-quiet btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><span x-text="{ wide: 'Wide view', narrow: 'Narrow view', desc: 'Description view' }[layout]"></span><x-icon name="chevron-down" :size="14" /></button>
                    </x-slot:trigger>
                    <ul role="menu" aria-label="Layout">
                        @foreach (['wide' => 'Wide view', 'narrow' => 'Narrow view', 'desc' => 'Description view'] as $key => $label)
                            <li><button type="button" role="menuitemradio" :aria-checked="layout === '{{ $key }}'" class="{{ $row }}" @click="setLayout('{{ $key }}'); close()">
                                <span class="w-[15px] text-accent"><x-icon name="check" :size="15" x-show="layout === '{{ $key }}'" /></span>{{ $label }}</button></li>
                        @endforeach
                    </ul>
                </x-popover>
                <button type="button" data-sc="full" class="btn btn-quiet btn-icon btn-sm" @click="full = !full" :aria-pressed="full" :aria-label="full ? 'Exit full screen' : 'Full screen'" :title="full ? 'Exit full screen' : 'Full screen'">
                    <span x-show="!full"><x-icon name="maximize-2" :size="15" /></span><span x-show="full" x-cloak><x-icon name="minimize-2" :size="15" /></span>
                </button>
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="panel = null; full = false" aria-label="Close details"><x-icon name="x" :size="16" /></button>
            </div>
            {{-- 2026-11-19, như Asana: Convert to › Subtask mở thanh tìm việc cha ngay dưới thanh đầu (Alpine.data('parentPicker'),
                 tasks/widgets.js). Khác Asana: không liệt kê việc con (một cấp, BR02.09); cha ở dự án khác thì hỏi một dòng trong thanh,
                 vì việc Kairo chỉ ở một dự án nên chuyển sang dự án của cha là mất phụ thuộc với việc ở dự án cũ (BR02.11, BR04.04) --}}
            <div x-data="parentPicker" x-on:parent-picker.window="!Array.isArray($event.detail) && panel === $event.detail?.id && open($event.detail)" x-show="t" x-cloak class="relative shrink-0 border-b border-line px-5 pb-3 pt-2" @keydown.escape.stop="close()">
                <template x-if="t">
                    <div>
                        <div class="flex h-7 items-center">
                            <p class="text-[13px] text-fg-2" x-text="ask ? 'Move this task to another project?' : 'Make this task a subtask of another task.'"></p>
                            <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="t = null" aria-label="Cancel converting to a subtask"><x-icon name="x" :size="15" /></button>
                        </div>
                        <div x-show="!ask" class="relative mt-1.5">
                            <input x-ref="q" x-model="q" @input.debounce.250ms="search()" @keydown.down.prevent="hi = Math.min(hi + 1, list.length - 1)" @keydown.up.prevent="hi = Math.max(hi - 1, 0)" @keydown.enter.prevent="list[hi] && pick(list[hi])"
                                   class="input" placeholder="Find a task" aria-label="Find the parent task" autocomplete="off" role="combobox" :aria-controls="'parent-list-' + t.id" :aria-expanded="list.length > 0">
                            <ul :id="'parent-list-' + t.id" role="listbox" aria-label="Tasks" class="absolute left-0 top-full z-30 mt-1 max-h-64 w-full max-w-[440px] overflow-y-auto rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]">
                                <template x-for="(x, i) in list" :key="x.id">
                                    <li><button type="button" role="option" :aria-selected="i === hi" class="flex h-9 w-full items-center gap-2.5 rounded-md px-2 text-left text-[13px] hover:bg-hover" :class="i === hi && 'bg-hover'" @mouseenter="hi = i" @click="pick(x)">
                                        <x-icon-js expr="x.milestone ? 'diamond' : 'circle-check'" :size="15" class="text-fg-3" /><span class="min-w-0 truncate" x-text="x.title"></span>
                                        <span class="shrink-0 text-[12px] text-fg-3" x-text="x.place"></span>
                                    </button></li>
                                </template>
                                <li x-show="!list.length" class="px-2 py-1.5 text-[13px] text-fg-3" x-text="q.trim().length < 2 ? 'Type at least 2 letters to search all your tasks.' : 'No task matches. A subtask cannot be a parent.'"></li>
                            </ul>
                        </div>
                        <template x-if="ask">
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-2">
                                <p class="min-w-0 flex-1 text-[13px] text-fg-2">It goes to <span class="font-semibold text-fg" x-text="ask.place === 'My tasks' ? 'Only me' : ask.place"></span> with <span class="font-semibold text-fg" x-text="'“' + ask.title + '”'"></span>.
                                    <span x-show="t.project">Its fields and dependencies from <span x-text="$store.tasks.pname(t.project)"></span> are removed.</span></p>
                                <div class="flex shrink-0 gap-2"><x-btn size="sm" @click="ask = null; $nextTick(() => $refs.q.focus())">Back</x-btn><x-btn size="sm" variant="primary" @click="pick(ask)">Move and convert</x-btn></div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            {{-- Narrow: one column that scrolls, the comment box stuck under it. Full screen: the task on the left (2/3),
                 Comments and History on the right (1/3) with the box at its bottom. The wrapper turns `contents` in full
                 screen so its two parts become cells of the grid. --}}
            <div class="grid min-h-0 flex-1 grid-rows-[minmax(0,1fr)_auto]" :class="wide && 'grid-cols-[minmax(0,2fr)_minmax(0,1fr)]'">
            <div :class="wide ? 'contents' : 'min-h-0 overflow-y-auto overflow-x-hidden'">
            <div class="px-5 py-4 flex flex-col gap-5" :class="wide && 'row-span-2 min-h-0 overflow-y-auto overflow-x-hidden'">
                {{-- Personal part: title, assignee with my section, due date, my personal fields --}}
                <div>
                    {{-- A subtask (round 5): back to its parent, like Asana's breadcrumb --}}
                    <button type="button" x-show="t.parent" x-cloak class="mb-2 flex max-w-full items-center gap-1 rounded text-[13px] text-fg-2 hover:text-fg hover:underline underline-offset-2"
                            @click="panel = t.parent.id" :title="t.parent && 'Open ' + t.parent.title"><x-icon name="chevron-left" :size="14" class="shrink-0" /><span class="truncate" x-text="t.parent?.title"></span></button>
                    <p x-show="t.milestone" class="mb-1 flex items-center gap-1.5 text-[13px] text-fg-3"><x-icon name="diamond" :size="14" />Milestone</p>
                    {{-- A long title (even one long word) wraps and the box grows; Enter leaves it, pasted line breaks become spaces --}}
                    <textarea rows="1" class="block w-full resize-none overflow-hidden bg-transparent text-lg font-semibold tracking-tight border-0 p-0 [overflow-wrap:anywhere] [field-sizing:content] min-h-[1lh] focus:ring-0 focus:outline-none" x-model="t.title" :readonly="!$store.tasks.canRestore(t)"
                              @input="/[\r\n]/.test($el.value) && (t.title = $el.value.replace(/\s*[\r\n]+\s*/g, ' '))" @keydown.enter.prevent="$el.blur()"
                              x-effect="t.title; w; full; panel === t.id && $nextTick(() => { $el.style.height = 'auto'; $el.style.height = $el.scrollHeight + 'px' })"
                              :aria-label="t.milestone ? 'Milestone title' : 'Task title'"></textarea>
                </div>

                <dl x-show="!descOnly" class="grid grid-cols-[6.5rem_minmax(0,1fr)] gap-y-2.5 items-center text-[13px]">
                    <dt class="text-fg-3 text-[12px]">Assignee</dt>
                    <dd class="flex items-center gap-2 min-w-0">
                        <template x-if="t.project">
                            <x-popover class="min-w-0" panel-class="w-60 p-1">
                                <x-slot:trigger>
                                    <button type="button" data-sc="assign" :disabled="!$store.tasks.canRestore(t)" class="flex h-8 items-center gap-2 rounded-md px-1.5 enabled:hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Assignee">
                                        <x-avatar-js expr="t.assignee" :size="20" x-show="t.assignee" />
                                        <span x-text="t.assignee || 'Unassigned'" :class="!t.assignee && 'text-fg-3'"></span>
                                        <span x-show="window.avAway?.(t.assignee)" x-cloak class="flex items-center gap-1 text-fg-3"><x-icon name="bell-off" :size="13" />(away)</span>
                                    </button>
                                </x-slot:trigger>
                                <ul role="listbox" aria-label="Assignee">
                                    <template x-for="n in $store.tasks.assignable(t.project)" :key="n">
                                        <li><button type="button" role="option" :aria-selected="t.assignee === n" class="{{ $row }}" @click="$store.tasks.setAssignee(t, n); close()">
                                            <x-avatar-js expr="n" :size="20" /><span x-text="n"></span><span x-show="window.avAway?.(n)" class="text-[12px] text-fg-3">(away)</span><span class="ml-auto text-accent" x-show="t.assignee === n"><x-icon name="check" :size="14" /></span></button></li>
                                    </template>
                                    <li><button type="button" role="option" class="{{ $row }} text-fg-3" @click="$store.tasks.setAssignee(t, ''); close()"><x-icon name="user" :size="16" />Unassigned</button></li>
                                </ul>
                            </x-popover>
                        </template>
                        <template x-if="!t.project">
                            <span class="flex items-center gap-2 px-1.5"><x-avatar-js expr="t.assignee" :size="20" /><span x-text="t.assignee"></span></span>
                        </template>
                    </dd>
                    {{-- Đợt 25, Out of office: người được giao đang nghỉ, hoặc hạn rơi vào ngày nghỉ của họ --}}
                    <template x-if="t.project && t.assignee !== $store.tasks.me && window.awayNote?.(t.assignee, t.due)">
                        <dd class="col-start-2 -mt-1.5 flex items-center gap-1.5 text-[12px] text-warn"><x-icon name="bell-off" :size="13" /><span x-text="window.awayNote(t.assignee, t.due)"></span></dd>
                    </template>

                    {{-- Due date: one property with one picker (decision 2026-10-28). Its Start date switch adds the start
                         date (BR02.06), so the task covers several days in Calendar and Timeline; a milestone has none. --}}
                    <dt class="text-fg-3 text-[12px]">Due date</dt>
                    <dd>
                        <x-date-picker x-model="t.due" task="t" class="inline-block">
                            <x-slot:trigger>
                                <div class="flex items-center gap-1">
                                    <button type="button" data-sc="due" :disabled="!$store.tasks.canRestore(t)" class="flex h-8 items-center gap-2 rounded-md border border-line-strong bg-bg px-2.5 num hover:border-fg-3" :class="$store.tasks.isOverdue(t) && 'text-danger'" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Due date">
                                        <x-icon name="calendar" :size="14" class="text-fg-3" />
                                        <span x-text="value ? $store.tasks.fmtSpan(t) : 'No due date'" :class="!value && 'text-fg-3'"></span>
                                    </button>
                                    <button type="button" x-show="value && $store.tasks.canRestore(t)" x-cloak class="p-1 text-fg-3 hover:text-fg" @click="clear()" aria-label="Clear due date"><x-icon name="x" :size="14" /></button>
                                </div>
                            </x-slot:trigger>
                        </x-date-picker>
                    </dd>

                    {{-- Planned (2026-11-08): planned date (or date + time block) for open tasks assigned to me. Đợt 17: chỉ hiện khi đã có kế hoạch;
                         đặt lần đầu ở cột Planned của My tasks, Planner hoặc Schedule. Người khác không thấy (máy chủ không gửi). --}}
                    <dt x-show="!t.milestone && t.assignee === $store.tasks.me && (t.planned || $store.tasks.plan(t).label)" class="text-fg-3 text-[12px]">Planned</dt>
                    <dd x-show="!t.milestone && t.assignee === $store.tasks.me && (t.planned || $store.tasks.plan(t).label)" class="flex flex-wrap items-center gap-2 min-w-0">
                        <x-date-picker :time="true" :past="false" plan-task="t" x-model="t.planned" max="$store.tasks.maxPlanDay(t)" placeholder="Planned date" class="inline-block">
                            <x-slot:trigger>
                                <div class="flex items-center gap-1">
                                    <button type="button" data-sc="planned" class="flex h-8 items-center gap-2 rounded-md border border-line-strong bg-bg px-2.5 num hover:border-fg-3" :class="$store.tasks.plan(t).missed && !value && 'text-danger'" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Planned date">
                                        <x-icon name="calendar-clock" :size="14" class="text-fg-3" />
                                        <span x-text="$store.tasks.plan(t).label && !$store.tasks.plan(t).missed ? $store.tasks.plan(t).label : (value ? $store.tasks.fmtDue(value) : ($store.tasks.plan(t).label || 'Not planned'))" :class="!value && !$store.tasks.plan(t).label && 'text-fg-3'"></span>
                                    </button>
                                    <button type="button" x-show="value || ($store.tasks.plan(t).label && !$store.tasks.plan(t).missed)" x-cloak class="p-1 text-fg-3 hover:text-fg" @click="clear()" aria-label="Clear planned date"><x-icon name="x" :size="14" /></button>
                                </div>
                            </x-slot:trigger>
                        </x-date-picker>
                    </dd>
                    {{-- Estimated time (Đợt 17, G4): của việc; dự án bật Time tracking thì luôn hiện, không thì chỉ khi đã có (đặt lần đầu ở cột
                         Estimated time của List hoặc dòng Planner) --}}
                    <dt x-show="t.estimate || $store.tasks.timed(t)" class="text-fg-3 text-[12px]">Estimated</dt>
                    <dd x-show="t.estimate || $store.tasks.timed(t)" class="min-w-0">
                        <template x-if="$store.tasks.canEstimate(t)">
                            <x-estimate-picker>
                                <x-slot:trigger>
                                    <button type="button" data-sc="estimate" class="flex h-8 items-center gap-2 rounded-md px-2.5 num hover:bg-hover" @click="toggle(); $nextTick(() => $refs.estIn?.select())" :aria-expanded="open" aria-haspopup="dialog">
                                        <x-icon name="hourglass" :size="14" class="text-fg-3" /><span class="sr-only">Estimated time</span><span x-text="$store.tasks.fmtMins(t.estimate) || 'No estimate'" :class="!t.estimate && 'text-fg-3'"></span>
                                    </button>
                                </x-slot:trigger>
                            </x-estimate-picker>
                        </template>
                        <template x-if="!$store.tasks.canEstimate(t)">
                            <span class="flex h-8 items-center gap-2 px-2.5 num text-fg-2" :title="$store.tasks.colLocked(t.project, 'estimate') ? $store.tasks.colHint(t.project, 'estimate') : null"><x-icon name="hourglass" :size="14" class="text-fg-3" /><span x-text="$store.tasks.fmtMins(t.estimate) || 'No estimate'"></span></span>
                        </template>
                    </dd>
                    {{-- Actual time (BR07.01, BR07.02) như Asana: số giờ (hoặc "Add actual time") mở danh sách, "+" mở thẳng form, "▷ Start timer";
                         đồng hồ đang chạy ở việc này thì chỉ còn chấm đỏ + thời gian, bấm là dừng --}}
                    <dt x-show="$store.tasks.timed(t)" class="text-fg-3 text-[12px]">Actual</dt>
                    <dd x-show="$store.tasks.timed(t)" class="flex min-w-0 items-center gap-1">
                        <template x-if="$store.timer.on(t)">
                            <button type="button" class="flex h-8 items-center gap-2 rounded-md px-2.5 font-semibold num hover:bg-hover" @click="$store.timer.stop()" :disabled="$store.timer.busy" title="Stop timer">
                                <x-timer-dot /><span class="sr-only">Stop timer,</span><span x-text="$store.timer.elapsed"></span>
                            </button>
                        </template>
                        <template x-if="!$store.timer.on(t)">
                            <div class="flex min-w-0 items-center gap-1">
                                <x-time-entries>
                                    <x-slot:trigger>
                                        <div class="flex items-center gap-1">
                                            <button type="button" class="flex h-8 items-center gap-2 rounded-md px-2.5 num hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog">
                                                <x-icon name="timer" :size="14" class="text-fg-3" /><span class="sr-only">Actual time</span>
                                                <span x-text="$store.tasks.fmtSpent(t.actual) || ($store.tasks.canLog(t) ? 'Add actual time' : 'No time recorded')" :class="!t.actual ? 'text-fg-3' : t.estimate && t.actual > t.estimate && 'text-danger'" :title="t.estimate && t.actual > t.estimate ? $store.tasks.fmtMins(t.actual - t.estimate) + ' over the estimate' : null"></span>
                                            </button>
                                            <button type="button" x-show="$store.tasks.canLog(t)" class="btn btn-quiet btn-icon btn-sm" @click="open || ($store.timer.addForm = true); open ? close() : toggle()" aria-label="Add time" title="Add time"><x-icon name="plus" :size="15" /></button>
                                        </div>
                                    </x-slot:trigger>
                                </x-time-entries>
                                <button type="button" x-show="$store.tasks.canLog(t)" class="btn btn-quiet btn-sm" :disabled="$store.timer.busy" @click="$store.timer.start(t)"><x-icon name="circle-play" :size="14" />Start timer</button>
                            </div>
                        </template>
                    </dd>
                </dl>

                {{-- Project part: one foldable block per place the task is in. On a project task assigned to me, My tasks (my section,
                     my personal fields) above the project (its section, its fields); otherwise just the one. Label 40%, value 60%. --}}
                <div x-show="!descOnly" class="flex flex-col gap-3 border-t border-line pt-4 text-[13px]">
                    <h3 class="flex items-center gap-2 font-semibold text-fg-2" x-text="t.parent ? 'Inherited projects' : 'Project'"></h3>
                    <template x-for="b in $store.tasks.taskBlocks(t)" :key="b.scope">
                        <div class="flex flex-col gap-1.5">
                            <div class="flex min-w-0 items-center gap-1">
                                <button type="button" x-show="b.fields.length" class="grid size-6 shrink-0 place-items-center rounded text-fg-3 hover:bg-hover" @click="fold[b.scope] = !fold[b.scope]" :aria-expanded="!fold[b.scope]" :aria-label="'Fields in ' + (b.scope === 'my' ? 'My tasks' : $store.tasks.pname(b.scope))">
                                    <x-icon name="chevron-down" :size="14" class="transition-transform" x-bind:class="fold[b.scope] && '-rotate-90'" />
                                </button>
                                {{-- The task's own place can be changed here; My tasks above a project is only where I keep it --}}
                                <template x-if="b.scope === (t.project || 'my')">
                                    <x-popover class="min-w-0" panel-class="w-64 p-1">
                                        <x-slot:trigger>
                                            <button type="button" data-sc="project" class="flex h-8 min-w-0 items-center gap-2 rounded-md px-1.5 hover:bg-hover disabled:hover:bg-transparent" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Project" :disabled="!!t.parent || !$store.tasks.canRestore(t)" :title="t.parent ? 'A subtask stays in the project of its parent task' : ''">
                                                <span x-show="t.project" class="dot-route shrink-0" :data-route="$store.tasks.route(t.project)"></span>
                                                <x-icon name="list-checks" :size="14" class="text-fg-3" x-show="!t.project" />
                                                <span class="truncate font-medium" x-text="t.project ? $store.tasks.pname(t.project) : 'My tasks'"></span>
                                            </button>
                                        </x-slot:trigger>
                                        <ul role="listbox" aria-label="Project">
                                            <li><button type="button" role="option" :aria-selected="!t.project" class="{{ $row }}" @click="$store.tasks.setProject(t, ''); close()">
                                                <x-icon name="list-checks" :size="14" class="text-fg-3" /><span>My tasks</span><span class="ml-auto text-accent" x-show="!t.project"><x-icon name="check" :size="14" /></span></button></li>
                                            <template x-for="p in $store.tasks.projects" :key="p.code">
                                                <li><button type="button" role="option" :aria-selected="t.project === p.code" class="{{ $row }}" @click="$store.tasks.setProject(t, p.code); close()">
                                                    <span class="dot-route shrink-0" :data-route="$store.tasks.route(p.code)"></span><span class="truncate" x-text="p.name"></span><span class="ml-auto text-accent" x-show="t.project === p.code"><x-icon name="check" :size="14" /></span></button></li>
                                            </template>
                                        </ul>
                                    </x-popover>
                                </template>
                                <template x-if="b.scope !== (t.project || 'my')">
                                    <span class="flex h-8 min-w-0 items-center gap-2 px-1.5"><x-icon name="list-checks" :size="14" class="text-fg-3" /><span class="truncate font-medium">My tasks</span></span>
                                </template>
                                {{-- its section there, small and grey like Asana's "To do ⌄" --}}
                                <template x-if="(b.scope !== 'my' || t.assignee === $store.tasks.me) && $store.tasks.sectionField(b.scope)">
                                    <x-popover class="shrink-0" panel-class="w-52 p-1">
                                        <x-slot:trigger>
                                            <button type="button" :disabled="b.scope !== 'my' && !$store.tasks.canRestore(t)" class="flex h-7 items-center gap-1 rounded-md px-1.5 text-[12px] text-fg-3 enabled:hover:bg-hover enabled:hover:text-fg-2" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" :aria-label="b.scope === 'my' ? 'Section in My tasks' : 'Section in the project'">
                                                <span class="max-w-[10rem] truncate" x-text="($store.tasks.sectionField(b.scope).options.find((s) => s.id === t.values[$store.tasks.sectionField(b.scope).id]) || {}).name || 'No section'"></span><x-icon name="chevron-down" :size="12" />
                                            </button>
                                        </x-slot:trigger>
                                        <ul role="listbox" :aria-label="b.scope === 'my' ? 'Section in My tasks' : 'Section in the project'">
                                            <template x-for="s in $store.tasks.sectionField(b.scope).options" :key="s.id">
                                                <li><button type="button" role="option" :aria-selected="t.values[$store.tasks.sectionField(b.scope).id] === s.id" class="{{ $row }}" @click="$store.tasks.setValue(t, $store.tasks.sectionField(b.scope), s.id); close()">
                                                    <span class="truncate" x-text="s.name"></span><span class="ml-auto text-accent" x-show="t.values[$store.tasks.sectionField(b.scope).id] === s.id"><x-icon name="check" :size="14" /></span></button></li>
                                            </template>
                                        </ul>
                                    </x-popover>
                                </template>
                            </div>
                            <dl x-show="!fold[b.scope] && b.fields.length" class="grid grid-cols-[40%_minmax(0,1fr)] border-y border-line">
                                <template x-for="(f, i) in b.fields" :key="f.id">
                                    <div class="contents">
                                        <dt class="flex min-h-9 min-w-0 items-center gap-2 border-r border-line px-2 text-fg-3 text-[12px]" :class="i && 'border-t'"><x-icon-js expr="$store.tasks.fieldIcon(f)" :size="14" /><span class="truncate" x-text="f.name"></span><span x-show="f.scope === 'my' && t.project" title="Only you see this field"><x-icon name="lock" :size="11" /></span></dt>
                                        <dd class="flex min-h-9 min-w-0 items-center px-1" :class="i && 'border-t border-line'"><x-field-value field="f" task="t" variant="panel" /></dd>
                                    </div>
                                </template>
                            </dl>
                        </div>
                    </template>
                </div>

                {{-- Dependencies (D7), under Projects like Asana's: Blocked by in amber (it waits), Blocking in red (others wait
                     for it). The dates turn red when the waiting task starts before the other is due. Tasks of one project. --}}
                <div x-show="t.project && !descOnly && ($store.tasks.canRestore(t) || $store.tasks.blockers(t).length || $store.tasks.blocking(t).length)" class="flex min-w-0 flex-col text-[13px]">
                    <h3 class="mb-1 font-semibold text-fg-2">Dependencies</h3>
                    <template x-for="[kind, list] in [['by', $store.tasks.blockers(t)], ['of', $store.tasks.blocking(t)]]" :key="kind">
                        <div x-show="list.length" class="mb-1 flex min-w-0 flex-col">
                            <p class="flex h-7 items-center gap-1.5 text-[12px] font-semibold" :class="kind === 'by' ? 'text-warn' : 'text-danger'"><x-icon-js expr="kind === 'by' ? 'hourglass' : 'circle-minus'" :size="13" /><span x-text="kind === 'by' ? 'Blocked by' : 'Blocking'"></span></p>
                            <template x-for="b in list" :key="b.id">
                                <div class="group/dep flex min-w-0 items-center gap-1">
                                    <button type="button" class="-ml-1 flex h-8 min-w-0 flex-1 items-center gap-1.5 rounded px-1 text-left hover:bg-hover" @click="panel = b.id" :title="'Open ' + b.title">
                                        <x-icon-js expr="$store.tasks.checkIcon(b)" :size="14" x-bind:class="b.status !== 'done' ? 'text-fg-3' : b.milestone ? 'text-ok fill-current' : 'text-ok'" />
                                        <span class="truncate" :class="b.status === 'done' && 'text-fg-3 line-through'" x-text="b.title"></span>
                                        <span class="ml-auto shrink-0 text-[12px] num" :class="(kind === 'by' ? $store.tasks.conflict(t, b) : $store.tasks.conflict(b, t)) ? 'text-danger' : 'text-fg-3'"
                                              :title="(kind === 'by' ? $store.tasks.conflict(t, b) : $store.tasks.conflict(b, t)) ? 'The dates overlap: the task that waits starts before this one is due' : ''" x-text="$store.tasks.fmtSpan(b)"></span>
                                    </button>
                                    <button type="button" x-show="$store.tasks.canRestore(t)" class="btn btn-quiet btn-icon btn-sm shrink-0 opacity-0 focus-visible:opacity-100 group-hover/dep:opacity-100" @click="kind === 'by' ? $store.tasks.removeDep(t, b) : $store.tasks.removeDep(b, t)" :aria-label="'Remove the link with ' + b.title" title="Remove dependency"><x-icon name="x" :size="14" /></button>
                                </div>
                            </template>
                        </div>
                    </template>
                    <button type="button" x-show="!dep && $store.tasks.canRestore(t)" class="btn btn-quiet btn-sm -ml-2 self-start text-fg-3" @click="dep = 'blockedBy'; dq = ''; $nextTick(() => $refs.dq.focus())"><x-icon name="plus" :size="14" />Add dependencies</button>
                    <div x-show="dep" x-cloak class="flex flex-col gap-1" @keydown.escape.stop="dep = ''" @click.outside="dep = ''">
                        <div class="flex items-center gap-1.5">
                            <select class="input h-8 w-[7.5rem] shrink-0" x-model="dep" aria-label="Direction"><option value="blockedBy">Blocked by</option><option value="blocking">Blocking</option></select>
                            <input x-ref="dq" x-model="dq" class="input h-8" placeholder="Find a task" aria-label="Find a task">
                        </div>
                        <ul class="max-h-48 overflow-y-auto rounded-md border border-line bg-raised p-1" role="listbox" :aria-label="dep === 'blocking' ? 'Tasks this one blocks' : 'Tasks this one waits for'">
                            <template x-for="o in $store.tasks.depOptions(t, dep, dq)" :key="o.id">
                                <li><button type="button" role="option" aria-selected="false" class="{{ $row }}" @click="dep === 'blocking' ? $store.tasks.addDep(o, t) : $store.tasks.addDep(t, o); dep = ''">
                                    <x-icon-js expr="$store.tasks.checkIcon(o)" :size="14" class="text-fg-3" /><span class="truncate" x-text="o.title"></span><span class="ml-auto shrink-0 text-[12px] text-fg-3 num" x-text="$store.tasks.fmtSpan(o)"></span></button></li>
                            </template>
                            <li x-show="!$store.tasks.depOptions(t, dep, dq).length" class="px-2 py-1.5 text-[12px] text-fg-3" x-text="dq ? 'No task of this project matches.' : 'No task left to link. A link that would make a loop is not offered.'"></li>
                        </ul>
                    </div>
                </div>

                {{-- Đợt 14 (như Asana): editor của Page; bấm vào mới hiện thanh công cụ, rời ô thì lưu (HTML đã lọc ở máy chủ).
                     Chỉ dựng cho việc đang mở (panel dựng một khối cho mỗi việc). --}}
                <div>
                    <h3 x-show="!descOnly" class="text-[13px] font-semibold text-fg-2 mb-1.5">Description</h3>
                    <p x-show="!$store.tasks.canRestore(t) && !t.description" class="text-[13px] text-fg-3">No description</p>
                    <template x-if="panel === t.id && ($store.tasks.canRestore(t) || t.description)">
                        <div class="relative -mx-2 rounded-md border border-transparent" :class="$store.tasks.canRestore(t) && ['hover:border-line', focused && '!border-line-strong']"
                             x-data="editor(t, { field: 'description', html: true, lazy: true, label: 'Description', readOnly: !$store.tasks.canRestore(t), placeholder: ({ editor }) => editor.isFocused ? 'Type / for menu' : t.milestone ? 'What does reaching this milestone mean?' : 'What is this task about?' })"
                             x-effect="sync(t.description)" @focusin="focused = true" @focusout="leave($event)">
                            <div x-show="focused && $store.tasks.canRestore(t)" x-cloak class="border-b border-line px-1 py-1">@include('shared.editor-bar', ['compact' => true])</div>
                            <div data-editor-mount data-sc="desc" x-ignore class="rte min-h-16 cursor-text px-2 py-1.5 text-[13px]"></div>
                        </div>
                    </template>
                </div>

                <div x-show="!t.parent && !descOnly && (t.subtasks.length || $store.tasks.canRestore(t))">
                    <div class="flex items-center mb-1.5"><h3 class="text-[13px] font-semibold text-fg-2">Subtasks</h3><span class="ml-2 text-fg-3 text-[12px] num" x-show="t.subtasks.length" x-text="t.subtasks.filter((s) => s.done).length + '/' + t.subtasks.length"></span></div>
                    <ul class="flex flex-col">
                        <template x-for="s in $store.tasks.subsOf(t)" :key="s.id">
                            <li class="group/sub flex items-center gap-2 h-9 border-b border-line">
                                <input type="checkbox" class="check" x-model="s.done" :disabled="!$store.tasks.canRestore(t)" :aria-label="'Done: ' + s.title">
                                {{-- Như Asana: số comment ngay sau tên ("Tên 1 💬"), không nằm lẫn với ngày, avatar bên phải --}}
                                <span class="flex min-w-0 flex-1 items-center gap-1.5">
                                    <input class="min-w-8 max-w-full bg-transparent border-0 p-0 text-[13px] [field-sizing:content] focus:outline-none focus:ring-0" :class="s.done && 'text-fg-3 line-through'" x-model="s.title" :readonly="!$store.tasks.canRestore(t)" aria-label="Subtask title">
                                    <span x-show="s.comments" class="flex shrink-0 items-center gap-1 text-[12px] text-fg-3 num" :title="s.comments + (s.comments === 1 ? ' comment' : ' comments')"><span x-text="s.comments"></span><x-icon name="message-square" :size="13" /><span class="sr-only">comments</span></span>
                                </span>
                                <x-date-picker x-model="s.due" align="right">
                                    <x-slot:trigger>
                                        <button type="button" :disabled="!$store.tasks.canRestore(t)" class="flex h-7 items-center gap-1 rounded px-1.5 text-[12px] num enabled:hover:bg-hover" :class="value ? 'text-fg-2' : 'text-fg-3 opacity-0 group-hover/sub:opacity-100 focus-visible:opacity-100'" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Subtask due date">
                                            <x-icon name="calendar" :size="13" /><span x-show="value" x-text="short"></span>
                                        </button>
                                    </x-slot:trigger>
                                </x-date-picker>
                                <template x-if="t.project">
                                    <x-popover align="right" panel-class="w-56 p-1">
                                        <x-slot:trigger>
                                            <button type="button" :disabled="!$store.tasks.canRestore(t)" class="flex h-7 items-center rounded px-1 enabled:hover:bg-hover" :class="!s.assignee && 'opacity-0 group-hover/sub:opacity-100 focus-visible:opacity-100'" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Subtask assignee">
                                                <x-avatar-js expr="s.assignee" :size="20" x-show="s.assignee" />
                                                <span x-show="!s.assignee" class="inline-grid size-5 place-items-center rounded-full border border-dashed border-line-strong text-fg-3"><x-icon name="user" :size="11" /></span>
                                            </button>
                                        </x-slot:trigger>
                                        <ul role="listbox" aria-label="Subtask assignee">
                                            <template x-for="n in $store.tasks.assignable(t.project)" :key="n">
                                                <li><button type="button" role="option" :aria-selected="s.assignee === n" class="{{ $row }}" @click="s.assignee = n; close()">
                                                    <x-avatar-js expr="n" :size="20" /><span x-text="n"></span><span class="ml-auto text-accent" x-show="s.assignee === n"><x-icon name="check" :size="14" /></span></button></li>
                                            </template>
                                            <li><button type="button" role="option" class="{{ $row }} text-fg-3" @click="s.assignee = ''; close()"><x-icon name="user" :size="16" />Unassigned</button></li>
                                        </ul>
                                    </x-popover>
                                </template>
                                <button type="button" x-show="$store.tasks.canRestore(t)" class="btn btn-quiet btn-icon btn-sm opacity-0 group-hover/sub:opacity-100 focus-visible:opacity-100" @click="t.subtasks = t.subtasks.filter((x) => x.id !== s.id)" :aria-label="'Remove subtask ' + s.title"><x-icon name="x" :size="14" /></button>
                                {{-- Round 5: a subtask is a full task with its own panel (once saved, so it has its own item) --}}
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" x-show="$store.tasks.get(s.id)" @click="panel = s.id" :aria-label="'Open subtask ' + s.title" title="Open subtask details"><x-icon name="chevron-right" :size="14" /></button>
                            </li>
                        </template>
                    </ul>
                    <form x-show="$store.tasks.canRestore(t)" class="mt-2" @submit.prevent="$store.tasks.addSubtask(t, sub); sub = ''">
                        <label class="sr-only" :for="'sub-' + t.id">Add a subtask</label>
                        <input :id="'sub-' + t.id" data-sc="sub" x-model="sub" class="input" placeholder="Add a subtask, press Enter" autocomplete="off">
                    </form>
                    <p x-show="$store.tasks.canRestore(t)" class="mt-1.5 text-[12px] text-fg-3">One level of nesting is allowed. Each subtask can have its own due date and a person from the project.</p>
                </div>

                {{-- Attachments (plan 2.7): files and links. They also show in the Files tab of the project and of My tasks. --}}
                <div x-show="!descOnly && (t.files.length || $store.tasks.canRestore(t))">
                    {{-- Đợt 23, như Asana: tiêu đề có số tệp và nút +; tệp là ô thu nhỏ (ảnh bấm để xem lớn), ∨ khi rê chuột có Download, Delete --}}
                    <div class="flex items-center gap-1.5 mb-2">
                        <h3 class="text-[13px] font-semibold text-fg-2">Attachments</h3>
                        <span x-show="t.files.length" class="rounded bg-hover px-1.5 text-[12px] text-fg-2 num" x-text="t.files.length"></span>
                        <x-attach-menu owner="t" x-show="$store.tasks.canRestore(t)">
                            <x-slot:trigger>
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Add an attachment" title="Add an attachment"><x-icon name="plus" :size="15" /></button>
                            </x-slot:trigger>
                        </x-attach-menu>
                        <input type="file" multiple class="hidden" x-ref="upload" tabindex="-1" aria-hidden="true" @change="$store.tasks.upload(t, $event.target.files); $event.target.value = ''">
                    </div>
                    <ul x-show="t.files.length" class="flex flex-wrap gap-2" aria-label="Attachments"
                        x-data="{ when: (a) => a.at ? 'Uploaded ' + $store.tasks.fmtWhen(new Date(a.at)) : '',
                                  show(a) { const imgs = t.files.filter((f) => $store.tasks.fileKind(f) === 'image'); $dispatch('open-lightbox', { items: imgs.map((f) => ({ url: f.url, name: f.name, at: this.when(f) })), i: imgs.indexOf(a) }) } }">
                        <template x-for="a in t.files" :key="a.id">
                            <li class="group/att relative h-[76px] w-[136px] overflow-hidden rounded-md border border-line-strong bg-raised transition-colors hover:border-fg-3" :title="a.name + (when(a) ? '\n' + when(a) : '')">
                                <template x-if="$store.tasks.fileKind(a) === 'image'">
                                    <button type="button" class="block h-full w-full cursor-zoom-in" @click="show(a)" :aria-label="'View ' + a.name"><img :src="a.url" alt="" loading="lazy" class="h-full w-full object-cover"></button>
                                </template>
                                <template x-if="$store.tasks.fileKind(a) !== 'image'">
                                    <a :href="a.url" target="_blank" rel="noopener noreferrer" class="flex h-full w-full flex-col gap-1 p-2.5 text-[12px]">
                                        <span class="flex items-center gap-1.5 pr-6 text-fg-3"><x-icon-js expr="$store.tasks.fileIcon(a)" :size="15" /><span class="truncate num" x-text="a.kind === 'link' ? $store.tasks.host(a.url) : $store.tasks.fmtSize(a.size)"></span></span>
                                        <span class="line-clamp-2 break-words font-medium text-fg" x-text="a.name"></span>
                                    </a>
                                </template>
                                <x-popover class="!absolute right-1 top-1" align="right" panel-class="w-48 p-1">
                                    <x-slot:trigger>
                                        <button type="button" class="grid h-6 w-6 place-items-center rounded bg-raised/90 text-fg-2 opacity-0 shadow hover:text-fg group-hover/att:opacity-100 focus-visible:opacity-100" :class="open && 'opacity-100'" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Actions for ' + a.name"><x-icon name="chevron-down" :size="14" /></button>
                                    </x-slot:trigger>
                                    <ul role="menu" :aria-label="'Actions for ' + a.name">
                                        <li x-show="a.kind === 'file'"><a role="menuitem" class="{{ $row }}" :href="a.url" :download="a.name" @click="close()"><x-icon name="download" :size="15" class="text-fg-3" />Download attachment</a></li>
                                        <li x-show="$store.tasks.canRestore(t)"><button type="button" role="menuitem" class="{{ $row }} text-danger" @click="close(); $dispatch('app-toast', { text: '“' + a.name + '” removed', undo: $store.tasks.detach(t, a) })"><x-icon name="trash-2" :size="15" />Delete attachment</button></li>
                                    </ul>
                                </x-popover>
                            </li>
                        </template>
                        <li x-show="$store.tasks.canRestore(t)"><button type="button" class="grid h-[76px] w-[76px] place-items-center rounded-md border border-dashed border-line-strong text-fg-3 transition-colors hover:border-fg-3 hover:text-fg" @click="$refs.upload.click()" aria-label="Upload a file" title="Upload a file"><x-icon name="plus" :size="22" /></button></li>
                    </ul>
                </div>
            </div>

                {{-- Comments and History (UC15.02) as two tabs. Comments are for project tasks only, since a personal task has
                     nobody else to talk to: there History is the only tab. --}}
                <div x-show="!descOnly" class="border-line px-5 pb-6" :class="wide ? 'min-h-0 overflow-y-auto overflow-x-hidden border-l pt-2' : 'border-t'">
                    {{-- Như Asana: Comments / All activity dạng nút, All activity trộn thay đổi với bình luận; Oldest/Newest đảo thứ tự cả hai --}}
                    <div class="mb-4 flex items-center gap-1 border-b border-line py-2">
                    <div role="tablist" aria-label="Comments and activity" class="flex gap-1" @keydown.right.prevent="flip()" @keydown.left.prevent="flip()">
                        @foreach (['comments' => 'Comments', 'history' => 'All activity'] as $key => $label)
                            <button type="button" role="tab" :id="'tab-{{ $key }}-' + t.id" :aria-controls="'pane-{{ $key }}-' + t.id" :aria-selected="tab === '{{ $key }}'" :tabindex="tab === '{{ $key }}' ? 0 : -1" @click="tab = '{{ $key }}'"
                                    @if ($key === 'comments') x-show="t.project" @endif
                                    class="flex h-7 items-center gap-1.5 rounded-md px-2 text-[12px] font-semibold text-fg-3 transition-colors duration-150 hover:bg-hover hover:text-fg-2 aria-selected:bg-accent-soft aria-selected:text-accent-text">
                                {{ $label }}@if ($key === 'comments')<span class="font-normal text-fg-3 num" x-show="t.comments.length" x-text="t.comments.length"></span>@endif
                            </button>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-quiet btn-sm ml-auto text-fg-2" @click="newest = !newest" :aria-label="newest ? 'Newest first. Show oldest first' : 'Oldest first. Show newest first'"><x-icon name="arrow-up-down" :size="14" /><span x-text="newest ? 'Newest' : 'Oldest'"></span></button>
                    </div>
                    {{-- The real app loads the comments from GET /tasks/{task}/comments each time this task opens or moves project --}}
                    <div role="tabpanel" :id="'pane-comments-' + t.id" :aria-labelledby="'tab-comments-' + t.id" x-show="tab === 'comments'" x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0"
                         x-effect="panel === t.id && window.taskSync?.comments(t)">
                        <x-comment-thread list="t.comments" code="t.project" url="'/tasks/' + t.id + '/comments'" :box="false" owner="t" newest="newest" />
                        <p x-show="!t.comments.length" class="text-[13px] text-fg-3">No comments yet.</p>
                    </div>
                    <div role="tabpanel" :id="'pane-history-' + t.id" :aria-labelledby="'tab-history-' + t.id" x-show="tab === 'history'" x-cloak x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0">
                        <x-history-list comments="!!t.project" newest="newest" />
                    </div>
                </div>
            </div>
            {{-- Always in view on a project task; writing here brings the Comments tab back --}}
            <div x-show="t.project && !descOnly" data-sc="comment" class="border-t border-line bg-panel px-5 py-3" :class="wide && 'border-l'" @focusin="tab = 'comments'">
                {{-- Đợt 24: ô soạn bằng editor chỉ dựng cho việc đang mở (panel dựng một khối cho mỗi việc) --}}
                <template x-if="panel === t.id"><div><x-comment-box list="t.comments" code="t.project" url="'/tasks/' + t.id + '/comments'" owner="t" /></div></template>
                {{-- Như Asana: dưới ô bình luận báo số người sẽ nhận (collaborator trừ mình; người được @ cũng nhận) --}}
                <p class="mt-1.5 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="bell" :size="13" />
                    <span x-text="((n) => n === 1 ? '1 person will be notified' : (n || 'No') + ' people will be notified')(t.collaborators.filter((n) => n !== $store.tasks.me).length)"></span></p>
            </div>
            </div>
        </section>
    </template>
</aside>
