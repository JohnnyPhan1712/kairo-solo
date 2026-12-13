{{-- Board: one card (`t` in column `g`). $cell: JS for the swimlane cell it is in (`null` without a subgroup); a drop or
     Move up / Move down works inside it and sets both fields. --}}
<article data-task-item class="board-card group/card row-hover flex cursor-pointer flex-col rounded-lg border border-line bg-panel" tabindex="0" :draggable="canOrder" @dragstart="drag = t.id" @dragend="drag = over = rowOver = null"
         @dragover.prevent="secDrag ? secAt($event, g.key, 'x') : (drag && (over = g.key, rowAt($event, t)))" @drop.prevent.stop="secDrag ? dropSection(g.key) : (drag && dropRow(t, g, {{ $cell }}))"
         :class="[cardClass, drag === t.id && 'opacity-50', sel.includes(t.id) && '!border-accent !bg-accent-soft', rowOver && rowOver.id === t.id && drag !== t.id && (rowOver.after ? 'shadow-[0_2px_0_var(--accent)]' : 'shadow-[0_-2px_0_var(--accent)]')]" @click.capture="modClick($event, t, false)" @click="$event.target.closest('button, input, [data-card-edit]') || rowClick($event, t, false)" data-longpress @contextmenu="taskMenuAt($event, t)" @keydown.enter="$event.target === $el && (panel = t.id)">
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
    {{-- Body: the fields Options > Show/hide fields keeps (cfg.board.fields), in its order --}}
    <div x-show="cardFields.some((c) => c.show && (c.key === 'project' || (c.field && cardValue(t, c.field).length)))" class="flex flex-wrap items-center gap-x-2 gap-y-1.5 text-[12px]">
        <template x-for="c in cardFields.filter((c) => c.show)" :key="c.key">
            <span class="contents">
                <span x-show="c.key === 'project' && t.project" class="inline-flex h-6 min-w-0 items-center gap-2 rounded-md bg-raised px-2" :data-route="$store.tasks.route(t.project)"><span class="dot-route shrink-0"></span><span class="truncate" x-text="$store.tasks.pname(t.project)"></span></span>
                <span x-show="c.key === 'project' && !t.project" class="inline-flex items-center gap-1.5 text-fg-2"><x-icon name="lock" :size="13" class="text-fg-3" />Only me</span>
                <template x-for="v in (c.field ? cardValue(t, c.field) : [])" :key="v.name">
                    <span :class="v.color ? 'opt' : 'text-fg-2 num'" :data-route="v.color || null" x-text="v.name" :title="c.label"></span>
                </template>
            </span>
        </template>
    </div>
    {{-- Footer: always the assignee and the due date, edited here without opening the panel; read-only for who cannot edit the task --}}
    <div class="flex min-h-6 items-center gap-1.5 text-[12px]">
        <div data-card-edit class="contents">
            <template x-if="t.project && $store.tasks.canRestore(t)">
                <x-popover panel-class="w-60 p-1">
                    <x-slot:trigger>
                        <button type="button" class="flex h-6 items-center rounded px-0.5 hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Assignee" :title="t.assignee || 'Unassigned'">
                            <x-avatar-js expr="t.assignee" :size="20" x-show="t.assignee" />
                            <span x-show="!t.assignee" class="inline-grid size-5 place-items-center rounded-full border border-dashed border-line-strong text-fg-3"><x-icon name="user" :size="11" /></span>
                        </button>
                    </x-slot:trigger>
                    <ul role="listbox" aria-label="Assignee">
                        <template x-for="n in $store.tasks.assignable(t.project)" :key="n">
                            <li><button type="button" role="option" :aria-selected="t.assignee === n" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="$store.tasks.setAssignee(t, n); close()">
                                <x-avatar-js expr="n" :size="20" /><span class="truncate" x-text="n"></span><span class="ml-auto text-accent" x-show="t.assignee === n"><x-icon name="check" :size="14" /></span></button></li>
                        </template>
                        <li><button type="button" role="option" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] text-fg-3 hover:bg-hover" @click="$store.tasks.setAssignee(t, ''); close()"><x-icon name="user" :size="16" />Unassigned</button></li>
                    </ul>
                </x-popover>
            </template>
            <template x-if="!(t.project && $store.tasks.canRestore(t)) && t.assignee">
                <span class="flex px-0.5" :title="t.assignee"><x-avatar-js expr="t.assignee" :size="20" /></span>
            </template>
            <template x-if="$store.tasks.canRestore(t)">
                <x-date-picker x-model="t.due" task="t" class="inline-block">
                    <x-slot:trigger>
                        <button type="button" class="flex h-6 items-center whitespace-nowrap rounded px-1 num hover:bg-hover" :class="$store.tasks.dueTone(t)" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Due date">
                            <span x-show="value" x-text="$store.tasks.fmtSpan(t)"></span>
                            <span x-show="!value" class="inline-grid size-5 place-items-center rounded-full border border-dashed border-line-strong text-fg-3"><x-icon name="calendar" :size="11" /></span>
                        </button>
                    </x-slot:trigger>
                </x-date-picker>
            </template>
            <template x-if="!$store.tasks.canRestore(t) && t.due">
                <span class="whitespace-nowrap px-1 num" :class="$store.tasks.dueTone(t)" x-text="$store.tasks.fmtSpan(t)"></span>
            </template>
        </div>
        {{-- Đợt 13 (như thẻ Board của Asana, không có lượt thích): số bình luận, số việc con `n ⛓ ▾` mở danh sách trong thẻ --}}
        <span x-show="t.comments.length || t.ncomments" class="ml-auto flex shrink-0 items-center gap-1 px-1 text-fg-3 num" :title="(t.comments.length || t.ncomments) + ' comments'">
            <span x-text="t.comments.length || t.ncomments"></span><x-icon name="message-circle" :size="13" />
        </span>
        <button type="button" class="flex shrink-0 items-center gap-0.5 rounded px-1 text-fg-3 num hover:bg-hover hover:text-fg-2" :class="!(t.comments.length || t.ncomments) && 'ml-auto'" x-show="t.subtasks.length"
                @click="toggle('subFlip', t.id)" :aria-expanded="boardSubsOpen(t)" :aria-label="t.subtasks.length + ' subtasks, ' + subCount(t) + ' done'" :title="subCount(t) + ' subtasks done'">
            <span x-text="t.subtasks.length"></span><x-icon name="git-branch" :size="13" /><x-icon name="chevron-down" :size="12" class="transition-transform" x-bind:class="boardSubsOpen(t) && 'rotate-180'" />
        </button>
    </div>
    {{-- Subtasks in the card: check, name (click to rename), due date (a calendar on hover when it has none) and assignee;
         "+ Add subtask" opens a "Write a task name" row with a date and a person. Only who can edit the task changes them. --}}
    <div x-show="t.subtasks.length && boardSubsOpen(t)" x-cloak class="-mx-1 border-t border-line pt-1" data-card-edit>
        <ul class="flex flex-col" :aria-label="'Subtasks of ' + t.title">
            <template x-for="s in subsShown(t)" :key="s.id">
                <li data-task-item class="group/sub flex h-7 min-w-0 items-center gap-1.5 rounded px-1 text-[12px] hover:bg-hover" x-data="{ ed: false }" @contextmenu.stop="const st = $store.tasks.get(s.id); st && taskMenuAt($event, st)">
                    <button type="button" class="shrink-0 hover:text-ok" :class="s.done ? 'text-ok' : 'text-fg-3'" @click="s.done = !s.done" :disabled="!$store.tasks.canRestore(t)" :aria-label="(s.done ? 'Mark as not done: ' : 'Mark complete: ') + s.title">
                        <span x-show="!s.done"><x-icon name="circle" :size="13" /></span><span x-show="s.done" x-cloak><x-icon name="circle-check" :size="13" /></span>
                    </button>
                    <span x-show="!ed" class="min-w-0 flex-1 truncate" :class="[s.done && 'text-fg-3 line-through', $store.tasks.canRestore(t) && 'cursor-text']" x-text="s.title" @click="$store.tasks.canRestore(t) && (ed = true, $nextTick(() => $refs.name.focus()))"></span>
                    <input x-ref="name" x-show="ed" x-cloak x-model.lazy="s.title" @keydown.enter.prevent="$el.blur()" @keydown.escape.stop="$el.blur()" @blur="ed = false" class="min-w-0 flex-1 rounded border border-accent bg-bg px-1 py-0 text-[12px] focus:outline-none" aria-label="Subtask title">
                    <template x-if="$store.tasks.canRestore(t)">
                        <x-date-picker x-model="s.due" :time="false" class="shrink-0">
                            <x-slot:trigger>
                                <button type="button" class="flex h-6 items-center rounded px-1 num hover:bg-panel" :class="value ? $store.tasks.dueTone({ due: s.due, status: s.done ? 'done' : 'todo' }) : 'text-fg-3 opacity-0 group-hover/sub:opacity-100 focus-visible:opacity-100'" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Subtask due date">
                                    <span x-show="value" x-text="$store.tasks.relDue(s.due)"></span><x-icon name="calendar" :size="12" x-show="!value" />
                                </button>
                            </x-slot:trigger>
                        </x-date-picker>
                    </template>
                    <span x-show="!$store.tasks.canRestore(t) && s.due" class="shrink-0 px-1 num" :class="$store.tasks.dueTone({ due: s.due, status: s.done ? 'done' : 'todo' })" x-text="$store.tasks.relDue(s.due)"></span>
                    <span x-show="s.assignee" class="shrink-0" :title="s.assignee"><x-avatar-js expr="s.assignee" :size="18" /></span>
                </li>
            </template>
        </ul>
        <div x-show="subsHidden(t)" class="flex h-7 items-center px-1">@include('shared.more-subs', ['t' => 't'])</div>
        <template x-if="$store.tasks.canRestore(t)">
            <div x-data="{ adding: false, title: '', due: '', who: '' }">
                <button type="button" x-show="!adding" class="flex h-7 w-full items-center gap-1.5 rounded px-1 text-[12px] text-fg-3 hover:bg-hover hover:text-fg-2" @click="adding = true; $nextTick(() => $refs.add.focus())"><x-icon name="plus" :size="13" />Add subtask</button>
                <form x-show="adding" x-cloak class="flex h-8 items-center gap-1 rounded-md border border-accent bg-bg px-1.5" @submit.prevent="$store.tasks.addSubtask(t, title, { due, assignee: who }); title = ''; due = ''; who = ''"
                      @keydown.escape.stop="adding = false; title = ''">
                    <input x-ref="add" x-model="title" placeholder="Write a task name" aria-label="Subtask name" autocomplete="off" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[12px] focus:outline-none focus:ring-0"
                           @blur="setTimeout(() => !$root.contains(document.activeElement) && !title.trim() && (adding = false), 150)">
                    <x-date-picker x-model="due" :time="false" class="shrink-0">
                        <x-slot:trigger>
                            <button type="button" class="flex h-6 items-center gap-1 rounded px-1 text-fg-3 num hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Due date of the new subtask">
                                <span x-show="value" class="text-fg-2" x-text="short"></span><span x-show="!value" class="inline-grid size-5 place-items-center rounded-full border border-dashed border-line-strong"><x-icon name="calendar" :size="11" /></span>
                            </button>
                        </x-slot:trigger>
                    </x-date-picker>
                    <x-popover panel-class="w-56 p-1" align="right" class="shrink-0">
                        <x-slot:trigger>
                            <button type="button" class="flex h-6 items-center rounded px-0.5 hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Assignee of the new subtask" :title="who || 'Assignee'">
                                <x-avatar-js expr="who" :size="20" x-show="who" />
                                <span x-show="!who" class="inline-grid size-5 place-items-center rounded-full border border-dashed border-line-strong text-fg-3"><x-icon name="user" :size="11" /></span>
                            </button>
                        </x-slot:trigger>
                        <ul role="listbox" aria-label="Assignee">
                            <template x-for="n in $store.tasks.assignable(t.project)" :key="n">
                                <li><button type="button" role="option" :aria-selected="who === n" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="who = n; close()"><x-avatar-js expr="n" :size="20" /><span class="truncate" x-text="n"></span></button></li>
                            </template>
                            <li><button type="button" role="option" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] text-fg-3 hover:bg-hover" @click="who = ''; close()"><x-icon name="user" :size="16" />Unassigned</button></li>
                        </ul>
                    </x-popover>
                </form>
            </div>
        </template>
    </div>
</article>
