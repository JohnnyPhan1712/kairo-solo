{{-- TIMESHEETS của dự án (như tab Timesheets của Asana; BR07.05): "My timesheet" chỉ dự án này, chỉ mình thấy (GET /timesheets/{week}?project=);
     dải "only visible to you" có ✕ (nhớ ở trình duyệt), tuần, Search, "…"; nộp tuần và Time review ở trang Timesheets.
     Sits inside taskView; modules/timesheet.js, timesheets/partials. --}}
<template x-if="type === 'timesheets'">
    <div class="min-h-0 flex-1 overflow-auto pb-24" x-data="timesheet({ week: new Date().toLocaleDateString('en-CA', { timeZone: $store.tasks.tz || undefined }), project: code })">
        <div class="border-b border-line px-6 py-2 max-md:px-4"><span class="inline-flex h-8 items-center rounded-full bg-accent-soft px-3 text-[13px] font-semibold">My timesheet</span></div>
        <p x-show="banner" class="flex items-center gap-2 border-b border-line bg-panel px-6 py-2 text-[13px] text-fg-2 max-md:px-4">
            <x-icon name="info" :size="14" class="shrink-0 text-fg-3" />This timesheet is only visible to you.
            <a :href="'/timesheets?week=' + week" class="btn btn-sm ml-auto">Go to my timesheets</a>
            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="hideBanner()" aria-label="Hide this message" title="Hide"><x-icon name="x" :size="14" /></button>
        </p>
        <div class="flex flex-wrap items-center gap-2 px-6 py-3 max-md:px-4" role="toolbar" aria-label="Week">
            <div class="-ml-2">@include('timesheets.partials.week-nav')</div>
            <span x-show="data?.status" x-cloak class="inline-flex h-7 items-center rounded-md border border-line-strong px-2 text-[12px] font-semibold" x-text="statusLabel(data?.status)"></span>
            <div class="ml-auto">@include('timesheets.partials.tools')</div>
        </div>
        @include('timesheets.partials.banners')
        <p x-show="error" x-cloak role="alert" class="px-6 py-8 text-[13px]"><span x-text="error"></span> <button type="button" class="text-accent-text hover:underline" @click="load()">Try again</button></p>
        <p x-show="!data && !error" class="px-6 py-8 text-[13px] text-fg-3" aria-busy="true">Loading…</p>
        <template x-if="sheet && !sheet.groups.length">
            <div><x-empty icon="clock" title="No time this week"><span class="text-[13px] text-fg-3">Your tasks in this project due this week appear here.</span></x-empty></div>
        </template>
        @include('timesheets.partials.grid', ['label' => 'My time in this project by task and day'])
    </div>
</template>
