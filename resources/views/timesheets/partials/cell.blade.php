{{-- Popup một ô của My timesheet như Asana (sheetCell trong modules/timesheet.js): chưa có giờ thì mở thẳng form Add time (ngày của ô);
     có giờ thì các lần ghi (bút, thùng rác khi rê), Total, Start timer (dòng việc, hôm nay), Add time. Trong x-popover của grid. --}}
<div role="dialog" aria-label="Time entries" class="text-left text-[13px]" @click.stop x-data="sheetCell(r, c)">
    <template x-if="mode">
        <form class="flex flex-col" @submit.prevent="saveForm().then((ok) => ok && close())" @keydown.escape.stop="sug ? (sug = false) : c.entries.length ? back() : close()">
            <p class="mb-2 truncate text-[12px] font-semibold text-fg-3" x-text="r.title"></p>
            <x-time-form>
                <x-btn size="sm" variant="quiet" x-show="mode === 'edit'" class="!text-danger" @click="drop(editing).then((ok) => ok && close())">Delete time</x-btn>
                <span class="ml-auto"></span>
                <x-btn size="sm" @click="c.entries.length ? back() : close()">Cancel</x-btn>
                <x-btn size="sm" variant="primary" type="submit" ::disabled="busy"><span x-text="mode === 'edit' ? 'Save changes' : 'Add time'"></span></x-btn>
            </x-time-form>
        </form>
    </template>
    <div x-show="!mode">
        <p class="mb-1 truncate text-[12px] font-semibold text-fg-3" x-text="r.title"></p>
        <ul class="-mx-2 flex max-h-64 flex-col overflow-y-auto" aria-label="Recorded time">
            <template x-for="e in c.entries" :key="e.id">
                <li class="group/entry flex min-h-12 items-center gap-1 border-b border-line px-2 py-1.5 last:border-b-0">
                    <span class="flex min-w-0 flex-col">
                        <span class="flex items-center gap-1.5"><span class="font-semibold num" x-text="hm(e.minutes)"></span><span x-show="e.billable !== null" class="text-[12px] text-fg-3" x-text="e.billable ? 'Billable' : 'Non-billable'"></span></span>
                        <span x-show="e.description" class="truncate text-[12px] text-fg-3" x-text="e.description" :title="e.description"></span>
                    </span>
                    <template x-if="e.can_update">
                        <span class="ml-1 flex shrink-0 opacity-0 group-hover/entry:opacity-100 focus-within:opacity-100 pointer-coarse:opacity-100">
                            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="editForm(e)" :aria-label="'Edit ' + hm(e.minutes)" title="Edit"><x-icon name="pencil" :size="13" /></button>
                            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="drop(e).then((ok) => ok && close())" :aria-label="'Delete ' + hm(e.minutes)" title="Delete"><x-icon name="trash-2" :size="13" /></button>
                        </span>
                    </template>
                    <span class="ml-auto shrink-0 num text-fg-3" x-text="c.day === today ? 'Today' : $store.tasks.fmtDue(c.day)"></span>
                    <span class="ml-2 shrink-0"><x-avatar-js expr="data.user.name" :size="24" /></span>
                </li>
            </template>
        </ul>
        <div class="-mx-4 mt-1 flex items-center gap-2 border-t border-line px-4 pt-3">
            <p class="num"><span class="text-[15px] font-semibold" x-text="hm(c.minutes)"></span> <span class="text-[12px] text-fg-3">Total</span></p>
            <template x-if="editable && r.can_log">
                <div class="ml-auto flex gap-2">
                    <template x-if="r.kind === 'task' && c.day === today">
                        <x-btn size="sm" ::disabled="$store.timer.busy" @click="$store.timer.toggle({ id: r.task })">
                            <span x-show="!$store.timer.on({ id: r.task })" class="contents"><x-icon name="circle-play" :size="14" />Start timer</span>
                            <span x-show="$store.timer.on({ id: r.task })" x-cloak class="contents"><x-timer-dot /><span class="num" x-text="$store.timer.elapsed"></span>Stop timer</span>
                        </x-btn>
                    </template>
                    <x-btn size="sm" @click="addForm()"><x-icon name="plus" :size="14" />Add time</x-btn>
                </div>
            </template>
        </div>
    </div>
</div>
