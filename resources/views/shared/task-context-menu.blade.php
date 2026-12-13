{{-- 2026-12-05: menu chuột phải thống nhất cho Task trên List (cả việc con), Board, Calendar (cả khay No date) và Gantt
     (thay tlMenu cũ), chuẩn bố cục Asana. Chuột phải vào việc thuộc nhóm đang chọn (>= 2) giữ nguyên nhóm và mở 4 mục gọn;
     chuột phải 1 việc mở đủ thao tác theo quyền và loại việc. --}}
@php
    $row = 'flex w-full items-center gap-2.5 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
@endphp
<template x-if="taskMenu">
    <div role="menu" :aria-label="taskMenu.multi ? 'Actions for selected tasks' : 'Actions for ' + taskMenu.t.title"
         class="fixed z-50 w-56 rounded-lg border border-line-strong bg-raised p-1 text-[13px] text-fg shadow-[0_18px_40px_-10px_var(--shade)]"
         :style="'left:' + taskMenu.x + 'px; top:' + taskMenu.y + 'px'"
         x-init="$nextTick(() => { fitTaskMenu($el); $el.querySelector('a, button')?.focus({ preventScroll: true }) })"
         x-effect="taskMenu && $nextTick(() => { fitTaskMenu($el); !$el.contains(document.activeElement) && $el.querySelector('a, button')?.focus({ preventScroll: true }) })"
         @click.outside="taskMenu = null"
         @keydown.escape.window.stop="taskMenu = null"
         @scroll.window.capture="taskMenu && Date.now() - (taskMenu.at || 0) > 150 && !$el.contains($event.target) && (taskMenu = null)"
         @mouseleave="taskMenu && (taskMenu.conv = false)">

        {{-- Đang chọn nhiều việc (>= 2) và chuột phải vào 1 việc trong nhóm: giữ nguyên nhóm chọn, đúng 4 mục chuẩn Asana --}}
        <template x-if="taskMenu.multi">
            <div>
                <button type="button" role="menuitem" x-show="canOrder" class="{{ $row }}" @mouseenter="taskMenu.conv = false" @click="taskMenu = null; bulkToggleDone()">
                    <x-icon name="circle-check" :size="15" class="text-fg-3" /><span x-text="bulkAllDone ? 'Mark incomplete' : 'Mark complete'"></span>
                </button>
                <div x-show="canOrder && bulkEditableTasks.length" class="relative" @pointerenter="$event.pointerType === 'mouse' && (taskMenu.conv = true)">
                    <button type="button" role="menuitem" class="{{ $row }}" @click="taskMenu.conv = $event.pointerType === 'mouse' ? true : !taskMenu.conv" :aria-expanded="taskMenu.conv" aria-haspopup="menu">
                        <x-icon name="replace" :size="15" class="text-fg-3" />Convert to<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" />
                    </button>
                    <div x-show="taskMenu.conv" x-cloak x-fit-sub class="absolute top-0 w-44 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)] max-md:left-0 max-md:right-auto max-md:top-full max-md:mt-1 max-md:ml-0 max-md:mr-0" :class="taskMenu.toLeft ? 'md:right-full md:mr-1' : 'md:left-full md:ml-1'" role="menu" aria-label="Convert to">
                        <button type="button" role="menuitem" class="{{ $row }}" @click="taskMenu = null; bulkConvertTask()"><x-icon name="circle-check" :size="15" class="text-fg-3" />Task</button>
                        <button type="button" role="menuitem" class="{{ $row }}" @click="taskMenu = null; bulkConvertMilestone()"><x-icon name="diamond" :size="15" class="text-fg-3" />Milestone</button>
                        <div class="my-1 border-t border-line" role="separator"></div>
                        <button type="button" role="menuitem" class="{{ $row }}" @click="taskMenu = null; bulkConvertSubtask()"><x-icon name="list-tree" :size="15" class="text-fg-3" />Subtask</button>
                    </div>
                </div>
                <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="taskMenu.conv = false" @click="taskMenu = null; bulkCopyLinks()">
                    <x-icon name="link" :size="15" class="text-fg-3" />Copy task links
                </button>
                <div x-show="canOrder && bulkCanDelete" class="my-1 border-t border-line" role="separator"></div>
                <button type="button" role="menuitem" x-show="canOrder && bulkCanDelete" class="{{ $row }} text-danger" @mouseenter="taskMenu.conv = false" @click="taskMenu = null; bulkDelete()">
                    <x-icon name="trash-2" :size="15" />Delete tasks
                </button>
            </div>
        </template>

        {{-- 1 việc (List, Board, Calendar, Gantt) — thứ tự chuẩn ảnh Asana --}}
        <template x-if="!taskMenu.multi">
            <div>
                <button type="button" role="menuitem" x-show="$store.tasks.canDoc(taskMenu.t.project) && !taskMenu.t.parent" class="{{ $row }}" @mouseenter="taskMenu.conv = false"
                        @click="const t = taskMenu.t; taskMenu = null; Promise.resolve($store.tasks.duplicate(t)).then((c) => c && (panel = c.id))">
                    <x-icon name="copy-plus" :size="15" class="text-fg-3" />Duplicate task
                </button>
                <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="taskMenu.conv = false" @click="const t = taskMenu.t; taskMenu = null; followUpTask(t)">
                    <x-icon name="square-check" :size="15" class="text-fg-3" />Create follow-up task
                </button>
                <button type="button" role="menuitem" x-show="$store.tasks.canRestore(taskMenu.t)" class="{{ $row }}" @mouseenter="taskMenu.conv = false" @click="const t = taskMenu.t; taskMenu = null; $store.tasks.toggleDone(t)">
                    <x-icon name="circle-check" :size="15" class="text-fg-3" /><span x-text="taskMenu.t.status === 'done' ? 'Mark incomplete' : 'Mark complete'"></span>
                </button>
                <button type="button" role="menuitem" x-show="$store.tasks.canDoc(taskMenu.t.project) && !taskMenu.t.parent && type !== 'calendar'" class="{{ $row }}" @mouseenter="taskMenu.conv = false" @click="const t = taskMenu.t; taskMenu = null; addSubtaskFromMenu(t)">
                    <x-icon name="list-tree" :size="15" class="text-fg-3" />Add subtask
                </button>

                <div x-show="$store.tasks.canDoc(taskMenu.t.project)" class="my-1 border-t border-line" role="separator"></div>
                <div x-show="$store.tasks.canDoc(taskMenu.t.project)" class="relative" @pointerenter="$event.pointerType === 'mouse' && (taskMenu.conv = true)">
                    <button type="button" role="menuitem" class="{{ $row }}" @click="taskMenu.conv = $event.pointerType === 'mouse' ? true : !taskMenu.conv" :aria-expanded="taskMenu.conv" aria-haspopup="menu">
                        <x-icon name="replace" :size="15" class="text-fg-3" />Convert to<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" />
                    </button>
                    <div x-show="taskMenu.conv" x-cloak x-fit-sub class="absolute top-0 w-44 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)] max-md:left-0 max-md:right-auto max-md:top-full max-md:mt-1 max-md:ml-0 max-md:mr-0" :class="taskMenu.toLeft ? 'md:right-full md:mr-1' : 'md:left-full md:ml-1'" role="menu" aria-label="Convert to">
                        <button type="button" role="menuitemradio" :aria-checked="!taskMenu.t.milestone && !taskMenu.t.parent" class="{{ $row }}"
                                @click="const t = taskMenu.t; taskMenu = null; t.parent ? $store.tasks.setParent(t, null) : t.milestone && ($store.tasks.setMilestone(t, false), window.dispatchEvent(new CustomEvent('app-toast', { detail: '“' + t.title + '” is a task again' })))">
                            <span class="w-[15px] text-accent"><x-icon name="check" :size="15" x-show="!taskMenu.t.milestone && !taskMenu.t.parent" /></span><x-icon name="circle-check" :size="15" class="text-fg-3" />Task
                        </button>
                        <button type="button" role="menuitemradio" :aria-checked="taskMenu.t.milestone" class="{{ $row }}"
                                @click="const t = taskMenu.t; taskMenu = null; t.milestone || ($store.tasks.setMilestone(t, true), window.dispatchEvent(new CustomEvent('app-toast', { detail: '“' + t.title + '” is now a milestone' })))">
                            <span class="w-[15px] text-accent"><x-icon name="check" :size="15" x-show="taskMenu.t.milestone" /></span><x-icon name="diamond" :size="15" class="text-fg-3" />Milestone
                        </button>
                        <div class="my-1 border-t border-line" role="separator"></div>
                        <button type="button" role="menuitemradio" :aria-checked="!!taskMenu.t.parent" class="{{ $row }}"
                                @click="const t = taskMenu.t; taskMenu = null; window.dispatchEvent(new CustomEvent('parent-picker', { detail: t }))">
                            <span class="w-[15px] text-accent"><x-icon name="check" :size="15" x-show="taskMenu.t.parent" /></span><x-icon name="list-tree" :size="15" class="text-fg-3" />Subtask
                        </button>
                    </div>
                </div>
                <button type="button" role="menuitem" x-show="taskMenu.t.parent && $store.tasks.canDoc(taskMenu.t.project)" class="{{ $row }}" @mouseenter="taskMenu.conv = false" @click="const t = taskMenu.t; taskMenu = null; $store.tasks.setParent(t, null)">
                    <x-icon name="list-x" :size="15" class="text-fg-3" />Remove as subtask
                </button>
                <button type="button" role="menuitem" x-show="type === 'timeline' && $store.tasks.canDoc(taskMenu.t.project) && !$store.tasks.colLocked(taskMenu.t.project, 'due') && taskMenu.t.due" class="{{ $row }}" @mouseenter="taskMenu.conv = false" @click="const t = taskMenu.t; taskMenu = null; tlClear(t)">
                    <x-icon name="calendar-x" :size="15" class="text-fg-3" />Clear dates
                </button>

                <div class="my-1 border-t border-line" role="separator"></div>
                <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="taskMenu.conv = false" @click="const id = taskMenu.t.id; taskMenu = null; panel = id">
                    <x-icon name="eye" :size="15" class="text-fg-3" />Open task details
                </button>
                <a role="menuitem" class="{{ $row }}" :href="taskUrl(taskMenu.t)" target="_blank" rel="noopener noreferrer" @mouseenter="taskMenu.conv = false" @click="taskMenu = null">
                    <x-icon name="external-link" :size="15" class="text-fg-3" />Open in new tab
                </a>
                <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="taskMenu.conv = false" @click="const t = taskMenu.t; taskMenu = null; tlCopyLink(t)">
                    <x-icon name="link" :size="15" class="text-fg-3" />Copy task link
                </button>

                <div x-show="$store.tasks.canDoc(taskMenu.t.project)" class="my-1 border-t border-line" role="separator"></div>
                <button type="button" role="menuitem" x-show="$store.tasks.canDoc(taskMenu.t.project)" class="{{ $row }} text-danger" @mouseenter="taskMenu.conv = false"
                        @click="const t = taskMenu.t; taskMenu = null; window.dispatchEvent(new CustomEvent('app-toast', { detail: { text: '“' + t.title + '” deleted', undo: $store.tasks.remove(t), done: '“' + t.title + '” restored' } })); panel === t.id && (panel = null)">
                    <x-icon name="trash-2" :size="15" />Delete task
                </button>
            </div>
        </template>
    </div>
</template>
