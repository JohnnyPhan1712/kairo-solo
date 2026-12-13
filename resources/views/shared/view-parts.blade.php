{{-- Pieces of a view's settings that show twice: in the toolbar popovers and in the Options panel. Sits inside
     taskView (resources/js/tasks/view.js, view-options.js). $part: filters | sorts | groups | save | addField; $where: tb (toolbar) or op
     (Options panel), keeps ids and menus apart. --}}
@php
    $chip = 'inline-flex items-center gap-1.5 h-8 px-3 rounded-full border border-line-strong text-[13px] text-fg-2 hover:bg-hover';
    $on = 'bg-accent-soft !border-accent !text-fg';
    $up = ($where ?? 'tb') === 'op';
@endphp

@if ($part === 'filters')
    <div class="flex items-center">
        <p class="text-[12px] font-semibold text-fg-3" x-text="type === 'documents' ? 'File type' : 'Quick filters'"></p>
        <button type="button" class="btn btn-quiet btn-sm ml-auto" :disabled="!cfg.quick.length && !filterRows.length" @click="cfg.quick = []; cfg.filters = {}">Clear</button>
    </div>
    <div x-show="quickFilters.length" class="mt-2 flex flex-wrap gap-2">
        <template x-for="[k, label, icon] in quickFilters" :key="k">
            <button type="button" class="{{ $chip }}" :aria-pressed="cfg.quick.includes(k)" :class="cfg.quick.includes(k) && '{{ $on }}'" @click="toggleQuick(k)"><x-icon-js expr="icon" :size="14" /><span x-text="label"></span></button>
        </template>
    </div>
    {{-- One row per field picked with "Add filter" (like Asana, Đợt 3): the field, its operator, then the choices. An option
         row takes any of its values; a date row takes presets (and a specific date) or, "between", a range; "is empty" and
         "is not empty" need nothing more. --}}
    <template x-for="d in filterRows" :key="d.key">
        <div class="mt-4">
            <div class="mb-2 flex items-center gap-1.5 text-[12px] text-fg-3">
                <x-icon-js expr="d.icon" :size="14" /><span class="font-semibold" x-text="d.label"></span>
                <select x-show="d.ops.length" class="input h-7 w-auto py-0 pl-2 pr-7 text-[12px]" :aria-label="d.label + ' operator'" @change="setRule(d.key, { op: $event.target.value })">
                    <template x-for="op in d.ops" :key="op"><option :value="op" :selected="rule(d.key).op === op" x-text="opLabel(op)"></option></template>
                </select>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="removeFilter(d.key)" :aria-label="'Remove the ' + d.label + ' filter'" title="Remove filter"><x-icon name="x" :size="14" /></button>
            </div>
            <div x-show="['option', 'status'].includes(d.kind) && !['empty', 'notEmpty'].includes(rule(d.key).op)" class="flex flex-wrap gap-2">
                <template x-for="o in d.kind === 'date' ? [] : d.options" :key="o.id || '_'">
                    <button type="button" class="{{ $chip }}" :aria-pressed="rule(d.key).v.includes(o.id)" :class="rule(d.key).v.includes(o.id) && '{{ $on }}'" @click="toggleFilter(d.key, o.id)">
                        <span x-show="o.color" class="dot-route" :data-route="o.color"></span><span x-text="o.name"></span>
                    </button>
                </template>
                <p x-show="d.kind !== 'date' && !d.options?.length" class="text-[12px] text-fg-3">Nothing to pick yet.</p>
            </div>
            <template x-if="d.kind === 'date' && ['is', 'not'].includes(rule(d.key).op)">
                <div class="flex flex-wrap items-center gap-2">
                    <template x-for="[p, label] in d.presets" :key="p">
                        <button type="button" class="{{ $chip }}" :aria-pressed="rule(d.key).v.includes(p)" :class="rule(d.key).v.includes(p) && '{{ $on }}'" @click="toggleFilter(d.key, p)" x-text="label"></button>
                    </template>
                    <x-date-field x-show="rule(d.key).v.includes('specific')" value="rule(d.key).date" label="d.label + ': specific date'" size="h-8" class="w-40" @change="setRule(d.key, { date: $event.target.value })" />
                </div>
            </template>
            {{-- Number and Text fields (2026-11-30): one box, or two for a range --}}
            <template x-if="d.kind === 'number' && ['is', 'not', 'gt', 'lt'].includes(rule(d.key).op)">
                <input type="number" step="any" class="input h-8 w-40" :value="rule(d.key).n || ''" @input="setRule(d.key, { n: $event.target.value })" :aria-label="d.label + ' ' + opLabel(rule(d.key).op)" placeholder="Number">
            </template>
            <template x-if="d.kind === 'number' && rule(d.key).op === 'between'">
                <div class="flex flex-wrap items-center gap-2 text-[12px] text-fg-3">
                    <input type="number" step="any" class="input h-8 w-32" :value="rule(d.key).from || ''" @input="setRule(d.key, { from: $event.target.value })" :aria-label="d.label + ' from'" placeholder="From">
                    <span>and</span>
                    <input type="number" step="any" class="input h-8 w-32" :value="rule(d.key).to || ''" @input="setRule(d.key, { to: $event.target.value })" :aria-label="d.label + ' to'" placeholder="To">
                </div>
            </template>
            <template x-if="d.kind === 'text' && ['contains', 'notContains'].includes(rule(d.key).op)">
                <input class="input h-8 w-64 max-w-full" :value="rule(d.key).text || ''" @input="setRule(d.key, { text: $event.target.value })" :aria-label="d.label + ' ' + opLabel(rule(d.key).op)" placeholder="Text" maxlength="255" autocomplete="off">
            </template>
            {{-- Custom range: either end may stay open --}}
            <template x-if="d.kind === 'date' && ['between', 'notBetween'].includes(rule(d.key).op)">
                <div class="flex flex-wrap items-center gap-2 text-[12px] text-fg-3">
                    <x-date-field value="rule(d.key).from" max="rule(d.key).to || ''" label="d.label + ' from'" placeholder="Any" size="h-8" class="w-40" @change="setRule(d.key, { from: $event.target.value })" />
                    <span>and</span>
                    <x-date-field value="rule(d.key).to" min="rule(d.key).from || ''" label="d.label + ' to'" placeholder="Any" size="h-8" class="w-40" @change="setRule(d.key, { to: $event.target.value })" />
                </div>
            </template>
        </div>
    </template>
    <div class="relative mt-4" x-data="{ more: false }" @click.outside="more = false" @keydown.escape.stop="more = false">
        <button type="button" class="btn btn-quiet btn-sm -ml-2" @click="more = !more" :aria-expanded="more" aria-haspopup="menu" :disabled="filterRows.length === filterDefs.length"><x-icon name="plus" :size="14" />Add filter<x-icon name="chevron-down" :size="14" /></button>
        <ul x-cloak x-show="more" role="menu" aria-label="Filter by" class="panel-slide absolute left-0 top-full z-50 mt-1.5 max-h-80 min-w-52 overflow-y-auto rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]">
            <template x-for="d in filterDefs.filter((d) => !(d.key in cfg.filters))" :key="d.key">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="addFilter(d.key); more = false"><x-icon-js expr="d.icon" :size="15" class="text-fg-3" /><span x-text="d.label"></span></button></li>
            </template>
        </ul>
    </div>
    <label x-show="['list', 'board', 'timeline'].includes(type) && groupField" class="mt-3 flex cursor-pointer items-center gap-3 border-t border-line pt-3 text-[13px]">
        <span class="min-w-0 flex-1"><span class="block">Hide empty groups</span><span class="block text-[12px] text-fg-3">Automatically hide sections or groups with no matching tasks.</span></span>
        <input type="checkbox" role="switch" class="switch" :checked="!!cfg.hideEmpty" @change="cfg.hideEmpty = $event.target.checked">
    </label>
@endif

@if ($part === 'sorts')
    {{-- Documents: one of three. Tasks (plan 6): rules in order of priority, drag :: to reorder; none = Custom order. --}}
    <template x-if="type === 'documents'">
        <ul role="listbox" aria-label="Sort by">
            <template x-for="[k, label] in sortList" :key="k">
                <li><button type="button" role="option" :aria-selected="sortKey === k" class="{{ $item }}" :class="sortKey === k && 'font-semibold'" @click="setSort(k === 'new' ? [] : [{ key: k, dir: 'asc' }]); menu = null"><span x-text="label"></span><span class="ml-auto text-accent" x-show="sortKey === k"><x-icon name="check" :size="14" /></span></button></li>
            </template>
        </ul>
    </template>
    <template x-if="type !== 'documents'">
        <div role="group" aria-label="Sorts">
            <div class="flex items-center">
                <h2 x-show="{{ $up ? 'false' : 'true' }}" class="text-[15px] font-semibold">Sorts</h2>
                <button type="button" class="btn btn-quiet btn-sm ml-auto" :disabled="!sortRules.length" @click="setSort([])">Clear</button>
            </div>
            <p x-show="!sortRules.length" class="mt-1 text-[12px] text-fg-3">Custom order: drag tasks to put them in your own order.</p>
            <ul class="mt-2 flex flex-col gap-1.5">
                <template x-for="(r, i) in sortRules" :key="r.key">
                    <li class="flex items-center gap-1.5" draggable="true" @dragstart="sortDrag = i" @dragend="sortDrag = null" @dragover.prevent @drop.prevent="dropSort(i)" :class="sortDrag === i && 'opacity-50'">
                        <span class="grid h-8 w-4 shrink-0 cursor-grab place-items-center text-fg-3" title="Drag to change the priority"><x-icon name="grip-vertical" :size="14" /></span>
                        <select class="input h-8 min-w-0 flex-1" :aria-label="'Sort ' + (i + 1) + ': field'" @change="changeSort(i, { key: $event.target.value })">
                            <template x-for="[k, label] in sortChoices(r)" :key="k"><option :value="k" x-text="label" :selected="r.key === k"></option></template>
                        </select>
                        <select class="input h-8 w-32 shrink-0" :aria-label="'Sort ' + (i + 1) + ': direction'" @change="changeSort(i, { dir: $event.target.value })">
                            <option value="asc" :selected="r.dir !== 'desc'">Ascending</option><option value="desc" :selected="r.dir === 'desc'">Descending</option>
                        </select>
                        <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0" @click="setSort(sortRules.filter((x) => x.key !== r.key))" :aria-label="'Remove the sort by ' + sorts[r.key]" title="Remove"><x-icon name="x" :size="14" /></button>
                    </li>
                </template>
            </ul>
            <button type="button" class="btn btn-quiet btn-sm mt-2 -ml-2" :disabled="!sortChoices({}).length" @click="addSort()"><x-icon name="plus" :size="14" />Add sort</button>
        </div>
    </template>
@endif

@if ($part === 'groups')
    {{-- Group, then (List) a subgroup inside each group (plan 7); each in its own order --}}
    {{-- Like Asana: with no group at all the popover is just the list of what to group by --}}
    <ul role="menu" aria-label="Group by" x-show="groupKey === 'none'">
        <template x-for="[k, label, icon] in groupList.filter((g) => g[0] !== 'none')" :key="k">
            <li><button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="cfg.group = k; menu = null"><x-icon-js expr="icon" x-show="icon" :size="15" class="text-fg-3" /><span x-text="label"></span></button></li>
        </template>
        <li x-show="groupList.length < 2" class="px-2 py-1.5 text-[12px] text-fg-3">No fields to group by</li>
        {{-- Như Asana: cuối danh sách, sau vạch ngăn; trường single-select mới được dùng để nhóm ngay --}}
        <li x-show="canSave && type !== 'documents'" class="mt-1 border-t border-line pt-1"><button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="menu = null; openField('single_select'); fieldFor = 'group'"><x-icon name="plus" :size="15" class="text-fg-3" />Add custom field</button></li>
    </ul>
    @foreach (['' => 'group', 'sub' => 'subgroup'] as $pre => $k)
        <div class="flex items-center gap-1.5 {{ $pre ? 'mt-2' : '' }}" @if ($pre) x-show="subKey" x-cloak @else x-show="groupKey !== 'none'" @endif>
            <label class="sr-only" for="{{ $k }}-{{ $where }}">{{ $pre ? 'Subgroup by' : 'Group by' }}</label>
            <select id="{{ $k }}-{{ $where }}" class="input h-8 min-w-0 flex-1" @change="$event.target.value === '_new' ? newGroupField('{{ $k }}', $event.target) : (cfg.{{ $k }} = $event.target.value{{ $pre ? '' : ", cfg.subgroup === cfg.group && (cfg.subgroup = '')" }})">
                <template x-for="[k, label] in {{ $pre ? 'subgroupList' : "groupList.filter((g) => g[0] !== 'none')" }}" :key="k"><option :value="k" x-text="label" :selected="{{ $pre ? 'subKey' : 'groupKey' }} === k"></option></template>
                <hr :hidden="!canSave || type === 'documents'"><option value="_new" :hidden="!canSave || type === 'documents'">+ Add custom field</option>
            </select>
            <select class="input h-8 w-36 shrink-0" aria-label="{{ $pre ? 'Order of the subgroups' : 'Order of the groups' }}" @change="cfg.{{ $k }}Dir = $event.target.value" x-show="type !== 'documents'">
                @foreach (['custom' => 'Custom order', 'asc' => 'Ascending', 'desc' => 'Descending'] as $v => $l)<option value="{{ $v }}" :selected="(cfg.{{ $k }}Dir || 'custom') === '{{ $v }}'">{{ $l }}</option>@endforeach
            </select>
            <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0" @click="clearGroup({{ $pre ? 'true' : 'false' }})" aria-label="{{ $pre ? 'Remove the subgroup' : 'Remove the group' }}" title="Remove"><x-icon name="x" :size="14" /></button>
        </div>
    @endforeach
    <div x-show="type !== 'documents' && groupKey !== 'none' && (groupField || (subKey && subField) || hiddenGroupsList.length)" class="mt-3 flex flex-col gap-2 border-t border-line pt-3">
        <label x-show="groupField" class="flex cursor-pointer items-center gap-3 text-[13px]">
            <span>Hide empty groups</span>
            <input type="checkbox" role="switch" class="switch ml-auto" :checked="!!cfg.hideEmpty" @change="cfg.hideEmpty = $event.target.checked">
        </label>
        <label x-show="subKey && subField" x-cloak class="flex cursor-pointer items-center gap-3 text-[13px]">
            <span>Hide empty subgroups</span>
            <input type="checkbox" role="switch" class="switch ml-auto" :checked="!!cfg.subHideEmpty" @change="cfg.subHideEmpty = $event.target.checked">
        </label>
        <div x-show="hiddenGroupsList.length" x-cloak class="flex items-center gap-2 text-[13px]">
            <span class="text-fg-2 num" x-text="hiddenGroupsList.length + (hiddenGroupsList.length === 1 ? ' group hidden in this view' : ' groups hidden in this view')"></span>
            <button type="button" class="btn btn-quiet btn-sm ml-auto" @click="showAllGroups()">Show all</button>
        </div>
    </div>
    <x-popover panel-class="w-52 p-1" class="mt-2 -ml-2 w-fit" x-show="!subKey && subgroupList.length">
        <x-slot:trigger>
            <button type="button" class="btn btn-quiet btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><x-icon name="plus" :size="14" />Add subgroup<x-icon name="chevron-down" :size="14" /></button>
        </x-slot:trigger>
        <ul role="menu" aria-label="Subgroup by">
            <template x-for="[k, label, icon] in subgroupList" :key="k">
                <li><button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="cfg.subgroup = k; close()"><x-icon-js expr="icon" x-show="icon" :size="15" class="text-fg-3" /><span x-text="label"></span></button></li>
            </template>
            {{-- Như Asana: cuối danh sách, sau vạch ngăn; trường single-select mới được dùng để nhóm ngay --}}
            <li x-show="canSave && type !== 'documents'" class="mt-1 border-t border-line pt-1"><button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="close(); openField('single_select'); fieldFor = 'subgroup'"><x-icon name="plus" :size="15" class="text-fg-3" />Add custom field</button></li>
        </ul>
    </x-popover>
    <p class="mt-2 text-[12px] text-fg-3" x-show="forTasks && !bySection && groupKey !== 'none'"
       x-text="groupField ? 'Drag a task to another group to change its ' + groupField.name + '. Sections can be added when grouped by Sections.' : 'Group by Sections or a single-select field to drag tasks between groups.'"></p>
@endif

@if ($part === 'save')
    {{-- Like Asana: Save view overwrites this tab; the arrow copies the changes to a new tab or drops them. --}}
    <div class="inline-flex">
        <button type="button" class="btn btn-sm rounded-r-none" @click="saveView()"><x-icon name="check" :size="14" />Save view</button>
        <x-popover panel-class="w-52 p-1" align="right">
            <x-slot:trigger>
                <button type="button" class="btn btn-sm rounded-l-none border-l-0 px-1.5" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More ways to save" title="More ways to save"><x-icon name="chevron-down" :size="14" /></button>
            </x-slot:trigger>
            <div role="menu" aria-label="More ways to save">
                <button type="button" role="menuitem" x-show="types[active.type].many && active.type !== 'page'" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="saveAsNewTab(); close()"><x-icon name="plus" :size="15" class="text-fg-3" />Save as a new tab</button>
                <button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="revertView(); close()"><x-icon name="rotate-ccw" :size="15" class="text-fg-3" />Revert to last save</button>
            </div>
        </x-popover>
    </div>
@endif

@if ($part === 'addField')
    {{-- The + of the column headings: name it, pick a type (the dialog opens with that name), or take a saved field --}}
    <div x-data="{ name: '' }" x-effect="if (!menu) name = ''; else if (menu === 'addField') focusIn('[data-new-field]')">
        <input data-new-field class="input h-8" x-model="name" placeholder="New field" aria-label="New field" autocomplete="off" @keydown.enter.prevent="openField('single_select', name)">
        <ul role="menu" aria-label="Add a field">
            <li class="px-2 pt-2 pb-1 text-[12px] font-semibold text-fg-3">Field types</li>
            <template x-for="(t, k) in fieldTypes" :key="k">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="openField(k, name)"><x-icon-js expr="t.icon" :size="15" class="text-fg-3" /><span x-text="t.label"></span></button></li>
            </template>
            <li><button type="button" role="menuitem" class="{{ $item }} disabled:opacity-40" :disabled="trackingShown || !canTrack" :title="trackingShown ? 'Already in this list' : canTrack ? null : 'Only the project owner can turn on time tracking'" @click="addTimeTracking()"><x-icon name="timer" :size="15" class="text-fg-3" />Time tracking</button></li>
            <li class="my-1 border-t border-line"></li>
            <li><button type="button" role="menuitem" class="{{ $item }}" @click="openField('single_select', name, 'saved')"><x-icon name="bookmark" :size="15" class="text-fg-3" />Saved fields</button></li>
        </ul>
    </div>
@endif
