@php
    // Chép từ mockup/projects; hàng vẽ bằng x-for từ dữ liệu thật (ProjectService::listFor).
    $statusLabels = ['on_track' => 'On track', 'at_risk' => 'At risk', 'off_track' => 'Off track', 'on_hold' => 'On hold', 'complete' => 'Complete', 'dropped' => 'Dropped'];
    $filters = [
        'owner' => ['Owner', $projects->pluck('owner')->filter()->unique()->mapWithKeys(fn ($o) => [$o => $o])->all()],
        'role' => ['Your role', ['owner' => 'Owner', 'editor' => 'Editor', 'commenter' => 'Commenter', 'viewer' => 'Viewer']],
        // Set status của dự án, rồi (sau đường kẻ) Active/Archived; hai nhóm lọc AND (projects.js match)
        'status' => ['Status', $statusLabels + ['none' => 'No status', 'active' => 'Active', 'archived' => 'Archived']],
    ];
    $pop = 'panel-slide absolute z-40 left-0 top-full mt-1.5 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_var(--shade)]';
    $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
@endphp
<x-app-shell title="Projects" active="projects">
    <x-page-head title="Projects" class="mb-4 border-b border-line">{{-- Đợt 26: đường kẻ dưới tiêu đề như Asana --}}
        <x-slot:actions>
            <x-btn variant="primary" icon="plus" @click="$dispatch('new-project')">New project</x-btn>
        </x-slot:actions>
    </x-page-head>
    <div class="px-6 pb-8" x-data="projectList(@js($projects), @js($templates))" @click.outside="menu = null" @keydown.escape="menu = null" @new-project.window="openNew()">
        <div class="flex flex-wrap items-center gap-2 pb-3" role="toolbar" aria-label="Find, filter and sort projects">
            <div class="relative">
                <x-icon name="search" :size="15" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-fg-3" />
                <label class="sr-only" for="pj-find">Find a project</label>
                <input id="pj-find" type="search" x-model="q" placeholder="Find a project" autocomplete="off" class="input !pl-8 w-64">
            </div>

            @foreach ($filters as $k => [$label, $options])
                <div class="relative" @keydown.escape.stop="menu = null">
                    <button type="button" class="qa-btn" :data-set="sel.{{ $k }}.length ? '' : null" @click="menu = menu === '{{ $k }}' ? null : '{{ $k }}'" :aria-expanded="menu === '{{ $k }}'" aria-haspopup="listbox">
                        {{ $label }}<span x-show="sel.{{ $k }}.length" x-cloak class="badge badge-accent" x-text="sel.{{ $k }}.length"></span><x-icon name="chevron-down" :size="14" />
                    </button>
                    <ul x-cloak x-show="menu === '{{ $k }}'" role="listbox" aria-label="{{ $label }}" aria-multiselectable="true" class="{{ $pop }} min-w-48 p-1">
                        @foreach ($options as $value => $text)
                            @if ($value === 'active')<li role="separator" class="my-1 border-t border-line"></li>@endif
                            <li><button type="button" role="option" class="{{ $item }}" :aria-selected="sel.{{ $k }}.includes(@js($value))" @click="toggle('{{ $k }}', @js($value))">
                                {{ $text }}<span class="ml-auto text-accent" x-show="sel.{{ $k }}.includes(@js($value))" x-cloak><x-icon name="check" :size="14" /></span></button></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach

            <button type="button" class="qa-btn" :data-set="starred ? '' : null" :aria-pressed="starred" @click="starred = !starred"><x-icon name="star" :size="15" />Starred</button>
            <button type="button" class="btn btn-quiet btn-sm" x-show="activeFilters() || q" x-cloak @click="clear()">Clear</button>

            <div class="relative ml-auto" @keydown.escape.stop="menu = null">
                <button type="button" class="qa-btn" :data-set="sort !== 'name' ? '' : null" @click="menu = menu === 'sort' ? null : 'sort'" :aria-expanded="menu === 'sort'" aria-haspopup="listbox">
                    <x-icon name="arrow-up-down" :size="15" />Sort: <span x-text="sorts[sort]"></span>
                </button>
                <ul x-cloak x-show="menu === 'sort'" role="listbox" aria-label="Sort projects" class="{{ str_replace('left-0', 'right-0', $pop) }} min-w-44 p-1">
                    <template x-for="(label, k) in sorts" :key="k">
                        <li><button type="button" role="option" :aria-selected="sort === k" class="{{ $item }}" :class="sort === k && 'font-semibold'" @click="sort = k; menu = null"><span x-text="label"></span><span class="ml-auto text-accent" x-show="sort === k"><x-icon name="check" :size="14" /></span></button></li>
                    </template>
                </ul>
            </div>
        </div>

        <table class="tbl" x-show="shown.length" @if ($projects->isEmpty()) x-cloak @endif>
            <thead>
                <tr><th>Project</th><th>Status</th><th>Due date</th><th>Your role</th><th>Members</th><th class="w-24"><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                <template x-for="r in shown" :key="r.id">
                    <tr class="group/row" :class="r.archived && 'opacity-70'" :data-route="r.route">
                        <td>
                            <a :href="'{{ url('/projects') }}/' + r.id" class="flex items-center gap-2.5 font-semibold text-fg hover:underline underline-offset-2">
                                <span class="dot-route"></span><span x-text="r.name"></span>
                                <span x-show="r.archived" class="badge"><x-icon name="lock" :size="11" />Archived</span>
                            </a>
                        </td>
                        {{-- Đợt 25: nhãn Set status và Due date của dự án (đặt ở đầu trang dự án) --}}
                        <td><span x-show="r.status" class="proj-status inline-flex h-6 items-center gap-1.5 rounded px-1.5 text-[12px] font-semibold" :data-status="r.status"><span class="size-2 rounded-full bg-current"></span><span x-text="@js($statusLabels)[r.status]"></span></span></td>
                        <td class="num text-fg-2" x-text="r.due_date ? new Date(r.due_date + 'T00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: r.due_date.slice(0, 4) == new Date().getFullYear() ? undefined : 'numeric' }) : ''"></td>
                        <td><span class="badge" :class="r.role === 'owner' && 'badge-accent'" x-text="r.role[0].toUpperCase() + r.role.slice(1)"></span></td>
                        <td>
                            <div class="flex items-center -space-x-1.5">
                                <template x-for="(m, idx) in (r.member_names && r.member_names.length ? r.member_names : (r.owner ? [r.owner] : [])).slice(0, 5)" :key="m + idx">
                                    <x-avatar-js expr="m" :size="26" class="ring-2 ring-bg" />
                                </template>
                                <template x-if="(r.member_names ? r.member_names.length : r.members) > 5">
                                    <span class="inline-grid size-[26px] place-items-center rounded-full bg-raised text-[10px] font-bold text-fg-2 ring-2 ring-bg" x-text="'+' + ((r.member_names ? r.member_names.length : r.members) - 5)"></span>
                                </template>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">
                            <button type="button" x-show="!r.archived" class="btn btn-quiet btn-icon btn-sm" @click="star(r)"
                                    :aria-pressed="r.starred" :aria-label="(r.starred ? 'Unstar ' : 'Star ') + r.name" :title="r.starred ? 'Starred: shown in the sidebar' : 'Star to show in the sidebar'"
                                    :class="r.starred ? 'text-warn' : 'opacity-0 group-hover/row:opacity-100 focus-visible:opacity-100'"><x-icon name="star" :size="16" x-bind:class="r.starred && 'fill-current'" /></button>
                            <span x-show="r.archived" class="btn btn-icon btn-sm invisible" aria-hidden="true"></span>
                            {{-- UC16 1b, 1c: chỉ Chủ dự án lưu trữ, xóa --}}
                            <span class="relative inline-block" x-show="r.role === 'owner'" @keydown.escape.stop="menu = null">
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" aria-label="Project options" aria-haspopup="menu" :aria-expanded="menu === r.id" @click.stop="menu = menu === r.id ? null : r.id"><x-icon name="ellipsis" :size="16" /></button>
                                <ul x-cloak x-show="menu === r.id" role="menu" class="{{ str_replace('left-0', 'right-0', $pop) }} min-w-44 p-1">
                                    <li><button type="button" role="menuitem" class="{{ $item }}" @click="archive(r)"><x-icon name="lock" :size="15" /><span x-text="r.archived ? 'Unarchive' : 'Archive'"></span></button></li>
                                    <li><button type="button" role="menuitem" class="{{ $item }} text-danger" @click="remove(r)"><x-icon name="trash-2" :size="15" />Delete project</button></li>
                                </ul>
                            </span>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
        <x-empty x-show="rows.length && !shown.length" x-cloak icon="filter" title="No projects match" text="Clear the search and filters to see all your projects."><x-btn size="sm" @click="clear()">Clear filters</x-btn></x-empty>
        <x-empty x-show="!rows.length" :x-cloak="$projects->isNotEmpty()" icon="folder-kanban" title="No projects yet" text="Create a project for your group work, or join one from an invite link."><x-btn size="sm" variant="primary" @click="openNew()">New project</x-btn></x-empty>

        {{-- New project (UC16): tên và Blank hoặc một mẫu tự lưu (2026-11-05, thay mẫu cố định BR19); không giữ liên kết với mẫu. --}}
        <div x-cloak x-show="np" x-transition.opacity.duration.150ms class="fixed inset-0 z-50 bg-black/55" @click.self="np = false" @keydown.escape.stop="np = false">
            <section role="dialog" aria-modal="true" aria-labelledby="np-title" class="panel-slide mx-auto mt-[8vh] w-[600px] max-w-[calc(100%-2rem)] rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
                <header class="flex h-14 items-center gap-2 border-b border-line px-5">
                    <h2 id="np-title" class="text-[15px] font-semibold">New project</h2>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="np = false" aria-label="Close"><x-icon name="x" :size="16" /></button>
                </header>
                <form class="flex flex-col gap-4 px-5 py-4" @submit.prevent="createProject()">
                    <div class="flex flex-col gap-1.5">
                        <label for="np-name" class="text-[13px] font-semibold text-fg-2">Project name</label>
                        <input id="np-name" x-ref="npName" x-model="npName" class="input" maxlength="120" placeholder="e.g. IS207 Web Development" autocomplete="off" :aria-invalid="npErr ? 'true' : null" aria-describedby="np-err" @input="npErr = ''">
                        <p id="np-err" x-show="npErr" x-cloak class="flex items-center gap-1.5 text-[12px] text-danger"><x-icon name="circle-alert" :size="14" /><span x-text="npErr"></span></p>
                    </div>
                    <fieldset>
                        <legend class="mb-1.5 text-[13px] font-semibold text-fg-2">Start from</legend>
                        <div class="grid max-h-[46vh] grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2">
                            <label class="flex cursor-pointer flex-col gap-2 rounded-lg border p-3 text-[13px] transition-colors" :class="npTpl === 'blank' ? 'border-accent bg-accent-soft' : 'border-line-strong hover:border-fg-3'">
                                <span class="flex items-center gap-2 font-semibold"><input type="radio" name="np-tpl" value="blank" x-model="npTpl" class="accent-[var(--accent)]"><x-icon name="square-dashed" :size="16" class="text-fg-3" />Blank</span>
                                <span class="text-[12px] text-fg-3">To do, Doing, Done to start. Add your own sections and fields.</span>
                                <span class="flex flex-wrap gap-1">@foreach (\App\Models\Field::PROJECT_SECTIONS as $name)<span class="badge">{{ $name }}</span>@endforeach</span>
                            </label>
                            {{-- BR111: như nút Import của Asana ở Create project; dự án trống rồi mở hộp Import CSV --}}
                            <label class="flex cursor-pointer flex-col gap-2 rounded-lg border p-3 text-[13px] transition-colors" :class="npTpl === 'csv' ? 'border-accent bg-accent-soft' : 'border-line-strong hover:border-fg-3'">
                                <span class="flex items-center gap-2 font-semibold"><input type="radio" name="np-tpl" value="csv" x-model="npTpl" class="accent-[var(--accent)]"><x-icon name="table" :size="16" class="text-fg-3" />Import CSV</span>
                                <span class="text-[12px] text-fg-3">Tasks from a spreadsheet. You choose the file and match the columns next.</span>
                            </label>
                            {{-- Mẫu của tôi: section, field, mốc; xóa hẳn sau khi hỏi xác nhận --}}
                            <template x-for="t in templates" :key="t.id">
                                <div class="relative flex flex-col gap-2 rounded-lg border p-3 text-[13px] transition-colors" :class="npTpl === String(t.id) ? 'border-accent bg-accent-soft' : 'border-line-strong hover:border-fg-3'">
                                    <label class="flex cursor-pointer items-center gap-2 pr-7 font-semibold"><input type="radio" name="np-tpl" :value="String(t.id)" x-model="npTpl" class="accent-[var(--accent)]"><x-icon name="layout-template" :size="16" class="shrink-0 text-fg-3" /><span class="truncate" x-text="t.name"></span></label>
                                    <button type="button" class="btn btn-quiet btn-icon btn-sm absolute right-1.5 top-1.5" @click="tplAsk = t.id" :aria-label="'Delete the template ' + t.name" title="Delete template"><x-icon name="trash-2" :size="14" /></button>
                                    <span class="flex flex-wrap gap-1"><template x-for="s in t.sections" :key="s"><span class="badge" x-text="s"></span></template></span>
                                    <span x-show="t.fields.length" class="text-[12px] text-fg-3" x-text="'Fields: ' + t.fields.join(', ')"></span>
                                    <span x-show="t.tasks" class="flex items-center gap-1.5 text-[12px] text-fg-2"><x-icon name="circle-check" :size="12" class="text-fg-3" /><span x-text="t.tasks === 1 ? '1 task' : t.tasks + ' tasks'"></span></span>
                                    <span x-show="t.milestones.length" class="flex flex-col gap-0.5 text-[12px] text-fg-2"><template x-for="m in t.milestones" :key="m"><span class="flex items-center gap-1.5"><x-icon name="diamond" :size="12" class="text-fg-3" /><span x-text="m"></span><span x-show="!t.tasks" class="text-fg-3">· no due date</span></span></template></span>
                                    <div x-show="tplAsk === t.id" x-cloak role="alert" class="flex items-center gap-2 border-t border-line pt-2 text-[12px]">
                                        <span class="text-fg-2">Delete this template? Projects made from it stay.</span>
                                        <button type="button" class="btn btn-quiet btn-sm ml-auto" @click="tplAsk = null">Keep</button>
                                        <button type="button" class="btn btn-sm text-danger" @click="deleteTemplate(t)">Delete</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <p class="mt-2 text-[12px] text-fg-3" x-text="templates.length ? 'Every project also gets Story points. You are its owner.' : 'To make a template, open a project you have set up and choose Save as template. Every project also gets Story points. You are its owner.'"></p>
                    </fieldset>
                    {{-- BR112: như Asana Use template "Choose a start date for your project"; xóa ngày thì việc không có hạn --}}
                    <div x-show="npTemplate?.tasks" x-cloak class="flex flex-col gap-1.5">
                        <label for="np-start" class="text-[13px] font-semibold text-fg-2">Choose a start date for your project</label>
                        <input id="np-start" type="date" x-model="npStart" class="input w-44" aria-describedby="np-range">
                        <p id="np-range" class="text-[12px] text-fg-3" x-text="npRange || 'No start date: the tasks will have no due dates.'"></p>
                    </div>
                    <div x-show="npFail" x-cloak role="alert" class="flex items-start gap-2 rounded-md border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3 text-[13px]">
                        <x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" /><span>The project could not be created. Nothing was saved. Check your connection and try again.</span>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" class="btn btn-quiet" @click="np = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" :disabled="npBusy"><span x-text="npBusy ? 'Creating…' : npFail ? 'Try again' : npTpl === 'csv' ? 'Select file to import' : 'Create project'"></span></button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-app-shell>
