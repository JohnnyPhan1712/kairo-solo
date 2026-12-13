{{-- TIMELINE (plan 2.5, D6, D7): the project's tasks by section. On the left a table (Name, Assignee, Dates, Blocked by)
     that folds down to the names; on the right a bar from the start date to the due date (a diamond on the due day of a
     milestone) and an arrow from each task to the ones that wait for it, red when one starts before it is due. Drag a bar
     to move it, its ends to change a date, the dot after it onto a task that should wait for it; hover an arrow to remove
     it. One scroll box: the table sticks to the left, the dates to the top. Sits inside taskView (tasks/view-timeline.js). --}}
<div x-ref="tl" :class="type !== 'timeline' && 'tab-inactive'" :inert="type !== 'timeline'" class="relative min-h-0 min-w-0 flex-1 overflow-auto select-none" :data-route="$store.tasks.route(code)"
     @scroll.passive="type === 'timeline' && tlSeen()" @resize.window.debounce="type === 'timeline' && tlSeen()">
    <div class="relative flex min-h-full flex-col" :style="'width:' + (tabData.tlLeft + tabData.tlWidth) + 'px'">
        {{-- Header: the column names; months over days or weeks, quarters over months, years over quarters (tlHead) --}}
        <div class="sticky top-0 z-30 flex h-[3.25rem] border-b border-line bg-bg">
            {{-- z-20: over the date badges and the selection band when a bar runs past the left edge --}}
            <div data-tl-left class="sticky left-0 z-20 flex shrink-0 items-center border-r border-line bg-bg text-[12px] text-fg-3" :style="'width:' + tabData.tlLeft + 'px'">
                <span class="relative min-w-0 flex-1 self-stretch pl-6 leading-[3.25rem]">Name<span x-show="!tlNarrow" class="absolute inset-y-0 -right-[3px] z-10 w-1.5 cursor-col-resize hover:bg-accent/40" @pointerdown.stop="tlResize($event, 'name')" @dblclick.stop="tlFit('name')" @click.stop aria-hidden="true" title="Drag to resize, double-click to reset"></span></span>
                {{-- The columns Options > Show/hide columns keeps (cfg.timeline), in its order --}}
                <span x-show="!tlNarrow" class="flex shrink-0 self-stretch">
                    <template x-for="c in tabData.tlShown" :key="c.key">
                        <span class="relative flex items-center border-l border-line" :class="c.key === 'assignee' ? 'justify-center' : 'px-2'" :style="'width:' + c.w + 'px'" :title="c.label">
                            <span class="truncate">
                                <span x-show="c.key !== 'assignee'" x-text="c.label"></span><span x-show="c.key === 'assignee'"><x-icon name="user" :size="14" /><span class="sr-only">Assignee</span></span>
                            </span>
                            <span x-show="!tlNarrow" class="absolute inset-y-0 -right-[3px] z-10 w-1.5 cursor-col-resize hover:bg-accent/40" @pointerdown.stop="tlResize($event, c.key)" @dblclick.stop="tlFit(c.key)" @click.stop aria-hidden="true" title="Drag to resize, double-click to reset"></span>
                        </span>
                    </template>
                </span>
                <button type="button" class="btn btn-quiet btn-icon btn-sm absolute top-1 right-1" @click="tlNarrow = !tlNarrow" :aria-pressed="tlNarrow" :aria-label="tlNarrow ? 'Show every column' : 'Show only the names'" :title="tlNarrow ? 'Show every column' : 'Show only the names'">
                    <span x-show="!tlNarrow"><x-icon name="panel-left-close" :size="15" /></span><span x-show="tlNarrow" x-cloak><x-icon name="panel-left-open" :size="15" /></span>
                </button>
            </div>
            <div class="relative shrink-0 text-[12px]" :style="'width:' + tabData.tlWidth + 'px'" aria-hidden="true">
                {{-- A line between the months and the days or weeks (Asana); the table's names sit in one tall cell --}}
                <div class="absolute inset-x-0 top-6 h-px bg-line"></div>
                {{-- The month (or year) name sticks to the left edge while any of it is in view --}}
                <template x-for="r in tabData.tlHead.top" :key="'t' + r.k">
                    <div class="absolute top-0 h-6 border-l border-line pt-1 font-semibold text-fg-2" :style="'left:' + r.x + 'px; width:' + r.w + 'px'">
                        <span class="sticky px-2 whitespace-nowrap" :class="r.x + r.w - tlVx < r.label.length * 7.5 + 16 && 'invisible'" :style="'left:' + tabData.tlLeft + 'px'" x-text="r.label"></span>
                    </div>
                </template>
                <template x-for="r in tabData.tlHead.bottom" :key="'b' + r.k">
                    <div class="absolute bottom-0 h-7 truncate border-l border-line px-1.5 pt-1.5 num" :class="r.off ? 'text-fg-3/60' : 'text-fg-3'" :style="'left:' + r.x + 'px; width:' + r.w + 'px'"><span x-show="r.wk" class="mr-1.5 text-fg-3/60" x-text="r.wk"></span><span x-text="r.label"></span></div>
                </template>
                <span x-show="tlNowX >= tlVx" class="absolute bottom-0 size-2 -translate-x-1/2 translate-y-1/2 rounded-full bg-accent" :style="'left:' + tlNowX + 'px'"></span>
                <template x-if="tlCrit.end">
                    <span class="absolute bottom-0 size-2 -translate-x-1/2 translate-y-1/2 rounded-full bg-warn" :style="'left:' + (tlX(tlCrit.end) + tabData.tlDayW) + 'px'" :title="'Critical path ends ' + $store.tasks.fmtDue(tlCrit.end)"></span>
                </template>
                {{-- Đợt 12: dải xanh từ ngày đầu tới ngày cuối của các việc đang chọn --}}
                <span x-show="tlSelBand" class="absolute bottom-0 h-1.5 rounded-t-sm bg-accent/70" :style="tlSelBand && 'left:' + tlSelBand.x + 'px; width:' + tlSelBand.w + 'px'"></span>
                {{-- The hovered, dragged or picked bar's dates (Asana's Gantt): one blue band over the weeks, as wide as the bar,
                     its start date at the left and its due date at the right; a short bar gets "10 – 12 Nov" in a band just wide enough for it --}}
                <template x-if="tlHotBar">
                    <span class="tl-band" :style="'left:' + tlHotBar.x + 'px; ' + (tlHotBar.long ? 'width:' + tlHotBar.w + 'px' : 'min-width:' + tlHotBar.w + 'px')">
                        <template x-if="tlHotBar.long"><span class="flex w-full justify-between gap-2"><span x-text="tlHotBar.from"></span><span x-text="tlHotBar.to"></span></span></template>
                        <span x-show="!tlHotBar.long" class="truncate" x-text="tlHotBar.label"></span>
                    </span>
                </template>
            </div>
        </div>

        <div class="relative flex flex-1 flex-col" x-ref="tlBody">
            {{-- Chart background: weekends, a line per day, week or month, and now --}}
            <div class="pointer-events-none absolute inset-y-0" :style="'left:' + tabData.tlLeft + 'px; width:' + tabData.tlWidth + 'px'" aria-hidden="true">
                <template x-for="x in tabData.tlWeekends" :key="x">
                    <div class="absolute inset-y-0 bg-line/30" :style="'left:' + x + 'px; width:' + 2 * tabData.tlDayW + 'px'"></div>
                </template>
                {{-- Weeks: a faint line per day under the line per week (Asana) --}}
                {{-- :style as an object: a string would replace the display:none that x-show sets --}}
                <div x-show="tabData.tlZoom === 'week'" class="absolute inset-0" :style="{ backgroundImage: 'repeating-linear-gradient(to right, color-mix(in oklab, var(--line) 45%, transparent) 0 1px, transparent 1px ' + tabData.tlDayW + 'px)' }"></div>
                {{-- Months: a faint line per week; Half-year, Years: per month under the quarters (Asana) --}}
                <template x-for="x in tabData.tlHead.fine" :key="'f' + x">
                    <div class="absolute inset-y-0 w-px bg-line/45" :style="'left:' + x + 'px'"></div>
                </template>
                <template x-for="r in tabData.tlHead.bottom" :key="'l' + r.k">
                    <div class="absolute inset-y-0 w-px bg-line" :style="'left:' + r.x + 'px'"></div>
                </template>
                <div class="absolute inset-y-0 w-0.5 -translate-x-1/2 bg-accent/70" :style="'left:' + tlNowX + 'px'"></div>
                {{-- G3: the end of the critical path, where the project ends (Asana: a yellow line) --}}
                <template x-if="tlCrit.end">
                    <div class="absolute inset-y-0 w-0.5 -translate-x-1/2 bg-warn" :style="'left:' + (tlX(tlCrit.end) + tabData.tlDayW) + 'px'"></div>
                </template>
            </div>

            {{-- Arrows, under the bars: one svg each (x-for cannot sit inside an svg). The arrow under the pointer thickens;
                 a click removes that link (plan 2.5). --}}
            <div x-ref="tlChart" class="pointer-events-none absolute inset-y-0" :style="'left:' + tabData.tlLeft + 'px; width:' + tabData.tlWidth + 'px'">
                <template x-for="a in tabData.tlArrows" :key="a.key">
                    <svg class="tl-dep absolute inset-0 size-full overflow-visible" :class="[a.bad && 'is-bad', tlHot && (a.t.id === tlHot || a.b.id === tlHot) && 'is-hot', tlCrit.links.includes(a.key) && 'is-critical']" aria-hidden="true">
                        <path class="tl-line" :d="a.d"></path>
                        <path class="tl-head" :d="a.head"></path>
                        <path class="tl-hit" :d="a.d" @click="canOrder && ($store.tasks.removeDep(a.t, a.b), $dispatch('app-toast', '“' + a.t.title + '” no longer waits for “' + a.b.title + '”'))">
                            <title x-text="'“' + a.t.title + '” waits for “' + a.b.title + '”' + (a.bad ? ' but starts before it is due' : '') + '. Click to remove'"></title>
                        </path>
                    </svg>
                </template>
            </div>

            <template x-for="r in tabData.tlRows" :key="r.key">
                <div class="flex" :data-tl-row="r.key" :class="[r.kind === 'group' ? 'h-10' : 'h-9', tlDrop && tlDrop.rowKey === r.key && (tlDrop.kind === 'group' ? 'bg-accent-soft/40 shadow-[inset_0_-2px_0_var(--accent)]' : tlDrop.kind === 'group-end' ? 'shadow-[inset_0_2px_0_var(--accent)]' : tlDrop.after ? 'shadow-[inset_0_-2px_0_var(--accent)]' : 'shadow-[inset_0_2px_0_var(--accent)]'), tlDrop && r.kind === 'group' && tlDrop.groupKey === r.g.key && tlDrop.kind !== 'group' && 'bg-accent-soft/25']" @pointerenter="r.kind === 'task' && (tlHot = r.t.id)" @pointerleave="r.kind === 'task' && tlHot === r.t.id && (tlHot = null)">
                    {{-- The open task's row is lit across the table and the chart (plan 5) --}}
                    {{-- Custom order (BR04.02): a task's cell on the left drags up or down, like a List row; the chart on the right keeps
                         its own drags (bar, ends, link dot), so the two never meet --}}
                    {{-- has .dp-open: only while the Dates picker is open (focus-within kept the row over the task panel); the picker opened in this cell sits over the sticky header (z-30) and the rows below --}}
                    <div data-tl-left :data-sec-head="r.kind === 'group' ? r.g.key : null" class="group/tlrow sticky left-0 z-20 flex shrink-0 has-[.dp-open]:z-40 has-[[data-open]]:z-40 items-center border-r border-line text-[13px]" :style="'width:' + tabData.tlLeft + 'px'"
                         :draggable="(r.kind === 'task' && canOrder) || (r.kind === 'group' && tabData.tlBySection && canOrder && renaming !== r.g.key)"
                         @dragstart="r.kind === 'task' ? (drag = r.t.id, subDrag = !!r.sub) : r.kind === 'group' && secDragStart($event, r.g.key)"
                         @dragend="drag = over = rowOver = secDrag = secOver = null; subDrag = false"
                         @dragover.prevent="secDrag ? (r.g && secAt($event, r.g.key, 'y')) : (r.kind === 'task' && drag && rowAt($event, r.t, !r.sub))"
                         @drop.prevent.stop="secDrag ? (r.g && dropSection(r.g.key)) : r.kind === 'task' ? (r.sub ? dropSub(r.t) : dropRow(r.t, r.g, r.sg)) : r.kind === 'subgroup' && drag && move(r.g.key, r.sg.key)"
                         :class="[r.kind !== 'add' && 'border-b', r.kind === 'task' && (panel === r.t.id || pick === r.t.id || sel.includes(r.t.id)) ? 'bg-accent-soft' : r.kind === 'task' && tlHot === r.t.id ? 'bg-panel' : 'bg-bg', r.kind === 'task' && drag === r.t.id && 'opacity-50', r.kind === 'group' && secDrag === r.g.key && 'opacity-50', r.kind === 'group' && secOver && secOver.id === r.g.key && secDrag !== r.g.key && (secOver.after ? 'shadow-[inset_0_-2px_0_var(--accent)]' : 'shadow-[inset_0_2px_0_var(--accent)]'), r.kind === 'task' && rowOver && rowOver.id === r.t.id && drag !== r.t.id && (rowOver.nest ? 'shadow-[inset_0_0_0_2px_var(--accent)]' : rowOver.after ? 'shadow-[inset_0_-2px_0_var(--accent)]' : 'shadow-[inset_0_2px_0_var(--accent)]')]">
                        {{-- Group (a section by default): the arrow folds its tasks away, a section's name renames in place, like the List --}}
                        <template x-if="r.kind === 'group'">
                            <div class="flex min-w-0 flex-1 items-center gap-1 pl-1.5 pr-2 pt-1">
                                <x-popover panel-class="w-44 p-1" class="w-4 shrink-0" x-show="tabData.tlBySection && canOrder" x-bind:data-open="open ? '' : null">
                                    <x-slot:trigger>
                                        <button type="button" :data-sec-grip="r.g.key" class="grid h-6 w-4 cursor-grab place-items-center rounded text-fg-3 opacity-0 hover:bg-hover hover:text-fg focus-visible:opacity-100 group-hover/tlrow:opacity-100 pointer-coarse:opacity-100 active:cursor-grabbing" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Reorder section ' + r.g.label" title="Drag to reorder section, or click for Move up / Move down"><x-icon name="grip-vertical" :size="14" /></button>
                                    </x-slot:trigger>
                                    <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover disabled:opacity-40" :disabled="!canShiftSection(r.g.key, -1)" @click="shiftSection(r.g.key, -1); close()"><x-icon name="arrow-up" :size="15" class="text-fg-3" />Move up</button>
                                    <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover disabled:opacity-40" :disabled="!canShiftSection(r.g.key, 1)" @click="shiftSection(r.g.key, 1); close()"><x-icon name="arrow-down" :size="15" class="text-fg-3" />Move down</button>
                                </x-popover>
                                <button type="button" class="grid size-6 shrink-0 place-items-center rounded hover:bg-hover" @click="toggle('collapsed', r.g.key)" :aria-expanded="!collapsed.includes(r.g.key)" :aria-label="'Toggle ' + r.g.label">
                                    <x-icon name="chevron-down" :size="14" class="text-fg-3 transition-transform" x-bind:class="collapsed.includes(r.g.key) && '-rotate-90'" />
                                </button>
                                <span x-show="r.g.color && !tabData.tlBySection" class="dot-route" :data-route="r.g.color"></span>
                                <span x-show="renaming !== r.g.key" class="truncate rounded px-1 text-[14px] font-semibold" :class="tabData.tlBySection && canOrder && 'cursor-text hover:bg-hover'" x-text="r.g.label" @click="tabData.tlBySection && canOrder ? startRename(sections.find(s => s.id === r.g.key)) : toggle('collapsed', r.g.key)" :title="tabData.tlBySection && canOrder ? 'Click to rename' : null"></span>
                                <input data-rename-input x-show="renaming === r.g.key" x-cloak x-model="draft" @keydown.enter.prevent="rename()" @keydown.escape.stop="renaming = null; draft = ''" @blur="rename()" class="input h-7 min-w-0 flex-1" aria-label="Section name">
                                <span class="text-[12px] text-fg-3 num" x-text="r.g.tasks.length"></span>
                                <div class="ml-auto flex shrink-0 items-center opacity-0 focus-within:opacity-100 group-hover/tlrow:opacity-100 pointer-coarse:opacity-100">
                                    <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="hideGroup(r.g.key)" :aria-label="'Hide ' + r.g.label + ' in this view'" title="Hide in this view"><x-icon name="eye-off" :size="14" /></button>
                                    <x-popover panel-class="w-52 p-1" align="right" x-bind:data-open="open ? '' : null">
                                        <x-slot:trigger>
                                            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More section actions" title="More section actions"><x-icon name="ellipsis" :size="15" /></button>
                                        </x-slot:trigger>
                                        <ul role="menu">
                                            <template x-if="tabData.tlBySection && canOrder">
                                                <div class="contents">
                                                    <li><button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="close(); startRename(sections.find(s => s.id === r.g.key))"><x-icon name="pencil" :size="15" class="text-fg-3" />Rename section</button></li>
                                                    <li><button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="close(); startSection(r.g.key)"><x-icon name="plus" :size="15" class="text-fg-3" />Add section below</button></li>
                                                    <li><button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover disabled:opacity-40" :disabled="!canShiftSection(r.g.key, -1)" @click="close(); shiftSection(r.g.key, -1)"><x-icon name="arrow-up" :size="15" class="text-fg-3" />Move up</button></li>
                                                    <li><button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover disabled:opacity-40" :disabled="!canShiftSection(r.g.key, 1)" @click="close(); shiftSection(r.g.key, 1)"><x-icon name="arrow-down" :size="15" class="text-fg-3" />Move down</button></li>
                                                    <li class="my-1 border-t border-line"></li>
                                                </div>
                                            </template>
                                            <li><button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="close(); hideGroup(r.g.key)"><x-icon name="eye-off" :size="15" class="text-fg-3" />Hide in this view</button></li>
                                            <template x-if="tabData.tlBySection && canOrder">
                                                <div class="contents">
                                                    <li class="my-1 border-t border-line"></li>
                                                    <li><button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] text-danger hover:bg-hover" @click="close(); removeSection(sections.find(s => s.id === r.g.key))"><x-icon name="trash-2" :size="15" />Delete section</button></li>
                                                </div>
                                            </template>
                                        </ul>
                                    </x-popover>
                                </div>
                            </div>
                        </template>
                        {{-- Subgroup (2026-11-05): smaller and indented, its own fold; dropping a task here sets both fields --}}
                        <template x-if="r.kind === 'subgroup'">
                            <div class="flex min-w-0 flex-1 items-center gap-1 pl-7 pr-3">
                                <button type="button" class="grid size-5 shrink-0 place-items-center rounded hover:bg-hover" @click="toggle('collapsed', r.g.key + '/' + r.sg.key)" :aria-expanded="!collapsed.includes(r.g.key + '/' + r.sg.key)" :aria-label="'Toggle ' + r.sg.label">
                                    <x-icon name="chevron-down" :size="13" class="text-fg-3 transition-transform" x-bind:class="collapsed.includes(r.g.key + '/' + r.sg.key) && '-rotate-90'" />
                                </button>
                                <span x-show="r.sg.color" class="dot-route" :data-route="r.sg.color"></span>
                                <span class="truncate px-1 text-[13px] font-semibold text-fg-2" x-text="r.sg.label"></span>
                                <span class="text-[12px] text-fg-3 num" x-text="r.sg.tasks.length"></span>
                            </div>
                        </template>
                        {{-- Task: name (opens the details), assignee, dates, what it waits for --}}
                        <template x-if="r.kind === 'task'">
                            <div class="flex h-full min-w-0 flex-1 items-center">
                                {{-- Đợt 12: Ctrl/Cmd+click ô tên chọn thêm, Shift+click chọn dải --}}
                                {{-- A subtask (sub) is indented so its check sits under its parent's name; it reorders among its parent's
                                     subtasks (drag onto one, or Move up / Move down), or drags out of or into a parent --}}
                                <div data-task-item class="flex h-full min-w-0 flex-1 items-center gap-2 pr-2" :class="r.sub ? 'pl-[50px]' : 'pl-1.5'" @mousedown="($event.shiftKey || $event.ctrlKey || $event.metaKey) && $event.preventDefault()" @click.capture="modClick($event, r.t)" @click="$event.target.closest('button, input, a') || rowClick($event, r.t)" @contextmenu="taskMenuAt($event, r.t)">
                                    <x-popover panel-class="w-44 p-1" class="w-4 shrink-0" x-show="canOrder" x-bind:data-open="open ? '' : null">
                                        <x-slot:trigger>
                                            <button type="button" x-bind:data-grip="r.t.id" class="grid h-6 w-4 cursor-grab place-items-center rounded text-fg-3 opacity-0 hover:bg-hover hover:text-fg focus-visible:opacity-100 group-hover/tlrow:opacity-100" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Reorder ' + r.t.title" title="Drag to reorder, or click for Move up / Move down"><x-icon name="grip-vertical" :size="14" /></button>
                                        </x-slot:trigger>
                                        <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover" @click="r.sub ? moveSub(r.t, -1) : moveBy(r.t, r.sg || r.g, -1); close()"><x-icon name="arrow-up" :size="15" class="text-fg-3" />Move up</button>
                                        <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover" @click="r.sub ? moveSub(r.t, 1) : moveBy(r.t, r.sg || r.g, 1); close()"><x-icon name="arrow-down" :size="15" class="text-fg-3" />Move down</button>
                                    </x-popover>
                                    <span x-show="!canOrder" class="w-4 shrink-0"></span>
                                    {{-- The arrow shows or hides this task's subtasks (Options > Subtasks sets how they start), like the List --}}
                                    <span x-show="!r.sub" class="-mx-1 grid w-5 shrink-0 place-items-center">
                                        <button type="button" x-show="r.t.subtasks.length" class="grid size-5 place-items-center rounded text-fg-3 hover:bg-hover hover:text-fg" @click="toggle('subFlip', r.t.id)" :aria-expanded="tlSubsOpen(r.t)" :aria-label="(tlSubsOpen(r.t) ? 'Hide' : 'Show') + ' subtasks of ' + r.t.title">
                                            <x-icon name="chevron-right" :size="14" class="transition-transform" x-bind:class="tlSubsOpen(r.t) && 'rotate-90'" />
                                        </button>
                                    </span>
                                    <x-task-check task="r.t" />
                                    <button type="button" class="min-w-0 truncate text-left hover:underline" :class="r.t.status === 'done' && 'text-fg-3 line-through'" @mousedown="$event.shiftKey && $event.preventDefault()" @click="rowClick($event, r.t)" x-text="r.t.title"></button>
                                    {{-- Người phụ trách nằm trong cột Name, như Gantt của Asana: bấm để giao (người sửa được), viền nét đứt khi chưa giao --}}
                                    <span class="ml-auto shrink-0">
                                        <template x-if="canOrder && r.t.project">
                                            <x-popover panel-class="w-60 p-1" align="right" x-bind:data-open="open ? '' : null">
                                                <x-slot:trigger>
                                                    <button type="button" class="grid size-7 place-items-center rounded-full hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" :aria-label="'Assignee of ' + r.t.title + ': ' + (r.t.assignee || 'unassigned')" :title="r.t.assignee || 'Unassigned'">
                                                        <x-avatar-js expr="r.t.assignee" :size="22" x-show="r.t.assignee" />
                                                        <span x-show="!r.t.assignee" class="inline-grid size-[22px] place-items-center rounded-full border border-dashed border-line-strong text-fg-3"><x-icon name="user" :size="12" /></span>
                                                    </button>
                                                </x-slot:trigger>
                                                <ul role="listbox" aria-label="Assignee">
                                                    <template x-for="n in $store.tasks.assignable(r.t.project)" :key="n">
                                                        <li><button type="button" role="option" :aria-selected="r.t.assignee === n" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="$store.tasks.setAssignee(r.t, n); close()">
                                                            <x-avatar-js expr="n" :size="20" /><span class="truncate" x-text="n"></span><span class="ml-auto text-accent" x-show="r.t.assignee === n"><x-icon name="check" :size="14" /></span></button></li>
                                                    </template>
                                                    <li><button type="button" role="option" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] text-fg-3 hover:bg-hover" @click="$store.tasks.setAssignee(r.t, ''); close()"><x-icon name="user" :size="16" />Unassigned</button></li>
                                                </ul>
                                            </x-popover>
                                        </template>
                                        <template x-if="!(canOrder && r.t.project) && r.t.assignee"><span class="grid size-7 place-items-center" :title="r.t.assignee"><x-avatar-js expr="r.t.assignee" :size="22" /></span></template>
                                    </span>
                                </div>
                                <template x-if="!tlNarrow">
                                    <div class="flex h-full shrink-0 items-center">
                                        <template x-for="c in tabData.tlShown" :key="c.key">
                                            <div class="flex h-full min-w-0 items-center border-l border-line" :style="'width:' + c.w + 'px'">
                                                <template x-if="c.key === 'assignee'"><span class="grid w-full place-items-center"><x-avatar-js expr="r.t.assignee" :size="22" x-show="r.t.assignee" /></span></template>
                                                {{-- Dates (Đợt 3): the date picker; with no date a dashed calendar shows on hover, with one an x clears it. Viewers only read. --}}
                                                <template x-if="c.key === 'dates'">
                                                    <div class="group/dates relative h-full w-full">
                                                        <template x-if="canOrder">
                                                            <x-date-picker x-model="r.t.due" task="r.t" class="h-full w-full">
                                                                <x-slot:trigger>
                                                                    <button type="button" class="flex h-full w-full items-center px-2 pr-6 text-left text-[12px] num hover:bg-hover" :class="$store.tasks.dueTone(r.t)" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" :aria-label="'Dates of ' + r.t.title + ': ' + ($store.tasks.fmtSpan(r.t) || 'none')">
                                                                        <span x-show="value" class="truncate" x-text="$store.tasks.fmtSpan({ start: (r.t.start || '').slice(0, 10), due: (r.t.due || '').slice(0, 10) })" :title="$store.tasks.fmtSpan(r.t)"></span>
                                                                        <span x-show="!value" class="inline-grid size-5 place-items-center rounded-full border border-dashed border-line-strong text-fg-3 opacity-0 group-hover/tlrow:opacity-100" title="Add due date"><x-icon name="calendar-plus" :size="11" /></span>
                                                                    </button>
                                                                </x-slot:trigger>
                                                            </x-date-picker>
                                                        </template>
                                                        <button type="button" x-show="canOrder && r.t.due" class="absolute top-1/2 right-1 grid size-5 -translate-y-1/2 place-items-center rounded text-fg-3 opacity-0 hover:bg-hover hover:text-fg focus-visible:opacity-100 group-hover/dates:opacity-100" @click="tlClear(r.t)" :aria-label="'Clear the dates of ' + r.t.title" title="Clear dates"><x-icon name="x" :size="12" /></button>
                                                        <span x-show="!canOrder" class="flex h-full items-center truncate px-2 text-[12px] num" :class="$store.tasks.dueTone(r.t)" x-text="$store.tasks.fmtSpan({ start: (r.t.start || '').slice(0, 10), due: (r.t.due || '').slice(0, 10) })" :title="$store.tasks.fmtSpan(r.t)"></span>
                                                    </div>
                                                </template>
                                                <template x-if="c.key === 'duration'"><span class="truncate px-2 text-[12px] text-fg-2 num" x-text="duration(r.t)"></span></template>
                                                <template x-if="c.key === 'blockedBy'">@include('shared.dep-cell', ['dir' => 'blockedBy'])</template>
                                                <template x-if="c.key === 'blocking'">@include('shared.dep-cell', ['dir' => 'blocking'])</template>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="r.kind === 'moresubs'">
                            <div class="flex h-full min-w-0 flex-1 items-center pl-[74px]">@include('shared.more-subs', ['t' => 'r.t'])</div>
                        </template>
                        {{-- "Add subtask" under a task's open subtasks (like the List); the new one gets its own row once saved --}}
                        <template x-if="r.kind === 'addsub'">
                            <form class="flex h-full min-w-0 flex-1 items-center pr-2 pl-[74px]" @submit.prevent="$store.tasks.addSubtask(r.t, $el.elements.sub.value); $el.elements.sub.value = ''">
                                <input name="sub" placeholder="Add subtask" :aria-label="'Add a subtask to ' + r.t.title" autocomplete="off" class="w-full border-0 bg-transparent p-0 text-[13px] placeholder:text-fg-3 focus:outline-none focus:ring-0">
                            </form>
                        </template>
                        {{-- A subtask not saved yet (no item in the store): its name and due date --}}
                        <template x-if="r.kind === 'sub'">
                            <div class="flex h-full min-w-0 flex-1 items-center gap-2 pl-12 pr-2">
                                <button type="button" class="shrink-0 hover:text-ok" :class="r.s.done ? 'text-ok' : 'text-fg-3'" @click="r.s.done = !r.s.done" :aria-label="(r.s.done ? 'Mark as not done: ' : 'Mark complete: ') + r.s.title">
                                    <span x-show="!r.s.done"><x-icon name="circle" :size="14" /></span><span x-show="r.s.done" x-cloak><x-icon name="circle-check" :size="14" /></span>
                                </button>
                                <button type="button" class="min-w-0 truncate text-left text-fg-2 hover:underline" :class="r.s.done && 'text-fg-3 line-through'" @click="panel = r.t.id" x-text="r.s.title"></button>
                                <span x-show="r.s.due" class="ml-auto shrink-0 text-[12px] text-fg-3 num" x-text="$store.tasks.fmtDue(r.s.due)"></span>
                            </div>
                        </template>
                        {{-- "Add task" at the end of each section --}}
                        <template x-if="r.kind === 'add' && canOrder">
                            <div class="flex min-w-0 flex-1 items-center pl-12">
                                <button type="button" x-show="adding !== r.g.key" class="h-9 w-full text-left text-fg-3 hover:text-fg-2" @click="startAdd(r.g.key)">Add task</button>
                                <input x-show="adding === r.g.key" x-cloak data-add-input x-model="draft" @paste="pasteTasks($event)" @keydown.enter.prevent="addTask(true)" @keydown.escape.stop="adding = null; draft = ''" @blur="$el.offsetParent && !$el.closest('[inert]') && addTask()" :placeholder="addMs ? 'Write a milestone name' : 'Write a task name'" aria-label="Task name" class="w-full border-0 bg-transparent p-0 text-[13px] focus:outline-none focus:ring-0">
                                {{-- Auto-schedule (Options > Dependency settings): the dates the new task will get --}}
                                <span x-show="adding === r.g.key && tlAutoNext(r.g)" class="shrink-0 pr-3 pl-2 text-[12px] text-fg-3 num" x-text="adding === r.g.key ? tlAutoNext(r.g)?.label : ''"></span>
                            </div>
                        </template>
                    </div>

                    <div class="pointer-events-none relative shrink-0" :class="r.kind !== 'add' && 'border-b border-line'" :style="'width:' + tabData.tlWidth + 'px'">
                        <div x-show="r.kind === 'task' && (panel === r.t.id || pick === r.t.id || sel.includes(r.t.id))" class="absolute inset-0 bg-accent-soft/50"></div>
                        <div x-show="r.kind === 'task' && tlHot === r.t.id && panel !== r.t.id && pick !== r.t.id && !sel.includes(r.t.id)" class="absolute inset-0 bg-panel/60"></div>
                        {{-- A task with no date (Đợt 3, like Asana's Gantt): an outlined bar with a + follows the pointer along
                             the row; a click gives the task those days. Not for Viewers. --}}
                        <template x-if="r.kind === 'task' && canOrder && !r.t.due">
                            <div class="pointer-events-auto absolute inset-0 cursor-pointer" @pointermove="tlHover($event, r.t)" @pointerleave="tlGhost = null" @click="tlSetDay(r.t)">
                                <span x-show="tlGhost && tlGhost.id === r.t.id" class="tl-ghost absolute top-1.5 grid h-6 place-items-center rounded-md text-accent" :style="tlGhost && tlGhost.id === r.t.id && 'left:' + tlX(tlGhost.from) + 'px; width:' + tlGhost.span * tabData.tlDayW + 'px'" :title="tlGhost && tlGhost.id === r.t.id && (tlGhost.span > 1 ? $store.tasks.fmtDue(tlGhost.from) + ' – ' : '') + $store.tasks.fmtDue(tlGhost.to)"><x-icon name="plus" :size="14" /></span>
                            </div>
                        </template>
                        <template x-for="a in (r.kind === 'add' && adding === r.g.key) ? [tlAutoNext(r.g)].filter(Boolean) : []" :key="'auto'">
                            <span class="tl-ghost absolute top-1.5 h-6 rounded-md" :style="'left:' + a.x + 'px; width:' + a.w + 'px'"></span>
                        </template>
                        {{-- A subtask not saved yet: a one-day bar on its due day --}}
                        <template x-if="r.kind === 'sub' && r.s.due">
                            <span class="tl-bar absolute top-2 h-5 rounded" :class="r.s.done && 'is-done'" :style="'left:' + tlX(r.s.due.slice(0, 10)) + 'px; width:' + tabData.tlDayW + 'px; min-width: 6px'" :title="r.s.title"></span>
                        </template>
                        {{-- G4: the plan on the baseline day (Options > Dependency settings), under the bar: a thin grey bar, or a grey diamond --}}
                        {{-- x-for over one item, not x-if: the bindings read b, so they never run on a null after the baseline changes --}}
                        <template x-for="b in r.kind === 'task' ? [tlBaseBar(r.t)].filter(Boolean) : []" :key="'base'">
                            <span class="tl-base pointer-events-auto absolute" :class="b.ms ? 'is-ms top-[25px] size-2.5' : 'top-[31px] h-1 rounded-full'" :title="b.label"
                                  :style="b.ms ? { left: b.x - 5 + 'px' } : { left: b.x + 'px', width: b.w + 'px' }"></span>
                        </template>
                        {{-- A bar: drag it to move both dates, its ends to change one; the dot after it links a task that waits for it.
                             Its color: Options > Layout options > Color tasks by (the option's color), else the project's --}}
                        <template x-if="r.kind === 'task' && !r.t.milestone && tlBar(r.t)">
                            <button type="button" :data-bar="r.t.id" :data-route="tlColor(r.t)" class="tl-bar group/bar pointer-events-auto absolute top-1.5 flex h-6 items-center rounded-md"
                                    :class="[r.t.status === 'done' && 'is-done', $store.tasks.isOverdue(r.t) && 'is-overdue', tlPreview?.ids?.includes(r.t.id) && 'is-dragging z-30', canOrder && tlHot === r.t.id && 'is-hot', (sel.includes(r.t.id) || pick === r.t.id || panel === r.t.id) && 'is-selected', tlCrit.ids.includes(r.t.id) && 'is-critical']"
                                    :style="'left:' + tlBar(r.t).x + 'px; width:' + tlBar(r.t).w + 'px' + (tlDragY(r.t) ? '; transform: translateY(' + tlDragY(r.t) + 'px)' : '')"
                                    @pointerdown="tlDown($event, r.t, 'move')" @click="tlOpen($event, r.t)" data-task-item @contextmenu="taskMenuAt($event, r.t)" @pointerenter="tlBarHot = r.t.id" @pointerleave="tlBarHot === r.t.id && (tlBarHot = null)" :aria-label="r.t.title + ', ' + $store.tasks.fmtSpan(r.t) + '. Open details'" :title="r.t.title">
                                {{-- Hovered (Asana's Gantt): a grip inside each end, a dot on each side; the one before links a task this
                                     one waits for, the one after a task that waits for this one. Ẩn mép co giãn ở thanh hẹp (< 20px) để không che mất vùng kéo thân thanh. --}}
                                <span x-show="canOrder && tlBar(r.t)?.w >= 20" class="tl-edge left-0" @pointerdown.stop="tlDown($event, r.t, 'start')" title="Drag to change the start date"></span>
                                <span x-show="canOrder && tlBar(r.t)?.w >= 20" class="tl-edge right-0" @pointerdown.stop="tlDown($event, r.t, 'end')" title="Drag to change the due date"></span>
                                <span x-show="canOrder" class="tl-dot is-before -left-4" @pointerdown.stop="tlLinkDown($event, r.t, true)" title="Drag onto a task this one waits for"></span>
                                <span x-show="canOrder" class="tl-dot is-after -right-4" @pointerdown.stop="tlLinkDown($event, r.t)" title="Drag onto a task that waits for this one"></span>
                            </button>
                        </template>
                        {{-- A group's span (Asana's Gantt): a grey bracket from the first to the last day of its tasks and their subtasks --}}
                        <template x-if="(r.kind === 'group' || r.kind === 'subgroup') && tlSpanBar(tlFamily(r.sg ? r.sg.tasks : r.g.tasks))">
                            <span class="tl-span pointer-events-auto absolute" :class="r.kind === 'group' ? 'top-4' : 'top-3'" x-data="{ get b() { return tlSpanBar(tlFamily(r.sg ? r.sg.tasks : r.g.tasks)) } }" :style="'left:' + b.x + 'px; width:' + b.w + 'px'" :title="(r.sg || r.g).label + ': ' + b.label"></span>
                        </template>
                        {{-- The bar is out of view (Asana's Gantt): a round < or > at that edge scrolls to it --}}
                        <template x-if="r.kind === 'task' && tlOff(r.t)">
                            <button type="button" class="pointer-events-auto absolute top-1.5 z-10 grid size-6 place-items-center rounded-full border border-line bg-raised text-fg-3 shadow-sm hover:bg-hover hover:text-fg"
                                    :style="'left:' + (tlOff(r.t) < 0 ? tlVx + 8 : tlVx + tlVw - tabData.tlLeft - 32) + 'px'" @click="tlJump(r.t)"
                                    :aria-label="'Scroll to ' + r.t.title" :title="'Scroll to ' + r.t.title + ' (' + $store.tasks.fmtSpan(r.t) + ')'">
                                <span x-show="tlOff(r.t) < 0"><x-icon name="chevron-left" :size="14" /></span><span x-show="tlOff(r.t) > 0"><x-icon name="chevron-right" :size="14" /></span>
                            </button>
                        </template>
                        {{-- A milestone: a diamond on its due day; it only moves (no dots, no grips: drag the whole diamond in 2D) --}}
                        <template x-if="r.kind === 'task' && r.t.milestone && tlBar(r.t)">
                            <button type="button" :data-bar="r.t.id" :data-route="tlColor(r.t)" class="tl-ms group/bar pointer-events-auto absolute top-[9px] size-[18px]"
                                    :class="[r.t.status === 'done' && 'is-done', $store.tasks.isOverdue(r.t) && 'is-overdue', tlPreview?.ids?.includes(r.t.id) && 'is-dragging z-30', canOrder && tlHot === r.t.id && 'is-hot', (sel.includes(r.t.id) || pick === r.t.id || panel === r.t.id) && 'is-selected', tlCrit.ids.includes(r.t.id) && 'is-critical']"
                                    :style="'left:' + (tlBar(r.t).x - 9) + 'px' + (tlDragY(r.t) ? '; transform: translateY(' + tlDragY(r.t) + 'px)' : '')"
                                    @pointerdown="tlDown($event, r.t, 'move')" @click="tlOpen($event, r.t)" data-task-item @contextmenu="taskMenuAt($event, r.t)" @pointerenter="tlBarHot = r.t.id" @pointerleave="tlBarHot === r.t.id && (tlBarHot = null)" :aria-label="'Milestone ' + r.t.title + ', ' + $store.tasks.fmtDue(r.t.due) + '. Open details'">
                                <span class="tl-ms-shape"></span>
                                <span class="tl-ms-name pointer-events-none absolute top-1/2 left-9 -translate-y-1/2 whitespace-nowrap text-[12px] font-medium" :class="r.t.status === 'done' && 'text-fg-3 line-through'" x-text="r.t.title"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            {{-- Khi mọi nhóm đều đang ẩn ở view Gantt: hiện nút khôi phục rõ ràng ngay bảng trái --}}
            <div x-show="tabData.tlRows.length === 0 && tabData.tlHidden > 0" x-cloak class="flex h-12">
                <div data-tl-left class="sticky left-0 z-20 flex shrink-0 items-center gap-2 border-r border-b border-line bg-bg px-3 text-[13px] text-fg-2" :style="'width:' + tabData.tlLeft + 'px'">
                    <x-icon name="eye-off" :size="14" class="text-fg-3" /><span class="truncate">All groups hidden</span>
                    <button type="button" class="btn btn-sm ml-auto shrink-0" @click="showAllGroups()">Show all</button>
                </div>
            </div>

            {{-- "Add section" under the last group, like Asana (only when grouped by section); the new one goes last --}}
            <div x-show="tabData.tlBySection && canOrder" class="flex h-12">
                <div data-tl-left class="sticky left-0 z-20 flex shrink-0 items-center border-r border-line bg-bg pl-3" :style="'width:' + tabData.tlLeft + 'px'">
                    <button type="button" x-show="!newSection" class="flex items-center gap-2 text-[14px] font-semibold text-fg-3 hover:text-fg-2" @click="startSection(sections[sections.length - 1].id)"><x-icon name="plus" :size="15" />Add section</button>
                    <input x-show="newSection" x-cloak data-section-input x-model="draft" @keydown.enter.prevent="addSection()" @keydown.escape.stop="newSection = null; draft = ''" @blur="addSection()" placeholder="Section name, press Enter" aria-label="New section name" class="input mr-3">
                </div>
            </div>

            {{-- The rest of the height, below the last row: the chart's row lines go on to the bottom (Asana) --}}
            <div class="flex min-h-0 flex-1" aria-hidden="true">
                <div data-tl-left class="sticky left-0 z-20 shrink-0 border-r border-line bg-bg" :style="'width:' + tabData.tlLeft + 'px'"></div>
                <div class="shrink-0 bg-[repeating-linear-gradient(to_bottom,transparent_0_35px,var(--line)_35px_36px)]" :style="'width:' + tabData.tlWidth + 'px'"></div>
            </div>

            {{-- Menu chuột phải của thanh và dòng việc nay hợp nhất tại shared/task-context-menu.blade.php (2026-12-05) --}}

            {{-- The link being drawn, over the bars --}}
            <svg x-show="tlLink" class="pointer-events-none absolute inset-y-0 z-10 h-full overflow-visible" :style="{ left: tabData.tlLeft + 'px', width: tabData.tlWidth + 'px' }" aria-hidden="true">
                <line class="tl-temp" :x1="tlLink && tlLink.x1" :y1="tlLink && tlLink.y1" :x2="tlLink && tlLink.x2" :y2="tlLink && tlLink.y2"></line>
            </svg>
        </div>
    </div>
</div>
