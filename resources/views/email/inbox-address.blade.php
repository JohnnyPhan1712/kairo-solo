{{-- Settings → Inbox address (UC32, FR34, UC31). Gọn như Email forwarding của Asana (Đợt 7): một dòng địa chỉ + Copy, gợi ý
     +p<id>, danh sách địa chỉ dự án thu gọn. Địa chỉ bí mật; tạo lại thì địa chỉ cũ ngừng nhận. Email vào My tasks; địa chỉ
     dự án tạo việc chưa giao trong dự án (N4), mất quyền thì về Inbox (chốt 2026-11-04). --}}
<x-app-shell title="Inbox address" active="settings">
    <x-settings-tabs active="email" />
    <x-page-head title="Inbox address" sub="Forward an email here and it becomes a task in My tasks." />
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <div class="px-6 pb-8 max-w-[900px] flex flex-col gap-8" x-data="{ copied: null, confirm: false, copy(text, key) { navigator.clipboard.writeText(text).then(() => { this.copied = key; setTimeout(() => this.copied = null, 1800) }, () => this.$refs.address.select()) } }">
        <section aria-label="Your address">
            <div class="flex items-center gap-2">
                <input x-ref="address" class="input num text-[14px] !h-10 max-w-[460px]" readonly value="{{ $address }}" aria-label="Inbox address" @focus="$el.select()">
                <x-btn icon="copy" class="!h-10" @click="copy({{ \Illuminate\Support\Js::from($address) }}, 'me')"><span x-text="copied === 'me' ? 'Copied' : 'Copy'"></span></x-btn>
            </div>
            <p class="mt-2 text-[13px] text-fg-2">To add the task to a project instead, put <span class="num">+p</span> and the project number before the @. It lands unassigned in the project’s first section.@if ($projects->isNotEmpty()) Each address is ready to copy under Project addresses.@endif</p>
            <p class="mt-1 text-[12px] text-fg-3">Subject becomes the title, body the description, attachments the files (Re: and Fwd: dropped, files too large or the wrong type skipped).</p>
            <p class="mt-1 text-[12px] text-fg-3">Anyone who knows this address can add tasks for you, so treat it like a password.
                <button type="button" class="text-accent-text underline underline-offset-2 hover:no-underline" x-show="!confirm" @click="confirm = true">Generate a new address</button></p>
            <form method="POST" action="{{ route('inbox-address') }}" x-cloak x-show="confirm" class="mt-3 flex items-center gap-3 rounded-md border border-line bg-panel px-3 py-2.5 w-fit">
                @csrf
                <p class="text-[13px]">The old address and every project address stop working right away. Continue?</p>
                <x-btn size="sm" variant="danger" type="submit">Yes, generate</x-btn>
                <x-btn size="sm" variant="quiet" @click="confirm = false">Cancel</x-btn>
            </form>
        </section>

        @if ($projects->isNotEmpty())
            <details class="group rounded-md border border-line max-w-[760px]">
                <summary class="flex cursor-pointer list-none items-center gap-2 px-3 py-2.5 text-[13px] font-semibold">
                    <span class="flex-1">Project addresses ({{ $projects->count() }})</span>
                    <x-icon name="chevron-down" :size="16" class="text-fg-3 transition-transform group-open:rotate-180" />
                </summary>
                <table class="tbl border-t border-line">
                    <tbody>
                        @foreach ($projects as $i => $p)
                            <tr>
                                <td>{{ $p['name'] }}</td>
                                <td class="num text-fg-2 break-all">{{ $p['address'] }}</td>
                                <td class="text-right">
                                    <x-btn size="sm" variant="quiet" icon="copy" aria-label="Copy address of {{ $p['name'] }}" @click="copy({{ \Illuminate\Support\Js::from($p['address']) }}, {{ $i }})"><span x-text="copied === {{ $i }} ? 'Copied' : 'Copy'"></span></x-btn>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @endif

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
