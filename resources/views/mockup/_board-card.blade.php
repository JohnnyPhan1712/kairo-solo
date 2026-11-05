{{-- Board: one card (`t` in column `g`). $cell: JS for the swimlane cell it is in (`null` without a subgroup); a drop or
     Move up / Move down works inside it and sets both fields. --}}
<article class="group/card row-hover flex cursor-pointer flex-col rounded-lg border border-line bg-panel" tabindex="0" :draggable="canOrder" @dragstart="drag = t.id" @dragend="drag = over = rowOver = null"
         @dragover.prevent="drag && (over = g.key, rowAt($event, t))" @drop.prevent.stop="dropRow(t, g, {{ $cell }})"
         :class="[cardClass, drag === t.id && 'opacity-50', rowOver && rowOver.id === t.id && drag !== t.id && (rowOver.after ? 'shadow-[0_2px_0_var(--accent)]' : 'shadow-[0_-2px_0_var(--accent)]')]" @click="if (!$event.target.closest('button')) panel = t.id" @keydown.enter="panel = t.id">
    <div class="flex items-start gap-2">
        <x-task-check class="mt-px" />
        <p class="min-w-0 font-medium leading-snug" :class="[t.status === 'done' && 'text-fg-3 line-through', board.wrapTaskName ? '[overflow-wrap:anywhere]' : 'truncate']" x-text="t.title" :title="board.wrapTaskName ? null : t.title"></p>

        <x-popover panel-class="w-44 p-1" align="right" class="-mr-1.5 ml-auto shrink-0" x-show="canOrder">
            <x-slot:trigger>
                <button type="button" data-grip x-bind:data-grip="t.id" class="grid h-6 w-5 cursor-grab place-items-center rounded text-fg-3 opacity-0 hover:bg-hover hover:text-fg focus-visible:opacity-100 group-hover/card:opacity-100" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Reorder ' + t.title" title="Drag to reorder, or click for Move up / Move down"><x-icon name="grip-vertical" :size="14" /></button>
            </x-slot:trigger>
            <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover" @click="moveBy(t, {{ $cell }} || g, -1); close()"><x-icon name="arrow-up" :size="15" class="text-fg-3" />Move up</button>
            <button type="button" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover" @click="moveBy(t, {{ $cell }} || g, 1); close()"><x-icon name="arrow-down" :size="15" class="text-fg-3" />Move down</button>
        </x-popover>
    </div>
    {{-- The fields Options > Show/hide fields keeps (cfg.board.fields), in its order; then the subtasks --}}
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1.5 text-[12px]">
        <template x-for="c in cardFields.filter((c) => c.show)" :key="c.key">
            <span class="contents">
                <span x-show="c.key === 'project' && t.project" class="inline-flex h-6 min-w-0 items-center gap-2 rounded-md bg-raised px-2" :data-route="$store.tasks.route(t.project)"><span class="dot-route shrink-0"></span><span class="truncate" x-text="$store.tasks.pname(t.project)"></span></span>
                <span x-show="c.key === 'project' && !t.project" class="inline-flex items-center gap-1.5 text-fg-2"><x-icon name="lock" :size="13" class="text-fg-3" />Only me</span>
                <span x-show="c.key === 'due' && t.due" class="shrink-0 whitespace-nowrap num" :class="$store.tasks.isOverdue(t) ? 'text-danger' : 'text-fg-2'" x-text="$store.tasks.fmtSpan(t)"></span>
                <span x-show="c.key === 'assignee' && (t.assignee || t.pending)" class="inline-flex items-center gap-1.5"><x-avatar-js expr="t.assignee" :size="20" class="ring-2 ring-panel" x-show="t.assignee" /><x-pending-badge show="t.pending" /></span>
                <template x-for="v in (c.field ? cardValue(t, c.field) : [])" :key="v.name">
                    <span :class="v.color ? 'opt' : 'text-fg-2 num'" :data-route="v.color || null" x-text="v.name" :title="c.label"></span>
                </template>
            </span>
        </template>
        <button type="button" x-show="t.subtasks.length" class="ml-auto flex shrink-0 items-center gap-1 rounded px-1 text-fg-3 num hover:bg-hover hover:text-fg-2" @click="toggle('subFlip', t.id)" :aria-expanded="boardSubsOpen(t)" :title="subCount(t) + ' subtasks done'"><span x-text="subCount(t)"></span><x-icon name="list-checks" :size="13" /></button>
    </div>
    {{-- Subtasks: Expanded lists them on the card, each with its own check --}}
    <ul x-show="t.subtasks.length && boardSubsOpen(t)" x-cloak class="-mx-1 flex flex-col border-t border-line pt-1" :aria-label="'Subtasks of ' + t.title">
        <template x-for="s in t.subtasks" :key="s.id">
            <li class="flex min-w-0 items-center gap-1.5 rounded px-1 py-0.5 text-[12px]">
                <button type="button" class="shrink-0 hover:text-ok" :class="s.done ? 'text-ok' : 'text-fg-3'" @click="s.done = !s.done" :aria-label="(s.done ? 'Mark as not done: ' : 'Mark complete: ') + s.title">
                    <span x-show="!s.done"><x-icon name="circle" :size="13" /></span><span x-show="s.done" x-cloak><x-icon name="circle-check" :size="13" /></span>
                </button>
                <span class="truncate" :class="s.done && 'text-fg-3 line-through'" x-text="s.title"></span>
            </li>
        </template>
    </ul>
</article>
