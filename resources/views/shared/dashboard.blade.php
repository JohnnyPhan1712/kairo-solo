{{-- DASHBOARD (plan 2.6): ready-made, no widgets to add. Worked out from the tasks on every change (tasks/view-dashboard.js).
     A number, a bar or a cell opens the tasks behind it in place of the charts, with the way back (Asana's "Chart data"), and
     a task there opens its details. Only tasks count: milestones have their own list. Sits inside taskView; x-if, so the
     charts are not worked out while another tab is open. --}}
@php
    $card = 'rounded-lg border border-line bg-panel';
    $head = 'text-[15px] font-semibold';
    $sub = 'mt-0.5 text-[12px] text-fg-3';
    // A number that opens its tasks: underlined on hover, like Asana's
    $link = 'rounded px-1 hover:text-accent-text hover:underline underline-offset-2';
    $th = 'h-9 px-3 font-normal';
@endphp
<template x-if="seen.dashboard">
    <div :class="type !== 'dashboard' && 'tab-inactive'" :inert="type !== 'dashboard'" class="flex min-h-0 flex-1 flex-col">
        <div x-show="!drill" class="min-h-0 flex-1 overflow-auto">
            <div class="mx-auto flex max-w-[1440px] flex-col gap-4 px-6 pt-5 pb-24">
                {{-- The four numbers (DB6, DB8): low, left aligned; Progress adds a bar. A number opens its tasks. --}}
                <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
                    <template x-for="c in tabData.dashCards" :key="c.label">
                        <button type="button" class="{{ $card }} group flex min-w-0 flex-col items-start px-5 py-4 text-left transition-colors hover:border-line-strong max-md:px-4" @click="openDrill(c.title || c.label, c.list)">
                            <span class="text-[13px] text-fg-2" x-text="c.label"></span>
                            <span class="mt-1 flex items-center gap-1.5 text-[24px] leading-8 font-semibold [font-feature-settings:'tnum'_0] group-hover:underline group-hover:decoration-2 group-hover:underline-offset-4"
                                  :class="c.bad && c.list.length ? 'text-danger' : 'group-hover:text-accent-text'"><x-icon name="circle-alert" :size="18" x-show="c.bad && c.list.length" /><span x-text="c.value ?? c.list.length"></span></span>
                            <span x-show="c.pct !== undefined" class="my-1.5 block h-2 w-full overflow-hidden rounded-full bg-hover" aria-hidden="true"><span class="dash-grow-x block h-full rounded-full bg-accent" :style="{ width: c.pct + '%' }"></span></span>
                            <span class="text-[12px] text-fg-3" x-text="c.hint"></span>
                            <span class="sr-only">Show these tasks</span>{{-- tên nút là chính chữ trên thẻ (WCAG 2.5.3), không dùng aria-label --}}
                        </button>
                    </template>
                </div>

                {{-- PROJECT (DB1): time, completion over time and the milestones, contribution --}}
                <template x-if="mode === 'project'">
                    <div class="flex flex-col gap-4">
                        <template x-if="project.timeTracking">
                            <div>@include('shared.dashboard-time')</div>
                        </template>

                        <div class="grid gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                            {{-- Task completion over time (a burn-up): an area per series, a crosshair with every value on hover or
                                 with the arrow keys, a table for screen readers. --}}
                            <section class="{{ $card }} p-5" aria-labelledby="dash-burn" x-data="{ tip: null }">
                                <div class="flex flex-wrap items-start gap-x-6 gap-y-2">
                                    <div class="min-w-0 flex-1 basis-60">
                                        <h2 id="dash-burn" class="{{ $head }}">Task completion over time</h2>
                                        <p class="{{ $sub }}">The last 4 weeks. The gap between the two lines is the work still open.</p>
                                    </div>
                                    <ul class="flex items-center gap-4 pt-0.5 text-[12px] text-fg-2" aria-label="Legend">
                                        <li class="flex items-center gap-1.5"><span class="h-0.5 w-4 rounded-full bg-fg-3"></span>Total</li>
                                        <li class="flex items-center gap-1.5"><span class="h-0.5 w-4 rounded-full bg-accent"></span>Completed</li>
                                    </ul>
                                </div>
                                <div class="mt-5 flex" x-data="{ get b() { return tabData.dashBurn } }">
                                    <div class="relative w-8 shrink-0 text-[11px] text-fg-3 num" aria-hidden="true">
                                        <span class="absolute top-0 right-2 -translate-y-1/2" x-text="b.top"></span>
                                        <span class="absolute top-1/2 right-2 -translate-y-1/2" x-text="b.top / 2"></span>
                                        <span class="absolute right-2 bottom-0 translate-y-1/2">0</span>
                                    </div>
                                    <div class="relative h-48 flex-1 rounded-sm" tabindex="0" role="img"
                                         :aria-label="b.days.length ? 'Today: ' + b.days[b.n - 1].total + ' tasks, ' + b.days[b.n - 1].done + ' completed. Four weeks ago: ' + b.days[0].total + ' tasks, ' + b.days[0].done + ' completed. Use the arrow keys for each day.' : ''"
                                         @pointermove="tip = Math.max(0, Math.min(b.n - 1, Math.round((($event.clientX - $el.getBoundingClientRect().left) / $el.clientWidth) * (b.n - 1))))"
                                         @pointerleave="tip = null" @focus="tip = b.n - 1" @blur="tip = null"
                                         @keydown.left.prevent="tip = Math.max(0, (tip ?? b.n) - 1)" @keydown.right.prevent="tip = Math.min(b.n - 1, (tip ?? -1) + 1)">
                                        <div class="absolute inset-x-0 top-0 border-t border-line"></div>
                                        <div class="absolute inset-x-0 top-1/2 border-t border-line"></div>
                                        <div class="absolute inset-x-0 bottom-0 border-t border-line-strong"></div>
                                        <svg class="dash-draw absolute inset-0 size-full overflow-visible" :view-box.camel="'0 0 ' + (b.n - 1) + ' ' + b.top" preserveAspectRatio="none" aria-hidden="true">
                                            <path :d="b.totalArea" class="fill-fg-3/10" />
                                            <path :d="b.doneArea" class="fill-accent/15" />
                                            <path :d="b.totalLine" class="fill-none stroke-fg-3" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                                            <path :d="b.doneLine" class="fill-none stroke-accent" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                                        </svg>
                                        <template x-if="tip !== null && b.days[tip]">
                                            <div class="pointer-events-none absolute inset-y-0" :style="{ left: (tip / (b.n - 1)) * 100 + '%' }">
                                                <div class="absolute inset-y-0 w-px -translate-x-1/2 bg-line-strong"></div>
                                                <span class="absolute size-2.5 -translate-1/2 rounded-full bg-fg-3 ring-2 ring-panel" :style="{ top: (1 - b.days[tip].total / b.top) * 100 + '%' }"></span>
                                                <span class="absolute size-2.5 -translate-1/2 rounded-full bg-accent ring-2 ring-panel" :style="{ top: (1 - b.days[tip].done / b.top) * 100 + '%' }"></span>
                                                <div class="absolute top-0 w-36 rounded-md border border-line-strong bg-raised px-3 py-2 text-[12px] shadow-[0_12px_28px_-10px_var(--shade)]" :class="tip > b.n / 2 ? 'right-3' : 'left-3'">
                                                    <p class="text-fg-3" x-text="tip === b.n - 1 ? 'Today' : $store.tasks.fmtDue(b.days[tip].day)"></p>
                                                    <p class="mt-1 flex items-center gap-2"><span class="h-0.5 w-3 rounded-full bg-fg-3"></span><span class="font-semibold num" x-text="b.days[tip].total"></span><span class="text-fg-2">total</span></p>
                                                    <p class="flex items-center gap-2"><span class="h-0.5 w-3 rounded-full bg-accent"></span><span class="font-semibold num" x-text="b.days[tip].done"></span><span class="text-fg-2">completed</span></p>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                                <div class="relative mt-2 ml-8 h-4 text-[11px] text-fg-3 num" aria-hidden="true">
                                    <template x-for="i in (tabData.dashBurn.days.length ? [0, 7, 14, 21, tabData.dashBurn.n - 1] : [])" :key="i">
                                        <span class="absolute whitespace-nowrap" :class="i === tabData.dashBurn.n - 1 ? '-translate-x-full' : '-translate-x-1/2'" :style="{ left: (i / (tabData.dashBurn.n - 1)) * 100 + '%' }" x-text="i === tabData.dashBurn.n - 1 ? 'Today' : $store.tasks.fmtDue(tabData.dashBurn.days[i].day)"></span>
                                    </template>
                                </div>
                                <table class="sr-only">
                                    <caption>Tasks of the project by day, the last 4 weeks</caption>
                                    <thead><tr><th scope="col">Day</th><th scope="col">Total</th><th scope="col">Completed</th></tr></thead>
                                    <tbody>
                                        <template x-for="d in tabData.dashBurn.days" :key="d.day"><tr><th scope="row" x-text="$store.tasks.fmtDue(d.day)"></th><td x-text="d.total"></td><td x-text="d.done"></td></tr></template>
                                    </tbody>
                                </table>
                            </section>

                            {{-- Upcoming milestones: open ones, soonest first, with what they still wait for --}}
                            {{-- Cao bằng Task completion (xl: khung tuyệt đối không kéo dài hàng), dài hơn thì cuộn --}}
                            <section class="{{ $card }} relative overflow-hidden" aria-labelledby="dash-ms">
                              <div class="flex flex-col max-xl:max-h-96 xl:absolute xl:inset-0">
                                <div class="px-5 pt-4 pb-3">
                                    <h2 id="dash-ms" class="{{ $head }}">Upcoming milestones</h2>
                                    <p class="{{ $sub }}">At risk: still waiting for a task that is overdue or due too late, or due within 7 days.</p>
                                </div>
                                <ul x-show="tabData.dashMs.length" class="min-h-0 overflow-y-auto border-t border-line" tabindex="0" aria-labelledby="dash-ms">
                                    <template x-for="r in tabData.dashMs" :key="r.m.id">
                                        <li class="border-b border-line last:border-b-0">
                                            <button type="button" class="row-hover flex w-full items-start gap-3 px-5 py-3 text-left" @click="panel = r.m.id">
                                                <x-icon-js expr="$store.tasks.checkIcon(r.m)" :size="16" class="mt-0.5 text-fg-3" />
                                                <span class="min-w-0 flex-1">
                                                    <span class="flex min-w-0 items-center gap-2">
                                                        <span class="truncate font-medium" x-text="r.m.title"></span>
                                                        <span x-show="r.state === 'risk'" class="badge badge-warn"><x-icon name="triangle-alert" :size="12" />At risk</span>
                                                        <span x-show="r.state === 'overdue'" class="badge badge-danger"><x-icon name="circle-alert" :size="12" />Overdue</span>
                                                    </span>
                                                    <span class="mt-0.5 block truncate text-[12px] text-fg-3" x-text="r.why"></span>
                                                </span>
                                                <span class="shrink-0 pt-px text-[12px] num" :class="r.state === 'overdue' ? 'text-danger' : 'text-fg-2'" x-text="r.m.due ? $store.tasks.fmtDue(r.m.due) : 'No date'"></span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                                <p x-show="!tabData.dashMs.length" class="px-5 py-4 text-[13px] text-fg-3">No open milestones. Add one with Add task, then Milestone.</p>
                              </div>
                            </section>
                        </div>

                        {{-- Contribution (UC08.02, BR08.02): what each member was given and has done, their share, and what the activity
                             log counts for them, over the whole project; no score, no ranking. The bar is as long as the story
                             points they were given (against the most), the filled part what they have done. A name opens their
                             tasks and their Activity. Export evidence is a printable page (PDF); Export CSV the table. --}}
                        <section class="{{ $card }}" aria-labelledby="dash-team">
                            <div class="flex flex-wrap items-start gap-3 px-5 pt-4 pb-3">
                                <div class="min-w-0 flex-1 basis-60">
                                    <h2 id="dash-team" class="{{ $head }}">Contribution</h2>
                                    <p class="{{ $sub }}" x-text="(tabData.dashUsesPoints ? 'What each member was given and has done, weighed by story points' : 'What each member was given and has done, counted in tasks') + ', and their updates and comments since the project began. Counted from the activity log.'"></p>
                                </div>
                                <div class="flex shrink-0 gap-2">
                                    <x-btn size="sm" icon="download" x-bind:disabled="!tabData.dashTeam.total.list.length" @click="exportTeam()">Export CSV</x-btn>
                                    <x-btn size="sm" icon="printer" x-bind:disabled="!tabData.dashTeam.total.list.length" @click="exportEvidence()">Export evidence</x-btn>
                                </div>
                            </div>
                            <p x-show="!tabData.dashTeam.total.list.length" class="border-t border-line px-5 py-8 text-center text-[13px] text-fg-3">No tasks in this project yet. Contribution fills in as tasks are given and done.</p>
                            <div x-show="tabData.dashTeam.total.list.length" class="overflow-x-auto">
                                <table class="w-full min-w-[58rem] text-[13px]">
                                    <thead class="text-[12px] text-fg-3">
                                        <tr class="border-y border-line">
                                            <th scope="col" class="{{ $th }} pl-5 text-left">Member</th>
                                            <th scope="col" class="{{ $th }} w-28 text-right" title="Tasks and subtasks assigned to them now">Tasks done</th>
                                            <th scope="col" x-show="tabData.dashUsesPoints" class="{{ $th }} w-80 pl-6 text-left">Story points done</th>
                                            <th scope="col" class="{{ $th }} w-24 text-right" :title="tabData.dashUsesPoints ? 'Their story points out of all the story points of the project' : 'Their tasks and subtasks out of all the tasks and subtasks of the project'">Share</th>
                                            <th scope="col" class="{{ $th }} w-24 text-right" title="Changes they made to the project's tasks and pages, as the activity log counts them">Updates</th>
                                            <th scope="col" class="{{ $th }} w-24 text-right" title="Comments, messages and replies they wrote that are still there">Comments</th>
                                            <th scope="col" class="{{ $th }} w-24 text-right">Overdue</th>
                                            <th scope="col" class="{{ $th }} w-32 pr-5 text-right">Due in 7 days</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="r in tabData.dashTeam.rows" :key="r.name || '_none'">
                                            <tr class="h-11 border-b border-line">
                                                <th scope="row" class="px-3 pl-5 text-left font-normal">
                                                    <span class="flex min-w-0 items-center gap-2">
                                                        <x-avatar-js expr="r.name" :size="24" x-show="r.name" />
                                                        <span x-show="!r.name" class="inline-grid size-6 shrink-0 place-items-center rounded-full border border-dashed border-line-strong text-fg-3"><x-icon name="user" :size="12" /></span>
                                                        <span x-show="!r.name" class="truncate text-fg-3">Unassigned</span>
                                                        <button type="button" x-show="r.name" class="truncate {{ $link }} -mx-1" @click="openDrill(r.name + ': tasks', r.list, r.name)" x-text="r.name" :aria-label="'Show the tasks and activity of ' + r.name"></button>
                                                        <span x-show="r.former" class="badge shrink-0" title="Left the project. Their tasks went back to unassigned; what they did still counts here">Former member</span>
                                                    </span>
                                                </th>
                                                <td class="px-3 text-right num">
                                                    <button type="button" class="{{ $link }}" @click="openDrill((r.name || 'Unassigned') + ': tasks', r.list)" :aria-label="(r.name || 'Unassigned') + ': ' + r.done.length + ' of ' + r.list.length + ' tasks done. Show them'">
                                                        <span x-text="r.done.length"></span><span class="text-fg-3"> / <span x-text="r.list.length"></span></span>
                                                    </button>
                                                </td>
                                                <td x-show="tabData.dashUsesPoints" class="px-3 pl-6">
                                                    <button type="button" class="group/bar flex w-full items-center gap-3 rounded" @click="openDrill((r.name || 'Unassigned') + ': tasks', r.list)" :aria-label="(r.name || 'Unassigned') + ': ' + r.donePts + ' of ' + r.points + ' story points done. Show the tasks'">
                                                        <span class="relative h-2.5 flex-1">
                                                            <span class="absolute inset-y-0 left-0 overflow-hidden rounded-full bg-accent-soft" :style="{ width: r.w + '%' }">
                                                                <span class="absolute inset-y-0 left-0 bg-accent group-hover/bar:bg-accent-text" :style="{ width: (r.points ? (r.donePts / r.points) * 100 : 0) + '%' }"></span>
                                                            </span>
                                                        </span>
                                                        <span class="w-16 shrink-0 text-right num group-hover/bar:text-accent-text group-hover/bar:underline underline-offset-2"><span x-text="r.donePts"></span><span class="text-fg-3"> / <span x-text="r.points"></span></span></span>
                                                    </button>
                                                </td>
                                                <td class="px-3 text-right num" x-text="r.share + '%'"></td>
                                                <td class="px-3 text-right num" :class="!r.name && 'text-fg-3'" x-text="r.name ? r.updates : ''"></td>
                                                <td class="px-3 text-right num" :class="!r.name && 'text-fg-3'" x-text="r.name ? r.comments : ''"></td>
                                                <td class="px-3 text-right num">
                                                    <button type="button" x-show="r.late.length" class="{{ $link }} text-danger" @click="openDrill((r.name || 'Unassigned') + ': overdue', r.late)" x-text="r.late.length" :aria-label="(r.name || 'Unassigned') + ': ' + r.late.length + ' overdue. Show them'"></button>
                                                    <span x-show="!r.late.length" class="px-1 text-fg-3">0</span>
                                                </td>
                                                <td class="px-3 pr-5 text-right num">
                                                    <button type="button" x-show="r.soon.length" class="{{ $link }}" @click="openDrill((r.name || 'Unassigned') + ': due in 7 days', r.soon)" x-text="r.soon.length" :aria-label="(r.name || 'Unassigned') + ': ' + r.soon.length + ' due in 7 days. Show them'"></button>
                                                    <span x-show="!r.soon.length" class="px-1 text-fg-3">0</span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                    <tfoot class="font-semibold">
                                        <tr class="h-11">
                                            <th scope="row" class="px-3 pl-5 text-left">Total</th>
                                            <td class="px-3 text-right num"><span class="px-1"><span x-text="tabData.dashTeam.total.done.length"></span><span class="font-normal text-fg-3"> / <span x-text="tabData.dashTeam.total.list.length"></span></span></span></td>
                                            <td x-show="tabData.dashUsesPoints" class="px-3 pl-6 text-right num"><span x-text="tabData.dashTeam.total.donePts"></span><span class="font-normal text-fg-3"> / <span x-text="tabData.dashTeam.total.points"></span></span></td>
                                            <td class="px-3 text-right num" x-text="tabData.dashTeam.total.list.length ? '100%' : ''"></td>
                                            <td class="px-3 text-right num" x-text="tabData.dashTeam.total.updates"></td>
                                            <td class="px-3 text-right num" x-text="tabData.dashTeam.total.comments"></td>
                                            <td class="px-3 text-right num"><span class="px-1" :class="tabData.dashTeam.total.late.length && 'text-danger'" x-text="tabData.dashTeam.total.late.length"></span></td>
                                            <td class="px-3 pr-5 text-right num"><span class="px-1" x-text="tabData.dashTeam.total.soon.length"></span></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <p x-show="tabData.dashUsesPoints && tabData.dashTeam.unsized.length" class="flex items-center gap-1.5 border-t border-line px-5 py-3 text-[12px] text-fg-3">
                                <x-icon name="info" :size="14" />
                                <button type="button" class="{{ $link }} -mx-1 text-fg-2" @click="openDrill('Tasks without story points', tabData.dashTeam.unsized)" x-text="tabData.dashTeam.unsized.length + (tabData.dashTeam.unsized.length === 1 ? ' task has' : ' tasks have') + ' no story points'"></button>
                                <span>and adds nothing to the story points and shares above.</span>
                            </p>
                        </section>
                    </div>
                </template>

                {{-- MY TASKS: where I am falling behind. Active projects' overall progress and due dates, incomplete work
                     per section, then the days I completed things. Only built-in properties: no custom fields. --}}
                <template x-if="mode === 'my'">
                    <div class="flex flex-col gap-4">
                        <div class="grid gap-4 xl:grid-cols-2">
                            <section class="{{ $card }} p-5" aria-labelledby="dash-proj" x-data="{ all: false }">
                                <h2 id="dash-proj" class="{{ $head }}">Project progress</h2>
                                <p class="{{ $sub }}">Completion and due date of your active projects.</p>
                                <div x-show="tabData.dashProjects.length" class="mt-4 grid grid-cols-[minmax(0,11rem)_minmax(0,1fr)_6.5rem] items-center gap-3 border-b border-line px-2 pb-1.5 text-[11px] font-semibold text-fg-3 max-md:hidden" aria-hidden="true">
                                    <span>Project</span>
                                    <span>Progress</span>
                                    <span class="text-right">Due date</span>
                                </div>
                                <ul x-show="tabData.dashProjects.length" class="mt-1 flex flex-col gap-0.5 max-md:mt-3 max-md:gap-1">
                                    <template x-for="r in (all ? tabData.dashProjects : tabData.dashProjects.slice(0, 8))" :key="r.code">
                                        <li>
                                            <a :href="'{{ url('/projects') }}/' + r.code" :title="r.total ? r.done + ' of ' + r.total + ' tasks completed' : 'No tasks yet'"
                                               class="group grid w-full grid-cols-[minmax(0,11rem)_minmax(0,1fr)_6.5rem] max-md:grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 max-md:gap-y-1.5 rounded-md px-2 py-1.5 max-md:py-2 text-left transition-colors hover:bg-hover">
                                                <span class="flex min-w-0 items-center gap-2 text-[13px]">
                                                    <span class="dot-route shrink-0" :data-route="r.color"></span>
                                                    <span class="truncate group-hover:text-accent-text" x-text="r.name"></span>
                                                </span>
                                                <span class="flex min-w-0 items-center gap-2 max-md:order-3 max-md:col-span-2">
                                                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-hover group-hover:bg-line" aria-hidden="true">
                                                        <span class="dash-grow-x block h-full rounded-full transition-[width] duration-300" :class="r.allDone ? 'bg-ok' : 'bg-accent'" :style="{ width: r.pct + '%' }"></span>
                                                    </span>
                                                    <span class="w-9 shrink-0 text-right text-[12px] num" :class="r.allDone ? 'font-semibold text-ok' : r.total ? 'text-fg-2' : 'text-fg-3'" x-text="r.pct + '%'"></span>
                                                    <span class="sr-only" x-text="r.total ? ', ' + r.done + ' of ' + r.total + ' tasks completed' : ', no tasks yet'"></span>
                                                </span>
                                                <span class="inline-flex items-center justify-end gap-1 whitespace-nowrap text-[12px] num max-md:order-2" :class="r.overdue ? 'font-medium text-danger' : r.due ? 'text-fg-2' : 'text-fg-3'">
                                                    <x-icon name="circle-alert" :size="13" x-show="r.overdue" class="shrink-0" />
                                                    <span class="sr-only" x-show="r.overdue">Overdue, </span>
                                                    <span x-text="r.due ? $store.tasks.relDue(r.due) : 'No date'"></span>
                                                </span>
                                            </a>
                                        </li>
                                    </template>
                                </ul>
                                <p x-show="!tabData.dashProjects.length" class="mt-4 px-2 py-1.5 text-[13px] text-fg-3">No active projects yet. <a href="{{ route('projects.create') }}" class="{{ $link }} text-accent-text">New project</a></p>
                                <button type="button" x-show="tabData.dashProjects.length > 8" class="mt-1 ml-1 {{ $link }} text-[12px] text-accent-text" @click="all = !all" :aria-expanded="all" x-text="all ? 'Show less' : 'Show ' + (tabData.dashProjects.length - 8) + ' more'"></button>
                            </section>

                            <section class="{{ $card }} p-5" aria-labelledby="dash-sec">
                                <h2 id="dash-sec" class="{{ $head }}">Incomplete tasks by section</h2>
                                <p class="{{ $sub }}">Tasks of mine still to do, by their section in My tasks.</p>
                                <ul class="mt-4 flex flex-col gap-0.5">
                                    <template x-for="r in tabData.dashSectionBars" :key="r.key || '_none'">
                                        <li>
                                            <button type="button" class="group grid w-full grid-cols-[12rem_minmax(0,1fr)] max-md:grid-cols-[8rem_minmax(0,1fr)] items-center gap-3 rounded-md px-2 py-1.5 text-left hover:bg-hover disabled:cursor-default disabled:hover:bg-transparent"
                                                    :disabled="!r.list.length" @click="openDrill('Incomplete: ' + r.label, r.list)" :aria-label="r.label + ': ' + r.list.length + ' incomplete' + (r.list.length ? '. Show them' : '')">
                                                <span class="flex min-w-0 items-center gap-2 text-[13px]">
                                                    <span class="truncate" :class="!r.key && 'text-fg-3'" x-text="r.label"></span>
                                                </span>
                                                <span class="flex min-w-0 items-center gap-2">
                                                    <span class="dash-grow-x h-2.5 rounded-full bg-accent group-hover:bg-accent-text" :style="{ width: 'calc((100% - 2.5rem) * ' + r.w / 100 + ')' }"></span>
                                                    <span class="text-[12px] num" :class="r.list.length ? 'text-fg-2' : 'text-fg-3'" x-text="r.list.length"></span>
                                                </span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                            </section>
                        </div>

                        <div class="grid gap-4" x-data="dashDaily()" :class="showTime && 'xl:grid-cols-2'">
                            {{-- Completed per day: one column per day, the value on its cap; a column opens its tasks --}}
                            <section class="{{ $card }} min-w-0 p-5" aria-labelledby="dash-daily">
                                <h2 id="dash-daily" class="{{ $head }}">Completed per day</h2>
                                <p class="{{ $sub }}">Tasks I marked complete in the last 14 days.</p>
                                <x-dash-columns class="mt-5" rows="tabData.dashDaily" :cols="14" caption="Tasks completed per day, the last 14 days" pick="openDrill('Completed on ' + d.label, d.list)" />
                            </section>
                            {{-- Time logged per day (DB5): giờ của mình, khi ghi giờ được ở đâu đó hoặc đã có giờ --}}
                            <template x-if="showTime">
                                <section class="{{ $card }} min-w-0 p-5" aria-labelledby="dash-logged">
                                    <div class="flex flex-wrap items-baseline gap-x-3">
                                        <h2 id="dash-logged" class="{{ $head }}">Time logged per day</h2>
                                        <span class="ml-auto text-[12px] text-fg-2" x-show="!failed">This week so far: <span class="font-semibold num" x-text="weekTotal"></span></span>
                                        <a href="{{ url('/timesheets') }}" class="{{ $link }} text-[12px] text-accent-text">Open timesheet</a>
                                    </div>
                                    <p class="{{ $sub }}" x-text="failed ? 'The time could not be loaded. Reload the page to try again.' : 'Time I logged in the last 14 days.'"></p>
                                    <x-dash-columns class="mt-5" rows="cols" :cols="14" caption="Time I logged per day, the last 14 days" />
                                </section>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- The tasks behind a number, a bar or a cell ("Chart data" in Asana). A task opens its details. --}}
        <div x-show="drill" class="flex min-h-0 flex-1 flex-col">
            <div class="flex h-12 shrink-0 items-center gap-2 border-b border-line px-4">
                <button type="button" class="btn btn-quiet btn-sm" @click="drill = null"><x-icon name="arrow-left" :size="15" />Dashboard</button>
                <span class="mx-1 h-5 w-px bg-line" aria-hidden="true"></span>
                <h2 class="truncate text-[15px] font-semibold" x-text="drill ? drill.title : ''"></h2>
                <span class="badge badge-accent num" x-text="drillTasks.length + (drillTasks.length === 1 ? ' task' : ' tasks')"></span>
                <x-btn size="sm" icon="history" class="ml-auto" x-show="drill && drill.person" @click="showActivity(drill.person)"><span x-text="'Activity of ' + (drill && drill.person === $store.tasks.me ? 'you' : drill && drill.person)"></span></x-btn>
            </div>
            @php $cols = 'grid-template-columns: minmax(16rem, 1fr) 13rem 10rem 9rem 9rem'; @endphp
            <div class="min-h-0 flex-1 overflow-auto px-6 pb-24">
                <div class="min-w-[56rem]">
                    <div class="sticky top-0 z-10 grid h-9 items-center border-b border-line bg-bg text-[12px] text-fg-3" style="{{ $cols }}" role="row">
                        <div class="pl-1.5" role="columnheader">Name</div>
                        <div class="flex h-full items-center border-l border-line px-2" role="columnheader" x-text="mode === 'my' ? 'Project' : 'Assignee'"></div>
                        <div class="flex h-full items-center border-l border-line px-2" role="columnheader">Due date</div>
                        <div class="flex h-full items-center border-l border-line px-2" role="columnheader">Completed on</div>
                        <div class="flex h-full items-center border-l border-line px-2" role="columnheader" x-text="mode === 'my' ? 'Planned' : usesPoints ? 'Story points' : ''"></div>
                    </div>
                    <template x-for="t in drillTasks" :key="t.id">
                        <div class="row-hover grid h-9 cursor-pointer items-center border-b border-line text-[13px]" style="{{ $cols }}" role="row" @click="if (!$event.target.closest('button, a')) panel = t.id">
                            <div class="flex min-w-0 items-center gap-2 pr-2 pl-1.5" role="cell">
                                <x-task-check :size="16" />
                                <span class="truncate" :class="t.status === 'done' ? 'text-fg-3 line-through' : 'text-fg'" x-text="t.title"></span>
                                <template x-if="t.parent && mode === 'project'"><span class="shrink-0 max-w-[40%] truncate text-[12px] text-fg-3" x-text="'‹ ' + ($store.tasks.get(t.parent)?.title || '')"></span></template>
                            </div>
                            <div class="flex h-full min-w-0 items-center border-l border-line px-2" role="cell">
                                <template x-if="mode === 'my'">
                                    <span class="min-w-0">
                                        <span x-show="t.project" class="inline-flex h-6 max-w-full min-w-0 items-center gap-2 rounded-md bg-raised px-2" :data-route="$store.tasks.route(t.project)"><span class="dot-route shrink-0"></span><span class="truncate" x-text="$store.tasks.pname(t.project)"></span></span>
                                        <span x-show="!t.project" class="inline-flex items-center gap-1.5 text-fg-2"><x-icon name="lock" :size="14" class="text-fg-3" />Only me</span>
                                    </span>
                                </template>
                                <template x-if="mode === 'project'">
                                    <span class="flex min-w-0 items-center gap-2">
                                        <x-avatar-js expr="t.assignee" :size="22" x-show="t.assignee" />
                                        <span class="truncate" :class="t.assignee ? 'text-fg-2' : 'text-fg-3'" x-text="t.assignee || 'Unassigned'"></span>
                                    </span>
                                </template>
                            </div>
                            <div class="flex h-full items-center border-l border-line px-2" role="cell"><span class="truncate num" :class="$store.tasks.isOverdue(t) ? 'text-danger' : 'text-fg-2'" x-text="$store.tasks.fmtDue(t.due)"></span></div>
                            <div class="flex h-full items-center border-l border-line px-2" role="cell"><span class="num text-fg-2" x-text="t.completedAt ? $store.tasks.fmtDue(t.completedAt.slice(0, 10)) : ''"></span></div>
                            <div class="flex h-full min-w-0 items-center border-l border-line px-2" role="cell">
                                <template x-if="mode === 'project'"><span class="num text-fg-2" x-text="pts(t) || ''"></span></template>
                                {{-- Planned (My tasks): the next block in Schedule, or Missed; opens Schedule --}}
                                <template x-if="mode === 'my' && t.status !== 'done'">
                                    <a :href="planHref(t)" class="-mx-1.5 flex h-8 min-w-0 items-center gap-1.5 rounded px-1.5 num hover:bg-hover" :class="$store.tasks.plan(t).missed ? 'text-danger' : 'text-fg-2'" :title="$store.tasks.plan(t).hint || 'Not planned. Open Schedule'">
                                        <x-icon name="calendar-x" :size="14" x-show="$store.tasks.plan(t).missed" />
                                        <span class="truncate" :class="!$store.tasks.plan(t).label && 'text-fg-3'" x-text="$store.tasks.plan(t).label || 'Not planned'"></span>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
                <x-empty x-show="!drillTasks.length" icon="list-checks" title="No tasks here" text="Nothing is behind this number right now." class="mt-10" />
            </div>
        </div>
    </div>
</template>
