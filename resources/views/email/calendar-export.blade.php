{{-- Settings → Calendar export (UC32, FR35, BR34). Chép từ mockup/export. Link bí mật một chiều; tạo lại thì link cũ trả 404. --}}
<x-app-shell title="Calendar export" active="settings">
    <x-settings-tabs active="export" />
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <div class="px-6 py-5 max-w-[900px] flex flex-col gap-8" x-data="{ copied: false, confirm: false }">
        <section aria-label="Your calendar link">
            <h2 class="text-[15px] font-semibold mb-2">Calendar export</h2>
            <div class="flex items-center gap-2">
                <input x-ref="link" class="input num" readonly value="{{ $url }}" aria-label="Calendar link" @focus="$el.select()">
                <x-btn icon="copy" @click="navigator.clipboard.writeText($refs.link.value).then(() => { copied = true; setTimeout(() => copied = false, 1800) }, () => $refs.link.select())"><span x-text="copied ? 'Copied' : 'Copy'"></span></x-btn>
                <x-btn icon="rotate-ccw" x-show="!confirm" @click="confirm = true">Generate a new link</x-btn>
            </div>
            <form method="POST" action="{{ route('calendar-export') }}" x-cloak x-show="confirm" class="mt-3 flex items-center gap-3 rounded-md border border-line bg-panel px-3 py-2.5 w-fit">
                @csrf
                <p class="text-[13px]">The old link stops working and returns “not found”. Continue?</p>
                <x-btn size="sm" variant="danger" type="submit">Yes, generate</x-btn>
                <x-btn size="sm" variant="quiet" @click="confirm = false">Cancel</x-btn>
            </form>
        </section>

        <div class="grid grid-cols-2 gap-8">
            <section aria-label="What is included">
                <h2 class="text-[15px] font-semibold mb-2">What is in the calendar</h2>
                <ul class="flex flex-col gap-2 text-[13px]">
                    <li class="flex gap-2"><x-icon name="circle-check" :size="15" class="mt-0.5 text-ok" />Every time block you placed, titled with the task name</li>
                    <li class="flex gap-2"><x-icon name="circle-check" :size="15" class="mt-0.5 text-ok" />A short event at the deadline of each task that is not done</li>
                    <li class="flex gap-2"><x-icon name="x" :size="15" class="mt-0.5 text-fg-3" /><span class="text-fg-2">Events imported from your school calendars, and tasks still in your Inbox</span></li>
                    <li class="flex gap-2"><x-icon name="x" :size="15" class="mt-0.5 text-fg-3" /><span class="text-fg-2">Finished tasks, descriptions and attachments</span></li>
                </ul>
            </section>
            <section aria-label="How to subscribe">
                <h2 class="text-[15px] font-semibold mb-2">Add it to Google Calendar</h2>
                <ol class="list-decimal pl-5 flex flex-col gap-1.5 text-[13px] text-fg-2">
                    <li>Copy the link above.</li>
                    <li>In Google Calendar, open Other calendars, then From URL.</li>
                    <li>Paste the link and add the calendar.</li>
                </ol>
                <p class="mt-3 flex items-start gap-2 text-[12px] text-fg-3"><x-icon name="clock" :size="14" class="mt-px" />Google refreshes subscribed calendars slowly, from a few hours up to about a day. Changes made there never come back into Kairo.</p>
            </section>
        </div>
    </div>
</x-app-shell>
