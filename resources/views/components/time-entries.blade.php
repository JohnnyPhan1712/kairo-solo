@props(['task' => 't', 'align' => 'right'])
{{-- Actual time (UC07.01, UC07.02, BR07.01, BR07.02), như Asana: các lần ghi (số phút, Billing, Description; bút và thùng rác khi rê; ngày, avatar
     bên phải), vạch ngăn, "Total", Start timer, Add time. Add time và bút thay cả popup bằng form (x-time-form: thời lượng, ngày, Billing,
     Description; sửa thì thêm Delete time, Save changes); lưu xong thì popup đóng; chưa có lần ghi nào thì mở thẳng form. Người ghi hoặc Chủ dự án sửa, xóa (kèm Undo); người xem chỉ đọc.
     Trigger là slot, dùng được `open`, `toggle()`. Nội dung chỉ dựng khi mở (mỗi dòng của List có một popup). --}}
{{-- extra-h: bảng mở lúc còn "Loading…", sau đó cao thêm (form, danh sách dài nhất) --}}
<x-popover stay panel-class="w-[440px] max-w-[calc(100vw-1rem)] px-4 py-3" :align="$align" :extra-h="210" {{ $attributes }}>
    <x-slot:trigger>{{ $trigger }}</x-slot:trigger>
    <template x-if="open">
        <div role="dialog" aria-label="Actual time" class="text-[13px]" @click.stop x-data="timeEntries({{ $task }})" @time-changed.window="$event.detail === {{ $task }}.id && load()">
            <template x-if="form">
                <form class="flex flex-col" @submit.prevent="(form === 'edit' ? saveEdit() : add()).then((ok) => ok && close())" @keydown.escape.stop="sug ? (sug = false) : list.length ? cancel() : close()">
                    <x-time-form>
                        <x-btn size="sm" variant="quiet" x-show="form === 'edit'" class="!text-danger" @click="remove(edit).then((ok) => ok && cancel())">Delete time</x-btn>
                        <span class="ml-auto"></span>
                        <x-btn size="sm" @click="list.length ? cancel() : close()">Cancel</x-btn>
                        <x-btn size="sm" variant="primary" type="submit" ::disabled="busy"><span x-text="form === 'edit' ? 'Save changes' : 'Add time'"></span></x-btn>
                    </x-time-form>
                </form>
            </template>
            <div x-show="!form">
                <p x-show="state === 'loading'" class="py-3 text-fg-3" aria-busy="true">Loading…</p>
                <p x-show="state === 'error'" x-cloak role="alert" class="py-3">The entries could not be loaded. <button type="button" class="text-accent-text hover:underline" @click="state = 'loading'; load()">Try again</button></p>
                <p x-show="state === 'ready' && !list.length" x-cloak class="py-3 text-fg-3">No time recorded yet.</p>
                <ul x-show="list.length" x-cloak class="-mx-2 flex max-h-64 flex-col overflow-y-auto" tabindex="0" aria-label="Recorded time">
                    <template x-for="e in list" :key="e.id">
                        <li class="group/entry border-b border-line px-2 last:border-b-0">
                            <div class="flex min-h-12 items-center gap-1 py-1.5">
                                <span class="flex min-w-0 flex-col">
                                    <span class="flex items-center gap-1.5"><span class="font-semibold num" x-text="fmt(e.minutes)"></span><span x-show="e.billable !== null" class="text-[12px] text-fg-3" x-text="e.billable ? 'Billable' : 'Non-billable'"></span></span>
                                    <span x-show="e.description" class="truncate text-[12px] text-fg-3" x-text="e.description" :title="e.description"></span>
                                </span>
                                <template x-if="e.can_update">
                                    <span class="ml-1 flex shrink-0 opacity-0 group-hover/entry:opacity-100 focus-within:opacity-100 pointer-coarse:opacity-100">
                                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="startEdit(e)" :aria-label="'Edit ' + fmt(e.minutes) + ' of ' + who(e)" title="Edit"><x-icon name="pencil" :size="13" /></button>
                                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="remove(e)" :aria-label="'Delete ' + fmt(e.minutes) + ' of ' + who(e)" title="Delete"><x-icon name="trash-2" :size="13" /></button>
                                    </span>
                                </template>
                                <span class="ml-auto shrink-0 num text-fg-3" x-text="e.date === today ? 'Today' : $store.tasks.fmtDue(e.date)"></span>
                                <span class="ml-2 shrink-0"><x-avatar-js expr="who(e)" :size="24" /></span>
                            </div>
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
