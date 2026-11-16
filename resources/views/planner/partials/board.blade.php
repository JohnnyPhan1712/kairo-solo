@php
    use App\Support\MockData;
    if (! isset($cfg)) {
        $cfg = [
            'view' => 'planner',
            'date' => MockData::DATE,
            'now' => MockData::NOW,
            'hours' => MockData::hours(),
            'events' => MockData::events(),
        ];
    }
    $calendars = $calendars ?? [];
@endphp
{{-- Planner board (2026-11-08, docs/notes/thiet-ke-planner-schedule.md; Đợt 11 like Super Productivity's planner):
     "From previous days" and 15 day columns from today (5 on a narrow screen), 7 more each time the last one scrolls into
     view, no button; built by buildDays (resources/js/planner-days.js) in Alpine.data('plannerBoard') of tasks.js. Part 1:
     planned for the day, no time; part 2: blocks and busy time; part 3: due that day. Rows drag between columns (HTML5),
     Due rows and Unscheduled tray rows drag onto a column. --}}
<div data-board data-planner="{{ json_encode($cfg) }}" x-data="plannerBoard" x-init="$watch('drawer', (v) => { if (v) tray = false })"
     class="h-full flex min-h-0" @dragend.window="over = null; dragTask = null">
    <section class="flex-1 min-w-0 flex flex-col min-h-0" aria-label="Planner">
        <div class="px-5 pt-4 pb-3 flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-line">
            <h1 class="text-xl font-semibold tracking-tight leading-tight">Planner</h1>
            <div class="ml-auto flex items-center gap-2">
                <button type="button" class="qa-btn" :data-set="tray ? '' : null" @click="tray = !tray; if (tray) drawer = false" :aria-expanded="tray" aria-controls="pl-tray">
                    <span class="num" x-text="'Unscheduled (' + $store.planner.unscheduled().length + ')'"></span>
                </button>
            </div>
        </div>

        {{-- One scroll box for the whole board (SP's plan view): every column is as tall as the longest one, so the lines
             between columns end with the content --}}
        <div class="flex-1 min-h-0 overflow-auto" x-ref="days">
            <div class="flex w-max min-h-0 items-stretch py-2">
                {{-- Open tasks planned before today, or whose last block passed (BR27): drag them onto a day --}}
                <template x-if="view.previous.items.length">
                    <section class="w-[300px] shrink-0 flex flex-col px-2" aria-label="From previous days">
                        <header class="pt-2 pb-2 text-center">
                            <h2 class="text-[15px] font-semibold text-danger">From previous days</h2>
                            <p class="mt-0.5 text-[12px] text-fg-3 num"><span x-text="view.previous.items.length"></span> <span x-text="view.previous.items.length === 1 ? 'task' : 'tasks'"></span><span x-show="view.previous.total"> · <span x-text="fmt(view.previous.total)"></span></span></p>
                        </header>
                        <ul class="py-1 flex flex-col gap-0.5">
                            <template x-for="r in view.previous.items" :key="r.key">@include('planner.partials.board-row')</template>
                        </ul>
                    </section>
                </template>

                {{-- A column per day: no card, a line on the left between columns (SP) --}}
                <template x-for="(d, i) in view.days" :key="d.key">
                    <section class="w-[300px] shrink-0 flex flex-col px-2 pb-6 transition-colors"
                             :class="[(i || view.previous.items.length) && 'border-l border-line', over === d.key && (offDay(d.key) ? 'bg-danger/10' : 'bg-accent-soft/60')]"
                             :aria-label="d.label" :data-last="i === view.days.length - 1 ? '' : null"
                             @dragover.prevent="over = d.key" @drop.prevent="drop($event, d.key)">
                        {{-- Sun (today), Today / Tomorrow / weekday, the date faded; planned / available; the count past 5 --}}
                        <header class="pt-2 pb-2 text-center">
                            <h2 class="flex items-center justify-center gap-1.5 text-[15px] font-semibold whitespace-nowrap">
                                <x-icon name="sun" :size="15" class="text-warn" x-show="d.today" /><span x-text="d.name"></span><span class="text-[12px] font-normal text-fg-3" x-text="d.date"></span>
                            </h2>
                            <p class="mt-0.5 flex items-center justify-center gap-2 text-[12px] text-fg-3 num">
                                <span x-text="'Planned: ' + (fmt(d.planned) || '0m') + ' / Available: ' + (fmt(d.available) || '0m')"></span>
                                <span x-show="d.count > 5" class="inline-flex items-center gap-1" :title="d.count + ' items'"><x-icon name="circle-check" :size="13" /><span x-text="d.count"></span></span>
                            </p>
                            <div class="mx-auto mt-1.5 h-0.5 w-4/5 rounded-full bg-raised overflow-hidden" role="presentation">
                                <div class="h-full rounded-full transition-[width] duration-200" :class="d.planned > d.available ? 'bg-danger' : 'bg-ok'"
                                     :style="`width:${d.available ? Math.min(100, Math.round(d.planned / d.available * 100)) : d.planned ? 100 : 0}%`"></div>
                            </div>
                            <p x-show="d.planned > d.available" class="mt-1 text-[12px] text-danger">Over by <span class="num" x-text="fmt(d.planned - d.available)"></span></p>
                        </header>

                        <div class="flex-1 py-1 flex flex-col gap-3">
                            {{-- Part 1: planned for the day, no time yet, then the day's all-day calendar events; no heading (SP) --}}
                            <div>
                                <ul class="flex flex-col gap-0.5">
                                    <template x-for="r in d.unplanned" :key="r.key">@include('planner.partials.board-row')</template>
                                </ul>
                                <p x-show="!d.unplanned.length && adding !== d.key" class="px-2 pt-3 pb-1 text-center text-[13px] text-fg-3">No tasks</p>
                                <template x-if="adding === d.key">
                                    <form class="mt-1 flex flex-col gap-2 rounded-md border border-line-strong bg-raised p-2" @submit.prevent="add(d.key)" @keydown.escape.stop="adding = null" aria-label="Add a task for this day">
                                        <input x-init="$nextTick(() => $el.focus())" x-model="draft.title" class="input" placeholder="Task title, then Enter" aria-label="Task title">
                                        <div class="flex gap-2">
                                            <select x-model="draft.project" class="input min-w-0 flex-1" aria-label="Project">
                                                <option value="">My tasks</option>
                                                <template x-for="p in projects" :key="p.code"><option :value="p.code" x-text="p.name"></option></template>
                                            </select>
                                            <input x-model="draft.estimate" class="input w-24" placeholder="Estimate" aria-label="Estimate, for example 45m or 1h 15m">
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" class="btn btn-quiet btn-sm" @click="adding = null">Done</button>
                                            <button type="submit" class="btn btn-primary btn-sm">Add</button>
                                        </div>
                                    </form>
                                </template>
                                <button type="button" x-show="adding !== d.key" class="btn btn-quiet btn-sm mx-auto mt-1 flex" @click="open(d.key)" :aria-label="'Add a task for ' + d.label"><x-icon name="plus" :size="14" />Add</button>
                            </div>

                            {{-- Part 2: blocks and busy time of the day --}}
                            <div x-show="d.timed.length">
                                <h3 class="px-2 pb-1 text-fg-3" title="Scheduled"><x-icon name="alarm-clock" :size="15" /><span class="sr-only">Scheduled</span></h3>
                                <ul class="flex flex-col border-t border-line/60">
                                    <template x-for="r in d.timed" :key="r.key">@include('planner.partials.board-row')</template>
                                </ul>
                            </div>

                            {{-- Part 3: due that day (only to look at, not counted in Planned; open tasks can be dragged up to Part 1) --}}
                            <div x-show="d.due.length">
                                <h3 class="px-2 pb-1 text-fg-3" title="Due"><x-icon name="flag" :size="15" /><span class="sr-only">Due</span></h3>
                                <ul class="flex flex-col border-t border-line/60">
                                    <template x-for="r in d.due" :key="r.key">@include('planner.partials.board-row', ['due' => true])</template>
                                </ul>
                            </div>
                        </div>
                    </section>
                </template>
            </div>
        </div>
    </section>

    @include('planner.partials.unscheduled', ['id' => 'pl-tray', 'board' => true])
</div>
