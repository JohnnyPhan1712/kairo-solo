{{-- Time review như Asana: mỗi người mình duyệt, hoặc xem được ở dự án mình làm chủ, một thẻ (gồm mình khi làm chủ; người đã có người duyệt khác: chỉ xem): View timesheet, ô trạng thái (review-actions), Billable
     time, Total time, dự án × ngày. Thanh công cụ ở review-bar, panel Options ở review-options. reviewCards() ở modules/timesheet.js. --}}
@php
    // như Asana: tiêu đề cột canh trái, số canh phải; kẻ dọc chỉ ở các dòng dự án, dòng tổng không kẻ dọc
    $head = 'h-10 border-b border-line px-3 text-left font-normal whitespace-nowrap';
    $cell = 'h-11 border-b border-l border-line px-3 text-right whitespace-nowrap num';
    $sum = 'h-12 px-3 text-right whitespace-nowrap num';
@endphp
<p x-show="!review && !error" class="py-5 text-[13px] text-fg-3" aria-busy="true">Loading…</p>
<template x-if="cards && !cards.length"><div><x-empty icon="users" title="No timesheets to show"><span class="text-[13px] text-fg-3" x-show="rv.status.length || rv.who.length">Clear the filters to see everyone.</span></x-empty></div></template>
<template x-for="p in cards || []" :key="p.id">
    <section class="rounded-lg border border-line bg-panel" :aria-label="'Timesheet of ' + p.name">
        <div class="flex flex-wrap items-center gap-3 px-4 py-3">
            <button type="button" class="grid size-6 place-items-center rounded text-fg-3 hover:bg-hover" @click="opened[p.id] = !cardOpen(p)" :aria-expanded="cardOpen(p)" :aria-label="'Projects of ' + p.name">
                <x-icon name="chevron-down" :size="14" class="transition-transform" ::class="!cardOpen(p) && '-rotate-90'" />
            </button>
            <x-avatar-js expr="p.name" :size="28" />
            <h3 class="min-w-0 truncate text-[15px] font-semibold" x-text="p.name + (p.me ? ' (you)' : '')"></h3>
            <button type="button" class="shrink-0 text-[13px] text-fg-3 hover:text-fg hover:underline underline-offset-2" @click="tab = 'mine'; go(week, p.id)" :aria-label="'View timesheet of ' + p.name">View timesheet</button>
            <div class="ml-auto flex items-center gap-6 whitespace-nowrap max-md:ml-0 max-md:gap-4">
                <template x-if="p.can_review"><div>@include('timesheets.partials.review-actions', ['person' => 'p.id', 'status' => 'p.status', 'elsewhere' => 'p.elsewhere'])</div></template>
                <span x-show="!p.can_review" class="text-[13px] font-semibold" :class="{ 'text-accent-text': p.status === 'submitted', 'text-success': p.status === 'approved', 'text-danger': p.status === 'rejected' }" title="Another reviewer approves this timesheet" x-text="statusLabel(p.status)"></span>
                <span class="border-l border-line pl-6 text-[12px] max-md:border-l-0 max-md:pl-0 text-fg-3">Billable time<span class="block text-[15px] font-semibold text-fg num" x-text="hm(p.billable)"></span></span>
                <span class="text-[12px] text-fg-3">Total time<span class="block text-[15px] font-semibold text-fg num" x-text="hm(p.total)"></span></span>
            </div>
        </div>
        <p x-show="cardOpen(p) && (p.note || p.review_note)" class="px-4 pb-2 text-[13px] text-fg-2">
            <span x-show="p.note" class="block" x-text="'Note from ' + p.name + ': ' + p.note"></span>
            <span x-show="p.review_note" class="block" x-text="'Review note: ' + p.review_note"></span>
        </p>
        <div x-show="cardOpen(p)" class="overflow-x-auto" tabindex="0" role="region" :aria-label="'Time of ' + p.name + ' by project and day'">
            <p x-show="!p.projects.length" class="px-4 py-3 text-[13px] text-fg-3">No time this week.</p>
            <table x-show="p.projects.length" class="w-full table-fixed border-separate border-spacing-0 text-[13px]" :style="{ minWidth: 240 + reviewDays.length * 96 + 208 + 'px' }">
                <colgroup><col class="w-[35%]"><template x-for="d in reviewDays" :key="d.day"><col></template><col><col></colgroup>
                <thead class="text-fg-3">
                    <tr>
                        <th scope="col" class="{{ $head }} pl-4">Project name</th>
                        <template x-for="d in reviewDays" :key="d.day"><th scope="col" class="{{ $head }}" x-text="d.label"></th></template>
                        <th scope="col" class="{{ $head }}">Billable time</th>
                        <th scope="col" class="{{ $head }}">Total time</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="r in p.projects" :key="r.id">
                        <tr>
                            <th scope="row" class="h-11 border-b border-line pl-4 pr-2 text-left text-[14px] font-normal"><span class="flex min-w-0 items-center gap-2"><span class="size-3 shrink-0 rounded-[3px]" :style="{ background: r.route ? 'var(--r' + r.route + ')' : 'var(--line-strong)' }"></span><a :href="r.url" class="truncate underline-offset-2" :class="r.url && 'hover:underline'" x-text="r.name"></a></span></th>
                            <template x-for="(m, i) in r.shown" :key="i"><td class="{{ $cell }} text-fg-2" :class="!m && 'text-fg-3'" x-text="hm(m)"></td></template>
                            <td class="{{ $cell }} text-fg-2" :class="!r.billable && 'text-fg-3'" x-text="hm(r.billable)"></td>
                            <td class="{{ $cell }} text-fg-2" x-text="hm(r.total)"></td>
                        </tr>
                    </template>
                </tbody>
                <tfoot class="font-semibold">
                    <tr>
                        <th scope="row" class="h-12 pl-4"><span class="sr-only">Total</span></th>
                        <template x-for="(m, i) in p.days" :key="i"><td class="{{ $sum }}" x-text="hm(m)"></td></template>
                        <td class="{{ $sum }}" x-text="hm(p.billable)"></td>
                        <td class="{{ $sum }}" x-text="hm(p.total)"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</template>
