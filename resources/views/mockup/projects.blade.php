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
            <x-btn variant="primary" icon="plus">New project</x-btn>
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
        shown() { return this.rows.filter(r => this.match(r)).length },
        clear() { this.q = ''; this.starred = false; this.sel = { owner: [], role: [], status: [] } },
        order() {
            // Archived projects always sort last; a missing due date sorts last among the rest.
            const v = { name: r => r.dataset.name.toLowerCase(), due: r => r.dataset.due || '9999', progress: r => -r.dataset.pct }[this.sort];
            [...$refs.body.children].sort((a, b) => (a.dataset.status === 'archived') - (b.dataset.status === 'archived') || (v(a) > v(b)) - (v(a) < v(b))).forEach(r => $refs.body.append(r));
        } }" x-init="order()" @click.outside="menu = null" @keydown.escape="menu = null">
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
                <tr><th>Project</th><th>Your role</th><th>Owner</th><th class="w-56">Progress</th><th>Due</th><th>Members</th><th class="w-24"><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody x-ref="body">
                @foreach ($projects as $p)
                    @php $total = $p['open'] + $p['done']; $pct = $total ? round($p['done'] / $total * 100) : 0; @endphp
                    <tr class="group/row {{ $p['archived'] ? 'opacity-70' : '' }}" x-show="match($el.dataset)" data-name="{{ $p['name'] }}" data-code="{{ $p['code'] }}" data-owner="{{ $p['owner'] }}" data-role="{{ $p['role'] }}" data-status="{{ $p['archived'] ? 'archived' : 'active' }}" data-due="{{ $p['due'] ? date('Y-m-d', strtotime($p['due'] . ' 2026')) : '' }}" data-pct="{{ $pct }}" data-route="{{ MockData::route($p['code']) }}">
                        <td>
                            <a href="{{ url('/mockup/project') }}" class="flex items-center gap-2.5 font-semibold text-fg hover:underline underline-offset-2">
                                <x-chip :code="$p['code']" />{{ $p['name'] }}
                                @if ($p['archived'])<span class="badge"><x-icon name="lock" :size="11" />Archived</span>@endif
                            </a>
                        </td>
                        <td><span class="badge {{ $p['role'] === 'owner' ? 'badge-accent' : '' }}">{{ ucfirst($p['role']) }}</span></td>
                        <td class="text-fg-2">{{ $p['owner'] }}</td>
                        <td>
                            <div class="flex items-center gap-2.5">
                                <div class="h-1.5 w-32 rounded-full bg-raised overflow-hidden"><div class="h-full rounded-full" style="width: {{ $pct }}%; background: var(--ink)"></div></div>
                                <span class="text-[12px] text-fg-3 num">{{ $p['done'] }}/{{ $total }} done</span>
                            </div>
                        </td>
                        <td class="num text-fg-2">{{ $p['due'] ?? 'No date' }}</td>
                        <td class="num text-fg-2">{{ $p['members'] }}</td>
                        <td class="whitespace-nowrap">
                            @unless ($p['archived'])
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="$store.stars.toggle('{{ $p['code'] }}'); $dispatch('app-toast', $store.stars.has('{{ $p['code'] }}') ? '{{ $p['name'] }} is now in your sidebar' : '{{ $p['name'] }} removed from your sidebar')"
                                        :aria-pressed="$store.stars.has('{{ $p['code'] }}')" :aria-label="($store.stars.has('{{ $p['code'] }}') ? 'Unstar ' : 'Star ') + '{{ $p['name'] }}'" :title="$store.stars.has('{{ $p['code'] }}') ? 'Starred: shown in the sidebar' : 'Star to show in the sidebar'"
                                        :class="$store.stars.has('{{ $p['code'] }}') ? 'text-warn' : 'opacity-0 group-hover/row:opacity-100 focus-visible:opacity-100'"><x-icon name="star" :size="16" x-bind:class="$store.stars.has('{{ $p['code'] }}') && 'fill-current'" /></button>
                            @endunless
                            <button type="button" class="btn btn-quiet btn-icon btn-sm" aria-label="Project options"><x-icon name="ellipsis" :size="16" /></button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <x-empty x-show="shown() === 0" x-cloak icon="filter" title="No projects match" text="Clear the search and filters to see all your projects."><x-btn size="sm" @click="clear()">Clear filters</x-btn></x-empty>
    </div>
</x-shell>
