@props(['title' => 'Kairo', 'active' => null, 'panel' => null])
{{-- The real app's frame (sidebar, top bar), copied from the mockup's components/shell.blade.php without MockData.
     Shared file, owner: Phát. The parts that belong to a module are @include'd from that module's views folder, so
     their owners edit their own file and never this one. Use: <x-app-shell title="Inbox" active="inbox">...</x-app-shell> --}}
@php
    $u = auth()->user();
    $cur = fn (string $key) => $active === $key ? 'page' : 'false';
    // Now bar (FR30) on every view: a page without its own task panel gets the blocks still to come with their tasks
    // and a panel, so the bar opens the task right here. Trash has its own read-only panel.
    $nowState = $u && $panel === null && $active !== 'trash' ? app(\App\Services\MyTasksService::class)->nowState($u) : null;
    $nowPanel = $nowState !== null;
    // Đợt 22: popup bắt đầu ngày, lần đầu mở Kairo trong ngày (gọi là đánh dấu đã hiện)
    $review = $u ? app(\App\Services\DayReviewService::class)->claim($u) : null;
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="dark" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('app.name', 'Kairo') }}</title>
    {{-- Sidebar collapsed to icons (remembered per browser); set before the first paint so it does not jump. --}}
    <script>try { if (localStorage.getItem('kairo.mini') === '1') document.documentElement.dataset.mini = '' } catch {}</script>
    @vite(['resources/css/app.css', 'resources/js/kairo.js'])
</head>
<body class="h-full overflow-hidden bg-bg text-fg" x-data="{ panel: null, drawer: false, day: (() => { try { return localStorage.getItem('kairo.day') === '1' } catch { return false } })() }"
      @keydown.escape.window="panel = null; drawer = false">
@if ($nowPanel)<script>window.taskState = @js($nowState);</script>@endif
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 btn btn-primary">Skip to content</a>
{{-- Icons picked from Alpine state (tab icons, field types, columns) for <x-icon-js>. --}}
<svg xmlns="http://www.w3.org/2000/svg" style="position: absolute; width: 0; height: 0; overflow: hidden" aria-hidden="true">
    @foreach (['list', 'columns-3', 'calendar', 'chart-gantt', 'info', 'layout-dashboard', 'message-square', 'paperclip', 'file-text', 'star', 'flag', 'target', 'book-open', 'graduation-cap',
        'circle-chevron-down', 'square-check', 'hash', 'type', 'user', 'calendar-clock', 'eye', 'clock', 'pencil', 'circle-check', 'circle', 'calendar-range', 'folder-kanban',
        'diamond', 'hourglass', 'circle-minus', 'image', 'file', 'link', 'notebook-pen', 'folder', 'users', 'heading-1', 'heading-2', 'heading-3', 'list-ordered',
        'list-todo', 'table', 'separator-horizontal', 'text-quote', 'square-code', 'git-branch', 'lock', 'globe', 'play', 'presentation', 'sheet', 'pen-tool', 'palette', 'external-link', 'tag', 'download', 'grip-vertical', 'x'] as $i)
        <symbol id="i-{{ $i }}" viewBox="0 0 24 24">{!! preg_match('/<svg[^>]*>(.*)<\/svg>/s', file_get_contents(resource_path("svg/icons/$i.svg")), $m) ? $m[1] : '' !!}</symbol>
    @endforeach
</svg>
<div class="flex h-full">
    <aside class="rail shrink-0 bg-rail border-r border-line flex flex-col" aria-label="Primary">
        <div class="flex items-center h-12 px-2 border-b border-line">
            <a href="{{ url('/schedule') }}" class="mini-hide flex items-center gap-2.5 px-2">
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
                <li><a class="nav-item" href="{{ url('/inbox') }}" aria-current="{{ $cur('inbox') }}" title="Inbox"><x-icon name="inbox" :size="17" /><span class="nav-label">Inbox</span>@include('tasks.partials.inbox-count')</a></li>
                <li><a class="nav-item" href="{{ url('/my-tasks') }}" aria-current="{{ $cur('my-tasks') }}" title="My tasks"><x-icon name="list-checks" :size="17" /><span class="nav-label">My tasks</span></a></li>
                <li><a class="nav-item" href="{{ url('/planner') }}" aria-current="{{ $cur('planner') }}" title="Planner"><x-icon name="calendar-range" :size="17" /><span class="nav-label">Planner</span></a></li>
                <li><a class="nav-item" href="{{ url('/schedule') }}" aria-current="{{ $cur('schedule') }}" title="Schedule"><x-icon name="calendar-days" :size="17" /><span class="nav-label">Schedule</span></a></li>
                <li><a class="nav-item" href="{{ url('/projects') }}" aria-current="{{ $cur('projects') }}" title="Projects"><x-icon name="folder-kanban" :size="17" /><span class="nav-label">Projects</span></a></li>
            </ul>

            @include('projects.partials.starred')

            @if ($u?->isAdmin())
                <div>
                    <p class="mini-hide px-2.5 pb-1.5 text-[11px] font-bold tracking-wider uppercase text-fg-3">Admin</p>
                    <ul class="flex flex-col gap-0.5">
                        <li><a class="nav-item" href="{{ url('/admin/users') }}" aria-current="{{ $cur('admin-users') }}" title="Users"><x-icon name="shield" :size="17" /><span class="nav-label">Users</span></a></li>
                        <li><a class="nav-item" href="{{ url('/admin/audit-logs') }}" aria-current="{{ $cur('audit') }}" title="Audit log"><x-icon name="history" :size="17" /><span class="nav-label">Audit log</span></a></li>
                    </ul>
                </div>
            @endif
        </nav>

        {{-- Account menu like Asana's: the avatar opens Profile, Settings and Log out. --}}
        <x-popover class="border-t border-line p-2" panel-class="w-64 p-1">
            <x-slot:trigger>
                <button type="button" class="flex w-full items-center gap-2.5 rounded-md px-1.5 h-11 text-left hover:bg-hover" :class="'{{ $active }}' === 'settings' && 'bg-hover'"
                        @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Account menu" title="{{ $u?->name }}">
                    <x-avatar :name="$u?->name ?? ''" :size="28" />
                    <span class="mini-hide min-w-0 leading-tight">
                        <span class="block truncate font-semibold text-[13px]">{{ $u?->name }}</span>
                        <span class="block truncate text-[12px] text-fg-3">{{ $u?->email }}</span>
                    </span>
                    <x-icon name="chevron-down" :size="15" class="mini-hide ml-auto shrink-0 text-fg-3" />
                </button>
            </x-slot:trigger>
            <div class="flex items-center gap-3 px-2.5 py-3 border-b border-line mb-1">
                <x-avatar :name="$u?->name ?? ''" :size="40" />
                <div class="min-w-0 leading-tight">
                    <p class="truncate font-semibold">{{ $u?->name }}</p>
                    <p class="truncate text-[12px] text-fg-3">{{ $u?->email }}</p>
                </div>
            </div>
            <ul role="menu" aria-label="Account">
                <li><a role="menuitem" class="nav-item" href="{{ url('/profile') }}"><x-icon name="user" :size="17" />Profile</a></li>
                <li><a role="menuitem" class="nav-item" href="{{ url('/calendar-sources') }}"><x-icon name="settings" :size="17" />Settings</a></li>
                <li class="mt-1 pt-1 border-t border-line">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" role="menuitem" class="nav-item w-full"><x-icon name="log-out" :size="17" />Log out</button>
                    </form>
                </li>
            </ul>
        </x-popover>
    </aside>

    <div class="flex-1 min-w-0 flex flex-col">
        <header class="h-12 shrink-0 flex items-center gap-2 px-6 border-b border-line bg-bg">
            @include('create.partials.top-bar')
            {{-- Tìm việc và dự án của mình (GET /search, modules/search.js): gõ từ 2 ký tự, ↑ ↓ Enter hoặc chuột, Esc đóng --}}
            <div class="relative w-[340px] max-w-full" x-data="topbarSearch" @click.outside="open = false">
                <x-icon name="search" :size="15" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-fg-3" />
                <input type="text" class="input pl-8" placeholder="Search tasks and projects" maxlength="100" autocomplete="off" aria-label="Search tasks and projects"
                       role="combobox" aria-autocomplete="list" aria-controls="topbar-search-list" :aria-expanded="box" :aria-activedescendant="active >= 0 && box ? flat[active]?.dom : null"
                       x-model="q" @input="type()" @focus="term.length >= 2 && (open = true)"
                       @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="go()" @keydown.escape="box && ($event.stopPropagation(), open = false)">
                <div x-cloak x-show="box" class="absolute left-0 right-0 top-full z-40 mt-1 max-h-[60vh] overflow-y-auto rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]">
                    <div id="topbar-search-list" role="listbox" aria-label="Search results" x-show="flat.length">
                        <template x-for="g in groups" :key="g.label">
                            <div role="group" :aria-label="g.label">
                                <p class="px-2.5 pt-2 pb-1 text-[11px] font-bold tracking-wider uppercase text-fg-3" aria-hidden="true" x-text="g.label"></p>
                                <template x-for="r in g.rows" :key="r.dom">
                                    <a role="option" :id="r.dom" :href="r.url" :aria-selected="active === r.i" class="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-[13px] hover:bg-hover" :class="active === r.i && 'bg-hover'" @mousemove="active = r.i">
                                        <span class="min-w-0 flex-1 leading-tight">
                                            <span class="block truncate" :class="r.done && 'text-fg-3 line-through'" x-text="r.title"></span>
                                            <span class="block truncate text-[12px] text-fg-3" x-text="sub(r)"></span>
                                        </span>
                                        <span class="badge shrink-0" x-show="r.done">Done</span>
                                        <span class="badge shrink-0" x-show="r.archived">Archived</span>
                                    </a>
                                </template>
                            </div>
                        </template>
                    </div>
                    <p role="status" class="px-2.5 py-2 text-[13px] text-fg-3" :class="error && 'text-danger'" x-show="msg" x-text="msg"></p>
                </div>
            </div>
            <a href="{{ url('/trash') }}" aria-current="{{ $cur('trash') }}"
               class="btn btn-quiet btn-icon {{ $active === 'trash' ? 'bg-hover text-fg' : '' }}"
               aria-label="Trash" title="Trash: what you deleted in the last 30 days">
                <x-icon name="trash-2" :size="18" />
            </a>
            <div class="ml-auto flex items-center gap-1" role="toolbar" aria-label="Quick actions">
                @include('planner.partials.now-bar')
                @include('planner.partials.day-panel-button')
                @include('calendars.partials.top-bar')
            </div>
        </header>
        <div class="flex-1 min-h-0 flex overflow-hidden relative">
            <main id="main" class="flex-1 min-w-0 min-h-0 overflow-auto">
                {{ $slot }}
            </main>
            {{-- The task detail panel of the page (Quân), passed as <x-slot:panel>. --}}
            @if ($nowPanel) <x-detail-panel /> @else {{ $panel }} @endif
            @include('planner.partials.day-panel', ['push' => in_array($active, ['my-tasks', 'planner'], true) || request()->routeIs('projects.show')])
        </div>
    </div>

    @include('calendars.partials.drawer')
</div>
{{-- $dispatch('app-toast', 'Saved') hoặc { text, undo, done } cho xóa kèm Undo 6 giây, Ctrl+Z (FR39) --}}
@if ($review)@include('planner.partials.day-review')@endif
<x-toast />
<x-lightbox />
</body>
</html>
