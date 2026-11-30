{{-- OVERVIEW (BR04.07, 2026-11-30, bố cục như Asana): cột giữa là Project description, Project roles, Project budget (chỉ Chủ dự án, BR07.03),
     Milestones; cột phải Activity (cập nhật trạng thái, thành viên vào, ngày tạo) là dòng thời gian. Chỉ ở dự án. Nằm trong taskView;
     dữ liệu $store.overview (modules/projects.js), $store.tasks. --}}
@php
    $h = 'text-[18px] font-semibold';
    $dashed = 'grid size-6 place-items-center rounded-full border border-dashed border-line-strong text-fg-3';
@endphp
<template x-if="type === 'overview' && $store.overview">
    <div class="flex min-h-0 flex-1 max-lg:flex-col max-lg:overflow-auto">
        <div class="min-w-0 flex-1 lg:overflow-auto">
            <div class="mx-auto flex max-w-[798px] flex-col gap-12 px-6 pt-8 pb-24 max-lg:pb-10">
                <section aria-labelledby="ov-desc">
                    <h2 id="ov-desc" class="{{ $h }} mb-2">Project description</h2>
                    @include('shared.project-description', ['box' => 'border-transparent hover:border-line-strong', 'min' => 'min-h-20'])
                </section>

                <section aria-labelledby="ov-roles">
                    <h2 id="ov-roles" class="{{ $h }} mb-3">Project roles</h2>
                    <ul class="grid grid-cols-2 gap-x-6 gap-y-4 max-sm:grid-cols-1">
                        @if (($role ?? null) === 'owner')
                            <li><button type="button" class="flex w-full items-center gap-3 rounded-lg text-left text-[13px] text-fg-2 hover:text-fg" @click="$dispatch('open-share')"><span class="grid size-9 shrink-0 place-items-center rounded-full border border-dashed border-line-strong"><x-icon name="plus" :size="16" /></span>Add member</button></li>
                        @endif
                        <template x-for="m in $store.overview.members" :key="m.id">
                            <li class="flex min-w-0 items-center gap-3 text-[13px]"><x-avatar-js expr="m.name" :size="36" /><span class="min-w-0"><span class="block truncate font-semibold" x-text="m.name"></span><span class="block text-[12px] text-fg-3" x-text="$store.overview.roles[m.role]"></span></span></li>
                        </template>
                    </ul>
                </section>

                @if (($role ?? null) === 'owner')
                    {{-- Project budget: số của BudgetService (như Dashboard, khối dashBudget); chưa bật thì mời đặt ở Project settings › Time & budget --}}
                    <section aria-labelledby="ov-budget" x-data="ovBudget(code)">
                        <div class="mb-2 flex items-center">
                            <h2 id="ov-budget" class="{{ $h }}">Project budget</h2>
                            <button type="button" x-show="on" class="btn btn-quiet btn-icon btn-sm ml-1" @click="$dispatch('open-project-settings', 'time')" aria-label="Budget settings" title="Budget settings"><x-icon name="settings" :size="16" /></button>
                        </div>
                        <template x-if="b && !on">
                            <div class="flex min-h-[142px] flex-col items-center justify-center gap-4 rounded-lg border border-line p-6 text-center text-[13px]">
                                <p class="max-w-80">Set up this project budget to keep track of your team's utilization and spend.</p>
                                <button type="button" class="btn btn-quiet btn-sm" @click="$dispatch('open-project-settings', 'time')"><x-icon name="wallet" :size="16" />Set up budget</button>
                            </div>
                        </template>
                        <p x-show="failed && !b" role="alert" class="text-[13px]">The budget could not be loaded. <button type="button" class="text-accent-text hover:underline" @click="load()">Try again</button></p>
                        <template x-if="on">
                            <div class="rounded-lg border border-line" x-data="dashBudget()">
                                <div class="p-4">
                                    <div class="flex items-end gap-4">
                                        <p class="mr-auto min-w-0 truncate text-[18px] font-semibold"><span class="text-[24px] num" x-text="show(b.actual)"></span> <span x-text="time ? 'logged' : 'spent'"></span></p>
                                        <p class="shrink-0 text-[12px] text-fg-3 num" x-text="b.total ? 'of ' + show(b.total) : 'Total budget not set'"></p>
                                    </div>
                                    <div class="relative mt-2 h-9 overflow-hidden rounded-md bg-hover" role="img" :aria-label="b.total ? bar.used + '% of total budget used' : 'Total budget not set'">
                                        <span class="absolute inset-y-0 left-0 bg-accent" :style="{ width: bar.actual + '%' }"></span>
                                        <span x-show="bar.over" class="absolute inset-y-0 bg-danger" :style="{ left: 'calc(' + bar.actual + '% + 2px)', width: 'calc(' + bar.over + '% - 2px)' }"></span>
                                    </div>
                                    <p class="mt-2 text-[12px] num" :class="b.total && bar.left < 0 ? 'text-danger' : 'text-fg-2'" x-text="(b.total ? bar.used : '-') + '% of total budget used'"></p>
                                </div>
                                <p class="border-t border-line px-4 py-3 text-[12px] text-fg-2 num" x-text="b.total ? show(b.estimated) + ' estimated, ' + show(Math.abs(bar.left)) + (bar.left < 0 ? ' over budget' : ' remaining') : 'Set a total to start tracking towards a budget'"></p>
                            </div>
                        </template>
                    </section>
                @endif

                {{-- Milestones: mọi mốc cấp đầu của dự án, cả đã xong, theo thứ tự trong dự án --}}
                <section aria-labelledby="ov-ms" x-data="{ msAdd: false, msDraft: '',
                        get stones() { return this.tasks.filter((t) => t.milestone).sort((a, b) => a.pos - b.pos) },
                        addStone(more) { const title = this.msDraft.trim(); this.msDraft = ''; this.msAdd = more && !!title; title && this.st.create({ title, milestone: true, project: this.code, assignee: '' }); } }">
                    <div class="mb-2 flex items-center gap-1.5">
                        <h2 id="ov-ms" class="{{ $h }}">Milestones</h2>
                        <button type="button" x-show="st.canEdit(code)" class="btn btn-quiet btn-icon btn-sm" @click="msAdd = true; $nextTick(() => $refs.msInput?.focus())" aria-label="Add milestone" title="Add milestone"><x-icon name="plus" :size="17" /></button>
                    </div>
                    <ul x-show="stones.length || msAdd" class="border-t border-line">
                        <template x-for="t in stones" :key="t.id">
                            <li class="flex min-h-9 items-center gap-2 border-b border-line px-1 text-[13px] hover:bg-hover/50">
                                <x-task-check :size="17" />
                                <button type="button" class="min-w-0 flex-1 truncate py-1 text-left hover:underline underline-offset-2" :class="t.status === 'done' && 'text-fg-3'" @click="panel = t.id" x-text="t.title"></button>
                                <x-date-picker x-model="t.due" task="t" align="right">
                                    <x-slot:trigger>
                                        <button type="button" class="flex h-7 items-center rounded px-1 num enabled:hover:bg-hover" :class="$store.tasks.dueTone(t)" :disabled="!$store.tasks.canRestore(t)" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" :aria-label="'Due date of ' + t.title + (value ? ': ' + $store.tasks.fmtSpan(t) : ': none')">
                                            <span x-show="value" x-text="$store.tasks.fmtSpan(t)"></span>
                                            <span x-show="!value" class="{{ $dashed }}"><x-icon name="calendar" :size="13" /></span>
                                        </button>
                                    </x-slot:trigger>
                                </x-date-picker>
                                <x-popover panel-class="w-60 p-1" align="right">
                                    <x-slot:trigger>
                                        <button type="button" class="flex h-7 items-center rounded px-1 enabled:hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" :disabled="!$store.tasks.canRestore(t)" :aria-label="'Assignee of ' + t.title + ': ' + (t.assignee || 'none')" :title="t.assignee || 'Unassigned'">
                                            <x-avatar-js expr="t.assignee" :size="24" x-show="t.assignee" />
                                            <span x-show="!t.assignee" class="{{ $dashed }}"><x-icon name="user" :size="13" /></span>
                                        </button>
                                    </x-slot:trigger>
                                    <ul role="listbox" aria-label="Assignee">
                                        <template x-for="n in $store.tasks.assignable(t.project)" :key="n">
                                            <li><button type="button" role="option" :aria-selected="t.assignee === n" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="$store.tasks.setAssignee(t, n); close()">
                                                <x-avatar-js expr="n" :size="20" /><span x-text="n"></span><span class="ml-auto text-accent" x-show="t.assignee === n"><x-icon name="check" :size="14" /></span></button></li>
                                        </template>
                                        <li><button type="button" role="option" :aria-selected="!t.assignee" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] text-fg-3 hover:bg-hover" @click="$store.tasks.setAssignee(t, ''); close()"><x-icon name="user" :size="16" />Unassigned</button></li>
                                    </ul>
                                </x-popover>
                            </li>
                        </template>
                        <template x-if="msAdd">
                            <li class="flex min-h-9 items-center gap-2 border-b border-line px-1 text-[13px]"><x-icon name="diamond" :size="17" class="shrink-0 text-fg-3" />
                                <input x-ref="msInput" x-model="msDraft" maxlength="255" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[13px] focus:outline-none focus:ring-0" placeholder="Write a milestone name" aria-label="New milestone name"
                                       @keydown.enter.prevent="!$event.isComposing && addStone(true)" @keydown.escape.stop="msDraft = ''; msAdd = false" @blur="msAdd && addStone(false)"></li>
                        </template>
                    </ul>
                    <p x-show="!stones.length && !msAdd" class="text-[13px] text-fg-3">No milestones yet.</p>
                </section>
            </div>
        </div>

        <aside class="w-[368px] shrink-0 border-l border-line bg-panel px-6 pt-8 pb-16 max-lg:w-full max-lg:border-t max-lg:border-l-0 lg:overflow-auto" aria-labelledby="ov-act">
            <div class="mb-5 flex items-center gap-2">
                <h2 id="ov-act" class="{{ $h }} mr-auto text-fg-2">Activity</h2>
                <button type="button" x-show="st.canEdit(code)" class="btn btn-quiet btn-sm" @click="$store.overview.write($store.overview.status)">Update status</button>
            </div>
            <ul>
                <template x-for="(a, i) in $store.overview.activity" :key="a.key">
                    <li class="relative pb-8 pl-6 before:absolute before:top-1.5 before:left-1 before:size-1.5 before:rounded-full before:bg-fg-3" :class="i < $store.overview.activity.length - 1 && 'after:absolute after:top-4 after:bottom-0 after:left-[6.5px] after:w-px after:bg-line-strong'">
                        <template x-if="a.u">
                            <button type="button" class="group/act flex w-full flex-col items-start gap-1.5 text-left" @click="$store.overview.show(a.u.id)">
                                <span class="proj-status inline-flex h-5 items-center gap-1.5 rounded px-1.5 text-[12px] font-semibold" :data-status="a.u.status"><span class="size-2 rounded-full bg-current"></span><span x-text="$store.overview.labels[a.u.status]"></span></span>
                                <span class="w-full truncate text-[13px] font-semibold group-hover/act:underline underline-offset-2" x-text="a.u.title"></span>
                                <span class="text-[12px] text-fg-3"><span x-text="a.u.by"></span><span class="ml-2 num" x-text="st.fmtWhen(new Date(a.at))"></span></span>
                            </button>
                        </template>
                        <template x-if="!a.u">
                            <div><p class="text-[13px] font-semibold" x-text="a.text"></p>
                                <p class="mt-1 text-[12px] text-fg-3"><span x-show="a.by" class="mr-2" x-text="a.by"></span><span class="num" x-text="st.fmtWhen(new Date(a.at))"></span></p>
                                <template x-if="a.who"><div class="mt-2"><x-avatar-js expr="a.who" :size="24" /></div></template></div>
                        </template>
                    </li>
                </template>
            </ul>
        </aside>
    </div>
</template>
