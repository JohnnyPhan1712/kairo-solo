{{-- One row of the Planner board (planner/partials/board), `r` from buildDays: a task (t), a time block (t, id), an Inbox
     item (kind inbox) or a calendar event (event). Due rows ($due) show no length. A click on an event or an Inbox item opens
     its menu, like SP's planner (Open link, Convert to task, Hide; Convert to task, Open in Inbox). --}}
@php
    $due ??= false;
    $mi = 'flex h-9 w-full items-center gap-2.5 rounded-md px-2.5 text-left text-[13px] hover:bg-hover';
@endphp
<li class="relative flex items-start gap-2 rounded-md px-2 py-1.5 row-hover" :class="[canDrag(r) && 'cursor-grab active:cursor-grabbing', (r.event || r.kind === 'inbox') && 'cursor-pointer']"
    x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape.stop="menu = false"
    @click="(r.event || r.kind === 'inbox') && !$event.target.closest('[role=menu]') && (menu = !menu)"
    :draggable="canDrag(r) ? 'true' : 'false'" @dragstart="drag($event, r)">
    <span x-show="r.at" class="num w-[54px] shrink-0 pt-px text-[12px] text-fg-3" x-text="r.at"></span>
    <template x-if="r.t && !r.t.inbox"><x-task-check task="r.t" class="mt-px" /></template>
    <template x-if="r.kind === 'inbox'"><span class="mt-px text-fg-3"><x-icon name="inbox" :size="16" /></span></template>
    <template x-if="r.event"><span class="mt-px text-fg-3"><x-icon name="calendar" :size="16" /></span></template>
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
    {{-- The menu of an event or an Inbox item (Convert to task only for a deadline-like event, chốt Q1) --}}
    <template x-if="menu">
        <div role="menu" class="panel-slide absolute top-full left-8 z-40 mt-1 w-52 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]" :aria-label="(r.event || r.t).title">
            <template x-if="r.event">
                <div>
                    <a role="menuitem" x-show="r.event.url" :href="r.event.url" target="_blank" rel="noopener" class="{{ $mi }}" @click="menu = false"><x-icon name="external-link" :size="15" class="text-fg-3" />Open link</a>
                    <button type="button" role="menuitem" x-show="r.event.point" class="{{ $mi }}" @click="menu = false; $store.planner.convert(r.event)"><x-icon name="plus" :size="15" class="text-fg-3" />Convert to task</button>
                    <button type="button" role="menuitem" class="{{ $mi }}" @click="menu = false; $store.planner.hide(r.event, !r.event.hidden)">
                        <x-icon name="eye-off" :size="15" class="text-fg-3" x-show="!r.event.hidden" /><x-icon name="eye" :size="15" class="text-fg-3" x-show="r.event.hidden" /><span x-text="r.event.hidden ? 'Unhide' : 'Hide'"></span></button>
                </div>
            </template>
            <template x-if="r.kind === 'inbox'">
                <div>
                    <button type="button" role="menuitem" class="{{ $mi }}" @click="menu = false; $store.planner.convertInbox(r.t)"><x-icon name="plus" :size="15" class="text-fg-3" />Convert to task</button>
                    <a role="menuitem" href="{{ url('/inbox') }}" class="{{ $mi }}"><x-icon name="inbox" :size="15" class="text-fg-3" />Open in Inbox</a>
                </div>
            </template>
        </div>
    </template>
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
