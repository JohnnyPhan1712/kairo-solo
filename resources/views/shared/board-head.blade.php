{{-- Board: the heading of a column (a section, or an option of the field the board is grouped by). Uses `g`. --}}
{{-- Options > Layout options > Color board columns: a band in the color of the option the column stands for --}}
<header :data-sec-head="g.key" class="group flex h-10 shrink-0 items-center gap-2 rounded-md border-t-[3px] bg-panel px-3" :data-route="tabData.boardColorCols && g.color ? g.color : null"
        :draggable="tabData.boardBySection && canOrder && renaming !== g.key"
        @dragstart.stop="secDragStart($event, g.key)" @dragend="secDrag = secOver = null"
        :class="tabData.boardColorCols && g.color ? '![border-top-color:var(--ink)]' : 'border-t-line'">
    <span x-show="tabData.boardBySection && canOrder" class="-ml-1.5 grid h-6 w-3.5 shrink-0 cursor-grab place-items-center text-fg-3 opacity-0 group-hover:opacity-100 pointer-coarse:opacity-100 active:cursor-grabbing" title="Drag to reorder section"><x-icon name="grip-vertical" :size="13" /></span>
    <span x-show="g.color && !tabData.boardBySection" class="dot-route" :data-route="g.color"></span>
    <h2 x-show="renaming !== g.key" class="-mx-1 truncate rounded px-1 text-[14px] font-semibold" :class="tabData.boardBySection && canOrder && 'cursor-text hover:bg-hover'" x-text="g.label" @click="tabData.boardBySection && canOrder && startRename(sections.find(s => s.id === g.key))" :title="tabData.boardBySection && canOrder ? 'Click to rename' : null"></h2>
    <input data-rename-input x-show="renaming === g.key" x-cloak x-model="draft" @keydown.enter.prevent="rename()" @keydown.escape.stop="renaming = null; draft = ''" @blur="rename()" class="input h-7 w-40" aria-label="Section name">
    <span class="text-[12px] text-fg-3 num" x-text="g.tasks.length"></span>
    <div class="ml-auto flex items-center opacity-0 focus-within:opacity-100 group-hover:opacity-100 pointer-coarse:opacity-100">
        <button type="button" x-show="canOrder" class="btn btn-quiet btn-icon btn-sm" @click="startAdd(tabData.boardLanes.length ? g.key + '|' + tabData.boardLanes[0].key : g.key)" :aria-label="'Add task to ' + g.label" title="Add task"><x-icon name="plus" :size="15" /></button>
        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="hideGroup(g.key)" :aria-label="'Hide ' + g.label + ' in this view'" title="Hide in this view"><x-icon name="eye-off" :size="15" /></button>
        <div class="relative">
            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click.stop="toggleMenu('bsec:' + g.key)" :aria-expanded="menu === 'bsec:' + g.key" aria-haspopup="menu" aria-label="More section actions" title="More section actions"><x-icon name="ellipsis" :size="16" /></button>
            <template x-if="menu === 'bsec:' + g.key">
            <ul role="menu" @click.outside="menu === 'bsec:' + g.key && (menu = null)" class="{{ $pop }} min-w-52 p-1">
                <template x-if="tabData.boardBySection && canOrder">
                    <div class="contents">
                        <li><button type="button" role="menuitem" class="{{ $item }}" @click="startRename(sections.find(s => s.id === g.key))"><x-icon name="pencil" :size="15" class="text-fg-3" />Rename section</button></li>
                        <li><button type="button" role="menuitem" class="{{ $item }}" @click="startSection(g.key)"><x-icon name="plus" :size="15" class="text-fg-3" />Add section after</button></li>
                        <li><button type="button" role="menuitem" class="{{ $item }} disabled:opacity-40" :disabled="!canShiftSection(g.key, -1)" @click="shiftSection(g.key, -1)"><x-icon name="arrow-left" :size="15" class="text-fg-3" />Move left</button></li>
                        <li><button type="button" role="menuitem" class="{{ $item }} disabled:opacity-40" :disabled="!canShiftSection(g.key, 1)" @click="shiftSection(g.key, 1)"><x-icon name="arrow-right" :size="15" class="text-fg-3" />Move right</button></li>
                        <li class="my-1 border-t border-line"></li>
                    </div>
                </template>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="hideGroup(g.key)"><x-icon name="eye-off" :size="15" class="text-fg-3" />Hide in this view</button></li>
                <template x-if="tabData.boardBySection && canOrder">
                    <div class="contents">
                        <li class="my-1 border-t border-line"></li>
                        <li><button type="button" role="menuitem" class="{{ $item }} text-danger" @click="removeSection(sections.find(s => s.id === g.key))"><x-icon name="trash-2" :size="15" />Delete section</button></li>
                    </div>
                </template>
            </ul>
            </template>
        </div>
    </div>
</header>
