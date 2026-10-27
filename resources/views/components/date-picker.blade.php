@props(['time' => true, 'past' => true, 'confirm' => 'Done', 'align' => 'left', 'max' => null])
{{-- Date (and optional time) picker. Bind it with x-model: the value is '' | 'YYYY-MM-DD' | 'YYYY-MM-DDTHH:MM'.
     The trigger is a named slot that can use `value`, `label`, `short`, `open` and `toggle()`.
     `max`: an Alpine expression for the last day that can be picked ('YYYY-MM-DD').
     Logic: Alpine.data('datePicker') in resources/js/tasks.js. --}}
<div x-data="datePicker({ time: {{ $time ? 'true' : 'false' }}, past: {{ $past ? 'true' : 'false' }}, right: {{ $align === 'right' ? 'true' : 'false' }}, max: {{ $max ? "() => $max" : 'null' }} })" x-modelable="value" @click.outside="open = false" @keydown.escape.stop="open = false" @scroll.window.capture="open && (open = false)" @resize.window="open = false"
     {{ $attributes->merge(['class' => 'relative']) }}>
    {{ $trigger }}

    <div x-cloak x-show="open" x-ref="pop" role="dialog" aria-label="Choose a date" :style="pos"
         class="panel-slide fixed z-50 w-[340px] overflow-hidden rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]">
        <div class="grid grid-cols-4 border-b border-line text-[12px] text-fg-2">
            @foreach ([['Today', 'sun', 'pick(today)'], ['Tomorrow', 'sunrise', 'pick(tomorrow)'], ['Next week', 'briefcase', 'pickNextWeek()'], ['Next month', 'moon', 'pickNextMonth()']] as [$text, $icon, $do])
                <button type="button" class="flex flex-col items-center gap-1 py-2.5 hover:bg-hover" @click="{{ $do }}"><x-icon :name="$icon" :size="18" />{{ $text }}</button>
            @endforeach
        </div>
        <div class="px-4 pt-3 pb-2">
            <div class="flex items-center">
                <span class="text-[14px] font-bold uppercase tracking-wide" x-text="monthLabel" aria-live="polite"></span>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="step(-1)" aria-label="Previous month"><x-icon name="chevron-left" :size="16" /></button>
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="step(1)" aria-label="Next month"><x-icon name="chevron-right" :size="16" /></button>
            </div>
            <div class="mt-2 grid grid-cols-7 border-b border-line pb-1.5 text-center text-[12px] font-semibold text-fg-3" aria-hidden="true">
                @foreach (['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $d)<span>{{ $d }}</span>@endforeach
            </div>
            <div class="mt-1.5 grid grid-cols-7">
                <template x-for="(c, i) in grid" :key="i">
                    <div class="flex h-9 items-center justify-center">
                        <button type="button" x-show="c" :disabled="off(c)" @click="pick(c.iso)" :aria-pressed="c && draft.date === c.iso" :aria-label="c && c.iso"
                                class="size-8 rounded-full text-[13px] num disabled:text-fg-3 disabled:cursor-default enabled:hover:bg-hover"
                                :class="c && draft.date === c.iso ? 'bg-accent text-on-accent font-semibold enabled:hover:bg-accent' : ''">
                            <span x-show="c && c.iso !== today" x-text="c && c.day"></span>
                            <x-icon name="sun" :size="15" class="mx-auto" x-show="c && c.iso === today" x-cloak />
                        </button>
                    </div>
                </template>
            </div>
        </div>
        <div class="flex flex-col gap-2 px-4 pb-3">
            @if ($time)
                <label class="flex items-center gap-2 text-[12px] text-fg-3"><x-icon name="clock" :size="16" /><span class="w-12">Time</span>
                    <input type="time" x-model="draft.time" class="input num flex-1" aria-label="Time (optional)">
                    <button type="button" x-show="draft.time" x-cloak class="p-1 hover:text-fg" @click="draft.time = ''" aria-label="Clear time"><x-icon name="x" :size="14" /></button></label>
            @endif
            <div class="flex items-center gap-2 pt-1">
                <button type="button" class="btn btn-quiet btn-sm" x-show="value" x-cloak @click="clear()">Clear</button>
                <button type="button" class="btn btn-quiet btn-sm ml-auto" @click="open = false">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" @click="commit()"><x-icon name="calendar" :size="14" />{{ $confirm }}</button>
            </div>
        </div>
    </div>
</div>
