{{-- + Add task của Timesheets (trang và tab dự án): việc ghi giờ được, chưa có trong lưới (find, add ở modules/timesheet.js) --}}
<div x-show="own && data && !data.submitted_at && week <= now" x-cloak class="px-6 py-3 max-md:px-4">
    <x-popover panel-class="w-80 max-w-[calc(100vw-1rem)] p-2">
        <x-slot:trigger><x-btn variant="quiet" icon="plus" aria-haspopup="dialog" ::aria-expanded="open" @click="toggle(); open && (q = '', find(), $nextTick(() => $refs.find.focus()))">Add task</x-btn></x-slot:trigger>
        <div role="dialog" aria-label="Add a task to this week">
            <input x-ref="find" type="search" class="input h-8 w-full" placeholder="Find a task" aria-label="Find a task" x-model="q" @input.debounce.250ms="find()">
            <ul class="mt-1 max-h-64 overflow-y-auto" aria-label="Tasks">
                <template x-for="t in found || []" :key="t.id">
                    <li><button type="button" class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-[13px] hover:bg-hover" @click="close(); add(t)">
                        <span class="min-w-0 flex-1 truncate" x-text="t.title"></span><span class="max-w-28 shrink-0 truncate text-[12px] text-fg-3" x-text="t.place"></span></button></li>
                </template>
            </ul>
            <p x-show="found && !found.length" class="px-2 py-3 text-[13px] text-fg-3">No tasks you can log time on.</p>
        </div>
    </x-popover>
</div>
