{{-- Đợt 12, nâng cấp 2026-12-05 theo Asana: thanh nổi khi chọn nhiều việc (List, Board, Gantt): đen, bo tròn, giữa đáy.
     Thứ tự nút chuẩn Asana: N tasks selected · [SUM cột số] | Move group (⇅), Move project, Assign, Due date, Delete,
     `...` (Mark complete/incomplete, Edit fields, Add collaborators, Copy task links, Convert to ›, Create dependency), | ✕.
     Edit fields & Add collaborators là popover gọn neo ngay trên thanh nổi (như ảnh Asana). Nằm trong taskView (tasks/view-select.js). --}}
@php
    $b = 'grid size-8 place-items-center rounded-md text-white/85 hover:bg-white/15 hover:text-white';
    $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    $fldTrig = 'flex min-h-8 w-full min-w-0 flex-wrap items-center gap-1 rounded-md px-2 py-1 text-left text-[13px] hover:bg-hover';
    $fldInput = 'h-8 w-full min-w-0 rounded-md border-0 bg-transparent px-2 text-[13px] hover:bg-hover focus:bg-bg focus:ring-1 focus:ring-accent placeholder:text-fg-3';
@endphp
<div x-cloak x-show="sel.length && ['list', 'board', 'timeline'].includes(type)" role="toolbar" aria-label="Selected tasks"
     data-floatbar class="fixed inset-x-0 bottom-6 z-50 mx-auto flex w-fit max-w-[calc(100vw-2rem)] items-center gap-0.5 rounded-xl bg-[oklch(0.2_0_0)] py-1.5 pr-1.5 pl-3 text-white ring-1 ring-white/15 shadow-[0_18px_40px_-10px_var(--shade)]">
    <span class="pr-2 text-[13px] font-semibold whitespace-nowrap num" x-text="sel.length + (sel.length === 1 ? ' task' : ' tasks') + ' selected'"></span>
    {{-- Tổng cột số (SUM), ưu tiên Estimated time, tối đa 2 mục khác 0 như Asana --}}
    <template x-if="bulkTotals.length">
        <span class="hidden items-center gap-2 pr-2 text-[12px] text-white/70 whitespace-nowrap num md:flex">
            <template x-for="(txt, idx) in bulkTotals" :key="txt">
                <span class="flex items-center gap-2">
                    <span x-show="idx > 0" class="text-white/30" aria-hidden="true">·</span>
                    <span x-text="txt"></span>
                </span>
            </template>
        </span>
    </template>
    <template x-if="canOrder">
        <span class="contents">
            {{-- Nút 1 (⇅ Move tasks between groups, như Asana): Section hoặc field single-select đang Group by --}}
            <x-popover x-show="bulkGroupOptions.length" panel-class="w-60 max-h-80 overflow-y-auto p-1 text-fg">
                <x-slot:trigger>
                    <button type="button" class="{{ $b }}" @click="bulkPop = null; toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Move tasks between groups" title="Move tasks between groups"><x-icon name="arrow-up-down" :size="16" /></button>
                </x-slot:trigger>
                <ul role="menu" aria-label="Groups">
                    <li class="px-2 pt-1 pb-1 text-[12px] font-semibold text-fg-3" x-text="bulkGroupField && !bulkGroupField.system ? bulkGroupField.name : 'Groups'"></li>
                    <template x-for="o in bulkGroupOptions" :key="o.key">
                        <li><button type="button" role="menuitem" class="{{ $item }}" @click="bulkGroup(o.key, o.label); close()">
                            <template x-if="o.color"><span class="opt" :data-route="o.color" x-text="o.label"></span></template>
                            <template x-if="!o.color"><span class="truncate" x-text="o.label"></span></template>
                        </button></li>
                    </template>
                </ul>
            </x-popover>
            {{-- Nút 2 (Move to project, Tab+P) --}}
            <x-popover x-show="bulkCanProject" panel-class="w-60 max-h-80 overflow-y-auto p-1 text-fg">
                <x-slot:trigger>
                    <button type="button" data-sc="project" class="{{ $b }}" @click="bulkPop = null; toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Move to project" title="Move to project"><x-icon name="folder-input" :size="16" /></button>
                </x-slot:trigger>
                <ul role="menu" aria-label="Move to project">
                    <li class="px-2 pt-1 pb-1 text-[12px] font-semibold text-fg-3">Projects</li>
                    <li x-show="mode === 'my' || selTasks.some((t) => t.project)"><button type="button" role="menuitem" class="{{ $item }}" @click="bulkProject(''); close()"><x-icon name="lock" :size="15" class="text-fg-3" />Only me</button></li>
                    <template x-for="p in bulkProjectTargets" :key="p.code">
                        <li><button type="button" role="menuitem" class="{{ $item }}" :data-route="p.route" @click="bulkProject(p.code); close()"><span class="dot-route"></span><span class="truncate" x-text="p.name"></span></button></li>
                    </template>
                </ul>
            </x-popover>
            <x-popover x-show="bulkCanAssign" panel-class="w-60 max-h-80 overflow-y-auto p-1 text-fg">
                <x-slot:trigger>
                    <button type="button" data-sc="assign" class="{{ $b }}" @click="bulkPop = null; toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Assign" title="Assign"><x-icon name="user-plus" :size="16" /></button>
                </x-slot:trigger>
                <ul role="listbox" aria-label="Assign to">
                    <template x-for="n in bulkPeople" :key="n">
                        <li><button type="button" role="option" class="{{ $item }}" @click="bulkAssign(n); close()"><x-avatar-js expr="n" :size="20" /><span class="truncate" x-text="n"></span></button></li>
                    </template>
                    <li><button type="button" role="option" class="{{ $item }} text-fg-3" @click="bulkAssign(''); close()"><x-icon name="user" :size="16" />Unassigned</button></li>
                </ul>
            </x-popover>
            <x-date-picker x-show="bulkCanDue" x-model="bulkDue" :time="false" class="inline-block text-fg">
                <x-slot:trigger>
                    <button type="button" data-sc="due" class="{{ $b }}" @click="bulkPop = null; toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Set due date" title="Set due date"><x-icon name="calendar" :size="16" /></button>
                </x-slot:trigger>
            </x-date-picker>
            <button type="button" x-show="bulkCanDelete" data-sc="delete" class="{{ $b }}" @click="bulkPop = null; bulkDelete()" aria-label="Delete" title="Delete"><x-icon name="trash-2" :size="16" /></button>
        </span>
    </template>
    {{-- Menu `...` chuẩn Asana --}}
    <x-popover panel-class="w-56 p-1 text-fg" align="right">
        <x-slot:trigger>
            <button type="button" class="{{ $b }}" @click="bulkPop = null; toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More actions" title="More actions"><x-icon name="ellipsis" :size="16" /></button>
        </x-slot:trigger>
        <div role="menu" aria-label="More actions" x-data="{ conv: false, toLeft: false, openConv(el) { this.toLeft = el.getBoundingClientRect().right + 185 > innerWidth; this.conv = true } }" @mouseleave="conv = false">
            <button type="button" role="menuitem" x-show="canOrder" class="{{ $item }}" @mouseenter="conv = false" @click="close(); bulkToggleDone()">
                <x-icon name="circle-check" :size="15" class="text-fg-3" /><span x-text="bulkAllDone ? 'Mark incomplete' : 'Mark complete'"></span>
            </button>
            <button type="button" role="menuitem" x-show="canOrder && bulkHasEditFields" class="{{ $item }}" @mouseenter="conv = false" @click="close(); bulkPop = 'fields'">
                <x-icon name="pencil" :size="15" class="text-fg-3" />Edit fields
            </button>
            <button type="button" role="menuitem" x-show="bulkCollabTasks.length && bulkCollabPeople.length" class="{{ $item }}" @mouseenter="conv = false" @click="close(); bulkPop = 'collab'">
                <x-icon name="users" :size="15" class="text-fg-3" />Add collaborators
            </button>
            <button type="button" role="menuitem" class="{{ $item }}" @mouseenter="conv = false" @click="close(); bulkCopyLinks()">
                <x-icon name="link" :size="15" class="text-fg-3" />Copy task links
            </button>
            <div x-show="canOrder && (bulkEditableTasks.length || bulkCanDep)" class="my-1 border-t border-line" role="separator"></div>
            <div x-show="canOrder && bulkEditableTasks.length" class="relative" @pointerenter="$event.pointerType === 'mouse' && openConv($el)">
                <button type="button" role="menuitem" class="{{ $item }}" @click="$event.pointerType === 'mouse' ? openConv($el.parentElement) : (conv ? (conv = false) : openConv($el.parentElement))" :aria-expanded="conv" aria-haspopup="menu">
                    <x-icon name="replace" :size="15" class="text-fg-3" />Convert to<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" />
                </button>
                <div x-show="conv" x-cloak x-fit-sub class="absolute bottom-0 w-44 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)] max-md:right-0 max-md:left-auto max-md:bottom-full max-md:mb-1 max-md:ml-0 max-md:mr-0"
                     :class="toLeft ? 'md:right-full md:mr-1' : 'md:left-full md:ml-1'" role="menu" aria-label="Convert to">
                    <button type="button" role="menuitem" class="{{ $item }}" @click="close(); bulkConvertTask()"><x-icon name="circle-check" :size="15" class="text-fg-3" />Task</button>
                    <button type="button" role="menuitem" class="{{ $item }}" @click="close(); bulkConvertMilestone()"><x-icon name="diamond" :size="15" class="text-fg-3" />Milestone</button>
                    <div class="my-1 border-t border-line" role="separator"></div>
                    <button type="button" role="menuitem" class="{{ $item }}" @click="close(); bulkConvertSubtask()"><x-icon name="list-tree" :size="15" class="text-fg-3" />Subtask</button>
                </div>
            </div>
            <button type="button" role="menuitem" x-show="bulkCanDep" class="{{ $item }}" @mouseenter="conv = false" @click="close(); bulkDeps()">
                <x-icon name="workflow" :size="15" class="text-fg-3" />Create dependency
            </button>
        </div>
    </x-popover>
    <span class="mx-1 h-5 w-px bg-white/25" aria-hidden="true"></span>
    <button type="button" class="{{ $b }}" @click="sel = []; bulkPop = null" aria-label="Clear selection" title="Clear selection"><x-icon name="x" :size="16" /></button>

    {{-- Popover Edit fields neo ngay trên thanh nổi (như ảnh Asana): bảng 2 cột tên field | giá trị chung hoặc Multiple Values --}}
    <div x-show="bulkPop === 'fields'" x-cloak role="dialog" aria-label="Edit fields"
         class="absolute right-0 bottom-full mb-2 max-h-[60vh] w-[360px] max-w-[calc(100vw-2rem)] overflow-y-auto rounded-xl border border-line-strong bg-raised p-3 text-fg shadow-[0_18px_40px_-10px_var(--shade)]"
         @click.outside="!$event.target.closest('[x-ref=pop], [role=listbox], [role=dialog], [role=menu]') && (bulkPop = null)"
         @keydown.escape.window.stop="bulkPop && (bulkPop = null)">
        <div class="mb-2 flex items-center justify-between">
            <h3 class="text-[13px] font-semibold">Edit fields</h3>
            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="bulkPop = null" aria-label="Close Edit fields"><x-icon name="x" :size="14" /></button>
        </div>
        <div class="flex flex-col gap-1.5 text-[13px]">
            {{-- Estimated time --}}
            <div x-show="bulkShowEstimate" class="grid grid-cols-[120px_minmax(0,1fr)] items-center gap-2">
                <span class="truncate text-fg-2">Estimated time</span>
                <div class="min-w-0">
                    <template x-if="bulkEstLocked">
                        <span class="flex h-8 items-center gap-1 px-2 text-fg-3"><span class="truncate" x-text="bulkEstState.label || '—'"></span><x-icon name="lock" :size="12" class="ml-auto shrink-0" /></span>
                    </template>
                    <template x-if="!bulkEstLocked">
                        <input class="{{ $fldInput }} num" x-data="{ on: false }"
                               x-effect="if (!on) $el.value = bulkEstState.mixed ? '' : bulkEstState.label"
                               :placeholder="bulkEstState.mixed ? 'Multiple Values' : 'e.g. 1h 30m'" aria-label="Bulk estimated time"
                               @focus="on = true" @blur="on = false" @change="bulkSetEstimate($event.target)" @keydown.enter.prevent="$event.target.blur()">
                    </template>
                </div>
            </div>
            {{-- Custom fields (6 kiểu + Story points) --}}
            <template x-for="f in bulkEditFields" :key="f.id">
                <div class="grid grid-cols-[120px_minmax(0,1fr)] items-center gap-2">
                    <span class="truncate text-fg-2" :title="f.name" x-text="f.name"></span>
                    <div class="min-w-0">
                        <template x-if="$store.tasks.fieldLocked(f)">
                            <span class="flex h-8 items-center gap-1 px-2 text-fg-3" :title="$store.tasks.lockHint(f)">
                                <span class="truncate" x-text="bulkFieldState(f).mixed ? 'Multiple Values' : (f.type === 'number' ? $store.tasks.fmtNum(f, bulkFieldState(f).value) : (f.type.endsWith('select') || f.type === 'people' ? $store.tasks.options(f, [].concat(bulkFieldState(f).value || [])).map((o) => o.name).join(', ') : (bulkFieldState(f).value || '—'))) || '—'"></span>
                                <x-icon name="lock" :size="12" class="ml-auto shrink-0" />
                            </span>
                        </template>
                        {{-- Single-select & Multi-select --}}
                        <template x-if="!$store.tasks.fieldLocked(f) && (f.type === 'single_select' || f.type === 'multi_select')">
                            <x-popover class="w-full min-w-0" panel-class="w-60 p-1">
                                <x-slot:trigger>
                                    <button type="button" class="{{ $fldTrig }}" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" :aria-label="'Edit ' + f.name">
                                        <span x-show="bulkFieldState(f).mixed" class="text-fg-3">Multiple Values</span>
                                        <template x-if="!bulkFieldState(f).mixed">
                                            <span class="flex min-w-0 flex-wrap items-center gap-1">
                                                <template x-for="o in $store.tasks.options(f, [].concat(bulkFieldState(f).value || []))" :key="o.id">
                                                    <span class="opt" :data-route="o.color" x-text="o.name"></span>
                                                </template>
                                                <span x-show="!$store.tasks.options(f, [].concat(bulkFieldState(f).value || [])).length" class="text-fg-3">—</span>
                                            </span>
                                        </template>
                                    </button>
                                </x-slot:trigger>
                                <div x-data="{ q: '', get text() { return this.q.trim() }, get low() { return this.text.toLowerCase() } }" x-effect="open ? $nextTick(() => $refs.add?.focus()) : (q = '')">
                                    <input x-ref="add" x-show="$store.tasks.canAddOption(f)" x-model="q" class="input mb-1 h-8" placeholder="Add an option..." aria-label="Add an option" maxlength="100" autocomplete="off"
                                           @keydown.enter.prevent.stop="text && (bulkAddOption(f, text), q = '', f.type === 'single_select' && close())">
                                    <ul role="listbox" :aria-label="f.name" :aria-multiselectable="f.type === 'multi_select'" class="max-h-56 overflow-y-auto">
                                        <li x-show="!low"><button type="button" role="option" class="{{ $item }} text-fg-3" @click="bulkSetField(f, f.type === 'multi_select' ? [] : ''); close()"><span class="px-1.5">—</span><span class="ml-auto text-[12px]">Clear</span></button></li>
                                        <template x-for="o in f.options" :key="o.id">
                                            <li x-show="o.name.toLowerCase().includes(low)"><button type="button" role="option" class="{{ $item }}" @click="f.type === 'multi_select' ? bulkToggleMulti(f, o.id) : (bulkSetField(f, o.id), close())">
                                                <span class="opt" :data-route="o.color" x-text="o.name"></span>
                                                <span class="ml-auto text-accent" x-show="f.type === 'multi_select' ? bulkMultiMark(f, o.id) === 'all' : (!bulkFieldState(f).mixed && bulkFieldState(f).value === o.id)"><x-icon name="check" :size="14" /></span>
                                                <span class="ml-auto text-fg-3" x-show="f.type === 'multi_select' && bulkMultiMark(f, o.id) === 'some'"><x-icon name="minus" :size="14" /></span>
                                            </button></li>
                                        </template>
                                        <li x-show="text && $store.tasks.canAddOption(f) && !f.options.some((o) => o.name.toLowerCase() === low)">
                                            <button type="button" class="{{ $item }}" @click="bulkAddOption(f, text); q = ''; f.type === 'single_select' && close()"><x-icon name="plus" :size="14" class="shrink-0 text-fg-3" /><span class="truncate">Create “<span x-text="text"></span>”</span></button>
                                        </li>
                                    </ul>
                                </div>
                            </x-popover>
                        </template>
                        {{-- People --}}
                        <template x-if="!$store.tasks.fieldLocked(f) && f.type === 'people'">
                            <x-popover class="w-full min-w-0" panel-class="w-60 p-1">
                                <x-slot:trigger>
                                    <button type="button" class="{{ $fldTrig }}" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" :aria-label="'Edit ' + f.name">
                                        <span x-show="bulkFieldState(f).mixed" class="text-fg-3">Multiple Values</span>
                                        <template x-if="!bulkFieldState(f).mixed">
                                            <span class="flex min-w-0 flex-wrap items-center gap-1">
                                                <template x-for="o in $store.tasks.options(f, [].concat(bulkFieldState(f).value || []))" :key="o.id">
                                                    <span class="inline-flex h-6 items-center gap-1 rounded-md bg-hover pl-1 pr-1.5 text-[12px]"><x-avatar-js expr="o.name" :size="16" /><span class="truncate" x-text="o.name"></span></span>
                                                </template>
                                                <span x-show="!$store.tasks.options(f, [].concat(bulkFieldState(f).value || [])).length" class="text-fg-3">—</span>
                                            </span>
                                        </template>
                                    </button>
                                </x-slot:trigger>
                                <div x-data="{ q: '', get found() { return $store.tasks.pickList(f).filter((o) => o.name.toLowerCase().includes(this.q.trim().toLowerCase())) } }" x-effect="open ? $nextTick(() => $refs.find?.focus()) : (q = '')">
                                    <input x-ref="find" x-model="q" class="input mb-1 h-8" placeholder="Name..." aria-label="Find a person" maxlength="100" autocomplete="off">
                                    <ul role="listbox" :aria-label="f.name" aria-multiselectable="true" class="max-h-56 overflow-y-auto">
                                        <li x-show="!q.trim()"><button type="button" role="option" class="{{ $item }} text-fg-3" @click="bulkSetField(f, []); close()"><span class="px-1.5">—</span><span class="ml-auto text-[12px]">Clear</span></button></li>
                                        <template x-for="o in found" :key="o.id">
                                            <li><button type="button" role="option" class="{{ $item }}" @click="bulkToggleMulti(f, o.id)">
                                                <x-avatar-js expr="o.name" :size="20" /><span class="truncate" x-text="o.name"></span>
                                                <span class="ml-auto text-accent" x-show="bulkMultiMark(f, o.id) === 'all'"><x-icon name="check" :size="14" /></span>
                                                <span class="ml-auto text-fg-3" x-show="bulkMultiMark(f, o.id) === 'some'"><x-icon name="minus" :size="14" /></span>
                                            </button></li>
                                        </template>
                                    </ul>
                                </div>
                            </x-popover>
                        </template>
                        {{-- Number --}}
                        <template x-if="!$store.tasks.fieldLocked(f) && f.type === 'number'">
                            <input inputmode="decimal" class="{{ $fldInput }} num" x-data="{ on: false }"
                                   x-effect="if (!on) $el.value = bulkFieldState(f).mixed ? '' : $store.tasks.fmtNum(f, bulkFieldState(f).value)"
                                   :placeholder="bulkFieldState(f).mixed ? 'Multiple Values' : '—'"
                                   @focus="on = true; $el.value = bulkFieldState(f).mixed ? '' : (bulkFieldState(f).value ?? '')"
                                   @blur="on = false" @change="bulkSetNumber(f, $event.target)" @keydown.enter.prevent="$event.target.blur()" :aria-label="'Edit ' + f.name">
                        </template>
                        {{-- Text --}}
                        <template x-if="!$store.tasks.fieldLocked(f) && f.type === 'text'">
                            <input class="{{ $fldInput }}" maxlength="1000" x-data="{ on: false }"
                                   x-effect="if (!on) $el.value = bulkFieldState(f).mixed ? '' : (bulkFieldState(f).value ?? '')"
                                   :placeholder="bulkFieldState(f).mixed ? 'Multiple Values' : '—'"
                                   @focus="on = true" @blur="on = false" @change="bulkSetField(f, $event.target.value.trim())" @keydown.enter.prevent="$event.target.blur()" :aria-label="'Edit ' + f.name">
                        </template>
                        {{-- Date --}}
                        <template x-if="!$store.tasks.fieldLocked(f) && f.type === 'date'">
                            <x-date-picker :time="false" class="w-full" x-effect="value = bulkFieldState(f).mixed ? '' : (bulkFieldState(f).value || '')"
                                           x-init="$watch('value', (v) => v === picked ? ((picked = undefined), (open = false), bulkSetField(f, v)) : (picked = undefined))">
                                <x-slot:trigger>
                                    <button type="button" class="{{ $fldTrig }} num" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" :aria-label="'Edit ' + f.name">
                                        <span x-show="bulkFieldState(f).mixed" class="text-fg-3">Multiple Values</span>
                                        <span x-show="!bulkFieldState(f).mixed && value" class="truncate" x-text="short"></span>
                                        <span x-show="!bulkFieldState(f).mixed && !value" class="text-fg-3">—</span>
                                    </button>
                                </x-slot:trigger>
                            </x-date-picker>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Popover Add collaborators neo ngay trên thanh nổi (như ảnh Asana, BR02.04) --}}
    <div x-show="bulkPop === 'collab'" x-cloak role="dialog" aria-label="Add collaborators"
         class="absolute right-0 bottom-full mb-2 w-80 max-w-[calc(100vw-2rem)] rounded-xl border border-line-strong bg-raised p-3 text-fg shadow-[0_18px_40px_-10px_var(--shade)]"
         x-data="{ q: '', get left() { return bulkCollabPeople.filter((n) => !bulkCollabCommon.includes(n) && n.toLowerCase().includes(this.q.trim().toLowerCase())) } }"
         x-effect="bulkPop === 'collab' ? $nextTick(() => $refs.who?.focus()) : (q = '')"
         @click.outside="bulkPop = null"
         @keydown.escape.window.stop="bulkPop && (bulkPop = null)">
        <div class="mb-2 flex items-center justify-between">
            <h3 class="text-[13px] font-semibold">Collaborators</h3>
            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="bulkPop = null" aria-label="Close Collaborators"><x-icon name="x" :size="14" /></button>
        </div>
        <div class="flex flex-wrap items-center gap-1 rounded-md border border-line p-1 focus-within:border-accent" @click="$refs.who?.focus()">
            <template x-for="n in bulkCollabCommon" :key="n">
                <span class="flex items-center gap-1 rounded-full bg-hover py-0.5 pl-0.5 pr-1 text-[12px]"><x-avatar-js expr="n" :size="18" /><span x-text="n"></span>
                    <button type="button" class="grid size-4 place-items-center rounded-full text-fg-3 hover:text-fg" @click.stop="bulkRemoveCollab(n)" :aria-label="'Remove ' + n"><x-icon name="x" :size="11" /></button></span>
            </template>
            <input x-ref="who" x-model="q" class="min-w-24 flex-1 border-0 bg-transparent px-1 py-0.5 text-[13px] focus:outline-none focus:ring-0" placeholder="Add a project member" aria-label="Add a collaborator"
                   @keydown.enter.prevent="left[0] && (bulkAddCollab(left[0]), q = '')">
        </div>
        <ul class="mt-1.5 max-h-48 overflow-y-auto" role="listbox" aria-label="Project members">
            <template x-for="n in left" :key="n">
                <li><button type="button" role="option" class="{{ $item }}" @click="bulkAddCollab(n); q = ''; $refs.who?.focus()"><x-avatar-js expr="n" :size="20" /><span class="truncate" x-text="n"></span></button></li>
            </template>
            <li x-show="!left.length" class="px-2 py-1.5 text-[12px] text-fg-3" x-text="q.trim() ? 'No project member matches.' : 'Every member is already a collaborator.'"></li>
        </ul>
    </div>
</div>

{{-- 2026-12-05: thanh nổi khi chọn nhiều tài liệu ở Documents (List & Cards), đồng bộ thứ tự Asana (Delete đứng trước ⋯ | ✕).
     Thứ tự nút: Move to, Category, Rename (1 tệp/link), Copy links, Delete, ⋯ (chỉ 1 Page) | ✕. --}}
<div x-cloak x-show="docSelItems.length && type === 'documents' && !page" role="toolbar" aria-label="Selected documents"
     data-floatbar class="fixed inset-x-0 bottom-6 z-50 mx-auto flex w-fit items-center gap-0.5 rounded-xl bg-[oklch(0.2_0_0)] py-1.5 pr-1.5 pl-3 text-white ring-1 ring-white/15 shadow-[0_18px_40px_-10px_var(--shade)]">
    <span class="pr-2 text-[13px] font-semibold whitespace-nowrap num" x-text="docSelItems.length + (docSelItems.length === 1 ? ' item' : ' items') + ' selected'"></span>
    <x-popover x-show="bulkDocMoveTargets.length" panel-class="w-60 max-h-80 overflow-y-auto p-1 text-fg">
        <x-slot:trigger>
            <button type="button" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Move to" title="Move to"><x-icon name="folder-input" :size="16" /></button>
        </x-slot:trigger>
        <ul role="menu" aria-label="Move to">
            <li class="px-2 pt-1 pb-1 text-[12px] font-semibold text-fg-3">Move to</li>
            <template x-for="t in bulkDocMoveTargets" :key="t.to">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="bulkDocMove(t.to); close()">
                    <template x-if="t.route"><span class="dot-route ml-0.5 mr-0.5 shrink-0" :data-route="t.route"></span></template>
                    <template x-if="!t.route"><x-icon name="lock" :size="15" class="text-fg-3" /></template>
                    <span class="truncate" x-text="t.name"></span>
                </button></li>
            </template>
        </ul>
    </x-popover>
    <x-popover x-show="docEditable.length" panel-class="w-60 max-h-80 overflow-y-auto p-1 text-fg">
        <x-slot:trigger>
            <button type="button" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Set category" title="Category"><x-icon name="tag" :size="16" /></button>
        </x-slot:trigger>
        <div x-data="{ q: '', get text() { return this.q.trim() }, get low() { return this.text.toLowerCase() } }" x-effect="open && bulkDocCatScope !== null ? $nextTick(() => $refs.add?.focus()) : (q = '')">
            <template x-if="bulkDocCatScope !== null">
                <div>
                    <input x-ref="add" x-model="q" class="input mb-1 h-8" placeholder="Add an option..." aria-label="Add an option" maxlength="60" autocomplete="off"
                           @keydown.enter.prevent.stop="text && (bulkDocAddCat(text), q = '', close())">
                    <ul role="listbox" aria-label="Category">
                        <template x-for="o in $store.tasks.docCats(bulkDocCatScope)" :key="o.id">
                            <li x-show="o.name.toLowerCase().includes(low)"><button type="button" role="option" :aria-selected="docEditable.every((x) => x.a.category === o.id)" class="{{ $item }}" @click="bulkDocSetCat(o.id); close()">
                                <span class="opt" :data-route="o.color" x-text="o.name"></span><span class="ml-auto text-accent" x-show="docEditable.every((x) => x.a.category === o.id)"><x-icon name="check" :size="14" /></span></button></li>
                        </template>
                        <li x-show="text && !$store.tasks.docCats(bulkDocCatScope).some((o) => o.name.toLowerCase() === low)"><button type="button" class="{{ $item }}" @click="bulkDocAddCat(text); q = ''; close()"><x-icon name="plus" :size="14" class="shrink-0 text-fg-3" /><span class="truncate">Create “<span x-text="text"></span>”</span></button></li>
                        <li x-show="!$store.tasks.docCats(bulkDocCatScope).length && !text" class="px-2 py-1.5 text-[12px] text-fg-3">Type a name to add the first category.</li>
                        <li x-show="docEditable.some((x) => x.a.category)" class="mt-1 border-t border-line pt-1"><button type="button" class="{{ $item }} text-fg-3" @click="bulkDocSetCat(''); close()"><x-icon name="x" :size="14" />Clear</button></li>
                    </ul>
                </div>
            </template>
            <template x-if="bulkDocCatScope === null">
                <div>
                    <p class="px-2 py-1.5 text-[12px] text-fg-3">Select items from one place to pick a category.</p>
                    <button type="button" x-show="docEditable.some((x) => x.a.category)" class="{{ $item }} mt-1 border-t border-line pt-1 text-fg-3" @click="bulkDocSetCat(''); close()"><x-icon name="x" :size="14" />Clear category</button>
                </div>
            </template>
        </div>
    </x-popover>
    <button type="button" x-show="docCanRename" class="{{ $b }}" @click="docSingle && startDocRename(docSingle)" aria-label="Rename" title="Rename"><x-icon name="pencil" :size="16" /></button>
    <button type="button" class="{{ $b }}" @click="bulkDocCopyLinks()" aria-label="Copy links" title="Copy links"><x-icon name="link" :size="16" /></button>
    <x-popover x-show="docDeletable.length" x-effect="(!docSelItems.length || !docDeletablePages.length) && open && close()" panel-class="w-64 p-2 text-fg" align="right">
        <x-slot:trigger>
            <button type="button" data-sc="delete" class="{{ $b }}" @click="docDeletablePages.length ? (toggle(), open && $nextTick(() => $refs.docDelCancel?.focus())) : bulkDocDelete()" :aria-expanded="docDeletablePages.length ? open : null" :aria-haspopup="docDeletablePages.length ? 'dialog' : null" aria-label="Delete" title="Delete"><x-icon name="trash-2" :size="16" /></button>
        </x-slot:trigger>
        <div role="dialog" aria-label="Confirm delete" class="flex flex-col gap-2 text-[13px]">
            <p class="text-fg-2" x-text="docDeletePrompt"></p>
            <div class="flex justify-end gap-2"><x-btn size="sm" x-ref="docDelCancel" @click="close()">Cancel</x-btn><x-btn size="sm" variant="danger" @click="close(); bulkDocDelete()">Delete</x-btn></div>
        </div>
    </x-popover>
    <x-popover x-show="docHasMore" panel-class="w-52 p-1 text-fg" align="right">
        <x-slot:trigger>
            <button type="button" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More actions" title="More actions"><x-icon name="ellipsis" :size="16" /></button>
        </x-slot:trigger>
        <div role="menu" aria-label="More actions">
            <button type="button" role="menuitem" x-show="docSingle && docSingle.page && $store.tasks.canDoc(docSingle.project)" class="{{ $item }}" @click="close(); docSingle?.page && openPageDlg('attach', docSingle.page)"><x-icon name="paperclip" :size="15" class="text-fg-3" />Attach to</button>
            <button type="button" role="menuitem" x-show="docSingle && docSingle.page && $store.tasks.canDoc(docSingle.project)" class="{{ $item }}" @click="close(); docSingle?.page && openPageDlg('dup', docSingle.page)"><x-icon name="copy-plus" :size="15" class="text-fg-3" />Duplicate page</button>
            <button type="button" role="menuitem" x-show="docSingle && docSingle.page && ($store.tasks.canDoc(docSingle.project) || pinnedTab(docSingle.page))" class="{{ $item }}" @click="close(); docSingle?.page && pinPage(docSingle.page)"><x-icon name="star" :size="15" class="text-fg-3" /><span x-text="docSingle?.page && pinnedTab(docSingle.page) ? 'Go to tab' : 'Pin to tab'"></span></button>
        </div>
    </x-popover>
    <span class="mx-1 h-5 w-px bg-white/25" aria-hidden="true"></span>
    <button type="button" class="{{ $b }}" @click="docSel = []" aria-label="Clear selection" title="Clear selection"><x-icon name="x" :size="16" /></button>
</div>
