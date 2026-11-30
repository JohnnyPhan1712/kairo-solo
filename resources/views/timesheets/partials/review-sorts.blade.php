{{-- Cách xếp Time review (nút Sort; panel Options › Sorts); $then: lệnh Alpine chạy sau khi chọn --}}
<div role="menu" aria-label="Sort">
    <template x-for="(label, k) in sorts" :key="k">
        <button type="button" role="menuitemradio" :aria-checked="rv.sort === k" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-[13px] hover:bg-hover" @click="setReview({ sort: k }); {{ $then }}">
            <x-icon name="check" :size="14" ::class="rv.sort !== k && 'invisible'" /><span x-text="label"></span></button>
    </template>
</div>
