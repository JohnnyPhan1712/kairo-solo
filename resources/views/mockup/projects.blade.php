@php
    use App\Support\MockData;
    $projects = collect(MockData::projects());
    // Filter groups: key => [label, [value => text]]. Each value matches the row's data-<key> attribute.
    $filters = [
        'owner' => ['Owner', $projects->pluck('owner')->unique()->mapWithKeys(fn ($o) => [$o => $o])->all()],
        'role' => ['Your role', ['owner' => 'Owner', 'viewer' => 'Viewer']],
        'status' => ['Status', ['active' => 'Active', 'archived' => 'Archived']],
    ];
    $sorts = ['name' => 'Name', 'due' => 'Due soonest', 'progress' => 'Progress'];
    $pop = 'panel-slide absolute z-40 left-0 top-full mt-1.5 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]';
    $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
@endphp
<x-shell title="Projects" active="projects">
    <x-page-head title="Projects" sub="Group work and personal lists. Archived projects are read-only.">
        <x-slot:actions>
            <x-btn variant="primary" icon="plus" @click="$dispatch('new-project')">New project</x-btn>
        </x-slot:actions>
    </x-page-head>
    <div class="px-6 pb-8" x-data="{ q: '', sel: { owner: [], role: [], status: [] }, starred: false, sort: 'name', menu: null, rows: @js($projects->map(fn ($p) => ['name' => $p['name'], 'code' => $p['code'], 'owner' => $p['owner'], 'role' => $p['role'], 'status' => $p['archived'] ? 'archived' : 'active'])->values()),
        sorts: @js($sorts),
        activeFilters() { return Object.values(this.sel).reduce((n, a) => n + a.length, 0) + (this.starred ? 1 : 0) },
        toggle(k, v) { this.sel[k] = this.sel[k].includes(v) ? this.sel[k].filter(x => x !== v) : [...this.sel[k], v] },
        match(d) {
            if (this.q.trim() && !d.name.toLowerCase().includes(this.q.trim().toLowerCase())) return false;
            if (this.starred && !$store.stars.has(d.code)) return false;
            return Object.keys(this.sel).every(k => !this.sel[k].length || this.sel[k].includes(d[k]));
        },
        shown() { return this.rows.filter(r => this.match(r)).length + this.created.length },
        // New project (UC15, BR35): a name and a template; the mock adds a row instead of opening the project page
        created: [], np: false, npName: '', npTpl: 'blank', npErr: '', npBusy: false, npFail: false,
        openNew() { this.np = true; this.npName = ''; this.npTpl = 'blank'; this.npErr = ''; this.npFail = false; this.$nextTick(() => this.$refs.npName.focus()) },
        createProject() {
            const name = this.npName.trim();
            this.npErr = !name ? 'Give the project a name.' : name.length > 100 ? 'Keep the name under 100 characters.' : '';
            if (this.npErr) return this.$refs.npName.focus();
            this.npBusy = true; this.npFail = false;
            setTimeout(() => {
                this.npBusy = false;
                if (this.$refs.npMock.value === 'fail') return (this.npFail = true);
                this.created.unshift({ id: Date.now(), name, tpl: this.npTpl });
                this.np = false;
                this.$dispatch('app-toast', 'Created “' + name + '”' + (this.npTpl === 'course' ? ' from Course project. Set the milestone due dates first' : ''));
            }, 700);
        },
        clear() { this.q = ''; this.starred = false; this.sel = { owner: [], role: [], status: [] } },
        order() {
            // Archived projects always sort last; a missing due date sorts last among the rest.
            const v = { name: r => r.dataset.name.toLowerCase(), due: r => r.dataset.due || '9999', progress: r => -r.dataset.pct }[this.sort];
            [...$refs.body.querySelectorAll(':scope > tr[data-name]')].sort((a, b) => (a.dataset.status === 'archived') - (b.dataset.status === 'archived') || (v(a) > v(b)) - (v(a) < v(b))).forEach(r => $refs.body.append(r));
        } }" x-init="order()" @click.outside="menu = null" @keydown.escape="menu = null" @new-project.window="openNew()">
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
                        <li><button type="button" role="option" :aria-selected="sort === k" class="{{ $item }}" :class="sort === k && 'font-semibold'" @click="sort = k; menu = null; order()"><span x-text="label"></span><span class="ml-auto text-accent" x-show="sort === k"><x-icon name="check" :size="14" /></span></button></li>
                    </template>
                </ul>
            </div>
        </div>

        <table class="tbl">
            <thead>
                <tr><th>Project</th><th>Your role</th><th>Members</th><th class="w-24"><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody x-ref="body">
                <template x-for="r in created" :key="r.id">
                    <tr class="hist-new">
                        <td><a href="{{ url('/mockup/project') }}" class="flex items-center gap-2.5 font-semibold text-fg hover:underline underline-offset-2"><span class="badge badge-accent">New</span><span x-text="r.name"></span></a></td>
                        <td><span class="badge badge-accent">Owner</span></td>
                        <td>
                            <div class="flex items-center -space-x-1.5">
                                <x-avatar :name="MockData::user()['name']" :size="26" class="ring-2 ring-bg" />
                            </div>
                        </td>
                        <td></td>
                    </tr>
                </template>
                @foreach ($projects as $p)
                    @php
                        $total = $p['open'] + $p['done'];
                        $pct = $total ? round($p['done'] / $total * 100) : 0;
                        $memberNames = $p['member_names'] ?? [$p['owner']];
                    @endphp
                    <tr class="group/row {{ $p['archived'] ? 'opacity-70' : '' }}" x-show="match($el.dataset)" data-name="{{ $p['name'] }}" data-code="{{ $p['code'] }}" data-owner="{{ $p['owner'] }}" data-role="{{ $p['role'] }}" data-status="{{ $p['archived'] ? 'archived' : 'active' }}" data-due="{{ $p['due'] ? date('Y-m-d', strtotime($p['due'] . ' 2026')) : '' }}" data-pct="{{ $pct }}" data-route="{{ MockData::route($p['code']) }}">
                        <td>
                            <a href="{{ url('/mockup/project') }}" class="flex items-center gap-2.5 font-semibold text-fg hover:underline underline-offset-2">
                                <x-chip :code="$p['code']" />{{ $p['name'] }}
                                @if ($p['archived'])<span class="badge"><x-icon name="lock" :size="11" />Archived</span>@endif
                            </a>
                        </td>
                        <td><span class="badge {{ $p['role'] === 'owner' ? 'badge-accent' : '' }}">{{ ucfirst($p['role']) }}</span></td>
                        <td>
                            <div class="flex items-center -space-x-1.5">
                                @foreach (array_slice($memberNames, 0, 5) as $mName)
                                    <x-avatar :name="$mName" :size="26" class="ring-2 ring-bg" />
                                @endforeach
                                @if (count($memberNames) > 5)
                                    <span class="inline-grid size-[26px] place-items-center rounded-full bg-raised text-[10px] font-bold text-fg-2 ring-2 ring-bg">+{{ count($memberNames) - 5 }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="whitespace-nowrap">
                            @unless ($p['archived'])
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="$store.stars.toggle('{{ $p['code'] }}'); $dispatch('app-toast', $store.stars.has('{{ $p['code'] }}') ? '{{ $p['name'] }} is now in your sidebar' : '{{ $p['name'] }} removed from your sidebar')"
                                        :aria-pressed="$store.stars.has('{{ $p['code'] }}')" :aria-label="($store.stars.has('{{ $p['code'] }}') ? 'Unstar ' : 'Star ') + '{{ $p['name'] }}'" :title="$store.stars.has('{{ $p['code'] }}') ? 'Starred: shown in the sidebar' : 'Star to show in the sidebar'"
                                        :class="$store.stars.has('{{ $p['code'] }}') ? 'text-warn' : 'opacity-0 group-hover/row:opacity-100 focus-visible:opacity-100'"><x-icon name="star" :size="16" x-bind:class="$store.stars.has('{{ $p['code'] }}') && 'fill-current'" /></button>
                            @else
                                <span class="btn btn-icon btn-sm invisible" aria-hidden="true"></span>
                            @endunless
                            <button type="button" class="btn btn-quiet btn-icon btn-sm" aria-label="Project options"><x-icon name="ellipsis" :size="16" /></button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <x-empty x-show="shown() === 0" x-cloak icon="filter" title="No projects match" text="Clear the search and filters to see all your projects."><x-btn size="sm" @click="clear()">Clear filters</x-btn></x-empty>
        {{-- New project (UC15): a name and Blank or one of my saved templates (2026-11-05: no built-in templates; "Course project"
             here stands for a template the user saved from a project with Save as template). Nothing links the project to its template later. --}}
        <div x-cloak x-show="np" x-transition.opacity.duration.150ms class="fixed inset-0 z-50 bg-black/55" @click.self="np = false" @keydown.escape.stop="np = false">
            <section role="dialog" aria-modal="true" aria-labelledby="np-title" class="panel-slide mx-auto mt-[8vh] w-[600px] max-w-[calc(100%-2rem)] rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)]">
                <header class="flex h-14 items-center gap-2 border-b border-line px-5">
                    <h2 id="np-title" class="text-[15px] font-semibold">New project</h2>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="np = false" aria-label="Close"><x-icon name="x" :size="16" /></button>
                </header>
                <form class="flex flex-col gap-4 px-5 py-4" onsubmit="return false" @submit="createProject()">
                    <div class="flex flex-col gap-1.5">
                        <label for="np-name" class="text-[13px] font-semibold text-fg-2">Project name</label>
                        <input id="np-name" x-ref="npName" x-model="npName" class="input" maxlength="120" placeholder="e.g. IS207 Web Development" autocomplete="off" :aria-invalid="npErr ? 'true' : null" aria-describedby="np-err" @input="npErr = ''">
                        <p id="np-err" x-show="npErr" x-cloak class="flex items-center gap-1.5 text-[12px] text-danger"><x-icon name="circle-alert" :size="14" /><span x-text="npErr"></span></p>
                    </div>
                    <fieldset>
                        <legend class="mb-1.5 text-[13px] font-semibold text-fg-2">Start from</legend>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ([
                                ['blank', 'Blank', 'square-dashed', 'One section to start. Add your own sections and fields.', ['Untitled section'], []],
                                ['course', 'Course project', 'layout-template', 'Your template, saved from a project. Fields: Effort, Category.', ['To do', 'In progress', 'Review', 'Done'], ['Topic approval', 'Midterm demo', 'Report submission', 'Final defense']],
                            ] as [$k, $title, $icon, $text, $sections, $miles])
                                <label class="flex cursor-pointer flex-col gap-2 rounded-lg border p-3 text-[13px] transition-colors" :class="npTpl === '{{ $k }}' ? 'border-accent bg-accent-soft' : 'border-line-strong hover:border-fg-3'">
                                    <span class="flex items-center gap-2 font-semibold"><input type="radio" name="np-tpl" value="{{ $k }}" x-model="npTpl" class="accent-[var(--accent)]"><x-icon :name="$icon" :size="16" class="text-fg-3" />{{ $title }}</span>
                                    <span class="text-[12px] text-fg-3">{{ $text }}</span>
                                    <span class="flex flex-wrap gap-1">@foreach ($sections as $sec)<span class="badge">{{ $sec }}</span>@endforeach</span>
                                    @if ($miles)
                                        <span class="flex flex-col gap-0.5 text-[12px] text-fg-2">@foreach ($miles as $m)<span class="flex items-center gap-1.5"><x-icon name="diamond" :size="12" class="text-fg-3" />{{ $m }}<span class="text-fg-3">· no due date</span></span>@endforeach</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-2 text-[12px] text-fg-3">To make a template, open a project you have set up and choose Save as template. Every project also gets Story points. You are its owner.</p>
                    </fieldset>
                    <div x-show="npFail" x-cloak role="alert" class="flex items-start gap-2 rounded-md border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3 text-[13px]">
                        <x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" /><span>The project could not be created. Nothing was saved. Check your connection and try again.</span>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" class="btn btn-quiet" @click="np = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" :disabled="npBusy"><span x-text="npBusy ? 'Creating…' : npFail ? 'Try again' : 'Create project'"></span></button>
                    </div>
                </form>
            </section>
        </div>

        {{-- Mockup only, not part of the design: make creating the project fail. --}}
        <div class="fixed bottom-5 left-5 z-[55] flex items-center gap-2 rounded-lg border border-dashed border-line-strong bg-raised/95 px-3 py-2 text-[12px] text-fg-3" aria-label="Mockup controls">
            <span class="font-semibold uppercase tracking-wide">Mockup</span>
            <label class="flex items-center gap-1.5">Create
                <select x-ref="npMock" class="input h-7 w-24 py-0 text-[12px]"><option value="ok">Works</option><option value="fail">Fails</option></select>
            </label>
        </div>
    </div>
</x-shell>
