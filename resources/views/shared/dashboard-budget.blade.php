{{-- Dashboard › Budget (BR07.03, DB1, DB4): chỉ Chủ dự án, khi Budget bật. Nằm trong dashTime (`b` là GET /projects/{project}/budget);
     tasks/view-budget.js. Biến $card, $head, $sub của shared/dashboard. --}}
@php
    $figure = 'flex min-w-0 flex-col';
    $value = 'mt-0.5 truncate text-[20px] max-md:text-[16px] leading-7 font-semibold num';
@endphp
<div class="mb-4 grid gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]" x-data="dashBudget()">
    <section class="{{ $card }} flex min-w-0 flex-col" aria-labelledby="dash-budget">
        <div class="px-5 pt-4 pb-3">
            <h2 id="dash-budget" class="{{ $head }}">Budget</h2>
            <p class="{{ $sub }}" x-text="time ? 'Time logged on this project. Only the project owner sees the budget.' : 'Time multiplied by each person\'s hourly rate. Only the project owner sees money.'"></p>
        </div>
        <div class="grid grid-cols-2 gap-x-6 gap-y-4 px-5 pt-1 md:grid-cols-4">
            <div class="{{ $figure }}"><span class="text-[12px] text-fg-3">Budget</span>
                <span x-show="b.total" class="{{ $value }}" x-text="b.total ? show(b.total) : ''"></span>
                <x-btn size="sm" variant="primary" x-show="!b.total" class="mt-1 self-start" @click="openBudgetSettings()">Set budget</x-btn></div>
            <div class="{{ $figure }}" :title="time ? 'Every task with an estimate, subtasks too, done or not' : 'Every task with an estimate and an assignee, subtasks too, done or not'"><span class="text-[12px] text-fg-3">Estimated</span>
                <span class="{{ $value }}" :class="b.total && +b.estimated > +b.total && 'text-danger'" x-text="show(b.estimated)"></span>
                <span x-show="b.total && +b.estimated > +b.total" class="text-[12px] text-danger">Over budget</span></div>
            <div class="{{ $figure }}" :title="{ all: 'All time logged on this project', billable: 'Billable time logged on this project', non_billable: 'Non-billable time logged on this project' }[b.entries]"><span class="text-[12px] text-fg-3" x-text="{ all: 'Actual', billable: 'Actual (billable)', non_billable: 'Actual (non-billable)' }[b.entries]"></span>
                <span class="{{ $value }}" :class="b.total && bar.left < 0 && 'text-danger'" x-text="show(b.actual)"></span>
                <span x-show="b.total" class="text-[12px] text-fg-3 num" x-text="bar.used + '% of budget'"></span></div>
            <div class="{{ $figure }}" x-show="b.total"><span class="text-[12px]" :class="bar.left < 0 ? 'text-danger' : 'text-fg-3'" x-text="bar.left < 0 ? 'Over budget' : 'Remaining'"></span>
                <span class="{{ $value }} flex items-center gap-1.5" :class="bar.left < 0 && 'text-danger'"><x-icon name="circle-alert" :size="16" class="shrink-0" x-show="bar.left < 0" /><span class="truncate" x-text="show(Math.abs(bar.left))"></span></span></div>
        </div>
        <div class="px-5 pt-5 pb-4">
            <div class="relative h-3 rounded-full bg-hover" role="img" :aria-label="'Actual ' + show(b.actual) + ', estimated ' + show(b.estimated) + (b.total ? ', budget ' + show(b.total) : '')">
                <span class="dash-grow-x absolute inset-y-0 left-0 bg-accent" :class="bar.over ? 'rounded-l-full' : 'rounded-full'" :style="{ width: bar.actual + '%' }"></span>
                <span x-show="bar.over" class="absolute inset-y-0 rounded-r-full bg-danger" :style="{ left: 'calc(' + bar.actual + '% + 2px)', width: 'calc(' + bar.over + '% - 2px)' }"></span>
                <span x-show="bar.limit !== null" class="absolute -inset-y-1.5 w-0.5 -translate-x-1/2 bg-danger ring-1 ring-panel" :style="{ left: bar.limit + '%' }"></span>
                <span x-show="bar.mark !== null" class="absolute -inset-y-1 w-0.5 -translate-x-1/2 rounded-full bg-fg ring-1 ring-panel" :style="{ left: 'min(' + bar.mark + '%, calc(100% - 1px))' }"></span>
            </div>
            <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-[12px] text-fg-2" aria-label="Legend">
                <li class="flex items-center gap-1.5"><span class="h-2 w-4 rounded-full bg-accent"></span>Actual</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-0.5 rounded-full bg-fg"></span>Estimated</li>
                <li x-show="bar.limit !== null" class="flex items-center gap-1.5"><span class="h-3 w-0.5 bg-danger"></span>Budget</li>
            </ul>
        </div>
        <ul x-show="missing.length || +b.elsewhere_minutes" class="mt-auto flex flex-col gap-1.5 border-t border-line px-5 py-3 text-[12px] text-fg-2">
            <template x-for="m in missing" :key="m.text">
                <li class="flex items-start gap-1.5"><x-icon name="triangle-alert" :size="14" class="mt-px shrink-0 text-warn" /><span><span x-text="m.text + '. '"></span><button type="button" class="text-accent-text hover:underline underline-offset-2" @click="m.go()" x-text="m.action"></button></span></li>
            </template>
            <li x-show="+b.elsewhere_minutes" class="flex items-start gap-1.5"><x-icon name="info" :size="14" class="mt-px shrink-0 text-fg-3" /><span x-text="show(b.elsewhere) + (time ? '' : ' (' + hours(b.elsewhere_minutes) + ')') + ' of Actual was logged on deleted or moved tasks.'"></span></li>
        </ul>
    </section>

    {{-- Cost over time: Actual cộng dồn, đường Budget --}}
    <section class="{{ $card }} min-w-0 p-5" aria-labelledby="dash-cost">
        <div class="flex flex-wrap items-start gap-x-6 gap-y-2">
            <div class="min-w-0 flex-1 basis-40"><h2 id="dash-cost" class="{{ $head }}" x-text="time ? 'Logged time' : 'Cost over time'"></h2>
                <p class="{{ $sub }}">Actual, added up day by day.</p></div>
            <ul class="flex items-center gap-4 pt-0.5 text-[12px] text-fg-2" aria-label="Legend">
                <li class="flex items-center gap-1.5"><span class="h-0.5 w-4 rounded-full bg-accent"></span>Actual</li>
                <li x-show="cost.limit !== null" class="flex items-center gap-1.5"><span class="w-4 border-t-2 border-dashed border-fg-3"></span>Budget</li>
            </ul>
        </div>
        <p x-show="!b.days.length" class="py-14 text-center text-[13px] text-fg-3">No time logged yet.</p>
        <div x-show="b.days.length">
            <div class="mt-5 flex">
                <div class="relative w-14 shrink-0 text-[11px] text-fg-3 num" aria-hidden="true">
                    <span class="absolute top-0 right-2 -translate-y-1/2" x-text="axis(cost.top, true)"></span>
                    <span class="absolute top-1/2 right-2 -translate-y-1/2" x-text="axis(cost.top / 2, true)"></span>
                    <span class="absolute right-2 bottom-0 translate-y-1/2">0</span>
                </div>
                <div class="relative h-40 flex-1 rounded-sm" tabindex="0" role="img" :aria-label="'Actual today: ' + show(b.actual) + '. Use the arrow keys for each day.'"
                     @pointermove="tip = Math.max(0, Math.min(cost.n - 1, Math.round((($event.clientX - $el.getBoundingClientRect().left) / $el.clientWidth) * (cost.n - 1))))"
                     @pointerleave="tip = null" @focus="tip = cost.n - 1" @blur="tip = null"
                     @keydown.left.prevent="tip = Math.max(0, (tip ?? cost.n) - 1)" @keydown.right.prevent="tip = Math.min(cost.n - 1, (tip ?? -1) + 1)">
                    <div class="absolute inset-x-0 top-0 border-t border-line"></div>
                    <div class="absolute inset-x-0 top-1/2 border-t border-line"></div>
                    <div class="absolute inset-x-0 bottom-0 border-t border-line-strong"></div>
                    <svg class="dash-draw absolute inset-0 size-full overflow-visible" :view-box.camel="'0 0 ' + (cost.n - 1) + ' 100'" preserveAspectRatio="none" aria-hidden="true">
                        <path :d="cost.area" class="fill-accent/15" />
                        <path :d="cost.line" class="fill-none stroke-accent" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                    </svg>
                    <div x-show="cost.limit !== null" class="absolute inset-x-0 -translate-y-1/2 border-t-2 border-dashed border-fg-3" :style="{ top: cost.limit + '%' }"></div>
                    <template x-if="tip !== null && cost.points[tip]">
                        <div class="pointer-events-none absolute inset-y-0" :style="{ left: (tip / (cost.n - 1)) * 100 + '%' }">
                            <div class="absolute inset-y-0 w-px -translate-x-1/2 bg-line-strong"></div>
                            <span class="absolute size-2.5 -translate-1/2 rounded-full bg-accent ring-2 ring-panel" :style="{ top: (1 - cost.points[tip].cost / cost.top) * 100 + '%' }"></span>
                            <div class="absolute top-0 rounded-md border border-line-strong bg-raised px-3 py-2 text-[12px] whitespace-nowrap shadow-[0_12px_28px_-10px_var(--shade)]" :class="tip > cost.n / 2 ? 'right-3' : 'left-3'">
                                <p class="text-fg-3" x-text="tip === cost.n - 1 ? 'Today' : $store.tasks.fmtDue(cost.points[tip].day)"></p>
                                <p class="font-semibold num" x-text="axis(cost.points[tip].cost)"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
            <div class="mt-2 ml-14 flex justify-between text-[11px] text-fg-3 num" aria-hidden="true">
                <template x-for="i in cost.ticks" :key="i"><span x-text="i === cost.n - 1 ? 'Today' : $store.tasks.fmtDue(cost.points[i].day)"></span></template>
            </div>
            <table class="sr-only">
                <caption x-text="time ? 'Time logged, by day' : 'Cost of the time logged, by day'"></caption>
                <thead><tr><th scope="col">Day</th><th scope="col" x-text="time ? 'Time' : 'Cost'"></th></tr></thead>
                <tbody><template x-for="d in b.days" :key="d.day"><tr><th scope="row" x-text="$store.tasks.fmtDue(d.day)"></th><td x-text="show(d.cost)"></td></tr></template></tbody>
            </table>
        </div>
    </section>
</div>
