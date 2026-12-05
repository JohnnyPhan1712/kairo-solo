{{-- Timesheets (UC07.04, BR07.05), như Asana: tiêu đề "Timesheets ˅" (Export CSV); My timesheet (lưới giờ một tuần, GET /timesheets/{week};
     nộp kèm ghi chú, thu hồi) và Time review (người mình duyệt, hoặc ở dự án mình làm chủ: duyệt, từ chối, thu hồi duyệt, nộp hộ).
     modules/timesheet.js, timesheets/partials. --}}
@php
    $tab = 'flex h-7 items-center rounded-md px-2 text-[13px] font-semibold text-fg-2 hover:bg-hover hover:text-fg aria-selected:bg-accent-soft aria-selected:text-accent-text';
    $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
@endphp
<x-app-shell title="Timesheets" active="timesheets">
    <div class="flex min-h-full w-full flex-col" x-data="timesheet(@js($config))">
        <div class="flex items-center px-6 pt-3 pb-1 max-md:px-4">
            <x-popover panel-class="w-80 p-1">
                <x-slot:trigger>
                    <button type="button" class="-ml-1 flex items-center gap-1 rounded-md px-1 text-xl font-semibold tracking-tight hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="menu">
                        <h1>Timesheets</h1><x-icon name="chevron-down" :size="16" class="text-fg-3" />
                    </button>
                </x-slot:trigger>
                <div role="menu">
                    <button type="button" role="menuitem" class="{{ $item }}" @click="close(); exportOpen('mine')"><x-icon name="download" :size="14" />Export my time entries CSV</button>
                    <button type="button" role="menuitem" x-show="reviewer" class="{{ $item }}" @click="close(); exportOpen('reviews')"><x-icon name="download" :size="14" />Export submitters' time entries CSV</button>
                </div>
            </x-popover>
        </div>
        <div class="flex gap-2 border-b border-line px-6 pb-1 max-md:px-4" role="tablist" aria-label="Timesheets">
            <button type="button" role="tab" class="{{ $tab }}" :aria-selected="tab === 'mine'" @click="show('mine')">My timesheet</button>
            <button type="button" role="tab" x-show="reviewer" x-cloak class="{{ $tab }}" :aria-selected="tab === 'review'" @click="show('review')">Time review</button>
        </div>
        <div class="relative flex-1 pb-24">
            <div class="flex min-h-12 flex-wrap items-center gap-2 px-6 py-2 max-md:px-4" :class="tab === 'review' && 'border-b border-line'" role="toolbar" aria-label="Week">
                <template x-if="tab === 'mine'">@include('timesheets.partials.add-project')</template>
                <div :class="tab === 'review' && '-ml-2'">@include('timesheets.partials.week-nav')</div>
                <span x-show="tab === 'mine' && !own && data" x-cloak class="ml-2 flex items-center gap-2 text-[13px] max-md:ml-0">
                    <x-avatar-js expr="data?.user.name" :size="20" /><span class="font-semibold" x-text="data?.user.name"></span>
                    <button type="button" class="text-accent-text hover:underline underline-offset-2" @click="show('mine')">Back to my timesheet</button>
                </span>
                <div x-show="tab === 'mine'" class="ml-auto flex items-center gap-2 max-md:ml-0">
                    @include('timesheets.partials.tools')
                    @include('timesheets.partials.status')
                </div>
                <div x-show="tab === 'review'" x-cloak class="-mr-2.5 ml-auto max-md:ml-0">@include('timesheets.partials.review-bar')</div>
            </div>
            <p x-show="error" x-cloak role="alert" class="px-6 py-8 text-[13px]"><span x-text="error"></span> <button type="button" class="text-accent-text hover:underline" @click="tab === 'review' ? loadReview() : load()">Try again</button></p>

            <div x-show="tab === 'mine'">
                @include('timesheets.partials.banners')
                <p x-show="!data && !error" class="px-6 py-8 text-[13px] text-fg-3" aria-busy="true">Loading…</p>
                <template x-if="sheet && !sheet.groups.length">
                    <div><x-empty icon="clock" :title="$config['tracks'] ? 'No time this week' : 'No projects with time tracking'"><span x-show="own" class="text-[13px] text-fg-3">{{ $config['tracks'] ? 'Your tasks due this week appear here. Use Add project for any other.' : 'Turn on time tracking in a project, or in My tasks.' }}</span></x-empty></div>
                </template>
                <div class="px-6 max-md:px-4">@include('timesheets.partials.grid', ['label' => 'Time by task and day'])</div>
            </div>

            <div x-show="tab === 'review'" x-cloak class="flex flex-col gap-4 px-6 py-4 max-md:px-4">
                @include('timesheets.partials.review')
            </div>
            @include('timesheets.partials.review-options')
        </div>

        {{-- Export CSV: khoảng ngày --}}
        <template x-if="exportForm">
            <div class="fixed inset-0 z-[55] grid grid-cols-1 place-items-center bg-black/60 p-4" @mousedown.self="exportForm = null" @keydown.escape.window.stop="exportForm = null">
                <form role="dialog" aria-modal="true" aria-labelledby="ts-export" class="panel-slide w-[440px] max-w-full rounded-xl border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]" @submit.prevent="exportCsv()">
                    <div class="flex items-center border-b border-line px-6 py-4">
                        <h2 id="ts-export" class="text-[18px] font-semibold" x-text="exportForm.scope === 'mine' ? 'Export my time entries' : 'Export submitters\' time entries'"></h2>
                        <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="exportForm = null" aria-label="Close"><x-icon name="x" :size="16" /></button>
                    </div>
                    <div class="grid grid-cols-2 gap-3 px-6 py-5 text-[13px]">
                        <div class="flex flex-col gap-1"><span class="text-fg-3">From</span><x-date-field x-model="exportForm.from" max="exportForm.to" label="'From'" class="w-full" /></div>
                        <div class="flex flex-col gap-1"><span class="text-fg-3">To</span><x-date-field x-model="exportForm.to" min="exportForm.from" label="'To'" class="w-full" /></div>
                        <p class="col-span-2 text-fg-3" x-text="exportForm.scope === 'mine' ? 'Every time entry you logged in these days, as a CSV file.' : 'The time you can see in Time review in these days, as a CSV file.'"></p>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-line px-6 py-4">
                        <x-btn @click="exportForm = null">Cancel</x-btn>
                        <x-btn variant="primary" type="submit"><x-icon name="download" :size="14" />Export CSV</x-btn>
                    </div>
                </form>
            </div>
        </template>
    </div>
</x-app-shell>
