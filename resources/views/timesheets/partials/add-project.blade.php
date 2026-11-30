{{-- + Add project của My timesheet như Asana: tìm dự án ghi giờ được (và My tasks) chưa có trong tuần; Previous timesheet › Copy tasks --}}
@php $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover'; @endphp
<div x-show="editable" x-cloak>
    <x-popover panel-class="w-80 max-w-[calc(100vw-1rem)] p-2">
        <x-slot:trigger>
            <button type="button" class="btn" aria-haspopup="dialog" :aria-expanded="open"
                    @click="toggle(); addQ = ''; open && $nextTick(() => $el.closest('[x-data]').querySelector('input')?.focus())"><x-icon name="plus" :size="14" />Add project</button>
        </x-slot:trigger>
        <div role="dialog" aria-label="Add a project to this week" class="text-[13px]">
            <input type="search" class="input h-8 w-full" placeholder="Find a project" aria-label="Find a project" x-model="addQ">
            <ul class="mt-1 max-h-56 overflow-y-auto" aria-label="Projects">
                <template x-for="p in addable" :key="p.id">
                    <li><button type="button" class="{{ $item }}" @click="close(); addRow(p.id)">
                        <span class="size-3 shrink-0 rounded-[3px]" :style="{ background: p.route ? 'var(--r' + p.route + ')' : 'var(--line-strong)' }"></span><span class="truncate" x-text="p.name"></span></button></li>
                </template>
            </ul>
            <p x-show="!addable.length" class="px-2 py-3 text-fg-3">No other projects with time tracking.</p>
            <div class="mt-1 border-t border-line pt-2">
                <p class="px-2 text-[12px] font-semibold text-fg-3">Previous timesheet</p>
                <button type="button" class="{{ $item }} mt-1" :disabled="busy" @click="close(); bulk('copy')"><x-icon name="copy" :size="14" />Copy tasks</button>
            </div>
        </div>
    </x-popover>
</div>
