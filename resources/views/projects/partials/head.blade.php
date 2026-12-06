{{-- Đợt 25: đầu trang dự án như Asana: ● Tên ⌄ ☆ ○ Set status ⌄ | thành viên, Activity, Share (màu Kairo).
     Menu ⌄ (thứ tự Asana, bỏ Manage permissions, Duplicate, Portfolio, Create table): Edit project settings, Set color ›,
     Copy project link, Save as template, Import › CSV, Add tasks via email (Chủ dự án, Editor; 2026-11-30), Export or sync › (Project tasks CSV, Print), Archive, Delete project.
     Nằm trong taskView (imp, exp, printView, setShift, project). Dữ liệu: projectHead trong modules/projects.js. --}}
@php
    $owner = $role === 'owner';
    $editable = in_array($role, ['owner', 'editor'], true) && ! $project->archived_at;
    $row = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    $fly = 'absolute left-full top-0 ml-1 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]';
    $statuses = ['on_track' => 'On track', 'at_risk' => 'At risk', 'off_track' => 'Off track', 'on_hold' => 'On hold', 'complete' => 'Complete', 'dropped' => 'Dropped'];
@endphp
<div :data-route="color" class="shrink-0" x-data="projectHead(@js([
        'id' => $project->id, 'name' => $project->name, 'color' => $project->route_color, 'owner' => $owner,
        'starred' => (bool) $project->members()->where('user_id', auth()->id())->value('starred'),
        'due' => $project->due_date?->toDateString(), 'workDays' => $project->work_days, 'timeTracking' => $project->time_tracking, 'archived' => (bool) $project->archived_at,
    ]))" @time-tracking.window="timeTracking = $event.detail"
     @star-changed.window="$event.detail.id === id && (starred = !!$event.detail.starred)"
     @project-updated.window="$event.detail.id === id && ($event.detail.route && (color = $event.detail.route), $event.detail.name && (name = $event.detail.name))"
     @if ($owner) @open-project-settings.window="openSettings($event.detail)" @endif>
    <div class="flex items-end justify-between gap-4 px-6 pt-3 max-md:flex-wrap max-md:gap-y-2">
        <div class="min-w-0">
            <h1 class="flex min-w-0 items-center gap-1.5 text-xl font-semibold tracking-tight">
                <span class="dot-route mr-1"></span>
                @if ($owner)
                    {{-- UC03.01 1a: Chủ dự án đổi tên tại chỗ --}}
                    <button type="button" x-show="!editing" class="-mx-1 truncate rounded px-1 hover:bg-hover" @click="start()" title="Rename the project" x-text="name"></button>
                    <input x-show="editing" x-cloak x-ref="name" x-model="draft" maxlength="100" class="input h-9 w-80 text-xl font-semibold" aria-label="Project name"
                           @keydown.enter.prevent="save()" @keydown.escape.stop="editing = false" @blur="save()">
                @else
                    <span class="truncate" x-text="name"></span>
                @endif

                {{-- Menu ⌄ của dự án --}}
                <x-popover panel-class="w-60 p-1" class="text-[13px] font-normal tracking-normal">
                    <x-slot:trigger>
                        <button type="button" class="grid size-6 place-items-center rounded-md text-fg-2 hover:bg-hover hover:text-fg" :class="open && 'bg-hover text-fg'" @click="toggle(); sure = false" :aria-expanded="open" aria-haspopup="menu" aria-label="Project actions" title="Project actions"><x-icon name="chevron-down" :size="16" /></button>
                    </x-slot:trigger>
                    <div role="menu" aria-label="Project actions" x-data="{ sub: '' }" @mouseleave="sub = ''">
                        <template x-if="!sure">
                            <div>
                                @if ($owner)
                                    <button type="button" role="menuitem" class="{{ $row }}" @click="close(); openSettings('details')"><x-icon name="settings" :size="15" class="text-fg-3" />Edit project settings</button>
                                    <div class="my-1 border-t border-line"></div>
                                    <div class="relative" @mouseenter="sub = 'color'">
                                        <button type="button" role="menuitem" class="{{ $row }}" @click="sub = sub === 'color' ? '' : 'color'" :aria-expanded="sub === 'color'" aria-haspopup="menu"><span class="dot-route ml-0.5 mr-0.5 size-3.5"></span>Set color<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button>
                                        <div x-show="sub === 'color'" x-cloak x-fit-sub class="{{ $fly }} p-3" role="menu" aria-label="Project color">
                                            <p class="mb-2 text-[13px] font-semibold">Color</p>
                                            <x-ink-grid value="color" pick="(c) => { setColor(c); close() }" />
                                        </div>
                                    </div>
                                    <div class="my-1 border-t border-line"></div>
                                @endif
                                <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="sub = ''" @click="close(); copyLink()"><x-icon name="link" :size="15" class="text-fg-3" />Copy project link</button>
                                <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="sub = ''" @click="close(); tpl = name"><x-icon name="layout-template" :size="15" class="text-fg-3" />Save as template</button>
                                <div class="my-1 border-t border-line"></div>
                                @if ($editable)
                                    <div class="relative" @mouseenter="sub = 'import'">
                                        <button type="button" role="menuitem" class="{{ $row }}" @click="sub = sub === 'import' ? '' : 'import'" :aria-expanded="sub === 'import'" aria-haspopup="menu"><x-icon name="file-up" :size="15" class="text-fg-3" />Import<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button>
                                        <div x-show="sub === 'import'" x-cloak x-fit-sub class="{{ $fly }} w-44" role="menu" aria-label="Import">
                                            <button type="button" role="menuitem" class="{{ $row }}" @click="close(); imp = true"><x-icon name="table" :size="15" class="text-fg-3" />CSV</button>
                                        </div>
                                    </div>
                                    <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="sub = ''" @click="close(); $dispatch('project-email')"><x-icon name="mail" :size="15" class="text-fg-3" />Add tasks via email</button>
                                @endif
                                <div class="relative" @mouseenter="sub = 'export'">
                                    <button type="button" role="menuitem" class="{{ $row }}" @click="sub = sub === 'export' ? '' : 'export'" :aria-expanded="sub === 'export'" aria-haspopup="menu"><x-icon name="file-down" :size="15" class="text-fg-3" />Export or sync<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button>
                                    <div x-show="sub === 'export'" x-cloak x-fit-sub class="{{ $fly }} w-52" role="menu" aria-label="Export or sync">
                                        <p class="px-2 pb-1 pt-1.5 text-[11px] font-semibold text-fg-3">Export</p>
                                        <button type="button" role="menuitem" class="{{ $row }}" @click="close(); exp = { rows: 'all', cols: 'all', subs: false }"><x-icon name="table" :size="15" class="text-fg-3" />Project tasks CSV</button>
                                        <div class="my-1 border-t border-line"></div>
                                        <button type="button" role="menuitem" class="{{ $row }}" @click="close(); printView()"><x-icon name="printer" :size="15" class="text-fg-3" />Print</button>
                                    </div>
                                </div>
                                @if ($owner)
                                    <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="sub = ''" @click="close(); archive()"><x-icon name="archive" :size="15" class="text-fg-3" /><span x-text="archived ? 'Unarchive' : 'Archive'"></span></button>
                                    <button type="button" role="menuitem" class="{{ $row }} text-danger" @mouseenter="sub = ''" @click="sure = true"><x-icon name="trash-2" :size="15" />Delete project</button>
                                @else
                                    <button type="button" role="menuitem" class="{{ $row }} text-danger" @mouseenter="sub = ''" @click="sure = 'leave'"><x-icon name="log-out" :size="15" />Leave project</button>
                                @endif
                            </div>
                        </template>
                        {{-- Xóa: hỏi lại ngay trong menu; vào Trash cùng việc, message, có Undo ở trang Projects --}}
                        {{-- 2026-11-21: Leave project (không phải Chủ dự án), hỏi lại như Delete --}}
                        <template x-if="sure === 'leave'">
                            <div class="p-2 text-[13px]">
                                <p class="font-semibold">Leave “<span x-text="name"></span>”?</p>
                                <p class="mt-1 text-fg-2">Tasks assigned to you here become unassigned. The owner can add you again.</p>
                                <div class="mt-3 flex justify-end gap-2">
                                    <button type="button" class="btn btn-quiet btn-sm" @click="sure = false">Cancel</button>
                                    <button type="button" class="btn btn-danger btn-sm" @click="close(); leave()">Leave</button>
                                </div>
                            </div>
                        </template>
                        <template x-if="sure === true">
                            <div class="p-2 text-[13px]">
                                <p class="font-semibold">Delete “<span x-text="name"></span>”?</p>
                                <p class="mt-1 text-fg-2">Its tasks, messages and pages go to Trash with it. You can restore them from Trash.</p>
                                <div class="mt-3 flex justify-end gap-2">
                                    <button type="button" class="btn btn-quiet btn-sm" @click="sure = false">Cancel</button>
                                    <button type="button" class="btn btn-danger btn-sm" @click="close(); remove()">Delete</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </x-popover>

                {{-- ☆ gắn sao nhanh (hiện ở sidebar) --}}
                <button type="button" x-show="!archived" class="grid size-7 place-items-center rounded-md hover:bg-hover" :class="starred ? 'text-warn' : 'text-fg-3 hover:text-fg-2'"
                        @click="star()" :aria-pressed="starred" :aria-label="starred ? 'Remove from starred' : 'Add to starred'" :title="starred ? 'Remove from starred' : 'Add to starred'">
                    <x-icon name="star" :size="16" x-bind:class="starred && 'fill-current'" />
                </button>

                {{-- Set status như Asana (BR03.06, BR03.07): bài mới nhất, soạn bài với trạng thái đã chọn (trang riêng), nháp; người chỉ xem đọc bài mới nhất --}}
                <x-popover panel-class="w-64 p-1.5" class="text-[13px] font-normal tracking-normal">
                    <x-slot:trigger>
                        <button type="button" class="ml-1 flex h-7 items-center gap-1.5 whitespace-nowrap rounded-md px-2 text-[13px] font-semibold hover:bg-hover" :class="$store.overview.status ? 'proj-status' : 'text-fg-3 hover:text-fg-2'" :data-status="$store.overview.status"
                                @click="toggle()" :aria-expanded="open" aria-haspopup="menu" @unless ($editable) :disabled="!$store.overview.latest" @endunless title="{{ $editable ? 'Set status' : 'Project status' }}">
                            <span x-show="!$store.overview.status"><x-icon name="circle" :size="14" /></span><span x-show="$store.overview.status" class="size-2 rounded-full bg-current"></span>
                            <span x-text="$store.overview.labels[$store.overview.status] || '{{ $editable ? 'Set status' : 'No status' }}'"></span>
                            @if ($editable)<x-icon name="chevron-down" :size="14" />@endif
                        </button>
                    </x-slot:trigger>
                    <ul role="menu" aria-label="Project status" class="flex flex-col gap-0.5">
                        <li x-show="$store.overview.latest">
                            <p class="px-1.5 pb-1 pt-0.5 text-[11px] font-semibold text-fg-3">Last update</p>
                            <button type="button" role="menuitem" class="flex w-full flex-col items-start rounded-md px-1.5 py-1.5 text-left hover:bg-hover" @click="close(); $store.overview.show($store.overview.latest.id)">
                                <span class="w-full truncate font-semibold" x-text="$store.overview.latest?.title"></span>
                                <span class="text-[12px] text-fg-3" x-text="$store.overview.latest && $store.overview.latest.by + ' · ' + st.fmtWhen(new Date($store.overview.latest.at))"></span>
                            </button>
                        </li>
                        @if ($editable)
                        <li x-show="$store.overview.latest" class="mt-1 border-t border-line px-1.5 pb-1 pt-2 text-[11px] font-semibold text-fg-3">Draft an update</li>
                        @foreach ($statuses as $k => $label)
                            @if ($k === 'complete')<li class="my-1 border-t border-line" role="separator"></li>@endif
                            <li><button type="button" role="menuitem" class="flex w-full items-center rounded-md px-1.5 py-1 hover:bg-hover" @click="close(); $store.overview.write('{{ $k }}')">
                                <span class="proj-status inline-flex h-6 items-center gap-1.5 rounded px-1.5 text-[12px] font-semibold" data-status="{{ $k }}">
                                    @if ($k === 'complete')<x-icon name="check" :size="13" />@else<span class="size-2 rounded-full bg-current"></span>@endif{{ $label }}</span>
                            </button></li>
                        @endforeach
                        <li class="relative mt-1 border-t border-line pt-1" x-show="$store.overview.drafts.length" x-data="{ sub: false }" @mouseenter="sub = true" @mouseleave="sub = false">
                            <button type="button" role="menuitem" class="{{ $row }}" @click="sub = !sub" :aria-expanded="sub" aria-haspopup="menu">View drafts<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button>
                            <ul x-show="sub" x-cloak x-fit-sub class="{{ $fly }} max-h-72 w-64 overflow-y-auto" role="menu" aria-label="Drafts">
                                <template x-for="d in $store.overview.drafts" :key="d.id">
                                    <li><a role="menuitem" :href="'/status-drafts/' + d.id" class="flex flex-col rounded-md px-2 py-1.5 hover:bg-hover"><span class="truncate font-semibold" x-text="d.title || 'Status update - ' + new Date(d.at).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })"></span><span class="text-[12px] text-fg-3" x-text="'Created by ' + d.by"></span></a></li>
                                </template>
                            </ul>
                        </li>
                        @endif
                    </ul>
                </x-popover>
                @if ($project->archived_at)<span class="badge ml-1"><x-icon name="lock" :size="11" />Archived · read-only</span>@endif
            </h1>
        </div>
        <div class="flex items-center gap-2" x-data="{ share: @js(request()->has('share')) }" @open-share.window="share = true" @keydown.escape.window="share = false">
            <div class="flex -space-x-1.5" aria-label="Members">
                <template x-for="m in ($store.overview?.members || [])" :key="m.id">
                    <x-avatar-js expr="m.name" :size="26" class="ring-2 ring-bg" />
                </template>
            </div>
            <button type="button" class="btn btn-quiet btn-icon" @click="act ? (act = false) : showActivity('')" :aria-expanded="act" aria-controls="project-activity" aria-label="Activity" title="Activity: every change in the project"><x-icon name="history" :size="16" /></button>
            <button type="button" class="btn btn-primary" @click="share = true"><x-icon name="user-plus" :size="16" />Share</button>
            @include('projects.partials.share', ['project' => $project])
        </div>
    </div>

    {{-- Save as template (2026-11-05), mở từ menu ⌄: lưu cấu trúc dự án thành mẫu của mình, chọn lại ở New project --}}
    <template x-if="tpl !== null">
        <div class="fixed inset-0 z-50 grid grid-cols-1 place-items-center bg-black/55 p-4" @click.self="tpl = null" @keydown.escape.window="tpl = null">
            <form role="dialog" aria-modal="true" aria-labelledby="tpl-title" @submit.prevent="saveTemplate()" x-init="$nextTick(() => $refs.tplName.select())"
                  class="panel-slide flex w-[420px] max-w-full flex-col gap-3 rounded-lg border border-line-strong bg-panel p-5 shadow-[0_24px_60px_-12px_var(--shade)]">
                <h2 id="tpl-title" class="text-[15px] font-semibold">Save as template</h2>
                <p class="text-[12px] text-fg-3">Keeps the sections, fields, saved views and milestones. Only you see your templates. Saving under the name of one you have replaces it.</p>
                <label class="flex flex-col gap-1"><span class="text-[12px] font-semibold text-fg-3">Template name</span>
                    <input x-ref="tplName" x-model="tpl" maxlength="100" class="input h-9" required></label>
                {{-- BR03.09: như Asana, việc chưa xong kèm ngày tương đối; Asana không cho chọn, Kairo chọn được (chốt 2026-11-30) --}}
                <label class="flex items-start gap-2 text-[13px]"><input type="checkbox" x-model="tplTasks" class="mt-0.5 accent-[var(--accent)]">
                    <span>Include tasks<span class="block text-[12px] text-fg-3">Open tasks and subtasks, with due dates counted from the project start. Not copied: completed tasks, assignees, files, comments.</span></span></label>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-quiet btn-sm" @click="tpl = null">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm" :disabled="!tpl || !tpl.trim()">Save template</button>
                </div>
            </form>
        </div>
    </template>

    @include('projects.partials.status')
    @if ($owner)
        @include('projects.partials.settings')
    @endif
    @if ($editable)
        @include('projects.partials.email-dialog')
    @endif
</div>
