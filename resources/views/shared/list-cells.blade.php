{{-- One cell per visible column of a List row, in the view's order. `t` is the row's task: a task, or a subtask under its parent (2026-11-22). Included by shared/task-view; uses its $cell, $trig and $item. --}}
<template x-for="c in tabData.listCols" :key="c.key">
    <div class="{{ $cell }}" data-edit role="cell">
        <template x-if="c.key === 'assignee'">
            <x-popover class="w-full min-w-0" panel-class="w-60 p-1">
                <x-slot:trigger>
                    <button type="button" class="{{ $trig }}" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" :disabled="!$store.tasks.canRestore(t)" aria-label="Assignee">
                        <x-avatar-js expr="t.assignee" :size="22" x-show="t.assignee" />
                        <span x-show="t.assignee" class="truncate" x-text="t.assignee"></span>
                        <span x-show="!t.assignee" class="inline-grid size-[22px] place-items-center rounded-full border border-dashed border-line-strong text-fg-3"><x-icon name="user" :size="12" /></span>
                    </button>
                </x-slot:trigger>
                <ul role="listbox" aria-label="Assignee">
                    <template x-for="n in $store.tasks.assignable(t.project)" :key="n">
                        <li><button type="button" role="option" :aria-selected="t.assignee === n" class="{{ $item }}" @click="$store.tasks.setAssignee(t, n); close()">
                            <x-avatar-js expr="n" :size="20" /><span x-text="n"></span><span class="ml-auto text-accent" x-show="t.assignee === n"><x-icon name="check" :size="14" /></span></button></li>
                    </template>
                    <li><button type="button" role="option" class="{{ $item }} text-fg-3" @click="$store.tasks.setAssignee(t, ''); close()"><x-icon name="user" :size="16" />Unassigned</button></li>
                </ul>
            </x-popover>
        </template>
        <template x-if="c.key === 'due'">
            <x-date-picker x-model="t.due" task="t" class="w-full">
                <x-slot:trigger>
                    <button type="button" class="group/cell flex h-8 w-full items-center gap-1.5 rounded px-1.5 text-left num enabled:hover:bg-hover" :class="$store.tasks.dueTone(t)" :disabled="!$store.tasks.canRestore(t)" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog">
                        <span class="sr-only">Due date</span>
                        <span x-show="value" class="truncate" x-text="$store.tasks.fmtSpan(t)"></span>
                        <x-icon name="calendar" :size="14" class="text-fg-3 opacity-0 group-hover/cell:opacity-100 group-focus-visible/cell:opacity-100" x-show="!value" />
                    </button>
                </x-slot:trigger>
            </x-date-picker>
        </template>
        {{-- Planned (My tasks): the next time block from Schedule, or Missed. Bấm thì mở bộ chọn ngày/giờ kế hoạch
             ngay tại ô (như ở panel), không chuyển sang Schedule. Việc không tự lên kế hoạch được (không phải của
             mình, đã xong) chỉ hiện nhãn. A milestone is a date to reach, so it has none. --}}
        <template x-if="c.key === 'plan' && !t.milestone">
            <div class="w-full min-w-0">
                <template x-if="t.assignee === $store.tasks.me && t.status !== 'done'">
                    <x-date-picker :time="true" :past="false" plan-task="t" x-model="t.planned" max="$store.tasks.maxPlanDay(t)" placeholder="Planned date" class="w-full min-w-0">
                        <x-slot:trigger>
                            <button type="button" class="group/cell flex h-8 w-full min-w-0 items-center gap-1.5 rounded px-1.5 text-left num hover:bg-hover" :class="$store.tasks.plan(t).missed ? 'text-danger' : 'text-fg-2'" @click.stop="toggle()" :aria-expanded="open" :title="$store.tasks.plan(t).hint || 'Not planned'" :aria-label="'Planned: ' + ($store.tasks.plan(t).hint || 'not planned')">
                                <x-icon name="calendar-x" :size="14" x-show="$store.tasks.plan(t).missed" />
                                <span class="truncate" x-text="$store.tasks.plan(t).label || (t.planned ? $store.tasks.fmtDue(t.planned) : '')"></span>
                                <x-icon name="calendar-plus" :size="14" class="text-fg-3 opacity-0 group-hover/cell:opacity-100 group-focus-visible/cell:opacity-100" x-show="!$store.tasks.plan(t).label && !t.planned" />
                            </button>
                        </x-slot:trigger>
                    </x-date-picker>
                </template>
                <template x-if="!(t.assignee === $store.tasks.me && t.status !== 'done')">
                    <span class="flex h-8 min-w-0 items-center gap-1.5 px-1.5 num" :class="$store.tasks.plan(t).missed ? 'text-danger' : 'text-fg-2'" :title="$store.tasks.plan(t).hint || ''">
                        <x-icon name="calendar-x" :size="14" x-show="$store.tasks.plan(t).missed" /><span class="truncate" x-text="$store.tasks.plan(t).label"></span>
                    </span>
                </template>
            </div>
        </template>
        {{-- Estimated time (Đợt 17, G4): popup chung với panel và Planner; ai sửa được việc thì sửa được, trừ khi cột bị khóa --}}
        <template x-if="c.key === 'estimate'">
            <div class="w-full min-w-0">
                <template x-if="$store.tasks.canEstimate(t)">
                    <x-estimate-picker class="w-full min-w-0" align="left">
                        <x-slot:trigger>
                            <button type="button" class="group/cell flex h-8 w-full min-w-0 items-center gap-1.5 rounded px-1.5 text-left num text-fg-2 hover:bg-hover" @click.stop="toggle(); $nextTick(() => $refs.estIn?.select())" :aria-expanded="open" aria-haspopup="dialog">
                                <span class="sr-only">Estimated time</span>
                                <span class="truncate" x-text="$store.tasks.fmtMins(rolled(t, 'estimate'))"></span>
                                <x-icon name="hourglass" :size="14" class="text-fg-3 opacity-0 group-hover/cell:opacity-100 group-focus-visible/cell:opacity-100" x-show="!t.estimate" />
                            </button>
                        </x-slot:trigger>
                    </x-estimate-picker>
                </template>
                <template x-if="!$store.tasks.canEstimate(t)">
                    <span class="flex h-8 items-center px-1.5 num text-fg-3" x-text="$store.tasks.fmtMins(rolled(t, 'estimate'))" :title="$store.tasks.colLocked(t.project, 'estimate') ? $store.tasks.colHint(t.project, 'estimate') : null"></span>
                </template>
            </div>
        </template>
        {{-- Actual time (BR07.01, BR07.02) như Asana: rê hiện ▷ (Start timer) bên trái, ∨ bên phải; đồng hồ đang chạy ở việc này thì chỉ còn chấm đỏ
             + thời gian, bấm là dừng. Việc cha đang thu gọn cộng giờ việc con (rolled). Người xem cũng mở được để đọc. --}}
        <template x-if="c.key === 'actual' && $store.tasks.timed(t)">
            <x-time-entries class="w-full min-w-0" align="left">
                <x-slot:trigger>
                    <div class="group/cell flex h-8 w-full min-w-0 items-center rounded px-1" :class="!$store.timer.on(t) && 'hover:bg-hover'">
                        <template x-if="$store.timer.on(t)">
                            <button type="button" class="flex h-6 shrink-0 items-center gap-1.5 rounded-full px-1.5 font-semibold num text-fg hover:bg-hover" @click.stop="$store.timer.stop()" :disabled="$store.timer.busy" title="Stop timer">
                                <x-timer-dot /><span class="sr-only">Stop timer,</span><span x-text="$store.timer.elapsed"></span>
                            </button>
                        </template>
                        <template x-if="!$store.timer.on(t)">
                            <div class="contents">
                                <button type="button" x-show="$store.tasks.canLog(t)" class="grid size-6 shrink-0 place-items-center rounded-full text-fg-3 opacity-0 hover:text-fg focus-visible:opacity-100 group-hover/cell:opacity-100 pointer-coarse:opacity-100" @click.stop="$store.timer.start(t)" :disabled="$store.timer.busy" :aria-label="'Start timer for ' + t.title" title="Start timer"><x-icon name="circle-play" :size="16" /></button>
                                <button type="button" class="flex h-8 min-w-0 flex-1 items-center gap-1 px-1 text-left num" :class="rolled(t, 'estimate') && rolled(t, 'actual') > rolled(t, 'estimate') ? 'text-danger' : 'text-fg-2'" @click.stop="toggle()" :aria-expanded="open" aria-haspopup="dialog" :title="rolled(t, 'estimate') && rolled(t, 'actual') > rolled(t, 'estimate') ? $store.tasks.fmtMins(rolled(t, 'actual') - rolled(t, 'estimate')) + ' over the estimate' : null">
                                    <span class="sr-only">Actual time</span>
                                    <span class="ml-auto truncate" x-text="$store.tasks.fmtSpent(rolled(t, 'actual'))"></span>
                                    <x-icon name="chevron-down" :size="14" class="shrink-0 text-fg-3 opacity-0 group-hover/cell:opacity-100" />
                                </button>
                            </div>
                        </template>
                    </div>
                </x-slot:trigger>
            </x-time-entries>
        </template>
        {{-- Projects: the project of the task (a subtask's is its parent's and cannot change), empty for a personal task --}}
        <template x-if="c.key === 'projects'">
            <x-popover class="w-full min-w-0" panel-class="w-64 p-1">
                <x-slot:trigger>
                    <button type="button" class="{{ $trig }}" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" :disabled="!!t.parent || !$store.tasks.canRestore(t)" :title="t.parent ? 'A subtask stays in the project of its parent task' : ''">
                        <span class="sr-only">Projects</span>{{-- tên nút gồm cả chữ đang hiện (WCAG 2.5.3), không dùng aria-label --}}
                        <span x-show="t.project" class="inline-flex h-6 min-w-0 items-center gap-2 rounded-md bg-raised px-2" :data-route="$store.tasks.route(t.project)"><span class="dot-route shrink-0"></span><span class="truncate" x-text="$store.tasks.pname(t.project)"></span></span>
                    </button>
                </x-slot:trigger>
                <ul role="listbox" aria-label="Projects">
                    <li><button type="button" role="option" :aria-selected="!t.project" class="{{ $item }}" @click="$store.tasks.setProject(t, ''); close()"><x-icon name="lock" :size="15" class="text-fg-3" />Only me<span class="ml-auto text-accent" x-show="!t.project"><x-icon name="check" :size="14" /></span></button></li>
                    <template x-for="p in $store.tasks.projects" :key="p.code">
                        <li><button type="button" role="option" :aria-selected="t.project === p.code" class="{{ $item }}" :data-route="p.route" @click="$store.tasks.setProject(t, p.code); close()"><span class="dot-route"></span><span class="truncate" x-text="p.name"></span><span class="ml-auto text-accent" x-show="t.project === p.code"><x-icon name="check" :size="14" /></span></button></li>
                    </template>
                </ul>
            </x-popover>
        </template>
        {{-- Task visibility (read only, follows Projects): See parent, Only me or Project members --}}
        <template x-if="c.key === 'visibility'">
            <span class="flex min-w-0 items-center gap-1.5 px-1.5 text-fg-2" :title="t.parent ? 'Visible to people who can see its parent task' : t.project ? 'Visible to the members of ' + $store.tasks.pname(t.project) : 'Only you can see this task'">
                <x-icon-js expr="t.parent ? 'git-branch' : t.project ? 'users' : 'lock'" :size="14" class="shrink-0 text-fg-3" /><span class="truncate" x-text="$store.tasks.visibility(t)"></span>
            </span>
        </template>
        <template x-if="c.key === 'createdBy'">
            <span class="flex min-w-0 items-center gap-2 px-1.5"><x-avatar-js expr="t.createdBy" :size="20" /><span class="truncate text-fg-2" x-text="t.createdBy"></span></span>
        </template>
        <template x-if="c.key === 'created'"><span class="px-1.5 text-fg-2 num" x-text="$store.tasks.fmtDue(t.createdAt.slice(0, 10))"></span></template>
        <template x-if="c.key === 'modified'"><span class="truncate px-1.5 text-fg-2 num" x-text="$store.tasks.fmtWhen(new Date(t.updatedAt))"></span></template>
        <template x-if="c.key === 'completed'"><span class="px-1.5 text-fg-2 num" x-text="$store.tasks.fmtDue(t.completedAt.slice(0, 10))"></span></template>
        {{-- 2026-11-29 (như Asana): thêm tệp ngay ở cột, rê chuột thấy +, bấm mở menu 4 lựa chọn như panel việc (x-attach-menu), hoặc thả
             tệp vào ô; xem, tải, xóa vẫn ở panel việc. Người Chỉ xem chỉ thấy số tệp. --}}
        <template x-if="c.key === 'files'">
            <div class="group/files flex w-full min-w-0" x-data="{ over: false }"
                 @dragover="$store.tasks.canDoc(t.project) && $event.dataTransfer.types.includes('Files') && ($event.preventDefault(), $event.stopPropagation(), over = true)" @dragleave="over = false"
                 @drop="$store.tasks.canDoc(t.project) && $event.dataTransfer.files.length && ($event.preventDefault(), $event.stopPropagation(), over = false, $store.tasks.upload(t, $event.dataTransfer.files))">
                <x-attach-menu owner="t" class="w-full min-w-0">
                    <x-slot:trigger>
                        <button type="button" class="{{ $trig }}" :class="over && 'ring-2 ring-accent'" :disabled="!$store.tasks.canDoc(t.project)" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Add an attachment to ' + t.title" title="Add an attachment (or drop files here)">
                            <span x-show="t.files.length" class="flex items-center gap-1.5 text-fg-2 num"><x-icon name="paperclip" :size="14" class="text-fg-3" /><span x-text="t.files.length"></span></span>
                            <span x-show="$store.tasks.canDoc(t.project)" class="ml-auto text-fg-3 opacity-0 group-hover/files:opacity-100 group-focus-within/files:opacity-100"><x-icon name="plus" :size="14" /></span>
                        </button>
                    </x-slot:trigger>
                </x-attach-menu>
            </div>
        </template>
        <template x-if="c.key === 'blockedBy'"><x-dep-chips list="$store.tasks.blockers(t)" bad="$store.tasks.conflict(t, b)" class="px-1" /></template>
        <template x-if="c.key === 'blocking'"><x-dep-chips list="$store.tasks.blocking(t)" bad="$store.tasks.conflict(b, t)" class="px-1" /></template>
        {{-- a milestone is not work: no story points --}}
        <template x-if="c.field && !(t.milestone && c.field.system === 'points')"><x-field-value field="c.field" task="t" /></template>
    </div>
</template>
