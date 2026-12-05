{{-- WORKLOAD (BR05.02, như tab Workload của Asana): lưới theo ngày (hoặc tuần, tháng), cuối tuần tô nền khác, chấm và vạch ở hôm nay;
     Total hours, mỗi người một hàng vẽ dạng vùng có số giờ trên đỉnh (phần vượt sức chứa tô đỏ), Unassigned; mở hàng để xem việc.
     Thanh công cụ ở task-view + workload-tools; số liệu ở tasks/view-workload.js. Nằm trong taskView. --}}
@php
    // Một hàng số: vùng tải, đường so sánh, nhãn. $r là hàng, $hover có hộp số liệu khi rê
    $chart = fn (string $r, bool $hover = true) => <<<HTML
        <span class="sr-only" x-text="{$r}.text || 'No work in these dates'"></span>
        <svg class="absolute left-0 top-0" :width="wlGrid.width" height="48" aria-hidden="true">
            <path :d="{$r}.area" fill="color-mix(in oklch, var(--accent) 22%, transparent)" stroke="var(--accent)" stroke-opacity=".7" vector-effect="non-scaling-stroke" />
            <path :d="{$r}.line" fill="none" stroke="var(--fg-2)" stroke-dasharray="3 3" />
        </svg>
        <template x-for="m in {$r}.marks" :key="m.i">
            <div class="absolute top-0 h-12" :style="`left:\${m.x}px;width:\${m.w}px`" aria-hidden="true"
        HTML.($hover ? " @mouseenter=\"wlHover(\$event, {$r}, m.i)\" @mouseleave=\"wlTip = null\"" : '').<<<'HTML'
        >
                <span x-show="m.over" class="absolute bg-[color-mix(in_oklch,var(--danger)_45%,transparent)]" :style="`left:${m.pad}px;right:${m.pad}px;top:${m.oy}px;height:${m.oh}px`"></span>
                <span class="num absolute inset-x-0 text-center text-[12px] leading-none whitespace-nowrap" :class="m.over ? 'font-semibold text-danger' : 'text-fg-2'" :style="`top:${m.y - 10}px`" x-text="m.text"></span>
            </div>
        </template>
        HTML;
    $left = 'sticky left-0 z-20 flex w-80 shrink-0 items-center gap-2 border-r border-line bg-bg pl-6 pr-3 text-[13px] max-md:w-44 max-md:pl-4';
@endphp
<template x-if="type === 'workload'">
    <div class="flex min-h-0 flex-1">
        <div class="flex min-h-0 min-w-0 flex-1 flex-col">
            <p x-show="wlError" x-cloak role="alert" class="px-6 py-3 text-[13px]"><span x-text="wlError"></span> <button type="button" class="text-accent-text hover:underline" @click="wlLoad()">Try again</button></p>
            <p x-show="!wlGrid && !wlError" class="px-6 py-8 text-[13px] text-fg-3" aria-busy="true">Loading…</p>
            <div x-ref="wl" class="min-h-0 flex-1 overflow-auto" @scroll.passive="wlScrolled()" role="region" aria-label="Workload by person" tabindex="0">
                <template x-if="wlGrid">
                    <div class="relative flex min-h-full w-max flex-col" :class="wlStale && 'opacity-60'" :aria-busy="wlStale" :style="`--wl-w:${wlGrid.width}px`">
                        {{-- Tiêu đề: tháng (hoặc năm) trên, ngày dưới; chấm ở hôm nay --}}
                        <div class="sticky top-0 z-30 flex h-[3.75rem] shrink-0 border-b border-line bg-bg">
                            <div data-wl-left class="{{ $left }}"><span class="sr-only">Person</span></div>
                            <div class="relative w-[var(--wl-w)] shrink-0 text-[12px]">
                                <template x-for="h in wlGrid.heads" :key="h.key">
                                    <div class="absolute top-1.5 h-5 border-l border-line text-fg-3" :style="`left:${h.x}px;width:${h.w}px`"><span class="sticky left-80 inline-block pl-2 max-md:left-44" x-text="h.label"></span></div>
                                </template>
                                <template x-for="c in wlGrid.cols" :key="c.n">
                                    <span class="num absolute bottom-0 flex h-8 items-center" :class="[c.len === 1 ? 'justify-center' : 'pl-1', c.weekend ? 'rounded-t bg-[color-mix(in_oklch,var(--fg)_5%,transparent)] text-fg-3' : 'text-fg']" :style="`left:${c.x}px;width:${c.w}px`" :aria-label="c.name" :aria-current="wlToday >= c.n && wlToday < c.n + c.len ? 'date' : null" x-text="c.label"></span>
                                </template>
                                <span class="absolute -bottom-1 size-2 -translate-x-1/2 rounded-full bg-accent" :style="`left:${(wlToday - wlFrom + 0.5) * wlGrid.px}px`" aria-hidden="true"></span>
                            </div>
                        </div>
                        {{-- Nền: cuối tuần, vạch đầu cột (Weeks, Months), vạch hôm nay --}}
                        <div class="pointer-events-none absolute bottom-0 right-0 top-[3.75rem]" :style="`width:${wlGrid.width}px`" aria-hidden="true" data-wl-bg>
                            <template x-for="x in wlGrid.weekends" :key="x"><span class="absolute inset-y-0 bg-[color-mix(in_oklch,var(--fg)_5%,transparent)]" :style="`left:${x}px;width:${2 * wlGrid.px}px`"></span></template>
                            <template x-for="c in wlGrid.cols.filter((c) => c.len > 1)" :key="c.n"><span class="absolute inset-y-0 border-l border-line" :style="`left:${c.x}px`"></span></template>
                            <span class="absolute inset-y-0 w-px bg-accent" :style="`left:${(wlToday - wlFrom + 0.5) * wlGrid.px}px`"></span>
                        </div>
                        <div class="relative flex h-12 border-b border-line">
                            <div class="{{ $left }}"><span class="grid size-6 shrink-0 place-items-center rounded-full border border-line bg-raised text-fg-2"><x-icon name="hourglass" :size="13" /></span><span x-text="wlGrid.total.name"></span></div>
                            <div class="relative w-[var(--wl-w)] shrink-0 overflow-hidden">{!! $chart('wlGrid.total') !!}</div>
                        </div>
                        <template x-if="wlGrid.cost">
                            <div class="relative flex h-12 border-b border-line">
                                <div class="{{ $left }}"><span class="grid size-6 shrink-0 place-items-center rounded-full border border-line bg-raised text-fg-2"><x-icon name="wallet" :size="13" /></span>Total cost</div>
                                <div class="relative w-[var(--wl-w)] shrink-0 overflow-hidden">{!! $chart('wlGrid.cost', false) !!}</div>
                            </div>
                        </template>
                        <template x-for="r in wlGrid.rows" :key="r.key">
                            <div>
                                <template x-if="r.key === 'none' && adding === '_top'">
                                    <div class="relative flex h-11 border-b border-line"><div class="{{ $left }} !w-auto min-w-80"><input data-add-input class="input h-8 w-72" x-model="draft" placeholder="Task name, due today" aria-label="Task name" maxlength="255" @keydown.enter.prevent="wlAdd()" @keydown.escape.stop="adding = null; draft = ''" @blur="wlAdd()"></div></div>
                                </template>
                                <div class="relative flex h-12 border-b border-line">
                                    <div class="{{ $left }} !pl-1.5">
                                        <button type="button" class="flex min-w-0 flex-1 items-center gap-2 text-left" @click="wlOpen[r.key] = !wlOpen[r.key]" :aria-expanded="!!wlOpen[r.key]">
                                            <x-icon name="chevron-right" :size="14" class="shrink-0 text-fg-3 transition-transform" x-bind:class="wlOpen[r.key] && 'rotate-90'" />
                                            <template x-if="r.id"><x-avatar-js expr="r.name" :size="24" /></template>
                                            <span class="truncate font-semibold" x-text="r.name"></span>
                                        </button>
                                        <template x-if="wlGrid.cost && r.id && r.rate === null"><span class="shrink-0 text-warn" title="No hourly rate, not in Total cost"><x-icon name="triangle-alert" :size="15" /><span class="sr-only">No hourly rate, not in Total cost</span></span></template>
                                        <template x-if="r.id && !r.caps"><span class="shrink-0 text-[12px] text-fg-3">No working hours</span></template>
                                    </div>
                                    <div class="relative w-[var(--wl-w)] shrink-0 overflow-hidden">{!! $chart('r') !!}</div>
                                </div>
                                <template x-if="wlOpen[r.key]">
                                    <div class="relative flex border-b border-line" :style="`height:${r.laneH || 40}px`">
                                        <div class="{{ $left }} !pl-12 !text-[12px] text-fg-3"><span x-show="!r.tasks.length">No tasks in these dates</span></div>
                                        <div class="relative w-[var(--wl-w)] shrink-0">
                                            <template x-for="t in r.tasks" :key="t.id">
                                                <button type="button" class="absolute flex h-8 items-center gap-2 text-left" :class="t.done && 'opacity-60'" :style="`left:${t.x}px;top:${t.lane * 40 + 8}px;width:${t.room}px`" @click="panel = t.id" :title="t.title">
                                                    <span class="absolute inset-y-0 left-0 rounded border-l-4 border-accent bg-accent-soft" :style="`width:${t.w}px`" aria-hidden="true"></span>
                                                    <span class="sticky left-80 flex min-w-0 max-w-full items-center gap-2 pl-2 max-md:left-44">
                                                    <span class="num shrink-0 rounded bg-bg px-1 text-[12px] text-fg" x-text="t.value"></span>
                                                    <span class="min-w-0 leading-tight"><span class="flex items-center gap-1 text-[12px] text-fg"><x-icon name="check" :size="12" x-show="t.done" class="shrink-0" /><span class="truncate" x-text="t.title"></span></span><span class="block truncate text-[11px] text-fg-2" x-text="'Due ' + t.due"></span></span>
                                                    </span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <div class="relative flex flex-1"><div class="{{ $left }}"></div></div>
                    </div>
                </template>
            </div>
        </div>
        <aside id="wl-tray" x-show="wlTray" x-cloak class="flex w-72 shrink-0 flex-col border-l border-line" aria-label="Tasks with no date">
            <div class="flex h-11 shrink-0 items-center gap-2 border-b border-line px-4">
                <h2 class="text-[14px] font-semibold">No date</h2><span class="badge num" x-text="wlNoDate.length"></span>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="wlTray = false" aria-label="Close No date"><x-icon name="x" :size="15" /></button>
            </div>
            <p class="px-4 pt-3 text-[12px] text-fg-3">They are not counted. Give them a due date to place them on the chart.</p>
            <ul class="flex min-h-0 flex-1 flex-col gap-1.5 overflow-y-auto p-3">
                <template x-for="t in wlNoDate" :key="t.id">
                    <li><button type="button" class="w-full truncate rounded-md border border-line bg-panel px-2 py-1.5 text-left text-[13px] hover:border-fg-3" @click="panel = t.id" x-text="t.title"></button></li>
                </template>
                <li x-show="!wlNoDate.length" class="text-[13px] text-fg-3">Every task has a due date.</li>
            </ul>
        </aside>
        <template x-if="wlTip">
            <div class="pointer-events-none fixed z-50 w-60 rounded-lg border border-line-strong bg-raised p-3 text-[13px] shadow-[0_18px_40px_-10px_var(--shade)]" :style="`left:${wlTip.x}px;top:${wlTip.y}px`" aria-hidden="true">
                <p class="mb-1.5 font-semibold" x-text="wlTip.title"></p>
                <template x-for="[k, v] in wlTip.lines" :key="k"><p class="flex justify-between gap-3" :class="k === 'Over capacity' ? 'text-danger' : 'text-fg-2'"><span x-text="k"></span><span class="num" x-text="v"></span></p></template>
            </div>
        </template>
    </div>
</template>
