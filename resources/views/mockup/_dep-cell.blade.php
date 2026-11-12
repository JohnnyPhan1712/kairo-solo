{{-- Ô Blocked by / Blocking của Timeline, như Gantt của Asana: chip việc liên kết (bấm mở việc); bấm ô mở hộp sửa: bỏ liên
     kết (✕), tìm và thêm việc cùng dự án (không tạo vòng). $dir: 'blockedBy' (việc này chờ) | 'blocking' (việc khác chờ việc này).
     `r.t` là việc của hàng; chỉ người sửa được (canOrder) mới mở hộp. --}}
@php
    $by = $dir === 'blockedBy';
    $list = $by ? '$store.tasks.blockers(r.t)' : '$store.tasks.blocking(r.t)';
    $bad = $by ? '$store.tasks.conflict(r.t, b)' : '$store.tasks.conflict(b, r.t)';
    $row = 'flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover';
@endphp
<x-popover class="h-full w-full min-w-0" panel-class="w-72 p-1" x-bind:data-open="open ? '' : null">
    <x-slot:trigger>
        <div class="group/dep flex h-full w-full min-w-0 items-center gap-1 px-1.5" :class="canOrder && 'cursor-pointer hover:bg-hover'" @click="canOrder && !$event.target.closest('button') && (toggle(), $nextTick(() => $el.parentElement.querySelector('[data-dep-q]')?.focus()))">
            <x-dep-chips list="{{ $list }}" bad="{{ $bad }}" class="min-w-0 flex-1" />
            <span x-show="canOrder && !{{ $list }}.length" class="text-fg-3 opacity-0 group-hover/dep:opacity-100"><x-icon name="plus" :size="13" /></span>
        </div>
    </x-slot:trigger>
    <div x-data="{ q: '' }" role="dialog" aria-label="{{ $by ? 'Blocked by' : 'Blocking' }}">
        <ul>
            <template x-for="b in {{ $list }}" :key="b.id">
                <li class="flex items-center gap-1">
                    <button type="button" class="{{ $row }} min-w-0 flex-1" @click="panel = b.id; close()"><x-icon-js expr="$store.tasks.checkIcon(b)" :size="14" class="text-fg-3" /><span class="truncate" :class="({{ $bad }}) && 'text-danger'" x-text="b.title"></span></button>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0" @click="{{ $by ? '$store.tasks.removeDep(r.t, b)' : '$store.tasks.removeDep(b, r.t)' }}" :aria-label="'Remove the link with ' + b.title" title="Remove dependency"><x-icon name="x" :size="14" /></button>
                </li>
            </template>
        </ul>
        <input data-dep-q x-model="q" class="input my-1 h-8" placeholder="{{ $by ? 'Add a task this one waits for' : 'Add a task that waits for this one' }}" aria-label="Find a task">
        <ul class="max-h-56 overflow-y-auto" role="listbox" aria-label="Tasks">
            <template x-for="o in $store.tasks.depOptions(r.t, '{{ $dir }}', q)" :key="o.id">
                <li><button type="button" role="option" aria-selected="false" class="{{ $row }}" @click="{{ $by ? '$store.tasks.addDep(r.t, o)' : '$store.tasks.addDep(o, r.t)' }}; q = ''">
                    <x-icon-js expr="$store.tasks.checkIcon(o)" :size="14" class="text-fg-3" /><span class="truncate" x-text="o.title"></span><span class="ml-auto shrink-0 text-[12px] text-fg-3 num" x-text="$store.tasks.fmtSpan(o)"></span></button></li>
            </template>
            <li x-show="!$store.tasks.depOptions(r.t, '{{ $dir }}', q).length" class="px-2 py-1.5 text-[12px] text-fg-3" x-text="q ? 'No task of this project matches.' : 'No task left to link. A link that would make a loop is not offered.'"></li>
        </ul>
    </div>
</x-popover>
