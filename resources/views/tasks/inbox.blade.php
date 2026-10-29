@php
    use Illuminate\Support\Carbon;
    // Chép từ mockup/inbox. Mỗi nguồn một khóa lọc: từng nguồn lịch, email, việc dự án giao cho tôi.
    $tz = auth()->user()->timezone;
    $key = fn ($t) => $t['pending'] ? 'assigned' : ($t['calendar_source_id'] ? 'cal:' . $t['calendar_source_id'] : $t['source']);
    $cals = $sources->filter(fn ($c) => collect($items)->contains(fn ($t) => $key($t) === 'cal:' . $c->id));
    $others = ['email' => ['Email', 'mail'], 'assigned' => ['Assigned to me', 'user']];
    $fmt = fn (string $due) => Carbon::parse($due)->format((substr($due, 0, 4) == now($tz)->year ? 'M j' : 'M j, Y') . (strlen($due) > 10 ? ', H:i' : ''));
    $chip = 'inline-flex items-center gap-1.5 h-8 px-3 rounded-full border border-line-strong text-[13px] text-fg-2 hover:bg-hover';
    $on = 'bg-accent-soft !border-accent !text-fg';
    $pop = 'panel-slide absolute z-40 left-0 top-full mt-1.5 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]';
    $rows = collect($items)->map(fn ($t) => ['id' => $t['id'], 'key' => $key($t), 'title' => $t['title']])->all();
@endphp
<x-app-shell title="Inbox" active="inbox">
    <x-page-head title="Inbox" sub="Items from calendars, emails and projects. Convert an item to a task, or accept a task someone gave you, and it leaves the Inbox.">
        <x-slot:actions>
            <x-btn icon="mail" href="{{ url('/settings/inbox-address') }}">Inbox address</x-btn>
        </x-slot:actions>
    </x-page-head>

    <div class="px-6 pb-8" x-data="inbox(@js($rows))">
        <div class="flex items-center gap-1 pb-3" role="toolbar" aria-label="Filter and sort the Inbox" x-show="live().length">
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
                                <button type="button" class="{{ $chip }}" :aria-pressed="sel.includes('cal:{{ $c->id }}')" :class="sel.includes('cal:{{ $c->id }}') && '{{ $on }}'" @click="toggle('cal:{{ $c->id }}')">
                                    <span class="size-2 rounded-full" style="background: {{ $c->color ?: 'var(--accent)' }}"></span>{{ $c->name }}<span class="num text-[12px] text-fg-3" x-text="n('cal:{{ $c->id }}')"></span>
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

            <span class="ml-auto text-[12px] text-fg-3 num" aria-live="polite" x-text="sel.length ? 'Showing ' + shown() + ' of ' + live().length : live().length + (live().length === 1 ? ' item' : ' items')"></span>
        </div>

        <table class="tbl" x-show="live().length" @if (! $items) x-cloak @endif>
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
                @foreach ($items as $i => $t)
                    @php $r = "rows[$i]"; @endphp
                    <tr x-show="!gone.includes({{ $t['id'] }}) && match('{{ $key($t) }}')" data-at="{{ $t['created_at'] }}" data-due="{{ $t['due'] ? (strlen($t['due']) > 10 ? $t['due'] : $t['due'] . 'T23:59') : '' }}">
                        <td>
                            <div class="flex items-start gap-2.5">
                                <x-icon :name="$t['pending'] ? 'user' : ($t['source'] === 'email' ? 'mail' : 'calendar-days')" :size="16" class="mt-0.5 text-fg-3" />
                                <div class="min-w-0">
                                    <p class="font-semibold text-fg">{{ $t['title'] }}</p>
                                    <p class="text-[12px] text-fg-3">Added {{ Carbon::parse($t['created_at'])->tz($tz)->format('M j, H:i') }}</p>
                                    @if ($t['description'])<p class="mt-1 text-[12px] text-fg-2 max-w-[44ch] line-clamp-2">{{ $t['description'] }}</p>@endif
                                </div>
                            </div>
                        </td>
                        <td>
                            @if ($t['pending'])
                                <span class="text-[12px] text-fg-3">assigned by {{ $t['from'] ?? 'someone' }}</span>
                            @elseif ($t['calendar_source_id'])
                                <span class="inline-flex items-center gap-2 text-[12px] text-fg-2"><span class="size-2 rounded-full" style="background: {{ $sources[$t['calendar_source_id']]->color ?? 'var(--accent)' }}"></span>{{ $t['from'] }}</span>
                            @else
                                <span class="badge"><x-icon name="mail" :size="12" />Email</span>
                            @endif
                        </td>
                        <td class="num text-fg-2">{{ $t['due'] ? $fmt($t['due']) : 'None' }}</td>
                        <td>
                            @if ($t['pending'])
                                {{-- BR03: việc đã thuộc dự án, chỉ chờ trả lời --}}
                                <span class="inline-flex items-center gap-2"><x-icon name="folder-kanban" :size="15" class="text-fg-3" />{{ $t['project']['name'] }}</span>
                            @else
                                <select class="input" x-ref="p{{ $t['id'] }}" aria-label="Project for {{ $t['title'] }}">
                                    <option value="">Only me</option>
                                    @foreach ($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                                </select>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if ($t['pending'])
                                    <x-btn size="sm" @click="respond({{ $r }}, 'decline')">Decline</x-btn>
                                    <x-btn size="sm" variant="primary" icon="check" @click="respond({{ $r }}, 'accept')">Accept</x-btn>
                                @else
                                    {{-- Xóa ngay kèm Undo trong thông báo (BR37); Convert đưa vào dự án đã chọn --}}
                                    <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="remove({{ $r }})" aria-label="Delete “{{ $t['title'] }}”" title="Delete, not a task"><x-icon name="trash-2" :size="16" /></button>
                                    <x-btn size="sm" variant="primary" icon="arrow-up-right" @click="convert({{ $r }}, $refs.p{{ $t['id'] }})">Convert to task</x-btn>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <x-empty x-show="live().length && shown() === 0" x-cloak icon="filter" title="No items match these filters" text="Clear the filters to see everything in your Inbox."><x-btn size="sm" @click="sel = []">Clear filters</x-btn></x-empty>
        <x-empty x-show="!live().length" :x-cloak="(bool) $items" icon="inbox" title="You are all caught up" text="New calendar events, emails you forward and tasks someone gives you land here." />

        <div class="mt-8 flex items-start gap-3 rounded-lg border border-line bg-panel px-4 py-3 max-w-[760px]">
            <x-icon name="info" :size="16" class="mt-0.5 text-accent-text" />
            <p class="text-fg-2 text-[13px]">Forward a deadline email to your Inbox address and it shows up here with its subject as the title, the body as the description and the attachments kept. <a class="text-accent-text underline underline-offset-2" href="{{ url('/settings/inbox-address') }}">See your address</a></p>
        </div>
    </div>
</x-app-shell>
