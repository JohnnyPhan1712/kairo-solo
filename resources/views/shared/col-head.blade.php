{{-- One column heading of List and Documents (plan 3). Drag it to move the column (an accent line shows where it lands),
     drag its right edge to resize it (80–600px), click the name to sort (ascending, descending, off), ∨ for the
     column menu. Edit and Delete field open the field dialog that already exists. Sits in taskView, in x-for="c in visibleCols". --}}
@php $sm = $sortMap ?? 'tabData.listSortDir'; @endphp
<div class="group/col relative flex h-full min-w-0 items-center border-l border-line pl-2 pr-0.5" role="columnheader"
     :aria-sort="{ asc: 'ascending', desc: 'descending' }[{{ $sm }}[c.key]] || null"
     draggable="true" @dragstart="colSizing ? $event.preventDefault() : (colDrag = c.key)" @dragend="colDrag = colOver = null"
     @dragover.prevent="colDrag && (colOver = { key: c.key, after: $event.clientX > $el.getBoundingClientRect().left + $el.offsetWidth / 2 })" @drop.prevent="dropCol(c.key, colOver && colOver.after)"
     :class="[colDrag === c.key && 'opacity-50', colOver && colOver.key === c.key && colDrag !== c.key && (colOver.after ? 'shadow-[inset_-2px_0_0_var(--accent)]' : 'shadow-[inset_2px_0_0_var(--accent)]')]">
    <button type="button" class="-mx-1 flex h-7 min-w-0 items-center gap-1 rounded px-1" :class="({{ $sm }}[c.key] !== undefined || c.key !== 'plan') ? 'hover:bg-hover hover:text-fg-2' : 'cursor-grab'"
            @click="!colSizing && colSort(c) && cycleSort(colSort(c))" :title="'Sort by ' + c.label">
        <span class="truncate" x-text="c.label"></span><x-icon name="lock" :size="11" class="shrink-0" x-show="c.field && mode === 'my'" /><span x-show="c.field && c.field.access && c.field.access !== 'all'" x-cloak class="shrink-0" :class="c.field && c.field.locked ? 'text-fg-3' : 'text-accent-text'" :title="c.field && $store.tasks.lockHint(c.field)"><x-icon name="lock" :size="11" /></span><span x-show="mode === 'project' && ['assignee', 'due', 'estimate'].includes(c.key) && ($store.tasks.colRule(code, c.key) || {}).access && $store.tasks.colRule(code, c.key).access !== 'all'" x-cloak class="shrink-0" :class="$store.tasks.colLocked(code, c.key) ? 'text-fg-3' : 'text-accent-text'" :title="$store.tasks.colHint(code, c.key)"><x-icon name="lock" :size="11" /></span>
        <span x-show="{{ $sm }}[c.key] === 'asc'" class="text-accent-text"><x-icon name="arrow-up" :size="12" /></span>
        <span x-show="{{ $sm }}[c.key] === 'desc'" x-cloak class="text-accent-text"><x-icon name="arrow-down" :size="12" /></span>
    </button>
    <x-popover class="ml-auto shrink-0" align="right" panel-class="w-56 p-1">
        <x-slot:trigger>
            <button type="button" class="grid size-6 place-items-center rounded text-fg-3 opacity-0 hover:bg-hover hover:text-fg focus-visible:opacity-100 group-hover/col:opacity-100" :class="open && 'opacity-100'"
                    @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Column menu: ' + c.label"><x-icon name="chevron-down" :size="14" /></button>
        </x-slot:trigger>
        <ul role="menu" :aria-label="c.label + ' column'" x-data="{ sub: '' }" x-effect="open || (sub = '')">
            <template x-if="c.field && $store.tasks.canField(c.field)">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="close(); openField(c.field)"><x-icon name="pencil" :size="15" class="text-fg-3" />Edit field</button></li>
            </template>
            {{-- 2026-11-19: Category của Documents (danh sách option của nơi này; My tasks: của My files) --}}
            <template x-if="type === 'documents' && c.key === 'category' && canEditCats">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="close(); openCats()"><x-icon name="pencil" :size="15" class="text-fg-3" />Edit field</button></li>
            </template>
            {{-- Đợt 20: chỉ Chủ dự án, chỉ field dự án do người dùng tạo --}}
            <template x-if="mode === 'project' && ['assignee', 'due', 'estimate'].includes(c.key) && $store.tasks.isOwner(code)">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="close(); openColAccess(c)"><x-icon name="lock" :size="15" class="text-fg-3" />Field access and permissions</button></li>
            </template>
            <template x-if="c.field && c.field.system !== 'section' && c.field.scope !== 'my' && $store.tasks.isOwner(c.field.scope)">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="close(); openAccess(c.field)"><x-icon name="lock" :size="15" class="text-fg-3" />Field access and permissions</button></li>
            </template>
            {{-- 2026-11-05: mẫu thuộc tính tự lưu, dùng lại ở dự án khác qua Add field > Saved fields --}}
            <template x-if="c.field && !c.field.system">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="close(); saveFieldTemplate(c.field)"><x-icon name="bookmark-plus" :size="15" class="text-fg-3" />Save to my fields</button></li>
            </template>
            <li x-show="c.field || (type === 'documents' && c.key === 'category' && canEditCats)" class="my-1 border-t border-line"></li>
            <li x-show="colSort(c)"><button type="button" role="menuitem" class="{{ $item }}" @click="sub = sub === 'sort' ? '' : 'sort'" :aria-expanded="sub === 'sort'"><x-icon name="arrow-up-down" :size="15" class="text-fg-3" />Sort<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button></li>
            <template x-if="sub === 'sort'">
                <li class="pl-6">
                    <button type="button" role="menuitem" class="{{ $item }}" @click="sortTo(colSort(c), 'asc'); close()"><x-icon name="arrow-up" :size="14" class="text-fg-3" />Ascending</button>
                    <button type="button" role="menuitem" class="{{ $item }}" @click="sortTo(colSort(c), 'desc'); close()"><x-icon name="arrow-down" :size="14" class="text-fg-3" />Descending</button>
                </li>
            </template>
            <li x-show="colFilter(c)"><button type="button" role="menuitem" class="{{ $item }}" @click="close(); filterBy(colFilter(c))"><x-icon name="filter" :size="15" class="text-fg-3" />Filter</button></li>
            <li x-show="colGroup(c)"><button type="button" role="menuitem" class="{{ $item }}" @click="sub = sub === 'group' ? '' : 'group'" :aria-expanded="sub === 'group'"><x-icon name="layers" :size="15" class="text-fg-3" />Group<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button></li>
            <template x-if="sub === 'group'">
                <li class="pl-6">
                    <button type="button" role="menuitem" class="{{ $item }}" @click="cfg.group = colGroup(c); cfg.subgroup === cfg.group && (cfg.subgroup = ''); close()">Group by this column</button>
                    <button type="button" role="menuitem" x-show="subgroupOptions[colGroup(c)]" class="{{ $item }}" @click="cfg.subgroup = colGroup(c); close()">Subgroup by this column</button>
                </li>
            </template>
            <li x-show="colSort(c) || colFilter(c) || colGroup(c)" class="my-1 border-t border-line"></li>
            <li x-show="type !== 'documents'"><button type="button" role="menuitem" class="{{ $item }}" @click="close(); opts = 'columns'; panel = null; act = false"><x-icon name="plus" :size="15" class="text-fg-3" />Add column</button></li>
            <li><button type="button" role="menuitem" class="{{ $item }}" @click="sub = sub === 'move' ? '' : 'move'" :aria-expanded="sub === 'move'"><x-icon name="arrow-right" :size="15" class="text-fg-3" />Move column<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button></li>
            <template x-if="sub === 'move'">
                <li class="pl-6">
                    <button type="button" role="menuitem" class="{{ $item }} disabled:text-fg-3 disabled:hover:bg-transparent" :disabled="visibleCols[0].key === c.key" @click="shiftCol(c.key, -1); close()"><x-icon name="arrow-left" :size="14" class="text-fg-3" />Move left</button>
                    <button type="button" role="menuitem" class="{{ $item }} disabled:text-fg-3 disabled:hover:bg-transparent" :disabled="visibleCols[visibleCols.length - 1].key === c.key" @click="shiftCol(c.key, 1); close()"><x-icon name="arrow-right" :size="14" class="text-fg-3" />Move right</button>
                </li>
            </template>
            <li><button type="button" role="menuitem" class="{{ $item }}" @click="toggleCol(c.key, false); close()"><x-icon name="eye" :size="15" class="text-fg-3" />Hide column</button></li>
            <template x-if="c.field && !c.field.system && $store.tasks.canField(c.field)">
                <li class="mt-1 border-t border-line pt-1"><button type="button" role="menuitem" class="{{ $item }} text-danger" @click="close(); askDeleteField(c.field)"><x-icon name="trash-2" :size="15" />Delete field</button></li>
            </template>
            <template x-if="c.key === 'actual' && (mode === 'my' || (tracking && $store.tasks.isOwner(code)))">
                <li class="mt-1 border-t border-line pt-1"><button type="button" role="menuitem" class="{{ $item }} text-danger" @click="close(); askTime = true"><x-icon name="trash-2" :size="15" />Delete field</button></li>
            </template>
        </ul>
    </x-popover>
    <span class="absolute inset-y-0 -right-[3px] z-10 w-1.5 cursor-col-resize hover:bg-accent/40" @pointerdown.stop="colResize($event, c)" @click.stop @dragstart.prevent aria-hidden="true" title="Drag to resize"></span>
</div>
