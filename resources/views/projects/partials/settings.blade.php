{{-- Đợt 25: Project settings như Asana (hộp, cột tab trái), chỉ chủ dự án: Project details (Name, Owner chỉ xem, Due date),
     Dependencies (cách dời ngày, cùng giá trị với Timeline › Layout options), Scheduling (Work days), Time & budget (BR105). Không có Description,
     Portfolios, Notifications (chốt với người dùng). Lưu ngay khi đổi như Asana. Nằm trong projectHead (và taskView). --}}
@php
    $owners = $project->users()->wherePivot('role', \App\Models\ProjectMember::OWNER)->orderBy('name')->pluck('name');
    $tabs = ['details' => 'Project details', 'dependencies' => 'Dependencies', 'scheduling' => 'Scheduling', 'time' => 'Time & budget'];
@endphp
<template x-if="settings">
    <div class="fixed inset-0 z-50 grid place-items-center bg-black/55 p-4" @click.self="settings = null" @keydown.escape.window="settings = null">
        <section role="dialog" aria-modal="true" aria-labelledby="ps-title" class="panel-slide flex h-[min(740px,90vh)] w-[960px] max-w-full flex-col rounded-xl border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
            <div class="flex items-center border-b border-line px-8 py-5">
                <h2 id="ps-title" class="text-[20px] font-semibold">Project settings</h2>
                <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="settings = null" aria-label="Close"><x-icon name="x" :size="18" /></button>
            </div>
            <div class="flex min-h-0 flex-1">
                <nav class="w-60 shrink-0 border-r border-line py-3" aria-label="Project settings">
                    @foreach ($tabs as $k => $label)
                        <button type="button" class="relative flex h-9 w-full items-center px-8 text-left text-[14px] hover:text-fg" :class="settings === '{{ $k }}' ? 'font-semibold text-fg before:absolute before:inset-y-0 before:left-0 before:w-0.5 before:bg-fg' : 'text-fg-2'"
                                :aria-current="settings === '{{ $k }}' ? 'page' : null" @click="settings = '{{ $k }}'">{{ $label }}</button>
                    @endforeach
                </nav>
                <div class="min-w-0 flex-1 overflow-y-auto px-9 py-6 text-[13px]">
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
                            <label class="flex flex-col gap-2"><span class="font-semibold text-fg-2">Due date</span>
                                <span class="flex items-center gap-2">
                                    <input type="date" class="input h-9 w-48 num" :value="due || ''" @change="setDue($event.target.value || null)" aria-label="Project due date">
                                    <button type="button" x-show="due" class="btn btn-quiet btn-icon btn-sm" @click="setDue(null)" aria-label="Remove the due date" title="Remove"><x-icon name="x" :size="14" /></button>
                                </span>
                                <span x-show="!due" class="text-[12px] text-fg-3">No due date</span>
                            </label>
                        </div>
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

                    {{-- Time & budget: công tắc Time tracking (BR105) --}}
                    <div x-show="settings === 'time'" x-cloak class="flex max-w-2xl flex-col gap-7">
                        <label class="flex cursor-pointer items-start gap-4">
                            <span class="min-w-0 flex-1"><span class="block text-[16px] font-semibold">Time tracking</span>
                                <span class="mt-1 block text-fg-2">Members log the time they spend on tasks. The List gets an Actual time column and the Dashboard shows time by member. Turning it off hides the logged time and keeps it.</span></span>
                            <input type="checkbox" role="switch" class="switch mt-1" :checked="timeTracking" @change="setTimeTracking($event.target.checked)" aria-label="Time tracking">
                        </label>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
