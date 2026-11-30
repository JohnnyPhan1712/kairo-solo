{{-- WORKLOAD (BR113, như tab Workload của Asana đo bằng Estimated time, cột theo tuần): Total hours, mỗi người một hàng (sức chứa
     là tổng giờ làm việc một tuần; vượt thì tô đỏ), Unassigned; mở hàng để xem việc góp vào. "No due date", "No estimate" mở danh
     sách bên phải như "No date" của Asana. Nằm trong taskView; modules/workload.js. --}}
<template x-if="type === 'workload'">
    <div class="flex min-h-0 flex-1 flex-col" x-data="workload(code)">
        <div class="flex h-12 shrink-0 items-center gap-1 border-b border-line px-6 max-md:px-4" role="toolbar" aria-label="Workload tools">
            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="shift(-1)" aria-label="Previous week"><x-icon name="chevron-left" :size="16" /></button>
            <button type="button" class="btn btn-quiet btn-sm" @click="shift(0)">Today</button>
            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="shift(1)" aria-label="Next week"><x-icon name="chevron-right" :size="16" /></button>
            <span class="ml-3 text-[12px] text-fg-3 max-sm:hidden">Estimated time by week, against each person's working hours</span>
            <div class="ml-auto flex items-center gap-1">
                <button type="button" class="qa-btn" :data-set="side === 'undated' ? '' : null" @click="side = side === 'undated' ? null : 'undated'" :aria-expanded="side === 'undated'" aria-controls="wl-side"><span class="num" x-text="'No due date (' + (data?.undated.length ?? 0) + ')'"></span></button>
                <button type="button" class="qa-btn" :data-set="side === 'unestimated' ? '' : null" @click="side = side === 'unestimated' ? null : 'unestimated'" :aria-expanded="side === 'unestimated'" aria-controls="wl-side"><span class="num" x-text="'No estimate (' + (data?.unestimated.length ?? 0) + ')'"></span></button>
            </div>
        </div>
        <div class="flex min-h-0 flex-1">
            <div class="min-h-0 min-w-0 flex-1 overflow-auto pb-24">
                <p x-show="error" x-cloak role="alert" class="px-6 py-8 text-[13px]"><span x-text="error"></span> <button type="button" class="text-accent-text hover:underline" @click="load()">Try again</button></p>
                <p x-show="!data && !error" class="px-6 py-8 text-[13px] text-fg-3" aria-busy="true">Loading…</p>
                <template x-if="data">
                    <table class="w-full min-w-[760px] table-fixed border-collapse text-[13px]">
                        <caption class="sr-only">Estimated time of open tasks per person and week</caption>
                        <thead>
                            <tr class="h-10 border-b border-line text-[12px] text-fg-3">
                                <th scope="col" class="sticky left-0 z-10 w-60 bg-bg px-6 text-left font-normal max-md:px-4">Person</th>
                                <template x-for="w in data.weeks" :key="w">
                                    <th scope="col" class="px-1 text-left font-normal" :class="w === thisWeek && 'text-accent-text font-semibold'" :aria-current="w === thisWeek ? 'date' : null" x-text="week(w)"></th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="h-11 border-b border-line">
                                <th scope="row" class="sticky left-0 z-10 bg-bg px-6 text-left font-semibold max-md:px-4"><span class="flex items-center gap-2"><x-icon name="hourglass" :size="15" class="text-fg-3" />Total hours</span></th>
                                <template x-for="(m, i) in total" :key="i"><td class="num px-1 text-fg-2" x-text="hours(m)"></td></template>
                            </tr>
                        </tbody>
                        <template x-for="p in data.people" :key="p.id ?? 'none'">
                                <tbody>
                                    <tr class="h-14 border-b border-line">
                                        <th scope="row" class="sticky left-0 z-10 bg-bg px-6 text-left font-normal max-md:px-4">
                                            <button type="button" class="flex w-full min-w-0 items-center gap-2 text-left" @click="open[p.id ?? 'none'] = !open[p.id ?? 'none']" :aria-expanded="!!open[p.id ?? 'none']" :disabled="!p.tasks.length">
                                                <x-icon name="chevron-right" :size="14" class="text-fg-3 transition-transform" x-bind:class="[open[p.id ?? 'none'] && 'rotate-90', !p.tasks.length && 'invisible']" />
                                                <template x-if="p.id"><x-avatar-js expr="p.name" :size="22" /></template>
                                                <span class="min-w-0">
                                                    <span class="block truncate font-semibold" x-text="p.name"></span>
                                                    <span class="block text-[12px] text-fg-3" x-text="p.capacity === null ? (p.id === null ? 'No capacity' : 'No working hours set') : (hours(p.capacity) || '0h') + ' a week'"></span>
                                                </span>
                                            </button>
                                        </th>
                                        <template x-for="(m, i) in p.load" :key="i">
                                            <td class="px-1 py-1.5 align-middle" :title="tip(p, i)">
                                                <span class="sr-only" x-text="tip(p, i)"></span>
                                                <div class="relative h-9 overflow-hidden rounded-md bg-raised" aria-hidden="true" :class="over(p, i) && 'ring-1 ring-[var(--danger)]'">
                                                    <div class="absolute inset-x-0 bottom-0" :class="over(p, i) ? 'bg-[color-mix(in_oklch,var(--danger)_35%,transparent)]' : 'bg-accent-soft'" :style="`height: ${over(p, i) ? 100 : fill(p, i)}%`"></div>
                                                    <span class="num relative flex h-full items-center justify-center text-[12px]" :class="over(p, i) ? 'font-semibold text-danger' : 'text-fg-2'" x-text="hours(m)"></span>
                                                    <span x-show="p.away[i]" class="absolute right-1 top-0.5 text-fg-3"><x-icon name="bell-off" :size="11" /></span>
                                                </div>
                                            </td>
                                        </template>
                                    </tr>
                                    <template x-for="t in (open[p.id ?? 'none'] ? p.tasks : [])" :key="t.id">
                                        <tr class="h-9 border-b border-line bg-panel">
                                            <th scope="row" class="sticky left-0 z-10 bg-panel py-1 pl-14 pr-3 text-left font-normal">
                                                <button type="button" class="block w-full truncate text-left hover:underline" @click="panel = t.id" x-text="t.title" :title="t.title + ' · ' + hours(t.estimate)"></button>
                                            </th>
                                            <template x-for="(m, i) in t.load" :key="i"><td class="num px-1 text-[12px] text-fg-3" x-text="hours(m)"></td></template>
                                        </tr>
                                    </template>
                                </tbody>
                        </template>
                    </table>
                </template>
                <template x-if="data && !data.people.some((p) => p.tasks.length)">
                    <div><x-empty icon="gauge" title="No estimated work in these weeks"><span class="text-[13px] text-fg-3">Give open tasks a due date and an estimated time to see how busy each person is.</span></x-empty></div>
                </template>
            </div>
            <aside id="wl-side" x-show="side" x-cloak class="flex w-72 shrink-0 flex-col border-l border-line" :aria-label="side === 'undated' ? 'Tasks with no due dates' : 'Tasks with no estimated time'">
                <div class="flex h-11 shrink-0 items-center gap-2 border-b border-line px-4">
                    <h2 class="text-[14px] font-semibold" x-text="side === 'undated' ? 'Tasks with no due dates' : 'Tasks with no estimated time'"></h2>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="side = null" aria-label="Close"><x-icon name="x" :size="15" /></button>
                </div>
                <p class="px-4 pt-3 text-[12px] text-fg-3" x-text="side === 'undated' ? 'They are not counted. Give them a due date to place them in a week.' : 'They are not counted. Give them an estimated time.'"></p>
                <ul class="flex min-h-0 flex-1 flex-col gap-1.5 overflow-y-auto p-3">
                    <template x-for="t in (side ? data?.[side] || [] : [])" :key="t.id">
                        <li><button type="button" class="w-full truncate rounded-md border border-line bg-panel px-2 py-1.5 text-left text-[13px] hover:border-fg-3" @click="panel = t.id" x-text="t.title"></button></li>
                    </template>
                    <li x-show="side && !(data?.[side] || []).length" class="text-[13px] text-fg-3">None. Every open task is counted.</li>
                </ul>
            </aside>
        </div>
    </div>
</template>
