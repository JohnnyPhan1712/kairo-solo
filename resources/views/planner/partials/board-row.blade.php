{{-- One row of the Planner board (planner/partials/board), `r` from buildDays: a task (t), a time block (t, id) or a calendar
     event (event). Every task row shows its estimate (Due rows too). A click on an event opens its menu, like SP's planner
     (Open link, Convert to task, Hide). --}}
@php
    $due ??= false;
    $mi = 'flex h-9 w-full items-center gap-2.5 rounded-md px-2.5 text-left text-[13px] hover:bg-hover';
@endphp
<li class="relative flex items-start gap-2 border-b border-line/60 px-2 py-2 row-hover" :class="[canDrag(r) && 'cursor-grab active:cursor-grabbing', r.event && 'cursor-pointer', r.t?.status === 'done' && 'opacity-60']"
    x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape.stop="menu = false"
    @click="r.event && !$event.target.closest('[role=menu]') && (menu = !menu)"
    :draggable="canDrag(r) ? 'true' : 'false'" @dragstart="drag($event, r)">
    <span x-show="r.at" class="num w-[52px] shrink-0 pt-0.5 text-[11px] text-fg-3" x-text="r.at"></span>
    <template x-if="r.t"><x-task-check task="r.t" class="mt-px" /></template>
    <template x-if="r.event"><span class="mt-px text-fg-3"><x-icon name="calendar" :size="16" /></span></template>
    <div class="min-w-0 flex-1">
        <template x-if="r.t">
            <button type="button" class="block max-w-full text-left text-[13px] font-medium leading-snug [overflow-wrap:anywhere] hover:underline underline-offset-2" :class="r.t.status === 'done' && 'line-through text-fg-3'"
                    x-text="r.t.title" @click="panel = r.t.id; drawer = false" :title="'Open ' + r.t.title"></button>
        </template>
        <template x-if="r.event">
            <p class="text-[13px] leading-snug text-fg-2 [overflow-wrap:anywhere]" :class="r.event.hidden && 'opacity-60'" x-text="r.event.title"
               :title="[r.event.title, r.event.source, r.event.course && ('Course: ' + r.event.course), r.event.location && ('Location: ' + r.event.location), r.event.url && ('Link: ' + r.event.url), r.event.organizer && ('Organizer: ' + r.event.organizer), r.event.attendees && ('Attendees: ' + r.event.attendees), r.event.description && ('Description: ' + r.event.description)].filter(Boolean).join('\n')"></p>
        </template>
        {{-- Nhãn kiểu Super Productivity: chữ nhỏ mờ kèm icon (dự án: chấm màu + tên; việc cá nhân không ghi gì), không huy hiệu màu --}}
        <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[11px] text-fg-3">
            <template x-if="r.t">
                <span class="contents">
                    <span x-show="r.t.project" class="inline-flex min-w-0 max-w-[150px] items-center gap-1" :data-route="$store.tasks.route(r.t.project)"><span class="size-1.5 shrink-0 rounded-full bg-[var(--ink)]"></span><span class="truncate" x-text="$store.tasks.pname(r.t.project)"></span></span>
                    {{-- Nhãn nơi đến (2026-11-13): tên lịch nguồn, rồi My tasks; không còn chữ "Calendar" chung --}}
                    <span x-show="r.t.calendarName" class="inline-flex min-w-0 max-w-[150px] items-center gap-1"><x-icon name="calendar" :size="11" class="shrink-0" /><span class="truncate" x-text="r.t.calendarName"></span></span>
                    <span x-show="!r.t.project" class="inline-flex items-center gap-1"><x-icon name="list-checks" :size="11" />My tasks</span>
                    <span x-show="r.missed" class="inline-flex items-center gap-1 text-danger"><x-icon name="calendar-x" :size="11" />Missed</span>
                    <span x-show="r.late" class="inline-flex items-center gap-1 text-danger" title="This plan ends after the due date"><x-icon name="flag" :size="11" />After due</span>
                    @if ($due)
                        <span x-show="r.t.planned || ($store.tasks.plan(r.t).label && !$store.tasks.plan(r.t).missed)" class="inline-flex items-center gap-1 text-accent-text"
                              x-text="$store.tasks.plan(r.t).label && !$store.tasks.plan(r.t).missed ? 'Planned ' + $store.tasks.plan(r.t).label : 'Planned ' + $store.tasks.fmtDue(r.t.planned)"></span>
                    @endif
                </span>
            </template>
            <template x-if="r.event">
                <span class="contents">
                    <span class="inline-flex min-w-0 max-w-[180px] items-center gap-1" :data-route="r.event.route"><span class="size-1.5 shrink-0 rounded-full bg-[var(--ink)]"></span><span class="truncate" x-text="r.event.source"></span></span>
                    <span x-show="r.event.hidden" class="inline-flex items-center gap-1"><x-icon name="eye-off" :size="11" />Hidden</span>
                </span>
            </template>
        </div>
    </div>
    {{-- The menu of an event (2026-11-19: only events of a Task calendar can be converted) --}}
    <template x-if="menu">
        <div role="menu" class="panel-slide absolute top-full left-8 z-40 mt-1 w-52 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]" :aria-label="r.event.title">
            <template x-if="r.event">
                <div>
                    <a role="menuitem" x-show="r.event.url" :href="r.event.url" target="_blank" rel="noopener" class="{{ $mi }}" @click="menu = false"><x-icon name="external-link" :size="15" class="text-fg-3" />Open link</a>
                    <button type="button" role="menuitem" x-show="!r.event.converted && r.event.convertible" class="{{ $mi }}" @click="menu = false; $store.planner.convert(r.event)"><x-icon name="plus" :size="15" class="text-fg-3" />Convert to task</button>
                    <button type="button" role="menuitem" class="{{ $mi }}" @click="menu = false; $store.planner.hide(r.event, !r.event.hidden)">
                        <x-icon name="eye-off" :size="15" class="text-fg-3" x-show="!r.event.hidden" /><x-icon name="eye" :size="15" class="text-fg-3" x-show="r.event.hidden" /><span x-text="r.event.hidden ? 'Unhide' : 'Hide'"></span></button>
                </div>
            </template>
        </div>
    </template>
    {{-- Độ dài, như SP: mọi dòng việc hiện ước lượng của việc (sửa được khi còn mở, kể cả dòng Missed và dòng hạn), khối giờ
         hiện độ dài khối, sự kiện bận chỉ xem; chưa ước lượng thì "–" (Schedule tính 1h). Gõ 45m hoặc 1h 15m. --}}
    <template x-if="edit === r.key">
        <input x-init="$nextTick(() => $el.select())" x-model="len" class="input !h-7 w-20 !px-1.5 text-[12px]" aria-label="Length, for example 45m or 1h 15m"
               @keydown.enter.prevent="saveLen(r)" @keydown.escape.stop="edit = null" @blur="saveLen(r)">
    </template>
    <template x-if="edit !== r.key">
        <span class="contents">
            {{-- Đợt 17: dòng việc mở đúng popup Estimate của panel; khối giờ vẫn gõ độ dài tại chỗ --}}
            <template x-if="lenEditable(r) && r.kind === 'task'">
                <x-estimate-picker task="r.t" class="shrink-0">
                    <x-slot:trigger>
                        <button type="button" class="num rounded px-1 pt-0.5 text-[13px] hover:bg-hover" :class="r.t.estimate ? 'text-fg-2' : 'text-fg-3'" @click.stop="toggle(); $nextTick(() => $refs.estIn?.select())"
                                :aria-expanded="open" aria-haspopup="dialog" x-text="fmt(r.t.estimate) || '–'" :aria-label="'Estimate ' + (fmt(r.t.estimate) || 'not set') + '. Change it'"></button>
                    </x-slot:trigger>
                </x-estimate-picker>
            </template>
            <button type="button" x-show="lenEditable(r) && r.kind !== 'task'" class="num shrink-0 rounded px-1 pt-0.5 text-[13px] hover:bg-hover" :class="lenOf(r) ? 'text-fg-2' : 'text-fg-3'"
                    @click="editLen(r)" x-text="fmt(lenOf(r)) || '–'" :aria-label="(r.kind === 'block' ? 'Block length ' : 'Estimate ') + (fmt(lenOf(r)) || 'not set') + '. Change it'"></button>
            <span x-show="!lenEditable(r) && lenOf(r)" class="num shrink-0 px-1 pt-0.5 text-[13px] text-fg-3" x-text="fmt(lenOf(r))"></span>
        </span>
    </template>
</li>
