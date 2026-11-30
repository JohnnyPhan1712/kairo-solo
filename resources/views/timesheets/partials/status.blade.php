{{-- Trạng thái tuần như Asana. Của mình: Not submitted, Rejected › Submit (hộp Billable time, Total time, Note); In review › Recall
     submission; Approved chỉ xem. Tuần của người khác (người duyệt mở từ Time review): ô trạng thái kèm thao tác duyệt (review-actions). --}}
@php
    $chip = 'inline-flex h-8 items-center gap-1.5 rounded-md border border-line-strong px-2.5 text-[13px] font-semibold';
    $tone = "{ 'text-accent-text': data.status === 'submitted', 'text-success': data.status === 'approved', 'text-danger': data.status === 'rejected' }";
@endphp
<template x-if="data && own">
    <div class="flex items-center gap-2">
        <span x-show="data.status" class="{{ $chip }}" :class="{{ $tone }}"><x-icon name="circle-check" :size="14" /><span x-text="statusLabel(data.status)"></span></span>
        <template x-if="canSubmit">
            <x-popover panel-class="w-80 max-w-[calc(100vw-1rem)] p-4" align="right">
                <x-slot:trigger><x-btn variant="primary" @click="toggle(); note = ''" ::aria-expanded="open" aria-haspopup="dialog">Submit<x-icon name="chevron-down" :size="14" /></x-btn></x-slot:trigger>
                <form role="dialog" aria-label="Submit timesheet" class="flex flex-col gap-3 text-[13px]" @submit.prevent="submit().then((ok) => ok && close())">
                    <h3 class="font-semibold">Submit timesheet</h3>
                    <dl class="grid grid-cols-2 gap-2">
                        <div><dt class="text-[12px] text-fg-3">Billable time</dt><dd class="text-[15px] font-semibold num" x-text="hm(sheet?.billable || 0)"></dd></div>
                        <div><dt class="text-[12px] text-fg-3">Total time</dt><dd class="text-[15px] font-semibold num" x-text="hm(sheet?.total || 0)"></dd></div>
                    </dl>
                    <label class="flex flex-col gap-1"><span class="text-fg-3">Note (optional)</span>
                        <textarea x-model="note" rows="3" maxlength="2000" class="input py-1.5" placeholder="Add a note for your reviewer"></textarea></label>
                    <div class="flex justify-end gap-2">
                        <x-btn size="sm" @click="close()">Cancel</x-btn>
                        <x-btn size="sm" variant="primary" type="submit" ::disabled="busy">Submit</x-btn>
                    </div>
                </form>
            </x-popover>
        </template>
        <x-btn x-show="data.status === 'submitted'" ::disabled="busy" @click="recallSubmission()">Recall submission</x-btn>
    </div>
</template>
<template x-if="data && !own && data.reviewable">
    <div class="flex items-center gap-2">
        @include('timesheets.partials.review-actions', ['person' => 'data.user.id', 'status' => 'data.status', 'elsewhere' => 'data.elsewhere'])
    </div>
</template>
