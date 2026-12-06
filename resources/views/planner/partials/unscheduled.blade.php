{{-- Unscheduled tray of Planner and Schedule (2026-11-15: one tray, one list, $store.planner.unscheduled). Cards look like the
     board's task rows. $board: Planner drags with HTML5 onto day columns; Schedule drags with FullCalendar's Draggable
     ([data-waiting] [data-task], planner.js). The parent owns `tray`. --}}
@php
    $board ??= false;
    $chip = 'inline-flex items-center gap-1.5 h-8 px-3 rounded-full border border-line-strong text-[13px] text-fg-2 hover:bg-hover';
    $pop = 'panel-slide absolute top-full right-0 z-40 mt-1.5 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_var(--shade)]';
    $sorts = ['due' => 'Due date', 'alpha' => 'Alphabetical', 'project' => 'Project'];
@endphp
<aside x-show="tray" x-cloak class="w-80 shrink-0 border-l border-line flex flex-col min-h-0 max-md:fixed max-md:inset-x-0 max-md:top-12 max-md:bottom-0 max-md:z-30 max-md:w-full max-md:border-l-0 max-md:bg-bg" aria-label="Unscheduled tasks" id="{{ $id }}"
       x-data="{ filter: { projects: [], calendars: [] }, sort: 'due', menu: null,
                 flip(key, v) { const l = this.filter[key]; this.filter[key] = l.includes(v) ? l.filter((x) => x !== v) : [...l, v] },
                 get filters() { return this.filter.projects.length + this.filter.calendars.length },
                 get list() { return this.$store.planner.unscheduled({ filter: this.filter, sort: this.sort }) },
                 lateOpen: false, get late() { return {{ $board ? '[]' : 'this.$store.planner.previous({ filter: this.filter })' }} } }">
    <div class="px-4 pt-3 pb-2.5 border-b border-line flex flex-col gap-2">
        <div class="flex items-center gap-2">
            <h2 class="text-[14px] font-semibold">Unscheduled</h2>
            <span class="badge num" x-text="list.length"></span>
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
                </ul>
            </div>
        </div>
    </div>
    <ul data-waiting class="flex min-h-0 flex-1 flex-col overflow-y-auto px-2 py-1">
        @unless ($board)
            {{-- 2026-11-28 (như SP): "From previous days" của Planner (so với ngày kế hoạch, không phải hạn nên không gọi Overdue), thu gọn; kéo vào lưới để xếp lại. 2026-12-02: mở ra thì thẻ có vạch màu, vạch ngăn với phần còn lại; tiêu đề dính khi cuộn --}}
            <li x-show="late.length" class="border-b border-line/60 bg-bg" :class="lateOpen && 'sticky -top-1 z-10'">
                <button type="button" class="flex h-9 w-full items-center gap-1.5 px-2 text-left text-[13px] font-semibold text-fg-2 hover:bg-hover rounded-md"
                        @click="lateOpen = !lateOpen" :aria-expanded="lateOpen" :aria-label="'From previous days, ' + late.length">
                    <x-icon name="chevron-right" :size="14" class="transition-transform" ::class="lateOpen && 'rotate-90'" />From previous days<span class="badge badge-warn num" x-text="late.length"></span>
                </button>
            </li>
            <template x-for="t in (lateOpen ? late : [])" :key="'o' + t.id">
                @include('planner.partials.tray-card', ['late' => true])
            </template>
            {{-- chỉ một vạch ngăn nhóm From previous days với phần còn lại (tiêu đề Unscheduled lặp lại tiêu đề khay, người dùng bỏ 2026-12-02) --}}
            <li x-show="lateOpen && late.length && list.length" x-cloak role="separator" class="my-2 border-t-2 border-line-strong" data-tray-rest></li>
        @endunless
        <template x-for="t in list" :key="t.id">
            @include('planner.partials.tray-card')
        </template>
        <li x-show="!list.length && !late.length" class="px-2 py-3 text-[13px] text-fg-3" x-text="filters ? 'No task here matches the filter.' : 'Every open task has a plan.'"></li>
    </ul>
</aside>
