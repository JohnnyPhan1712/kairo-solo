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
    // Mục 21.10: nhóm hạn tính theo múi giờ trong Profile (không theo đồng hồ trình duyệt); tuần kết thúc Chủ nhật
    $now = now($tz);
    $groups = ['Overdue', 'Today', 'This week', 'Later', 'No due date'];
    $group = function ($t) use ($now, $tz) {
        if (! $t['due']) {
            return 4;
        }
        $due = strlen($t['due']) > 10 ? Carbon::parse($t['due'], $tz) : Carbon::parse($t['due'], $tz)->endOfDay();

        return match (true) { $due->lt($now) => 0, $due->isSameDay($now) => 1, $due->lte($now->copy()->endOfWeek()) => 2, default => 3 };
    };
    // Đợt 12 (như Inbox của Asana): khi xếp theo lúc đến, nhóm Today / Past 7 days / Earlier theo giờ Profile
    $times = ['Today', 'Past 7 days', 'Earlier'];
    $when = function ($t) use ($now, $tz) {
        $at = Carbon::parse($t['created_at'])->tz($tz);

        return $at->isSameDay($now) ? 0 : ($at->gte($now->copy()->startOfDay()->subDays(7)) ? 1 : 2);
    };
    $rows = collect($items)->map(fn ($t) => ['id' => $t['id'], 'key' => $key($t), 'title' => $t['title'],
        'group' => $group($t), 'when' => $when($t), 'pending' => $t['pending']])->all();
    // Nút thao tác chỉ hiện khi rê chuột hoặc focus vào dòng; màn hình cảm ứng (không rê được) luôn hiện
    $reveal = 'opacity-0 group-hover:opacity-100 group-focus-within:opacity-100 [@media(hover:none)]:opacity-100';
    // Nút trên thanh nổi đen khi chọn nhiều (như thanh của My tasks)
    $bb = 'inline-flex h-8 items-center gap-1.5 rounded-md px-2.5 text-[13px] text-white/85 hover:bg-white/15 hover:text-white';
@endphp
<x-app-shell title="Inbox" active="inbox">
    {{-- Đợt 26 như Inbox của Asana: tiêu đề, thanh lọc, đường kẻ trải hết chiều rộng; nội dung mỗi mục ở cột giữa 800px --}}
    <div class="w-full pb-24">
    <x-page-head title="Inbox" class="border-b border-line">
        <x-slot:actions>
            <x-btn @click="$dispatch('open-settings', 'notifications')">Manage notifications</x-btn>
        </x-slot:actions>
    </x-page-head>

    <div x-data="inbox(@js($rows))"
         @keydown.ctrl.a="$event.target.matches('input, textarea') || ($event.preventDefault(), pickAll(true))" @keydown.meta.a="$event.target.matches('input, textarea') || ($event.preventDefault(), pickAll(true))">
        <div class="flex items-center gap-1 border-b border-line px-6 py-2" role="toolbar" aria-label="Filter and sort the Inbox" x-show="live().length">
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
                                    <span class="size-2 rounded-full bg-[var(--ink)]" data-route="{{ $c->color ?: 4 }}"></span>{{ $c->name }}<span class="num text-[12px] text-fg-3" x-text="n('cal:{{ $c->id }}')"></span>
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
                    <p class="mt-4 mb-2 text-[12px] font-semibold text-fg-3">Due</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ([0, 1, 2, 4] as $g)
                            <button type="button" class="{{ $chip }}" :aria-pressed="sel.includes('due:{{ $g }}')" :class="sel.includes('due:{{ $g }}') && '{{ $on }}'" @click="toggle('due:{{ $g }}')">
                                {{ $groups[$g] }}<span class="num text-[12px] text-fg-3" x-text="n('due:{{ $g }}')"></span>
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

        {{-- Đợt 12: một cột, mỗi mục một dòng (tiêu đề + một dòng phụ); nhóm theo lúc đến, hoặc theo hạn khi xếp "Due soonest" --}}
        <div x-ref="body" role="list" aria-label="Inbox items" x-show="live().length || Object.keys(converted).length" @if (! $items) x-cloak @endif>
            @foreach ($items as $i => $t)
                @php
                    $r = "rows[$i]";
                    $added = 'Added ' . Carbon::parse($t['created_at'])->tz($tz)->format('M j, H:i');
                    $ev = $t['event'];
                    $evAt = fn ($at, $f) => Carbon::parse($at)->tz($tz)->format($f);
                    $src = match (true) {
                        $t['pending'] => 'Assigned by ' . ($t['from'] ?? 'someone') . ' · ' . $t['project']['name'],
                        $t['source'] === 'email' => 'Email' . ($t['sender'] ? ' from ' . $t['sender'] : ''),
                        default => $t['from'] ?: 'Calendar',
                    };
                @endphp
                {{-- Mục 21.3: bấm vào dòng (trừ nút, link, ô chọn) mở rộng tại chỗ; thu lại bằng nút mũi tên. Đang bôi đen thì không mở. --}}
                <div role="listitem" class="group relative px-6" :class="[!open && !converted[{{ $t['id'] }}] && 'cursor-pointer hover:bg-hover', picked.includes({{ $t['id'] }}) && '!bg-accent-soft']" data-id="{{ $t['id'] }}"
                     x-data="{ open: false }" x-show="!gone.includes({{ $t['id'] }}) && (converted[{{ $t['id'] }}] || show({{ $r }}))"
                     data-group="{{ $rows[$i]['group'] }}" data-when="{{ $rows[$i]['when'] }}" data-at="{{ $t['created_at'] }}" data-due="{{ $t['due'] ? (strlen($t['due']) > 10 ? $t['due'] : $t['due'] . 'T23:59') : '' }}"
                     {{-- Chọn nhiều như My tasks (Đợt 12): Ctrl/Cmd+click thêm hoặc bỏ, Shift+click chọn dải; Pending không chọn được (BR03) --}}
                     @mousedown="($event.shiftKey || $event.ctrlKey || $event.metaKey) && $event.preventDefault()" @click.capture="modPick($event, {{ $r }})"
                     @click="$event.target.closest('button, a, input') || (picked = [], open || converted[{{ $t['id'] }}] || String(window.getSelection()) || (open = true))">
                    <div class="mx-auto flex max-w-[800px] items-start gap-1.5 border-b border-line py-2.5">{{-- Đợt 26: kẻ ngắn theo cột giữa (người dùng chọn) --}}
                    <span class="w-1 shrink-0"></span>
                    <button type="button" x-show="!converted[{{ $t['id'] }}]" class="btn btn-quiet btn-icon btn-sm shrink-0" :aria-expanded="open" aria-label="Details of “{{ $t['title'] }}”" @click="open = !open">
                        <x-icon name="chevron-right" :size="15" class="transition-transform" ::class="open && 'rotate-90'" />
                    </button>
                    <span x-show="converted[{{ $t['id'] }}]" x-cloak class="grid h-7 w-7 shrink-0 place-items-center text-ok"><x-icon name="circle-check" :size="16" /></span>
                    <x-icon :name="$t['pending'] ? 'user' : ($t['source'] === 'email' ? 'mail' : 'calendar-days')" :size="16" class="mt-1.5 shrink-0 text-fg-3" />
                    <div class="min-w-0 flex-1 pt-0.5">
                        <p class="font-semibold" :class="[!open && 'truncate', converted[{{ $t['id'] }}] ? 'text-fg-3' : 'text-fg']" title="{{ $t['title'] }}">{{ $t['title'] }}</p>
                        <p class="truncate text-[12px] text-fg-3 num" x-show="!open && !converted[{{ $t['id'] }}]">
                            @unless ($t['pending'])<span class="mr-1 inline-block size-2 rounded-full bg-[var(--ink)] align-middle" data-route="{{ $sources[$t['calendar_source_id']]->color ?? 4 }}" @if (! $t['calendar_source_id']) hidden @endif></span>@endunless{{ $src }} · {{ $added }}@if ($t['due']) · Due {{ $fmt($t['due']) }}@endif
                        </p>
                        {{-- Đợt 12: Convert xong dòng ở lại, có nút mở ngay việc vừa tạo (panel ở nơi việc nằm) --}}
                        <p x-show="converted[{{ $t['id'] }}]" x-cloak class="text-[12px] text-fg-3">Converted to a task in <span class="text-fg-2" x-text="converted[{{ $t['id'] }}]?.where"></span></p>
                        <div x-show="open && !converted[{{ $t['id'] }}]" x-cloak class="mt-1 space-y-2 text-[12px]">
                            <p class="text-fg-3 num">{{ $src }} · {{ $added }}@if ($t['due']) · Due {{ $fmt($t['due']) }}@endif</p>
                            @if ($ev)
                                <p class="text-fg-2 num"><x-icon name="clock" :size="13" class="inline -mt-0.5 mr-1 text-fg-3" />{{ $ev['all_day'] ? $evAt($ev['start'], 'D, M j') . ', all day' : $evAt($ev['start'], 'D, M j, H:i') . ($ev['end'] ? ' – ' . $evAt($ev['end'], 'H:i') : '') }}</p>
                                {{-- 2026-11-05: dữ liệu .ics không tin cậy, luôn escape; link chỉ http/https (chặn javascript:) --}}
                                @if ($ev['categories'])<p class="text-fg-2"><x-icon name="graduation-cap" :size="13" class="inline -mt-0.5 mr-1 text-fg-3" /><span class="sr-only">Course: </span>{{ $ev['categories'] }}</p>@endif
                                @if ($ev['location'])<p class="text-fg-2 break-words"><x-icon name="map-pin" :size="13" class="inline -mt-0.5 mr-1 text-fg-3" /><span class="sr-only">Location: </span>{{ $ev['location'] }}</p>@endif
                                @if ($ev['url'] && preg_match('#^https?://#i', $ev['url']))
                                    <p class="min-w-0"><a class="inline-flex max-w-full items-center gap-1 text-accent-text underline underline-offset-2" href="{{ $ev['url'] }}" target="_blank" rel="noopener noreferrer"><x-icon name="link" :size="13" class="shrink-0 text-fg-3" /><span class="truncate">{{ $ev['url'] }}</span><x-icon name="external-link" :size="12" /></a></p>
                                @endif
                                @if ($ev['organizer'])<p class="text-fg-3">Organizer: <span class="text-fg-2">{{ $ev['organizer'] }}</span></p>@endif
                                @if ($ev['attendees'])<p class="text-fg-3 break-words">Attendees: <span class="text-fg-2">{{ $ev['attendees'] }}</span></p>@endif
                            @endif
                            @if ($t['description'])<p class="text-fg-2 whitespace-pre-line break-words max-w-[72ch]">{{ \App\Support\Html::plain($t['description']) }}</p>@endif
                            @if ($t['files'])
                                <ul class="flex flex-wrap gap-2">
                                    @foreach ($t['files'] as $f)
                                        <li><a class="badge hover:bg-hover" href="{{ $f['url'] }}" target="_blank" rel="noopener"><x-icon name="paperclip" :size="12" />{{ $f['name'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                            @php
                                // Mục lịch không có link nguồn (người dùng thấy thừa, 2026-11-05)
                                [$srcText, $srcUrl] = match (true) {
                                    $t['pending'] => ['Open project', url('/projects/' . $t['project']['id'])],
                                    $t['source'] === 'email' => ['Open Inbox address', url('/settings/inbox-address')],
                                    default => [null, null],
                                };
                            @endphp
                            @if ($srcUrl)
                                <a class="inline-flex items-center gap-1 text-accent-text underline underline-offset-2" href="{{ $srcUrl }}">{{ $srcText }}<x-icon name="external-link" :size="12" /></a>
                            @endif
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <template x-if="converted[{{ $t['id'] }}]">
                            <a class="btn btn-sm" :href="converted[{{ $t['id'] }}].href"><x-icon name="arrow-up-right" :size="15" />Open task</a>
                        </template>
                        @if ($t['pending'])
                            {{-- BR03: việc đã thuộc dự án, chỉ chờ trả lời --}}
                            <div class="flex items-center gap-2 {{ $reveal }}">
                                <x-btn size="sm" @click="respond({{ $r }}, 'decline')">Decline</x-btn>
                                <x-btn size="sm" variant="primary" icon="check" @click="respond({{ $r }}, 'accept')">Accept</x-btn>
                            </div>
                        @else
                            {{-- Xóa ngay kèm Undo (BR40), tách xa nút Convert (21.2) --}}
                            <div x-show="!converted[{{ $t['id'] }}]" class="flex items-center gap-2 {{ $reveal }}">
                                <button type="button" class="btn btn-quiet btn-icon btn-sm mr-3" @click="remove({{ $r }})" aria-label="Delete “{{ $t['title'] }}”" title="Delete, not a task"><x-icon name="trash-2" :size="16" /></button>
                                <div class="relative flex" x-data="{ menu: false }" @keydown.escape.stop="menu = false" @click.outside="menu = false">
                                    <x-btn size="sm" variant="primary" icon="arrow-up-right" @click="convert({{ $r }})" :class="$projects->isNotEmpty() ? 'rounded-r-none' : ''">Convert to task</x-btn>
                                    @if ($projects->isNotEmpty())
                                        {{-- UC10 3a: dự án mình Biên tập trở lên, chưa lưu trữ --}}
                                        <button type="button" class="btn btn-primary btn-sm btn-icon rounded-l-none border-l border-l-[color-mix(in_oklch,var(--bg)_35%,transparent)]" :aria-expanded="menu" aria-haspopup="menu" aria-label="Convert “{{ $t['title'] }}” into a project" @click="menu = !menu"><x-icon name="chevron-down" :size="15" /></button>
                                        <ul x-cloak x-show="menu" role="menu" class="{{ $pop }} !left-auto right-0 min-w-56 max-h-72 overflow-auto p-1 text-left">
                                            @foreach ($projects as $p)
                                                <li><button type="button" role="menuitem" class="flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] hover:bg-hover" @click="menu = false; convert({{ $r }}, @js($p->only('id', 'name')))"><x-icon name="folder-kanban" :size="15" class="text-fg-3" /><span class="truncate">Convert to {{ $p->name }}</span></button></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                    </div>
                </div>
            @endforeach
            {{-- Tiêu đề nhóm; order() đặt mỗi tiêu đề trước nhóm của nó --}}
            @foreach ($times as $g => $label)
                <div data-when="{{ $g }}" data-head x-cloak x-show="sort !== 'due' && whenShown({{ $g }})" class="px-6"><p class="mx-auto max-w-[800px] border-b border-line pt-5 pb-1.5 text-[13px] font-semibold text-fg-2">{{ $label }}</p></div>
            @endforeach
            @foreach ($groups as $g => $label)
                <div data-group="{{ $g }}" data-head x-cloak x-show="sort === 'due' && groupShown({{ $g }})" class="px-6"><p class="mx-auto max-w-[800px] border-b border-line pt-5 pb-1.5 text-[13px] font-semibold text-fg-2">{{ $label }}</p></div>
            @endforeach
        </div>
        <x-empty x-show="live().length && shown() === 0" x-cloak icon="filter" title="No items match these filters" text="Clear the filters to see everything in your Inbox."><x-btn size="sm" @click="sel = []">Clear filters</x-btn></x-empty>
        {{-- 21.5: thanh thao tác hàng loạt, một lần gọi máy chủ, một Undo --}}
        <div x-cloak x-show="chosen().length" role="toolbar" aria-label="Selected items"
             class="fixed bottom-6 left-1/2 z-50 flex -translate-x-1/2 items-center gap-1 rounded-xl bg-[oklch(0.2_0_0)] py-1.5 pr-1.5 pl-3 text-white shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]">
            <span class="num pr-2 text-[13px] font-semibold whitespace-nowrap" x-text="chosen().length + (chosen().length === 1 ? ' item' : ' items') + ' selected'"></span>
            <button type="button" class="{{ $bb }}" @click="bulk('convert')"><x-icon name="arrow-up-right" :size="15" />Convert to My tasks</button>
            @if ($projects->isNotEmpty())
                <div class="relative" x-data="{ menu: false }" @keydown.escape.stop="menu = false" @click.outside="menu = false">
                    <button type="button" class="{{ $bb }}" @click="menu = !menu" :aria-expanded="menu" aria-haspopup="menu">Convert to<x-icon name="chevron-down" :size="14" /></button>
                    <ul x-cloak x-show="menu" role="menu" class="panel-slide absolute z-50 left-0 bottom-full mb-1.5 min-w-56 max-h-72 overflow-auto rounded-lg border border-line-strong bg-raised p-1 text-fg shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]">
                        @foreach ($projects as $p)
                            <li><button type="button" role="menuitem" class="flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] hover:bg-hover" @click="menu = false; bulk('convert', @js($p->only('id', 'name')))"><x-icon name="folder-kanban" :size="15" class="text-fg-3" /><span class="truncate">{{ $p->name }}</span></button></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <button type="button" class="{{ $bb }} !px-0 w-8 justify-center" @click="bulk('delete')" aria-label="Delete" title="Delete"><x-icon name="trash-2" :size="16" /></button>
            <span class="mx-1 h-5 w-px bg-white/25" aria-hidden="true"></span>
            <button type="button" class="{{ $bb }} !px-0 w-8 justify-center" @click="picked = []" aria-label="Clear selection" title="Clear selection"><x-icon name="x" :size="16" /></button>
        </div>

        {{-- 21.6: chỉ dẫn email nằm ở trạng thái rỗng thay vì banner cố định --}}
        <x-empty x-show="!live().length && !Object.keys(converted).length" :x-cloak="(bool) $items" icon="inbox" title="You are all caught up" text="New calendar events, emails you forward to your Inbox address and tasks someone gives you land here.">
            <x-btn size="sm" icon="mail" @click="$dispatch('open-settings', 'email')">Inbox address</x-btn>
        </x-empty>
    </div>
    </div>
</x-app-shell>
