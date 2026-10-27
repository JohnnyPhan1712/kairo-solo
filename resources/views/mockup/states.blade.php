<x-shell title="Empty, loading and error states" active="">
    <x-page-head title="Empty, loading and error states" sub="The in-between moments of the main screens." />
    <div class="px-6 pb-10 grid grid-cols-2 gap-x-8 gap-y-9 max-w-[1100px]">
        <section aria-label="Empty Inbox">
            <h2 class="text-[13px] font-semibold text-fg-3 mb-2">Inbox is empty</h2>
            <div class="rounded-lg border border-line bg-panel"><x-empty icon="inbox" title="Nothing left to sort" text="New calendar events, forwarded emails and tasks assigned to you land here first."><x-btn icon="mail" href="{{ url('/mockup/email') }}">Show my Inbox address</x-btn></x-empty></div>
        </section>

        <section aria-label="No calendar sources">
            <h2 class="text-[13px] font-semibold text-fg-3 mb-2">No calendar sources yet</h2>
            <div class="rounded-lg border border-line bg-panel"><x-empty icon="calendar-sync" title="Your busy time is not on the grid yet" text="Paste the .ics link of your timetable and classes appear as busy blocks."><x-btn variant="primary" icon="plus" href="{{ url('/mockup/sources') }}">Add a calendar source</x-btn></x-empty></div>
        </section>

        <section aria-label="Loading list">
            <h2 class="text-[13px] font-semibold text-fg-3 mb-2">Loading a list</h2>
            <div class="rounded-lg border border-line bg-panel p-4 flex flex-col gap-3" aria-busy="true" aria-label="Loading">
                @foreach ([72, 58, 80, 46, 66] as $w)
                    <div class="flex items-center gap-3"><div class="skeleton size-4"></div><div class="skeleton h-3.5" style="width: {{ $w }}%"></div><div class="skeleton h-3.5 w-12 ml-auto"></div></div>
                @endforeach
            </div>
        </section>

        <section aria-label="Sync failed">
            <h2 class="text-[13px] font-semibold text-fg-3 mb-2">A calendar failed to sync</h2>
            <div class="rounded-lg border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-4 flex items-start gap-3" role="alert">
                <x-icon name="triangle-alert" :size="17" class="mt-0.5 text-warn" />
                <div><p class="font-semibold">Coursera could not be updated</p><p class="text-[13px] text-fg-2 mt-0.5">The response from calendar.example.com is not an iCalendar file. Your earlier events are still shown.</p><div class="mt-3 flex gap-2"><x-btn size="sm" icon="refresh-cw">Try again</x-btn><x-btn size="sm" variant="quiet" href="{{ url('/mockup/sources') }}">Edit source</x-btn></div></div>
            </div>
        </section>

        <section aria-label="Overlap warning">
            <h2 class="text-[13px] font-semibold text-fg-3 mb-2">A block overlaps busy time</h2>
            <div class="rounded-lg border border-line bg-panel p-4 flex items-start gap-3" role="status">
                <x-icon name="triangle-alert" :size="17" class="mt-0.5 text-warn" />
                <div><p class="font-semibold">Prepare demo slides overlaps Software Engineering lab</p><p class="text-[13px] text-fg-2 mt-0.5">14:30 to 15:30 runs into a class from 13:00 to 15:00. The block is saved; move it if that was not on purpose.</p></div>
            </div>
        </section>

        <section aria-label="Form error">
            <h2 class="text-[13px] font-semibold text-fg-3 mb-2">A form with an error</h2>
            <div class="rounded-lg border border-line bg-panel p-4 flex flex-col gap-3 max-w-[420px]">
                <x-field label="Link (.ics)" for="s-url" error="That link did not return a calendar. Check that it ends in .ics."><input id="s-url" class="input" value="https://example.com/not-a-calendar" aria-invalid="true"></x-field>
                <x-btn variant="primary" class="w-fit">Add source</x-btn>
            </div>
        </section>
    </div>
</x-shell>
