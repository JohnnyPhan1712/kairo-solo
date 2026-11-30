{{-- Panel Options của Time review như Asana: mở bên phải, đè lên cuối hàng công cụ và thẻ; Show weekends, Open timesheet cards by
     default, People, Sorts (trang con). Esc hoặc nút mũi tên đóng. --}}
@php $row = 'flex h-11 w-full items-center gap-3 rounded-md px-2 text-left text-[14px] hover:bg-hover'; @endphp
<aside id="review-options" x-cloak x-show="opts && tab === 'review'" class="absolute inset-y-0 right-0 z-20 w-[400px] max-w-full border-l border-line bg-bg shadow-[-18px_0_40px_-20px_var(--shade)]" aria-label="Time review options"
       x-init="$watch('opts', (v, was) => $nextTick(() => v ? was || $refs.optsTitle.focus() : $refs.optsBtn.focus()))" @keydown.escape.window="opts = null">
    <div class="panel-slide sticky top-0">
        <div class="flex min-h-14 items-center gap-2 border-b border-line px-5">
            <button type="button" x-show="opts === 'sorts'" class="btn btn-quiet btn-icon btn-sm -ml-1.5" @click="opts = 'main'" aria-label="Back to options" title="Back"><x-icon name="arrow-left" :size="16" /></button>
            <h2 x-ref="optsTitle" tabindex="-1" class="text-[15px] font-semibold outline-none" x-text="opts === 'sorts' ? 'Sorts' : 'Time review'"></h2>
            <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="opts = null" aria-label="Close options" title="Close options"><x-icon name="arrow-right-to-line" :size="16" /></button>
        </div>
        <div x-show="opts === 'main'" class="px-5 py-4">
            @include('timesheets.partials.weekends')
            <label class="flex h-8 cursor-pointer items-center gap-2 rounded-md px-2 text-[13px] text-fg-2 hover:bg-hover">
                <input type="checkbox" role="switch" class="switch" :checked="rv.open" @change="setReview({ open: $event.target.checked }); opened = {}">Open timesheet cards by default
            </label>
            <div class="mt-3 border-t border-line pt-3">
                <x-popover panel-class="w-64 p-2" align="right">
                    <x-slot:trigger><button type="button" class="{{ $row }}" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog"><x-icon name="user" :size="17" class="text-fg-3" />People<span class="ml-auto text-[13px] text-fg-3 num" x-text="rv.who.length || ''"></span><x-icon name="chevron-down" :size="16" class="text-fg-3" /></button></x-slot:trigger>
                    @include('timesheets.partials.review-people')
                </x-popover>
                <button type="button" class="{{ $row }}" @click="opts = 'sorts'"><x-icon name="arrow-up-down" :size="17" class="text-fg-3" />Sorts<span class="ml-auto text-[13px] text-fg-3" x-text="rv.sort === 'name' ? '' : sorts[rv.sort]"></span><x-icon name="chevron-right" :size="16" class="text-fg-3" /></button>
            </div>
        </div>
        <div x-show="opts === 'sorts'" class="px-5 py-4">@include('timesheets.partials.review-sorts', ['then' => ''])</div>
    </div>
</aside>
