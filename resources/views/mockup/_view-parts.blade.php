{{-- Pieces of a view's settings that show twice: in the toolbar popovers and in the Options panel. Sits inside
     taskView (resources/js/tasks.js). $part: filters | sorts | groups | save | addField; $where: tb (toolbar) or op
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
    {{-- One row per field picked with "Add filter": a task stays when it has any of the chosen values. --}}
    <template x-for="d in filterRows" :key="d.key">
        <div class="mt-4">
            <div class="mb-2 flex items-center gap-1.5 text-[12px] text-fg-3">
                <x-icon-js expr="d.icon" :size="14" /><span class="font-semibold" x-text="d.label"></span>is any of
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="removeFilter(d.key)" :aria-label="'Remove the ' + d.label + ' filter'" title="Remove filter"><x-icon name="x" :size="14" /></button>
            </div>
            <div class="flex flex-wrap gap-2">
                <template x-for="o in d.options" :key="o.id || '_'">
                    <button type="button" class="{{ $chip }}" :aria-pressed="cfg.filters[d.key].includes(o.id)" :class="cfg.filters[d.key].includes(o.id) && '{{ $on }}'" @click="toggleFilter(d.key, o.id)">
                        <span x-show="o.color" class="dot-route" :data-route="o.color"></span><span x-text="o.name"></span>
                    </button>
                </template>
                <p x-show="!d.options.length" class="text-[12px] text-fg-3">This field has no options yet.</p>
            </div>
        </div>
    </template>
    <div class="relative mt-4" x-data="{ more: false }" @click.outside="more = false" @keydown.escape.stop="more = false">
        <button type="button" class="btn btn-quiet btn-sm -ml-2" @click="more = !more" :aria-expanded="more" aria-haspopup="menu" :disabled="filterRows.length === filterDefs.length"><x-icon name="plus" :size="14" />Add filter<x-icon name="chevron-down" :size="14" /></button>
        <ul x-cloak x-show="more" role="menu" aria-label="Filter by" class="panel-slide absolute left-0 top-full z-50 mt-1.5 min-w-52 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]">
            <template x-for="d in filterDefs.filter((d) => !(d.key in cfg.filters))" :key="d.key">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="addFilter(d.key); more = false"><x-icon-js expr="d.icon" :size="15" class="text-fg-3" /><span x-text="d.label"></span></button></li>
            </template>
        </ul>
    </div>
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
        <template x-for="[k, label] in groupList.filter((g) => g[0] !== 'none')" :key="k">
            <li><button type="button" role="menuitem" class="flex h-8 w-full items-center rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="cfg.group = k; menu = null" x-text="label"></button></li>
        </template>
        <li x-show="groupList.length < 2" class="px-2 py-1.5 text-[12px] text-fg-3">No fields to group by</li>
    </ul>
    @foreach (['' => 'group', 'sub' => 'subgroup'] as $pre => $k)
        <div class="flex items-center gap-1.5 {{ $pre ? 'mt-2' : '' }}" @if ($pre) x-show="subKey" x-cloak @else x-show="groupKey !== 'none'" @endif>
            <label class="sr-only" for="{{ $k }}-{{ $where }}">{{ $pre ? 'Subgroup by' : 'Group by' }}</label>
            <select id="{{ $k }}-{{ $where }}" class="input h-8 min-w-0 flex-1" @change="cfg.{{ $k }} = $event.target.value; {{ $pre ? '' : "cfg.subgroup === cfg.group && (cfg.subgroup = '')" }}">
                <template x-for="[k, label] in {{ $pre ? 'subgroupList' : "groupList.filter((g) => g[0] !== 'none')" }}" :key="k"><option :value="k" x-text="label" :selected="{{ $pre ? 'subKey' : 'groupKey' }} === k"></option></template>
            </select>
            <select class="input h-8 w-36 shrink-0" aria-label="{{ $pre ? 'Order of the subgroups' : 'Order of the groups' }}" @change="cfg.{{ $k }}Dir = $event.target.value" x-show="type !== 'documents'">
                @foreach (['custom' => 'Custom order', 'asc' => 'Ascending', 'desc' => 'Descending'] as $v => $l)<option value="{{ $v }}" :selected="(cfg.{{ $k }}Dir || 'custom') === '{{ $v }}'">{{ $l }}</option>@endforeach
            </select>
            @php($hide = $pre ? 'subHideEmpty' : 'hideEmpty')
            <x-popover panel-class="w-48 p-1" align="right" class="shrink-0" x-show="type !== 'documents' && {{ $pre ? 'subField' : 'groupField' }}">
                <x-slot:trigger>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="{{ $pre ? 'Subgroup options' : 'Group options' }}" title="More"><x-icon name="ellipsis" :size="14" /></button>
                </x-slot:trigger>
                <div role="menu" aria-label="Empty groups">
                    <button type="button" role="menuitemradio" :aria-checked="!!cfg.{{ $hide }}" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="cfg.{{ $hide }} = true; close()">Hide empty groups<span class="ml-auto text-accent" x-show="cfg.{{ $hide }}"><x-icon name="check" :size="14" /></span></button>
                    <button type="button" role="menuitemradio" :aria-checked="!cfg.{{ $hide }}" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="cfg.{{ $hide }} = false; close()">Show empty groups<span class="ml-auto text-accent" x-show="!cfg.{{ $hide }}"><x-icon name="check" :size="14" /></span></button>
                </div>
            </x-popover>
            <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0" @click="clearGroup({{ $pre ? 'true' : 'false' }})" aria-label="{{ $pre ? 'Remove the subgroup' : 'Remove the group' }}" title="Remove"><x-icon name="x" :size="14" /></button>
        </div>
    @endforeach
    <x-popover panel-class="w-52 p-1" class="mt-2 -ml-2 w-fit" x-show="!subKey && subgroupList.length">
        <x-slot:trigger>
            <button type="button" class="btn btn-quiet btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><x-icon name="plus" :size="14" />Add subgroup<x-icon name="chevron-down" :size="14" /></button>
        </x-slot:trigger>
        <ul role="menu" aria-label="Subgroup by">
            <template x-for="[k, label] in subgroupList" :key="k">
                <li><button type="button" role="menuitem" class="flex h-8 w-full items-center rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="cfg.subgroup = k; close()" x-text="label"></button></li>
            </template>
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
    {{-- Add a field: a new one of the five types, or one of my saved fields (2026-11-05: saved by me, no built-in library) --}}
    <ul role="menu" aria-label="Add a field">
        <li class="px-2 pt-1.5 pb-1 text-[12px] font-semibold text-fg-3">Field types</li>
        <template x-for="(t, k) in fieldTypes" :key="k">
            <li><button type="button" role="menuitem" class="{{ $item }}" @click="openField(k)"><x-icon-js expr="t.icon" :size="15" class="text-fg-3" /><span x-text="t.label"></span></button></li>
        </template>
        <li class="my-1 border-t border-line"></li>
        <li class="flex items-center gap-1.5 px-2 pt-1 pb-1 text-[12px] font-semibold text-fg-3"><x-icon name="bookmark" :size="14" />Saved fields</li>
        <template x-for="l in libraryLeft" :key="l.lib">
            <li class="group/lib flex items-start rounded-md hover:bg-hover"><button type="button" role="menuitem" class="flex min-w-0 flex-1 items-start gap-2 px-2 py-1.5 text-left text-[13px]" @click="addFromLibrary(l)">
                <x-icon-js expr="fieldTypes[l.type].icon" :size="15" class="mt-0.5 text-fg-3" /><span class="min-w-0"><span class="block truncate" x-text="l.name"></span><span class="block truncate text-[12px] text-fg-3" x-text="l.hint"></span></span></button>
                <button type="button" x-show="l.id" class="btn btn-quiet btn-icon btn-sm mt-0.5 mr-0.5 opacity-0 focus-visible:opacity-100 group-hover/lib:opacity-100" @click.stop="forgetFieldTemplate(l)" :aria-label="'Remove ' + l.name + ' from my saved fields'" title="Remove from my saved fields"><x-icon name="x" :size="14" /></button></li>
        </template>
        <li x-show="!libraryLeft.length" class="px-2 pb-1.5 text-[12px] text-fg-3" x-text="st.library.length ? 'Your saved fields are all here already.' : 'Save a field from its column menu (Save to my fields) to add it to any project.'"></li>
        <li class="mt-1 border-t border-line px-2 pt-2 pb-1.5 text-[12px] text-fg-3" x-text="mode === 'my' ? 'Fields you add here are personal: only you see them.' : 'Fields you add here are seen by every project member.'"></li>
    </ul>
@endif
