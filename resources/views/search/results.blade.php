{{-- BR04.05 (2026-11-30): trang kết quả tìm kiếm như "search results" của Asana. Dữ liệu SearchService::results; lọc, sắp xếp
     là form GET nên giữ được link, nút Back. Bộ lọc chỉ áp cho Tasks (như Asana); Title only áp cho mọi tab. --}}
@php
    $q = trim($in['q'] ?? '');
    $type = $in['type'];
    $tabs = ['tasks' => 'Tasks', 'messages' => 'Messages', 'projects' => 'Projects', 'pages' => 'Pages'];
    $tz = auth()->user()->timezone;
    $keep = array_filter(['q' => $q, 'title_only' => $in['title_only'] ?? null]); // đổi tab giữ từ khóa, Title only; bỏ bộ lọc của Tasks
    $day = function (?string $v) use ($tz) {
        if (! $v) {
            return '';
        }
        $d = \Carbon\Carbon::parse($v)->tz($tz);
        return $d->format($d->year === now($tz)->year ? 'M j' : 'M j, Y');
    };
    $due = fn (?string $v) => $v ? \Carbon\Carbon::parse(substr($v, 0, 10))->format(substr($v, 0, 4) == now($tz)->year ? 'M j' : 'M j, Y') : '';
    $filtered = collect(['project', 'assignee', 'status', 'due'])->contains(fn ($k) => ! in_array($in[$k] ?? null, [null, '', 'all', 'any'], true));
    $sel = 'input h-8 w-auto py-0 pr-7 text-[13px]';
@endphp
<x-app-shell title="Search" active="search">
<div class="flex h-full flex-col">
    <div class="px-6 pt-3 max-md:px-4">
        <h1 class="text-xl font-semibold tracking-tight text-fg">{{ $q === '' ? 'Search' : '"'.$q.'" search results' }}</h1>
        @if ($data)
            <nav class="mt-3 flex gap-1 overflow-x-auto border-b border-line" aria-label="Result types">
                @foreach ($tabs as $k => $label)
                    <a href="{{ route('search.results', $keep + ['type' => $k]) }}" @if ($k === $type) aria-current="page" @endif
                       class="-mb-px flex h-9 items-center whitespace-nowrap border-b-2 px-2.5 text-[13px] font-semibold {{ $k === $type ? 'border-accent text-fg' : 'border-transparent text-fg-3 hover:text-fg-2' }}">{{ $label }} ({{ $data['counts'][$k] }})</a>
                @endforeach
            </nav>
        @endif
    </div>

    @if (! $data)
        <x-empty icon="search" title="Search your work" text="Type a word in the search box above and press Enter to find it in task names, descriptions, comments, messages and pages." class="flex-1 justify-center" />
    @else
        <form method="GET" action="{{ route('search.results') }}" x-data="searchFilters(@js($in['due'] ?? 'any'))" @change="go($event)"
              class="flex flex-wrap items-center gap-2 border-b border-line px-6 py-2 max-md:px-4" role="toolbar" aria-label="Filter and sort results">
            <input type="hidden" name="q" value="{{ $q }}"><input type="hidden" name="type" value="{{ $type }}">
            @if ($type === 'tasks')
                <label class="sr-only" for="sr-project">Located</label>
                <select id="sr-project" name="project" class="{{ $sel }}">
                    <option value="">Located: anywhere</option>
                    <option value="my" @selected(($in['project'] ?? '') === 'my')>My tasks</option>
                    @foreach ($projects as $p)<option value="{{ $p->id }}" @selected(($in['project'] ?? '') == $p->id)>{{ $p->name }}</option>@endforeach
                </select>
                <label class="sr-only" for="sr-assignee">Assignee</label>
                <select id="sr-assignee" name="assignee" class="{{ $sel }}">
                    <option value="">Assignee: anyone</option>
                    <option value="me" @selected(($in['assignee'] ?? '') === 'me')>Me</option>
                    <option value="none" @selected(($in['assignee'] ?? '') === 'none')>No assignee</option>
                    @foreach ($people as $p)<option value="{{ $p->id }}" @selected(($in['assignee'] ?? '') == $p->id)>{{ $p->name }}</option>@endforeach
                </select>
                <label class="sr-only" for="sr-collaborator">Collaborators</label>
                <select id="sr-collaborator" name="collaborator" class="{{ $sel }}">
                    <option value="">Collaborators: anyone</option>
                    <option value="me" @selected(($in['collaborator'] ?? '') === 'me')>Me</option>
                    @foreach ($people as $p)<option value="{{ $p->id }}" @selected(($in['collaborator'] ?? '') == $p->id)>{{ $p->name }}</option>@endforeach
                </select>
                <label class="sr-only" for="sr-status">Status</label>
                <select id="sr-status" name="status" class="{{ $sel }}">
                    @foreach (['all' => 'Status: all', 'open' => 'Incomplete', 'done' => 'Completed'] as $k => $label)<option value="{{ $k }}" @selected(($in['status'] ?? 'all') === $k)>{{ $label }}</option>@endforeach
                </select>
                <label class="sr-only" for="sr-due">Due date</label>
                <select id="sr-due" name="due" class="{{ $sel }}" x-model="due">
                    @foreach (['any' => 'Due date: any', 'yesterday' => 'Yesterday', 'today' => 'Today', 'tomorrow' => 'Tomorrow', 'last7' => 'Within the last 7 days', 'next7' => 'Within the next 7 days', 'range' => 'Date range', 'none' => 'No due date'] as $k => $label)
                        <option value="{{ $k }}" @selected(($in['due'] ?? 'any') === $k)>{{ $label }}</option>
                    @endforeach
                </select>
                <template x-if="due === 'range'">
                    <span class="flex items-center gap-1.5 text-[13px] text-fg-3">
                        <x-date-field name="from" :value="json_encode($in['from'] ?? '')" label="'From'" placeholder="From" size="h-8" class="w-36" />
                        <span aria-hidden="true">–</span>
                        <x-date-field name="to" :value="json_encode($in['to'] ?? '')" label="'To'" placeholder="To" size="h-8" class="w-36" />
                    </span>
                </template>
            @endif
            <label class="flex h-8 items-center gap-1.5 px-1 text-[13px] text-fg-2">
                <input type="hidden" name="title_only" value="0"><input type="checkbox" name="title_only" value="1" class="accent-[var(--accent)]" @checked($in['title_only'] ?? false)> Title only
            </label>
            @if ($filtered)
                <a href="{{ route('search.results', $keep + ['type' => $type]) }}" class="text-[13px] text-accent-text hover:underline">Reset filters</a>
            @endif
            @if ($type === 'tasks')
                <label class="sr-only" for="sr-sort">Sort</label>
                <select id="sr-sort" name="sort" class="{{ $sel }} ml-auto max-md:ml-0">
                    @foreach (['relevance' => 'Sort: Relevance', 'due' => 'Sort: Due date', 'modified' => 'Sort: Last modified', 'created' => 'Sort: Creation time'] as $k => $label)
                        <option value="{{ $k }}" @selected(($in['sort'] ?? 'relevance') === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            @endif
            <noscript><x-btn size="sm" type="submit">Search</x-btn></noscript>
        </form>

        <div class="min-h-0 flex-1 overflow-auto px-6 pb-8 max-md:px-4">
            @if (! $data['rows'])
                <x-empty icon="search" title="There isn’t anything here" text="Try clearing your filters or switching types to see more results.">
                    @if ($filtered)<x-btn size="sm" variant="primary" href="{{ route('search.results', $keep + ['type' => $type]) }}">Reset filters</x-btn>@endif
                </x-empty>
            @else
                <div class="max-lg:overflow-x-auto"><table class="tbl">
                    @if ($type === 'tasks')
                        <thead><tr><th>Task name</th><th class="w-48">Assignee</th><th class="w-32">Due date</th><th class="w-56">Projects</th></tr></thead>
                        <tbody>
                            @foreach ($data['rows'] as $r)
                                <tr class="row-hover">
                                    <td>
                                        <a href="{{ $r['url'] }}" class="flex min-w-0 items-center gap-2 hover:underline underline-offset-2">
                                            <x-icon :name="$r['milestone'] ? 'diamond' : ($r['done'] ? 'circle-check' : 'circle')" :size="16" class="shrink-0 {{ $r['done'] ? 'text-ok' : 'text-fg-3' }}" />
                                            <span class="min-w-0">
                                                <span class="block truncate {{ $r['done'] ? 'text-fg-3' : '' }}">{{ $r['title'] }}</span>
                                                @if ($r['parent'])<span class="block truncate text-[12px] text-fg-3">Subtask of {{ $r['parent'] }}</span>@endif
                                            </span>
                                            @if ($r['done'])<span class="sr-only">, completed</span>@endif
                                        </a>
                                    </td>
                                    <td>@if ($r['assignee'])<span class="flex items-center gap-2"><x-avatar :name="$r['assignee']" :size="22" /><span class="truncate">{{ $r['assignee'] }}</span></span>@endif</td>
                                    <td class="num text-fg-2">{{ $due($r['due']) }}</td>
                                    <td><span class="flex items-center gap-2 text-fg-2">@if ($r['route'])<span class="dot-route" data-route="{{ $r['route'] }}"></span>@endif<span class="truncate">{{ $r['place'] }}</span>@if ($r['archived'])<span class="badge">Archived</span>@endif</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    @elseif ($type === 'projects')
                        <thead><tr><th>Project name</th></tr></thead>
                        <tbody>
                            @foreach ($data['rows'] as $r)
                                <tr class="row-hover"><td><a href="{{ $r['url'] }}" class="flex items-center gap-2 hover:underline underline-offset-2"><span class="dot-route" data-route="{{ $r['route'] }}"></span>{{ $r['title'] }}@if ($r['archived'])<span class="badge">Archived</span>@endif</a></td></tr>
                            @endforeach
                        </tbody>
                    @else
                        <thead><tr><th>{{ $type === 'messages' ? 'Message' : 'Page' }}</th>@if ($type === 'messages')<th class="w-48">Author</th>@endif<th class="w-56">{{ $type === 'messages' ? 'Project' : 'Located' }}</th><th class="w-32">{{ $type === 'messages' ? 'Last activity' : 'Last modified' }}</th></tr></thead>
                        <tbody>
                            @foreach ($data['rows'] as $r)
                                <tr class="row-hover">
                                    <td><a href="{{ $r['url'] }}" class="flex min-w-0 items-center gap-2 hover:underline underline-offset-2"><x-icon :name="$type === 'messages' ? 'message-square' : 'file-text'" :size="15" class="shrink-0 text-fg-3" /><span class="truncate">{{ $r['title'] }}</span></a></td>
                                    @if ($type === 'messages')<td>@if ($r['author'])<span class="flex items-center gap-2"><x-avatar :name="$r['author']" :size="22" /><span class="truncate">{{ $r['author'] }}</span></span>@endif</td>@endif
                                    <td><span class="flex items-center gap-2 text-fg-2">@if ($r['route'])<span class="dot-route" data-route="{{ $r['route'] }}"></span>@endif<span class="truncate">{{ $r['place'] }}</span></span></td>
                                    <td class="num text-fg-2">{{ $day($r['at']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endif
                </table></div>
                @if ($data['counts'][$type] > $data['limit'])
                    <p class="py-3 text-[13px] text-fg-3">Showing the first {{ $data['limit'] }} of {{ $data['counts'][$type] }}. Add a word or a filter to narrow the results.</p>
                @endif
            @endif
        </div>
    @endif
</div>
</x-app-shell>
