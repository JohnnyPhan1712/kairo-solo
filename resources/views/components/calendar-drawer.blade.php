@php
    use App\Support\MockData;
    $sources = MockData::sources();
    $upcoming = MockData::upcoming();
@endphp
<aside x-cloak x-show="drawer" x-data="{ tab: '{{ $sources[0]['code'] }}' }"
       class="panel-slide fixed top-12 right-0 bottom-0 z-30 w-[440px] border-l border-line bg-panel flex flex-col min-h-0 shadow-[-18px_0_40px_-20px_oklch(0_0_0/0.75)]" aria-label="Calendars">
    <div class="flex items-center gap-2 h-12 px-5 border-b border-line shrink-0">
        <h2 class="text-[15px] font-semibold">Calendars</h2>
        <a href="{{ url('/mockup/sources') }}" class="btn btn-quiet btn-icon btn-sm ml-auto" aria-label="Manage calendar sources" title="Manage calendar sources"><x-icon name="settings" :size="16" /></a>
        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="drawer = false" aria-label="Close calendars"><x-icon name="x" :size="16" /></button>
    </div>

    <div class="flex border-b border-line shrink-0 px-2" role="tablist" aria-label="Calendar sources">
        @foreach ($sources as $s)
            <button type="button" role="tab" data-route="{{ $s['route'] }}" :aria-selected="tab === '{{ $s['code'] }}'" @click="tab = '{{ $s['code'] }}'"
                    class="relative flex flex-col items-center gap-0.5 px-4 pt-2.5 pb-2 text-[12px] font-semibold text-fg-3 hover:text-fg aria-selected:text-fg after:absolute after:inset-x-2 after:bottom-0 after:h-0.5 after:rounded-full after:bg-transparent aria-selected:after:bg-accent">
                <span class="relative"><x-icon name="calendar" :size="20" style="color: var(--ink)" />
                    @if ($s['error'])<span class="absolute -top-0.5 -right-1 size-2 rounded-full bg-warn ring-2 ring-panel" aria-hidden="true"></span>@endif</span>
                {{ $s['code'] }}
            </button>
        @endforeach
    </div>

    @foreach ($sources as $s)
        <section x-show="tab === '{{ $s['code'] }}'" role="tabpanel" class="flex-1 min-h-0 flex flex-col" data-route="{{ $s['route'] }}">
            <div class="px-5 pt-4 pb-3 flex items-center gap-2">
                <div class="min-w-0">
                    <p class="font-semibold truncate">{{ $s['name'] }}</p>
                    <p class="text-[12px] text-fg-3 truncate">{{ $s['host'] }} · Synced {{ $s['synced'] }}</p>
                </div>
                <button type="button" class="btn btn-sm ml-auto" @click="$dispatch('app-toast', 'Syncing {{ $s['name'] }}')"><x-icon name="refresh-cw" :size="14" />Sync</button>
            </div>

            {{-- New events from this calendar arrive in the Inbox; turn off for calendars that are only for looking at. --}}
            <label class="mx-5 mb-3 flex items-center gap-2.5 text-[13px] text-fg-2" x-data="{ on: true }">
                <input type="checkbox" role="switch" class="size-4 accent-[var(--accent)]" x-model="on"
                       @change="$dispatch('app-toast', on ? '{{ $s['name'] }}: new events go to your Inbox' : '{{ $s['name'] }}: new events stay in the calendar only')">
                Send new events to my Inbox
            </label>

            @if ($s['error'])
                <div class="mx-5 mb-3 flex items-start gap-2 rounded-md border border-line bg-raised px-3 py-2 text-[12px] text-fg-2">
                    <x-icon name="triangle-alert" :size="15" class="text-warn mt-0.5" /><p>{{ $s['error'] }}</p>
                </div>
            @endif

            <div class="flex-1 overflow-y-auto px-3 pb-5">
                @forelse (collect($upcoming[$s['code']])->groupBy('date') as $date => $items)
                    <h3 class="px-2 pt-3 pb-1.5 text-[12px] font-bold tracking-wider uppercase text-fg-3">{{ $date }}</h3>
                    <ul class="flex flex-col">
                        @foreach ($items as $ev)
                            <li class="flex items-start gap-2 rounded-md px-2 py-2 border-t border-line first:border-t-0 row-hover">
                                <div class="min-w-0 flex-1">
                                    <p class="text-[13px] font-semibold">{{ $ev['title'] }}</p>
                                    <p class="text-[12px] text-fg-3 num">{{ $ev['time'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @empty
                    <x-empty icon="calendar-x" title="No events to show" text="Earlier events stay in your Schedule. Try syncing again, or check the link in Calendar sources." />
                @endforelse
            </div>
        </section>
    @endforeach
</aside>
