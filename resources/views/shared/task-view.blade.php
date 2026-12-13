{{-- Tabs, toolbar, List, Board, Calendar, the Options panel and the field dialog for My tasks and a project; a project
     ($project set) also gets Timeline. Documents and Page tabs: plan 2.7, 2.8; Dashboard: _dashboard (plan 2.6); Messages: _messages. Must sit inside x-data="taskView({ mode, code })"
     (Alpine.data('taskView') in resources/js/tasks/view.js and view-*.js holds all the state and the actions). --}}
@php
    $pop = 'panel-slide absolute z-40 right-0 top-full mt-1.5 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_var(--shade)]';
    $popLeft = str_replace('right-0', 'left-0', $pop);
    $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    $trig = 'flex h-8 w-full min-w-0 items-center gap-1 rounded px-1.5 text-left hover:bg-hover';
    $cell = 'flex h-full min-w-0 items-center border-l border-line px-1';
    $parts = ['pop' => $pop, 'item' => $item];
    $optRow = 'flex w-full items-center gap-3 h-9 px-2 -mx-2 rounded-md text-[13px] text-left hover:bg-hover';
@endphp

{{-- Tabs (plan D12): a click opens a tab, a click on the open tab shows its menu; drag to reorder; + adds a view.
     Too many tabs for the row: it scrolls, with faded ends and ‹ › before + (like Asana, 2026-12-02); a phone wraps them instead. --}}
<nav class="mt-1 flex shrink-0 items-center gap-1 border-b border-line px-3.5" aria-label="Views" @scroll.window.capture="tabMenu = null" @resize.window="tabMenu = null">
    <div class="relative -mb-px flex min-w-0">
    <div x-ref="tabs" class="min-w-0 overflow-x-auto overflow-y-hidden [scrollbar-width:none]" @scroll="tabEdges()"
         x-init="new ResizeObserver(() => { tabEdges(); showTab() }).observe($el); new ResizeObserver(() => tabEdges()).observe($el.firstElementChild)" x-effect="showTab(activeId)">
    <div class="flex w-max items-center gap-1">
    <template x-for="v in views" :key="v.id">
        <div class="relative" :draggable="canSave && tabRename !== v.id" @dragstart="tabDrag = v.id" @dragend="tabDrag = null" @dragover.prevent @drop.prevent="dropTab(v.id)"
             @keydown.escape.stop="tabMenu = null" :class="tabDrag === v.id && 'opacity-50'">
            <button type="button" data-longpress x-show="tabRename !== v.id" @click.stop="tabClick(v, $el)" @contextmenu="canSave && ($event.preventDefault(), tabMenuFor(v, $el))" :aria-current="v.id === activeId ? 'page' : null"
                    :aria-haspopup="canSave && v.id === activeId ? 'menu' : null" :aria-expanded="canSave && v.id === activeId ? tabMenu === v.id : null" :title="canSave && v.id === activeId ? 'Tab options' : null"
                    :class="v.id === activeId ? 'border-accent text-fg' : 'border-transparent text-fg-3'"
                    class="group flex h-9 items-center whitespace-nowrap border-b-2 px-0.5 text-[13px] font-semibold focus-visible:-outline-offset-2">
                <span class="flex h-7 items-center gap-1.5 rounded-md px-2 group-hover:bg-hover group-hover:text-fg"><x-icon-js expr="tabIcon(v)" :size="15" /><span class="max-w-48 truncate" x-text="tabName(v)"></span></span>
            </button>
            <input data-tab-input x-show="tabRename === v.id" x-cloak x-model="draft" @keydown.enter.prevent="commitTabRename()" @keydown.escape.stop="tabRename = null; draft = ''" @blur="commitTabRename()"
                   class="input my-0.5 h-8 w-36" aria-label="Tab name">
            <template x-if="tabMenu === v.id">
            <ul role="menu" @click.outside="tabMenu === v.id && (tabMenu = null)" :aria-label="tabName(v) + ' tab'" :style="tabPos" class="{{ str_replace('absolute z-40 left-0 top-full mt-1.5', 'fixed z-40', $popLeft) }} w-56 p-1">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="startTabRename(v)"><x-icon name="pencil" :size="15" class="text-fg-3" />Rename</button></li>
                <li x-show="mode === 'project'"><button type="button" role="menuitem" class="{{ $item }} disabled:cursor-default disabled:text-fg-3 disabled:hover:bg-transparent" :disabled="def === v.id" @click="setDefault(v)"><x-icon name="star" :size="15" class="text-fg-3" /><span x-text="def === v.id ? 'Default view: opens first' : 'Set as default'"></span></button></li>
                <li class="my-1 border-t border-line"></li>
                <li><button type="button" role="menuitem" class="{{ $item }} text-danger disabled:cursor-not-allowed disabled:text-fg-3 disabled:hover:bg-transparent" :disabled="lastList(v)" @click="removeView(v)"><x-icon name="trash-2" :size="15" /><span x-text="v.type === 'page' ? 'Remove from tabs' : 'Remove'"></span></button></li>
                <li x-show="lastList(v)" class="px-2 pb-1.5 text-[12px] text-fg-3">The last List view cannot be removed.</li>
                <li x-show="v.type === 'page'" class="px-2 pb-1.5 text-[12px] text-fg-3">The page stays in Documents.</li>
            </ul>
            </template>
        </div>
    </template>
    </div>
    </div>
    <span x-cloak x-show="tabEdge.left" class="pointer-events-none absolute top-0 bottom-px left-0 w-10 bg-linear-to-r from-bg from-20% to-transparent"></span>
    <span x-cloak x-show="tabEdge.right" class="pointer-events-none absolute top-0 bottom-px right-0 w-10 bg-linear-to-l from-bg from-20% to-transparent"></span>
    </div>
    <div x-cloak x-show="tabEdge.over" class="flex shrink-0 items-center gap-1 max-md:hidden">
        <button type="button" class="btn btn-quiet btn-icon btn-sm aria-disabled:border-transparent aria-disabled:bg-transparent aria-disabled:opacity-40" :aria-disabled="!tabEdge.left" @click="scrollTabs(-1)" aria-label="Scroll tabs left"><x-icon name="chevron-left" :size="16" /></button>
        <button type="button" class="btn btn-quiet btn-icon btn-sm aria-disabled:border-transparent aria-disabled:bg-transparent aria-disabled:opacity-40" :aria-disabled="!tabEdge.right" @click="scrollTabs(1)" aria-label="Scroll tabs right"><x-icon name="chevron-right" :size="16" /></button>
    </div>
    {{-- A popover, so the menu stays on screen when the tabs reach the right edge --}}
    <x-popover panel-class="w-[34rem] max-w-[calc(100vw-1rem)] p-3" x-show="canSave">
        <x-slot:trigger>
            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Add a view" title="Add a view"><x-icon name="plus" :size="16" /></button>
        </x-slot:trigger>
        <div role="menu" aria-label="Add a view" class="grid grid-cols-2 gap-1">
            @foreach (['Popular' => 'true', 'Other' => 'false'] as $heading => $many)
                <p class="col-span-2 px-2 pb-1 text-[12px] font-semibold text-fg-3 {{ $heading === 'Other' ? 'mt-2' : '' }}" x-show="addTypes.some((t) => !!t.many === {{ $many }})">{{ $heading }}</p>
                <template x-for="t in addTypes.filter((t) => !!t.many === {{ $many }})" :key="t.type">
                    <button type="button" role="menuitem" class="flex items-start gap-3 rounded-md p-2 text-left hover:bg-hover" @click="close(); t.tab ? openView(t.tab) : addView(t.type)"
                            :title="t.tab ? 'Already a tab: open it' : null">
                        <x-icon-js expr="t.icon" :size="20" class="mt-0.5" x-bind:class="t.tab ? 'text-fg-3' : 'text-accent-text'" />
                        <span><span class="block text-[13px] font-semibold" :class="t.tab && 'text-fg-3'" x-text="t.label"></span><span class="block text-[12px] text-fg-3" x-text="t.tab ? 'Already a tab' : t.hint"></span></span>
                    </button>
                </template>
            @endforeach
        </div>
    </x-popover>
</nav>

{{-- Toolbar (List, Board, Calendar and Timeline; Documents too) --}}
<div x-show="tooled" class="flex h-12 shrink-0 items-center gap-1 border-b border-line px-6 max-md:h-auto max-md:min-h-12 max-md:flex-wrap max-md:px-4 max-md:py-1.5" :class="type === 'workload' && '!h-auto min-h-12 flex-wrap py-1.5'" role="toolbar" :aria-label="forTasks ? 'Task tools' : 'Document tools'">
    {{-- Documents: upload to this place (the project, or mine in My tasks), add a link or a new page (plan 2.7) --}}
    <div x-show="type === 'documents' && canOrder" class="relative mr-2 inline-flex" @click.outside="menu === 'addFile' && (menu = null)" @keydown.escape.stop="menu === 'addFile' && (menu = null)">
        <button type="button" class="btn btn-primary btn-sm rounded-r-none" @click="$refs.upload.click()"><x-icon name="plus" :size="15" />Add</button>
        <button type="button" class="btn btn-primary btn-sm rounded-l-none border-l border-l-black/25 px-1.5" @click="toggleMenu('addFile')" :aria-expanded="menu === 'addFile'" aria-haspopup="dialog" aria-label="Upload, add a link or a page" title="Upload, add a link or a page"><x-icon name="chevron-down" :size="15" /></button>
        <div x-cloak x-show="menu === 'addFile'" role="dialog" aria-label="Add a file, a link or a page" class="{{ $popLeft }} w-80 p-1">
            <button type="button" class="{{ $item }}" @click="menu = null; $refs.upload.click()"><x-icon name="upload" :size="15" class="text-fg-3" />Upload a file<span class="ml-auto text-[12px] text-fg-3">or drop it on the page</span></button>
            <button type="button" class="{{ $item }}" @click="menu = null; $store.tasks.pickDrive($store.tasks.owner(scope))"><x-icon name="google-drive" :size="15" />Google Drive<span class="ml-auto text-[12px] text-fg-3">link files you pick</span></button>
            <button type="button" class="{{ $item }}" @click="newPage()"><x-icon name="file-text" :size="15" class="text-fg-3" />New page<span class="ml-auto text-[12px] text-fg-3">notes, a brief</span></button>
            {{-- Đợt 14: gắn một Page cá nhân của mình vào dự án dưới dạng liên kết; Page vẫn thuộc mình --}}
            <template x-if="mode === 'project' && $store.tasks.pages.some((p) => p.scope === 'my')">
                <div class="mt-1 border-t border-line pt-1">
                    <p class="flex items-center gap-1.5 px-2 pt-1.5 pb-1 text-[12px] font-semibold text-fg-3"><x-icon name="file-symlink" :size="14" />Add page<span class="font-normal">, a link to one of your pages</span></p>
                    <div class="max-h-48 overflow-y-auto">
                        <template x-for="p in $store.tasks.pages.filter((p) => p.scope === 'my')" :key="p.id">
                            <button type="button" class="{{ $item }}" @click="menu = null; $store.tasks.attachPage($store.tasks.owner(scope), p)"><x-icon-js expr="p.icon || 'file-text'" :size="15" class="text-fg-3" /><span class="truncate" x-text="p.title || 'Untitled page'"></span></button>
                        </template>
                    </div>
                </div>
            </template>
            <form class="mt-1 flex flex-col gap-2 border-t border-line p-2 pt-3" @submit.prevent="addLinkHere()">
                <p class="flex items-center gap-1.5 text-[12px] font-semibold text-fg-3"><x-icon name="link" :size="14" />Add a link</p>
                <input class="input" x-model="linkDraft.url" placeholder="https://…" aria-label="Link address" autocomplete="off">
                <input class="input" x-model="linkDraft.name" placeholder="Title (optional)" aria-label="Link title" autocomplete="off">
                <x-btn variant="primary" size="sm" type="submit" class="self-end">Add link</x-btn>
            </form>
        </div>
    </div>

    {{-- Split button like Asana's: "Add task" adds to the first group; the arrow offers Task (default) or Milestone.
         A section is an option of the Section field (D2), added with "Add section" under the groups or in the field. --}}
    <div x-show="forTasks && canOrder" class="relative mr-2 inline-flex" @click.outside="menu === 'add' && (menu = null)" @keydown.escape.stop="menu === 'add' && (menu = null)">
        <button type="button" class="btn btn-primary btn-sm rounded-r-none" @click="addTop()"><x-icon name="plus" :size="15" />Add task</button>
        <button type="button" class="btn btn-primary btn-sm rounded-l-none border-l border-l-black/25 px-1.5" @click="toggleMenu('add')" :aria-expanded="menu === 'add'" aria-haspopup="menu" aria-label="More ways to add" title="More ways to add"><x-icon name="chevron-down" :size="15" /></button>
        <ul x-cloak x-show="menu === 'add'" role="menu" aria-label="Add" class="{{ $popLeft }} min-w-56 p-1">
            <li><button type="button" role="menuitem" class="{{ $item }}" @click="addTop()"><x-icon name="circle-check" :size="15" class="text-fg-3" />Task<span class="ml-auto text-[12px] text-fg-3">Default</span></button></li>
            {{-- Like Asana's Add menu: in a project the milestone starts unassigned, in My tasks it is a personal one of mine --}}
            <li><button type="button" role="menuitem" class="{{ $item }}" @click="addTop(true)"><x-icon name="diamond" :size="15" class="text-fg-3" />Milestone</button></li>        </ul>
    </div>

    {{-- Calendar and Timeline: previous / Today / next (Calendar also names the week or month shown) --}}
    <div x-show="dated || type === 'workload'" x-cloak class="flex items-center gap-1">
        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="navStep(-1)" aria-label="Earlier" title="Earlier"><x-icon name="chevron-left" :size="16" /></button>
        <button type="button" class="btn btn-quiet btn-sm" @click="navToday()">Today</button>
        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="navStep(1)" aria-label="Later" title="Later"><x-icon name="chevron-right" :size="16" /></button>
        <h2 x-show="type === 'calendar'" class="ml-2 text-[13px] text-fg-2" x-text="calTitle" aria-live="polite"></h2>
    </div>

    <div class="ml-auto flex items-center gap-1 max-md:min-w-0 max-md:flex-wrap">
        {{-- Files: cards or rows, like Asana --}}
        <div x-show="type === 'documents'" class="mr-1 flex items-center gap-0.5 rounded-md bg-raised p-0.5" role="group" aria-label="Layout">
            <button type="button" class="grid size-7 place-items-center rounded" :class="layout === 'grid' ? 'bg-hover text-fg' : 'text-fg-3 hover:text-fg'" :aria-pressed="layout === 'grid'" @click="cfg.layout = 'grid'" aria-label="Show as cards" title="Cards"><x-icon name="layout-grid" :size="15" /></button>
            <button type="button" class="grid size-7 place-items-center rounded" :class="layout === 'list' ? 'bg-hover text-fg' : 'text-fg-3 hover:text-fg'" :aria-pressed="layout === 'list'" @click="cfg.layout = 'list'" aria-label="Show as a list" title="List"><x-icon name="list" :size="15" /></button>
        </div>
        <template x-if="dated">
            <div class="mr-1 flex items-center gap-1">
                {{-- Calendar only: Asana's Gantt has no "No date" button (a task with no date keeps its row; a click on it sets a date) --}}
                <button type="button" x-show="type === 'calendar'" class="qa-btn" :data-set="tray ? '' : null" @click="tray = !tray" :aria-expanded="tray" :aria-controls="tray ? 'cal-tray' : null"><span class="num" x-text="'No date (' + noDate.length + ')'"></span></button>
                {{-- Gantt (G2): the zoom in a menu, − and + step out and in, like Asana --}}
                <div x-show="type === 'timeline'" class="flex items-center gap-0.5">
                    <x-popover panel-class="w-36 p-1" align="right">
                        <x-slot:trigger>
                            <button type="button" class="qa-btn" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Zoom: ' + zooms[zoom]"><span x-text="zooms[zoom]"></span></button>
                        </x-slot:trigger>
                        <ul role="menu" aria-label="Zoom">
                            <template x-for="(label, z) in zooms" :key="z">
                                <li><button type="button" role="menuitemradio" :aria-checked="zoom === z" class="flex h-8 w-full items-center rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="setZoom(z); close()"><span x-text="label"></span><span x-show="zoom === z" class="ml-auto text-accent"><x-icon name="check" :size="14" /></span></button></li>
                            </template>
                        </ul>
                    </x-popover>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm" :disabled="!zoomBy(1)" @click="setZoom(zoomBy(1))" aria-label="Zoom out" title="Zoom out"><x-icon name="minus" :size="15" /></button>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm" :disabled="!zoomBy(-1)" @click="setZoom(zoomBy(-1))" aria-label="Zoom in" title="Zoom in"><x-icon name="plus" :size="15" /></button>
                </div>
                <div x-show="type === 'calendar'" class="flex items-center gap-1 rounded-md bg-raised p-0.5 text-[12px]" role="group" aria-label="Zoom">
                    <template x-for="(label, z) in zooms" :key="z">
                        <button type="button" class="rounded px-2.5 py-0.5" :class="zoom === z ? 'bg-hover font-semibold' : 'text-fg-2 hover:text-fg'" :aria-pressed="zoom === z" @click="setZoom(z)" x-text="label"></button>
                    </template>
                </div>
            </div>
        </template>
        @if ($project ?? null)<template x-if="type === 'workload'">@include('shared.workload-tools')</template>@endif
        {{-- Filter: "Filters: n" with an ✕ that clears them, like Sort and Group (Asana) --}}
        <div class="relative flex items-center" @click.outside="menu === 'filter' && (menu = null)">
            <button type="button" class="qa-btn" :class="activeFilters && 'rounded-r-none pr-1.5'" :data-set="activeFilters ? '' : null" @click="toggleMenu('filter')" :aria-expanded="menu === 'filter'" aria-haspopup="dialog">
                <x-icon name="filter" :size="15" /><span x-text="activeFilters ? 'Filters: ' + activeFilters : 'Filter'"></span>
            </button>
            <button type="button" x-show="activeFilters" x-cloak class="qa-btn rounded-l-none border-l-0 px-1.5" data-set @click="cfg.quick = []; cfg.filters = {}; menu = null" aria-label="Clear filters" title="Clear filters"><x-icon name="x" :size="13" /></button>
            <template x-if="menu === 'filter'">
                <div role="dialog" aria-label="Filters" class="{{ $pop }} w-[520px] p-4" @keydown.escape.stop="menu = null">
                    <h2 class="mb-3 text-[15px] font-semibold">Filters</h2>
                    @include('shared.view-parts', ['part' => 'filters', 'where' => 'tb'] + $parts)
                </div>
            </template>
        </div>

        {{-- Sort --}}
        {{-- Sort (plan 6): "Sorts: n" with an ✕ that goes back to Custom order --}}
        <div x-show="!['calendar', 'workload'].includes(type)" class="relative flex items-center" @click.outside="menu === 'sort' && (menu = null)" @keydown.escape.stop="menu = null">
            <button type="button" class="qa-btn" :class="sortSet && 'rounded-r-none pr-1.5'" :data-set="sortCount ? '' : null" @click="toggleMenu('sort')" :aria-expanded="menu === 'sort'" aria-haspopup="dialog">
                <x-icon name="arrow-up-down" :size="15" /><span x-text="sortCount ? 'Sorts: ' + sortCount : 'Sort'"></span></button>
            <button type="button" x-show="sortSet" x-cloak class="qa-btn rounded-l-none border-l-0 px-1.5" data-set @click="setSort([]); menu = null" aria-label="Clear sorts" title="Clear sorts"><x-icon name="x" :size="13" /></button>
            <template x-if="menu === 'sort'">
                <div class="{{ $pop }}" :class="type === 'documents' ? 'min-w-52 p-1' : 'w-[30rem] p-4'">@include('shared.view-parts', ['part' => 'sorts', 'where' => 'tb'] + $parts)</div>
            </template>
        </div>

        {{-- Group --}}
        <div x-show="!['calendar', 'workload'].includes(type)" class="relative flex items-center" @click.outside="menu === 'group' && (menu = null)" @keydown.escape.stop="menu = null">
            <button type="button" class="qa-btn" :class="!groupCleared && 'rounded-r-none pr-1.5'" :data-set="groupCount ? '' : null" @click="toggleMenu('group')" :aria-expanded="menu === 'group'" aria-haspopup="dialog"><x-icon name="layers" :size="15" /><span x-text="groupCount ? 'Groups: ' + groupCount : 'Group'"></span></button>
            <button type="button" x-show="!groupCleared" x-cloak class="qa-btn rounded-l-none border-l-0 px-1.5" data-set @click="clearGroup(false); menu = null" aria-label="Clear groups" title="Clear groups"><x-icon name="x" :size="13" /></button>
            <template x-if="menu === 'group'">
                <div role="dialog" aria-label="Groups" class="{{ $pop }}" :class="groupKey === 'none' ? 'w-52 p-1' : 'w-[30rem] p-4'">
                    <div x-show="groupKey !== 'none'" class="mb-3 flex items-center"><h2 class="text-[15px] font-semibold">Groups</h2><button type="button" class="btn btn-quiet btn-sm ml-auto" :disabled="groupCleared" @click="clearGroup(false); menu = null">Clear</button></div>
                    @include('shared.view-parts', ['part' => 'groups', 'where' => 'tb'] + $parts)
                </div>
            </template>
        </div>

        {{-- Nút bật/tắt nhanh Hide empty groups khi đang lọc hoặc đã bật (dễ ẩn Done khi lọc Incomplete tasks) --}}
        <button type="button" x-show="['list', 'board', 'timeline'].includes(type) && groupField && (activeFilters || q || cfg.hideEmpty)" x-cloak
                class="qa-btn" :data-set="cfg.hideEmpty ? '' : null" :aria-pressed="!!cfg.hideEmpty"
                @click="cfg.hideEmpty = !cfg.hideEmpty"
                :title="cfg.hideEmpty ? 'Show empty groups' : 'Hide groups with no matching tasks'">
            <x-icon name="eye-off" :size="15" /><span>Hide empty groups</span>
        </button>

        {{-- Khôi phục các section/nhóm đã ẩn riêng trong view này (views.config.hiddenGroups) --}}
        <div x-show="['list', 'board', 'timeline'].includes(type) && hiddenGroupsList.length" x-cloak class="relative flex items-center" @click.outside="menu === 'hidden' && (menu = null)" @keydown.escape.stop="menu = null">
            <button type="button" class="qa-btn" data-set @click="toggleMenu('hidden')" :aria-expanded="menu === 'hidden'" aria-haspopup="dialog">
                <x-icon name="eye-off" :size="15" /><span class="num" x-text="'Hidden (' + hiddenGroupsList.length + ')'"></span>
            </button>
            <template x-if="menu === 'hidden'">
                <div role="dialog" aria-label="Hidden groups" class="{{ $pop }} w-64 p-2">
                    <div class="mb-1.5 flex items-center px-1">
                        <h2 class="text-[13px] font-semibold">Hidden in this view</h2>
                        <button type="button" class="btn btn-quiet btn-sm ml-auto" @click="showAllGroups()">Show all</button>
                    </div>
                    <ul class="flex max-h-60 flex-col gap-0.5 overflow-y-auto">
                        <template x-for="hg in hiddenGroupsList" :key="hg.key">
                            <li class="flex items-center gap-2 rounded-md px-2 py-1 text-[13px] hover:bg-hover">
                                <span x-show="hg.color && !bySection" class="dot-route shrink-0" :data-route="hg.color"></span>
                                <span class="min-w-0 flex-1 truncate" x-text="hg.label"></span>
                                <span class="text-[12px] text-fg-3 num" x-text="hg.tasks.length"></span>
                                <button type="button" class="btn btn-quiet btn-sm shrink-0" @click="showGroup(hg.key)">Show</button>
                            </li>
                        </template>
                    </ul>
                </div>
            </template>
        </div>

        @if ($project ?? null)<template x-if="type === 'workload'">@include('shared.workload-tools', ['after' => true])</template>@endif
        {{-- Options: the side panel with icon, name, columns, filters, sorts, groups, subtasks --}}
        <button type="button" class="qa-btn" @click="opts = opts ? null : 'main'; menu = null; panel = null; act = false" :aria-expanded="!!opts" :aria-controls="opts ? 'view-options' : null"><x-icon name="settings" :size="15" />Options</button>

        {{-- Search --}}
        <div class="flex items-center">
            <input x-show="searching" x-cloak x-ref="search" x-model="q" @keydown.escape.stop="q = ''; searching = false" class="input h-8 w-44" placeholder="Search by name" aria-label="Search by name">
            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="searching = !searching; if (searching) $nextTick(() => $refs.search.focus()); else q = ''" :aria-expanded="searching" aria-label="Search" title="Search"><x-icon name="search" :size="16" /></button>
        </div>

        <template x-if="dirty && canSave"><div class="ml-1">@include('shared.view-parts', ['part' => 'save', 'where' => 'tb'] + $parts)</div></template>
    </div>
</div>

{{-- Vùng nội dung các tab: tab đã mở được giữ sống ở trạng thái .tab-inactive (content-visibility: hidden + inert) để chuyển tab < 50 ms (WS4) --}}
<div class="relative flex min-h-0 flex-1 flex-col overflow-hidden">

{{-- LIST --}}
<template x-if="seen.list">
<div x-ref="listScroll" :class="type !== 'list' && 'tab-inactive'" :inert="type !== 'list'" class="min-h-0 flex-1 overflow-auto pb-24">
    <div class="px-6" :style="tabData.listMinW">
        {{-- a11y (axe 2026-11-26): mọi thứ trong bảng là row > cell; section là rowgroup; ô "contents" giữ nguyên bố cục --}}
        <div role="table" aria-label="Tasks">
        <div class="sticky top-0 z-10 grid h-9 items-center border-b border-line bg-bg text-[12px] text-fg-3" :style="tabData.listGrid" role="row">
            <div class="relative flex h-full items-center pl-1.5" role="columnheader" :aria-sort="{ asc: 'ascending', desc: 'descending' }[tabData.listSortDir.alpha] || null">
                <button type="button" class="-mx-1 flex h-7 items-center gap-1 rounded px-1 hover:bg-hover hover:text-fg-2" @click="cycleSort('alpha')" title="Sort by name">Name
                    <span x-show="tabData.listSortDir.alpha === 'asc'" class="text-accent-text"><x-icon name="arrow-up" :size="12" /></span><span x-show="tabData.listSortDir.alpha === 'desc'" x-cloak class="text-accent-text"><x-icon name="arrow-down" :size="12" /></span></button>
                {{-- Name: drag to resize (240–800px), double-click to fill the free space again --}}
                <span class="absolute inset-y-0 -right-[3px] z-10 w-1.5 cursor-col-resize hover:bg-accent/40" @pointerdown.stop="colResize($event, null)" @dblclick.stop="delete cfg.nameW" @click.stop @dragstart.prevent aria-hidden="true" title="Drag to resize, double-click to fit"></span>
            </div>
            <template x-for="c in tabData.listCols" :key="c.key">@include('shared.col-head', ['sortMap' => 'tabData.listSortDir'] + $parts)</template>
            <div class="relative flex h-full items-center justify-center border-l border-line" role="columnheader" @click.outside="menu === 'addField' && (menu = null)" @keydown.escape.stop="menu = null">
                <button type="button" x-show="canSave" class="btn btn-quiet btn-icon btn-sm" @click="toggleMenu('addField')" :aria-expanded="menu === 'addField'" aria-haspopup="menu" aria-label="Add a field" title="Add a field"><x-icon name="plus" :size="15" /></button>
                <template x-if="menu === 'addField'">
                    <div class="{{ $pop }} w-72 p-1">@include('shared.view-parts', ['part' => 'addField'] + $parts)</div>
                </template>
            </div>
        </div>

        {{-- "Add task" when the list is grouped by due date, project, assignee or nothing: the task goes to the first section. --}}
        <template x-if="adding === '_top'">
            <div class="flex h-9 items-center border-b border-line pl-14" role="row"><div role="cell" class="contents">
                <input data-add-input x-model="draft" @paste="pasteTasks($event)" @keydown.enter.prevent="addTask(true)" @keydown.escape.stop="adding = null; draft = ''" @blur="$el.offsetParent && !$el.closest('[inert]') && addTask()" :placeholder="(addMs ? 'Write a milestone name' : 'Write a task name') + '. It goes to ' + sections[0].name" aria-label="Task name" class="w-full border-0 bg-transparent p-0 text-[13px] focus:outline-none focus:ring-0">
            </div></div>
        </template>

        <template x-for="g in tabData.listGroups" :key="g.key">
            <section role="rowgroup"
                     @dragover.prevent="secDrag ? secAt($event, g.key, 'y') : (tabData.listGroupField && drag && (over = g.key))"
                     @dragleave.self="over = null; secOver?.id === g.key && (secOver = null)"
                     @drop.prevent="secDrag ? dropSection(g.key) : (drag && move(g.key))"
                     :class="[over === g.key && drag && 'bg-accent-soft/30', secDrag === g.key && 'opacity-50', secOver && secOver.id === g.key && secDrag !== g.key && (secOver.after ? 'shadow-[inset_0_-2px_0_var(--accent)]' : 'shadow-[inset_0_2px_0_var(--accent)]')]"
                     :aria-label="g.label">
                <div x-show="tabData.listGroupKey !== 'none'" :data-sec-head="g.key" class="group relative flex h-12 items-center border-b border-line pt-1" role="row"
                     :draggable="tabData.listBySection && canOrder && renaming !== g.key"
                     @dragstart.stop="secDragStart($event, g.key)" @dragend="secDrag = secOver = null">
                    <div role="cell" class="contents">
                    <x-popover panel-class="w-44 p-1" class="absolute -left-5" x-show="tabData.listBySection && canOrder">
                        <x-slot:trigger>
                            <button type="button" :data-sec-grip="g.key" class="grid h-6 w-4 cursor-grab place-items-center rounded text-fg-3 opacity-0 hover:bg-hover hover:text-fg focus-visible:opacity-100 group-hover:opacity-100 pointer-coarse:opacity-100 active:cursor-grabbing" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Reorder section ' + g.label" title="Drag to reorder section, or click for Move up / Move down"><x-icon name="grip-vertical" :size="14" /></button>
                        </x-slot:trigger>
                        <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover disabled:opacity-40" :disabled="!canShiftSection(g.key, -1)" @click="shiftSection(g.key, -1); close()"><x-icon name="arrow-up" :size="15" class="text-fg-3" />Move up</button>
                        <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover disabled:opacity-40" :disabled="!canShiftSection(g.key, 1)" @click="shiftSection(g.key, 1); close()"><x-icon name="arrow-down" :size="15" class="text-fg-3" />Move down</button>
                    </x-popover>
                    {{-- The arrow folds the group; a section's name is renamed in place by clicking it, like Asana --}}
                    <button type="button" class="grid size-6 place-items-center rounded hover:bg-hover" @click="toggle('collapsed', g.key)" :aria-expanded="!collapsed.includes(g.key)" :aria-label="'Toggle ' + g.label">
                        <x-icon name="chevron-down" :size="14" class="text-fg-3 transition-transform" x-bind:class="collapsed.includes(g.key) ? '-rotate-90' : ''" />
                    </button>
                    <span x-show="g.color && !tabData.listBySection" class="dot-route ml-1" :data-route="g.color"></span>
                    <template x-for="n in g.people || []" :key="n"><span class="ml-1 inline-flex"><x-avatar-js expr="n" :size="22" /></span></template>
                    <h2 x-show="renaming !== g.key" class="ml-1 rounded px-1 text-[16px] font-semibold" :class="tabData.listBySection && canOrder && 'cursor-text hover:bg-hover'" x-text="g.label" @click="tabData.listBySection && canOrder ? startRename(sections.find(s => s.id === g.key)) : toggle('collapsed', g.key)" :title="tabData.listBySection && canOrder ? 'Click to rename' : null"></h2>
                    <input data-rename-input x-show="renaming === g.key" x-cloak x-model="draft" @keydown.enter.prevent="rename()" @keydown.escape.stop="renaming = null; draft = ''" @blur="rename()" class="input ml-2 w-60" aria-label="Section name">
                    <span class="ml-2 text-[12px] text-fg-3 num" x-text="g.tasks.length"></span>
                    <div class="ml-1 flex items-center opacity-0 focus-within:opacity-100 group-hover:opacity-100 pointer-coarse:opacity-100">
                        <button type="button" x-show="tabData.listGroupField && canOrder" class="btn btn-quiet btn-icon btn-sm" @click="startAdd(g.key)" :aria-label="'Add task to ' + g.label" title="Add task"><x-icon name="plus" :size="15" /></button>
                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="hideGroup(g.key)" :aria-label="'Hide ' + g.label + ' in this view'" title="Hide in this view"><x-icon name="eye-off" :size="15" /></button>
                        <div class="relative">
                            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click.stop="toggleMenu('sec:' + g.key)" :aria-expanded="menu === 'sec:' + g.key" aria-haspopup="menu" aria-label="More section actions" title="More section actions"><x-icon name="ellipsis" :size="16" /></button>
                            <template x-if="menu === 'sec:' + g.key">
                            <ul role="menu" @click.outside="menu === 'sec:' + g.key && (menu = null)" class="{{ $popLeft }} min-w-52 p-1">
                                <template x-if="tabData.listBySection && canOrder">
                                    <div class="contents">
                                        <li><button type="button" role="menuitem" class="{{ $item }}" @click="startRename(sections.find(s => s.id === g.key))"><x-icon name="pencil" :size="15" class="text-fg-3" />Rename section</button></li>
                                        <li><button type="button" role="menuitem" class="{{ $item }}" @click="startSection(g.key)"><x-icon name="plus" :size="15" class="text-fg-3" />Add section below</button></li>
                                        <li><button type="button" role="menuitem" class="{{ $item }} disabled:opacity-40" :disabled="!canShiftSection(g.key, -1)" @click="shiftSection(g.key, -1)"><x-icon name="arrow-up" :size="15" class="text-fg-3" />Move up</button></li>
                                        <li><button type="button" role="menuitem" class="{{ $item }} disabled:opacity-40" :disabled="!canShiftSection(g.key, 1)" @click="shiftSection(g.key, 1)"><x-icon name="arrow-down" :size="15" class="text-fg-3" />Move down</button></li>
                                        <li class="my-1 border-t border-line"></li>
                                    </div>
                                </template>
                                <li><button type="button" role="menuitem" class="{{ $item }}" @click="hideGroup(g.key)"><x-icon name="eye-off" :size="15" class="text-fg-3" />Hide in this view</button></li>
                                <template x-if="tabData.listBySection && canOrder">
                                    <div class="contents">
                                        <li class="my-1 border-t border-line"></li>
                                        <li><button type="button" role="menuitem" class="{{ $item }} text-danger" @click="removeSection(sections.find(s => s.id === g.key))"><x-icon name="trash-2" :size="15" />Delete section</button></li>
                                    </div>
                                </template>
                            </ul>
                            </template>
                        </div>
                    </div>
                    </div>
                </div>

                <div x-show="!collapsed.includes(g.key) || tabData.listGroupKey === 'none'">
                    {{-- Subgroup (plan 7): a smaller heading inside the group; dropping a task here sets both fields --}}
                    <template x-for="sg in (g.subs || [null])" :key="sg ? sg.key : '_'">
                    <div @dragover.prevent="secDrag ? secAt($event, g.key, 'y') : (sg && subField && drag && (over = g.key))" @drop.prevent.stop="secDrag ? dropSection(g.key) : (drag && (sg ? move(g.key, sg.key) : move(g.key)))">
                    <div x-show="sg" class="flex h-9 items-center gap-1 border-b border-line pl-5" role="row"><div role="cell" class="contents">
                        <button type="button" class="grid size-5 place-items-center rounded hover:bg-hover" @click="toggle('collapsed', g.key + '/' + (sg && sg.key))" :aria-expanded="!collapsed.includes(g.key + '/' + (sg && sg.key))" :aria-label="'Toggle ' + (sg && sg.label)">
                            <x-icon name="chevron-down" :size="13" class="text-fg-3 transition-transform" x-bind:class="collapsed.includes(g.key + '/' + (sg && sg.key)) ? '-rotate-90' : ''" />
                        </button>
                        <span x-show="sg && sg.color" class="dot-route ml-1" :data-route="sg && sg.color"></span>
                        <h3 class="ml-1 text-[13px] font-semibold text-fg-2" x-text="sg && sg.label"></h3>
                        <span class="ml-1.5 text-[12px] text-fg-3 num" x-text="sg && sg.tasks.length"></span>
                    </div></div>
                    <template x-if="addAt && addAt.top === groupKeyOf(g, sg)">@include('shared.add-at-row', ['pad' => 'pl-14'])</template>
                    <template x-for="t in (sg ? (collapsed.includes(g.key + '/' + sg.key) ? [] : sg.tasks) : g.tasks)" :key="t.id">
                        <div>
                            <template x-if="addAt && addAt.t && addAt.t.id === t.id && addAt.above">@include('shared.add-at-row', ['pad' => 'pl-14'])</template>
                            {{-- Drag a row onto another one: above or below it (the accent line), in this or another group (BR04.02) --}}
                            <div data-task-item class="task-row group/row row-hover grid h-9 cursor-pointer items-center border-b border-line text-[12px]" :style="tabData.listGrid" role="row" :data-row="t.id" :aria-current="(panel ?? pick) === t.id && 'true'" :draggable="canOrder && editing !== t.id" @dragstart="drag = t.id" @dragend="drag = over = rowOver = null"
                                 @dragover.prevent="secDrag ? secAt($event, g.key, 'y') : (drag && rowAt($event, t, true))" @drop.prevent.stop="secDrag ? dropSection(g.key) : (drag && dropRow(t, g, sg))"
                                 :class="[drag === t.id && 'opacity-50', (panel ?? pick) === t.id && 'row-cursor', sel.includes(t.id) && '!bg-accent-soft', rowOver && rowOver.id === t.id && drag !== t.id && (rowOver.nest ? 'shadow-[inset_0_0_0_2px_var(--accent)]' : rowOver.after ? 'shadow-[inset_0_-2px_0_var(--accent)]' : 'shadow-[inset_0_2px_0_var(--accent)]')]" @mousedown="($event.shiftKey || $event.ctrlKey || $event.metaKey) && $event.preventDefault()" @click.capture="modClick($event, t)" @click="listClick($event, t)" data-longpress @contextmenu="taskMenuAt($event, t)">
                                {{-- Name: the arrow opens the subtasks, the circle completes the task, the text renames it, the icon (or the empty space) opens the details --}}
                                <div class="-ml-4 flex min-w-0 items-center gap-1.5 pr-2" role="cell">
                                    {{-- Đợt 25, Settings › Display › Show row numbers --}}
                                    <span x-show="$store.prefs?.rowNumbers" x-cloak class="w-6 shrink-0 text-right text-[11px] text-fg-3 num" x-text="$store.prefs?.rowNumbers ? rowNo[t.id] : ''"></span>
                                    <x-popover panel-class="w-44 p-1" class="w-4 shrink-0" x-show="canOrder">
                                        <x-slot:trigger>
                                            <button type="button" data-grip x-bind:data-grip="t.id" class="grid h-6 w-4 cursor-grab place-items-center rounded text-fg-3 opacity-0 hover:bg-hover hover:text-fg focus-visible:opacity-100 group-hover/row:opacity-100 active:cursor-grabbing" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Reorder ' + t.title" title="Drag to reorder, or click for Move up / Move down"><x-icon name="grip-vertical" :size="14" /></button>
                                        </x-slot:trigger>
                                        <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover" @click="moveBy(t, sg || g, -1); close()"><x-icon name="arrow-up" :size="15" class="text-fg-3" />Move up</button>
                                        <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover" @click="moveBy(t, sg || g, 1); close()"><x-icon name="arrow-down" :size="15" class="text-fg-3" />Move down</button>
                                    </x-popover>
                                    <span x-show="!canOrder" class="w-4 shrink-0"></span>
                                    <span class="grid w-5 shrink-0 place-items-center">
                                        <button type="button" x-show="t.subtasks.length" class="grid size-5 place-items-center rounded text-fg-3 hover:bg-hover hover:text-fg" @click="toggle('subFlip', t.id)" :aria-expanded="subsOpen(t)" :aria-label="(subsOpen(t) ? 'Hide' : 'Show') + ' subtasks'">
                                            <x-icon name="chevron-right" :size="14" class="transition-transform" x-bind:class="subsOpen(t) && 'rotate-90'" />
                                        </button>
                                    </span>
                                    <x-task-check :size="17" />
                                    <span x-show="editing !== t.id" data-edit class="ml-1 cursor-text truncate rounded px-0.5 text-[13px] hover:bg-hover" :class="t.status === 'done' ? 'text-fg-3 line-through' : 'text-fg'" x-text="t.title" @click="$event.ctrlKey || $event.metaKey || $event.shiftKey || startEdit(t)" title="Click to rename"></span>
                                    {{-- A subtask in My tasks (round 5, like Asana): its parent in grey; it opens the subtask itself --}}
                                    <button type="button" x-show="t.parent && editing !== t.id" x-cloak class="ml-1.5 flex min-w-0 shrink items-center gap-0.5 rounded bg-raised px-1.5 text-[12px] text-fg-3 hover:text-fg-2" @click="panel = t.id" :title="t.parent && 'Subtask of ' + t.parent.title"><x-icon name="chevron-left" :size="12" class="shrink-0" /><span class="truncate" x-text="t.parent?.title"></span></button>
                                    <input x-show="editing === t.id" x-cloak data-title-input data-edit x-model="draft" @keydown.enter.prevent="$event.isComposing || $event.keyCode === 229 || newRow(t, $event.shiftKey, false)" @keydown.escape.stop="editing = null; draft = ''" @blur="commitEdit(t)"
                                           class="ml-1 min-w-0 flex-1 rounded border border-accent bg-bg px-1.5 py-0.5 text-[13px] focus:outline-none" aria-label="Task title">
                                    <button type="button" x-show="t.subtasks.length" class="flex shrink-0 items-center gap-1 rounded px-1 text-[12px] text-fg-3 num hover:bg-hover hover:text-fg-2" @click="toggle('subFlip', t.id)" :title="subCount(t) + ' subtasks done'"><span x-text="subCount(t)"></span><x-icon name="list-checks" :size="13" /></button>
                                    <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto shrink-0 opacity-0 focus-visible:opacity-100 group-hover/row:opacity-100 pointer-coarse:opacity-100" @click="panel = t.id" aria-label="Open details" title="Open details"><x-icon name="panel-right" :size="15" /></button>
                                </div>

                                {{-- One cell per visible column, in the view's order --}}
                                @include('shared.list-cells')
                                <span class="h-full border-l border-line" aria-hidden="true"></span>
                            </div>

                            {{-- Subtasks (plan 2.3): indented rows under the task, then "Add subtask". They follow the parent and have no section. --}}
                            <template x-if="t.subtasks.length && subsOpen(t)">
                                <div role="rowgroup" :aria-label="'Subtasks of ' + t.title">
                                    <template x-for="s in subsShown(t)" :key="s.id">
                                        <div>
                                            {{-- 2026-11-22 (Asana): a subtask is a full row: its own item in the store (t below shadows the parent), every
                                                 column the List shows, selected by Ctrl/Shift+click, opened by a click on the row, renamed by a click
                                                 on its name. Dropped on another subtask of its parent it moves above or below it (Move up / Move
                                                 down in the grip menu too); onto another task it becomes that task's subtask, or out of any. --}}
                                            <template x-if="Alpine.store('tasks').get(s.id)">
                                                <div data-task-item class="task-row group/row row-hover grid h-9 cursor-pointer items-center border-b border-line text-[12px]" :style="tabData.listGrid" role="row"
                                                     x-data="{ get t() { return Alpine.store('tasks').get(s.id) }, get cur() { return (panel ?? pick) === s.id && !(mode === 'my' && this.t.assignee === $store.tasks.me) } }" :data-row="t.id" :aria-current="cur && 'true'"
                                                     :draggable="canOrder && editing !== 's' + t.id" @dragstart="drag = t.id; subDrag = true" @dragend="drag = over = rowOver = null; subDrag = false"
                                                     @dragover.prevent="secDrag ? secAt($event, g.key, 'y') : (drag && rowAt($event, t))" @drop.prevent.stop="secDrag ? dropSection(g.key) : (drag && dropSub(t))"
                                                     :class="[drag === t.id && 'opacity-50', cur && 'row-cursor', sel.includes(t.id) && '!bg-accent-soft', rowOver && rowOver.id === t.id && drag !== t.id && (rowOver.after ? 'shadow-[inset_0_-2px_0_var(--accent)]' : 'shadow-[inset_0_2px_0_var(--accent)]')]" @mousedown="($event.shiftKey || $event.ctrlKey || $event.metaKey) && $event.preventDefault()" @click.capture="modClick($event, t)" @click="listClick($event, t)" data-longpress @contextmenu="taskMenuAt($event, t)">
                                                    <div class="flex min-w-0 items-center gap-1.5 pl-[26px] pr-2" role="cell">
                                                        <x-popover panel-class="w-44 p-1" class="w-4 shrink-0" x-show="canOrder">
                                                            <x-slot:trigger>
                                                                <button type="button" data-grip x-bind:data-grip="t.id" class="grid h-6 w-4 cursor-grab place-items-center rounded text-fg-3 opacity-0 hover:bg-hover hover:text-fg focus-visible:opacity-100 group-hover/row:opacity-100 active:cursor-grabbing" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Reorder ' + t.title" title="Drag to reorder, or click for Move up / Move down"><x-icon name="grip-vertical" :size="14" /></button>
                                                            </x-slot:trigger>
                                                            <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover" @click="moveSub(t, -1); close()"><x-icon name="arrow-up" :size="15" class="text-fg-3" />Move up</button>
                                                            <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover" @click="moveSub(t, 1); close()"><x-icon name="arrow-down" :size="15" class="text-fg-3" />Move down</button>
                                                        </x-popover>
                                                        <span x-show="!canOrder" class="w-4 shrink-0"></span>
                                                        <x-task-check :size="15" />
                                                        <span x-show="editing !== 's' + t.id" data-edit class="ml-1 cursor-text truncate rounded px-0.5 text-[13px] hover:bg-hover" :class="t.status === 'done' ? 'text-fg-3 line-through' : 'text-fg'" x-text="t.title" @click="$event.ctrlKey || $event.metaKey || $event.shiftKey || startEdit(t, true)" title="Click to rename"></span>
                                                        <input data-title-input x-show="editing === 's' + t.id" x-cloak data-edit x-model="draft" class="ml-1 min-w-0 flex-1 rounded border border-accent bg-bg px-1.5 py-0.5 text-[13px] focus:outline-none"
                                                               @keydown.enter.prevent="$event.isComposing || $event.keyCode === 229 || newRow(t, $event.shiftKey, true)" @keydown.escape.stop="editing = null; draft = ''" @blur="commitEdit(t)" aria-label="Subtask title">
                                                        <button type="button" x-show="editing !== 's' + t.id" class="btn btn-quiet btn-icon btn-sm ml-auto shrink-0 opacity-0 focus-visible:opacity-100 group-hover/row:opacity-100 pointer-coarse:opacity-100" @click="panel = t.id" :aria-label="'Open subtask ' + t.title" title="Open subtask details"><x-icon name="panel-right" :size="15" /></button>
                                                    </div>
                                                    @include('shared.list-cells')
                                                    <span class="h-full border-l border-line" aria-hidden="true"></span>
                                                </div>
                                            </template>
                                            {{-- Not saved yet (no item in the store): its name and due date until the save brings the item --}}
                                            <template x-if="!Alpine.store('tasks').get(s.id)">
                                                <div class="task-row grid h-9 items-center border-b border-line text-[12px]" :style="tabData.listGrid" role="row">
                                                    <div class="flex min-w-0 items-center gap-2 pl-12 pr-2 text-fg-2" role="cell">
                                                        <span class="shrink-0 text-fg-3"><x-icon name="circle" :size="15" /></span>
                                                        <span class="truncate" x-text="s.title"></span>
                                                        <span x-show="s.due" class="ml-auto shrink-0 text-[12px] text-fg-3 num" x-text="$store.tasks.fmtDue(s.due)"></span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                    <div x-show="subsHidden(t)" class="flex h-9 items-center border-b border-line pl-[73px]" role="row">@include('shared.more-subs', ['t' => 't'])</div>
                                    <form x-show="canOrder" class="flex h-9 items-center border-b border-line pl-[73px]" role="row" @submit.prevent="$store.tasks.addSubtask(t, $el.elements.sub.value); $el.elements.sub.value = ''"><div role="cell" class="contents">
                                        <input name="sub" placeholder="Add subtask" aria-label="Add a subtask" autocomplete="off" class="w-full border-0 bg-transparent p-0 text-[13px] focus:outline-none focus:ring-0">
                                    </div></form>
                                </div>
                            </template>
                            <template x-if="addAt && addAt.t && addAt.t.id === t.id && !addAt.above">@include('shared.add-at-row', ['pad' => 'pl-14'])</template>
                        </div>
                    </template>
                    </div>
                    </template>

                    {{-- Hàng Add task kiêm dòng tổng của nhóm (như Asana): Estimated, Actual, field số có "SUM 1h 20m", bấm chọn cách tính --}}
                    <div role="row" class="grid items-center" :style="tabData.listGrid">
                        <div role="cell" class="min-w-0">
                            <button type="button" x-show="canOrder && adding !== g.key" class="flex h-9 w-full items-center pl-14 text-left text-fg-3 hover:text-fg-2" @click="startAdd(g.key)">Add task</button>
                            <div x-show="adding === g.key" x-cloak class="flex h-9 items-center pl-14">
                                <input data-add-input x-model="draft" @paste="pasteTasks($event)" @keydown.enter.prevent="addTask(true)" @keydown.escape.stop="adding = null; draft = ''" @blur="$el.offsetParent && !$el.closest('[inert]') && addTask()" :placeholder="addMs ? 'Write a milestone name' : 'Write a task name'" aria-label="Task name" class="w-full border-0 bg-transparent p-0 text-[13px] focus:outline-none focus:ring-0">
                            </div>
                        </div>
                        <template x-for="c in tabData.listCols" :key="c.key">
                            <div role="cell" class="flex h-9 min-w-0 items-center px-1">
                                <template x-if="totalable(c)">
                                    <x-popover class="w-full min-w-0" panel-class="w-56 p-1" align="right">
                                        <x-slot:trigger>
                                            <button type="button" class="group/tot flex h-8 w-full min-w-0 items-center justify-end gap-2 rounded px-1.5 text-[13px] num hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="menu">
                                                <span class="sr-only" x-text="c.label + ' total:'"></span>
                                                <span class="text-[11px] font-semibold tracking-wide uppercase text-fg-3" :class="!total(g, c) && 'opacity-0 group-hover/tot:opacity-100 group-focus-visible/tot:opacity-100'" x-text="{ none: 'None', avg: 'Avg' }[totalKind(c)] || totalKind(c)"></span>
                                                <span class="truncate font-semibold" x-text="total(g, c)"></span>
                                            </button>
                                        </x-slot:trigger>
                                        <ul role="menu" :aria-label="c.label + ' total'">
                                            <template x-for="[k, label] in Object.entries(aggregates)" :key="k">
                                                <li><button type="button" role="menuitemradio" :aria-checked="totalKind(c) === k" class="{{ $item }}" @click="setTotal(c, k); close()"><span x-text="label"></span><span class="ml-auto text-accent" x-show="totalKind(c) === k"><x-icon name="check" :size="14" /></span></button></li>
                                            </template>
                                            <template x-if="!c.field">
                                                <li class="mt-1 border-t border-line pt-1"><button type="button" role="menuitem" class="{{ $item }}" @click="cfg.subTotals = cfg.subTotals === false; close()" x-text="cfg.subTotals === false ? 'Show subtask totals' : 'Hide subtask totals'"></button></li>
                                            </template>
                                        </ul>
                                    </x-popover>
                                </template>
                            </div>
                        </template>
                        <span role="cell"></span>
                    </div>
                    <div role="row"><div role="cell">
                            <div x-show="tabData.listBySection && newSection && newSection.after === g.key" x-cloak class="pt-3">
                                <input data-section-input x-model="draft" @keydown.enter.prevent="addSection()" @keydown.escape.stop="newSection = null; draft = ''" @blur="addSection()" placeholder="Section name, press Enter" aria-label="New section name" class="input ml-6 w-72">
                            </div>
                    </div></div>
                </div>
            </section>
        </template>
        </div>

        <button type="button" x-show="tabData.listBySection && canOrder" class="mt-3 flex h-10 items-center gap-2 text-[16px] font-semibold text-fg-3 hover:text-fg-2" @click="startSection(sections[sections.length - 1].id)"><x-icon name="plus" :size="16" />Add section</button>
        {{-- P1 (2026-11-19): việc đã xong nạp theo trang --}}
        <template x-if="tabData.listMoreDone"><button type="button" class="btn btn-sm mt-4" :disabled="st.doneLoading" @click="window.taskSync.loadDone(scope)"><x-icon name="circle-check" :size="15" /><span x-text="st.doneLoading ? 'Loading…' : 'Load more completed tasks'"></span></button></template>
        <x-empty x-show="tabData.listGroups.length === 0 && tabData.listHidden > 0" x-cloak icon="eye-off" title="All groups are hidden in this view" text="Restore hidden sections or groups to see them again."><x-btn size="sm" @click="showAllGroups()">Show all hidden</x-btn></x-empty>
        <x-empty x-show="tabData.listTotal === 0 && tabData.listFiltered && !(tabData.listGroups.length === 0 && tabData.listHidden > 0)" x-cloak icon="filter" title="No tasks match these filters" text="Clear the filters to see all the tasks."><x-btn size="sm" @click="clearFilters()">Clear filters</x-btn></x-empty>
    </div>
</div>
</template>

{{-- BOARD: one column per section, or per option of the single-select field it is grouped by --}}
<template x-if="seen.board">
<div x-ref="boardScroll" :class="type !== 'board' && 'tab-inactive'" :inert="type !== 'board'" class="min-h-0 flex-1 overflow-auto p-6">
    <div x-show="!tabData.boardLanes.length" class="flex h-full min-w-max items-start gap-4">
        <template x-for="g in tabData.boardGroups" :key="g.key">
            <section class="flex max-h-full w-[300px] shrink-0 flex-col rounded-lg"
                     :class="[over === g.key && drag && 'bg-accent-soft/30', secDrag === g.key && 'opacity-50', secOver && secOver.id === g.key && secDrag !== g.key && (secOver.after ? 'shadow-[inset_-2px_0_0_var(--accent)]' : 'shadow-[inset_2px_0_0_var(--accent)]')]"
                     @dragover.prevent="secDrag ? secAt($event, g.key, 'x') : (drag && (over = g.key))"
                     @dragleave.self="over = null; secOver?.id === g.key && (secOver = null)"
                     @drop.prevent="secDrag ? dropSection(g.key) : (drag && move(g.key))" :aria-label="g.label">
                @include('shared.board-head')
                <div class="mt-2 flex min-h-12 flex-col gap-2 overflow-y-auto">
                    <template x-for="t in g.tasks" :key="t.id">
                        @include('shared.board-card', ['cell' => 'null'])
                    </template>
                    <div>
                        <button type="button" x-show="canOrder && adding !== g.key" class="flex h-9 w-full items-center gap-2 rounded-md px-2 text-left text-fg-3 hover:bg-hover hover:text-fg-2" @click="startAdd(g.key)"><x-icon name="plus" :size="14" />Add task</button>
                        <div x-show="adding === g.key" x-cloak class="rounded-lg border border-accent bg-panel px-3 py-2">
                            <input data-add-input x-model="draft" @paste="pasteTasks($event)" @keydown.enter.prevent="addTask(true)" @keydown.escape.stop="adding = null; draft = ''" @blur="$el.offsetParent && !$el.closest('[inert]') && addTask()" :placeholder="addMs ? 'Write a milestone name' : 'Write a task name'" aria-label="Task name" class="w-full border-0 bg-transparent p-0 text-[13px] focus:outline-none focus:ring-0">
                        </div>
                    </div>
                </div>
            </section>
        </template>

        <div x-show="tabData.boardBySection && canOrder" class="w-[300px] shrink-0">
            <button type="button" x-show="!newSection" class="flex h-10 items-center gap-2 px-2 text-[14px] font-semibold text-fg-3 hover:text-fg-2" @click="startSection(sections[sections.length - 1].id)"><x-icon name="plus" :size="15" />Add section</button>
            <div x-show="newSection" x-cloak>
                <input data-section-input x-model="draft" @keydown.enter.prevent="addSection()" @keydown.escape.stop="newSection = null; draft = ''" @blur="addSection()" placeholder="Section name, press Enter" aria-label="New section name" class="input">
            </div>
        </div>
    </div>
    {{-- With a subgroup (2026-11-05): the columns stay the groups, each subgroup is a swimlane across them that folds away.
         Dropping a card in a cell (even an empty one) sets both fields, like the List. --}}
    <template x-if="tabData.boardLanes.length">
    <div class="min-w-max">
        <div class="sticky -top-6 z-20 -mt-6 flex gap-4 bg-bg pt-6 pb-2">
            <template x-for="g in tabData.boardGroups" :key="g.key">
                <div class="w-[300px] shrink-0 rounded-md"
                     :class="[secDrag === g.key && 'opacity-50', secOver && secOver.id === g.key && secDrag !== g.key && (secOver.after ? 'shadow-[inset_-2px_0_0_var(--accent)]' : 'shadow-[inset_2px_0_0_var(--accent)]')]"
                     @dragover.prevent="secDrag && secAt($event, g.key, 'x')"
                     @dragleave.self="secOver?.id === g.key && (secOver = null)"
                     @drop.prevent="secDrag && dropSection(g.key)">@include('shared.board-head')</div>
            </template>
        </div>
        <template x-for="lane in tabData.boardLanes" :key="lane.key">
            <section class="border-t border-line" :aria-label="lane.label">
                <div class="sticky left-0 flex h-10 w-max items-center gap-1">
                    <button type="button" class="grid size-6 place-items-center rounded hover:bg-hover" @click="toggle('collapsed', 'lane:' + lane.key)" :aria-expanded="!collapsed.includes('lane:' + lane.key)" :aria-label="'Toggle ' + lane.label">
                        <x-icon name="chevron-down" :size="14" class="text-fg-3 transition-transform" x-bind:class="collapsed.includes('lane:' + lane.key) && '-rotate-90'" />
                    </button>
                    <span x-show="lane.color" class="dot-route ml-1" :data-route="lane.color"></span>
                    <h3 class="ml-1 text-[14px] font-semibold text-fg-2" x-text="lane.label"></h3>
                    <span class="ml-1.5 text-[12px] text-fg-3 num" x-text="lane.tasks.length"></span>
                </div>
                <div x-show="!collapsed.includes('lane:' + lane.key)" class="flex items-start gap-4 pb-4">
                    <template x-for="g in tabData.boardGroups" :key="g.key">
                        <div class="group/cell flex min-h-16 w-[300px] shrink-0 flex-col gap-2 rounded-lg" :class="over === g.key + '|' + lane.key && drag ? 'bg-accent-soft/30' : ''" :aria-label="g.label + ', ' + lane.label"
                             @dragover.prevent="over = g.key + '|' + lane.key" @drop.prevent="move(g.key, lane.key)">
                            <template x-for="t in cellOf(g, lane).tasks" :key="t.id">
                                @include('shared.board-card', ['cell' => 'cellOf(g, lane)'])
                            </template>
                            <button type="button" x-show="canOrder && adding !== g.key + '|' + lane.key" class="flex h-9 w-full items-center gap-2 rounded-md px-2 text-left text-fg-3 hover:bg-hover hover:text-fg-2"
                                    :class="cellOf(g, lane).tasks.length && 'opacity-0 focus-visible:opacity-100 group-hover/cell:opacity-100'" @click="startAdd(g.key + '|' + lane.key)"><x-icon name="plus" :size="14" />Add task</button>
                            <div x-show="adding === g.key + '|' + lane.key" x-cloak class="rounded-lg border border-accent bg-panel px-3 py-2">
                                <input data-add-input x-model="draft" @paste="pasteTasks($event)" @keydown.enter.prevent="addTask(true)" @keydown.escape.stop="adding = null; draft = ''" @blur="$el.offsetParent && !$el.closest('[inert]') && addTask()" placeholder="Write a task name" aria-label="Task name" class="w-full border-0 bg-transparent p-0 text-[13px] focus:outline-none focus:ring-0">
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </template>
    </div>
    </template>
    <template x-if="tabData.boardMoreDone"><button type="button" class="btn btn-sm mt-4" :disabled="st.doneLoading" @click="window.taskSync.loadDone(scope)"><x-icon name="circle-check" :size="15" /><span x-text="st.doneLoading ? 'Loading…' : 'Load more completed tasks'"></span></button></template>
    <x-empty x-show="tabData.boardGroups.length === 0 && tabData.boardHidden > 0" x-cloak icon="eye-off" title="All groups are hidden in this view" text="Restore hidden sections or groups to see them again."><x-btn size="sm" @click="showAllGroups()">Show all hidden</x-btn></x-empty>
    <x-empty x-show="tabData.boardTotal === 0 && tabData.boardFiltered && !(tabData.boardGroups.length === 0 && tabData.boardHidden > 0)" x-cloak icon="filter" title="No tasks match these filters" text="Clear the filters to see all the tasks."><x-btn size="sm" @click="clearFilters()">Clear filters</x-btn></x-empty>
</div>
</template>

{{-- CALENDAR (plan 2.4) with the "No date" tray on the right --}}
<template x-if="seen.calendar">
<div :class="type !== 'calendar' && 'tab-inactive'" :inert="type !== 'calendar'" class="flex min-h-0 flex-1">
    <div x-ref="cal" @scroll.passive="type === 'calendar' && calScrolled()" class="flex min-h-0 min-w-0 flex-1 flex-col overflow-auto [overflow-anchor:none]">
        <div class="sticky top-0 z-10 grid shrink-0 border-b border-line bg-bg" :style="tabData.calCols">
            <template x-for="d in tabData.calDays.slice(0, 7)" :key="d.wd">
                <div class="border-r border-line px-3 py-2 last:border-r-0">
                    <p class="text-[12px] text-fg-3" x-text="d.wd"></p>
                    <p x-show="tabData.calZoom === 'week'" class="mt-1 inline-grid h-8 min-w-8 place-items-center rounded-md px-1 text-[20px] num" :class="d.today ? 'bg-accent font-semibold text-on-accent' : 'text-fg'" x-text="d.day"></p>
                </div>
            </template>
        </div>
        <div class="flex flex-1 flex-col" role="group" :aria-label="tabData.calTitle">
            <template x-for="w in tabData.calWeeks" :key="w.days[0].iso">
                {{-- flex-[1_0_auto]: a week with more lanes grows instead of being squeezed to an equal share (tasks spilled into the next week) --}}
                <div class="grid flex-[1_0_auto] border-b border-line" role="group" :data-week="w.days[0].iso" :aria-label="'Week of ' + $store.tasks.fmtDue(w.days[0].iso)"
                     :style="calRows(w)"
                     @dragover.prevent="over = dayAt($event)" @drop.prevent="dropDay(dayAt($event))">
                    {{-- The days: lines, drop targets, the day number (month) and "Add task" --}}
                    <template x-for="(d, i) in w.days" :key="d.iso">
                        <div :data-day="d.iso" class="group/cell flex min-w-0 flex-col" :aria-label="d.wd + ' ' + $store.tasks.fmtDue(d.iso)" :style="'grid-column: ' + (i + 1) + '; grid-row: 1 / -1'"
                             :class="[i < 6 && 'border-r border-line', over === d.iso && drag ? 'bg-accent-soft/30' : '', d.out && 'bg-panel/40']">
                            <span x-show="tabData.calZoom === 'month'" class="m-1.5 inline-grid h-6 min-w-6 place-items-center self-start rounded-md px-1 text-[12px] num" :class="d.today ? 'bg-accent font-semibold text-on-accent' : d.out ? 'text-fg-3' : 'text-fg-2'" x-text="d.first ? d.first + ' 1' : d.day"></span>
                            <div class="mt-auto p-1.5">
                                <button type="button" x-show="canOrder && adding !== 'd:' + d.iso" class="flex h-7 w-full items-center justify-center gap-1 rounded-md text-[12px] text-fg-3 opacity-0 hover:bg-hover hover:text-fg-2 focus-visible:opacity-100 group-hover/cell:opacity-100" @click="startAdd('d:' + d.iso)"><x-icon name="plus" :size="13" />Add task</button>
                                <input x-show="adding === 'd:' + d.iso" x-cloak data-add-input x-model="draft" @keydown.enter.prevent="addOnDay(d.iso)" @keydown.escape.stop="adding = null; draft = ''" @blur="addOnDay(d.iso)" :placeholder="addMs ? 'Milestone name' : 'Task name'" :aria-label="'New task due ' + $store.tasks.fmtDue(d.iso)" class="input h-7 text-[12px]">
                            </div>
                        </div>
                    </template>
                    {{-- The tasks, one lane each; where they go on into the week before or after: a point in the week view, cut flat in the month (as Asana) --}}
                    <template x-for="it in w.items" :key="it.t.id">
                        <div data-task-item class="mx-1 my-0.5 flex min-w-0 items-center gap-1.5 rounded-md border bg-panel px-1.5 py-1 text-[12px]" :draggable="canOrder"
                             @dragstart="drag = it.t.id; grab = dayAt($event)" @dragend="drag = over = grab = null" data-longpress @contextmenu="taskMenuAt($event, it.t)"
                             :style="'grid-column: ' + (it.col + 1) + ' / span ' + it.span + '; grid-row: ' + (it.lane + 2)"
                             :data-route="calColor(it.t)"
                             :class="[canOrder && 'cursor-grab active:cursor-grabbing', calColor(it.t) && 'cal-filled', $store.tasks.isOverdue(it.t) ? 'border-danger/50' : 'border-line hover:border-line-strong', drag === it.t.id && 'opacity-50', it.cutL && 'ml-0', it.cutR && 'mr-0', tabData.calZoom === 'week' ? [it.cutL && 'cal-point cal-point-l', it.cutR && 'cal-point cal-point-r'] : [it.cutL && 'rounded-l-none border-l-0', it.cutR && 'rounded-r-none border-r-0']].flat()">
                            <x-task-check task="it.t" :size="14" />
                            <button type="button" class="min-w-0 flex-1 truncate text-left font-medium" :class="[it.t.status === 'done' && 'text-fg-3 line-through', $store.tasks.isOverdue(it.t) && 'text-danger']" @click="panel = it.t.id" :title="it.t.title + ', ' + $store.tasks.fmtSpan(it.t)" x-text="it.t.title"></button>
                            <button type="button" x-show="it.t.parent" :class="!calColor(it.t) && 'bg-raised'" class="flex min-w-0 max-w-[45%] items-center gap-0.5 rounded px-1 text-[11px] text-fg-3 hover:text-fg-2" @click="panel = it.t.id" :title="it.t.parent && 'Subtask of ' + it.t.parent.title"><x-icon name="chevron-left" :size="11" class="shrink-0" /><span class="truncate" x-text="it.t.parent?.title"></span></button>
                            <span x-show="it.t.due.length > 10 && !it.cutR" class="shrink-0 text-[11px] text-fg-3 num" x-text="it.t.due.slice(11)"></span>
                            <span x-show="mode === 'my'" class="dot-route shrink-0" :data-route="$store.tasks.route(it.t.project)" :title="$store.tasks.pname(it.t.project)"></span>
                            <x-avatar-js expr="it.t.assignee" :size="18" x-show="mode === 'project' && it.t.assignee" />
                        </div>
                    </template>
                    {{-- Month: "N more" under a day with folded tasks opens the whole week; "Show less" folds it back --}}
                    {{-- x-if, not x-show: the string :style would wipe x-show's display:none --}}
                    <template x-for="(n, c) in w.more" :key="c">
                        <template x-if="n">
                            <button type="button" class="mx-1 my-0.5 self-start rounded px-1.5 py-0.5 text-left text-[12px] text-fg-2 hover:bg-hover hover:text-fg"
                                    :style="'grid-column: ' + (c + 1) + '; grid-row: ' + (w.lanes + 2)" :aria-expanded="w.open"
                                    @click="calToggle(w)" x-text="w.open ? 'Show less' : n + ' more'"></button>
                        </template>
                    </template>
                </div>
            </template>
        </div>
    </div>

    {{-- No date: tasks without a due date (with the view's filters). Drag one onto a day. --}}
    <template x-if="tray && type === 'calendar'">
    <aside id="cal-tray" class="flex w-72 shrink-0 flex-col border-l border-line" aria-label="Tasks with no date">
        <div class="flex h-11 shrink-0 items-center gap-2 border-b border-line px-4">
            <h2 class="text-[14px] font-semibold">No date</h2><span class="badge num" x-text="noDate.length"></span>
            <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="tray = false" aria-label="Close No date"><x-icon name="x" :size="15" /></button>
        </div>
        <p x-show="canOrder" class="px-4 pt-3 text-[12px] text-fg-3">Drag a task onto a day to give it a due date.</p>
        <ul class="flex min-h-0 flex-1 flex-col gap-1.5 overflow-y-auto p-3">
            <template x-for="t in noDate" :key="t.id">
                <li data-task-item class="flex items-center gap-2 rounded-md border border-line bg-panel px-2 py-1.5 text-[13px]" :draggable="canOrder" @dragstart="drag = t.id" @dragend="drag = over = grab = null" data-longpress @contextmenu="taskMenuAt($event, t)" :class="[canOrder && 'cursor-grab active:cursor-grabbing', drag === t.id && 'opacity-50']">
                    <x-icon name="grip-vertical" :size="14" class="shrink-0 text-fg-3" x-show="canOrder" />
                    <x-task-check :size="14" />
                    <button type="button" class="min-w-0 flex-1 truncate text-left" @click="panel = t.id" x-text="t.title"></button>
                    <span x-show="mode === 'my'" class="dot-route shrink-0" :data-route="$store.tasks.route(t.project)" :title="$store.tasks.pname(t.project)"></span>
                    <x-avatar-js expr="t.assignee" :size="18" x-show="mode === 'project' && t.assignee" />
                </li>
            </template>
            <li x-show="!noDate.length" class="text-[13px] text-fg-3">Every task has a due date.</li>
        </ul>
    </aside>
    </template>
</div>
</template>

{{-- GANTT (type timeline, plan 2.5) --}}
@if ($project ?? false)
    <template x-if="seen.timeline">
        @include('shared.timeline')
    </template>
@endif

{{-- DOCUMENTS (plan 2.7): the files and links of this place, of its tasks and pages, and the pages themselves (like Asana's
     Files). Cards or rows; the rows have the view's columns (Show/hide columns) and a cell per field, as in List. Filter by
     kind, source or a field; group by file type, file source or a field. A file dropped anywhere here is added to this place. --}}
@php
    // Where an item is attached: this place, a task (opens its details) or a page (opens it). `x` is the item.
    $from = <<<'HTML'
        <span x-show="x.src === 'space'" class="truncate" x-text="sources[0].name"></span>
        <span x-show="x.src === 'project'" class="truncate">Project files</span>
        <span x-show="x.page && !x.via" class="truncate" x-text="'Page by ' + x.by"></span>
        <button type="button" x-show="x.via" class="min-w-0 truncate text-left hover:text-fg-2 hover:underline" @click="panel = x.via.id" x-text="x.via && 'Task: ' + x.via.title"></button>
        <button type="button" x-show="x.of" class="min-w-0 truncate text-left hover:text-fg-2 hover:underline" @click="openFrom(x)"
                x-text="x.of && (x.src === 'task' ? 'Task: ' + x.of.title : 'In page: ' + (x.of.title || 'Untitled page'))"></button>
        HTML;
@endphp
<input type="file" multiple class="hidden" x-ref="upload" tabindex="-1" aria-hidden="true" @change="uploadHere([...$event.target.files]); $event.target.value = ''">
<template x-if="seen.documents">
<div x-ref="docScroll" :class="(type !== 'documents' || page) && 'tab-inactive'" :inert="type !== 'documents' || !!page" class="min-h-0 flex-1 overflow-auto px-6 pb-24" @dragover.prevent @drop.prevent="canOrder && uploadHere([...$event.dataTransfer.files])">

    {{-- Rows: the column heads once, then the groups. :style is an object: a string would wipe x-show's display: none --}}
    {{-- -mx-6 px-6: lưới của tiêu đề phải rộng bằng lưới của các dòng, nên độ rộng tối thiểu cộng thêm hai lề (3rem) --}}
    <div x-show="tabData.docLayout === 'list'" class="sticky top-0 z-10 -mx-6 bg-bg px-6" :style="{ minWidth: 'calc(' + (tabData.docMinW.minWidth || '0px') + ' + 3rem)' }">
        <div class="grid h-9 items-center border-b border-line text-[12px] text-fg-3" :style="tabData.docGrid" role="row">
            <div class="pl-1.5" role="columnheader">File name</div>
            <template x-for="c in tabData.docCols" :key="c.key">@include('shared.col-head', ['sortMap' => 'tabData.docSortDir'] + $parts)</template>
        </div>
    </div>

    <template x-for="g in tabData.docGroups" :key="g.key">
        <section :class="[tabData.docLayout === 'grid' && 'pt-5', docOver === 'g:' + g.key && docDrag !== null && 'bg-accent-soft/30 rounded-lg']" :aria-label="g.label || 'Documents'" :style="tabData.docLayout === 'list' ? tabData.docMinW : {}"
                 @dragover.prevent="docDrag !== null && groupKey === 'category' && (docOver = 'g:' + g.key)"
                 @dragleave.self="docOver === 'g:' + g.key && (docOver = null)"
                 @drop.prevent="docDrag !== null && groupKey === 'category' && dropDocCat(g.key)">
            {{-- Dạng danh sách: tiêu đề nhóm có đường kẻ ngang như List (cao 48px, border-b) --}}
            {{-- 2026-11-19: mũi tên thu gọn nhóm như List của Task (khóa 'd:' để không lẫn với nhóm việc) --}}
            <div x-show="g.label" class="flex items-center gap-1.5" :class="tabData.docLayout === 'list' ? 'h-12 border-b border-line pt-1' : 'mb-3'">
                <button type="button" class="grid size-6 place-items-center rounded hover:bg-hover" @click="toggle('collapsed', 'd:' + g.key)" :aria-expanded="!collapsed.includes('d:' + g.key)" :aria-label="'Toggle ' + g.label">
                    <x-icon name="chevron-down" :size="14" class="text-fg-3 transition-transform" x-bind:class="collapsed.includes('d:' + g.key) ? '-rotate-90' : ''" />
                </button>
                <span x-show="g.color" class="dot-route" :data-route="g.color"></span>
                <h2 class="cursor-pointer text-[15px] font-semibold" x-text="g.label" @click="toggle('collapsed', 'd:' + g.key)"></h2><span class="text-[12px] text-fg-3 num" x-text="g.items.length"></span>
            </div>

            {{-- 2026-11-29, Subgroup như List của Task: tiêu đề nhỏ trong nhóm, thu gọn riêng (khóa 'd:<nhóm>/<nhóm con>'); không có nhóm con thì s là chính nhóm --}}
            <template x-for="s in (g.subs || [g])" :key="s.key">
            <div x-show="!(g.label && collapsed.includes('d:' + g.key))" :class="[g.subs && tabData.docLayout === 'grid' && 'mb-4', docOver === 's:' + g.key + '/' + s.key && docDrag !== null && 'bg-accent-soft/30 rounded-lg']"
                 @dragover.prevent="docDrag !== null && subKey === 'category' && (docOver = 's:' + g.key + '/' + s.key)"
                 @dragleave.self="docOver === 's:' + g.key + '/' + s.key && (docOver = null)"
                 @drop.prevent.stop="docDrag !== null && subKey === 'category' && dropDocCat(s.key)">
            <div x-show="g.subs" class="flex items-center gap-1" :class="tabData.docLayout === 'list' ? 'h-9 border-b border-line pl-5' : 'mb-2 pl-1'">
                <button type="button" class="grid size-5 place-items-center rounded hover:bg-hover" @click="toggle('collapsed', 'd:' + g.key + '/' + s.key)" :aria-expanded="!collapsed.includes('d:' + g.key + '/' + s.key)" :aria-label="'Toggle ' + s.label">
                    <x-icon name="chevron-down" :size="13" class="text-fg-3 transition-transform" x-bind:class="collapsed.includes('d:' + g.key + '/' + s.key) ? '-rotate-90' : ''" />
                </button>
                <span x-show="s.color" class="dot-route ml-1" :data-route="s.color"></span>
                <h3 class="ml-1 cursor-pointer text-[13px] font-semibold text-fg-2" x-text="s.label" @click="toggle('collapsed', 'd:' + g.key + '/' + s.key)"></h3>
                <span class="ml-1.5 text-[12px] text-fg-3 num" x-text="s.items.length"></span>
            </div>
            <div x-show="!(g.subs && collapsed.includes('d:' + g.key + '/' + s.key))">

            {{-- Cards: a preview (the image, the first lines of a page, or the kind of file), the name, where it is from --}}
            <ul x-show="tabData.docLayout === 'grid'" class="grid gap-4 [grid-template-columns:repeat(auto-fill,minmax(14.5rem,1fr))]">
                <template x-for="x in s.items" :key="x.key">
                    <li data-doc-item class="group relative flex min-w-0 flex-col overflow-hidden rounded-lg border bg-panel transition-colors"
                        :class="[docSel.includes(x.key) ? 'border-accent bg-accent-soft' : 'border-line hover:border-line-strong', docDrag === x.key && 'opacity-50', canDragDoc(x) && 'cursor-grab']"
                        :draggable="canDragDoc(x)" @dragstart="canDragDoc(x) && (docDrag = x.key)" @dragend="docDrag = docOver = null"
                        @mousedown="($event.shiftKey || $event.ctrlKey || $event.metaKey) && !$event.target.closest('input, textarea') && $event.preventDefault()"
                        @click.capture="docModClick($event, x)" data-longpress @contextmenu="docMenuAt($event, x)">
                        <a :href="fileHref(x)" :target="x.page ? null : '_blank'" rel="noopener noreferrer" :draggable="!canDragDoc(x)" @click="fileClick($event, x)" class="block h-36 overflow-hidden border-b border-line bg-raised/60">
                            <span class="sr-only" x-text="'Open ' + x.name"></span>
                            <template x-if="x.kind === 'image'"><img :src="x.url" alt="" class="size-full object-cover" loading="lazy" draggable="false"></template>
                            {{-- Xem trước chỉ để nhìn (aria-hidden): tên của liên kết là span sr-only "Open <tên>", không dùng aria-label vì axe đòi tên chứa chữ đang hiện --}}
                            <template x-if="x.page"><p aria-hidden="true" class="m-4 line-clamp-6 text-[12px] leading-relaxed whitespace-pre-line text-fg-2" x-text="x.page.contentText || 'Empty page'"></p></template>
                            <template x-if="!x.page && x.kind !== 'image'">
                                <span aria-hidden="true" class="flex size-full flex-col items-center justify-center gap-2 text-fg-3">
                                    <x-icon-js expr="$store.tasks.fileIcon(x.a)" :size="34" />
                                    <span class="max-w-[90%] truncate text-[11px] font-bold tracking-wider uppercase" x-text="x.kind === 'link' ? $store.tasks.host(x.url) : x.name.split('.').pop()"></span>
                                </span>
                            </template>
                        </a>
                        <div class="flex min-w-0 items-start gap-2.5 p-3">
                            <x-icon-js expr="x.page ? x.page.icon : $store.tasks.fileIcon(x.a)" :size="16" class="mt-0.5 text-fg-3" />
                            <div class="min-w-0 flex-1">
                                <p x-show="renaming !== x.key" class="truncate text-[13px] font-semibold" :class="x.page && !x.page.title && 'text-fg-3'" x-text="x.name" :title="x.name"></p>
                                <template x-if="renaming === x.key">
                                    <input data-rename type="text" maxlength="255" class="input h-7 w-full px-2 text-[13px]" :aria-label="'New name for ' + x.name"
                                           @keydown.enter.prevent="$el.blur()" @keydown.escape.stop.prevent="renaming = null" @blur="saveRename(x, $el.value)">
                                </template>
                                <p class="flex min-w-0 items-center text-[12px] text-fg-3">{!! $from !!}</p>
                                <span x-show="catOf(x)" class="opt mt-1.5 inline-block" :data-route="(catOf(x) || {}).color" x-text="catName(x)"></span>
                            </div>
                        </div>
                        <div class="absolute top-2 right-2 z-10 hidden pointer-coarse:block">@include('shared.doc-actions', ['hover' => 'group-hover:opacity-100', 'card' => true])</div>
                    </li>
                </template>
            </ul>

            {{-- Rows: the view's columns --}}
            <div x-show="tabData.docLayout === 'list'" role="rowgroup" :aria-label="(g.subs ? g.label + ' › ' + s.label : g.label) || 'Documents'" class="text-[13px]">
                <template x-for="x in s.items" :key="x.key">
                    <div data-doc-item class="group/row row-hover grid h-9 items-center border-b border-line" :style="tabData.docGrid"
                         :class="[docSel.includes(x.key) && '!bg-accent-soft', docDrag === x.key && 'opacity-50', canDragDoc(x) && 'cursor-grab']" role="row"
                         :draggable="canDragDoc(x)" @dragstart="canDragDoc(x) && (docDrag = x.key)" @dragend="docDrag = docOver = null"
                         @mousedown="($event.shiftKey || $event.ctrlKey || $event.metaKey) && !$event.target.closest('input, textarea') && $event.preventDefault()"
                         @click.capture="docModClick($event, x)" data-longpress @contextmenu="docMenuAt($event, x)">
                        <div role="cell" x-show="renaming !== x.key" class="flex min-w-0 items-center gap-2 pl-1.5 pr-2">
                            <a :href="fileHref(x)" :target="x.page ? null : '_blank'" rel="noopener noreferrer" :draggable="!canDragDoc(x)" @click="fileClick($event, x)" class="inline-flex min-w-0 max-w-full items-center gap-2">
                                <x-icon-js expr="x.page ? x.page.icon : $store.tasks.fileIcon(x.a)" :size="16" class="text-fg-3" /><span class="truncate font-medium hover:underline" :class="x.page && !x.page.title && 'text-fg-3'" x-text="x.name"></span>
                            </a>
                            <div class="ml-auto hidden shrink-0 pointer-coarse:block">@include('shared.doc-actions', ['hover' => 'group-hover/row:opacity-100'])</div>
                        </div>
                        {{-- 2026-11-21: Rename (menu ⋯): Enter lưu, Esc hủy, rời ô cũng lưu --}}
                        <template x-if="renaming === x.key">
                            <div role="cell" class="flex min-w-0 items-center gap-2 pl-1.5 pr-2">
                                <x-icon-js expr="$store.tasks.fileIcon(x.a)" :size="16" class="shrink-0 text-fg-3" />
                                <input data-rename type="text" maxlength="255" class="input h-7 min-w-0 flex-1 px-2 text-[13px]" :aria-label="'New name for ' + x.name"
                                       @keydown.enter.prevent="$el.blur()" @keydown.escape.stop.prevent="renaming = null" @blur="saveRename(x, $el.value)">
                            </div>
                        </template>
                        <template x-for="c in tabData.docCols" :key="c.key">
                            <div class="{{ $cell }}" :data-edit="c.key === 'category' ? '' : null">
                                <template x-if="c.key === 'by'"><span class="flex min-w-0 items-center gap-2 px-1.5"><x-avatar-js expr="x.by" :size="20" /><span class="truncate text-fg-2" x-text="x.by"></span></span></template>
                                <template x-if="c.key === 'kind'"><span class="truncate px-1.5 text-fg-2" x-text="kindName(x)"></span></template>
                                <template x-if="c.key === 'from'"><span class="flex min-w-0 items-center px-1.5 text-fg-2">{!! $from !!}</span></template>
                                <template x-if="c.key === 'modified'"><span class="px-1.5 text-fg-2 num" x-text="$store.tasks.fmtDue(x.at.slice(0, 10))"></span></template>
                                <template x-if="c.key === 'category'"><div class="w-full min-w-0">@include('shared.doc-category')</div></template>
                                <template x-if="c.key === 'project'"><span class="flex min-w-0 items-center gap-2 px-1.5 text-fg-2"><span x-show="x.project" class="dot-route shrink-0" :data-route="$store.tasks.route(x.project)"></span><span class="truncate" x-text="x.project ? $store.tasks.pname(x.project) : 'Only me'"></span></span></template>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
            </div>
            </div>
            </template>
        </section>
    </template>
    <x-empty x-show="tabData.docCount === 0" x-cloak icon="paperclip" title="No documents yet" class="mt-10"
             text="Files and links attached to the tasks here, the pages and the files in them show up in this tab. Add one with Add, or drop a file on this page." />
    <x-empty x-show="tabData.docCount > 0 && !tabData.docGroups.length" x-cloak icon="filter" title="No documents match these filters" text="Clear the filters to see every document." class="mt-10"><x-btn size="sm" @click="clearFilters()">Clear filters</x-btn></x-empty>
</div>
</template>

{{-- A page, full width: in its own Page tab, or opened from Documents (with the way back and Pin to tab). The editor's
     toolbar, then the title, the page's fields and the text. --}}
@php $pageIcons = ['file-text', 'notebook-pen', 'book-open', 'graduation-cap', 'users', 'target', 'flag', 'star', 'list-todo', 'calendar', 'link', 'image']; @endphp
{{-- P1 (2026-11-19): editor chỉ dựng khi đã tải nội dung page (view gọi taskSync.loadPage khi page hiện ra) --}}
<div x-show="page && !page.loaded" x-cloak class="grid flex-1 place-items-center text-[13px] text-fg-3" role="status">Loading page…</div>
<template x-for="p in (page && page.loaded ? [page] : [])" :key="p.id">
    {{-- 2026-11-24: Full screen phủ cả cửa sổ như panel việc (fixed inset-0); Esc thoát khi không có gì khác bắt Esc
         (menu, ô tìm, Version history tự chặn hoặc đóng trước) --}}
    <div class="relative flex min-h-0 flex-1 flex-col" :class="pageFull && '!fixed inset-0 z-40 bg-bg'" x-data="editor(p, { field: 'content', text: 'contentText', label: 'Page text', pageComments: true, readOnly: !$store.tasks.canDoc(p.scope === 'my' ? '' : p.scope) })"
         @keydown.escape.window="pageFull && !$event.defaultPrevented && !$store.pageHistory.open && setFull(false)">
        <div class="flex h-12 shrink-0 items-center gap-1 border-b border-line px-4">
            {{-- Đợt 23 (như Asana): nút quay lại chỉ có icon; bên phải là ô tìm, History (icon, rê chuột thấy lúc lưu) và "..." --}}
            <template x-if="type === 'documents'">
                <div class="flex shrink-0 items-center gap-1">
                    <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="closePage()" aria-label="Back to Documents" title="Back to Documents"><x-icon name="arrow-left" :size="16" /></button>
                    <span class="mx-1 h-5 w-px bg-line" aria-hidden="true"></span>
                </div>
            </template>
            {{-- Điện thoại: chỉ lướt xem và sửa nhẹ, thanh định dạng ẩn cho các nút bên phải đủ chỗ --}}
            <div class="contents max-md:hidden"><template x-if="canEdit"><div class="contents">@include('shared.editor-bar')</div></template></div>
            <div class="ml-auto flex shrink-0 items-center gap-1 pl-2">
                {{-- Đợt 24: bình luận gắn chữ (page dự án) --}}
                <button type="button" x-show="p.scope !== 'my'" class="btn btn-quiet btn-sm" :class="cmt.open && 'bg-hover text-fg'" @click="cmt.open = !cmt.open" :aria-expanded="cmt.open" aria-controls="page-comments">
                    <x-icon name="message-square" :size="15" />Comments<span x-show="openCount" class="num text-fg-3" x-text="openCount"></span>
                </button>
                <button type="button" class="btn btn-quiet btn-icon btn-sm"
                        @click="$store.pageHistory.show(p, { canEdit, flush: async () => { flushDirty(); await window.taskSync?.flushPage(p); }, onRestored: (fresh) => window.taskSync?.adoptPage(p, fresh) })"
                        :aria-expanded="$store.pageHistory.open && $store.pageHistory.page?.id === p.id" aria-controls="page-history-modal" aria-label="Version history"
                        :title="(p.unsaved ? 'Unsaved changes · ' : 'Saved · ' + $store.tasks.fmtWhen(new Date(p.updatedAt)) + '. ') + 'Click to open version history.'"><x-icon name="history" :size="16" /></button>
                <button type="button" x-show="!seek.open" class="btn btn-quiet btn-icon btn-sm" @click="seek.open = true; $nextTick(() => $refs.seekQ.focus())" aria-label="Search this page" title="Search this page"><x-icon name="search" :size="16" /></button>
                <div x-show="seek.open" x-cloak class="flex h-8 w-72 items-center gap-1 rounded-md border border-accent bg-bg pl-2 pr-1" role="search"
                     @keydown.escape.stop.prevent="seekClose()">
                    <x-icon name="search" :size="15" class="shrink-0 text-fg-3" />
                    <input x-ref="seekQ" x-model="seek.q" @input="seek.i = 0; seekGo()" @keydown.enter.prevent="seekGo($event.shiftKey ? -1 : 1)" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[13px] focus:ring-0 focus:outline-none" placeholder="Search this page" aria-label="Search this page" autocomplete="off">
                    <span x-show="seek.q" class="shrink-0 text-[12px] text-fg-3 num" x-text="seekCount ? (seek.i + 1) + ' of ' + seekCount : 'No results'" aria-live="polite"></span>
                    <button type="button" class="btn btn-quiet btn-icon size-6 shrink-0 p-0" :disabled="seekCount < 2" @click="seekGo(-1)" aria-label="Previous match" title="Previous match (Shift+Enter)"><x-icon name="arrow-up" :size="14" /></button>
                    <button type="button" class="btn btn-quiet btn-icon size-6 shrink-0 p-0" :disabled="seekCount < 2" @click="seekGo(1)" aria-label="Next match" title="Next match (Enter)"><x-icon name="arrow-down" :size="14" /></button>
                    <button type="button" class="btn btn-quiet btn-icon size-6 shrink-0 p-0" @click="seekClose()" aria-label="Close search" title="Close (Esc)"><x-icon name="x" :size="14" /></button>
                </div>
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="setFull(!pageFull)" :aria-pressed="pageFull" :aria-label="pageFull ? 'Exit full screen' : 'Full screen'" :title="pageFull ? 'Exit full screen (Esc)' : 'Full screen'">
                    <span x-show="!pageFull"><x-icon name="maximize-2" :size="16" /></span><span x-show="pageFull" x-cloak><x-icon name="minimize-2" :size="16" /></span>
                </button>
                @include('shared.page-menu', ['p' => 'p', 'head' => true])
            </div>
        </div>
        {{-- BR10.02: no live co-editing. Someone else with the page open in edit mode shows here; you can still edit; saving
             over a newer version asks what to keep (page-conflict). Project pages only (a My tasks page is yours alone). --}}
        <div x-show="p.scope !== 'my' && $store.tasks.editorsOf(p).length" x-cloak x-transition:enter.duration.150ms role="status"
             class="flex shrink-0 items-center gap-2.5 border-b border-line bg-raised px-4 py-2 text-[13px]">
            <div class="flex -space-x-1.5"><template x-for="who in $store.tasks.editorsOf(p).slice(0, 2)" :key="who"><x-avatar-js expr="who" :size="22" class="ring-2 ring-raised" /></template></div>
            <span><span class="font-semibold" x-text="$store.tasks.editorsOf(p).length > 1 ? $store.tasks.editorsOf(p)[0] + ' and ' + ($store.tasks.editorsOf(p).length - 1) + ($store.tasks.editorsOf(p).length > 2 ? ' others are' : ' other are') : $store.tasks.editorsOf(p)[0] + ' is'"></span> editing this page.</span>
            <span class="text-fg-3">You can still edit. If you both change it, whoever saves second chooses what to keep.</span>
        </div>
        <div x-show="p.conflict" x-cloak role="status" class="flex shrink-0 items-center gap-2.5 border-b border-line bg-raised px-4 py-2 text-[13px]">
            <x-icon name="circle-alert" :size="16" class="shrink-0 text-warn" /><span class="flex-1">This page was changed elsewhere. Your text is not saved yet.</span>
            <button type="button" class="btn btn-sm" @click="$store.pageConflict.show(p)">Choose what to keep</button>
        </div>
        {{-- data-box-select: giữ chuột ở chỗ trống rồi kéo khung chọn nhiều khối (tiptap.js, BoxSelect) --}}
        <div class="flex min-h-0 flex-1 overflow-y-auto overscroll-contain scroll-pb-40" data-box-select>
            {{-- Outline (Asana's): the page's headings, a click jumps to one. Folds to a button; the browser remembers which. --}}
            <nav class="sticky top-0 shrink-0 self-start pt-8 pl-4 max-md:hidden" :class="outlineOpen ? 'w-60' : 'w-14'" aria-label="Outline">
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggleOutline()" :aria-expanded="outlineOpen" :aria-label="outlineOpen ? 'Hide the outline' : 'Show the outline'" :title="outlineOpen ? 'Hide the outline' : 'Show the outline'">
                    <x-icon name="panel-left-close" :size="16" x-show="outlineOpen" /><x-icon name="panel-left-open" :size="16" x-show="!outlineOpen" x-cloak />
                </button>
                <div x-show="outlineOpen" class="mt-2 max-h-[calc(100vh-14rem)] overflow-y-auto pr-3">
                    <p x-show="!outline.length" class="px-2 text-[13px] text-fg-3">Add headings to make an outline</p>
                    <ul class="flex flex-col">
                        <template x-for="h in outline" :key="h.pos">
                            <li><button type="button" class="w-full truncate rounded px-2 py-1 text-left text-[13px] text-fg-2 hover:bg-hover hover:text-fg" :class="[['', 'pl-5', 'pl-8'][h.depth], h.level === 3 && 'text-fg-3']" :title="h.text" @click="goTo(h)" x-text="h.text"></button></li>
                        </template>
                    </ul>
                </div>
            </nav>
            {{-- 2026-11-24: rộng hơn trước (Asana ~1000px), vẫn giữ dòng chữ dễ đọc; Wide vẫn là 1120px --}}
            <article class="mx-auto min-w-0 flex-1 self-start px-8 pt-10 pb-[45vh] print:pb-0 max-md:px-4 max-md:pt-6" :class="p.wide ? 'max-w-[1120px]' : 'max-w-[880px]'">
                <div class="flex items-center gap-2">
                    <x-popover panel-class="w-52 p-2">
                        <x-slot:trigger>
                            <button type="button" class="-ml-2 grid size-11 place-items-center rounded-lg text-fg-2 enabled:hover:bg-hover" :disabled="!canEdit" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Page icon" title="Change the icon"><x-icon-js expr="p.icon" :size="28" /></button>
                        </x-slot:trigger>
                        <div class="grid grid-cols-6 gap-1" role="listbox" aria-label="Page icon">
                            @foreach ($pageIcons as $icon)
                                <button type="button" role="option" class="grid size-7 place-items-center rounded hover:bg-hover" :class="p.icon === '{{ $icon }}' && 'bg-accent-soft text-accent-text'" :aria-selected="p.icon === '{{ $icon }}'" aria-label="{{ $icon }}" @click="p.icon = '{{ $icon }}'; $store.tasks.touch(p); close()"><x-icon :name="$icon" :size="16" /></button>
                            @endforeach
                        </div>
                    </x-popover>
                    <input data-page-title class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[30px] font-medium tracking-tight focus:ring-0 focus:outline-none" x-model="p.title" :readonly="!canEdit" @input="$store.tasks.touch(p)" @keydown.enter.prevent="focus('start')" placeholder="Untitled page" aria-label="Page title">
                </div>
                {{-- 2026-11-24, như Asana: không có vạch kẻ giữa tiêu đề và nội dung --}}
                <div data-editor-mount x-ignore class="rte rte-page mt-8 min-h-24 text-[15px]"></div>
                {{-- Templates while the page is empty, like Asana's row (plan 2.8) --}}
                <div x-show="ready && empty && !blank && canEdit" x-cloak class="mt-6 flex flex-wrap items-center gap-2">
                    <span class="mr-1 text-[12px] text-fg-3">Start from</span>
                    <template x-for="t in templates" :key="t.key">
                        <button type="button" class="inline-flex h-8 items-center gap-1.5 rounded-md border border-line-strong px-2.5 text-[13px] text-fg-2 hover:bg-hover hover:text-fg" @click="useTemplate(t)"><x-icon-js expr="t.icon" :size="15" /><span x-text="t.label"></span></button>
                    </template>
                </div>
            </article>
            {{-- Đợt 24, ngăn Comments như Asana: các luồng bình luận gắn chữ theo thứ tự trong page, lọc Open/Resolved;
                 bấm luồng thì cuộn tới chữ của nó và mở ô trả lời; chữ đã bị xóa thì luồng vẫn ở đây kèm đoạn trích --}}
            <aside id="page-comments" x-show="cmt.open && p.scope !== 'my'" x-cloak class="sticky top-0 flex w-80 shrink-0 flex-col self-start border-l border-line bg-panel" :style="{ height: 'calc(100vh - ' + (pageFull ? '3rem' : '11rem') + ')' }" aria-label="Comments">
                <div class="flex h-11 shrink-0 items-center gap-1 border-b border-line px-3">
                    <x-popover panel-class="w-40 p-1">
                        <x-slot:trigger>
                            <button type="button" class="btn btn-quiet btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox"><x-icon name="list-filter" :size="14" /><span x-text="cmt.filter === 'open' ? 'Open' : 'Resolved'"></span></button>
                        </x-slot:trigger>
                        <ul role="listbox" aria-label="Show comments">
                            @foreach (['open' => 'Open', 'resolved' => 'Resolved'] as $key => $name)
                                <li><button type="button" role="option" :aria-selected="cmt.filter === '{{ $key }}'" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="cmt.filter = '{{ $key }}'; cmt.active = null; close()">
                                    <x-icon name="check" :size="14" x-bind:class="cmt.filter !== '{{ $key }}' && 'invisible'" />{{ $name }}</button></li>
                            @endforeach
                        </ul>
                    </x-popover>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="cmt.open = false" aria-label="Close comments" title="Close"><x-icon name="panel-right-close" :size="16" /></button>
                </div>
                <div class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto p-3">
                    <template x-for="th in shownThreads" :key="th.thread">
                        <section class="rounded-lg border bg-bg p-3 transition-colors" :class="cmt.active === th.thread ? 'border-accent' : 'border-line-strong hover:border-fg-3'"
                                 @click="cmt.active !== th.thread && goThread(th.thread)" @comment-sent="cmt.draft && cmt.draft.thread === th.thread && (cmt.draft = null)">
                            <div class="mb-2 flex items-start gap-2">
                                <p class="line-clamp-2 min-w-0 flex-1 border-l-2 border-warn pl-2 text-[12px] text-fg-3" x-text="th.quote || 'The highlighted text was removed'"></p>
                                <button type="button" x-show="!th.draft && canEdit" class="btn btn-quiet btn-icon btn-sm shrink-0" @click.stop="resolveThread(th, !th.resolved)"
                                        :aria-label="th.resolved ? 'Reopen' : 'Resolve'" :title="th.resolved ? 'Reopen' : 'Resolve'"><x-icon-js expr="th.resolved ? 'circle-check' : 'check-check'" :size="15" /></button>
                            </div>
                            <ul class="flex flex-col gap-3">
                                <template x-for="c in th.comments" :key="c.id"><li><x-comment-item list="p.comments" code="p.scope" owner="p" :size="22" /></li></template>
                            </ul>
                            {{-- Như Asana: luồng mới có tên người viết trên ô; ô chữ thường, nút gửi ở góc --}}
                            <p x-show="th.draft" class="mb-2 flex items-center gap-2 text-[13px] font-semibold"><x-avatar-js expr="$store.tasks.me" :size="22" /><span x-text="$store.tasks.me"></span></p>
                            <template x-if="cmt.active === th.thread && canComment && !th.resolved">
                                <div :class="!th.draft && 'mt-3'" @click.stop>
                                    <template x-if="th.draft"><x-comment-box list="p.comments" code="p.scope" url="'/pages/' + p.id + '/comments'" owner="p" :avatar="false" label="Comment" placeholder="" extra="{ thread: th.thread, quote: th.quote, mark: th.mark }" simple open /></template>
                                    <template x-if="!th.draft"><x-comment-box list="p.comments" code="p.scope" url="'/pages/' + p.id + '/comments'" owner="p" :avatar="false" label="Reply" placeholder="Reply or add others with @…" extra="{ thread: th.thread, quote: th.quote }" simple /></template>
                                </div>
                            </template>
                            <p x-show="cmt.active !== th.thread && !th.resolved && canComment" class="mt-2 rounded-md border border-line-strong px-3 py-2 text-[13px] text-fg-3">Reply or add others with @…</p>
                            <button type="button" x-show="th.draft" class="btn btn-quiet btn-sm mt-2" @click.stop="cancelDraft()">Cancel</button>
                        </section>
                    </template>
                    <div x-show="!shownThreads.length" class="m-auto max-w-56 text-center">
                        <p class="text-[14px] font-semibold" x-text="cmt.filter === 'open' ? 'No comments yet' : 'No resolved comments'"></p>
                        <p x-show="cmt.filter === 'open'" class="mt-1 text-[13px] text-fg-3" x-text="canComment ? 'Highlight some text to add a comment' : 'Only the project owner, editors and commenters can comment'"></p>
                    </div>
                </div>
            </aside>
            {{-- Bóng nhỏ trên chữ đang bôi đen (như Asana): Copy as Markdown, Create task, Add comment --}}
            <template x-if="bubble"><div :style="bubble" class="fixed z-40 flex items-center gap-0.5 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_8px_24px_-8px_var(--shade)]" role="toolbar" aria-label="Selected text" @mousedown.prevent>
                <button type="button" class="tb-btn" @click="copyMarkdown()" aria-label="Copy as Markdown" title="Copy as Markdown"><x-icon name="copy" :size="16" /></button>
                <button type="button" x-show="canEdit" class="tb-btn" @click="taskFromSelection()" aria-label="Create task" title="Create task"><x-icon name="circle-check" :size="16" /></button>
                <button type="button" x-show="canComment" class="tb-btn" @click="startComment()" aria-label="Add comment" title="Add comment"><x-icon name="message-square" :size="16" /></button>
            </div></template>
        </div>
    </div>
</template>
@include('shared.page-version-modal')

@include('shared.dashboard')
@include('shared.overview')
@include('shared.messages')
@include('shared.meetings')
@include('shared.timesheets')
@include('shared.workload')
@include('shared.embed')
</div>{{-- hết vùng nội dung các tab --}}
@include('shared.activity')
@include('shared.import-dialog')

{{-- Options (plan 2.2): a side panel like Asana's, in the place of the task details --}}
<template x-if="opts">
<aside id="view-options" class="panel-slide fixed top-12 right-0 bottom-0 z-30 flex w-[400px] min-h-0 flex-col border-l border-line bg-panel shadow-[-18px_0_40px_-20px_var(--shade)]" aria-label="View options" @keydown.escape.window="opts = null">
    <div class="flex h-12 shrink-0 items-center gap-2 border-b border-line px-5">
        <button type="button" x-show="opts !== 'main'" class="btn btn-quiet btn-icon btn-sm -ml-1.5" @click="opts = 'main'; menu = null" aria-label="Back to options"><x-icon name="arrow-left" :size="16" /></button>
        <h2 class="truncate text-[15px] font-semibold" x-text="{ main: active.name, columns: 'Show/hide columns', tlColumns: 'Show/hide columns', cardFields: 'Show/hide fields', layout: 'Layout options', deps: 'Dependency settings', filters: 'Filters', sorts: 'Sorts', groups: 'Groups' }[opts]"></h2>
        <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="opts = null" aria-label="Close options" title="Close options"><x-icon name="arrow-right-to-line" :size="16" /></button>
    </div>

    <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
        <div x-show="opts === 'main'">
            <div class="flex items-end gap-3">
                <label class="min-w-0 flex-1"><span class="mb-1.5 block text-[12px] font-semibold text-fg-3">View name</span><input class="input h-9" x-model="active.name" aria-label="View name"></label>
            </div>

            {{-- Board, Calendar and Timeline: Layout options (Timeline: only Color tasks by, 2026-11-05); Calendar and Timeline: the zoom (plans 9, 10, 11) --}}
            <div x-show="type === 'board' || dated" class="mt-4 flex flex-col">
                <button type="button" x-show="type === 'board' || type === 'calendar' || type === 'timeline'" class="{{ $optRow }}" @click="opts = 'layout'"><x-icon name="palette" :size="17" class="text-fg-3" />Layout options<x-icon name="chevron-right" :size="16" class="ml-auto text-fg-3" /></button>
                {{-- Gantt, like Asana: Dependency settings (date shifting, critical path; baseline and auto-schedule come next) --}}
                <button type="button" x-show="type === 'timeline' && mode !== 'my'" class="{{ $optRow }}" @click="opts = 'deps'"><x-icon name="git-branch" :size="17" class="text-fg-3" />Dependency settings<x-icon name="chevron-right" :size="16" class="ml-auto text-fg-3" /></button>
                <label x-show="dated" class="{{ $optRow }} cursor-pointer"><x-icon name="zoom-in" :size="17" class="text-fg-3" />Zoom
                    <select class="input ml-auto h-8 w-32" aria-label="Zoom" @change="setZoom($event.target.value)">
                        <template x-for="(label, z) in zooms" :key="z"><option :value="z" x-text="label" :selected="zoom === z"></option></template>
                    </select>
                </label>
            </div>
            @if ($project ?? null)<template x-if="type === 'workload'">@include('shared.workload-options')</template>@endif
            <div class="mt-3 flex flex-col border-t border-line pt-3">
                <button type="button" x-show="type === 'list' || type === 'documents'" class="{{ $optRow }}" @click="opts = 'columns'"><x-icon name="columns-3" :size="17" class="text-fg-3" />Show/hide columns<span class="ml-auto text-[13px] text-fg-3" x-text="hiddenCount + ' hidden'"></span><x-icon name="chevron-right" :size="16" class="text-fg-3" /></button>
                <button type="button" x-show="type === 'timeline'" class="{{ $optRow }}" @click="opts = 'tlColumns'"><x-icon name="columns-3" :size="17" class="text-fg-3" />Show/hide columns<span class="ml-auto text-[13px] text-fg-3" x-text="(tlCols.length - tlShown.length) + ' hidden'"></span><x-icon name="chevron-right" :size="16" class="text-fg-3" /></button>
                <button type="button" x-show="type === 'board'" class="{{ $optRow }}" @click="opts = 'cardFields'"><x-icon name="layout-grid" :size="17" class="text-fg-3" />Show/hide fields<span class="ml-auto text-[13px] text-fg-3" x-text="cardFields.filter((c) => !c.show).length + ' hidden'"></span><x-icon name="chevron-right" :size="16" class="text-fg-3" /></button>
                <button type="button" class="{{ $optRow }}" @click="opts = 'filters'"><x-icon name="filter" :size="17" class="text-fg-3" />Filters<span class="ml-auto text-[13px] text-fg-3" x-text="activeFilters || ''"></span><x-icon name="chevron-right" :size="16" class="text-fg-3" /></button>
                <button type="button" x-show="!['calendar', 'workload'].includes(type)" class="{{ $optRow }}" @click="opts = 'sorts'"><x-icon name="arrow-up-down" :size="17" class="text-fg-3" />Sorts<span class="ml-auto text-[13px] text-fg-3" x-text="type === 'documents' ? sorts[sortKey] : !sortSet ? 'None' : sortRules.length + (sortRules.length === 1 ? ' sort' : ' sorts')"></span><x-icon name="chevron-right" :size="16" class="text-fg-3" /></button>
                <button type="button" x-show="!['calendar', 'workload'].includes(type)" class="{{ $optRow }}" @click="opts = 'groups'"><x-icon name="layers" :size="17" class="text-fg-3" />Groups<span class="ml-auto text-[13px] text-fg-3" x-text="groupOptions[groupKey]"></span><x-icon name="chevron-right" :size="16" class="text-fg-3" /></button>
                {{-- Only when some task has subtasks, like Asana. Board keeps it in cfg.board (9.4), List and Timeline in cfg.subtasks. --}}
                <label x-show="['list', 'board', 'timeline'].includes(type) && hasSubtasks" class="{{ $optRow }} cursor-pointer"><x-icon name="list-checks" :size="17" class="text-fg-3" />Subtasks
                    <select class="input ml-auto h-8 w-32" aria-label="Subtasks" @change="type === 'board' ? (setBoard({ subtasks: $event.target.value }), subFlip = []) : setSubtasks($event.target.value)">
                        <option value="collapsed" :selected="(type === 'board' ? board.subtasks : cfg.subtasks) !== 'expanded'">Collapsed</option>
                        <option value="expanded" :selected="(type === 'board' ? board.subtasks : cfg.subtasks) === 'expanded'">Expanded</option>
                    </select>
                </label>
            </div>
            {{-- Export what the List shows (decision 2026-10-28). Đợt 25: Import CSV ở menu ⌄ của dự án (như Asana); Export cả dự án cũng ở đó --}}
            <div x-show="type === 'list'" class="mt-3 flex flex-col border-t border-line pt-3">
                <button type="button" class="{{ $optRow }}" @click="exp = { rows: 'view', cols: 'shown', subs: false }"><x-icon name="download" :size="17" class="text-fg-3" />Export this view (CSV)<x-icon name="chevron-right" :size="16" class="ml-auto text-fg-3" /></button>
            </div>
            {{-- 2026-11-30, như Asana: Time tracking của My tasks, Actual time cho mọi việc mình phụ trách (BR07.01); dự án bật ở Settings của dự án --}}
            <div x-show="mode === 'my'" class="mt-3 flex flex-col border-t border-line pt-3">
                <label class="{{ $optRow }} cursor-pointer" title="Log actual time on every task assigned to you"><x-icon name="timer" :size="17" class="text-fg-3" />Time tracking
                    <input type="checkbox" role="switch" class="switch ml-auto" :checked="!!window.kairoPrefs?.timeTracking" @change="setMyTracking($event.target.checked)" aria-label="Time tracking"></label>
            </div>
            <p class="mt-4 text-[12px] text-fg-3" x-text="mode === 'my' ? 'Changes to this view are saved as you make them.' : canSave ? 'Changes stay yours until you press Save view. Then every project member sees them.' : 'You can change this view for yourself; it goes back when you reload. Only owners and editors can save it.'"></p>
        </div>

        {{-- Layout options: Board (card size, color board columns, wrap task name; no card images), Calendar (color, weekends) or Timeline (color) --}}
        <div x-show="opts === 'layout'" class="flex flex-col gap-5">
            <template x-if="type === 'board'">
                <div class="flex flex-col gap-5">
                    <label class="block"><span class="mb-1.5 block text-[12px] font-semibold text-fg-3">Card size</span>
                        <select class="input h-9" @change="setBoard({ cardSize: $event.target.value })">
                            @foreach (['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'] as $v => $l)<option value="{{ $v }}" :selected="board.cardSize === '{{ $v }}'">{{ $l }}</option>@endforeach
                        </select></label>
                    <label class="flex cursor-pointer items-start gap-3"><span class="min-w-0 flex-1"><span class="block text-[13px]">Color board columns</span><span class="block text-[12px] text-fg-3">Column color will match the field option. Only supported for fields with color.</span></span>
                        <input type="checkbox" role="switch" class="switch mt-1" :checked="board.colorColumns" @change="setBoard({ colorColumns: $event.target.checked })"></label>
                    <label class="flex cursor-pointer items-start gap-3"><span class="min-w-0 flex-1"><span class="block text-[13px]">Wrap task name</span><span class="block text-[12px] text-fg-3">Long names go on to more lines instead of being cut.</span></span>
                        <input type="checkbox" role="switch" class="switch mt-1" :checked="board.wrapTaskName" @change="setBoard({ wrapTaskName: $event.target.checked })"></label>
                </div>
            </template>
            <template x-if="type === 'calendar'">
                <div class="flex flex-col gap-5">
                    <label class="block"><span class="mb-1.5 block text-[12px] font-semibold text-fg-3">Color tasks by</span>
                        <select class="input h-9" @change="setCal({ colorBy: $event.target.value })">
                            <option value="" :selected="!calOpts.colorBy">None</option>
                            <template x-for="[k, label] in colorFields" :key="k"><option :value="k" x-text="label" :selected="calOpts.colorBy === k"></option></template>
                        </select></label>
                    <label class="flex cursor-pointer items-start gap-3"><span class="min-w-0 flex-1"><span class="block text-[13px]">Narrow weekends</span><span class="block text-[12px] text-fg-3">Saturday and Sunday take less room, the weekdays more.</span></span>
                        <input type="checkbox" role="switch" class="switch mt-1" :checked="calOpts.narrowWeekends" @change="setCal({ narrowWeekends: $event.target.checked })"></label>
                    <label x-show="mode === 'project'" class="flex cursor-pointer items-start gap-3"><span class="min-w-0 flex-1"><span class="block text-[13px]">Show subtasks</span><span class="block text-[12px] text-fg-3">Subtasks with a due date show next to the tasks.</span></span>
                        <input type="checkbox" role="switch" class="switch mt-1" :checked="calOpts.subtasks" @change="setCal({ subtasks: $event.target.checked })"></label>
                </div>
            </template>
            {{-- Timeline, like Asana: one menu, Theme color (the project's color) or a single-select field; a task without a value keeps the theme color --}}
            <template x-if="type === 'timeline'">
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
                    <span id="tl-color-label" class="mb-1.5 block text-[12px] font-semibold text-fg-3">Color tasks by</span>
                    <button type="button" class="input flex h-9 w-full items-center text-left" aria-haspopup="listbox" :aria-expanded="open" aria-labelledby="tl-color-label" @click="open = !open">
                        <span class="truncate" x-text="tlColorLabel"></span><x-icon name="chevron-down" :size="15" class="ml-auto text-fg-3" />
                    </button>
                    <ul x-cloak x-show="open" role="listbox" aria-labelledby="tl-color-label" class="{{ $pop }} left-0 right-0 max-h-72 overflow-auto p-1">
                        <template x-for="[k, label] in [['', 'Theme color'], ...colorFields]" :key="k">
                            <li role="option" :aria-selected="tlOpts.colorBy === k"><button type="button" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="setTl({ colorBy: k }); open = false">
                                <span class="w-4 text-accent-text"><span x-show="tlOpts.colorBy === k"><x-icon name="check" :size="14" /></span></span><span class="truncate" x-text="label"></span></button></li>
                        </template>
                        <template x-if="canSave">
                            <li class="mt-1 border-t border-line pt-1"><button type="button" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="open = false; openField('single_select'); fieldFor = 'tlColor'">
                                <span class="w-4 text-fg-3"><x-icon name="plus" :size="14" /></span>Add single-select field</button></li>
                        </template>
                    </ul>
                </div>
            </template>
        </div>

        {{-- Gantt: Dependency settings, grouped like Asana's (Options > Dependency settings) --}}
        <div x-show="opts === 'deps'" class="flex flex-col gap-5">
            {{-- G5: Auto-schedule tasks như Asana, mặc định tắt, lưu theo view (cfg.timeline.autoSchedule) --}}
            <label class="flex cursor-pointer items-start gap-3"><span class="min-w-0 flex-1"><span class="block text-[13px]">Auto-schedule tasks</span><span class="block text-[12px] text-fg-3">Give new tasks dates right after the task above them, except when grouped by start or due date.</span></span>
                <input type="checkbox" role="switch" class="switch mt-1" :checked="!!tlOpts.autoSchedule" @change="setTl({ autoSchedule: $event.target.checked })"></label>
            {{-- G3: Highlight critical path, saved with the view (cfg.timeline.critical) --}}
            <label class="flex cursor-pointer items-start gap-3"><span class="min-w-0 flex-1"><span class="block text-[13px]">Highlight critical path</span><span class="block text-[12px] text-fg-3">The tasks that would push back the end of the project if they ran late.</span></span>
                <input type="checkbox" role="switch" class="switch mt-1" :checked="!!tlOpts.critical" @change="setTl({ critical: $event.target.checked })"></label>
            {{-- G4: Baseline như Asana: một ngày đã qua, lưu theo view (cfg.timeline.baseline); thanh xám là kế hoạch lúc hết ngày đó --}}
            <div class="flex flex-col gap-2">
                <div><span class="block text-[13px]">Baseline</span><span class="block text-[12px] text-fg-3">Compare the plan with how it was at the end of a past day.</span></div>
                <div class="flex items-center gap-2">
                    {{-- Asana: a button that opens the date picker; only past days and today --}}
                    <x-date-picker :time="false" x-model="tlBaseDay" max="tlToday" placeholder="Baseline day" class="inline-block">
                        <x-slot:trigger>
                            <button type="button" class="flex h-8 items-center gap-2 rounded-md border border-line-strong bg-bg px-2.5 num hover:border-fg-3" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Baseline day">
                                <x-icon name="calendar" :size="14" class="text-fg-3" /><span :class="!value && 'text-fg-3'" x-text="value ? $store.tasks.fmtDue(value) : 'Set baseline'"></span>
                            </button>
                        </x-slot:trigger>
                    </x-date-picker>
                    <button type="button" class="btn btn-sm" x-show="tlOpts.baseline" @click="setTl({ baseline: null })">Clear</button>
                </div>
                <label x-show="tlOpts.baseline" class="flex cursor-pointer items-center gap-3"><span class="flex-1 text-[13px]">Show baseline</span>
                    <input type="checkbox" role="switch" class="switch" :checked="tlOpts.showBaseline !== false" @change="setTl({ showBaseline: $event.target.checked })"></label>
            </div>
            {{-- Đợt 16, như "Dependency date shifting" của Asana (Project settings): cài cho cả dự án, chỉ Chủ dự án đổi --}}
            <template x-if="type === 'timeline' && mode !== 'my'">
                <fieldset :disabled="project.role !== 'owner'">
                    <legend class="mb-1.5 block text-[12px] font-semibold text-fg-3">When a task's dates change, the tasks waiting on it</legend>
                    <template x-for="[k, label, hint] in [['maintain', 'Move with it', 'Keep the same gap: they move by the same number of days, earlier or later.'], ['consume', 'Move only on a clash', 'Use up the gap first; when a task would start before the one it waits on is due, it moves to the next day.'], ['none', 'Stay put', 'Nothing moves; clashing dates turn red.']]" :key="k">
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-md px-1 py-1.5 hover:bg-hover">
                            <input type="radio" name="dep-shift" class="mt-1 accent-[var(--accent)]" :value="k" :checked="(project.shift || 'none') === k" @change="setShift(k)">
                            <span class="min-w-0"><span class="block text-[13px]" x-text="label"></span><span class="block text-[12px] text-fg-3" x-text="hint"></span></span>
                        </label>
                    </template>
                    <p x-show="project.role !== 'owner'" class="mt-1 text-[12px] text-fg-3">Only the project owner can change this. It applies to everyone in the project.</p>
                </fieldset>
            </template>
        </div>

        {{-- Board: Show/hide fields on the cards; Timeline: Show/hide columns of its table. Switch, drag :: to reorder. --}}
        @foreach (['cardFields' => ['card', 'Show, hide, and reorder card fields in this view', 'Fields'], 'tlColumns' => ['tl', 'Show, hide, and reorder columns in this view', 'Columns']] as $page => [$kind, $hint, $aria])
            <div x-show="opts === '{{ $page }}'">
                <div class="flex items-center gap-2">
                    <p class="text-[12px] text-fg-3">{{ $hint }}</p>
                    @if ($kind === 'card')
                        <button type="button" class="btn btn-sm ml-auto" x-show="type !== 'documents'" @click="openField('single_select')"><x-icon name="plus" :size="14" />Add</button>
                    @endif
                </div>
                <ul class="mt-3 flex flex-col" aria-label="{{ $aria }}">
                    <template x-for="c in listOf('{{ $kind }}')" :key="c.key">
                        <li class="flex h-9 items-center gap-2.5 border-b border-line text-[13px]" draggable="true" @dragstart="listDrag = c.key" @dragend="listDrag = null" @dragover.prevent @drop.prevent="dropIn('{{ $kind }}', c.key)" :class="listDrag === c.key && 'opacity-50'">
                            <x-icon name="grip-vertical" :size="14" class="cursor-grab text-fg-3" />
                            <x-icon-js expr="c.icon" :size="15" class="text-fg-3" />
                            <span class="truncate font-medium" x-text="c.label"></span>
                            <input type="checkbox" role="switch" class="switch ml-auto" :checked="c.show" @change="flipIn('{{ $kind }}', c.key)" :aria-label="'Show ' + c.label">
                        </li>
                    </template>
                </ul>
            </div>
        @endforeach

        {{-- Show/hide columns: switches, drag to reorder, + Add for a new field or one from the library --}}
        <div x-show="opts === 'columns'">
            <div class="flex items-center gap-2">
                <p class="text-[12px] text-fg-3">Show, hide, and reorder columns in this view</p>
                <button type="button" class="btn btn-sm ml-auto" x-show="type !== 'documents'" @click="openField('single_select')"><x-icon name="plus" :size="14" />Add</button>
            </div>
            <ul class="mt-3 flex flex-col" aria-label="Columns">
                <li class="flex h-9 items-center gap-2.5 border-b border-line pl-6 text-[13px] text-fg-3"><x-icon name="lock" :size="15" />Name<span class="ml-auto text-[12px]">Always shown</span></li>
                <template x-for="c in colList" :key="c.key">
                    <li class="group flex h-9 items-center gap-2.5 border-b border-line text-[13px]" draggable="true" @dragstart="colDrag = c.key" @dragend="colDrag = null" @dragover.prevent @drop.prevent="dropCol(c.key)" :class="colDrag === c.key && 'opacity-50'">
                        <x-icon name="grip-vertical" :size="14" class="cursor-grab text-fg-3" />
                        <x-icon-js expr="c.icon" :size="15" class="text-fg-3" />
                        <span class="truncate font-medium" x-text="c.label"></span>
                        <span x-show="c.field && mode === 'my'" class="text-fg-3" title="Personal field: only you see it"><x-icon name="lock" :size="12" /></span>
                        <button type="button" x-show="c.field" class="btn btn-quiet btn-icon btn-sm opacity-0 focus-visible:opacity-100 group-hover:opacity-100" @click="openField(c.field)" :aria-label="'Edit the ' + c.label + ' field'" title="Edit field"><x-icon name="pencil" :size="14" /></button>
                        <button type="button" x-show="type === 'documents' && c.key === 'category' && canEditCats" class="btn btn-quiet btn-icon btn-sm opacity-0 focus-visible:opacity-100 group-hover:opacity-100" @click="openCats()" aria-label="Edit the Category field" title="Edit field"><x-icon name="pencil" :size="14" /></button>
                        <input type="checkbox" role="switch" class="switch ml-auto" :checked="c.show" @change="toggleCol(c.key)" :aria-label="'Show ' + c.label">
                    </li>
                </template>
            </ul>
        </div>

        <div x-show="opts === 'filters'">@include('shared.view-parts', ['part' => 'filters', 'where' => 'op'] + $parts)</div>
        <div x-show="opts === 'sorts'" :class="type === 'documents' && '-mx-2'">@include('shared.view-parts', ['part' => 'sorts', 'where' => 'op'] + $parts)</div>
        <div x-show="opts === 'groups'">@include('shared.view-parts', ['part' => 'groups', 'where' => 'op'] + $parts)</div>
    </div>

    <div x-show="dirty && canSave" x-cloak class="flex h-14 shrink-0 items-center justify-end border-t border-line px-5">@include('shared.view-parts', ['part' => 'save', 'where' => 'op'] + $parts)</div>
</aside>
</template>

{{-- Add or edit a field (five types; select types have colored options) --}}
<div x-cloak x-show="fieldForm" class="fixed inset-0 z-50 grid grid-cols-1 place-items-center bg-black/55 p-4" @keydown.escape.stop="fieldForm = null" @mousedown.self="fieldForm = null">
    <template x-if="fieldForm">
        <form class="panel-slide w-full max-w-[28rem] rounded-lg border border-line-strong bg-panel shadow-[0_18px_40px_-10px_var(--shade)]" role="dialog" aria-modal="true" aria-labelledby="field-dialog-title" @submit.prevent="saveField()">
            <div class="flex h-12 items-center gap-2 border-b border-line px-5">
                <h2 id="field-dialog-title" class="text-[15px] font-semibold" x-text="fieldForm.id ? 'Edit field' : 'Add field'"></h2>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="fieldForm = null" aria-label="Close"><x-icon name="x" :size="16" /></button>
            </div>
            {{-- Saved fields: mine, saved from a column menu (2026-11-05: no built-in library) --}}
            <div x-show="!fieldForm.id" role="tablist" aria-label="Add field" class="flex gap-1 border-b border-line px-5">
                @foreach (['new' => 'Create new', 'saved' => 'Saved fields'] as $key => $label)
                    <button type="button" role="tab" :aria-selected="fieldForm.tab === '{{ $key }}'" @click="fieldForm.tab = '{{ $key }}'" class="-mb-px flex h-10 items-center border-b-2 border-transparent px-2.5 text-[13px] font-semibold text-fg-3 transition-colors duration-150 hover:text-fg-2 aria-selected:border-accent aria-selected:text-fg">{{ $label }}</button>
                @endforeach
            </div>
            <div x-show="fieldForm.tab === 'saved'" role="tabpanel" aria-label="Saved fields" class="max-h-[60vh] min-h-32 overflow-y-auto p-2">
                <ul>
                    <template x-for="l in libraryLeft" :key="l.lib">
                        <li class="group/lib flex items-start rounded-md hover:bg-hover"><button type="button" class="flex min-w-0 flex-1 items-start gap-2 px-2 py-1.5 text-left text-[13px]" @click="addFromLibrary(l)">
                            <x-icon-js expr="fieldTypes[l.type].icon" :size="15" class="mt-0.5 text-fg-3" /><span class="min-w-0"><span class="block truncate" x-text="l.name"></span><span class="block truncate text-[12px] text-fg-3" x-text="l.hint"></span></span></button>
                            <button type="button" x-show="l.id" class="btn btn-quiet btn-icon btn-sm mt-0.5 mr-0.5 opacity-0 focus-visible:opacity-100 group-hover/lib:opacity-100" @click.stop="forgetFieldTemplate(l)" :aria-label="'Remove ' + l.name + ' from my saved fields'" title="Remove from my saved fields"><x-icon name="x" :size="14" /></button></li>
                    </template>
                </ul>
                <p x-show="!libraryLeft.length" class="px-2 py-1.5 text-[13px] text-fg-3" x-text="st.library.length ? 'Your saved fields are all here already.' : 'Save a field from its column menu (Save to my fields) to add it to any project.'"></p>
            </div>
            <div x-show="fieldForm.tab === 'new'" class="flex max-h-[60vh] flex-col gap-4 overflow-y-auto px-5 py-4">
                <x-field label="Field name" for="field-name"><input id="field-name" data-field-name class="input" x-model="fieldForm.name" :disabled="!!fieldForm.system" placeholder="Course, Sprint, Points…" autocomplete="off"></x-field>
                <p x-show="fieldForm.system === 'category'" class="-mt-2 text-[12px] text-fg-3" x-text="mode === 'my' ? 'The categories of your own files and pages. A project keeps its own list: edit it in that project. Documents of a removed category get none.' : 'The categories of this project\'s documents, for everyone in it. Documents of a removed category get none.'"></p>
                <p x-show="fieldForm.system === 'section'" class="-mt-2 text-[12px] text-fg-3">Every task sits in one section. Its options are the sections, in order; a removed section's tasks move to the first one.</p>
                <p x-show="fieldForm.system === 'points'" class="-mt-2 text-[12px] text-fg-3">How big a task is next to the others, often 1, 2, 3, 5 or 8. The Dashboard adds them up for each member to show who was given how much. Milestones have none.</p>
                <x-field label="Type" for="field-type">
                    <select id="field-type" class="input" :disabled="!!fieldForm.id" @change="fieldForm.type = $event.target.value; if (fieldForm.type === 'number' && !fieldForm.format) setFormat('number'); if (fieldForm.type.endsWith('select') && !fieldForm.options.length) addOption(false)">
                        <template x-for="(t, k) in fieldTypes" :key="k"><option :value="k" x-text="t.label" :selected="fieldForm.type === k"></option></template>
                    </select>
                    <p x-show="fieldForm.id" class="text-[12px] text-fg-3">The type stays once the field exists.</p>
                </x-field>
                {{-- Format (2026-11-30, như hộp Add field của Asana): kiểu, tiền tệ, số chữ số thập phân, ví dụ --}}
                <template x-if="fieldForm.type === 'number' && !fieldForm.system">
                    <div class="flex flex-col gap-4">
                        <x-field label="Format" for="field-format">
                            <select id="field-format" class="input" @change="setFormat($event.target.value)">
                                <template x-for="(t, k) in numberFormats" :key="k"><option :value="k" x-text="t[0]" :selected="(fieldForm.format?.kind || 'none') === k"></option></template>
                            </select>
                        </x-field>
                        <div x-show="fieldForm.format" class="flex items-start gap-3">
                            <template x-if="fieldForm.format?.kind === 'currency'">
                                <x-field label="Currency" for="field-currency" class="w-28">
                                    <select id="field-currency" class="input" x-model="fieldForm.format.currency">@foreach (\App\Models\ProjectBudget::CURRENCIES as $cur)<option value="{{ $cur }}">{{ $cur }}</option>@endforeach</select>
                                </x-field>
                            </template>
                            <x-field label="Decimal places" for="field-decimals" class="w-32">
                                <select id="field-decimals" class="input" @change="fieldForm.format.decimals = +$event.target.value">
                                    <template x-for="n in 7" :key="n"><option :value="n - 1" x-text="n - 1" :selected="fieldForm.format?.decimals === n - 1"></option></template>
                                </select>
                            </x-field>
                            <div class="min-w-0 flex-1">
                                <p class="text-[13px] font-semibold text-fg-2">Example</p>
                                <p class="num mt-2.5 truncate text-[15px]" x-text="formatExample" aria-live="polite"></p>
                            </div>
                        </div>
                    </div>
                </template>
                <template x-if="fieldForm.type.endsWith('select')">
                    <fieldset>
                        <legend class="mb-1.5 text-[13px] font-semibold text-fg-2">Options</legend>
                        <ul class="flex flex-col gap-1.5">
                            <template x-for="(o, i) in fieldForm.options" :key="o.id">
                                <li class="flex items-center gap-2" :data-route="o.color">
                                    <x-popover class="shrink-0" panel-class="p-3">
                                        <x-slot:trigger>
                                            <button type="button" class="grid size-6 place-items-center rounded-full text-[oklch(0.2_0.01_225)]" style="background: var(--ink)" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Change the color of ' + (o.name || 'option ' + (i + 1))" title="Change color"><x-icon name="chevron-down" :size="14" /></button>
                                        </x-slot:trigger>
                                        <div role="menu" aria-label="Option color">
                                            <p class="mb-2 text-[13px] font-semibold">Color</p>
                                            <x-ink-grid value="o.color" pick="(c) => { o.color = c; close(); $root.querySelector('button').focus() }" />
                                        </div>
                                    </x-popover>
                                    <input data-option-input class="input" x-model="o.name" :aria-label="'Option ' + (i + 1)" placeholder="Option name" @keydown.enter.prevent="addOption()">
                                    <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="fieldForm.options.splice(i, 1)" :aria-label="'Remove option ' + (o.name || i + 1)" title="Remove option"><x-icon name="x" :size="14" /></button>
                                </li>
                            </template>
                        </ul>
                        <button type="button" class="btn btn-quiet btn-sm mt-2 -ml-2" @click="addOption()"><x-icon name="plus" :size="14" />Add an option</button>
                    </fieldset>
                </template>
                <p class="flex items-start gap-1.5 text-[12px] text-fg-3">
                    <x-icon name="lock" :size="13" class="mt-0.5" x-show="mode === 'my'" /><x-icon name="users" :size="13" class="mt-0.5" x-show="mode === 'project'" />
                    <span x-text="mode === 'my' ? 'Personal field: only you see it, on any task assigned to you.' : 'Project field: every member of the project sees it.'"></span>
                </p>
            </div>
            <div class="flex h-14 items-center gap-2 border-t border-line px-5">
                <template x-if="fieldForm.id && !fieldForm.system && !askDelete"><x-btn variant="danger" size="sm" icon="trash-2" @click="askDelete = true">Delete field</x-btn></template>
                <template x-if="fieldForm.id && askDelete">
                    <span class="flex items-center gap-2 text-[12px] text-fg-2">Clear it on every task?<x-btn variant="danger" size="sm" @click="deleteField()">Delete</x-btn><x-btn size="sm" @click="askDelete = false">Keep</x-btn></span>
                </template>
                <x-btn class="ml-auto" @click="fieldForm = null">Cancel</x-btn>
                <x-btn variant="primary" type="submit" x-show="fieldForm.tab === 'new'"><span x-text="fieldForm.id ? 'Save' : 'Create field'"></span></x-btn>
            </div>
        </form>
    </template>
</div>
@include('shared.field-access')
@include('shared.time-remove')
@include('shared.bulk-bar')
@include('shared.task-context-menu')
@include('shared.parent-picker-dialog')
@include('shared.doc-context-menu')
@include('shared.page-dialogs')
