@php
    // Lưới Timesheets dùng chung (modules/timesheet.js, sheet = grid()): trang Timesheets và tab Timesheets của dự án; nhóm theo
    // dự án (My tasks: giờ ghi qua Time tracking của My tasks), thu gọn được như Asana.
    $name = 'sticky left-0 z-10 w-64 min-w-64 max-md:w-36 max-md:min-w-36 pl-6 pr-3 max-md:pl-4 text-left';
    $day = 'w-24 min-w-20 px-1 text-center';
    $sum = 'w-24 min-w-20 pr-6 pl-2 text-right whitespace-nowrap num';
    $field = 'h-8 w-full rounded-md border border-line bg-transparent px-1 text-center text-[13px] num hover:border-line-strong focus:border-accent focus:bg-panel focus:outline-none';
@endphp
<template x-if="sheet && sheet.groups.length">
    <div class="overflow-x-auto border-y border-line" tabindex="0" role="region" aria-label="{{ $label }}">
        <table class="w-full border-separate border-spacing-0 text-[13px]">
            <thead class="text-[12px] text-fg-3">
                <tr>
                    <th scope="col" class="{{ $name }} h-12 bg-bg font-semibold">{{ $first }}</th>
                    <template x-for="d in sheet.days" :key="d.day">
                        <th scope="col" class="{{ $day }} h-12 font-semibold" :class="d.today && 'text-accent-text'" :aria-current="d.today ? 'date' : null"><span class="block" x-text="d.name"></span><span class="block font-normal num" x-text="d.date"></span></th>
                    </template>
                    <th scope="col" class="{{ $sum }} h-12 font-semibold">Total</th>
                </tr>
            </thead>
            <template x-for="p in sheet.groups" :key="p.key">
                <tbody>
                    <tr>
                        <th scope="rowgroup" class="{{ $name }} h-9 border-t border-line bg-panel font-semibold">
                            <button type="button" class="-ml-2 flex w-full min-w-0 items-center gap-2 rounded-md px-1 py-1 text-left hover:bg-hover" @click="shut[p.key] = !shut[p.key]" :aria-expanded="!shut[p.key]">
                                <x-icon name="chevron-down" :size="14" class="shrink-0 text-fg-3 transition-transform" ::class="shut[p.key] && '-rotate-90'" />
                                <span class="size-2.5 shrink-0 rounded-[3px]" :style="{ background: p.route ? 'var(--r' + p.route + ')' : 'var(--line-strong)' }"></span>
                                <span class="truncate" x-text="p.name" :title="p.name"></span>
                            </button>
                        </th>
                        <td :colspan="sheet.days.length" class="border-t border-line bg-panel"></td>
                        <td class="{{ $sum }} border-t border-line bg-panel font-semibold" x-text="fmt(p.total) || '–'"></td>
                    </tr>
                    <template x-for="r in p.rows" :key="r.key">
                        <tr x-show="!shut[p.key]">
                            <th scope="row" class="{{ $name }} h-11 border-t border-line bg-bg font-normal">
                                <a x-show="r.url" :href="r.url" class="block truncate hover:underline underline-offset-2" :class="r.done && 'text-fg-3'" x-text="r.title" :title="r.title"></a>
                                <span x-show="!r.url" class="block truncate text-fg-3" x-text="r.title" :title="r.title"></span>
                            </th>
                            <template x-for="(c, i) in r.cells" :key="c.day">
                                <td class="{{ $day }} h-11 border-t border-line">
                                    <template x-if="c.edit">
                                        <input type="text" class="{{ $field }}" autocomplete="off" :data-cell="r.task + '-' + c.day" :aria-label="r.title + ', ' + sheet.days[i].name + ' ' + sheet.days[i].date" placeholder="–"
                                               x-effect="paint($el, fmt(c.minutes))" @change="save($el, r, c.day, c.entries[0])" @keydown.enter="$el.blur()">
                                    </template>
                                    <template x-if="c.many">
                                        <x-popover panel-class="w-56 p-3" align="right">
                                            <x-slot:trigger>
                                                <button type="button" class="{{ $field }}" aria-haspopup="dialog" :aria-expanded="open" @click="toggle()"><span x-text="fmt(c.minutes)"></span><span class="sr-only" x-text="', ' + c.entries.length + ' entries, ' + r.title + ', ' + sheet.days[i].name + ' ' + sheet.days[i].date"></span></button>
                                            </x-slot:trigger>
                                            <div role="dialog" aria-label="Time entries" class="text-left">
                                                <p class="mb-2 text-[12px] font-semibold text-fg-3" x-text="c.entries.length + ' entries, ' + sheet.days[i].date"></p>
                                                <ul class="flex flex-col gap-2">
                                                    <template x-for="(e, n) in c.entries" :key="e.id">
                                                        <li><input type="text" class="input h-8 w-full num" autocomplete="off" :disabled="!e.can_update" :aria-label="'Entry ' + (n + 1)"
                                                                   x-effect="paint($el, fmt(e.minutes))" @change="save($el, r, c.day, e)" @keydown.enter="$el.blur()"></li>
                                                    </template>
                                                </ul>
                                                <p class="mt-2 text-[12px] text-fg-3" x-show="c.entries.some((e) => e.can_update)">Clear a time to delete it.</p>
                                            </div>
                                        </x-popover>
                                    </template>
                                    <span x-show="!c.edit && !c.many" class="num" :class="c.minutes ? '' : 'text-fg-3'" x-text="fmt(c.minutes)"></span>
                                </td>
                            </template>
                            <td class="{{ $sum }} h-11 border-t border-line" x-text="fmt(r.total) || '–'"></td>
                        </tr>
                    </template>
                </tbody>
            </template>
            <tfoot class="font-semibold">
                <tr>
                    <th scope="row" class="{{ $name }} h-11 border-t border-line-strong bg-bg">Total</th>
                    <template x-for="d in sheet.days" :key="d.day"><td class="{{ $day }} h-11 border-t border-line-strong num" x-text="fmt(d.total) || '–'"></td></template>
                    <td class="{{ $sum }} h-11 border-t border-line-strong" x-text="fmt(sheet.total) || '–'"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</template>
