{{-- Time review như Asana: thanh Status (lọc, Apply), People, Sort, Options; mỗi người mình duyệt một thẻ (gồm mình khi làm chủ): ô trạng
     thái (review-actions), Billable time, Total time, dự án × ngày; rê tên hiện View timesheet. reviewCards() ở modules/timesheet.js. --}}
@php
    $cell = 'w-24 min-w-24 px-2 text-right num whitespace-nowrap';
    $bar = 'inline-flex h-8 items-center gap-1.5 rounded-md border border-line-strong px-2.5 text-[13px] text-fg-2 hover:bg-hover aria-pressed:border-accent aria-pressed:text-fg';
    $opt = 'flex h-8 cursor-pointer items-center gap-2 rounded-md px-2 text-[13px] hover:bg-hover';
    $statuses = ['none' => 'Not submitted', 'submitted' => 'To review', 'approved' => 'Approved', 'rejected' => 'Rejected'];
    $sorts = ['name' => 'Alphabetical', 'total' => 'Total time', 'billable' => 'Billable time', 'status' => 'Status'];
@endphp
<div class="flex flex-wrap items-center gap-2 pb-1">
    <x-popover panel-class="w-60 p-2">
        <x-slot:trigger><button type="button" class="{{ $bar }}" :aria-pressed="rv.status.length > 0" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog"><x-icon name="circle-check" :size="14" />Status<span x-show="rv.status.length" class="num" x-text="'· ' + rv.status.length"></span></button></x-slot:trigger>
        <div role="dialog" aria-label="Filter by status" x-data="{ pick: [] }" x-effect="open && (pick = [...rv.status])">
            @foreach ($statuses as $k => $label)
                <label class="{{ $opt }}"><input type="checkbox" class="checkbox" value="{{ $k }}" x-model="pick">{{ $label }}</label>
            @endforeach
            <div class="mt-2 flex justify-end gap-2 border-t border-line pt-2">
                <x-btn size="sm" @click="pick = []">Clear</x-btn>
                <x-btn size="sm" variant="primary" @click="setReview({ status: [...pick] }); close()">Apply</x-btn>
            </div>
        </div>
    </x-popover>
    <x-popover panel-class="w-64 p-2">
        <x-slot:trigger><button type="button" class="{{ $bar }}" :aria-pressed="rv.who.length > 0" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog"><x-icon name="users" :size="14" />People<span x-show="rv.who.length" class="num" x-text="'· ' + rv.who.length"></span></button></x-slot:trigger>
        <div role="dialog" aria-label="Filter by people" class="max-h-72 overflow-y-auto">
            <template x-for="p in review?.people || []" :key="p.id">
                <label class="{{ $opt }}"><input type="checkbox" class="checkbox" :checked="rv.who.includes(p.id)" @change="setReview({ who: $event.target.checked ? [...rv.who, p.id] : rv.who.filter((i) => i !== p.id) })">
                    <x-avatar-js expr="p.name" :size="20" /><span class="truncate" x-text="p.name + (p.me ? ' (you)' : '')"></span></label>
            </template>
        </div>
    </x-popover>
    <x-popover panel-class="w-52 p-1">
        <x-slot:trigger><button type="button" class="{{ $bar }}" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><x-icon name="arrow-up-down" :size="14" />Sort: <span x-text="{{ Js::from($sorts) }}[rv.sort]"></span></button></x-slot:trigger>
        <div role="menu">
            @foreach ($sorts as $k => $label)
                <button type="button" role="menuitemradio" :aria-checked="rv.sort === '{{ $k }}'" class="{{ $opt }} w-full" @click="setReview({ sort: '{{ $k }}' }); close()">
                    <x-icon name="check" :size="14" ::class="rv.sort !== '{{ $k }}' && 'invisible'" />{{ $label }}</button>
            @endforeach
        </div>
    </x-popover>
    <x-popover panel-class="w-72 p-1">
        <x-slot:trigger><button type="button" class="{{ $bar }}" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog"><x-icon name="settings" :size="14" />Options</button></x-slot:trigger>
        <div role="dialog" aria-label="Options" class="flex flex-col">
            @include('timesheets.partials.weekends')
            <label class="flex h-8 cursor-pointer items-center gap-2 rounded-md px-2 text-[13px] text-fg-2 hover:bg-hover">
                <input type="checkbox" role="switch" class="switch" :checked="rv.open" @change="setReview({ open: $event.target.checked }); opened = {}">Open timesheet cards by default
            </label>
        </div>
    </x-popover>
</div>
<p x-show="!review && !error" class="py-5 text-[13px] text-fg-3" aria-busy="true">Loading…</p>
<template x-if="cards && !cards.length"><div><x-empty icon="users" title="No timesheets to show"><span class="text-[13px] text-fg-3" x-show="rv.status.length || rv.who.length">Clear the filters to see everyone.</span></x-empty></div></template>
<template x-for="p in cards || []" :key="p.id">
    <section class="rounded-lg border border-line bg-panel" :aria-label="'Timesheet of ' + p.name">
        <div class="group/card flex flex-wrap items-center gap-3 px-4 py-3">
            <button type="button" class="grid size-6 place-items-center rounded text-fg-3 hover:bg-hover" @click="opened[p.id] = !cardOpen(p)" :aria-expanded="cardOpen(p)" :aria-label="'Projects of ' + p.name">
                <x-icon name="chevron-down" :size="14" class="transition-transform" ::class="!cardOpen(p) && '-rotate-90'" />
            </button>
            <x-avatar-js expr="p.name" :size="28" />
            <div class="min-w-0">
                <h3 class="truncate font-semibold" x-text="p.name + (p.me ? ' (you)' : '')"></h3>
                <button type="button" class="text-[12px] text-accent-text opacity-0 hover:underline group-hover/card:opacity-100 focus:opacity-100 pointer-coarse:opacity-100" @click="tab = 'mine'; go(week, p.id)">View timesheet</button>
            </div>
            <div class="ml-auto flex items-center gap-5 max-md:ml-0">
                @include('timesheets.partials.review-actions', ['person' => 'p.id', 'status' => 'p.status'])
                <span class="text-[12px] text-fg-3">Billable time<span class="block text-[15px] font-semibold text-fg num" x-text="hm(p.billable)"></span></span>
                <span class="text-[12px] text-fg-3">Total time<span class="block text-[15px] font-semibold text-fg num" x-text="hm(p.total)"></span></span>
            </div>
        </div>
        <p x-show="cardOpen(p) && (p.note || p.review_note)" class="border-t border-line px-4 py-2 text-[13px] text-fg-2">
            <span x-show="p.note" class="block" x-text="'Note from ' + p.name + ': ' + p.note"></span>
            <span x-show="p.review_note" class="block" x-text="'Review note: ' + p.review_note"></span>
        </p>
        <div x-show="cardOpen(p)" class="overflow-x-auto border-t border-line" tabindex="0" role="region" :aria-label="'Time of ' + p.name + ' by project and day'">
            <p x-show="!p.projects.length" class="px-4 py-3 text-[13px] text-fg-3">No time on your projects this week.</p>
            <table x-show="p.projects.length" class="w-full border-separate border-spacing-0 text-[13px]">
                <thead class="text-[12px] text-fg-3">
                    <tr>
                        <th scope="col" class="h-10 min-w-48 pl-4 text-left font-semibold">Project name</th>
                        <template x-for="d in reviewDays" :key="d.day"><th scope="col" class="{{ $cell }} h-10 font-semibold" x-text="d.label"></th></template>
                        <th scope="col" class="{{ $cell }} h-10 font-semibold">Billable time</th>
                        <th scope="col" class="{{ $cell }} h-10 pr-4 font-semibold">Total time</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="r in p.projects" :key="r.id">
                        <tr>
                            <th scope="row" class="h-10 border-t border-line pl-4 text-left font-normal"><span class="flex min-w-0 items-center gap-2"><span class="size-3 shrink-0 rounded-[3px]" :style="{ background: r.route ? 'var(--r' + r.route + ')' : 'var(--line-strong)' }"></span><a :href="'/projects/' + r.id" class="truncate hover:underline underline-offset-2" x-text="r.name"></a></span></th>
                            <template x-for="(m, i) in r.shown" :key="i"><td class="{{ $cell }} h-10 border-t border-line" :class="!m && 'text-fg-3'" x-text="hm(m)"></td></template>
                            <td class="{{ $cell }} h-10 border-t border-line" x-text="hm(r.billable)"></td>
                            <td class="{{ $cell }} h-10 border-t border-line pr-4 font-semibold" x-text="hm(r.total)"></td>
                        </tr>
                    </template>
                </tbody>
                <tfoot class="font-semibold">
                    <tr>
                        <th scope="row" class="h-10 border-t border-line pl-4"><span class="sr-only">Total</span></th>
                        <template x-for="(m, i) in p.days" :key="i"><td class="{{ $cell }} h-10 border-t border-line" x-text="hm(m)"></td></template>
                        <td class="{{ $cell }} h-10 border-t border-line" x-text="hm(p.billable)"></td>
                        <td class="{{ $cell }} h-10 border-t border-line pr-4" x-text="hm(p.total)"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</template>
