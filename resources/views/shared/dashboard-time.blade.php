{{-- Dashboard › Time by member và Hours per week (BR08.01, BR07.01): chỉ giờ, mọi thành viên xem; số từ GET /projects/{project}/time
     (Alpine.data('dashTime'), tasks/view-time.js). Nằm trong shared/dashboard (biến $card, $head, $sub, $th). --}}
@php $money = ($role ?? '') === 'owner'; @endphp
<div x-data="dashTime(code, @js($money))">
@if ($money)
    <template x-if="b"><div>@include('shared.dashboard-budget')</div></template>
@endif
<div class="grid gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
    <section class="{{ $card }} flex min-w-0 flex-col" aria-labelledby="dash-time">
        <div class="flex flex-wrap items-start gap-3 px-5 pt-4 pb-3">
            <div class="min-w-0 flex-1 basis-60">
                <h2 id="dash-time" class="{{ $head }}">Time by member</h2>
                <p class="{{ $sub }}" x-text="period === 'all' ? 'Actual is the time logged. The mark is the estimate of the tasks they were given.' : 'The time logged in this period.'"></p>
            </div>
            <div class="flex rounded-md border border-line-strong p-0.5" role="group" aria-label="Period">
                @foreach (['all' => 'All time', 'week' => 'This week', 'month' => 'This month'] as $k => $label)
                    <button type="button" class="h-7 rounded px-2.5 text-[12px]" :class="period === '{{ $k }}' ? 'bg-accent-soft font-semibold text-accent-text' : 'text-fg-2 hover:bg-hover'" :aria-pressed="period === '{{ $k }}'" @click="setPeriod('{{ $k }}')">{{ $label }}</button>
                @endforeach
            </div>
        </div>
        <p x-show="failed" x-cloak role="alert" class="border-t border-line px-5 py-6 text-[13px]">The time could not be loaded. <button type="button" class="text-accent-text hover:underline" @click="load()">Try again</button></p>
        <p x-show="!failed && !data" class="border-t border-line px-5 py-6 text-[13px] text-fg-3" aria-busy="true">Loading…</p>
        <p x-show="data && !shown.length" x-cloak class="border-t border-line px-5 py-8 text-center text-[13px] text-fg-3" x-text="period === 'all' ? 'No time logged or estimated yet. Set Estimated time and log Actual time on tasks.' : 'No time logged in this period.'"></p>
        <div x-show="data && shown.length" x-cloak class="overflow-x-auto">
            <table class="w-full text-[13px] max-md:text-[12px] md:min-w-[34rem]">
                <thead class="text-[12px] text-fg-3">
                    <tr class="border-y border-line">
                        <th scope="col" class="{{ $th }} pl-5 text-left">Member</th>
                        <th scope="col" class="{{ $th }} w-2/5 text-left max-md:hidden"><span class="sr-only">Actual against estimated</span></th>
                        <th scope="col" class="{{ $th }} text-right last:pr-5">Actual</th>
                        <th scope="col" x-show="period === 'all'" class="{{ $th }} text-right last:pr-5">Estimated</th>
                        @if ($money)<th scope="col" x-show="b?.kind === 'cost'" class="{{ $th }} text-right">Cost</th>
                            <th scope="col" class="{{ $th }} pr-5 text-left"><span class="block">Timesheet</span><span class="block font-normal whitespace-nowrap" x-text="data?.timesheet ? weekLabel(data.timesheet.week).replace(/, \d+$/, '') : ''"></span></th>@endif
                    </tr>
                </thead>
                <tbody>
                    <template x-for="r in shown" :key="r.id || '_none'">
                        <tr class="h-11 border-b border-line">
                            <th scope="row" class="px-3 pl-5 text-left font-normal">
                                <span class="flex min-w-0 items-center gap-2">
                                    <x-avatar-js expr="r.label" :size="24" x-show="r.id" />
                                    <span x-show="!r.id" class="inline-grid size-6 shrink-0 place-items-center rounded-full border border-dashed border-line-strong text-fg-3"><x-icon name="user" :size="12" /></span>
                                    <span class="max-w-44 truncate max-md:max-w-24" :class="!r.id && 'text-fg-3'" x-text="r.label"></span>
                                    <span x-show="r.former" class="badge shrink-0" title="Left the project. The time they logged still counts">Former member</span>
                                </span>
                            </th>
                            <td class="px-3 max-md:hidden">
                                <span class="relative block h-2.5 rounded-full bg-hover" aria-hidden="true">
                                    <span class="dash-grow-x absolute inset-y-0 left-0 rounded-full" :class="r.over ? 'bg-danger' : 'bg-accent'" :style="{ width: r.w + '%' }"></span>
                                    <span x-show="period === 'all' && r.mark !== null" class="absolute -inset-y-1 w-0.5 -translate-x-1/2 rounded-full bg-fg ring-1 ring-panel" :style="{ left: 'min(' + r.mark + '%, calc(100% - 1px))' }"></span>
                                </span>
                            </td>
                            <td class="px-3 text-right whitespace-nowrap num"><span x-text="r.id ? hours(r.actual) : ''"></span><span x-show="r.over" class="block text-[12px] text-danger" x-text="hours(r.over) + ' over'"></span></td>
                            <td x-show="period === 'all'" class="px-3 text-right whitespace-nowrap num last:pr-5" :class="r.estimated ? '' : 'text-fg-3'" x-text="r.estimated ? hours(r.estimated) : '–'"></td>
                            @if ($money)<td x-show="b?.kind === 'cost'" class="px-3 text-right whitespace-nowrap num"><span x-text="b?.kind === 'cost' && r.id ? cost(r.id) : ''"></span><span x-show="b?.kind === 'cost' && r.id && !r.idle && !cost(r.id)" class="text-[12px] text-fg-3">No rate</span></td>
                            <td class="px-3 pr-5 text-left whitespace-nowrap">
                                <template x-if="data.timesheet?.people.includes(r.id)"><a class="inline-flex items-center gap-1 text-[12px] hover:underline underline-offset-2" :class="submitted(r.id) ? 'text-fg-2' : 'text-fg-3'" :href="`/timesheets?week=${data.timesheet.week}&user=${r.id}`"><x-icon name="circle-check" :size="13" x-show="submitted(r.id)" ::class="submitted(r.id) === 'rejected' ? 'text-danger' : 'text-ok'" /><span x-text="statusLabel(submitted(r.id), false)"></span><span class="sr-only" x-text="', timesheet of ' + r.label"></span></a></template>
                            </td>@endif
                        </tr>
                    </template>
                </tbody>
                <tfoot class="font-semibold">
                    <tr class="h-11">
                        <th scope="row" class="px-3 pl-5 text-left">Total</th>
                        <td class="max-md:hidden"></td>
                        <td class="px-3 text-right whitespace-nowrap num" x-text="data ? hours(data.actual) : ''"></td>
                        <td x-show="period === 'all'" class="px-3 text-right whitespace-nowrap num last:pr-5" x-text="data?.estimated ? hours(data.estimated) : '–'"></td>
                        @if ($money)<td x-show="b?.kind === 'cost'" class="px-3 text-right whitespace-nowrap num" x-text="b?.kind === 'cost' ? cost() : ''"></td><td></td>@endif
                    </tr>
                </tfoot>
            </table>
        </div>
        <div x-show="data && (idle || (period === 'all' && data.elsewhere))" x-cloak class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-line px-5 py-2.5 text-[12px] text-fg-3">
            <button type="button" x-show="idle" class="text-accent-text hover:underline underline-offset-2" @click="all = !all" :aria-expanded="all" x-text="all ? 'Hide members with no time' : 'Show ' + idle + (idle === 1 ? ' member' : ' members') + ' with no time'"></button>
            <span x-show="period === 'all' && data?.elsewhere" class="flex items-center gap-1.5"><x-icon name="info" :size="14" /><span x-text="hours(data?.elsewhere) + ' of it was logged on deleted or moved tasks.'"></span></span>
        </div>
    </section>

    <section class="{{ $card }} min-w-0 p-5" aria-labelledby="dash-weeks">
        <h2 id="dash-weeks" class="{{ $head }}">Hours per week</h2>
        <p class="{{ $sub }}">Time the whole team logged in the last 8 weeks, Monday to Sunday.</p>
        <x-dash-columns class="mt-5" rows="weeks" :cols="8" caption="Hours logged per week, the last 8 weeks" />
    </section>
</div>
</div>
