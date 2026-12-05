{{-- Đợt 25: Project settings như Asana (hộp, cột tab trái), chỉ chủ dự án: Project details (Name, Owner chỉ xem, Due date, Project description),
     Dependencies (cách dời ngày, cùng giá trị với Timeline › Layout options), Scheduling (Work days), Time & budget (BR07.01). Không có
     Portfolios, Notifications (chốt với người dùng). Lưu ngay khi đổi như Asana. Nằm trong projectHead (và taskView). --}}
@php
    $owners = $project->users()->wherePivot('role', \App\Models\ProjectMember::OWNER)->orderBy('name')->pluck('name');
    $tabs = ['details' => 'Project details', 'dependencies' => 'Dependencies', 'scheduling' => 'Scheduling', 'time' => 'Time & budget'];
@endphp
<template x-if="settings">
    <div class="sheet-overlay fixed inset-0 z-50 grid grid-cols-1 place-items-center bg-black/55 p-4" @click.self="settings = null" @keydown.escape.window="settings = null">
        <section role="dialog" aria-modal="true" aria-labelledby="ps-title" class="sheet panel-slide flex h-[min(740px,90vh)] w-[960px] max-w-full flex-col rounded-xl border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
            <div class="flex items-center border-b border-line px-8 py-5 max-md:px-4 max-md:py-3">
                <h2 id="ps-title" class="text-[20px] font-semibold">Project settings</h2>
                <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="settings = null" aria-label="Close"><x-icon name="x" :size="18" /></button>
            </div>
            <div class="flex min-h-0 flex-1 max-md:flex-col">
                <nav class="w-60 shrink-0 border-r border-line py-3 max-md:flex max-md:w-auto max-md:overflow-x-auto max-md:border-r-0 max-md:border-b max-md:py-0" aria-label="Project settings">
                    @foreach ($tabs as $k => $label)
                        <button type="button" class="relative flex h-9 w-full items-center px-8 text-left text-[14px] hover:text-fg max-md:w-auto max-md:shrink-0 max-md:whitespace-nowrap max-md:px-4" :class="settings === '{{ $k }}' ? 'font-semibold text-fg before:absolute before:inset-y-0 before:left-0 before:w-0.5 before:bg-fg' : 'text-fg-2'"
                                :aria-current="settings === '{{ $k }}' ? 'page' : null" @click="settings = '{{ $k }}'">{{ $label }}</button>
                    @endforeach
                </nav>
                <div class="min-w-0 flex-1 overflow-y-auto px-9 py-6 text-[13px] max-md:px-4">
                    {{-- Project details --}}
                    <div x-show="settings === 'details'" class="flex max-w-2xl flex-col gap-6">
                        <label class="flex max-w-sm flex-col gap-1.5"><span class="font-semibold text-fg-2">Name</span>
                            <input class="input h-9" maxlength="100" :value="name" @change="rename($event.target.value)" @keydown.enter.prevent="$el.blur()"></label>
                        <div class="grid grid-cols-2 gap-6 border-b border-line pb-7">
                            <div class="flex flex-col gap-2"><span class="font-semibold text-fg-2">Owner</span>
                                @foreach ($owners as $o)
                                    <span class="flex items-center gap-2"><x-avatar :name="$o" :size="24" /><span>{{ $o }}</span></span>
                                @endforeach
                            </div>
                            <div class="flex flex-col gap-2"><span class="font-semibold text-fg-2">Due date</span>
                                <span class="flex items-center gap-2">
                                    <x-date-field value="due" label="'Project due date'" placeholder="No due date" class="w-48" @change="setDue($event.target.value || null)" />
                                    <button type="button" x-show="due" class="btn btn-quiet btn-icon btn-sm" @click="setDue(null)" aria-label="Remove the due date" title="Remove"><x-icon name="x" :size="14" /></button>
                                </span>
                                <span x-show="!due" class="text-[12px] text-fg-3">No due date</span>
                            </div>
                        </div>
                        <section aria-labelledby="ps-desc">
                            <h3 id="ps-desc" class="mb-2 text-[16px] font-semibold">Project description</h3>
                            @include('shared.project-description', ['box' => 'border-line-strong', 'min' => 'min-h-32'])
                        </section>
                    </div>

                    {{-- Dependencies: cùng giá trị với Timeline › Layout options (setShift của taskView) --}}
                    <div x-show="settings === 'dependencies'" x-cloak class="max-w-2xl">
                        <h3 class="text-[16px] font-semibold">Dependency date shifting</h3>
                        <p class="mt-1 text-fg-2">Select how dates shift for tasks with dependencies in this project.</p>
                        <div class="mt-4 flex flex-col gap-3" role="radiogroup" aria-label="Dependency date shifting">
                            @foreach (['maintain' => ['Maintain buffer', 'Maintain the amount of time between dependent tasks'], 'consume' => ['Consume buffer', 'Consume the amount of time between dependent tasks unless there\'s a conflict'], 'none' => ['None', 'Ignore the amount of time between dependent tasks, even if there\'s a conflict']] as $k => [$label, $hint])
                                <label class="flex cursor-pointer items-start gap-2.5">
                                    <input type="radio" name="ps-shift" class="mt-1 accent-[var(--accent)]" value="{{ $k }}" :checked="(project.shift || 'none') === '{{ $k }}'" @change="setShift('{{ $k }}')">
                                    <span><span class="block font-semibold">{{ $label }}</span><span class="block text-[12px] text-fg-2">{{ $hint }}</span></span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Scheduling --}}
                    <div x-show="settings === 'scheduling'" x-cloak class="max-w-2xl">
                        <h3 class="text-[16px] font-semibold">Work schedule</h3>
                        <p class="mt-1 text-fg-2">Set work days for this project to ensure dependent tasks account for non-working days, and avoid them when possible.</p>
                        <label class="mt-4 flex max-w-sm flex-col gap-1.5"><span class="font-semibold text-fg-2">Work days</span>
                            <select class="input h-9" @change="setWorkDays($event.target.value)">
                                <option value="business" :selected="workDays === 'business'">Business days (M-F)</option>
                                <option value="all" :selected="workDays === 'all'">Every day</option>
                            </select></label>
                    </div>

                    {{-- Time & budget: công tắc Time tracking (BR07.01), Budget, đơn giá (BR07.03, chỉ Chủ dự án; Alpine.data('budgetForm'), tasks/view-budget.js) --}}
                    <div x-show="settings === 'time'" x-cloak class="flex max-w-2xl flex-col gap-7">
                        <label class="flex cursor-pointer items-start gap-4">
                            <span class="min-w-0 flex-1"><span class="block text-[16px] font-semibold">Time tracking</span>
                                <span class="mt-1 block text-fg-2">Members log the time they spend on tasks. The List gets an Actual time column and the Dashboard shows time by member. Turning it off hides the logged time and keeps it.</span></span>
                            <input type="checkbox" role="switch" class="switch mt-1" :checked="timeTracking" @change="setTimeTracking($event.target.checked)" aria-label="Time tracking">
                        </label>
                        <template x-if="settings === 'time'">
                            <div class="flex flex-col gap-7 border-t border-line pt-7" x-data="budgetForm(id)">
                                <label class="flex items-start gap-4" :class="timeTracking && 'cursor-pointer'">
                                    <span class="min-w-0 flex-1"><span class="block text-[16px] font-semibold">Budget</span>
                                        <span class="mt-1 block text-fg-2">Compare the logged time, or its cost, with a budget on the Dashboard. Only the project owner sees the budget, the rates and the costs.<span x-show="!timeTracking"> Turn on Time tracking first.</span></span></span>
                                    <input type="checkbox" role="switch" class="switch mt-1" :checked="b?.enabled && timeTracking" :disabled="!b || !timeTracking" @change="save({ enabled: $event.target.checked })" aria-label="Budget">
                                </label>
                                <p x-show="failed" role="alert">The budget could not be loaded. <button type="button" class="text-accent-text hover:underline" @click="load()">Try again</button></p>
                                <template x-if="b?.enabled && timeTracking">
                                    <div class="flex flex-col gap-7">
                                        <div class="grid grid-cols-2 gap-x-6 gap-y-4 max-md:grid-cols-1">
                                            <label class="flex flex-col gap-1.5"><span class="font-semibold text-fg-2">Budget type</span>
                                                <select class="input h-9" @change="save({ kind: $event.target.value })">
                                                    <option value="cost" :selected="b.kind === 'cost'">Costs</option><option value="time" :selected="b.kind === 'time'">Time</option>
                                                </select>
                                                <span class="text-[12px] text-fg-3">Each type keeps its own budget.</span></label>
                                            <label x-show="b.kind === 'time'" class="flex flex-col gap-1.5"><span class="font-semibold text-fg-2">Budgeted hours</span>
                                                <input type="number" min="0" step="any" class="input h-9 num" :value="b.minutes ? +(b.minutes / 60).toFixed(2) : ''" placeholder="No budget yet" @change="save({ minutes: $event.target.value === '' ? null : Math.round($event.target.value * 60) })">
                                                <span class="text-[12px] text-fg-3 num" x-text="hours(b.minutes) || 'For the whole project.'"></span></label>
                                            <label x-show="b.kind === 'cost'" class="flex flex-col gap-1.5"><span class="font-semibold text-fg-2">Budget amount</span>
                                                <input type="number" min="0" step="any" class="input h-9 num" :value="b.amount ? +b.amount : ''" placeholder="No budget yet" @change="save({ amount: num($event.target.value) })">
                                                <span class="text-[12px] text-fg-3 num" x-text="b.amount ? money(b.amount, b.currency) : 'For the whole project.'"></span></label>
                                            <label x-show="b.kind === 'cost'" class="flex flex-col gap-1.5"><span class="font-semibold text-fg-2">Currency</span>
                                                <select class="input h-9" @change="save({ currency: $event.target.value })">
                                                    @foreach (\App\Models\ProjectBudget::CURRENCIES as $c)<option value="{{ $c }}" :selected="b.currency === '{{ $c }}'">{{ $c }}</option>@endforeach
                                                </select>
                                                <span class="text-[12px] text-fg-3">Amounts are not converted.</span></label>
                                            <label class="flex flex-col gap-1.5"><span class="font-semibold text-fg-2">Included time entries</span>
                                                <select class="input h-9" @change="save({ entries: $event.target.value })">
                                                    <option value="all" :selected="b.entries === 'all'">All hours</option><option value="billable" :selected="b.entries === 'billable'">Billable hours</option><option value="non_billable" :selected="b.entries === 'non_billable'">Non-billable hours</option>
                                                </select>
                                                <span class="text-[12px] text-fg-3" x-text="b.kind === 'time' ? 'Choose what counts towards actual time.' : 'Choose what counts towards actual costs.'"></span></label>
                                            <label class="flex flex-col gap-1.5"><span class="font-semibold text-fg-2">Notify me at</span>
                                                <span class="flex items-center gap-2"><input type="number" min="1" max="99" class="input h-9 w-24 num" :value="b.alert_percent" @change="save({ alert_percent: $event.target.value })" aria-label="Notify me at this percent of the budget">% of the budget</span>
                                                <span class="text-[12px] text-fg-3">And again at 100%, in the Inbox.</span></label>
                                        </div>
                                        <div x-show="b.kind === 'cost'">
                                            <h3 class="text-[14px] font-semibold">People and rates</h3>
                                            <p class="mt-0.5 text-[12px] text-fg-3">Cost per hour. Changing a rate recalculates all logged time.</p>
                                            <ul class="mt-3 divide-y divide-line border-y border-line">
                                                <template x-for="p in b.people" :key="p.id">
                                                    <li class="flex min-h-12 items-center gap-3 py-1.5">
                                                        <x-avatar-js expr="person(p)" :size="24" />
                                                        <span class="min-w-0 flex-1 truncate" x-text="person(p)"></span>
                                                        <span x-show="p.former" class="badge shrink-0">Former member</span>
                                                        <span x-show="b.no_rate.includes(p.id)" class="badge badge-warn shrink-0"><x-icon name="triangle-alert" :size="12" />Has time, no rate</span>
                                                        <input type="number" min="0" step="any" class="input h-8 w-32 text-right num" :value="p.rate === null ? '' : +p.rate" placeholder="No rate" :aria-label="'Hourly rate of ' + person(p)" @change="save({ rates: { [p.id]: num($event.target.value) } })">
                                                        <span class="w-14 text-[12px] text-fg-3" x-text="b.currency + ' / h'"></span>
                                                    </li>
                                                </template>
                                            </ul>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
