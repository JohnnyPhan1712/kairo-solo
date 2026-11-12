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
    $chip = 'inline-flex items-center gap-1.5 h-8 px-3 rounded-full border border-line-strong text-[13px] text-fg-2 hover:bg-hover';
    $pop = 'panel-slide absolute top-full right-0 z-40 mt-1.5 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]';
    $sorts = ['due' => 'Due date', 'alpha' => 'Alphabetical', 'project' => 'Project'];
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
            <h1 class="text-[15px] font-semibold">Planner</h1>
            <div class="ml-auto flex items-center gap-2">
                <button type="button" class="qa-btn" :data-set="tray ? '' : null" @click="tray = !tray; if (tray) drawer = false" :aria-expanded="tray" aria-controls="pl-tray">
                    <span class="num" x-text="'Unscheduled (' + unscheduled.length + ')'"></span>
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

    {{-- Unscheduled tray: open tasks of mine with no day plan or block ahead --}}
    <aside id="pl-tray" x-show="tray" x-cloak class="w-80 shrink-0 border-l border-line flex flex-col min-h-0" aria-label="Unscheduled tasks">
        <div class="px-4 pt-3 pb-2.5 border-b border-line flex flex-col gap-2">
            <div class="flex items-center gap-2">
                <h2 class="text-[14px] font-semibold">Unscheduled</h2>
                <span class="badge num" x-text="unscheduled.length"></span>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="tray = false" aria-label="Close Unscheduled"><x-icon name="x" :size="15" /></button>
            </div>
            <div class="-ml-2.5 flex items-center gap-1">
                <x-popover align="right" panel-class="w-80 p-4">
                    <x-slot:trigger>
                        <button type="button" class="qa-btn" :data-set="filters ? '' : null" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog">
                            <x-icon name="filter" :size="15" />Filter<span x-show="filters" x-cloak class="badge badge-accent" x-text="filters"></span>
                        </button>
                    </x-slot:trigger>
                    <div role="dialog" aria-label="Filters">
                        <div class="flex items-center">
                            <h2 class="text-[15px] font-semibold">Filters</h2>
                            <button type="button" class="btn btn-quiet btn-sm ml-auto" :disabled="!filters" @click="filter = { projects: [], calendars: [] }">Clear</button>
                        </div>
                        <p class="mt-3 mb-2 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="folder-kanban" :size="14" /><span class="font-semibold">Project</span>is any of</p>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="o in [...$store.tasks.projects.map((p) => ({ id: p.code, name: p.name, color: p.route })), { id: '', name: 'My tasks' }]" :key="o.id || '_'">
                                <button type="button" class="{{ $chip }}" :aria-pressed="filter.projects.includes(o.id)" :class="filter.projects.includes(o.id) && 'bg-accent-soft !border-accent !text-fg'" @click="flip('projects', o.id)">
                                    <span x-show="o.color" class="dot-route" :data-route="o.color"></span><span x-text="o.name"></span>
                                </button>
                            </template>
                        </div>
                        <p class="mt-4 mb-2 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="calendar" :size="14" /><span class="font-semibold">Calendar</span>is any of</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($calendars as $c)
                                <button type="button" class="{{ $chip }}" :aria-pressed="filter.calendars.includes('{{ $c['code'] }}')" :class="filter.calendars.includes('{{ $c['code'] }}') && 'bg-accent-soft !border-accent !text-fg'" @click="flip('calendars', '{{ $c['code'] }}')">
                                    <span class="dot-route" data-route="{{ $c['route'] }}"></span>{{ $c['name'] }}
                                </button>
                            @endforeach
                        </div>
                        <p class="mt-3 text-[12px] text-fg-3">Tasks made from an event of that .ics calendar.</p>
                    </div>
                </x-popover>
                <div class="relative" @click.outside="menu === 'sort' && (menu = null)" @keydown.escape.stop="menu = null">
                    <button type="button" class="qa-btn" :data-set="sort !== 'due' ? '' : null" @click="menu = menu === 'sort' ? null : 'sort'" :aria-expanded="menu === 'sort'" aria-haspopup="listbox">
                        <x-icon name="arrow-up-down" :size="15" />Sort<span x-show="sort !== 'due'" x-cloak class="font-normal text-fg-3">: <span x-text="{{ json_encode($sorts) }}[sort]"></span></span>
                    </button>
                    <ul x-cloak x-show="menu === 'sort'" role="listbox" aria-label="Sort by" class="{{ $pop }} min-w-52 p-1">
                        @foreach ($sorts as $k => $label)
                            <li><button type="button" role="option" :aria-selected="sort === '{{ $k }}'" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" :class="sort === '{{ $k }}' && 'font-semibold'" @click="sort = '{{ $k }}'; menu = null">{{ $label }}<span class="ml-auto text-accent" x-show="sort === '{{ $k }}'"><x-icon name="check" :size="14" /></span></button></li>
                        @endforeach
                        <li class="mt-1 border-t border-line px-2 pt-2 pb-1.5 text-[12px] text-fg-3">Missed tasks stay on top.</li>
                    </ul>
                </div>
            </div>
            <p class="px-1 text-[12px] text-fg-3">Drag a task onto a day column to plan it.</p>
        </div>
        <ul class="flex min-h-0 flex-1 flex-col gap-1.5 overflow-y-auto p-3">
            <template x-for="t in unscheduled" :key="t.id">
                <li draggable="true" @dragstart="drag($event, { kind: 'task', t })" @dragend="dragTask = null; over = null"
                    @click="if (!$event.target.closest('button')) { panel = t.id; drawer = false }"
                    class="group row-hover cursor-grab active:cursor-grabbing select-none flex items-start gap-2 rounded-md border border-line bg-panel px-2.5 py-2">
                    <x-icon name="grip-vertical" :size="15" class="mt-0.5 shrink-0 text-fg-3" />
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-[13px] truncate" x-text="t.title"></p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[12px] text-fg-3">
                            <span class="chip-route !inline-block max-w-[140px] truncate leading-5" :data-route="$store.tasks.route(t.project)" x-text="t.project ? $store.tasks.pname(t.project) : 'My tasks'"></span>
                            <span class="num" x-text="fmt(t.estimate || 60)"></span>
                            <span x-show="t.due" class="flex items-center gap-1 num" :class="$store.tasks.isOverdue(t) && 'text-danger font-semibold'">
                                <x-icon name="flag" :size="12" /><span x-text="$store.tasks.fmtDue(t.due)"></span>
                            </span>
                        </div>
                    </div>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm opacity-60 group-hover:opacity-100 focus-visible:opacity-100" @click="planToday(t)" :aria-label="'Plan “' + t.title + '” for today'" title="Plan for today"><x-icon name="calendar-plus" :size="15" /></button>
                </li>
            </template>
            <li x-show="!unscheduled.length" class="px-1 text-[13px] text-fg-3">Every open task has a plan.</li>
        </ul>
    </aside>
</div>
