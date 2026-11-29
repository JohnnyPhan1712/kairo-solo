@props(['task' => 't', 'align' => 'right'])
{{-- Time entries (UC68, BR105): như "Actual time" của Asana, ô thời lượng và ngày ở trên, các lần ghi ở dưới. Người ghi hoặc
     Chủ dự án sửa, xóa (kèm Undo); người xem chỉ đọc. Trigger là slot, dùng được `open`, `toggle()`. Nội dung chỉ dựng khi mở
     (mỗi dòng của List có một popup). --}}
<x-popover panel-class="w-80 max-w-[calc(100vw-1rem)] p-3" :align="$align" {{ $attributes }}>
    <x-slot:trigger>{{ $trigger }}</x-slot:trigger>
    <template x-if="open">
        <div role="dialog" aria-label="Time entries" class="text-[13px]" @click.stop x-data="timeEntries({{ $task }})">
            <p class="mb-2 flex items-baseline gap-2"><span class="text-[12px] font-semibold text-fg-3">Actual time</span>
                <span class="ml-auto num"><span class="font-semibold" x-text="fmt({{ $task }}.actual) || '0m'"></span><span class="text-fg-3" x-show="{{ $task }}.estimate" x-text="' of ' + fmt({{ $task }}.estimate) + ' estimated'"></span></span></p>
            <form x-show="canLog && !edit" class="flex items-center gap-2" @submit.prevent="add()">
                <input x-ref="len" x-init="canLog && $nextTick(() => $el.focus())" x-model="len" class="input !h-8 min-w-0 flex-1 num" placeholder="e.g. 1h 30m" aria-label="Time spent, for example 1h 30m">
                <input type="date" x-model="date" :max="today" class="input !h-8 w-32 num" aria-label="Date of the work">
                <x-btn size="sm" variant="primary" type="submit" ::disabled="busy">Log</x-btn>
            </form>
            <p x-show="state === 'loading'" class="py-3 text-fg-3" aria-busy="true">Loading…</p>
            <p x-show="state === 'error'" x-cloak role="alert" class="py-3">The entries could not be loaded. <button type="button" class="text-accent-text hover:underline" @click="state = 'loading'; load()">Try again</button></p>
            <p x-show="state === 'ready' && !list.length" x-cloak class="py-3 text-fg-3">No time logged yet.</p>
            <ul x-show="list.length" x-cloak class="-mx-1 mt-2 flex max-h-56 flex-col overflow-y-auto" aria-label="Logged time">
                <template x-for="e in list" :key="e.id">
                    <li class="group/entry rounded-md px-1 hover:bg-hover">
                        <div x-show="edit?.id !== e.id" class="flex h-9 items-center gap-2">
                            <x-avatar-js expr="who(e)" :size="20" />
                            <span class="min-w-0 flex-1 truncate" x-text="who(e)"></span>
                            <span class="num text-fg-3" x-text="$store.tasks.fmtDue(e.date)"></span>
                            <span class="w-14 text-right font-medium num" x-text="fmt(e.minutes)"></span>
                            <template x-if="e.can_update">
                                <span class="flex">
                                    <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="startEdit(e)" :aria-label="'Edit ' + fmt(e.minutes) + ' of ' + who(e)" title="Edit"><x-icon name="pencil" :size="13" /></button>
                                    <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="remove(e)" :aria-label="'Delete ' + fmt(e.minutes) + ' of ' + who(e)" title="Delete"><x-icon name="trash-2" :size="13" /></button>
                                </span>
                            </template>
                        </div>
                        <template x-if="edit?.id === e.id">
                            <form class="flex items-center gap-2 py-1" @submit.prevent="saveEdit()" @keydown.escape.stop="edit = null">
                                <input x-model="edit.len" x-init="$nextTick(() => $el.select())" class="input !h-8 min-w-0 flex-1 num" aria-label="Time spent">
                                <input type="date" x-model="edit.date" :max="today" class="input !h-8 w-32 num" aria-label="Date of the work">
                                <x-btn size="sm" type="submit" ::disabled="busy">Save</x-btn>
                            </form>
                        </template>
                    </li>
                </template>
            </ul>
        </div>
    </template>
</x-popover>
