{{-- Tuần như Asana: ‹ › "Nov 30 - Dec 6" (bấm mở lịch, chọn ngày nào thì sang tuần đó) --}}
<div class="flex items-center">
    <button type="button" class="btn btn-quiet btn-icon" @click="step(-1)" aria-label="Previous week" title="Previous week"><x-icon name="chevron-left" :size="16" /></button>
    <x-date-picker x-model="jump" :time="false" placeholder="Go to a week">
        <x-slot:trigger>
            <button type="button" class="h-8 rounded-md px-2 text-[13px] font-semibold whitespace-nowrap text-fg-2 num hover:bg-hover hover:text-fg" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-live="polite">
                <span class="sr-only">Week of </span><span x-text="weekText"></span>
            </button>
        </x-slot:trigger>
    </x-date-picker>
    <button type="button" class="btn btn-quiet btn-icon" @click="step(1)" aria-label="Next week" title="Next week"><x-icon name="chevron-right" :size="16" /></button>
</div>
