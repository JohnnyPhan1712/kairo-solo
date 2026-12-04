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

{{-- 2026-12-05: thanh nổi khi chọn nhiều tài liệu ở Documents (List & Cards), đồng bộ kiểu thanh Selected tasks.
     Nút: Move to, Category, Delete (có Page thì mở hộp xác nhận gọn ngay trên nút), Copy links, ✕. --}}
<div x-cloak x-show="docSelItems.length && type === 'documents' && !page" role="toolbar" aria-label="Selected documents"
     class="fixed inset-x-0 bottom-6 z-50 mx-auto flex w-fit items-center gap-0.5 rounded-xl bg-[oklch(0.2_0_0)] py-1.5 pr-1.5 pl-3 text-white ring-1 ring-white/15 shadow-[0_18px_40px_-10px_var(--shade)]">
    <span class="pr-2 text-[13px] font-semibold whitespace-nowrap num" x-text="docSelItems.length + (docSelItems.length === 1 ? ' item' : ' items') + ' selected'"></span>
    <x-popover x-show="bulkDocMoveTargets.length" panel-class="w-60 max-h-80 overflow-y-auto p-1 text-fg">
        <x-slot:trigger>
            <button type="button" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Move to" title="Move to"><x-icon name="folder-input" :size="16" /></button>
        </x-slot:trigger>
        <ul role="menu" aria-label="Move to">
            <li class="px-2 pt-1 pb-1 text-[12px] font-semibold text-fg-3">Move to</li>
            <template x-for="t in bulkDocMoveTargets" :key="t.to">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="bulkDocMove(t.to); close()">
                    <template x-if="t.route"><span class="dot-route ml-0.5 mr-0.5 shrink-0" :data-route="t.route"></span></template>
                    <template x-if="!t.route"><x-icon name="lock" :size="15" class="text-fg-3" /></template>
                    <span class="truncate" x-text="t.name"></span>
                </button></li>
            </template>
        </ul>
    </x-popover>
    <x-popover x-show="docEditable.length" panel-class="w-60 max-h-80 overflow-y-auto p-1 text-fg">
        <x-slot:trigger>
            <button type="button" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Set category" title="Category"><x-icon name="tag" :size="16" /></button>
        </x-slot:trigger>
        <div x-data="{ q: '', get text() { return this.q.trim() }, get low() { return this.text.toLowerCase() } }" x-effect="open && bulkDocCatScope !== null ? $nextTick(() => $refs.add?.focus()) : (q = '')">
            <template x-if="bulkDocCatScope !== null">
                <div>
                    <input x-ref="add" x-model="q" class="input mb-1 h-8" placeholder="Add an option..." aria-label="Add an option" maxlength="60" autocomplete="off"
                           @keydown.enter.prevent.stop="text && (bulkDocAddCat(text), q = '', close())">
                    <ul role="listbox" aria-label="Category">
                        <template x-for="o in $store.tasks.docCats(bulkDocCatScope)" :key="o.id">
                            <li x-show="o.name.toLowerCase().includes(low)"><button type="button" role="option" :aria-selected="docEditable.every((x) => x.a.category === o.id)" class="{{ $item }}" @click="bulkDocSetCat(o.id); close()">
                                <span class="opt" :data-route="o.color" x-text="o.name"></span><span class="ml-auto text-accent" x-show="docEditable.every((x) => x.a.category === o.id)"><x-icon name="check" :size="14" /></span></button></li>
                        </template>
                        <li x-show="text && !$store.tasks.docCats(bulkDocCatScope).some((o) => o.name.toLowerCase() === low)"><button type="button" class="{{ $item }}" @click="bulkDocAddCat(text); q = ''; close()"><x-icon name="plus" :size="14" class="shrink-0 text-fg-3" /><span class="truncate">Create “<span x-text="text"></span>”</span></button></li>
                        <li x-show="!$store.tasks.docCats(bulkDocCatScope).length && !text" class="px-2 py-1.5 text-[12px] text-fg-3">Type a name to add the first category.</li>
                        <li x-show="docEditable.some((x) => x.a.category)" class="mt-1 border-t border-line pt-1"><button type="button" class="{{ $item }} text-fg-3" @click="bulkDocSetCat(''); close()"><x-icon name="x" :size="14" />Clear</button></li>
                    </ul>
                </div>
            </template>
            <template x-if="bulkDocCatScope === null">
                <div>
                    <p class="px-2 py-1.5 text-[12px] text-fg-3">Select items from one place to pick a category.</p>
                    <button type="button" x-show="docEditable.some((x) => x.a.category)" class="{{ $item }} mt-1 border-t border-line pt-1 text-fg-3" @click="bulkDocSetCat(''); close()"><x-icon name="x" :size="14" />Clear category</button>
                </div>
            </template>
        </div>
    </x-popover>
    <x-popover x-show="docDeletable.length" x-effect="(!docSelItems.length || !docDeletablePages.length) && open && close()" panel-class="w-64 p-2 text-fg" align="right">
        <x-slot:trigger>
            <button type="button" data-sc="delete" class="{{ $b }}" @click="docDeletablePages.length ? (toggle(), open && $nextTick(() => $refs.docDelCancel?.focus())) : bulkDocDelete()" :aria-expanded="docDeletablePages.length ? open : null" :aria-haspopup="docDeletablePages.length ? 'dialog' : null" aria-label="Delete" title="Delete"><x-icon name="trash-2" :size="16" /></button>
        </x-slot:trigger>
        <div role="dialog" aria-label="Confirm delete" class="flex flex-col gap-2 text-[13px]">
            <p class="text-fg-2" x-text="docDeletePrompt"></p>
            <div class="flex justify-end gap-2"><x-btn size="sm" x-ref="docDelCancel" @click="close()">Cancel</x-btn><x-btn size="sm" variant="danger" @click="close(); bulkDocDelete()">Delete</x-btn></div>
        </div>
    </x-popover>
    <button type="button" class="{{ $b }}" @click="bulkDocCopyLinks()" aria-label="Copy links" title="Copy links"><x-icon name="link" :size="16" /></button>
    <x-popover x-show="docHasMore" panel-class="w-52 p-1 text-fg" align="right">
        <x-slot:trigger>
            <button type="button" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More actions" title="More actions"><x-icon name="ellipsis" :size="16" /></button>
        </x-slot:trigger>
        <div role="menu" aria-label="More actions">
            <button type="button" role="menuitem" x-show="docSingle && !docSingle.page && docSingle.src !== 'page' && $store.tasks.canDoc(docSingle.project)" class="{{ $item }}" @click="close(); docSingle && startDocRename(docSingle)"><x-icon name="pencil" :size="15" class="text-fg-3" />Rename</button>
            <button type="button" role="menuitem" x-show="docSingle && docSingle.page && $store.tasks.canDoc(docSingle.project)" class="{{ $item }}" @click="close(); docSingle?.page && openPageDlg('attach', docSingle.page)"><x-icon name="paperclip" :size="15" class="text-fg-3" />Attach to</button>
            <button type="button" role="menuitem" x-show="docSingle && docSingle.page && $store.tasks.canDoc(docSingle.project)" class="{{ $item }}" @click="close(); docSingle?.page && openPageDlg('dup', docSingle.page)"><x-icon name="copy-plus" :size="15" class="text-fg-3" />Duplicate page</button>
            <button type="button" role="menuitem" x-show="docSingle && docSingle.page && ($store.tasks.canDoc(docSingle.project) || pinnedTab(docSingle.page))" class="{{ $item }}" @click="close(); docSingle?.page && pinPage(docSingle.page)"><x-icon name="star" :size="15" class="text-fg-3" /><span x-text="docSingle?.page && pinnedTab(docSingle.page) ? 'Go to tab' : 'Pin to tab'"></span></button>
        </div>
    </x-popover>
    <span class="mx-1 h-5 w-px bg-white/25" aria-hidden="true"></span>
    <button type="button" class="{{ $b }}" @click="docSel = []" aria-label="Clear selection" title="Clear selection"><x-icon name="x" :size="16" /></button>
</div>
