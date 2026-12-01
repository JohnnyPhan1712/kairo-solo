{{-- One task card of the tray (unscheduled.blade.php): Unscheduled rows and, on Schedule, the "From previous days" rows. Alpine `t`. --}}
            <li draggable="true" :data-task="t.id" :data-title="t.title" :data-chip="t.project" :data-route="$store.tasks.route(t.project)"
                @if ($board) @dragstart="drag($event, { kind: 'task', t })" @dragend="dragTask = null; over = null" @endif
                class="group relative flex items-start gap-2 {{ $late ?? false ? 'border-l-2 border-l-warn' : '' }} border-b border-line/60 px-2 py-2 row-hover cursor-grab active:cursor-grabbing select-none">
                <x-task-check task="t" class="mt-px" />
                <div class="min-w-0 flex-1">
                    <button type="button" class="block max-w-full text-left text-[13px] font-medium leading-snug [overflow-wrap:anywhere] hover:underline underline-offset-2"
                            x-text="t.title" @click="panel = t.id; drawer = false" :title="'Open ' + t.title"></button>
                    <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[11px] text-fg-3">
                        <span x-show="t.project" class="inline-flex min-w-0 max-w-[150px] items-center gap-1" :data-route="$store.tasks.route(t.project)"><span class="size-1.5 shrink-0 rounded-full bg-[var(--ink)]"></span><span class="truncate" x-text="$store.tasks.pname(t.project)"></span></span>
                        <span x-show="t.calendarName" class="inline-flex min-w-0 max-w-[150px] items-center gap-1"><x-icon name="calendar" :size="11" class="shrink-0" /><span class="truncate" x-text="t.calendarName"></span></span>
                        <span x-show="!t.project" class="inline-flex items-center gap-1"><x-icon name="list-checks" :size="11" />My tasks</span>
                        <span x-show="t.due" class="num inline-flex items-center gap-1" :class="$store.tasks.isOverdue(t) && 'text-danger'"><x-icon name="flag" :size="11" /><span x-text="$store.tasks.fmtDue(t.due)"></span></span>
                    </div>
                </div>
                <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0 opacity-60 group-hover:opacity-100 focus-visible:opacity-100" @click="$store.planner.planToday(t)" :aria-label="'Plan “' + t.title + '” for today'" title="Plan for today"><x-icon name="calendar-plus" :size="15" /></button>
            </li>
