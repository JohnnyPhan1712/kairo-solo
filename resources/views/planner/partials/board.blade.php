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
@endphp
{{-- Planner board (2026-11-08, docs/notes/thiet-ke-planner-schedule.md): "From previous days" and seven day columns
     from today, built by buildDays (resources/js/planner-days.js) in Alpine.data('plannerBoard') of tasks.js. Part 1:
     planned for the day, no time; part 2: blocks and busy time; part 3: due that day. Rows drag between columns (HTML5),
     Due rows and Unscheduled tray rows drag onto a column. --}}
<div data-board data-planner="{{ json_encode($cfg) }}" x-data="plannerBoard" x-init="$watch('drawer', (v) => { if (v) tray = false })"
     class="h-full flex min-h-0" @dragend.window="over = null; dragTask = null">
    <section class="flex-1 min-w-0 flex flex-col min-h-0" aria-label="Planner">
        <div class="px-5 pt-4 pb-3 flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-line">
            <h1 class="text-[15px] font-semibold">Planner</h1>
            <p class="text-[12px] text-fg-3">Drag a task to another day, or from Due into a day's plan. Click a duration to change it.</p>
            <div class="ml-auto flex items-center gap-2">
                <button type="button" class="qa-btn" :data-set="tray ? '' : null" @click="tray = !tray; if (tray) drawer = false" :aria-expanded="tray" aria-controls="pl-tray">
                    <span class="num" x-text="'Unscheduled (' + unscheduled.length + ')'"></span>
                </button>
            </div>
        </div>

        <div class="flex-1 min-h-0 overflow-x-auto">
            <div class="flex h-full w-max gap-3 p-3">
                {{-- Open tasks planned before today, or whose last block passed (BR21): drag them onto a day --}}
                <template x-if="view.previous.items.length">
                    <section class="w-[300px] shrink-0 flex flex-col min-h-0 rounded-lg border border-danger/40 bg-panel" aria-label="From previous days">
                        <header class="px-3 pt-3 pb-2 border-b border-line">
                            <h2 class="text-[14px] font-semibold">From previous days</h2>
                            <p class="mt-1 text-[12px] text-fg-3 num"><span x-text="view.previous.items.length"></span> <span x-text="view.previous.items.length === 1 ? 'task' : 'tasks'"></span><span x-show="view.previous.total"> · <span x-text="fmt(view.previous.total)"></span></span></p>
                        </header>
                        <ul class="flex-1 overflow-y-auto p-2 flex flex-col gap-0.5">
                            <template x-for="r in view.previous.items" :key="r.key">@include('planner.partials.board-row')</template>
                        </ul>
                    </section>
                </template>

                <template x-for="d in view.days" :key="d.key">
                    <section class="w-[300px] shrink-0 flex flex-col min-h-0 rounded-lg border bg-panel transition-opacity"
                             :class="[over === d.key ? (offDay(d.key) ? 'border-danger' : 'border-accent') : 'border-line', offDay(d.key) && 'opacity-50']"
                             :aria-label="d.label"
                             @dragover.prevent="over = d.key" @drop.prevent="drop($event, d.key)">
                        <header class="px-3 pt-3 pb-2 border-b border-line">
                            <h2 class="flex items-center gap-1.5 text-[14px] font-semibold">
                                <x-icon name="sun" :size="15" class="text-warn" x-show="d.today" /><span x-text="d.label"></span><span x-show="d.today" class="font-normal text-fg-3">Today</span>
                            </h2>
                            <p class="mt-1 text-[12px] text-fg-3 num">Planned: <span class="text-fg-2" x-text="fmt(d.planned) || '0m'"></span> / Available: <span class="text-fg-2" x-text="d.off ? 'day off' : fmt(d.available) || '0m'"></span></p>
                            <div class="mt-1.5 h-1.5 rounded-full bg-raised overflow-hidden" role="presentation">
                                <div class="h-full rounded-full transition-[width] duration-200" :class="d.planned > d.available ? 'bg-danger' : 'bg-ok'"
                                     :style="`width:${d.available ? Math.min(100, Math.round(d.planned / d.available * 100)) : d.planned ? 100 : 0}%`"></div>
                            </div>
                            <p x-show="d.planned > d.available" class="mt-1 text-[12px] text-danger">Over by <span class="num" x-text="fmt(d.planned - d.available)"></span></p>
                        </header>

                        <div class="flex-1 overflow-y-auto p-2 flex flex-col gap-3">
                            {{-- Part 1: planned for the day, no time yet --}}
                            <div>
                                <ul class="flex flex-col gap-0.5">
                                    <template x-for="r in d.unplanned" :key="r.key">@include('planner.partials.board-row')</template>
                                </ul>
                                <p x-show="!d.unplanned.length && adding !== d.key" class="px-2 py-1.5 text-[12px] text-fg-3">No tasks</p>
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
                                <button type="button" x-show="adding !== d.key" class="btn btn-quiet btn-sm mt-0.5" @click="open(d.key)" :aria-label="'Add a task for ' + d.label"><x-icon name="plus" :size="14" />Add</button>
                            </div>

                            {{-- Part 2: blocks and busy time of the day --}}
                            <div x-show="d.timed.length">
                                <h3 class="flex items-center gap-1.5 px-2 pb-1 text-[12px] font-bold tracking-wider uppercase text-fg-3"><x-icon name="alarm-clock" :size="13" />Scheduled</h3>
                                <ul class="flex flex-col gap-0.5">
                                    <template x-for="r in d.timed" :key="r.key">@include('planner.partials.board-row')</template>
                                </ul>
                            </div>

                            {{-- Part 3: due that day (only to look at, not counted in Planned; open tasks can be dragged up to Part 1) --}}
                            <div x-show="d.due.length">
                                <h3 class="flex items-center gap-1.5 px-2 pb-1 text-[12px] font-bold tracking-wider uppercase text-fg-3"><x-icon name="flag" :size="13" />Due</h3>
                                <ul class="flex flex-col gap-0.5">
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
    <aside id="pl-tray" x-show="tray" x-cloak class="w-72 shrink-0 border-l border-line flex flex-col min-h-0" aria-label="Unscheduled tasks">
        <div class="flex h-11 shrink-0 items-center gap-2 border-b border-line px-4">
            <h2 class="text-[14px] font-semibold">Unscheduled</h2>
            <span class="badge num" x-text="unscheduled.length"></span>
            <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="tray = false" aria-label="Close Unscheduled"><x-icon name="x" :size="15" /></button>
        </div>
        <div class="px-3 pt-2.5 pb-1 flex flex-col gap-2">
            <select x-model="uProject" class="input h-8 text-[12px]" aria-label="Filter by project">
                <option value="*">All projects</option>
                <option value="">My tasks</option>
                <template x-for="p in $store.tasks.projects" :key="p.code"><option :value="p.code" x-text="p.name"></option></template>
            </select>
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
