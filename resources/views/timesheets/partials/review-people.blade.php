{{-- Danh sách người để lọc Time review (nút People và panel Options) --}}
<div role="dialog" aria-label="Filter by people" class="max-h-72 overflow-y-auto">
    <template x-for="p in review?.people || []" :key="p.id">
        <label class="flex h-8 cursor-pointer items-center gap-2 rounded-md px-2 text-[13px] hover:bg-hover"><input type="checkbox" class="checkbox" :checked="rv.who.includes(p.id)" @change="setReview({ who: $event.target.checked ? [...rv.who, p.id] : rv.who.filter((i) => i !== p.id) })">
            <x-avatar-js expr="p.name" :size="20" /><span class="truncate" x-text="p.name + (p.me ? ' (you)' : '')"></span></label>
    </template>
</div>
