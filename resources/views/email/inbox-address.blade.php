{{-- Settings → Inbox address (UC32, FR34, UC31). Chép từ mockup/email. Địa chỉ bí mật; tạo lại thì địa chỉ cũ ngừng nhận.
     Email vào thẳng My tasks; địa chỉ dự án (dấu cộng) vào dự án, mất quyền thì về Inbox (chốt 2026-11-04). --}}
<x-app-shell title="Inbox address" active="settings">
    <x-settings-tabs active="email" />
    <x-page-head title="Inbox address" sub="Forward an email here and it becomes a task in My tasks, or straight in a project." />
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <div class="px-6 pb-8 max-w-[900px] flex flex-col gap-8" x-data="{ copied: false, confirm: false }">
        <section aria-label="Your address">
            <h2 class="text-[15px] font-semibold mb-2">Your private address</h2>
            <div class="flex items-center gap-2">
                <input x-ref="address" class="input num text-[14px] !h-10 max-w-[460px]" readonly value="{{ $address }}" aria-label="Inbox address" @focus="$el.select()">
                <x-btn icon="copy" class="!h-10" @click="navigator.clipboard.writeText($refs.address.value).then(() => { copied = true; setTimeout(() => copied = false, 1800) }, () => $refs.address.select())"><span x-text="copied ? 'Copied' : 'Copy'"></span></x-btn>
            </div>
            <p class="mt-2 text-[12px] text-fg-3">Anyone who knows this address can add tasks for you, so treat it like a password. Generating a new one also changes every project address.</p>
            <div class="mt-3">
                <button type="button" class="btn btn-danger btn-sm" x-show="!confirm" @click="confirm = true"><x-icon name="rotate-ccw" :size="14" />Generate a new address</button>
                <form method="POST" action="{{ route('inbox-address') }}" x-cloak x-show="confirm" class="flex items-center gap-3 rounded-md border border-line bg-panel px-3 py-2.5 w-fit">
                    @csrf
                    <p class="text-[13px]">The old address stops working right away. Continue?</p>
                    <x-btn size="sm" variant="danger" type="submit">Yes, generate</x-btn>
                    <x-btn size="sm" variant="quiet" @click="confirm = false">Cancel</x-btn>
                </form>
            </div>
        </section>

        <section aria-label="Project addresses" x-data="{ copied: null }">
            <h2 class="text-[15px] font-semibold mb-2">Send to a project</h2>
            <p class="mb-3 text-[13px] text-fg-2">Use a project’s address to add the task to that project, assigned to you. If you can no longer edit the project, the task lands in your Inbox instead.</p>
            @if ($projects->isEmpty())
                <p class="text-[13px] text-fg-2">No projects you can edit yet.</p>
            @else
                <table class="tbl max-w-[760px]">
                    <thead><tr><th>Project</th><th>Address</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($projects as $i => $p)
                            <tr>
                                <td>{{ $p['name'] }}</td>
                                <td class="num text-fg-2 break-all">{{ $p['address'] }}</td>
                                <td class="text-right">
                                    <x-btn size="sm" variant="quiet" icon="copy" aria-label="Copy address of {{ $p['name'] }}" @click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($p['address']) }}).then(() => { copied = {{ $i }}; setTimeout(() => copied = null, 1800) })"><span x-text="copied === {{ $i }} ? 'Copied' : 'Copy'"></span></x-btn>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section aria-label="How an email becomes a task">
            <h2 class="text-[15px] font-semibold mb-2">What we do with an email</h2>
            <table class="tbl max-w-[640px]">
                <thead><tr><th>Email</th><th>Task</th></tr></thead>
                <tbody>
                    <tr><td>Subject</td><td>Title (leading Re:, Fw: and Fwd: removed; “No subject” if empty)</td></tr>
                    <tr><td>Body</td><td>Description (plain text, quoted replies dropped when the sender provides them)</td></tr>
                    <tr><td>Attachments</td><td>Files on the task (files that are too large or the wrong type are skipped)</td></tr>
                    <tr><td>Arrives as</td><td>A task assigned to you in My tasks (or in the project), never straight into a plan</td></tr>
                </tbody>
            </table>
        </section>

        <section aria-label="Recent emails">
            <h2 class="text-[15px] font-semibold mb-2">Recent emails</h2>
            @if ($emails->isEmpty())
                <p class="text-[13px] text-fg-2">Nothing yet. Forward an email to the address above and it will show up here.</p>
            @else
                <table class="tbl">
                    <thead><tr><th>Subject</th><th>From</th><th>Received</th><th>Result</th></tr></thead>
                    <tbody>
                        @foreach ($emails as $e)
                            <tr>
                                <td>{{ $e->subject ?: 'No subject' }}</td>
                                <td class="text-fg-2">{{ $e->sender }}</td>
                                <td class="num text-fg-2">{{ $e->received_at->tz($tz)->format('M j, H:i') }}</td>
                                <td>
                                    @if ($e->task)
                                        <span class="badge badge-ok"><x-icon name="circle-check" :size="12" />{{ match (true) {
                                            $e->task->status === \App\Models\Task::INBOX => 'Added to Inbox',
                                            (bool) $e->task->project_id => 'Added to '.($e->task->project?->name ?? 'a project'),
                                            default => 'Added to My tasks',
                                        } }}</span>
                                    @elseif ($e->task_id)
                                        <span class="badge badge-ok"><x-icon name="circle-check" :size="12" />Task created</span>
                                    @else
                                        <span class="badge"><x-icon name="trash-2" :size="12" />Task deleted</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
</x-app-shell>
