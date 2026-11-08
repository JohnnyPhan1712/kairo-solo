{{-- One row of the Planner board (planner/partials/board), `r` from buildDays: a task (t), a time block (t, id), an Inbox
     item (kind inbox: only to look at, Convert sends it to My tasks) or a calendar event (event). Due rows ($due) show no length. --}}
@php $due ??= false; @endphp
<li class="flex items-start gap-2 rounded-md px-2 py-1.5 row-hover" :class="canDrag(r) && 'cursor-grab active:cursor-grabbing'"
    :draggable="canDrag(r) ? 'true' : 'false'" @dragstart="drag($event, r)">
    <span x-show="r.at" class="num w-[54px] shrink-0 pt-px text-[12px] text-fg-3" x-text="r.at"></span>
    <template x-if="r.t && !r.t.inbox"><x-task-check task="r.t" class="mt-px" /></template>
    <template x-if="r.kind === 'inbox'"><span class="mt-px text-fg-3"><x-icon name="inbox" :size="16" /></span></template>
    {{-- A calendar event: its menu instead of a check (Convert to task only for a deadline) --}}
    <template x-if="r.event">
        <x-popover panel-class="w-48 p-1">
            <x-slot:trigger>
                <button type="button" class="mt-px text-fg-3 hover:text-fg" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Options for the calendar event ' + r.event.title">
                    <x-icon name="calendar" :size="16" />
                </button>
            </x-slot:trigger>
            <div role="menu" :aria-label="r.event.title">
                <button type="button" role="menuitem" x-show="r.event.point" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="close(); $store.planner.convert(r.event)">
                    <x-icon name="arrow-up-right" :size="14" />Convert to task</button>
                <button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="close(); $store.planner.hide(r.event, !r.event.hidden)">
                    <x-icon name="eye-off" :size="14" x-show="!r.event.hidden" /><x-icon name="eye" :size="14" x-show="r.event.hidden" /><span x-text="r.event.hidden ? 'Unhide' : 'Hide'"></span></button>
            </div>
        </x-popover>
    </template>
    <div class="min-w-0 flex-1">
        <template x-if="r.kind === 'inbox'">
            <p class="truncate text-[13px] font-semibold" x-text="r.t.title" :title="[r.t.title, r.t.sender && ('From: ' + r.t.sender), r.t.description].filter(Boolean).join('\n')"></p>
        </template>
        <template x-if="r.t && !r.t.inbox">
            <button type="button" class="block max-w-full truncate text-left text-[13px] font-semibold hover:underline underline-offset-2" :class="r.t.status === 'done' && 'line-through text-fg-3'"
                    x-text="r.t.title" @click="panel = r.t.id; drawer = false" :title="'Open ' + r.t.title"></button>
        </template>
        <template x-if="r.event">
            <p class="truncate text-[13px] text-fg-2" :class="r.event.hidden && 'opacity-60'" x-text="r.event.title"
               :title="[r.event.title, r.event.source, r.event.course && ('Course: ' + r.event.course), r.event.location && ('Location: ' + r.event.location), r.event.url && ('Link: ' + r.event.url), r.event.organizer && ('Organizer: ' + r.event.organizer), r.event.attendees && ('Attendees: ' + r.event.attendees), r.event.description && ('Description: ' + r.event.description)].filter(Boolean).join('\n')"></p>
        </template>
        <div class="mt-1 flex flex-wrap items-center gap-1">
            <template x-if="r.t">
                <span class="contents">
                    <template x-if="!r.t.inbox"><span class="chip-route !inline-block max-w-[160px] truncate leading-5" :data-route="$store.tasks.route(r.t.project)" x-text="r.t.project ? $store.tasks.pname(r.t.project) : 'My tasks'"></span></template>
                    <span x-show="r.t.source === 'ics' || r.t.calendar" class="badge">Calendar</span>
                    <span x-show="r.t.inbox" class="badge">Inbox</span>
                    <span x-show="r.missed" class="badge badge-danger">Missed</span>
                    <span x-show="r.late" class="badge badge-danger" title="This plan ends after the due date">After due</span>
                    @if ($due)
                        <span x-show="r.t.planned || ($store.tasks.plan(r.t).label && !$store.tasks.plan(r.t).missed)" class="badge badge-accent"
                              x-text="$store.tasks.plan(r.t).label && !$store.tasks.plan(r.t).missed ? 'Planned ' + $store.tasks.plan(r.t).label : 'Planned ' + $store.tasks.fmtDue(r.t.planned)"></span>
                    @endif
                </span>
            </template>
            <template x-if="r.event">
                <span class="contents">
                    <span class="chip-route" :data-route="r.event.route" x-text="r.event.code"></span>
                    <span x-show="r.event.hidden" class="badge">Hidden</span>
                </span>
            </template>
        </div>
    </div>
    <button type="button" x-show="r.kind === 'inbox'" class="btn btn-quiet btn-sm shrink-0" @click="$store.planner.convertInbox(r.t)"
            :aria-label="'Convert ' + r.t?.title + ' to a task in My tasks'"><x-icon name="arrow-up-right" :size="14" />Convert</button>
    @unless ($due)
        {{-- The length: a task's estimate or a block's length, typed as 45m or 1h 15m --}}
        <template x-if="edit === r.key">
            <input x-init="$nextTick(() => $el.select())" x-model="len" class="input !h-7 w-20 !px-1.5 text-[12px]" aria-label="Length, for example 45m or 1h 15m"
                   @keydown.enter.prevent="saveLen(r)" @keydown.escape.stop="edit = null" @blur="saveLen(r)">
        </template>
        <template x-if="edit !== r.key">
            <span class="contents">
                <button type="button" x-show="(r.kind === 'task' && !r.missed) || (r.kind === 'block' && r.id)" class="num shrink-0 rounded px-1 text-[12px] text-fg-2 hover:bg-hover"
                        @click="editLen(r)" x-text="fmt(r.mins) || '–'" :aria-label="(r.kind === 'block' ? 'Block length ' : 'Estimate ') + (fmt(r.mins) || 'not set') + '. Change it'"></button>
                <span x-show="r.kind === 'busy' || r.missed" class="num shrink-0 px-1 text-[12px] text-fg-3" x-text="fmt(r.mins)"></span>
            </span>
        </template>
    @endunless
</li>
