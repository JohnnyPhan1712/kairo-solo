@props(['title' => 'Kairo', 'active' => null, 'panel' => null, 'bare' => false])
{{-- The real app's frame (sidebar, top bar), copied from the mockup's components/shell.blade.php without MockData.
     Shared file, owner: Phát. The parts that belong to a module are @include'd from that module's views folder, so
     their owners edit their own file and never this one. Use: <x-app-shell title="Inbox" active="inbox">...</x-app-shell> --}}
{{-- Đợt 25: hộp Settings tải phần thân của các trang Settings cũ bằng ?partial=1 (middleware SettingsPage): chỉ in slot --}}
@if (request()->boolean('partial') && auth()->check())
{{ $slot }}
@else
@php
    $u = auth()->user();
    $cur = fn (string $key) => $active === $key ? 'page' : 'false';
    // Rà soát H1: $nowState, $review, $prefs, $people, $choices do App\View\Composers\AppShellComposer tính
    $nowPanel = $nowState !== null;
    $nav = $u ? $u->navItems() : array_fill_keys(array_keys(\App\Models\User::NAV), true);
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="dark" class="h-full" @if ($u?->compact) data-compact @endif @if ($u?->row_numbers) data-rownums @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('app.name', 'Kairo') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    {{-- Sidebar collapsed to icons (remembered per browser); set before the first paint so it does not jump.
         Q7 (2026-12-06): máy tính bảng 768–1023px chưa tự chọn thì thu sẵn thành dải icon. --}}
    <script>try { const m = localStorage.getItem('kairo.mini'); if (m === '1' || (m === null && innerWidth >= 768 && innerWidth < 1024)) document.documentElement.dataset.mini = '' } catch {}</script>
    @include('shared.theme')
    @vite(['resources/css/app.css', 'resources/js/kairo.js'])
    {{-- Đợt 25: tùy chọn của mình (Display, Notifications, Out of office) và người cùng dự án (hovercard, đang nghỉ) --}}
    @if ($u)
        <script>window.kairoPrefs = @js($prefs); window.kairoPeople = @js($people); window.kairoTimer = @js($timer); window.kairoInboxUnread = @js($inboxUnread ?? 0); window.kairoSyncStamps = @js($syncStamps ?? null);</script>
    @endif
</head>
<body class="app-frame overflow-hidden bg-bg text-fg" x-init="$watch('panel', (v) => { if (v) { day = drawer = false; window.taskSync?.need(v) } }); $watch('nav', (v) => v ? $nextTick(() => $refs.rail.querySelector('a')?.focus()) : $refs.rail.contains(document.activeElement) && $refs.navBtn.focus())" x-data="{ panel: null, drawer: false, nav: false, day: @js($nav['schedule']) && (() => { try { return localStorage.getItem('kairo.day') === '1' } catch { return false } })() }"
      @keydown.escape.window="panel = null; drawer = false; nav = false" @open-task.window="panel = $event.detail; drawer = false; $nextTick(() => $dispatch('panel-full'))">
@if ($nowPanel)<script>window.taskState = @js($nowState);</script>@endif
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 btn btn-primary">Skip to content</a>
{{-- Icons picked from Alpine state (tab icons, field types, columns) for <x-icon-js>. --}}
<svg xmlns="http://www.w3.org/2000/svg" style="position: absolute; width: 0; height: 0; overflow: hidden" aria-hidden="true">
    @foreach (['list', 'columns-3', 'calendar', 'chart-gantt', 'gauge', 'info', 'user-plus', 'folder-kanban', 'layout-dashboard', 'message-square', 'paperclip', 'file-text', 'star', 'flag', 'target', 'book-open', 'graduation-cap',
        'circle-chevron-down', 'square-check', 'hash', 'type', 'user', 'calendar-clock', 'eye', 'clock', 'pencil', 'circle-check', 'circle', 'calendar-range', 'folder-kanban',
        'diamond', 'hourglass', 'circle-minus', 'image', 'file', 'link', 'notebook-pen', 'folder', 'users', 'heading-1', 'heading-2', 'heading-3', 'list-ordered',
        'list-todo', 'table', 'separator-horizontal', 'text-quote', 'square-code', 'git-branch', 'lock', 'globe', 'play', 'presentation', 'sheet', 'pen-tool', 'palette', 'external-link', 'tag', 'download', 'grip-vertical', 'x', 'sigma',
        'plus', 'at-sign', 'smile', 'pilcrow', 'chevron-right', 'chevron-down', 'copy', 'video', 'google-drive', 'sparkles', 'triangle-alert', 'circle-alert', 'check', 'align-left', 'align-center', 'align-right', 'columns-2'] as $i)
        <symbol id="i-{{ $i }}" viewBox="0 0 24 24">{!! preg_match('/<svg[^>]*>(.*)<\/svg>/s', file_get_contents(resource_path("svg/icons/$i.svg")), $m) ? $m[1] : '' !!}</symbol>
    @endforeach
    {{-- việc đã xong (task-check): vòng tô đặc, dấu check màu nền như Asana --}}
    <symbol id="i-check-done" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="m8.5 12 2.5 2.5 4.5-5" stroke="var(--panel)" stroke-width="2.25"/></symbol>
</svg>
<div class="flex h-full">
    {{-- Điện thoại (dưới 768px): thanh bên ẩn, nút ☰ ở thanh trên mở nó trượt đè lên nội dung (CSS .rail-open) --}}
    <div x-cloak x-show="nav" class="fixed inset-0 z-40 bg-black/55 md:hidden" @click="nav = false"></div>
    @unless ($bare){{-- bare: trang toàn màn hình, không thanh bên, thanh trên (BR03.07) --}}
    <aside x-ref="rail" class="rail shrink-0 bg-rail border-r border-line flex flex-col" :class="nav && 'rail-open'" aria-label="Primary">
        <div class="flex items-center h-12 px-2 border-b border-line">
            <a href="{{ url('/my-tasks') }}" class="mini-hide flex items-center gap-2.5 px-2">
                <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="13" height="5" rx="1.5" fill="var(--r1)"/><rect x="2" y="10" width="20" height="5" rx="1.5" fill="var(--accent)"/><rect x="8" y="17" width="14" height="4" rx="1.5" fill="var(--r4)"/></svg>
                <span class="font-bold tracking-tight text-[15px]">{{ config('app.name', 'Kairo') }}</span>
            </a>
            <button type="button" class="rail-toggle btn btn-quiet btn-icon ml-auto max-md:hidden" x-data="{ mini: document.documentElement.hasAttribute('data-mini') }"
                    @click="mini = !mini; document.documentElement.toggleAttribute('data-mini', mini); try { localStorage.setItem('kairo.mini', mini ? '1' : '0') } catch {}"
                    :aria-label="mini ? 'Expand sidebar' : 'Collapse sidebar'" :title="mini ? 'Expand sidebar' : 'Collapse sidebar'" :aria-expanded="!mini">
                <x-icon name="panel-left-close" :size="18" class="mini-hide" /><x-icon name="panel-left-open" :size="18" class="mini-only" />
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto overflow-x-hidden px-2 py-3 flex flex-col gap-5">
            {{-- Đợt 26: thứ tự, ẩn/hiện theo Settings › Navigation (User::navItems). 2026-11-29 (Q6): mục ẩn biến mất hẳn, không có More
                 (vẫn mở được bằng URL, phím tắt, tìm kiếm); 'nav-changed' (từ Settings) dời, ẩn li tại chỗ. --}}
            <ul class="flex flex-col" x-data @nav-changed.window="$event.detail.forEach(({ key, on }) => { const li = $el.querySelector(`[data-nav=${key}]`); li.hidden = !on; $el.append(li) })">
                @foreach ($nav as $key => $on)
                    @php([$label, $icon, $path] = \App\Models\User::NAV[$key])
                    <li data-nav="{{ $key }}" @unless ($on) hidden @endunless><a class="nav-item" href="{{ url($path) }}" aria-current="{{ $cur($key) }}" title="{{ $label }}"><x-icon :name="$icon" :size="17" /><span class="nav-label">{{ $label }}</span>@if ($key === 'inbox')<span class="inbox-badge num" x-show="($store.prefs?.inboxUnread || 0) > 0" @if (($inboxUnread ?? 0) === 0) x-cloak @endif aria-hidden="true" x-text="($store.prefs?.inboxUnread || 0) > 99 ? '99+' : ($store.prefs?.inboxUnread || '')">{{ ($inboxUnread ?? 0) > 99 ? '99+' : (($inboxUnread ?? 0) ?: '') }}</span><span class="sr-only" x-show="($store.prefs?.inboxUnread || 0) > 0" x-text="' (' + ($store.prefs?.inboxUnread || 0) + ' unread)'"></span>@endif</a></li>
                @endforeach
            </ul>

            @include('projects.partials.starred')

            {{-- Đợt 25: Users, Audit log nay ở menu avatar › Admin console (như Asana) --}}
        </nav>

        {{-- Account menu like Asana's: the avatar opens Profile, Settings and Log out. --}}
        <x-popover class="border-t border-line p-2" panel-class="w-64 p-1">
            <x-slot:trigger>
                <button type="button" class="flex w-full items-center gap-2.5 rounded-md px-1.5 h-11 text-left hover:bg-hover" :class="'{{ $active }}' === 'settings' && 'bg-hover'"
                        @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :title="$store.prefs?.me || @js($u?->name ?? '')">
                    <span class="sr-only">Account menu</span>{{-- tên nút gồm cả tên, email đang hiện (WCAG 2.5.3) --}}
                    <x-avatar-js expr="$store.prefs?.me || {{ \Illuminate\Support\Js::from($u?->name ?? '') }}" :size="28" />
                    <span class="mini-hide min-w-0 leading-tight">
                        <span class="block truncate font-semibold text-[13px]" x-text="$store.prefs?.me || @js($u?->name ?? '')">{{ $u?->name }}</span>
                        <span class="block truncate text-[12px] text-fg-3">{{ $u?->email }}</span>
                    </span>
                    <x-icon name="chevron-down" :size="15" class="mini-hide ml-auto shrink-0 text-fg-3" />
                </button>
            </x-slot:trigger>
            <div class="flex items-center gap-3 px-2.5 py-3 border-b border-line mb-1">
                <x-avatar-js expr="$store.prefs?.me || {{ \Illuminate\Support\Js::from($u?->name ?? '') }}" :size="40" />
                <div class="min-w-0 leading-tight">
                    <p class="truncate font-semibold" x-text="$store.prefs?.me || @js($u?->name ?? '')">{{ $u?->name }}</p>
                    <p class="truncate text-[12px] text-fg-3">{{ $u?->email }}</p>
                </div>
            </div>
            {{-- Đợt 25, như menu avatar của Asana: Set out of office, Admin console (chỉ admin), Profile, Settings, Log out.
                 Không có New workspace, Invite (đã ở Create, Share), Add another account. --}}
            <div class="px-2 pb-2">
                <button type="button" class="btn w-full justify-start" @click="close(); $dispatch('open-away')"><x-icon name="calendar" :size="15" /><span x-text="$store.away?.until ? 'Out of office until ' + new Date($store.away.until + 'T00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : 'Set out of office'">Set out of office</span></button>
            </div>
            <ul role="menu" aria-label="Account" class="border-t border-line pt-1">
                @if ($u?->isAdmin())
                    <li><a role="menuitem" class="nav-item" href="{{ url('/admin/users') }}"><x-icon name="shield" :size="17" />Admin console</a></li>
                    <li class="my-1 border-t border-line" role="separator"></li>
                @endif
                <li><button type="button" role="menuitem" class="nav-item w-full" @click="close(); $dispatch('open-settings', 'profile')"><x-icon name="settings" :size="17" />Settings</button></li>
                <li><button type="button" role="menuitem" class="nav-item w-full" @click="close(); $dispatch('open-shortcuts')"><x-icon name="circle-help" :size="17" />Keyboard shortcuts</button></li>
                <li class="mt-1 pt-1 border-t border-line">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" role="menuitem" class="nav-item w-full"><x-icon name="log-out" :size="17" />Log out</button>
                    </form>
                </li>
            </ul>
        </x-popover>
    </aside>
    @endunless

    <div class="flex-1 min-w-0 flex flex-col">
        @unless ($bare)
        <header class="h-12 shrink-0 flex items-center gap-2 px-3 md:px-6 border-b border-line bg-bg">
            <button type="button" x-ref="navBtn" class="btn btn-quiet btn-icon md:hidden" @click="nav = true" :aria-expanded="nav" aria-label="Open menu" title="Menu"><x-icon name="menu" :size="18" /></button>
            @include('create.partials.top-bar')
            {{-- Tìm việc và dự án của mình (GET /search, modules/search.js): gõ là lọc (chip chưa gõ: cả loại đó), ↑ ↓ Enter hoặc chuột, Esc đóng --}}
            <div class="relative min-w-0 flex-1 md:max-w-[640px]" x-data="topbarSearch" @click.outside="open = false">
                <x-icon name="search" :size="15" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-fg-3" />
                <input type="text" class="input pl-8" placeholder="Search" maxlength="100" autocomplete="off" aria-label="Search tasks and projects"
                       role="combobox" aria-autocomplete="list" aria-controls="topbar-search-list" :aria-expanded="box" :aria-activedescendant="active >= 0 && box ? flat[active]?.dom : null"
                       x-model="q" @input="type()" @focus="show()" @click="show()"
                       @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="go($event)" @keydown.escape="box && ($event.stopPropagation(), open = false)">
                <div x-cloak x-show="box" class="absolute left-0 right-0 top-full z-40 mt-1 max-h-[60vh] overflow-y-auto rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]">
                    {{-- Đợt 26 (như Asana): chip lọc loại (mỗi lúc một chip), Recents khi chưa gõ, "Show more", bấm người để xem việc họ phụ trách --}}
                    <div class="flex flex-wrap items-center gap-1.5 px-2 pt-1.5 pb-1" x-show="!person">
                        <template x-for="[k, label] in [['tasks', 'Tasks'], ['projects', 'Projects'], ['people', 'People']]" :key="k">
                            <button type="button" class="inline-flex h-7 items-center rounded-full border border-line-strong px-3 text-[12px] text-fg-2 hover:bg-hover" :class="chip === k && '!border-accent bg-accent-soft !text-fg'" :aria-pressed="chip === k" @click="setChip(k)" x-text="label"></button>
                        </template>
                    </div>
                    <div class="px-2 pt-1.5 pb-1" x-show="person"><button type="button" class="text-[12px] text-accent-text hover:underline" @click="back()">&larr; Back to search</button></div>
                    <div id="topbar-search-list" role="listbox" aria-label="Search results" x-show="flat.length">
                        <template x-for="g in groups" :key="g.label">
                            <div role="group" :aria-label="g.label">
                                <p class="px-2.5 pt-2 pb-1 text-[11px] font-bold tracking-wider uppercase text-fg-3" aria-hidden="true" x-text="g.label"></p>
                                <template x-for="r in g.rows" :key="r.dom">
                                    <a role="option" :id="r.dom" :href="r.url || '#'" :aria-selected="active === r.i" class="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-[13px] hover:bg-hover" :class="active === r.i && 'bg-hover'" @mousemove="active = r.i" @click="pick(r, $event)">
                                        <span class="shrink-0 text-fg-3" x-show="r.kind === 'task'"><span x-show="!r.done"><x-icon name="circle" :size="16" /></span><span x-show="r.done" x-cloak><x-icon name="circle-check" :size="16" /></span></span>
                                        <span class="shrink-0" x-show="r.kind === 'project'"><span class="dot-route" :data-route="r.route"></span></span>
                                        <span class="shrink-0" x-show="r.kind === 'person'"><x-avatar-js expr="r.title" :size="24" /></span>
                                        <span class="min-w-0 flex-1 leading-tight">
                                            <span class="block truncate" :class="r.done && 'text-fg-3 line-through'"><template x-for="(s, n) in parts(r.title)" :key="n"><span :class="s.b && 'font-bold text-fg'" x-text="s.t"></span></template></span>
                                            <span class="flex items-center gap-1.5 truncate text-[12px] text-fg-3" x-show="r.kind !== 'project'">
                                                <span class="dot-route" x-show="r.kind === 'task' && r.route" :data-route="r.route"></span>
                                                <span class="truncate" x-text="r.place"></span>
                                            </span>
                                        </span>
                                        <span class="badge shrink-0" x-show="r.archived">Archived</span>
                                        <span class="shrink-0" x-show="r.kind === 'task' && r.assignee"><x-avatar-js expr="r.assignee" :size="20" /></span>
                                        <span class="shrink-0 text-[12px] text-fg-3" x-show="r.kind === 'task' && r.due" x-text="short(r.due)"></span>
                                    </a>
                                </template>
                                <button type="button" class="px-2.5 py-1 text-[12px] text-accent-text hover:underline" x-show="g.more" @click="all[g.key] = true" x-text="g.more"></button>
                            </div>
                        </template>
                    </div>
                    <p role="status" class="px-2.5 py-2 text-[13px] text-fg-3" :class="error && 'text-danger'" x-show="msg" x-text="msg"></p>
                    {{-- BR04.05 (như Asana): trang kết quả tìm cả mô tả, bình luận, message, page; Enter khi chưa chọn dòng cũng sang đây --}}
                    <a x-show="term && !person" :href="'/search/results?q=' + encodeURIComponent(term)" @click.prevent="viewAll()"
                       class="mt-1 flex items-center gap-2 rounded-md border-t border-line px-2.5 py-2 text-[13px] text-fg-2 hover:bg-hover">
                        <x-icon name="search" :size="15" class="text-fg-3" /><span>View all results</span><kbd class="ml-auto text-[11px] text-fg-3">Enter</kbd>
                    </a>
                </div>
            </div>
            <a href="{{ url('/trash') }}" aria-current="{{ $cur('trash') }}"
               class="btn btn-quiet btn-icon {{ $active === 'trash' ? 'bg-hover text-fg' : '' }}"
               aria-label="Trash" title="Trash: what you deleted in the last 30 days">
                <x-icon name="trash-2" :size="18" />
            </a>
            <div class="ml-auto flex items-center gap-1" role="toolbar" aria-label="Quick actions">
                @include('planner.partials.day-panel-button', ['on' => $nav['schedule']])
                @include('calendars.partials.top-bar')
            </div>
        </header>
        @endunless
        <div class="flex-1 min-h-0 flex overflow-hidden relative">
            <main id="main" class="flex-1 min-w-0 min-h-0 overflow-auto">
                {{ $slot }}
            </main>
            {{-- The task detail panel of the page (Quân), passed as <x-slot:panel>. --}}
            @if ($nowPanel) <x-detail-panel /> @else {{ $panel }} @endif
            @unless ($bare)@include('planner.partials.day-panel', ['push' => in_array($active, ['my-tasks', 'planner'], true) || request()->routeIs('projects.show')])@endunless
        </div>
    </div>

    @unless ($bare)@include('calendars.partials.drawer')@endunless
</div>
{{-- $dispatch('app-toast', 'Saved') hoặc { text, undo, done } cho xóa kèm Undo 6 giây, Ctrl+Z (FR39) --}}
@if ($review)@include('planner.partials.day-review')@endif
@unless ($bare)@include('shared.dock')@endunless
<x-toast />
<x-shortcuts />
<x-settings-dialog />
<x-away-dialog />
<x-hovercard />
<x-lightbox />
</body>
</html>
@endif
