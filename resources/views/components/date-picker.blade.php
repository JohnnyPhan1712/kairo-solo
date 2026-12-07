@props(['time' => true, 'past' => true, 'align' => 'left', 'min' => null, 'max' => null, 'task' => null, 'planTask' => null, 'placeholder' => 'Due date'])
{{-- Date (and optional time) picker, like Asana's (plan 2). Bind it with x-model: the value is '' | 'YYYY-MM-DD' |
     'YYYY-MM-DDTHH:MM'. Every pick applies at once; Escape or a click outside closes it.
     The trigger is a named slot that can use `value`, `label`, `short`, `open`, `toggle()` and `clear()`.
     `min`, `max`: Alpine expressions for the first and the last day that can be picked ('YYYY-MM-DD', '' for none).
     `task`: an Alpine expression for the task whose due date this is; the picker then also sets its start date (+ Start time)
     and shows the range (decision 2026-10-28).
     `planTask`: an Alpine expression for the task whose Planned date/time this is; picking a time schedules a time block.
     "Today" is today in the time zone of the Profile. Logic: Alpine.data('datePicker') in resources/js/tasks/widgets.js. --}}
<div x-data="datePicker({ time: {{ $time ? 'true' : 'false' }}, past: {{ $past ? 'true' : 'false' }}, right: {{ $align === 'right' ? 'true' : 'false' }}, min: {{ $min ? "() => $min" : 'null' }}, max: {{ $max ? "() => $max" : 'null' }}, task: {{ $task ? "() => $task" : 'null' }}, planTask: {{ $planTask ? "() => $planTask" : 'null' }} })" x-modelable="value" :class="open && 'dp-open'" @click.outside="open = false" @popover-open.window="open && !$el.contains($event.detail) && (open = false)" @keydown.escape.stop="open = false" @scroll.window.capture="open && !$refs.pop.contains($event.target) && (open = false)" @resize.window="open = false"
     {{ $attributes->merge(['class' => 'relative']) }}>
    {{ $trigger }}

    @php $box = 'flex h-8 min-w-0 flex-1 items-center rounded-md border bg-bg pl-2.5 pr-1 text-[13px] num'; @endphp
    {{-- x-if: mỗi dòng việc có vài bộ chọn ngày, dựng sẵn bảng (~460 phần tử) cho tất cả làm DOM lên hàng trăm nghìn --}}
    <template x-if="open">
    <div x-cloak x-show="open" x-ref="pop" role="dialog" aria-label="Choose a date" :style="pos" @change.stop
         class="panel-slide fixed z-50 w-[300px] overflow-hidden rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_var(--shade)]">
        {{-- Dates: + Start date (or the start box) | the due date. Type DD/MM/YY or click a day; the box in focus takes it. --}}
        <div class="flex items-center gap-2 px-3 pt-3">
            <button type="button" x-show="canStart && !draft.hasStart" class="btn btn-quiet btn-sm -ml-1 flex-1 justify-start text-fg-3" @click="addStart()"><x-icon name="plus" :size="14" />Start date</button>
            <label x-show="draft.hasStart" x-cloak class="{{ $box }}" :class="draft.edge === 'start' ? 'border-accent ring-1 ring-accent' : 'border-line-strong'">
                <input class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[13px] focus:outline-none focus:ring-0" placeholder="Start date" aria-label="Start date, DD/MM/YY" :value="dmy(draft.start)"
                       @focus="draft.edge = 'start'; draft.start && show(draft.start)" @change="typed('start', $event.target)" @keydown.enter.prevent="$event.target.blur()">
                <button type="button" class="grid size-6 place-items-center rounded text-fg-3 hover:text-fg" @click="removeStart()" aria-label="Remove the start date"><x-icon name="x" :size="13" /></button>
            </label>
            <label class="{{ $box }}" :class="draft.edge === 'due' ? 'border-accent ring-1 ring-accent' : 'border-line-strong'">
                <input x-ref="due" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[13px] focus:outline-none focus:ring-0" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}, DD/MM/YY" :value="dmy(draft.date)"
                       @focus="draft.edge = 'due'; draft.date && show(draft.date)" @change="typed('due', $event.target)" @keydown.enter.prevent="$event.target.blur()">
                <button type="button" x-show="draft.date" class="grid size-6 place-items-center rounded text-fg-3 hover:text-fg" @click="clear(false)" aria-label="Remove the date"><x-icon name="x" :size="13" /></button>
            </label>
        </div>
        @if ($time)
            {{-- Start time (under Start date when hasStart) and Due/Planned time: every 30 minutes; ✕ drops the time and keeps the day --}}
            <div x-show="draft.timeOn || isMs" x-cloak class="flex items-center gap-2 px-3 pt-2" x-data="{ listDue: false, listStart: false }" @click.outside="listDue = false; listStart = false" @keydown.escape.stop="listDue = false; listStart = false">
                <div x-show="draft.hasStart" class="relative flex-1 min-w-0">
                    <div class="{{ $box }} border-line-strong">
                        <button type="button" class="min-w-0 flex-1 text-left" :class="!draft.startTime && 'text-fg-3'" @click="listStart = !listStart; listDue = false" :aria-expanded="listStart" aria-haspopup="listbox" x-text="draft.startTime || 'Start time'"></button>
                        <button type="button" x-show="draft.startTime" class="grid size-6 place-items-center rounded text-fg-3 hover:text-fg" @click="setStartTime('')" aria-label="Remove start time"><x-icon name="x" :size="13" /></button>
                    </div>
                    <ul x-show="listStart" role="listbox" aria-label="Start time" class="absolute right-0 left-0 z-10 mt-1 max-h-48 overflow-y-auto rounded-md border border-line-strong bg-raised p-1 shadow-lg">
                        <template x-for="s in slots" :key="'st'+s">
                            <li><button type="button" role="option" :aria-selected="draft.startTime === s" class="flex h-7 w-full items-center rounded px-2 text-[13px] num hover:bg-hover" :class="draft.startTime === s && 'bg-accent-soft font-semibold'" @click="setStartTime(s); listStart = false" x-text="s"></button></li>
                        </template>
                    </ul>
                </div>
                <div class="relative min-w-0" :class="draft.hasStart || isMs || planTask ? 'flex-1' : 'ml-auto w-[calc(50%-0.25rem)]'">
                    <div class="{{ $box }} border-line-strong">
                        <button type="button" class="min-w-0 flex-1 text-left" :class="!draft.time && 'text-fg-3'" @click="listDue = !listDue; listStart = false; listDue && $nextTick(() => $refs.slots.querySelector('[aria-selected=true]')?.scrollIntoView({ block: 'center' }))" :aria-expanded="listDue" aria-haspopup="listbox" x-text="draft.time || (planTask ? 'Planned time' : 'Due time')"></button>
                        <button type="button" x-show="draft.time" class="grid size-6 place-items-center rounded text-fg-3 hover:text-fg" @click="setTime('')" aria-label="Remove the time"><x-icon name="x" :size="13" /></button>
                    </div>
                    <ul x-show="listDue" x-ref="slots" role="listbox" aria-label="Due time" class="absolute right-0 left-0 z-10 mt-1 max-h-48 overflow-y-auto rounded-md border border-line-strong bg-raised p-1 shadow-lg">
                        <template x-for="s in slots" :key="s">
                            <li><button type="button" role="option" :aria-selected="draft.time === s" class="flex h-7 w-full items-center rounded px-2 text-[13px] num hover:bg-hover" :class="draft.time === s && 'bg-accent-soft font-semibold'" @click="setTime(s); listDue = false" x-text="s"></button></li>
                        </template>
                    </ul>
                </div>
            </div>
        @endif
        <div class="px-3 pt-3 pb-2">
            <div class="flex items-center">
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="step(-1)" aria-label="Previous month"><x-icon name="chevron-left" :size="16" /></button>
                <span class="flex-1 text-center text-[13px] font-semibold" x-text="monthLabel" aria-live="polite"></span>
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="step(1)" aria-label="Next month"><x-icon name="chevron-right" :size="16" /></button>
            </div>
            <div class="mt-2 grid grid-cols-7 text-center text-[12px] font-semibold text-fg-3" aria-hidden="true">
                <template x-for="(d, i) in ((($store.prefs?.weekStart ?? window.kairoPrefs?.weekStart) === 0) ? 'SMTWTFS' : 'MTWTFSS').split('')" :key="i"><span x-text="d"></span></template>
            </div>
            {{-- 6 weeks; days of the months around are faded; the range between start and due is shaded end to end --}}
            <div class="mt-1 grid grid-cols-7">
                <template x-for="c in grid" :key="c.iso">
                    <div class="flex h-9 items-center justify-center" :class="[inRange(c) && 'bg-accent-soft', c.iso === draft.start && draft.hasStart && draft.date > draft.start && 'rounded-l-full bg-accent-soft', c.iso === draft.date && draft.hasStart && draft.start && draft.start < draft.date && 'rounded-r-full bg-accent-soft']">
                        <button type="button" :disabled="off(c)" @click="pick(c.iso)" :aria-pressed="isEnd(c)" :aria-label="c.iso + (c.iso === today ? ', today' : '')"
                                class="relative size-8 rounded-full text-[13px] num disabled:cursor-default disabled:opacity-40 enabled:hover:bg-hover"
                                :class="isEnd(c) ? 'bg-accent text-on-accent font-semibold enabled:hover:bg-accent' : repeatHit(c) ? 'bg-accent/30 text-fg' : c.out ? 'text-fg-3' : c.iso === today ? 'font-bold text-accent-text' : ''">
                            <span x-text="c.day"></span>
                            <span x-show="c.iso === today && !isEnd(c)" class="absolute bottom-1 left-1/2 size-1 -translate-x-1/2 rounded-full bg-accent"></span>
                        </button>
                    </div>
                </template>
            </div>
        </div>
        @if ($task)
            {{-- Đợt 9, mục Repeats như Asana: kiểu lặp, thứ trong tuần, n ngày sau khi xong; lịch tô các lần lặp tới.
                 Giá trị là chuỗi TaskDates::REPEAT_RULE, xong việc thì sinh lần kế tiếp (TaskCopyService::repeat). --}}
            <div x-show="canRepeat && rep.kind" x-cloak class="border-t border-line px-3 py-2.5 text-[13px]">
                {{-- Kiểu lặp: dropdown cùng kiểu danh sách giờ ở trên (không dùng select của trình duyệt) --}}
                <div class="flex items-center" x-data="{ kinds: false }" @click.outside="kinds = false" @keydown.escape.stop="kinds = false">
                    <span class="font-semibold">Repeats</span>
                    <div class="relative ml-auto">
                        <button type="button" class="flex h-7 items-center gap-1 rounded-md px-2 text-fg-2 hover:bg-hover" @click="kinds = !kinds" :aria-expanded="kinds" aria-haspopup="listbox">
                            <span x-text="{ daily: 'Daily', weekly: 'Weekly', monthly: 'Monthly', yearly: 'Yearly', periodic: 'Periodically' }[rep.kind]"></span><x-icon name="chevron-down" :size="14" />
                        </button>
                        <ul x-show="kinds" x-cloak role="listbox" aria-label="Repeats" class="absolute right-0 bottom-full z-10 mb-1 w-36 rounded-md border border-line-strong bg-raised p-1 shadow-lg">
                            @foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly', 'periodic' => 'Periodically'] as $k => $label)
                                <li><button type="button" role="option" :aria-selected="rep.kind === '{{ $k }}'" class="flex h-7 w-full items-center rounded px-2 text-[13px] hover:bg-hover" :class="rep.kind === '{{ $k }}' && 'bg-accent-soft font-semibold'" @click="setRepeatKind('{{ $k }}'); kinds = false">{{ $label }}</button></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <div x-show="rep.kind === 'weekly'" class="mt-2">
                    <p class="font-semibold">On these days</p>
                    {{-- Thứ là nút tròn bật/tắt như ô ngày của lịch; giữ ít nhất một thứ --}}
                    <div class="mt-1.5 grid grid-cols-7 justify-items-center" role="group" aria-label="On these days">
                        @foreach ([1 => 'M', 2 => 'T', 3 => 'W', 4 => 'T', 5 => 'F', 6 => 'S', 0 => 'S'] as $n => $d)
                            <button type="button" class="size-8 rounded-full border text-[12px] font-semibold" :aria-pressed="rep.days.includes({{ $n }})"
                                    :class="rep.days.includes({{ $n }}) ? 'border-accent bg-accent text-on-accent' : 'border-line-strong text-fg-2 hover:bg-hover'"
                                    @click="toggleDay({{ $n }})" aria-label="{{ ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$n] }}">{{ $d }}</button>
                        @endforeach
                    </div>
                </div>
                <p x-show="rep.kind === 'monthly'" class="mt-1.5 text-[12px] text-fg-3" x-text="'On day ' + +(draft.date || today).slice(8) + ' of every month'"></p>
                <p x-show="rep.kind === 'yearly'" class="mt-1.5 text-[12px] text-fg-3" x-text="'Every year on ' + dmy(draft.date || today).slice(0, 5)"></p>
                <label x-show="rep.kind === 'periodic'" class="mt-1.5 flex items-center gap-2 text-[12px] text-fg-3">
                    <input type="number" min="1" max="999" class="input h-7 w-16 text-[13px] num" :value="rep.n" @change="setPeriod($event.target.value)" aria-label="Days after completion">
                    days after the task is completed
                </label>
            </div>
        @endif
        <div class="flex items-center border-t border-line px-3 py-2">
            @if ($time)
                <button type="button" x-show="!isMs" class="btn btn-quiet btn-icon btn-sm" :class="draft.timeOn && '!bg-accent-soft !text-accent-text'" @click="toggleTime()" :aria-pressed="draft.timeOn" aria-label="Due time" title="Due time"><x-icon name="clock" :size="16" /></button>
            @endif
            @if ($task)
                <button type="button" x-show="canRepeat" class="btn btn-quiet btn-icon btn-sm ml-1" :class="rep.kind && '!bg-accent-soft !text-accent-text'" @click="toggleRepeat()" :aria-pressed="!!rep.kind" aria-label="Repeat" title="Set to repeat"><x-icon name="repeat" :size="16" /></button>
            @endif
            <button type="button" class="btn btn-quiet btn-sm ml-auto" :disabled="!draft.date && !draft.start" @click="clear()">Clear</button>
        </div>
    </div>
    </template>
</div>
