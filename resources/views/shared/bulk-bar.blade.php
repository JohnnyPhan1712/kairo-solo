{{-- Đợt 12: thanh nổi khi chọn nhiều việc (List, Board, Timeline), như Asana: đen, bo tròn, giữa đáy. Thứ tự nút: (Timeline)
     Create dependencies, chuyển section/dự án, giao người, đặt hạn, xóa, `...` (Mark complete, Copy task links), ✕.
     Nằm trong taskView (tasks/view-select.js). --}}
@php
    $b = 'grid size-8 place-items-center rounded-md text-white/85 hover:bg-white/15 hover:text-white';
    $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
@endphp
<div x-cloak x-show="sel.length && ['list', 'board', 'timeline'].includes(type)" role="toolbar" aria-label="Selected tasks"
     class="fixed inset-x-0 bottom-6 z-50 mx-auto flex w-fit items-center gap-0.5 rounded-xl bg-[oklch(0.2_0_0)] py-1.5 pr-1.5 pl-3 text-white ring-1 ring-white/15 shadow-[0_18px_40px_-10px_var(--shade)]">
    <span class="pr-2 text-[13px] font-semibold whitespace-nowrap num" x-text="sel.length + (sel.length === 1 ? ' task' : ' tasks') + ' selected'"></span>
    <template x-if="canOrder">
        <span class="contents">
            <button type="button" x-show="type === 'timeline'" class="{{ $b }}" @click="bulkDeps()" aria-label="Create dependencies" title="Create dependencies (each task waits for the one above it)"><x-icon name="workflow" :size="16" /></button>
            {{-- Chuyển: section của nơi đang xem, rồi dự án --}}
            <x-popover panel-class="w-60 max-h-80 overflow-y-auto p-1 text-fg">
                <x-slot:trigger>
                    <button type="button" data-sc="project" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Move to a section or project" title="Move"><x-icon name="folder-input" :size="16" /></button>
                </x-slot:trigger>
                <ul role="menu" aria-label="Move">
                    <li class="px-2 pt-1 pb-1 text-[12px] font-semibold text-fg-3">Section</li>
                    <template x-for="o in sections" :key="o.id">
                        <li><button type="button" role="menuitem" class="{{ $item }}" @click="bulkSection(o.id, o.name); close()"><x-icon name="list" :size="15" class="text-fg-3" /><span class="truncate" x-text="o.name"></span></button></li>
                    </template>
                    <li class="mt-1 border-t border-line px-2 pt-2 pb-1 text-[12px] font-semibold text-fg-3">Project</li>
                    <li x-show="mode === 'my'"><button type="button" role="menuitem" class="{{ $item }}" @click="bulkProject(''); close()"><x-icon name="lock" :size="15" class="text-fg-3" />Only me</button></li>
                    <template x-for="p in $store.tasks.projects.filter((p) => p.code !== code)" :key="p.code">
                        <li><button type="button" role="menuitem" class="{{ $item }}" :data-route="p.route" @click="bulkProject(p.code); close()"><span class="dot-route"></span><span class="truncate" x-text="p.name"></span></button></li>
                    </template>
                </ul>
            </x-popover>
            <x-popover panel-class="w-60 max-h-80 overflow-y-auto p-1 text-fg">
                <x-slot:trigger>
                    <button type="button" data-sc="assign" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Assign" title="Assign"><x-icon name="user-plus" :size="16" /></button>
                </x-slot:trigger>
                <ul role="listbox" aria-label="Assign to">
                    <template x-for="n in bulkPeople" :key="n">
                        <li><button type="button" role="option" class="{{ $item }}" @click="bulkAssign(n); close()"><x-avatar-js expr="n" :size="20" /><span class="truncate" x-text="n"></span></button></li>
                    </template>
                    <li><button type="button" role="option" class="{{ $item }} text-fg-3" @click="bulkAssign(''); close()"><x-icon name="user" :size="16" />Unassigned</button></li>
                </ul>
            </x-popover>
            <x-date-picker x-model="bulkDue" :time="false" class="inline-block text-fg">
                <x-slot:trigger>
                    <button type="button" data-sc="due" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Set due date" title="Set due date"><x-icon name="calendar" :size="16" /></button>
                </x-slot:trigger>
            </x-date-picker>
            <button type="button" data-sc="delete" class="{{ $b }}" @click="bulkDelete()" aria-label="Delete" title="Delete"><x-icon name="trash-2" :size="16" /></button>
        </span>
    </template>
    <x-popover panel-class="w-52 p-1 text-fg">
        <x-slot:trigger>
            <button type="button" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More actions" title="More actions"><x-icon name="ellipsis" :size="16" /></button>
        </x-slot:trigger>
        <ul role="menu" aria-label="More actions">
            <li x-show="canOrder"><button type="button" role="menuitem" class="{{ $item }}" @click="bulkComplete(); close()"><x-icon name="circle-check" :size="15" class="text-fg-3" />Mark complete</button></li>
            <li><button type="button" role="menuitem" class="{{ $item }}" @click="bulkCopyLinks(); close()"><x-icon name="link" :size="15" class="text-fg-3" />Copy task links</button></li>
        </ul>
    </x-popover>
    <span class="mx-1 h-5 w-px bg-white/25" aria-hidden="true"></span>
    <button type="button" class="{{ $b }}" @click="sel = []" aria-label="Clear selection" title="Clear selection"><x-icon name="x" :size="16" /></button>
</div>
