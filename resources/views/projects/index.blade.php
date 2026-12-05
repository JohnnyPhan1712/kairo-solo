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
            <x-btn variant="primary" icon="plus" href="{{ route('projects.create') }}">New project</x-btn>
        </x-slot:actions>
    </x-page-head>
    <div class="px-6 pb-8" x-data="projectList(@js($projects))" @click.outside="menu = null" @keydown.escape="menu = null"
         @star-changed.window="const r = rows.find((x) => x.id === $event.detail.id); if (r) r.starred = !!$event.detail.starred"
         @project-updated.window="const r = rows.find((x) => x.id === $event.detail.id); if (r) { if ($event.detail.route) r.route = $event.detail.route; if ($event.detail.archived !== undefined) r.archived = $event.detail.archived; }">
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

        <div class="max-lg:overflow-x-auto"><table class="tbl" x-show="shown.length" @if ($projects->isEmpty()) x-cloak @endif>
            <thead>
                <tr><th>Project</th><th>Status</th><th>Due date</th><th>Your role</th><th>Members</th><th class="w-24"><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                <template x-for="r in shown" :key="r.id">
                    <tr class="group/row" :data-route="r.route">
                        <td>
                            <a :href="'{{ url('/projects') }}/' + r.id" class="flex items-center gap-2.5 font-semibold hover:underline underline-offset-2" :class="r.archived ? 'text-fg-2' : 'text-fg'">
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
                            {{-- UC03.01 1b, 1c: chỉ Chủ dự án lưu trữ, xóa --}}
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
        </table></div>
        <x-empty x-show="rows.length && !shown.length" x-cloak icon="filter" title="No projects match" text="Clear the search and filters to see all your projects."><x-btn size="sm" @click="clear()">Clear filters</x-btn></x-empty>
        <x-empty x-show="!rows.length" :x-cloak="$projects->isNotEmpty()" icon="folder-kanban" title="No projects yet" text="Create a project for your group work, or join one from an invite link."><x-btn size="sm" variant="primary" href="{{ route('projects.create') }}">New project</x-btn></x-empty>
    </div>
</x-app-shell>
