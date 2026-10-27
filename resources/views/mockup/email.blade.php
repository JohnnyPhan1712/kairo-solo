@php use App\Support\MockData; @endphp
<x-shell title="Inbox address" active="settings">
    <x-settings-tabs active="email" />
    <x-page-head title="Inbox address" sub="Forward an email here and it becomes a task in your Inbox." />
    <div class="px-6 pb-8 max-w-[900px] flex flex-col gap-8" x-data="{ copied: false, confirm: false }">
        <section aria-label="Your address">
            <h2 class="text-[15px] font-semibold mb-2">Your private address</h2>
            <div class="flex items-center gap-2">
                <input class="input num text-[14px] !h-10 max-w-[460px]" readonly value="{{ MockData::emailAddress() }}" aria-label="Inbox address">
                <x-btn icon="copy" class="!h-10" @click="copied = true; setTimeout(() => copied = false, 1800)"><span x-text="copied ? 'Copied' : 'Copy'"></span></x-btn>
            </div>
            <p class="mt-2 text-[12px] text-fg-3">Anyone who knows this address can add tasks to your Inbox, so treat it like a password.</p>
            <div class="mt-3">
                <button type="button" class="btn btn-danger btn-sm" x-show="!confirm" @click="confirm = true"><x-icon name="rotate-ccw" :size="14" />Generate a new address</button>
                <div x-cloak x-show="confirm" class="flex items-center gap-3 rounded-md border border-line bg-panel px-3 py-2.5 w-fit">
                    <p class="text-[13px]">The old address stops working right away. Continue?</p>
                    <x-btn size="sm" variant="danger" @click="confirm = false">Yes, generate</x-btn>
                    <x-btn size="sm" variant="quiet" @click="confirm = false">Cancel</x-btn>
                </div>
            </div>
        </section>

        <section aria-label="How an email becomes a task">
            <h2 class="text-[15px] font-semibold mb-2">What we do with an email</h2>
            <table class="tbl max-w-[640px]">
                <thead><tr><th>Email</th><th>Task</th></tr></thead>
                <tbody>
                    <tr><td>Subject</td><td>Title (leading Re:, Fw: and Fwd: removed; “No subject” if empty)</td></tr>
                    <tr><td>Body</td><td>Description (plain text, quoted replies dropped when the sender provides them)</td></tr>
                    <tr><td>Attachments</td><td>Files on the task (files that are too large or the wrong type are skipped)</td></tr>
                    <tr><td>Arrives as</td><td>A new item in your Inbox, never straight into a plan</td></tr>
                </tbody>
            </table>
        </section>

        <section aria-label="Recent emails">
            <h2 class="text-[15px] font-semibold mb-2">Recent emails</h2>
            <table class="tbl">
                <thead><tr><th>Subject</th><th>From</th><th>Received</th><th>Result</th></tr></thead>
                <tbody>
                    <tr><td>Project proposal feedback</td><td class="text-fg-2">dr.nguyen@example.edu</td><td class="num text-fg-2">Today, 09:12</td><td><span class="badge badge-ok"><x-icon name="circle-check" :size="12" />Task created</span></td></tr>
                    <tr><td>Scholarship form deadline</td><td class="text-fg-2">office@example.edu</td><td class="num text-fg-2">Yesterday, 16:40</td><td><span class="badge badge-ok"><x-icon name="circle-check" :size="12" />Task created</span></td></tr>
                    <tr><td>Scholarship form deadline</td><td class="text-fg-2">office@example.edu</td><td class="num text-fg-2">Yesterday, 16:41</td><td><span class="badge"><x-icon name="copy" :size="12" />Duplicate, skipped</span></td></tr>
                </tbody>
            </table>
        </section>
    </div>
</x-shell>
