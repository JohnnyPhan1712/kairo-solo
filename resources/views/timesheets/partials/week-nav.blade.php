{{-- Tuần như Asana: ‹ › "Nov 30 – Dec 6, 2026" Current week; Show weekends ở cuối (truyền $end để thêm nút trước công tắc) --}}
<div class="flex items-center">
    <button type="button" class="btn btn-quiet btn-icon" @click="step(-1)" aria-label="Previous week" title="Previous week"><x-icon name="chevron-left" :size="16" /></button>
    <h2 class="px-1 text-[15px] font-semibold num" aria-live="polite" x-text="label"></h2>
    <button type="button" class="btn btn-quiet btn-icon" @click="step(1)" aria-label="Next week" title="Next week"><x-icon name="chevron-right" :size="16" /></button>
</div>
<x-btn size="sm" variant="quiet" @click="go(now)" ::disabled="week === now">Current week</x-btn>
