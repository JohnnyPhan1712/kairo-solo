@php use App\Support\MockData; $items = collect(MockData::inbox())->sortByDesc('at')->values()->all(); @endphp
<x-shell title="Inbox" active="inbox">
    <x-page-head title="Inbox" sub="{{ count($items) }} items from calendars, emails and projects. Convert an item to a task, or accept a task someone gave you, and it leaves the Inbox.">
        <x-slot:actions>
            <x-btn icon="mail" href="{{ url('/mockup/email') }}">Inbox address</x-btn>
        </x-slot:actions>
    </x-page-head>

    @php
        // One filter key per origin: each calendar on its own, then email, and tasks a project assigned to me.
        $key = fn ($i) => $i['from'] === 'ics' ? 'cal:' . $i['source'] : $i['from'];
        $cals = collect(MockData::sources())->filter(fn ($c) => collect($items)->contains(fn ($i) => $key($i) === 'cal:' . $c['code']));
        $others = ['email' => ['Email', 'mail'], 'assigned' => ['Assigned to me', 'user']];
        $chip = 'inline-flex items-center gap-1.5 h-8 px-3 rounded-full border border-line-strong text-[13px] text-fg-2 hover:bg-hover';
        $on = 'bg-accent-soft !border-accent !text-fg';
        $pop = 'panel-slide absolute z-40 left-0 top-full mt-1.5 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]';
    @endphp
    <div class="px-6 pb-8" x-data="{ sel: [], sort: 'new', gone: [], fOpen: false, sOpen: false,
        sorts: { new: 'Newest', old: 'Oldest', due: 'Due soonest' },
        rows: @js(collect($items)->map(fn ($i) => ['id' => $i['id'], 'key' => $key($i)])->all()),
        live() { return this.rows.filter(r => !this.gone.includes(r.id)) },
        match(k) { return !this.sel.length || this.sel.includes(k) },
        n(k) { return this.live().filter(r => r.key === k).length },
        shown() { return this.live().filter(r => this.match(r.key)).length },
        toggle(k) { this.sel = this.sel.includes(k) ? this.sel.filter(x => x !== k) : [...this.sel, k] },
        order(body) {
            const t = (r, k) => r.dataset[k] ? Date.parse(r.dataset[k]) : Infinity; // no due date sorts last
            const key = { new: r => -t(r, 'at'), old: r => t(r, 'at'), due: r => t(r, 'due') }[this.sort];
            [...body.children].sort((a, b) => (key(a) > key(b)) - (key(a) < key(b))).forEach(r => body.append(r));
        } }">
        <div class="flex items-center gap-1 pb-3" role="toolbar" aria-label="Filter and sort the Inbox">
            <div class="relative" @keydown.escape.stop="fOpen = false" @click.outside="fOpen = false">
                <button type="button" class="qa-btn" :data-set="sel.length ? '' : null" :aria-expanded="fOpen" aria-haspopup="dialog" @click="fOpen = !fOpen; sOpen = false">
                    <x-icon name="filter" :size="16" />Filter<span x-show="sel.length" x-cloak class="badge badge-accent" x-text="sel.length"></span>
                </button>
                <div x-cloak x-show="fOpen" role="dialog" aria-label="Filters" class="{{ $pop }} w-[480px] p-4">
                    <div class="flex items-center">
                        <h2 class="text-[15px] font-semibold">Filters</h2>
                        <button type="button" class="btn btn-quiet btn-sm ml-auto" :disabled="!sel.length" @click="sel = []">Clear</button>
                    </div>
                    @if ($cals->isNotEmpty())
                        <p class="mt-3 mb-2 text-[12px] font-semibold text-fg-3">Calendars</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($cals as $c)
                                <button type="button" class="{{ $chip }}" data-route="{{ $c['route'] }}" :aria-pressed="sel.includes('cal:{{ $c['code'] }}')" :class="sel.includes('cal:{{ $c['code'] }}') && '{{ $on }}'" @click="toggle('cal:{{ $c['code'] }}')">
                                    <span class="dot-route"></span>{{ $c['name'] }}<span class="num text-[12px] text-fg-3" x-text="n('cal:{{ $c['code'] }}')"></span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <p class="mt-4 mb-2 text-[12px] font-semibold text-fg-3">Other sources</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($others as $k => [$text, $icon])
                            <button type="button" class="{{ $chip }}" :aria-pressed="sel.includes('{{ $k }}')" :class="sel.includes('{{ $k }}') && '{{ $on }}'" @click="toggle('{{ $k }}')">
                                <x-icon name="{{ $icon }}" :size="15" />{{ $text }}<span class="num text-[12px] text-fg-3" x-text="n('{{ $k }}')"></span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="relative" @keydown.escape.stop="sOpen = false" @click.outside="sOpen = false">
                <button type="button" class="qa-btn" :aria-expanded="sOpen" aria-haspopup="listbox" @click="sOpen = !sOpen; fOpen = false">
                    <x-icon name="arrow-up-down" :size="16" />Sort: <span x-text="sorts[sort]"></span>
                </button>
                <ul x-cloak x-show="sOpen" role="listbox" aria-label="Sort the Inbox" class="{{ $pop }} min-w-44 p-1">
                    <template x-for="(label, k) in sorts" :key="k">
                        <li><button type="button" role="option" :aria-selected="sort === k" class="flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover" :class="sort === k && 'font-semibold'"
                                    @click="sort = k; sOpen = false; order($refs.body)"><span x-text="label"></span><span class="ml-auto text-accent" x-show="sort === k"><x-icon name="check" :size="14" /></span></button></li>
                    </template>
                </ul>
            </div>

            <span class="ml-auto text-[12px] text-fg-3" x-show="sel.length" x-cloak aria-live="polite" x-text="'Showing ' + shown() + ' of ' + live().length"></span>
        </div>

        <table class="tbl">
            <thead>
                <tr>
                    <th class="w-[34%]">Item</th>
                    <th>Arrived from</th>
                    <th>Due</th>
                    <th class="w-60">Project</th>
                    <th class="w-60"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody x-ref="body">
                @foreach ($items as $i)
                    <tr x-data="{ ask: false }" x-show="!gone.includes({{ $i['id'] }}) && match('{{ $key($i) }}')" data-at="{{ $i['at'] }}" data-due="{{ $i['dueAt'] }}">
                        <td>
                            <div class="flex items-start gap-2.5">
                                <x-icon :name="['ics' => 'calendar-days', 'email' => 'mail', 'assigned' => 'user'][$i['from']]" :size="16" class="mt-0.5 text-fg-3" />
                                <div class="min-w-0">
                                    <p class="font-semibold text-fg">{{ $i['title'] }}</p>
                                    <p class="text-[12px] text-fg-3">{{ $i['meta'] }}@if($i['attachments']) · <x-icon name="paperclip" :size="12" class="inline -mt-0.5" /> {{ $i['attachments'] }} file{{ $i['attachments'] > 1 ? 's' : '' }}@endif</p>
                                    @if ($i['body'])<p class="mt-1 text-[12px] text-fg-2 max-w-[44ch] line-clamp-2">{{ $i['body'] }}</p>@endif
                                </div>
                            </div>
                        </td>
                        <td>
                            @if (in_array($i['from'], ['ics', 'assigned']))<span data-route="{{ MockData::route($i['source']) }}"><x-chip :code="$i['source']" /></span> <span class="text-[12px] text-fg-3 ml-1">{{ $i['from'] === 'ics' ? MockData::routes()[$i['source']]['name'] : 'assigned by ' . $i['by'] }}</span>
                            @else<span class="badge"><x-icon name="mail" :size="12" />Email</span>@endif
                        </td>
                        <td class="num text-fg-2">{{ $i['due'] ?? 'None' }}</td>
                        <td>
                            @if ($i['from'] === 'assigned')
                                {{-- BR03: the task already belongs to the project; it is only waiting for an answer --}}
                                <span class="inline-flex items-center gap-2" data-route="{{ MockData::route($i['source']) }}"><span class="dot-route"></span>{{ MockData::routes()[$i['source']]['name'] }}</span>
                            @else
                                <select class="input" aria-label="Project for {{ $i['title'] }}">
                                    <option>Only me</option>
                                    @foreach (collect(MockData::projects())->where('archived', false) as $p)<option>{{ $p['name'] }}</option>@endforeach
                                </select>
                            @endif
                        </td>
                        <td class="text-right">
                            @if ($i['from'] === 'assigned')
                                <div class="flex items-center justify-end gap-2">
                                    <x-btn size="sm" @click="gone = [...gone, {{ $i['id'] }}]; $store.tasks.toast('“{{ $i['title'] }}” declined. It stays in the project with no one on it')">Decline</x-btn>
                                    <x-btn size="sm" variant="primary" icon="check" @click="gone = [...gone, {{ $i['id'] }}]; $store.tasks.toast('“{{ $i['title'] }}” is in My tasks')">Accept</x-btn>
                                </div>
                            @else
                            <div class="flex items-center justify-end gap-2" x-show="!ask">
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="ask = true" aria-label="Delete “{{ $i['title'] }}”" title="Delete, not a task"><x-icon name="trash-2" :size="16" /></button>
                                <x-btn size="sm" variant="primary" icon="arrow-up-right">Convert to task</x-btn>
                            </div>
                            <div class="flex items-center justify-end gap-2" x-show="ask" x-cloak>
                                <span class="text-[12px] text-fg-2">Delete this item?</span>
                                <x-btn size="sm" variant="danger" @click="gone = [...gone, {{ $i['id'] }}]; $dispatch('app-toast', 'Deleted “{{ $i['title'] }}”')">Delete</x-btn>
                                <x-btn size="sm" @click="ask = false">Cancel</x-btn>
                            </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <x-empty x-show="shown() === 0" x-cloak icon="filter" title="No items match these filters" text="Clear the filters to see everything in your Inbox."><x-btn size="sm" @click="sel = []">Clear filters</x-btn></x-empty>

        <div class="mt-8 flex items-start gap-3 rounded-lg border border-line bg-panel px-4 py-3 max-w-[760px]">
            <x-icon name="info" :size="16" class="mt-0.5 text-accent-text" />
            <p class="text-fg-2 text-[13px]">Forward a deadline email to your Inbox address and it shows up here with its subject as the title, the body as the description and the attachments kept. <a class="text-accent-text underline underline-offset-2" href="{{ url('/mockup/email') }}">See your address</a></p>
        </div>
    </div>
</x-shell>
