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
    <ul role="listbox" aria-label="Sort by">
        <template x-for="(label, k) in sorts" :key="k">
            <li><button type="button" role="option" :aria-selected="sortKey === k" class="{{ $item }}" :class="sortKey === k && 'font-semibold'" @click="cfg.sort = k; menu = null"><span x-text="label"></span><span class="ml-auto text-accent" x-show="sortKey === k"><x-icon name="check" :size="14" /></span></button></li>
        </template>
    </ul>
@endif

@if ($part === 'groups')
    <label class="block text-[12px] font-semibold text-fg-3" for="group-{{ $where }}">Group by</label>
    <select id="group-{{ $where }}" class="input mt-1.5" @change="cfg.group = $event.target.value">
        <template x-for="(label, k) in groupOptions" :key="k"><option :value="k" x-text="label" :selected="groupKey === k"></option></template>
    </select>
    <p class="mt-2 text-[12px] text-fg-3" x-show="forTasks && !bySection"
       x-text="groupField ? 'Drag a task to another group to change its ' + groupField.name + '. Sections can be added when grouped by Sections.' : 'Group by Sections or a single-select field to drag tasks between groups.'"></p>
@endif

@if ($part === 'save')
    {{-- Project views: changes stay in this page until saved (plan 2.2), like Asana's Save view. --}}
    <div class="relative inline-flex" @click.outside="menu === 'save-{{ $where }}' && (menu = null)" @keydown.escape.stop="menu = null">
        <button type="button" class="btn btn-sm rounded-r-none" @click="saveView()"><x-icon name="check" :size="14" />Save view</button>
        <button type="button" class="btn btn-sm rounded-l-none border-l-0 px-1.5" @click="toggleMenu('save-{{ $where }}')" :aria-expanded="menu === 'save-{{ $where }}'" aria-haspopup="menu" aria-label="More ways to save" title="More ways to save"><x-icon name="chevron-down" :size="14" /></button>
        <ul x-cloak x-show="menu === 'save-{{ $where }}'" role="menu" aria-label="Save view" class="{{ $pop }} {{ $up ? '!top-auto bottom-full mb-1.5' : '' }} min-w-52 p-1">
            <li><button type="button" role="menuitem" class="{{ $item }}" @click="saveAsTab()"><x-icon name="plus" :size="15" class="text-fg-3" />Save as a new tab</button></li>
            <li><button type="button" role="menuitem" class="{{ $item }}" @click="revertView()"><x-icon name="rotate-ccw" :size="15" class="text-fg-3" />Revert to last save</button></li>
        </ul>
    </div>
@endif

@if ($part === 'addField')
    {{-- Add a field: a new one of the five types, or a ready-made one from the library. --}}
    <ul role="menu" aria-label="Add a field">
        <li class="px-2 pt-1.5 pb-1 text-[12px] font-semibold text-fg-3">Field types</li>
        <template x-for="(t, k) in fieldTypes" :key="k">
            <li><button type="button" role="menuitem" class="{{ $item }}" @click="openField(k)"><x-icon-js expr="t.icon" :size="15" class="text-fg-3" /><span x-text="t.label"></span></button></li>
        </template>
        <li class="my-1 border-t border-line"></li>
        <li class="flex items-center gap-1.5 px-2 pt-1 pb-1 text-[12px] font-semibold text-fg-3"><x-icon name="library" :size="14" />Choose from library</li>
        <template x-for="l in libraryLeft" :key="l.lib">
            <li><button type="button" role="menuitem" class="flex w-full items-start gap-2 rounded-md px-2 py-1.5 text-left text-[13px] hover:bg-hover" @click="addFromLibrary(l)">
                <x-icon-js expr="fieldTypes[l.type].icon" :size="15" class="mt-0.5 text-fg-3" /><span class="min-w-0"><span class="block" x-text="l.name"></span><span class="block text-[12px] text-fg-3" x-text="l.hint"></span></span></button></li>
        </template>
        <li x-show="!libraryLeft.length" class="px-2 pb-1.5 text-[12px] text-fg-3">Every library field is already here.</li>
        <li class="mt-1 border-t border-line px-2 pt-2 pb-1.5 text-[12px] text-fg-3" x-text="mode === 'my' ? 'Fields you add here are personal: only you see them.' : 'Fields you add here are seen by every project member.'"></li>
    </ul>
@endif
