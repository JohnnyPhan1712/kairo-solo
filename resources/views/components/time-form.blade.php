@props(['model' => 'f'])
{{-- Form một lần ghi giờ như Asana (BR105): ô thời lượng (gợi ý thả xuống), ngày, avatar; Billing, Description; nút ở slot. Dùng ở
     popup Actual time của việc và ô của My timesheet. Cần trong x-data: {{ $model }} = { len, date, bill, description }, sug, quick
     (timeFormBits của tasks/time-entries.js), today; ô thời lượng là x-ref="len". --}}
<div class="flex flex-col gap-3">
    <div class="flex items-center gap-2">
        <div class="relative min-w-0 flex-1" @click.outside="sug = false">
            <input x-ref="len" x-model="{{ $model }}.len" class="h-9 w-full rounded-md border-0 bg-transparent px-1 text-[15px] font-semibold num placeholder:font-normal placeholder:text-fg-3 focus:outline-none focus:ring-0"
                   :placeholder="sug ? 'hh mm' : 'Enter time'" aria-label="Time spent, for example 1h 30m" autocomplete="off" @focus="sug = true" @input="sug = false" @keydown.down.prevent="$refs.sug?.querySelector('button')?.focus()">
            <ul x-show="sug" x-ref="sug" x-cloak class="absolute top-full left-0 z-10 mt-1 w-32 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_8px_24px_-8px_var(--shade)]" aria-label="Suggested times">
                <template x-for="[label, v] in quick" :key="v">
                    <li><button type="button" class="flex h-8 w-full items-center rounded px-2 text-left hover:bg-hover focus:bg-hover focus:outline-none" @click="{{ $model }}.len = v; $refs.len.focus(); sug = false"
                                @keydown.down.prevent="$el.parentElement.nextElementSibling?.querySelector('button')?.focus()" @keydown.up.prevent="($el.parentElement.previousElementSibling?.querySelector('button') || $refs.len).focus()" x-text="label"></button></li>
                </template>
            </ul>
        </div>
        <x-date-picker x-model="{{ $model }}.date" :time="false" max="today" placeholder="Date of the work" class="shrink-0">
            <x-slot:trigger>
                <button type="button" class="h-7 rounded-md px-2 text-[12px] font-semibold text-fg-3 num hover:bg-hover hover:text-fg-2" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog">
                    <span class="sr-only">Date of the work:</span><span x-text="!value || value === today ? 'Today' : $store.tasks.fmtDue(value)"></span>
                </button>
            </x-slot:trigger>
        </x-date-picker>
        <span :title="$store.tasks.me"><x-avatar-js expr="$store.tasks.me" :size="24" /></span>
    </div>
    <label class="flex items-center gap-3">
        <span class="w-20 shrink-0 text-fg-3">Billing</span>
        <select x-model="{{ $model }}.bill" class="input !h-8 min-w-0 flex-1" :class="{{ $model }}.bill === '' && 'text-fg-3'">
            <option value="">Choose if billable</option>
            <option value="1">Billable</option>
            <option value="0">Non-billable</option>
        </select>
    </label>
    <label class="flex items-start gap-3">
        <span class="mt-1.5 w-20 shrink-0 text-fg-3">Description</span>
        <textarea x-model="{{ $model }}.description" rows="2" maxlength="500" placeholder="Add a description" class="input min-h-16 min-w-0 flex-1 resize-y py-1.5"></textarea>
    </label>
    <div class="flex items-center gap-2">{{ $slot }}</div>
</div>
