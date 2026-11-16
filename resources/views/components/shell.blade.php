@props(['title' => 'Kairo', 'active' => null, 'panel' => null])
@php
    use App\Support\MockData;
    $u = MockData::user();
    $nav = fn (string $screen) => url('/mockup/' . $screen);
    $cur = fn (string $key) => $active === $key ? 'page' : 'false';
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="dark" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name', 'Kairo') }}</title>
    {{-- Sidebar collapsed to icons (remembered per browser); set before the first paint so it does not jump. --}}
    <script>try { if (localStorage.getItem('kairo.mini') === '1') document.documentElement.dataset.mini = '' } catch {}</script>
    <script>window.taskState = @js(MockData::clientState());</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full overflow-hidden bg-bg text-fg" x-data="{ panel: null, drawer: false, syncing: false }"
      @keydown.escape.window="panel = null; drawer = false">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 btn btn-primary">Skip to content</a>
{{-- Icons picked from Alpine state (tab icons, field types, columns) for <x-icon-js>. --}}
<svg xmlns="http://www.w3.org/2000/svg" style="position: absolute; width: 0; height: 0; overflow: hidden" aria-hidden="true">
    @foreach (['list', 'columns-3', 'calendar', 'chart-gantt', 'info', 'layout-dashboard', 'message-square', 'paperclip', 'file-text', 'star', 'flag', 'target', 'book-open', 'graduation-cap',
        'circle-chevron-down', 'square-check', 'hash', 'type', 'user', 'calendar-clock', 'eye', 'clock', 'pencil', 'circle-check', 'circle', 'calendar-range', 'folder-kanban',
        'diamond', 'hourglass', 'circle-minus', 'image', 'file', 'link', 'notebook-pen', 'folder', 'users', 'heading-1', 'heading-2', 'heading-3', 'list-ordered',
        'list-todo', 'table', 'separator-horizontal', 'text-quote', 'square-code', 'history', 'cpu', 'eye-off', 'download', 'grip-vertical', 'x'] as $i)
        <symbol id="i-{{ $i }}" viewBox="0 0 24 24">{!! preg_match('/<svg[^>]*>(.*)<\/svg>/s', file_get_contents(resource_path("svg/icons/$i.svg")), $m) ? $m[1] : '' !!}</symbol>
    @endforeach
</svg>
<div class="flex h-full">
    <aside class="rail shrink-0 bg-rail border-r border-line flex flex-col" aria-label="Primary">
        <div class="flex items-center h-12 px-2 border-b border-line">
            <a href="{{ $nav('schedule') }}" class="mini-hide flex items-center gap-2.5 px-2">
                <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="13" height="5" rx="1.5" fill="var(--r1)"/><rect x="2" y="10" width="20" height="5" rx="1.5" fill="var(--accent)"/><rect x="8" y="17" width="14" height="4" rx="1.5" fill="var(--r4)"/></svg>
                <span class="font-bold tracking-tight text-[15px]">{{ config('app.name', 'Kairo') }}</span>
            </a>
            <button type="button" class="rail-toggle btn btn-quiet btn-icon ml-auto" x-data="{ mini: document.documentElement.hasAttribute('data-mini') }"
                    @click="mini = !mini; document.documentElement.toggleAttribute('data-mini', mini); try { localStorage.setItem('kairo.mini', mini ? '1' : '0') } catch {}"
                    :aria-label="mini ? 'Expand sidebar' : 'Collapse sidebar'" :title="mini ? 'Expand sidebar' : 'Collapse sidebar'" :aria-expanded="!mini">
                <x-icon name="panel-left-close" :size="18" class="mini-hide" /><x-icon name="panel-left-open" :size="18" class="mini-only" />
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto overflow-x-hidden px-2 py-3 flex flex-col gap-5">
            <ul class="flex flex-col gap-0.5">
                <li><a class="nav-item" href="{{ $nav('inbox') }}" aria-current="{{ $cur('inbox') }}" title="Inbox"><x-icon name="inbox" :size="17" /><span class="nav-label">Inbox</span><span class="ml-auto badge badge-accent nav-count">{{ count(MockData::inbox()) }}</span></a></li>
                <li><a class="nav-item" href="{{ $nav('my-tasks') }}" aria-current="{{ $cur('my-tasks') }}" title="My tasks"><x-icon name="list-checks" :size="17" /><span class="nav-label">My tasks</span></a></li>
                <li><a class="nav-item" href="{{ $nav('planner') }}" aria-current="{{ $cur('planner') }}" title="Planner"><x-icon name="calendar-range" :size="17" /><span class="nav-label">Planner</span></a></li>
                <li><a class="nav-item" href="{{ $nav('schedule') }}" aria-current="{{ $cur('schedule') }}" title="Schedule"><x-icon name="calendar-days" :size="17" /><span class="nav-label">Schedule</span></a></li>
                <li><a class="nav-item" href="{{ $nav('projects') }}" aria-current="{{ $cur('projects') }}" title="Projects"><x-icon name="folder-kanban" :size="17" /><span class="nav-label">Projects</span></a></li>
            </ul>

            {{-- Only starred projects show here; star them in Projects. The collapsed state is remembered across pages. --}}
            <div>
                <button type="button" class="mini-hide flex w-full items-center gap-1.5 px-2.5 pb-1.5 text-left text-[11px] font-bold tracking-wider uppercase text-fg-3 hover:text-fg-2" @click="$store.stars.toggleOpen()" :aria-expanded="$store.stars.open">
                    <x-icon name="chevron-down" :size="13" x-bind:class="$store.stars.open ? '' : '-rotate-90'" />Starred
                </button>
                <div x-show="$store.stars.open">
                    <ul class="flex flex-col gap-0.5">
                        @foreach (collect(MockData::projects())->where('archived', false) as $p)
                            <li x-show="$store.stars.has('{{ $p['code'] }}')" x-cloak><a class="nav-item" href="{{ $nav('project') }}" data-route="{{ MockData::route($p['code']) }}" title="{{ $p['name'] }}"><span class="dot-route"></span><span class="nav-label truncate">{{ $p['name'] }}</span><span class="nav-label chip-route ml-auto">{{ $p['code'] }}</span></a></li>
                        @endforeach
                    </ul>
                    <p class="mini-hide px-2.5 text-[12px] text-fg-3" x-show="!$store.stars.codes.length" x-cloak>Star a project in <a class="underline underline-offset-2" href="{{ $nav('projects') }}">Projects</a> to pin it here.</p>
                </div>
            </div>

            <div>
                <p class="mini-hide px-2.5 pb-1.5 text-[11px] font-bold tracking-wider uppercase text-fg-3">Admin</p>
                <ul class="flex flex-col gap-0.5">
                    <li><a class="nav-item" href="{{ $nav('admin-users') }}" aria-current="{{ $cur('admin-users') }}" title="Users"><x-icon name="shield" :size="17" /><span class="nav-label">Users</span></a></li>
                    <li><a class="nav-item" href="{{ $nav('audit') }}" aria-current="{{ $cur('audit') }}" title="Audit log"><x-icon name="history" :size="17" /><span class="nav-label">Audit log</span></a></li>
                </ul>
            </div>
        </nav>

        {{-- Account menu like Asana's: the avatar opens Profile, Settings and Log out. --}}
        <x-popover class="border-t border-line p-2" panel-class="w-64 p-1">
            <x-slot:trigger>
                <button type="button" class="flex w-full items-center gap-2.5 rounded-md px-1.5 h-11 text-left hover:bg-hover" :class="'{{ $active }}' === 'settings' && 'bg-hover'"
                        @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Account menu" title="{{ $u['name'] }}">
                    <x-avatar :name="$u['name']" :size="28" />
                    <span class="mini-hide min-w-0 leading-tight">
                        <span class="block truncate font-semibold text-[13px]">{{ $u['name'] }}</span>
                        <span class="block truncate text-[12px] text-fg-3">{{ $u['email'] }}</span>
                    </span>
                    <x-icon name="chevron-down" :size="15" class="mini-hide ml-auto shrink-0 text-fg-3" />
                </button>
            </x-slot:trigger>
            <div class="flex items-center gap-3 px-2.5 py-3 border-b border-line mb-1">
                <x-avatar :name="$u['name']" :size="40" />
                <div class="min-w-0 leading-tight">
                    <p class="truncate font-semibold">{{ $u['name'] }}</p>
                    <p class="truncate text-[12px] text-fg-3">{{ $u['email'] }}</p>
                </div>
            </div>
            <ul role="menu" aria-label="Account">
                <li><a role="menuitem" class="nav-item" href="{{ $nav('profile') }}"><x-icon name="user" :size="17" />Profile</a></li>
                <li><a role="menuitem" class="nav-item" href="{{ $nav('sources') }}"><x-icon name="settings" :size="17" />Settings</a></li>
                <li class="mt-1 pt-1 border-t border-line"><a role="menuitem" class="nav-item" href="{{ $nav('login') }}"><x-icon name="log-out" :size="17" />Log out</a></li>
            </ul>
        </x-popover>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col">
        <header class="h-12 shrink-0 flex items-center gap-2 px-6 border-b border-line bg-bg">
            {{-- Mockup: ô nhập tĩnh, không có dữ liệu thật để tìm (bản thật ở components/app-shell) --}}
            <div class="relative w-[340px] max-w-full">
                <x-icon name="search" :size="15" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-fg-3" />
                <input type="text" class="input pl-8" placeholder="Search tasks and projects" maxlength="100" autocomplete="off" aria-label="Search tasks and projects">
            </div>
            <a href="{{ $nav('trash') }}" aria-current="{{ $cur('trash') }}"
               class="btn btn-quiet btn-icon {{ $active === 'trash' ? 'bg-hover text-fg' : '' }}"
               aria-label="Trash" title="Trash: what you deleted in the last 30 days">
                <x-icon name="trash-2" :size="18" />
            </a>
            <div class="ml-auto flex items-center gap-1" role="toolbar" aria-label="Quick actions">
                {{-- Now bar: the time block under way (ring = share of the planned time left), or the next one. --}}
                <div x-data="nowBar" class="mr-2 flex items-center gap-2 h-8 max-w-[380px] rounded-md border border-line bg-panel pl-2 pr-1 text-[13px]" x-show="cur || next" x-cloak>
                    <template x-if="cur">
                        <div class="flex min-w-0 items-center gap-2" role="status" :aria-label="'Under way: ' + cur.t.title + ', ' + left + ' left'">
                            <svg width="18" height="18" viewBox="0 0 18 18" class="shrink-0 -rotate-90" :style="'color: var(' + (share > 0.25 ? '--ok' : '--warn') + ')'" aria-hidden="true">
                                <circle cx="9" cy="9" r="6.5" fill="none" stroke="currentColor" stroke-opacity="0.25" stroke-width="2.5" />
                                <circle cx="9" cy="9" r="6.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" pathLength="100" :stroke-dasharray="Math.round(share * 100) + ' 100'" />
                            </svg>
                            <button type="button" class="truncate font-semibold hover:underline underline-offset-2" @click="panel = cur.t.id; drawer = false" x-text="cur.t.title" :title="'Open ' + cur.t.title"></button>
                            <span class="badge shrink-0" x-show="active.length > 1" x-text="'+' + (active.length - 1)" :title="active.slice(1).map((b) => b.t.title).join(', ')"></span>
                            <span class="num shrink-0 tabular-nums" :class="share > 0.25 ? 'text-fg-2' : 'text-warn'" x-text="left"></span>
                            <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0 hover:text-ok" @click="$dispatch('app-toast', '“' + cur.t.title + '” completed'); $store.tasks.toggleDone(cur.t)" :aria-label="'Mark complete: ' + cur.t.title" title="Mark complete"><x-icon name="circle-check" :size="16" /></button>
                        </div>
                    </template>
                    <template x-if="!cur && next">
                        <a class="flex min-w-0 items-center gap-2 pr-1.5 text-fg-2" href="{{ $nav('schedule') }}" title="Open Schedule">
                            <x-icon name="clock" :size="15" class="shrink-0 text-fg-3" /><span class="shrink-0 text-fg-3">Next</span><span class="truncate" x-text="next.t.title"></span><span class="num shrink-0 text-fg-3" x-text="nextAt"></span>
                        </a>
                    </template>
                </div>
                <button type="button" class="btn btn-quiet btn-icon relative" :class="drawer && 'bg-hover'" @click="drawer = !drawer; panel = null" :aria-expanded="drawer" aria-label="Calendars" title="Calendars">
                    <x-icon name="calendar-sync" :size="19" />
                    @if (collect(MockData::sources())->contains(fn ($s) => $s['error']))<span class="absolute top-1.5 right-1.5 size-2 rounded-full bg-warn ring-2 ring-bg" aria-hidden="true"></span>@endif
                </button>
                <button type="button" class="btn btn-quiet btn-icon" @click="syncing = true; setTimeout(() => { syncing = false; $dispatch('app-toast', 'Calendars synced just now') }, 900)" aria-label="Sync all calendars. Last sync 12 minutes ago" title="Synced 12 min ago. Sync now">
                    <x-icon name="refresh-cw" :size="18" x-bind:class="syncing && 'animate-spin'" />
                </button>
            </div>
        </header>
        <div class="flex-1 min-h-0 flex overflow-hidden relative">
            <main id="main" class="flex-1 min-w-0 min-h-0 overflow-auto">
                {{ $slot }}
            </main>
            {{-- Pages without their own task panel still get one, for the now bar in the top bar. --}}
            @if ($panel) {{ $panel }} @else <x-detail-panel /> @endif
        </div>
    </div>

    <x-calendar-drawer />
</div>
<x-toast />
<x-lightbox />
</body>
</html>
