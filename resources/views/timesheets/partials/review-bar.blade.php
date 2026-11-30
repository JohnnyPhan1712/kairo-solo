{{-- Thanh Status (lọc, Apply), People, Sort | Options của Time review, cùng hàng với tuần như Asana --}}
@php $statuses = ['none' => 'Not submitted', 'submitted' => 'To review', 'approved' => 'Approved', 'rejected' => 'Rejected']; @endphp
<div class="flex flex-wrap items-center gap-1">
    <x-popover panel-class="w-60 p-2" align="right">
        <x-slot:trigger><button type="button" class="qa-btn" :data-set="rv.status.length ? '' : null" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog"><x-icon name="circle-check" :size="15" /><span x-text="'Status' + (rv.status.length ? ': ' + rv.status.length : '')"></span></button></x-slot:trigger>
        <div role="dialog" aria-label="Filter by status" x-data="{ pick: [] }" x-effect="open && (pick = [...rv.status])">
            @foreach ($statuses as $k => $label)
                <label class="flex h-8 cursor-pointer items-center gap-2 rounded-md px-2 text-[13px] hover:bg-hover"><input type="checkbox" class="checkbox" value="{{ $k }}" x-model="pick">{{ $label }}</label>
            @endforeach
            <div class="mt-2 flex justify-end gap-2 border-t border-line pt-2">
                <x-btn size="sm" @click="pick = []">Clear</x-btn>
                <x-btn size="sm" variant="primary" @click="setReview({ status: [...pick] }); close()">Apply</x-btn>
            </div>
        </div>
    </x-popover>
    <x-popover panel-class="w-64 p-2" align="right">
        <x-slot:trigger><button type="button" class="qa-btn" :data-set="rv.who.length ? '' : null" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog"><x-icon name="user" :size="15" /><span x-text="'People' + (rv.who.length ? ': ' + rv.who.length : '')"></span></button></x-slot:trigger>
        @include('timesheets.partials.review-people')
    </x-popover>
    <x-popover panel-class="w-52 p-1" align="right">
        <x-slot:trigger><button type="button" class="qa-btn" :data-set="rv.sort !== 'name' ? '' : null" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><x-icon name="arrow-up-down" :size="15" /><span x-text="'Sort' + (rv.sort !== 'name' ? ': ' + sorts[rv.sort] : '')"></span></button></x-slot:trigger>
        @include('timesheets.partials.review-sorts', ['then' => 'close()'])
    </x-popover>
    <span class="mx-1 h-6 w-px bg-line max-md:hidden" aria-hidden="true"></span>
    <button type="button" x-ref="optsBtn" class="qa-btn" @click="opts = opts ? null : 'main'" :aria-expanded="!!opts" aria-controls="review-options"><x-icon name="settings" :size="15" />Options</button>
</div>
