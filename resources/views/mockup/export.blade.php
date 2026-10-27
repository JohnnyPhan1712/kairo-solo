@php use App\Support\MockData; @endphp
<x-shell title="Calendar export" active="settings">
    <x-settings-tabs active="export" />
    <x-page-head title="Calendar export" sub="See your plan in Google Calendar or any app that can subscribe to a calendar link." />
    <div class="px-6 pb-8 max-w-[900px] flex flex-col gap-8" x-data="{ copied: false, confirm: false }">
        <section aria-label="Your calendar link">
            <h2 class="text-[15px] font-semibold mb-2">Your private calendar link</h2>
            <div class="flex items-center gap-2">
                <input class="input num !h-10" readonly value="{{ MockData::exportUrl() }}" aria-label="Calendar link">
                <x-btn icon="copy" class="!h-10" @click="copied = true; setTimeout(() => copied = false, 1800)"><span x-text="copied ? 'Copied' : 'Copy'"></span></x-btn>
            </div>
            <p class="mt-2 text-[12px] text-fg-3">Read-only. Anyone with the link can see your plan, so do not share it.</p>
            <div class="mt-3">
                <button type="button" class="btn btn-danger btn-sm" x-show="!confirm" @click="confirm = true"><x-icon name="rotate-ccw" :size="14" />Generate a new link</button>
                <div x-cloak x-show="confirm" class="flex items-center gap-3 rounded-md border border-line bg-panel px-3 py-2.5 w-fit">
                    <p class="text-[13px]">The old link stops working and returns “not found”. Continue?</p>
                    <x-btn size="sm" variant="danger" @click="confirm = false">Yes, generate</x-btn>
                    <x-btn size="sm" variant="quiet" @click="confirm = false">Cancel</x-btn>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-2 gap-8">
            <section aria-label="What is included">
                <h2 class="text-[15px] font-semibold mb-2">What is in the calendar</h2>
                <ul class="flex flex-col gap-2 text-[13px]">
                    <li class="flex gap-2"><x-icon name="circle-check" :size="15" class="mt-0.5 text-ok" />Every time block you placed, titled with the task name</li>
                    <li class="flex gap-2"><x-icon name="circle-check" :size="15" class="mt-0.5 text-ok" />A short event at the deadline of each task that is not done</li>
                    <li class="flex gap-2"><x-icon name="x" :size="15" class="mt-0.5 text-fg-3" /><span class="text-fg-2">Events imported from your school calendars</span></li>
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
</x-shell>
