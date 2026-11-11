@php
    use App\Support\MockData;
    // The real Schedule (planner/schedule) passes $cfg, $waiting and $calendars from PlannerService::schedule; the mockup
    // builds the same shapes from MockData. An Unscheduled row: id, title, mins, code (project, '' = My tasks), chip, route,
    // due (label) and hoursLeft (to colour it, BR19).
    $mock = ! isset($cfg);
    if ($mock) {
        $view = in_array($view ?? 'day', ['day', 'week', 'month'], true) ? $view : 'day';
        $cfg = [
            'view' => $view,
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request('date')) ? request('date') : MockData::DATE,
            'now' => MockData::NOW,
            'hours' => MockData::hours(), // working hours per weekday (Settings > Profile and hours)
            'events' => MockData::events(),
        ];
        $waiting = array_map(fn ($t) => ['id' => $t['id'], 'title' => $t['title'], 'mins' => $t['mins'], 'code' => $t['project'], 'chip' => $t['project'] ?: null,
            'route' => MockData::route($t['project']), 'due' => $t['due'] ?: null,
            'hoursLeft' => $t['due'] ? (strtotime(MockData::dueAt($t['due'])) - strtotime(MockData::NOW)) / 3600 : null], MockData::waiting());
        $calendars = MockData::sources();
    }
    $view = $cfg['view'];
    $chip = 'inline-flex items-center gap-1.5 h-8 px-3 rounded-full border border-line-strong text-[13px] text-fg-2 hover:bg-hover';
    $pop = 'panel-slide absolute top-full right-0 z-40 mt-1.5 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]';
    $sorts = ['due' => 'Due date', 'alpha' => 'Alphabetical', 'project' => 'Project'];
@endphp
{{-- data-mode: day | week | month. $store.planner.startMode() picks it (?view=, else the last one used, else Week);
     planner.js switches it. --}}
<div data-planner="{{ json_encode($cfg) }}" data-mode="{{ request()->has('view') ? $view : 'week' }}"
     x-init="$el.dataset.mode = $store.planner.startMode(); $watch('drawer', (v) => { if (v) tray = false })"
     class="group/pl h-full flex min-h-0"
     x-data="{ tray: false, busy: null, converted: false, missed: null, filter: { projects: [], calendars: [] }, sort: 'due', menu: null, quick: null, quickTitle: '',
               flip(key, v) { const l = this.filter[key]; this.filter[key] = l.includes(v) ? l.filter((x) => x !== v) : [...l, v] },
               get filters() { return this.filter.projects.length + this.filter.calendars.length } }"
     @busy-click.window="busy = $event.detail; converted = busy.converted && $store.tasks.get(busy.task) ? { id: busy.task, created: false } : false; missed = null"
     @block-click.window="if ($event.detail.missed) { missed = $event.detail; busy = null } else if ($event.detail.taskId) { panel = $event.detail.taskId; drawer = false }"
     @grid-create.window="quick = $event.detail; quickTitle = ''; $nextTick(() => $refs.quick.focus())"
>

    {{-- Grid --}}
    <section class="flex-1 min-w-0 flex flex-col min-h-0" aria-label="Schedule">
        <div class="px-5 pt-4 pb-3 flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-line">
            @if ($embed ?? false)
            <div class="min-w-0 flex-1 flex items-center gap-1.5">
                <button type="button" data-nav="prev" class="btn btn-quiet btn-icon btn-sm" aria-label="Previous"><x-icon name="chevron-left" :size="16" /></button>
                {{-- Ngăn Schedule ngày: nút Today là mặt trời giữa ‹ › cho gọn; đầu cột lưới đã có thứ và ngày --}}
                <button type="button" data-nav="today" class="btn btn-quiet btn-icon btn-sm" aria-label="Today" title="Today"><x-icon name="sun" :size="16" /></button>
                <button type="button" data-nav="next" class="btn btn-quiet btn-icon btn-sm" aria-label="Next"><x-icon name="chevron-right" :size="16" /></button>
                <h2 data-range-title class="sr-only"></h2>
            </div>
            @else
            {{-- Like SP's schedule: the views as icons, then ‹ ☀ ›; the range title sits at the right --}}
            <div class="shrink-0 flex items-center gap-3">
                <div class="flex items-center gap-0.5 rounded-md bg-raised p-0.5" role="group" aria-label="View">
                    @foreach (['day' => ['Day', 'rows-3'], 'week' => ['Week', 'columns-3'], 'month' => ['Month', 'calendar-days']] as $k => [$label, $icon])
                        <button type="button" data-view="{{ $k }}" aria-pressed="false" class="grid size-8 place-items-center rounded text-fg-2 hover:text-fg aria-pressed:bg-accent aria-pressed:text-on-accent" aria-label="{{ $label }}" title="{{ $label }}"><x-icon :name="$icon" :size="17" /></button>
                    @endforeach
                </div>
                <div class="flex items-center gap-0.5">
                    <button type="button" data-nav="prev" class="btn btn-quiet btn-icon btn-sm" aria-label="Previous"><x-icon name="chevron-left" :size="17" /></button>
                    <button type="button" data-nav="today" class="btn btn-quiet btn-icon btn-sm" aria-label="Today" title="Today"><x-icon name="sun" :size="17" /></button>
                    <button type="button" data-nav="next" class="btn btn-quiet btn-icon btn-sm" aria-label="Next"><x-icon name="chevron-right" :size="17" /></button>
                </div>
            </div>
            @endif

            @unless ($embed ?? false)
            <div class="min-w-[220px]">
                <p class="text-[12px] text-fg-3">Planned / Available</p>
                <p class="text-[15px] font-semibold num"><span data-planned>0h</span> <span class="text-fg-3 font-normal">/</span> <span data-available>9h</span></p>
                <div class="mt-1.5 h-1.5 w-full rounded-full bg-raised overflow-hidden"><div data-bar class="h-full rounded-full bg-accent transition-[width] duration-200 data-[state=tight]:bg-warn data-[state=over]:bg-danger" style="width:0%"></div></div>
            </div>

            <span data-overlap-badge hidden class="badge badge-warn"><x-icon name="triangle-alert" :size="13" /><span data-overlap-text></span></span>
            <span data-late-badge hidden class="badge badge-danger"><x-icon name="calendar-x" :size="13" /><span data-late-text></span></span>
            <span data-miss-badge hidden class="badge badge-danger"><x-icon name="calendar-x" :size="13" /><span data-miss-badge-text></span></span>
            <span data-over-badge hidden class="badge badge-danger"><x-icon name="circle-alert" :size="13" />Over capacity</span>

            <div class="ml-auto flex items-center gap-2">
                @if ($mock)
                    <div class="flex items-center gap-1.5 mr-1" role="group" aria-label="Highlight a route">
                        <span class="text-[12px] text-fg-3 mr-0.5">Highlight</span>
                        @foreach (['WDG' => 1, 'DBL' => 6, 'TT' => 4, 'EXM' => 5] as $code => $r)
                            <button type="button" data-focus-btn="{{ $r }}" aria-pressed="false" class="chip-route" data-route="{{ $r }}">{{ $code }}</button>
                        @endforeach
                    </div>
                @endif
                <h2 data-range-title class="text-[17px] font-semibold leading-tight whitespace-nowrap"></h2>
                <button type="button" class="qa-btn" :data-set="tray ? '' : null" @click="tray = !tray; if (tray) drawer = false" :aria-expanded="tray" aria-controls="sch-tray">
                    <span class="num">Unscheduled (<span data-queue-count>0</span>)</span>
                </button>
            </div>
            @endunless
        </div>

        {{-- Busy event detail: inline, not a modal --}}
        <div x-cloak x-show="busy" class="px-5 py-3 border-b border-line bg-panel flex items-start gap-3 panel-slide" :data-route="busy && busy.route">
            <span class="chip-route mt-0.5" x-text="busy && busy.code"></span>
            <div class="min-w-0 flex-1 space-y-0.5">
                <p class="font-semibold truncate" x-text="busy && busy.title"></p>
                <p class="text-[12px] text-fg-3"><span x-text="busy && busy.source"></span> · <span class="num" x-text="busy && busy.when"></span> · <span x-text="busy && (busy.point || busy.inboxTask) ? 'Calendar item' : 'Busy time, read-only'"></span><span x-show="busy && $store.planner.find(busy.id)?.hidden"> · Hidden</span></p>
                {{-- Phần F + cải tiến 2026-11-08: hiển thị đầy đủ tên môn, địa điểm, link, người tổ chức, người tham gia và mô tả như ở Inbox --}}
                <p x-show="busy && (busy.course || busy.location || busy.url || busy.organizer || busy.attendees)" class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1 text-[12px] text-fg-2">
                    <span x-show="busy && busy.course" class="inline-flex items-center gap-1"><x-icon name="graduation-cap" :size="13" class="text-fg-3" /><span x-text="busy && busy.course"></span></span>
                    <span x-show="busy && busy.location" class="inline-flex items-center gap-1"><x-icon name="map-pin" :size="13" class="text-fg-3" /><span x-text="busy && busy.location"></span></span>
                    <span x-show="busy && busy.organizer" class="inline-flex items-center gap-1"><x-icon name="user" :size="13" class="text-fg-3" /><span x-text="busy && ('Organizer: ' + busy.organizer)"></span></span>
                    <span x-show="busy && busy.attendees" class="inline-flex items-center gap-1"><x-icon name="users" :size="13" class="text-fg-3" /><span x-text="busy && ('Attendees: ' + busy.attendees)"></span></span>
                    <a x-show="busy && busy.url" :href="busy && /^https?:\/\//i.test(busy.url) ? busy.url : null" target="_blank" rel="noopener noreferrer" class="inline-flex min-w-0 items-center gap-1 text-accent-text underline underline-offset-2"><x-icon name="link" :size="13" class="shrink-0 text-fg-3" /><span class="truncate max-w-[40ch]" x-text="busy && busy.url"></span></a>
                </p>
                <p x-show="busy && busy.description" class="text-[12px] text-fg-2 whitespace-pre-line line-clamp-3" x-text="busy && busy.description"></p>
            </div>
            <div class="ml-auto flex items-center gap-2 shrink-0">
                {{-- A deadline or Inbox-linked calendar event becomes a task of mine right away (My tasks, first section), due
                     when the event is. The real app: POST /calendar-events/{event}/convert (one task per event at most, UC27). --}}
                <template x-if="!converted && busy && (busy.point || busy.inboxTask)">
                    <x-btn size="sm" variant="primary" icon="arrow-up-right" @click="converted = await $store.planner.convert(busy)">Convert to task</x-btn>
                </template>
                {{-- Hide this event (2026-11-07): off Planner and Schedule, not busy time; Unhide while hidden ones are shown --}}
                <x-btn size="sm" icon="eye-off" x-show="busy && !$store.planner.find(busy.id)?.hidden" @click="$store.planner.hide($store.planner.find(busy.id), true); busy = null">Hide</x-btn>
                <x-btn size="sm" icon="eye" x-show="busy && $store.planner.find(busy.id)?.hidden" @click="$store.planner.hide($store.planner.find(busy.id), false)">Unhide</x-btn>
                <template x-if="converted">
                    <button type="button" class="flex items-center gap-1.5 text-ok text-[13px] font-semibold hover:underline underline-offset-2" @click="panel = converted.id"><x-icon name="circle-check" :size="15" /><span x-text="converted.created ? 'Added to My tasks. Open it' : 'Already a task. Open it'"></span></button>
                </template>
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="busy = null" aria-label="Dismiss"><x-icon name="x" :size="15" /></button>
            </div>
        </div>

        {{-- Missed block: what to do with it. Inline, not a modal. Nothing is moved on its own. --}}
        <div x-cloak x-show="missed" class="px-5 py-3 border-b border-danger/40 bg-danger/10 flex items-center gap-3 panel-slide" :data-route="missed && missed.route" role="status">
            <span class="chip-route" x-show="missed && missed.code" x-text="missed && missed.code"></span>
            <div class="min-w-0">
                <p class="font-semibold truncate" x-text="missed && missed.title"></p>
                <p class="text-[12px] text-fg-2"><span class="font-semibold text-danger">Missed</span> · planned <span class="num" x-text="missed && missed.when"></span> · not completed</p>
            </div>
            <div class="ml-auto flex items-center gap-2">
                <x-btn size="sm" variant="primary" icon="check" @click="$dispatch('missed-act', { act: 'done', id: missed.taskId }); missed = null">Mark complete</x-btn>
                <x-btn size="sm" icon="calendar-plus" @click="$dispatch('missed-act', { act: 'again', id: missed.taskId }); missed = null">Reschedule</x-btn>
                <x-btn size="sm" icon="trash-2" @click="$dispatch('missed-act', { act: 'remove', id: missed.taskId }); missed = null">Remove block</x-btn>
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="panel = missed.taskId; missed = null" aria-label="Open details" title="Open details"><x-icon name="panel-right" :size="15" /></button>
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="missed = null" aria-label="Dismiss"><x-icon name="x" :size="15" /></button>
            </div>
        </div>

        <div data-grid class="flex-1 min-h-0 px-3 pb-3 pt-1"></div>
    </section>

    {{-- Unscheduled tray: open tasks of mine that still need a slot or day plan --}}
    <aside id="sch-tray" x-show="tray" x-cloak class="w-80 shrink-0 border-l border-line flex flex-col min-h-0" aria-label="Unscheduled tasks">
        <div class="px-4 pt-3 pb-2.5 border-b border-line flex flex-col gap-2">
            <div class="flex items-center gap-2">
                <h2 class="text-[14px] font-semibold">Unscheduled</h2>
                <span class="badge num" data-queue-count>0</span>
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
            <div data-miss-bar hidden class="flex items-center gap-2 rounded-md border border-danger/40 bg-danger/10 py-1.5 pl-2.5 pr-1.5 text-[12px]" role="status">
                <x-icon name="calendar-x" :size="14" class="shrink-0 text-danger" />
                <span data-miss-bar-text class="min-w-0"></span>
                <button type="button" data-reschedule-all class="btn btn-sm ml-auto shrink-0">Reschedule all</button>
            </div>
        </div>
        <div data-waiting class="flex-1 overflow-y-auto px-2 py-3">
            <p data-queue-empty hidden class="px-2 py-3 text-[13px] text-fg-3"></p>
            <ul data-queue class="flex flex-col gap-1.5">
                @foreach ($waiting as $t)
                    <li hidden draggable="true" data-task="{{ $t['id'] }}" data-title="{{ $t['title'] }}" data-minutes="{{ $t['mins'] }}" data-code="{{ $t['code'] }}" data-chip="{{ $t['chip'] }}" data-route="{{ $t['route'] }}"
                        @click="if (!$event.target.closest('button')) panel = {{ $t['id'] }}"
                        class="group row-hover cursor-grab active:cursor-grabbing select-none flex items-start gap-2 rounded-md border border-line bg-panel px-2.5 py-2 data-[missed=1]:border-danger/50">
                        <x-icon name="grip-vertical" :size="15" class="mt-0.5 text-fg-3" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-[13px] truncate">{{ $t['title'] }}</p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[12px] text-fg-3">
                                @if ($t['chip'])<x-chip :code="$t['chip']" :route="$t['route']" />@else<span class="flex items-center gap-1"><x-icon name="lock" :size="12" />My tasks</span>@endif
                                <span class="num">{{ $t['mins'] >= 60 ? intdiv($t['mins'], 60) . 'h' : '' }}{{ $t['mins'] % 60 ? ' ' . $t['mins'] % 60 . 'm' : '' }}</span>
                                @if ($t['due'])
                                    <span class="flex items-center gap-1 num {{ $t['hoursLeft'] < 0 ? 'text-danger font-semibold' : ($t['hoursLeft'] <= 96 ? 'text-warn' : '') }}" title="Due {{ $t['due'] }}"><x-icon name="flag" :size="12" />{{ $t['due'] }}</span>
                                @endif
                                <span data-missed-badge hidden class="badge badge-danger"><x-icon name="calendar-x" :size="12" />Missed</span>
                                <span data-next class="num w-full empty:hidden"></span>
                            </div>
                        </div>
                        <button type="button" data-add class="btn btn-quiet btn-icon btn-sm opacity-60 group-hover:opacity-100 focus-visible:opacity-100" aria-label="Schedule “{{ $t['title'] }}” in the first free slot" title="Schedule in the first free slot"><x-icon name="calendar-plus" :size="15" /></button>
                    </li>
                @endforeach
            </ul>
        </div>
    </aside>

    {{-- A click on an empty slot of the grid (planner.js dateClick): a task of mine with a block at that time --}}
    <div x-cloak x-show="quick" role="dialog" aria-label="New task at this time" class="panel-slide fixed z-40 w-72 rounded-lg border border-line-strong bg-raised p-2 shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]"
         :style="quick && `top:${Math.min(quick.y + 8, innerHeight - 96)}px;left:${Math.max(8, Math.min(quick.x, innerWidth - 296))}px`">
        <p class="mb-1.5 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="alarm-clock" :size="13" /><span class="num" x-text="quick && quick.label"></span></p>
        <input x-ref="quick" x-model="quickTitle" class="input" placeholder="Task title, then Enter" aria-label="Task title"
               @keydown.enter.prevent="quickTitle.trim() && $store.planner.grid?.quickCreate(quickTitle.trim(), quick.start); quick = null"
               @keydown.escape.stop="quick = null" @blur="quick = null">
    </div>

</div>
