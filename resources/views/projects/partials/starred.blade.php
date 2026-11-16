{{-- Phụ trách: Chiến. Mục Starred trên thanh bên: dự án tôi đã gắn sao, chưa lưu trữ (UC18).
     Trang gắn hoặc gỡ sao thì $dispatch('star-changed', { id, name, route, starred }). --}}
@php
    $starredProjects = auth()->user()?->projects()->wherePivot('starred', true)->whereNull('archived_at')->orderBy('name')->get()
        ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'route' => (int) ($p->color ?: $p->id % 6 + 1)])->values() ?? collect();
@endphp
{{-- US17: nhớ thu gập qua localStorage (cùng khóa với mockup); trình duyệt chặn lưu thì mặc định mở --}}
<div x-data="{ open: (() => { try { return localStorage.getItem('kairo.starredOpen') !== '0' } catch { return true } })(), list: @js($starredProjects) }"
     x-init="$watch('open', (v) => { try { localStorage.setItem('kairo.starredOpen', v ? '1' : '0') } catch {} })"
     @star-changed.window="list = list.filter((p) => p.id !== $event.detail.id); $event.detail.starred && list.push($event.detail); list.sort((a, b) => a.name.localeCompare(b.name))">
    <button type="button" class="mini-hide flex w-full items-center gap-1 px-2.5 pb-1.5 text-[11px] font-bold tracking-wider uppercase text-fg-3 hover:text-fg-2" @click="open = !open" :aria-expanded="open">
        <x-icon name="chevron-down" :size="13" x-bind:class="open ? '' : '-rotate-90'" />Starred
    </button>
    <div x-show="open">
        <ul class="flex flex-col gap-0.5">
            <template x-for="p in list" :key="p.id">
                <li><a class="nav-item" :href="'{{ url('/projects') }}/' + p.id" :aria-current="@js($active ?? '') === 'project:' + p.id ? 'page' : 'false'" :data-route="p.route" :title="p.name"><span class="dot-route"></span><span class="nav-label truncate" x-text="p.name"></span></a></li>
            </template>
        </ul>
        <p class="mini-hide px-2.5 text-[12px] text-fg-3" x-show="!list.length" @if ($starredProjects->isNotEmpty()) x-cloak @endif>Star a project in <a class="underline underline-offset-2" href="{{ url('/projects') }}">Projects</a> to pin it here.</p>
    </div>
</div>
