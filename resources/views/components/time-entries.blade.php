@props(['task' => 't', 'align' => 'right'])
{{-- Actual time (UC68, UC71, BR105, BR109), như Asana: các lần ghi (số phút, bút và thùng rác khi rê; ngày, avatar bên phải), vạch ngăn,
     "Total", Start timer, Add time. Add time thay cả popup bằng một ô "Enter time" (gợi ý thả xuống), ngày "Today", Cancel / Add time; thêm
     xong thì popup đóng; chưa có lần ghi nào thì mở thẳng form. Người ghi hoặc Chủ dự án sửa, xóa (kèm Undo); người xem chỉ đọc.
     Trigger là slot, dùng được `open`, `toggle()`. Nội dung chỉ dựng khi mở (mỗi dòng của List có một popup). --}}
<x-popover panel-class="w-[440px] max-w-[calc(100vw-1rem)] px-4 py-3" :align="$align" {{ $attributes }}>
    <x-slot:trigger>{{ $trigger }}</x-slot:trigger>
    <template x-if="open">
        <div role="dialog" aria-label="Actual time" class="text-[13px]" @click.stop x-data="timeEntries({{ $task }})" @time-changed.window="$event.detail === {{ $task }}.id && load()">
            <template x-if="form">
                <form class="flex flex-col gap-3" @submit.prevent="add().then((ok) => ok && close())" @keydown.escape.stop="sug ? (sug = false) : list.length ? (form = false) : close()">
                    <div class="flex items-center gap-2">
                        <div class="relative min-w-0 flex-1" @click.outside="sug = false">
                            <input x-ref="len" x-model="len" class="h-9 w-full rounded-md border-0 bg-transparent px-1 text-[15px] font-semibold num placeholder:font-normal placeholder:text-fg-3 focus:outline-none focus:ring-0"
                                   :placeholder="sug ? 'hh mm' : 'Enter time'" aria-label="Time spent, for example 1h 30m" autocomplete="off" @focus="sug = true" @input="sug = false" @keydown.down.prevent="$refs.sug?.querySelector('button')?.focus()">
                            <ul x-show="sug" x-ref="sug" x-cloak class="absolute top-full left-0 z-10 mt-1 w-32 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_8px_24px_-8px_var(--shade)]" aria-label="Suggested times">
                                <template x-for="[label, v] in quick" :key="v">
                                    <li><button type="button" class="flex h-8 w-full items-center rounded px-2 text-left hover:bg-hover focus:bg-hover focus:outline-none" @click="len = v; $refs.len.focus(); sug = false"
                                                @keydown.down.prevent="$el.parentElement.nextElementSibling?.querySelector('button')?.focus()" @keydown.up.prevent="($el.parentElement.previousElementSibling?.querySelector('button') || $refs.len).focus()" x-text="label"></button></li>
                                </template>
                            </ul>
                        </div>
                        <x-date-picker x-model="date" :time="false" max="today" placeholder="Date of the work" class="shrink-0">
                            <x-slot:trigger>
                                <button type="button" class="h-7 rounded-md px-2 text-[12px] font-semibold text-fg-3 num hover:bg-hover hover:text-fg-2" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog">
                                    <span class="sr-only">Date of the work:</span><span x-text="!value || value === today ? 'Today' : $store.tasks.fmtDue(value)"></span>
                                </button>
                            </x-slot:trigger>
                        </x-date-picker>
                        <span :title="$store.tasks.me"><x-avatar-js expr="$store.tasks.me" :size="24" /></span>
                    </div>
                    <div class="flex justify-end gap-2">
                        <x-btn size="sm" @click="list.length ? (form = false) : close()">Cancel</x-btn>
                        <x-btn size="sm" variant="primary" type="submit" ::disabled="busy">Add time</x-btn>
                    </div>
                </form>
            </template>
            <div x-show="!form">
                <p x-show="state === 'loading'" class="py-3 text-fg-3" aria-busy="true">Loading…</p>
                <p x-show="state === 'error'" x-cloak role="alert" class="py-3">The entries could not be loaded. <button type="button" class="text-accent-text hover:underline" @click="state = 'loading'; load()">Try again</button></p>
                <p x-show="state === 'ready' && !list.length" x-cloak class="py-3 text-fg-3">No time recorded yet.</p>
                <ul x-show="list.length" x-cloak class="-mx-2 flex max-h-64 flex-col overflow-y-auto" tabindex="0" aria-label="Recorded time">
                    <template x-for="e in list" :key="e.id">
                        <li class="group/entry border-b border-line px-2 last:border-b-0">
                            <div x-show="edit?.id !== e.id" class="flex h-12 items-center gap-1">
                                <span class="font-semibold num" x-text="fmt(e.minutes)"></span>
                                <template x-if="e.can_update">
                                    <span class="ml-1 flex opacity-0 group-hover/entry:opacity-100 focus-within:opacity-100 pointer-coarse:opacity-100">
                                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="startEdit(e)" :aria-label="'Edit ' + fmt(e.minutes) + ' of ' + who(e)" title="Edit"><x-icon name="pencil" :size="13" /></button>
                                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="remove(e)" :aria-label="'Delete ' + fmt(e.minutes) + ' of ' + who(e)" title="Delete"><x-icon name="trash-2" :size="13" /></button>
                                    </span>
                                </template>
                                <span class="ml-auto num text-fg-3" x-text="e.date === today ? 'Today' : $store.tasks.fmtDue(e.date)"></span>
                                <span class="ml-2" :title="who(e)"><x-avatar-js expr="who(e)" :size="24" /></span>
                            </div>
                            <template x-if="edit?.id === e.id">
                                <form class="flex items-center gap-2 py-2" @submit.prevent="saveEdit()" @keydown.escape.stop="edit = null">
                                    <input x-model="edit.len" x-init="$nextTick(() => $el.select())" class="input !h-8 min-w-0 flex-1 num" aria-label="Time spent">
                                    <input type="date" x-model="edit.date" :max="today" class="input !h-8 w-36 num" aria-label="Date of the work">
                                    <x-btn size="sm" type="submit" ::disabled="busy">Save</x-btn>
                                </form>
                            </template>
                        </li>
                    </template>
                </ul>
                <div class="-mx-4 mt-1 flex items-center gap-2 border-t border-line px-4 pt-3">
                    <p class="num"><span class="text-[15px] font-semibold" x-text="fmt({{ $task }}.actual) || '00m'"></span> <span class="text-[12px] text-fg-3">Total</span></p>
                    <template x-if="canLog">
                        <div class="ml-auto flex gap-2">
                            <x-btn size="sm" ::disabled="$store.timer.busy" @click="$store.timer.toggle({{ $task }})">
                                <span x-show="!$store.timer.on({{ $task }})" class="contents"><x-icon name="circle-play" :size="14" />Start timer</span>
                                <span x-show="$store.timer.on({{ $task }})" x-cloak class="contents"><x-timer-dot /><span class="num" x-text="$store.timer.elapsed"></span>Stop timer</span>
                            </x-btn>
                            <x-btn size="sm" @click="openForm()"><x-icon name="plus" :size="14" />Add time</x-btn>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>
</x-popover>
