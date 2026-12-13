{{-- Phụ trách: Chiến. Mục Starred trên thanh bên: dự án tôi đã gắn sao, chưa lưu trữ (UC03.02).
     Trang gắn hoặc gỡ sao thì $dispatch('star-changed', { id, name, route, owner, starred }).
     2026-12-05: chuột phải dự án mở menu chuẩn Asana (6 mục, bỏ Rename & Add to portfolio). Logic: starredRail trong modules/projects.js. --}}
@php
    $starredProjects = auth()->user()?->projects()->wherePivot('starred', true)->whereNull('archived_at')->orderBy('name')->get()
        ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'route' => $p->route_color, 'owner' => $p->pivot->role === \App\Models\ProjectMember::OWNER])->values() ?? collect();
    $row = 'flex w-full items-center gap-2.5 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
@endphp
{{-- US17: nhớ thu gập qua localStorage; trình duyệt chặn lưu thì mặc định mở --}}
<div x-data="starredRail(@js($starredProjects), @js($active ?? ''))"
     @star-changed.window="syncStar($event.detail)"
     @project-updated.window="syncProject($event.detail)"
     @starred-sync.window="list = $event.detail.slice().sort((a, b) => a.name.localeCompare(b.name))">
    <button type="button" class="mini-hide flex w-full items-center gap-1 px-2.5 pb-1.5 text-[12px] text-fg-3 hover:text-fg-2" @click="open = !open" :aria-expanded="open">
        <x-icon name="chevron-down" :size="13" x-bind:class="open ? '' : '-rotate-90'" />Starred
    </button>
    <div x-show="open">
        <ul class="flex flex-col">
            <template x-for="p in list" :key="p.id">
                <li>
                    <a class="nav-item" :href="'{{ url('/projects') }}/' + p.id" :aria-current="active === 'project:' + p.id ? 'page' : 'false'" :data-route="p.route" :title="p.name" data-longpress @contextmenu="openMenu($event, p)">
                        <span class="dot-route"></span><span class="nav-label truncate" x-text="p.name"></span>
                    </a>
                </li>
            </template>
        </ul>
        <p class="mini-hide px-2.5 text-[12px] text-fg-3" x-show="!list.length" @if ($starredProjects->isNotEmpty()) x-cloak @endif>Star a project in <a class="underline underline-offset-2" href="{{ url('/projects') }}">Projects</a> to pin it here.</p>
    </div>

    {{-- Menu chuột phải dự án ở Sidebar Starred (chuẩn Asana: Share, Open in new tab, Copy link, Set color ›, Remove from starred, Archive project) --}}
    <template x-if="ctx">
        <div role="menu" :aria-label="'Actions for ' + ctx.p.name"
             class="fixed z-50 w-56 rounded-lg border border-line-strong bg-raised p-1 text-[13px] text-fg shadow-[0_18px_40px_-10px_var(--shade)]"
             :style="'left:' + ctx.x + 'px; top:' + ctx.y + 'px'"
             x-init="$nextTick(() => { fitMenu($el); $el.querySelector('a, button')?.focus({ preventScroll: true }) })"
             x-effect="ctx && $nextTick(() => { fitMenu($el); !$el.contains(document.activeElement) && $el.querySelector('a, button')?.focus({ preventScroll: true }) })"
             @click.outside="ctx = null"
             @keydown.escape.window.stop="ctx = null"
             @scroll.window.capture="ctx && !$el.contains($event.target) && (ctx = null)"
             @mouseleave="ctx && (ctx.sub = false)">
            <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="ctx.sub = false" @click="share(ctx.p)">
                <x-icon name="users" :size="15" class="text-fg-3" />Share project
            </button>
            <a role="menuitem" class="{{ $row }}" :href="'{{ url('/projects') }}/' + ctx.p.id" target="_blank" rel="noopener noreferrer" @mouseenter="ctx.sub = false" @click="ctx = null">
                <x-icon name="external-link" :size="15" class="text-fg-3" />Open in new tab
            </a>
            <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="ctx.sub = false" @click="copyLink(ctx.p)">
                <x-icon name="link" :size="15" class="text-fg-3" />Copy link
            </button>
            <div x-show="ctx.p.owner" class="relative" :data-route="ctx.p.route" @pointerenter="$event.pointerType === 'mouse' && (ctx.sub = true)">
                <button type="button" role="menuitem" class="{{ $row }}" @click="ctx.sub = $event.pointerType === 'mouse' ? true : !ctx.sub" :aria-expanded="ctx.sub" aria-haspopup="menu">
                    <span class="dot-route ml-0.5 mr-0.5 size-3.5"></span>Set color<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" />
                </button>
                <div x-show="ctx.sub" x-cloak class="absolute md:left-full md:top-0 md:ml-1 max-md:fixed max-md:left-1/2 max-md:-translate-x-1/2 max-md:bottom-6 max-md:top-auto rounded-lg border border-line-strong bg-raised p-3 shadow-[0_18px_40px_-10px_var(--shade)]" role="menu" aria-label="Project color">
                    <p class="mb-2 text-[13px] font-semibold">Color</p>
                    <x-ink-grid value="ctx.p.route" pick="(c) => setColor(ctx.p, c)" />
                </div>
            </div>
            <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="ctx.sub = false" @click="unstar(ctx.p)">
                <x-icon name="star" :size="15" class="text-fg-3" />Remove from starred
            </button>
            <button type="button" role="menuitem" x-show="ctx.p.owner" class="{{ $row }}" @mouseenter="ctx.sub = false" @click="archive(ctx.p)">
                <x-icon name="archive" :size="15" class="text-fg-3" />Archive project
            </button>
        </div>
    </template>
</div>
