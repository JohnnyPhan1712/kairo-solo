@php
    use App\Support\MockData;
    // The real Schedule (planner/schedule) passes $cfg, $waiting and $calendars from PlannerService::schedule; the mockup
    // builds the same shapes from MockData. An Unscheduled row: id, title, mins, code (project, '' = My tasks), chip, route,
    // due (label) and hoursLeft (to colour it, BR25).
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
@endphp
{{-- data-mode: day | week | month. $store.planner.startMode() picks it (?view=, else the last one used, else Week);
     planner.js switches it. --}}
<div data-planner="{{ json_encode($cfg) }}" data-mode="{{ request()->has('view') ? $view : 'week' }}"
     x-init="$el.dataset.mode = $store.planner.startMode(); $watch('drawer', (v) => { if (v) tray = false })"
     class="group/pl h-full flex min-h-0"
     x-data="{ tray: false, busy: null, converted: false, missed: null, quick: null, quickTitle: '' }"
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
            {{-- Không có khối Planned / Available như SP, nhường chỗ cho lưới (Planned / Available từng ngày vẫn ở đầu cột Week, Day) --}}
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
                    <span class="num">Unscheduled (<span x-text="$store.planner.unscheduled().length">0</span>)</span>
                </button>
            </div>
            @endunless
        </div>

        {{-- Busy event menu at the click, like the Planner board's (2026-11-15); details stay in the block's tooltip.
             Convert: POST /calendar-events/{event}/convert (one task per event at most, UC30). Hide: off Planner and Schedule. --}}
        @php($mi = 'flex h-9 w-full items-center gap-2.5 rounded-md px-2.5 text-left text-[13px] hover:bg-hover')
        <template x-if="busy">
            <div role="menu" class="panel-slide fixed z-50 w-52 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]" :aria-label="busy.title"
                 :style="`left:${Math.min(busy.x ?? 200, innerWidth - 216)}px;top:${Math.min((busy.y ?? 200) + 6, innerHeight - 140)}px`"
                 x-init="setTimeout(() => $el.querySelector('[role=menuitem]')?.focus())"
                 @click.outside="$event.target.closest('.fc-event') || (busy = null)" @keydown.escape.window="busy = null" @scroll.window="busy = null">
                <a role="menuitem" x-show="/^https?:\/\//i.test(busy.url)" :href="/^https?:\/\//i.test(busy.url) ? busy.url : null" target="_blank" rel="noopener noreferrer" class="{{ $mi }}" @click="busy = null"><x-icon name="external-link" :size="15" class="text-fg-3" />Open link</a>
                <button type="button" role="menuitem" x-show="!converted && (busy.point || busy.inboxTask)" class="{{ $mi }}" @click="$store.planner.convert(busy); busy = null"><x-icon name="plus" :size="15" class="text-fg-3" />Convert to task</button>
                <button type="button" role="menuitem" x-show="converted" class="{{ $mi }}" @click="panel = converted.id; busy = null"><x-icon name="circle-check" :size="15" class="text-fg-3" />Open task</button>
                <button type="button" role="menuitem" class="{{ $mi }}" @click="$store.planner.hide($store.planner.find(busy.id), !$store.planner.find(busy.id)?.hidden); busy = null">
                    <x-icon name="eye-off" :size="15" class="text-fg-3" x-show="!$store.planner.find(busy.id)?.hidden" /><x-icon name="eye" :size="15" class="text-fg-3" x-show="$store.planner.find(busy.id)?.hidden" /><span x-text="$store.planner.find(busy.id)?.hidden ? 'Unhide' : 'Hide'"></span></button>
            </div>
        </template>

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

    @include('planner.partials.unscheduled', ['id' => 'sch-tray'])

    {{-- A click on an empty slot of the grid (planner.js dateClick): a task of mine with a block at that time --}}
    <div x-cloak x-show="quick" role="dialog" aria-label="New task at this time" class="panel-slide fixed z-40 w-72 rounded-lg border border-line-strong bg-raised p-2 shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]"
         :style="quick && `top:${Math.min(quick.y + 8, innerHeight - 96)}px;left:${Math.max(8, Math.min(quick.x, innerWidth - 296))}px`">
        <p class="mb-1.5 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="alarm-clock" :size="13" /><span class="num" x-text="quick && quick.label"></span></p>
        <input x-ref="quick" x-model="quickTitle" class="input" placeholder="Task title, then Enter" aria-label="Task title"
               @keydown.enter.prevent="quickTitle.trim() && $store.planner.grid?.quickCreate(quickTitle.trim(), quick.start); quick = null"
               @keydown.escape.stop="quick = null" @blur="quick = null">
    </div>

</div>
