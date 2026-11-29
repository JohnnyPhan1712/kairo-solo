{{-- Timesheets (UC70, BR108), như Asana: My timesheet (lưới giờ một tuần, GET /timesheets/{week}; nộp, thu hồi) và Time review (Chủ dự
     án: thẻ từng người ở dự án mình làm chủ, GET /timesheets/{week}/review; không duyệt). modules/timesheet.js, timesheets/partials. --}}
@php
    $tab = 'relative flex h-10 items-center px-1 text-[13px] font-semibold text-fg-3 hover:text-fg aria-selected:text-fg aria-selected:after:absolute aria-selected:after:inset-x-0 aria-selected:after:-bottom-px aria-selected:after:h-0.5 aria-selected:after:bg-accent';
    $cell = 'w-24 min-w-20 px-2 text-right num';
@endphp
<x-app-shell title="Timesheets" active="timesheets">
    <div class="w-full pb-24" x-data="timesheet(@js($config))">
        <x-page-head title="Timesheets" />
        <div class="flex gap-5 border-b border-line px-6 max-md:px-4" role="tablist" aria-label="Timesheets">
            <button type="button" role="tab" class="{{ $tab }}" :aria-selected="tab === 'mine'" @click="show('mine')">My timesheet</button>
            <button type="button" role="tab" x-show="people.length" x-cloak class="{{ $tab }}" :aria-selected="tab === 'review'" @click="show('review')">Time review</button>
        </div>
        <div class="flex flex-wrap items-center gap-2 px-6 py-3 max-md:px-4" role="toolbar" aria-label="Week">
            @include('timesheets.partials.week-nav')
            <span x-show="tab === 'mine' && !own && data" x-cloak class="ml-2 flex items-center gap-2 text-[13px] max-md:ml-0">
                <x-avatar-js expr="data?.user.name" :size="20" /><span class="font-semibold" x-text="data?.user.name"></span>
                <button type="button" class="text-accent-text hover:underline underline-offset-2" @click="show('mine')">Back to my timesheet</button>
            </span>
            <div class="ml-auto flex items-center gap-3 text-[13px] max-md:ml-0">
                @include('timesheets.partials.weekends')
                <template x-if="tab === 'mine' && data">
                    <div class="flex items-center gap-3">
                        <span x-show="data.submitted_at" class="badge badge-accent"><x-icon name="circle-check" :size="12" />Submitted</span>
                        <span x-show="data.submitted_at" class="text-fg-3 num" x-text="submittedOn"></span>
                        <span x-show="!data.submitted_at" class="badge" x-text="own ? 'Draft' : 'Not submitted'"></span>
                        <x-btn variant="primary" x-show="own && !data.submitted_at && week <= now" ::disabled="busy" @click="submit('POST')">Submit</x-btn>
                        <x-btn x-show="own && data.submitted_at" ::disabled="busy" @click="submit('DELETE')">Recall</x-btn>
                    </div>
                </template>
            </div>
        </div>
        <p x-show="error" x-cloak role="alert" class="px-6 py-8 text-[13px]"><span x-text="error"></span> <button type="button" class="text-accent-text hover:underline" @click="tab === 'review' ? loadReview() : load()">Try again</button></p>

        <div x-show="tab === 'mine'">
            <p x-show="own && data?.submitted_at" x-cloak class="mx-6 mb-3 flex items-center gap-1.5 text-[13px] text-fg-2 max-md:mx-4"><x-icon name="lock" :size="14" class="text-fg-3" />This week is locked. Recall it to change your time.</p>
            <p x-show="!own && data" x-cloak class="mx-6 mb-3 flex items-center gap-1.5 text-[13px] text-fg-2 max-md:mx-4"><x-icon name="info" :size="14" class="text-fg-3" />Only the time on projects you own.</p>
            <p x-show="!data && !error" class="px-6 py-8 text-[13px] text-fg-3" aria-busy="true">Loading…</p>
            <template x-if="sheet && !sheet.groups.length">
                <div><x-empty icon="clock" title="No time this week"><span x-show="own && {{ $config['tracks'] ? 'true' : 'false' }}" class="text-[13px] text-fg-3">Your tasks planned or due this week appear here. Use Add task for any other.</span></x-empty></div>
            </template>
            @include('timesheets.partials.grid', ['first' => 'Name', 'label' => 'Time by task and day'])
            @if ($config['tracks'])
                @include('timesheets.partials.add-task')
            @endif
        </div>

        {{-- Time review: một thẻ mỗi người (thu gọn được), dự án × ngày, đã nộp chưa, mở timesheet của người đó --}}
        <div x-show="tab === 'review'" x-cloak class="flex flex-col gap-4 px-6 max-md:px-4">
            <p x-show="!review && !error" class="py-5 text-[13px] text-fg-3" aria-busy="true">Loading…</p>
            <template x-if="cards && !cards.length"><div><x-empty icon="users" title="No one to review" /></div></template>
            <template x-for="p in cards || []" :key="p.id">
                <section class="rounded-lg border border-line bg-panel" :aria-label="'Timesheet of ' + p.name">
                    <div class="flex flex-wrap items-center gap-3 px-4 py-3">
                        <button type="button" class="grid size-6 place-items-center rounded text-fg-3 hover:bg-hover" @click="shut['u' + p.id] = !shut['u' + p.id]" :aria-expanded="!shut['u' + p.id]" :aria-label="'Projects of ' + p.name">
                            <x-icon name="chevron-down" :size="14" class="transition-transform" ::class="shut['u' + p.id] && '-rotate-90'" />
                        </button>
                        <x-avatar-js expr="p.name" :size="24" /><h3 class="font-semibold" x-text="p.name"></h3>
                        <span class="badge" :class="p.submitted && 'badge-accent'" x-text="p.submitted ? 'Submitted' : 'Not submitted'"></span>
                        <span class="ml-auto text-[12px] text-fg-3">Total time <span class="block text-[15px] font-semibold text-fg num" x-text="fmt(p.total) || '0m'"></span></span>
                        <x-btn size="sm" @click="tab = 'mine'; go(week, p.id)">View timesheet</x-btn>
                    </div>
                    <div x-show="!shut['u' + p.id]" class="overflow-x-auto border-t border-line" tabindex="0" role="region" :aria-label="'Time of ' + p.name + ' by project and day'">
                        <p x-show="!p.projects.length" class="px-4 py-3 text-[13px] text-fg-3">No time on your projects this week.</p>
                        <table x-show="p.projects.length" class="w-full border-separate border-spacing-0 text-[13px]">
                            <thead class="text-[12px] text-fg-3">
                                <tr>
                                    <th scope="col" class="h-10 min-w-48 pl-4 text-left font-semibold">Project name</th>
                                    <template x-for="d in reviewDays" :key="d.day"><th scope="col" class="{{ $cell }} h-10 font-semibold" x-text="d.name + ', ' + d.date"></th></template>
                                    <th scope="col" class="{{ $cell }} h-10 pr-4 font-semibold">Total time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="r in p.projects" :key="r.id">
                                    <tr>
                                        <th scope="row" class="h-10 border-t border-line pl-4 text-left font-normal"><span class="flex min-w-0 items-center gap-2"><span class="size-2.5 shrink-0 rounded-[3px]" :style="{ background: r.route ? 'var(--r' + r.route + ')' : 'var(--line-strong)' }"></span><a :href="'/projects/' + r.id" class="truncate hover:underline underline-offset-2" x-text="r.name"></a></span></th>
                                        <template x-for="(m, i) in r.shown" :key="i"><td class="{{ $cell }} h-10 border-t border-line" :class="!m && 'text-fg-3'" x-text="fmt(m) || '–'"></td></template>
                                        <td class="{{ $cell }} h-10 border-t border-line pr-4 font-semibold" x-text="fmt(r.total)"></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot class="font-semibold">
                                <tr>
                                    <th scope="row" class="h-10 border-t border-line-strong pl-4 text-left">Total</th>
                                    <template x-for="(m, i) in p.days" :key="i"><td class="{{ $cell }} h-10 border-t border-line-strong" x-text="fmt(m) || '–'"></td></template>
                                    <td class="{{ $cell }} h-10 border-t border-line-strong pr-4" x-text="fmt(p.total)"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </template>
        </div>
    </div>
</x-app-shell>
