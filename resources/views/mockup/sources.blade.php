@php use App\Support\MockData; @endphp
<x-shell title="Calendar sources" active="settings">
    <x-settings-tabs active="sources" />
    <x-page-head title="Calendar sources" sub="Paste an .ics link from your school or another calendar. Events show up as read-only busy time in your planner.">
        <x-slot:actions><x-btn icon="refresh-cw">Sync all</x-btn></x-slot:actions>
    </x-page-head>

    <div class="px-6 pb-8 max-w-[1040px]">
        <section class="rounded-lg border border-line bg-panel p-4 mb-7" aria-label="Add a calendar source">
            <h2 class="text-[15px] font-semibold mb-3">Add a source</h2>
            <form onsubmit="return false" class="grid grid-cols-[1fr_1.6fr_auto_auto] gap-3 items-end">
                <x-field label="Name" for="src-name"><input id="src-name" class="input" placeholder="University Timetable"></x-field>
                <x-field label="Link (.ics)" for="src-url" hint="http or https only. The link may contain a secret, so we store it encrypted and only ever show the host."><input id="src-url" class="input" type="url" placeholder="https://courses.example.edu/calendar/export.ics"></x-field>
                <fieldset>
                    <legend class="text-[13px] font-semibold text-fg-2 mb-1.5">Color</legend>
                    <div class="flex gap-1.5 h-8 items-center" role="radiogroup">
                        @foreach ([1, 2, 3, 4, 5, 6] as $r)
                            <label class="cursor-pointer" data-route="{{ $r }}"><input type="radio" name="color" class="peer sr-only" @checked($r === 4) aria-label="Ink {{ $r }}"><span class="block size-6 rounded-md bg-[var(--ink)] peer-checked:ring-2 peer-checked:ring-fg peer-checked:ring-offset-2 peer-checked:ring-offset-panel peer-focus-visible:outline-2 peer-focus-visible:outline-accent"></span></label>
                        @endforeach
                    </div>
                </fieldset>
                <x-btn variant="primary" icon="plus" type="submit">Add source</x-btn>
            </form>
        </section>

        <table class="tbl">
            <thead><tr><th>Source</th><th>Status</th><th>Last sync</th><th>Events</th><th class="w-60"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach (MockData::sources() as $s)
                    <tr data-route="{{ $s['route'] }}">
                        <td>
                            <div class="flex items-center gap-2.5"><span class="dot-route"></span><div><p class="font-semibold">{{ $s['name'] }} <x-chip :code="$s['code']" class="ml-1.5" /></p><p class="text-[12px] text-fg-3">{{ $s['host'] }}</p></div></div>
                        </td>
                        <td>@if ($s['error'])<span class="badge badge-warn"><x-icon name="triangle-alert" :size="12" />Sync failed</span>@else<span class="badge badge-ok"><x-icon name="circle-check" :size="12" />Up to date</span>@endif</td>
                        <td class="text-fg-2 num">{{ $s['synced'] }}</td>
                        <td class="num text-fg-2">{{ $s['events'] }}</td>
                        <td class="text-right whitespace-nowrap">
                            <x-btn size="sm" icon="refresh-cw">Sync now</x-btn>
                            <x-btn size="sm" variant="quiet" icon="pencil">Edit</x-btn>
                            <x-btn size="sm" variant="quiet" icon="trash-2" aria-label="Delete {{ $s['name'] }}"></x-btn>
                        </td>
                    </tr>
                    @if ($s['error'])
                        <tr><td colspan="5" class="!bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))]">
                            <p class="flex items-start gap-2 text-[13px] text-fg-2"><x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" />{{ $s['error'] }}</p>
                        </td></tr>
                    @endif
                @endforeach
            </tbody>
        </table>
        <p class="mt-4 flex items-start gap-2 text-[12px] text-fg-3"><x-icon name="info" :size="14" class="mt-px" />Sources refresh on their own about every 15 minutes. Events from 7 days back to 90 days ahead are kept. Deleting a source removes its events but never the tasks you already created from them.</p>
    </div>
</x-shell>
