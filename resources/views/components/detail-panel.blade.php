{{-- Task details (right side panel). One section per task in the tasks store, so what you edit here is the same data
     the lists and boards show. A task is only to do or done (Mark complete); everything else is a field. --}}
@php
    $row = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
@endphp
<aside x-cloak x-show="$store.tasks.items.some((t) => t.id === panel)" class="panel-slide fixed top-12 right-0 bottom-0 z-30 w-[440px] border-l border-line bg-panel flex flex-col min-h-0 shadow-[-18px_0_40px_-20px_oklch(0_0_0/0.75)]" aria-label="Task details">
    <template x-for="t in $store.tasks.items" :key="t.id">
        <section x-show="panel === t.id" x-data="{ sub: '', ask: false, dep: '', dq: '', lnk: false, lurl: '', lname: '' }" class="flex flex-col min-h-0 h-full" :data-route="$store.tasks.route(t.project)">
            <div class="flex items-center gap-2 h-12 px-5 border-b border-line shrink-0">
                <button type="button" class="btn" :class="t.status === 'done' && 'btn-primary'" :aria-pressed="t.status === 'done'" @click="$store.tasks.toggleDone(t)">
                    <x-icon name="check" :size="15" /><span x-text="t.status === 'done' ? 'Completed' : 'Mark complete'"></span>
                </button>
                {{-- Like Asana's "Convert to": any task, a personal one too, can be a milestone (D9) --}}
                <x-popover class="ml-auto" align="right" panel-class="w-56 p-1">
                    <x-slot:trigger>
                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More task actions" title="More task actions"><x-icon name="ellipsis" :size="16" /></button>
                    </x-slot:trigger>
                    <ul role="menu" aria-label="Task actions">
                        <li><button type="button" role="menuitem" class="{{ $row }}" @click="$store.tasks.setMilestone(t, !t.milestone); close(); $dispatch('app-toast', t.milestone ? '“' + t.title + '” is now a milestone' : '“' + t.title + '” is a task again')">
                            <x-icon-js expr="t.milestone ? 'circle-check' : 'diamond'" :size="15" class="text-fg-3" /><span x-text="t.milestone ? 'Convert to task' : 'Convert to milestone'"></span></button></li>
                    </ul>
                </x-popover>
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="panel = null" aria-label="Close details"><x-icon name="x" :size="16" /></button>
            </div>

            <div class="flex items-center gap-2 px-5 py-2 border-b border-line bg-raised/50 text-[12px] text-fg-2">
                <x-icon name="lock" :size="13" class="text-fg-3" x-show="!t.project" />
                <x-icon name="users" :size="13" class="text-fg-3" x-show="t.project" x-cloak />
                <span x-text="t.project ? 'Visible to the members of ' + $store.tasks.pname(t.project) + '.' : 'Only you can see this task.'"></span>
            </div>

            {{-- BR03: given to someone who has not accepted it. The person it was given to can answer here or in the Inbox. --}}
            <div x-show="t.pending" x-cloak role="status" class="flex items-start gap-2 border-b px-5 py-2.5 text-[13px]"
                 :class="$store.tasks.pendingDays(t) > 2 ? 'border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))]' : 'border-line bg-raised/50'">
                <x-icon name="hourglass" :size="15" class="mt-0.5 shrink-0" x-bind:class="$store.tasks.pendingDays(t) > 2 ? 'text-warn' : 'text-fg-3'" />
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">Pending</p>
                    <p class="mt-0.5 text-fg-2" x-text="$store.tasks.pendingNote(t)"></p>
                    <div class="mt-2.5 flex gap-2" x-show="t.assignee === $store.tasks.me">
                        <x-btn variant="primary" size="sm" icon="check" @click="$store.tasks.accept(t)">Accept</x-btn>
                        <x-btn size="sm" @click="$store.tasks.decline(t)">Decline</x-btn>
                    </div>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto overflow-x-hidden px-5 py-4 flex flex-col gap-5">
                <div>
                    <p x-show="t.milestone" class="mb-1 flex items-center gap-1.5 text-[13px] text-fg-3"><x-icon name="diamond" :size="14" />Milestone</p>
                    <input class="w-full bg-transparent text-lg font-semibold tracking-tight border-0 p-0 focus:ring-0 focus:outline-none" x-model="t.title" :aria-label="t.milestone ? 'Milestone title' : 'Task title'">
                </div>

                <dl class="grid grid-cols-[6.5rem_minmax(0,1fr)] gap-y-2.5 items-center text-[13px]">
                    <dt class="text-fg-3">Assignee</dt>
                    <dd class="flex items-center gap-2 min-w-0">
                        <template x-if="t.project">
                            <x-popover class="min-w-0" panel-class="w-60 p-1">
                                <x-slot:trigger>
                                    <button type="button" class="flex h-8 items-center gap-2 rounded-md px-1.5 hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Assignee">
                                        <x-avatar-js expr="t.assignee" :size="20" x-show="t.assignee" />
                                        <span x-text="t.assignee || 'Unassigned'" :class="!t.assignee && 'text-fg-3'"></span>
                                    </button>
                                </x-slot:trigger>
                                <ul role="listbox" aria-label="Assignee">
                                    <template x-for="n in $store.tasks.members(t.project)" :key="n">
                                        <li><button type="button" role="option" :aria-selected="t.assignee === n" class="{{ $row }}" @click="$store.tasks.setAssignee(t, n); close()">
                                            <x-avatar-js expr="n" :size="20" /><span x-text="n"></span><span class="ml-auto text-accent" x-show="t.assignee === n"><x-icon name="check" :size="14" /></span></button></li>
                                    </template>
                                    <li><button type="button" role="option" class="{{ $row }} text-fg-3" @click="$store.tasks.setAssignee(t, ''); close()"><x-icon name="user" :size="16" />Unassigned</button></li>
                                </ul>
                            </x-popover>
                        </template>
                        <template x-if="!t.project">
                            <span class="flex items-center gap-2 px-1.5"><x-avatar-js expr="t.assignee" :size="20" /><span x-text="t.assignee"></span></span>
                        </template>
                        {{-- Section is a field (D2): this one is the task's section in My tasks --}}
                        <template x-if="t.assignee === $store.tasks.me && $store.tasks.sectionField('my').options.length > 1">
                            <select class="input ml-auto h-8 w-32 shrink-0" aria-label="Section in My tasks" title="Section in My tasks" @change="$store.tasks.setValue(t, $store.tasks.sectionField('my'), $event.target.value)">
                                <template x-for="s in $store.tasks.sectionField('my').options" :key="s.id"><option :value="s.id" x-text="s.name" :selected="t.values['sec-my'] === s.id"></option></template>
                            </select>
                        </template>
                    </dd>

                    {{-- Start date (start_at): a date before the due date, so the task covers several days in Calendar and
                         Timeline. A milestone has none. --}}
                    <div class="contents" x-show="!t.milestone">
                        <dt class="text-fg-3">Start date</dt>
                        <dd>
                            <x-date-picker x-model="t.start" :time="false" max="t.due.slice(0, 10)" confirm="Set start date" class="inline-block">
                                <x-slot:trigger>
                                    <div class="flex items-center gap-1">
                                        <button type="button" class="flex h-8 items-center gap-2 rounded-md border border-line-strong bg-bg px-2.5 num enabled:hover:border-fg-3 disabled:cursor-not-allowed disabled:border-line" :disabled="!t.due" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Start date">
                                            <x-icon name="calendar" :size="14" class="text-fg-3" />
                                            <span x-text="value ? short : t.due ? 'No start date' : 'Set a due date first'" :class="!value && 'text-fg-3'"></span>
                                        </button>
                                        <button type="button" x-show="value" x-cloak class="p-1 text-fg-3 hover:text-fg" @click="clear()" aria-label="Clear start date"><x-icon name="x" :size="14" /></button>
                                    </div>
                                </x-slot:trigger>
                            </x-date-picker>
                        </dd>
                    </div>

                    <dt class="text-fg-3">Due date</dt>
                    <dd>
                        <x-date-picker x-model="t.due" confirm="Set due date" class="inline-block">
                            <x-slot:trigger>
                                <div class="flex items-center gap-1">
                                    <button type="button" class="flex h-8 items-center gap-2 rounded-md border border-line-strong bg-bg px-2.5 num hover:border-fg-3" :class="$store.tasks.isOverdue(t) && 'text-danger'" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Due date">
                                        <x-icon name="calendar" :size="14" class="text-fg-3" />
                                        <span x-text="value ? short : 'No due date'" :class="!value && 'text-fg-3'"></span>
                                    </button>
                                    <button type="button" x-show="value" x-cloak class="p-1 text-fg-3 hover:text-fg" @click="clear()" aria-label="Clear due date"><x-icon name="x" :size="14" /></button>
                                </div>
                            </x-slot:trigger>
                        </x-date-picker>
                    </dd>

                    <dt class="text-fg-3">Project</dt>
                    <dd class="flex items-center gap-2">
                        <select class="input h-8 min-w-0 flex-1" aria-label="Project" @change="$store.tasks.setProject(t, $event.target.value)">
                            <option value="" :selected="!t.project">Only me (no project)</option>
                            <template x-for="p in $store.tasks.projects" :key="p.code"><option :value="p.code" x-text="p.name" :selected="t.project === p.code"></option></template>
                        </select>
                        {{-- and this one its section in the project, a dropdown under the project like Asana's --}}
                        <template x-if="t.project">
                            <select class="input h-8 w-28 shrink-0" aria-label="Section in the project" @change="$store.tasks.setValue(t, $store.tasks.sectionField(t.project), $event.target.value)">
                                <template x-for="s in $store.tasks.sectionField(t.project).options" :key="s.id"><option :value="s.id" x-text="s.name" :selected="t.values['sec-' + t.project] === s.id"></option></template>
                            </select>
                        </template>
                    </dd>

                    {{-- Dependencies (D7), like Asana's: what this task waits for and what waits for it, between tasks of one
                         project. "Add dependencies" picks the direction, then a task. Red: it starts before the task it waits for is due. --}}
                    <div class="contents" x-show="t.project">
                        <dt class="self-start pt-1.5 text-fg-3">Dependencies</dt>
                        <dd class="flex min-w-0 flex-col">
                            <template x-for="[kind, list] in [['by', $store.tasks.blockers(t)], ['of', $store.tasks.blocking(t)]]" :key="kind">
                                <div x-show="list.length" class="mb-1 flex min-w-0 flex-col">
                                    <p class="flex h-7 items-center gap-1.5 text-[12px] text-fg-3"><x-icon-js expr="kind === 'by' ? 'hourglass' : 'circle-minus'" :size="13" /><span x-text="kind === 'by' ? 'Blocked by' : 'Blocking'"></span></p>
                                    <template x-for="b in list" :key="b.id">
                                        <div class="group/dep flex min-w-0 items-center gap-1">
                                            <button type="button" class="-ml-1 flex h-8 min-w-0 flex-1 items-center gap-1.5 rounded px-1 text-left hover:bg-hover" @click="panel = b.id" :title="'Open ' + b.title">
                                                <x-icon-js expr="$store.tasks.checkIcon(b)" :size="14" x-bind:class="b.status !== 'done' ? 'text-fg-3' : b.milestone ? 'text-ok fill-current' : 'text-ok'" />
                                                <span class="truncate" :class="b.status === 'done' && 'text-fg-3 line-through'" x-text="b.title"></span>
                                                <span class="ml-auto shrink-0 text-[12px] num" :class="(kind === 'by' ? $store.tasks.conflict(t, b) : $store.tasks.conflict(b, t)) ? 'text-danger' : 'text-fg-3'"
                                                      :title="(kind === 'by' ? $store.tasks.conflict(t, b) : $store.tasks.conflict(b, t)) ? 'The dates overlap: the task that waits starts before this one is due' : ''" x-text="$store.tasks.fmtSpan(b)"></span>
                                            </button>
                                            <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0 opacity-0 focus-visible:opacity-100 group-hover/dep:opacity-100" @click="kind === 'by' ? $store.tasks.removeDep(t, b) : $store.tasks.removeDep(b, t)" :aria-label="'Remove the link with ' + b.title" title="Remove dependency"><x-icon name="x" :size="14" /></button>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <button type="button" x-show="!dep" class="btn btn-quiet btn-sm -ml-2 self-start text-fg-3" @click="dep = 'blockedBy'; dq = ''; $nextTick(() => $refs.dq.focus())">Add dependencies</button>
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
                        </dd>
                    </div>

                    {{-- Custom fields: the project's (every member sees them), then my personal ones (lock: only I see them) --}}
                    <template x-for="f in $store.tasks.taskFields(t)" :key="f.id">
                        <div class="contents">
                            <dt class="flex min-w-0 items-center gap-1 text-fg-3"><span class="truncate" x-text="f.name"></span><span x-show="f.scope === 'my'" title="Only you see this field"><x-icon name="lock" :size="11" /></span></dt>
                            <dd class="min-w-0"><x-field-value field="f" task="t" variant="panel" /></dd>
                        </div>
                    </template>
                </dl>

                <div>
                    <h3 class="text-[13px] font-semibold text-fg-2 mb-1.5">Description</h3>
                    <textarea class="input" rows="3" x-model="t.description" :placeholder="t.milestone ? 'What does reaching this milestone mean?' : 'Add details, links, or what done looks like'"></textarea>
                </div>

                <div>
                    <div class="flex items-center mb-1.5"><h3 class="text-[13px] font-semibold text-fg-2">Subtasks</h3><span class="ml-2 text-fg-3 text-[12px] num" x-show="t.subtasks.length" x-text="t.subtasks.filter((s) => s.done).length + '/' + t.subtasks.length"></span></div>
                    <ul class="flex flex-col">
                        <template x-for="s in t.subtasks" :key="s.id">
                            <li class="group/sub flex items-center gap-2 h-9 border-b border-line">
                                <input type="checkbox" class="check" x-model="s.done" :aria-label="'Done: ' + s.title">
                                <input class="min-w-0 flex-1 bg-transparent border-0 p-0 text-[13px] focus:outline-none focus:ring-0" :class="s.done && 'text-fg-3 line-through'" x-model="s.title" aria-label="Subtask title">
                                <x-date-picker x-model="s.due" confirm="Set due date" align="right">
                                    <x-slot:trigger>
                                        <button type="button" class="flex h-7 items-center gap-1 rounded px-1.5 text-[12px] num hover:bg-hover" :class="value ? 'text-fg-2' : 'text-fg-3 opacity-0 group-hover/sub:opacity-100 focus-visible:opacity-100'" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Subtask due date">
                                            <x-icon name="calendar" :size="13" /><span x-show="value" x-text="short"></span>
                                        </button>
                                    </x-slot:trigger>
                                </x-date-picker>
                                <template x-if="t.project">
                                    <x-popover align="right" panel-class="w-56 p-1">
                                        <x-slot:trigger>
                                            <button type="button" class="flex h-7 items-center rounded px-1 hover:bg-hover" :class="!s.assignee && 'opacity-0 group-hover/sub:opacity-100 focus-visible:opacity-100'" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Subtask assignee">
                                                <x-avatar-js expr="s.assignee" :size="20" x-show="s.assignee" />
                                                <span x-show="!s.assignee" class="inline-grid size-5 place-items-center rounded-full border border-dashed border-line-strong text-fg-3"><x-icon name="user" :size="11" /></span>
                                            </button>
                                        </x-slot:trigger>
                                        <ul role="listbox" aria-label="Subtask assignee">
                                            <template x-for="n in $store.tasks.members(t.project)" :key="n">
                                                <li><button type="button" role="option" :aria-selected="s.assignee === n" class="{{ $row }}" @click="s.assignee = n; close()">
                                                    <x-avatar-js expr="n" :size="20" /><span x-text="n"></span><span class="ml-auto text-accent" x-show="s.assignee === n"><x-icon name="check" :size="14" /></span></button></li>
                                            </template>
                                            <li><button type="button" role="option" class="{{ $row }} text-fg-3" @click="s.assignee = ''; close()"><x-icon name="user" :size="16" />Unassigned</button></li>
                                        </ul>
                                    </x-popover>
                                </template>
                                <button type="button" class="btn btn-quiet btn-icon btn-sm opacity-0 group-hover/sub:opacity-100 focus-visible:opacity-100" @click="t.subtasks = t.subtasks.filter((x) => x.id !== s.id)" :aria-label="'Remove subtask ' + s.title"><x-icon name="x" :size="14" /></button>
                            </li>
                        </template>
                    </ul>
                    <form class="mt-2" @submit.prevent="$store.tasks.addSubtask(t, sub); sub = ''">
                        <label class="sr-only" :for="'sub-' + t.id">Add a subtask</label>
                        <input :id="'sub-' + t.id" x-model="sub" class="input" placeholder="Add a subtask, press Enter" autocomplete="off">
                    </form>
                    <p class="mt-1.5 text-[12px] text-fg-3">One level of nesting is allowed. Each subtask can have its own due date and a person from the project.</p>
                </div>

                {{-- Attachments (plan 2.7): files and links. They also show in the Files tab of the project and of My tasks. --}}
                <div>
                    <div class="flex items-center mb-1.5">
                        <h3 class="text-[13px] font-semibold text-fg-2">Attachments</h3>
                        <x-popover class="ml-auto" align="right" panel-class="w-48 p-1">
                            <x-slot:trigger>
                                <button type="button" class="btn btn-quiet btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><x-icon name="paperclip" :size="13" />Add</button>
                            </x-slot:trigger>
                            <ul role="menu" aria-label="Add an attachment">
                                <li><button type="button" role="menuitem" class="{{ $row }}" @click="close(); $refs.upload.click()"><x-icon name="upload" :size="15" class="text-fg-3" />Upload a file</button></li>
                                <li><button type="button" role="menuitem" class="{{ $row }}" @click="close(); lnk = true; $nextTick(() => $refs.linkUrl.focus())"><x-icon name="link" :size="15" class="text-fg-3" />Add a link</button></li>
                            </ul>
                        </x-popover>
                        <input type="file" multiple class="hidden" x-ref="upload" tabindex="-1" aria-hidden="true" @change="$store.tasks.upload(t, $event.target.files); $event.target.value = ''">
                    </div>
                    <ul>
                        <template x-for="a in t.files" :key="a.id">
                            <li class="group/att flex items-center gap-2 h-9 border-b border-line text-[13px]">
                                <x-icon-js expr="$store.tasks.fileIcon(a)" :size="15" class="text-fg-3" />
                                <a :href="a.url" target="_blank" rel="noopener noreferrer" class="min-w-0 truncate hover:underline" x-text="a.name" :title="a.name"></a>
                                <span class="ml-auto shrink-0 text-fg-3 text-[12px] num" x-text="a.kind === 'link' ? $store.tasks.host(a.url) : $store.tasks.fmtSize(a.size)"></span>
                                <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0 opacity-0 group-hover/att:opacity-100 focus-visible:opacity-100" @click="$store.tasks.detach(t, a)" :aria-label="'Remove ' + a.name" title="Remove"><x-icon name="x" :size="14" /></button>
                            </li>
                        </template>
                    </ul>
                    <form x-show="lnk" x-cloak class="mt-2 flex flex-col gap-2" @keydown.escape.stop="lnk = false"
                          @submit.prevent="if ($store.tasks.addLink(t, lurl, lname)) { lnk = false; lurl = lname = '' } else $dispatch('app-toast', 'Enter a web address, such as https://example.com')">
                        <input x-ref="linkUrl" class="input" x-model="lurl" placeholder="https://…" aria-label="Link address" autocomplete="off">
                        <div class="flex gap-2">
                            <input class="input" x-model="lname" placeholder="Title (optional)" aria-label="Link title" autocomplete="off">
                            <x-btn size="sm" @click="lnk = false">Cancel</x-btn><x-btn variant="primary" size="sm" type="submit">Add</x-btn>
                        </div>
                    </form>
                    <p class="text-fg-3 text-[13px]" x-show="!t.files.length && !lnk">No files.</p>
                </div>

                {{-- Comments and History (UC41) as two tabs. Comments are for project tasks only, since a personal task has
                     nobody else to talk to: there History is the only tab. --}}
                <div class="-mx-5 border-t border-line px-5" x-data="{ tab: (($store.mockup || {}).tab) || (t.project ? 'comments' : 'history'),
                        flip() { if (t.project) { this.tab = this.tab === 'comments' ? 'history' : 'comments'; this.$nextTick(() => this.$root.querySelector('[role=tab][aria-selected=true]').focus()) } } }"
                     x-effect="!t.project && (tab = 'history')">
                    <div role="tablist" aria-label="Comments and history" class="mb-4 flex gap-1 border-b border-line" @keydown.right.prevent="flip()" @keydown.left.prevent="flip()">
                        @foreach (['comments' => 'Comments', 'history' => 'History'] as $key => $label)
                            <button type="button" role="tab" :id="'tab-{{ $key }}-' + t.id" :aria-controls="'pane-{{ $key }}-' + t.id" :aria-selected="tab === '{{ $key }}'" :tabindex="tab === '{{ $key }}' ? 0 : -1" @click="tab = '{{ $key }}'"
                                    @if ($key === 'comments') x-show="t.project" @endif
                                    class="-mb-px flex h-10 items-center gap-1.5 border-b-2 border-transparent px-2.5 text-[13px] font-semibold text-fg-3 transition-colors duration-150 hover:text-fg-2 aria-selected:border-accent aria-selected:text-fg">
                                {{ $label }}@if ($key === 'comments')<span class="font-normal text-fg-3 num" x-show="t.comments.length" x-text="t.comments.length"></span>@endif
                            </button>
                        @endforeach
                    </div>
                    <div role="tabpanel" :id="'pane-comments-' + t.id" :aria-labelledby="'tab-comments-' + t.id" x-show="tab === 'comments'" x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0">
                        <x-comment-thread list="t.comments" code="t.project" />
                    </div>
                    <div role="tabpanel" :id="'pane-history-' + t.id" :aria-labelledby="'tab-history-' + t.id" x-show="tab === 'history'" x-cloak x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0">
                        <x-history-list />
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 px-5 h-14 border-t border-line shrink-0">
                <template x-if="!ask"><x-btn variant="danger" icon="trash-2" @click="ask = true">Delete</x-btn></template>
                <template x-if="ask">
                    <span class="flex items-center gap-2 text-[13px] text-fg-2">Delete this task?
                        <x-btn variant="danger" size="sm" @click="$dispatch('app-toast', { text: '“' + t.title + '” deleted', undo: $store.tasks.remove(t), done: '“' + t.title + '” restored' }); panel = null">Delete</x-btn>
                        <x-btn size="sm" @click="ask = false">Cancel</x-btn></span>
                </template>
                <span class="ml-auto text-[12px] text-fg-3">Changes save automatically</span>
            </div>
        </section>
    </template>
</aside>
