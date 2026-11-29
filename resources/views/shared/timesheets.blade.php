{{-- TIMESHEETS của dự án (2026-11-30, như tab Timesheets của Asana; BR108): My timesheet chỉ dự án này, chỉ mình thấy
     (GET /timesheets/{week}?project=). Nộp tuần và Time review ở trang Timesheets. Chỉ thêm được khi dự án bật Time tracking.
     Sits inside taskView; modules/timesheet.js, timesheets/partials. --}}
<template x-if="type === 'timesheets'">
    <div class="min-h-0 flex-1 overflow-auto pb-24" x-data="timesheet({ week: new Date().toLocaleDateString('en-CA', { timeZone: $store.tasks.tz || undefined }), project: code })">
        <p class="flex items-center gap-2 border-b border-line bg-panel px-6 py-2 text-[13px] text-fg-2 max-md:px-4">
            <x-icon name="info" :size="14" class="shrink-0 text-fg-3" />This timesheet is only visible to you.
            <a :href="'/timesheets?week=' + week" class="btn btn-sm ml-auto">Go to my timesheets</a>
        </p>
        <div class="flex flex-wrap items-center gap-2 px-6 py-3 max-md:px-4" role="toolbar" aria-label="Week">
            @include('timesheets.partials.week-nav')
            <span x-show="data?.submitted_at" x-cloak class="badge badge-accent"><x-icon name="circle-check" :size="12" />Submitted</span>
            <div class="ml-auto">@include('timesheets.partials.weekends')</div>
        </div>
        <p x-show="error" x-cloak role="alert" class="px-6 py-8 text-[13px]"><span x-text="error"></span> <button type="button" class="text-accent-text hover:underline" @click="load()">Try again</button></p>
        <p x-show="!data && !error" class="px-6 py-8 text-[13px] text-fg-3" aria-busy="true">Loading…</p>
        <template x-if="sheet && !sheet.groups.length">
            <div><x-empty icon="clock" title="No time this week"><span class="text-[13px] text-fg-3">Your tasks in this project planned or due this week appear here.</span></x-empty></div>
        </template>
        @include('timesheets.partials.grid', ['first' => 'Name', 'label' => 'My time in this project by task and day'])
        @include('timesheets.partials.add-task')
    </div>
</template>
