@props(['task' => 't', 'align' => 'right'])
{{-- Actual time (UC68, UC71, BR105, BR109), như Asana: danh sách lần ghi (số phút, bút và thùng rác khi rê; ngày, avatar bên phải),
     tổng, Start timer, Add time; chưa có lần ghi nào thì mở thẳng form Add time. Người ghi hoặc Chủ dự án sửa, xóa (kèm Undo);
     người xem chỉ đọc. Trigger là slot, dùng được `open`, `toggle()`. Nội dung chỉ dựng khi mở (mỗi dòng của List có một popup). --}}
<x-popover panel-class="w-80 max-w-[calc(100vw-1rem)] p-3" :align="$align" {{ $attributes }}>
    <x-slot:trigger>{{ $trigger }}</x-slot:trigger>
    <template x-if="open">
        <div role="dialog" aria-label="Actual time" class="text-[13px]" @click.stop x-data="timeEntries({{ $task }})" @time-changed.window="$event.detail === {{ $task }}.id && load()">
            <template x-if="form">
                <form class="flex flex-col gap-2.5" @submit.prevent="add()" @keydown.escape.stop="list.length ? (form = false) : close()">
                    <p class="text-[12px] font-semibold text-fg-3">Add time</p>
                    <div class="flex items-center gap-2">
                        <input x-ref="len" x-model="len" class="input !h-8 min-w-0 flex-1 num" placeholder="hh mm" aria-label="Time spent, for example 1h 30m">
                        <input type="date" x-model="date" :max="today" class="input !h-8 w-36 num" aria-label="Date of the work">
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="q in quick" :key="q">
                            <button type="button" class="h-7 rounded-full border border-line-strong px-2.5 text-[12px] num hover:bg-hover" :class="len === q && '!border-accent bg-accent-soft'" @click="len = q; $refs.len.focus()" x-text="q"></button>
                        </template>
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
                <p x-show="state === 'ready' && !list.length" x-cloak class="py-3 text-fg-3">No time logged yet.</p>
                <ul x-show="list.length" x-cloak class="-mx-1 flex max-h-56 flex-col overflow-y-auto" tabindex="0" aria-label="Logged time">
                    <template x-for="e in list" :key="e.id">
                        <li class="group/entry rounded-md px-1 hover:bg-hover">
                            <div x-show="edit?.id !== e.id" class="flex h-9 items-center gap-1">
                                <span class="font-medium num" x-text="fmt(e.minutes)"></span>
                                <template x-if="e.can_update">
                                    <span class="flex opacity-0 group-hover/entry:opacity-100 focus-within:opacity-100 pointer-coarse:opacity-100">
                                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="startEdit(e)" :aria-label="'Edit ' + fmt(e.minutes) + ' of ' + who(e)" title="Edit"><x-icon name="pencil" :size="13" /></button>
                                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="remove(e)" :aria-label="'Delete ' + fmt(e.minutes) + ' of ' + who(e)" title="Delete"><x-icon name="trash-2" :size="13" /></button>
                                    </span>
                                </template>
                                <span class="ml-auto num text-fg-3" x-text="$store.tasks.fmtDue(e.date)"></span>
                                <span class="ml-1.5" :title="who(e)"><x-avatar-js expr="who(e)" :size="20" /></span>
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
                <p class="mt-1 flex items-baseline gap-1.5 border-t border-line pt-2 num">
                    <span class="font-semibold" x-text="fmt({{ $task }}.actual) || '0m'"></span><span class="text-fg-3">Total</span>
                    <span class="ml-auto text-fg-3" x-show="{{ $task }}.estimate" x-text="fmt({{ $task }}.estimate) + ' estimated'"></span>
                </p>
                <div x-show="canLog" class="mt-2.5 flex gap-2">
                    <x-btn size="sm" ::disabled="$store.timer.busy" @click="$store.timer.toggle({{ $task }})">
                        <span x-show="!$store.timer.on({{ $task }})" class="contents"><x-icon name="play" :size="13" />Start timer</span>
                        <span x-show="$store.timer.on({{ $task }})" x-cloak class="contents"><x-timer-dot />Stop timer<span class="num text-fg-3" x-text="$store.timer.elapsed"></span></span>
                    </x-btn>
                    <x-btn size="sm" data-add @click="openForm()"><x-icon name="plus" :size="13" />Add time</x-btn>
                </div>
            </div>
        </div>
    </template>
</x-popover>
