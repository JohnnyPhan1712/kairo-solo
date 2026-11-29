<label class="flex cursor-pointer items-center gap-2 text-[13px] text-fg-2" title="Saturday and Sunday. The totals always count the whole week.">
    <input type="checkbox" role="switch" class="switch" :checked="weekends" @change="setWeekends($event.target.checked)">Show weekends
</label>
