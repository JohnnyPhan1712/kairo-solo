@php
    // Lưới My timesheet như Asana (modules/timesheet.js, sheet = grid()): trang Timesheets và tab Timesheets của dự án. Nhóm theo dự án
    // (tổng từng ngày, Billable time, Total time; "…" Remove project), dòng việc, General work on project, + Add task mỗi nhóm; bấm ô mở
    // popup lần ghi (sheetCell). Dòng tổng cuối không nhãn.
    $name = 'sticky left-0 z-10 has-[[aria-expanded=true]]:z-30 pl-6 pr-2 max-md:pl-4 text-left';
    // như Asana: đường kẻ dọc giữa các cột, tiêu đề cột canh trái, số canh phải
    $day = 'border-l border-line px-1 text-right';
    $sum = 'border-l border-line px-3 text-right whitespace-nowrap num';
    $head = 'border-l border-line px-3 text-left font-normal whitespace-nowrap';
    $btn = 'group/cell relative flex h-7 w-full items-center justify-end rounded-md pr-2 text-[13px] num hover:bg-hover disabled:pointer-events-none aria-expanded:bg-accent-soft aria-expanded:ring-1 aria-expanded:ring-accent';
    $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover disabled:text-fg-3 disabled:hover:bg-transparent';
@endphp
<template x-if="sheet && sheet.groups.length">
    <div class="overflow-x-auto" tabindex="0" role="region" aria-label="{{ $label }}">
        {{-- table-fixed: cột tên 32% (điện thoại 192px để còn thấy cột ngày), các cột ngày, Billable, Total chia đều phần còn lại (tối thiểu 96px); hẹp hơn thì cuộn ngang --}}
        <table class="w-full table-fixed border-separate border-spacing-0 text-[13px]" :style="{ minWidth: 240 + sheet.days.length * 96 + 208 + 'px' }">
            <colgroup>
                <col class="w-[32%] max-md:w-48">
                <template x-for="d in sheet.days" :key="d.day"><col></template>
                <col><col>
            </colgroup>
            <thead class="text-[12px] text-fg-3">
                <tr>
                    <th scope="col" class="{{ $name }} h-9 border-y border-line bg-bg font-normal">Name</th>
                    <template x-for="d in sheet.days" :key="d.day">
                        <th scope="col" class="{{ $head }} h-9 border-y" :class="d.today && 'border-t-2 border-t-accent'" :aria-current="d.today ? 'date' : null" x-text="d.label"></th>
                    </template>
                    <th scope="col" class="{{ $head }} h-9 border-y">Billable time</th>
                    <th scope="col" class="{{ $head }} h-9 border-y border-r">Total time</th>
                </tr>
            </thead>
            <template x-for="g in sheet.groups" :key="g.key">
                <tbody>
                    <tr class="group/proj">
                        <th scope="rowgroup" class="{{ $name }} h-9 border-b border-line bg-bg text-[13px] font-normal">
                            <div class="-ml-2 flex min-w-0 items-center gap-1.5">
                                <button type="button" class="grid size-6 shrink-0 place-items-center rounded text-fg-3 hover:bg-hover" @click="shut[g.key] = !shut[g.key]" :aria-expanded="!shut[g.key]" :aria-label="(shut[g.key] ? 'Expand ' : 'Collapse ') + g.name">
                                    <x-icon name="chevron-down" :size="14" class="transition-transform" ::class="shut[g.key] && '-rotate-90'" />
                                </button>
                                <span class="size-3 shrink-0 rounded-[3px]" :style="{ background: g.route ? 'var(--r' + g.route + ')' : 'var(--line-strong)' }"></span>
                                <span class="truncate" x-text="g.name" :title="g.name"></span>
                                <span class="ml-auto flex shrink-0 opacity-0 group-hover/proj:opacity-100 focus-within:opacity-100 pointer-coarse:opacity-100">
                                    <template x-if="editable && g.id !== null">
                                        <x-popover panel-class="w-64 p-1" align="right">
                                            <x-slot:trigger><button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Options for ' + g.name"><x-icon name="ellipsis" :size="14" /></button></x-slot:trigger>
                                            <div role="menu">
                                                <button type="button" role="menuitem" class="{{ $item }}" :disabled="!g.removable" @click="close(); removeRow(g.id)" :title="g.removable ? '' : 'Delete the time logged on this project this week first'">
                                                    <x-icon name="trash-2" :size="14" />Remove project from timesheet</button>
                                            </div>
                                        </x-popover>
                                    </template>
                                    <a x-show="g.url" :href="g.url" class="btn btn-quiet btn-icon btn-sm" :aria-label="'Open ' + g.name" title="Open project"><x-icon name="chevron-right" :size="14" /></a>
                                </span>
                            </div>
                        </th>
                        <template x-for="(m, i) in g.days" :key="i"><td class="{{ $day }} h-9 border-b pr-3 num" x-text="hm(m)"></td></template>
                        <td class="{{ $sum }} h-9 border-b font-semibold" x-text="hm(g.billable)"></td>
                        <td class="{{ $sum }} h-9 border-b border-r font-semibold" x-text="hm(g.total)"></td>
                    </tr>
                    <template x-for="r in g.rows" :key="r.key">
                        <tr x-show="!shut[g.key]" class="group/row">
                            <th scope="row" class="{{ $name }} h-9 border-b border-line bg-bg font-normal">
                                <div class="flex min-w-0 items-center gap-2 pl-6 max-md:pl-2">
                                    <span x-show="r.kind !== 'general'" class="shrink-0 text-fg-3" :class="{ 'text-success': r.done || r.milestone }" aria-hidden="true">
                                        <template x-if="r.kind === 'task' && r.milestone"><x-icon name="diamond" :size="14" /></template>
                                        <template x-if="r.kind === 'task' && !r.milestone"><x-icon name="circle-check" :size="14" /></template>
                                        <template x-if="r.kind === 'gone' || r.kind === 'hidden'"><x-icon name="circle-dashed" :size="14" /></template>
                                    </span>
                                    <template x-if="r.kind === 'task'">
                                        <a :href="r.url" class="truncate text-[13px] hover:text-accent-text hover:underline underline-offset-2" @click="openTask(r, $event)" x-text="r.title" :title="r.title"></a>
                                    </template>
                                    <template x-if="r.kind !== 'task'"><span class="truncate text-[13px] text-fg-3" x-text="r.title" :title="r.title"></span></template>
                                    <span class="ml-auto flex shrink-0 opacity-0 group-hover/row:opacity-100 focus-within:opacity-100 pointer-coarse:opacity-100">
                                        <template x-if="editable && r.kind === 'task'">
                                            <x-popover panel-class="w-64 p-1" align="right">
                                                <x-slot:trigger><button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Options for ' + r.title"><x-icon name="ellipsis" :size="14" /></button></x-slot:trigger>
                                                <div role="menu">
                                                    <button type="button" role="menuitem" class="{{ $item }}" :disabled="!r.removable" @click="close(); removeRow(g.id, r.task)" :title="r.removable ? '' : 'Delete the time logged on this task this week first'">
                                                        <x-icon name="trash-2" :size="14" />Remove task from timesheet</button>
                                                </div>
                                            </x-popover>
                                        </template>
                                        <a x-show="r.url" :href="r.url" class="btn btn-quiet btn-icon btn-sm" @click="openTask(r, $event)" :aria-label="'Open ' + r.title" title="Open task"><x-icon name="chevron-right" :size="14" /></a>
                                    </span>
                                </div>
                            </th>
                            <template x-for="(c, i) in r.cells" :key="c.day">
                                <td class="{{ $day }} h-9 border-b">
                                    <x-popover stay panel-class="w-[420px] max-w-[calc(100vw-1rem)] px-4 py-3" align="right" :extra-h="110">
                                        <x-slot:trigger>
                                            <button type="button" class="{{ $btn }}" :disabled="!c.open" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog"
                                                    :aria-label="(c.minutes ? hm(c.minutes) : 'No time') + ', ' + r.title + ', ' + sheet.days[i].label">
                                                <span x-text="c.minutes ? hm(c.minutes) : ''"></span>
                                                <x-icon x-show="!c.minutes && c.open && editable" name="plus" :size="14" class="text-fg-3 opacity-0 group-hover/cell:opacity-100" />
                                            </button>
                                        </x-slot:trigger>
                                        <template x-if="open">
                                            @include('timesheets.partials.cell')
                                        </template>
                                    </x-popover>
                                </td>
                            </template>
                            <td class="{{ $sum }} h-9 border-b" x-text="hm(r.billable)"></td>
                            <td class="{{ $sum }} h-9 border-b border-r" x-text="hm(r.total)"></td>
                        </tr>
                    </template>
                    <tr x-show="!shut[g.key] && editable && g.id !== null">
                        <th scope="row" class="{{ $name }} h-9 border-b border-line bg-bg font-normal">
                            <x-popover panel-class="w-80 max-w-[calc(100vw-1rem)] p-2">
                                <x-slot:trigger>
                                    <button type="button" class="ml-6 flex h-7 items-center gap-1.5 rounded-md px-2 text-fg-3 hover:bg-hover hover:text-fg max-md:ml-2" aria-haspopup="dialog" :aria-expanded="open"
                                            @click="toggle(); open && (findQ = '', found = null, find(g), $nextTick(() => $el.closest('[x-data]').querySelector('input')?.focus()))"><x-icon name="plus" :size="14" />Add task</button>
                                </x-slot:trigger>
                                <div role="dialog" :aria-label="'Add a task of ' + g.name">
                                    <input type="search" class="input h-8 w-full" placeholder="Find a task" aria-label="Find a task" x-model="findQ" @input.debounce.250ms="find(g)">
                                    <p class="mt-2 px-2 text-[12px] font-semibold text-fg-3" x-text="'Tasks in ' + (g.id === 'my' ? 'My tasks' : 'project')"></p>
                                    <ul class="mt-1 max-h-64 overflow-y-auto" aria-label="Tasks">
                                        <template x-for="t in found || []" :key="t.id">
                                            <li><button type="button" class="{{ $item }}" @click="close(); addRow(g.id, t.id)">
                                                <x-icon name="circle-check" :size="14" class="shrink-0 text-fg-3" /><span class="min-w-0 flex-1 truncate" x-text="t.title"></span><span x-show="t.assignee" class="max-w-24 shrink-0 truncate text-[12px] text-fg-3" x-text="t.assignee"></span></button></li>
                                        </template>
                                    </ul>
                                    <p x-show="found && !found.length" class="px-2 py-3 text-[13px] text-fg-3">No tasks you can log time on.</p>
                                </div>
                            </x-popover>
                        </th>
                        <td :colspan="sheet.days.length + 2" class="border-b border-r border-line"></td>
                    </tr>
                </tbody>
            </template>
            <tfoot class="font-semibold">
                <tr>
                    <th scope="row" class="{{ $name }} h-12 bg-bg"><span class="sr-only">Total</span></th>
                    <template x-for="d in sheet.days" :key="d.day"><td class="h-12 px-3 text-right num" x-text="hm(d.total)"></td></template>
                    <td class="h-12 px-3 text-right num" x-text="hm(sheet.billable)"></td>
                    <td class="h-12 px-3 text-right num" x-text="hm(sheet.total)"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</template>
