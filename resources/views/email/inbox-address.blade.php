{{-- Settings → Inbox address (UC32, FR34, UC31). Như Email forwarding của Asana (2026-11-28): địa chỉ chung dễ gõ `x@` nhận ra
     người qua email gửi (email chính, email phụ đã xác minh ở Profile; kiểm chữ ký DKIM), `x+p<id>` cho dự án (giao cho người đầu
     tiên ở To nhận việc được). Địa chỉ có mã bí mật bên dưới cho quy tắc tự chuyển tiếp của Gmail (thư tự chuyển tiếp mang From
     của người gửi gốc); tạo lại thì địa chỉ cũ ngừng nhận. Mất quyền dự án thì việc vào My tasks kèm lý do ở Inbox (2026-11-19). --}}
<x-app-shell title="Inbox address" active="settings">
    <x-settings-tabs active="email" />
    <x-page-head title="Inbox address" sub="Send or forward an email here and it becomes a task." />
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <div class="px-6 pb-8 max-w-[900px] flex flex-col gap-8" x-data="{ copied: null, confirm: false, copy(text, key) { navigator.clipboard.writeText(text).then(() => { this.copied = key; setTimeout(() => this.copied = null, 1800) }, () => {}) } }">
        <section aria-label="Your address">
            <div class="flex items-center gap-2">
                <input class="input num text-[14px] !h-10 max-w-[460px]" readonly value="{{ $shared }}" aria-label="Inbox address" @focus="$el.select()">
                <x-btn icon="copy" class="!h-10" @click="copy({{ \Illuminate\Support\Js::from($shared) }}, 'shared')"><span x-text="copied === 'shared' ? 'Copied' : 'Copy'"></span></x-btn>
            </div>
            <p class="mt-2 text-[13px] text-fg-2">@if ($senders->isNotEmpty())Send from <span class="font-medium">{{ $senders->join(', ', ' or ') }}</span> and the email becomes a task in My tasks.@endif
                Put this address in To or Cc, not Bcc.
                <a href="{{ route('profile.edit') }}" class="text-accent-text underline underline-offset-2 hover:no-underline">Add another email</a></p>
            <p class="mt-1 text-[13px] text-fg-2">To add the task to a project instead, put <span class="num">+p</span> and the project number before the @. It lands in the project’s first section, assigned to the first project member in To.@if ($projects->isNotEmpty()) Each address is ready to copy under Project addresses.@endif</p>
            <p class="mt-1 text-[12px] text-fg-3">Subject becomes the title, body the description, attachments the files (Re: and Fwd: dropped, files too large or the wrong type skipped).</p>
        </section>

        @if ($projects->isNotEmpty())
            <details class="group rounded-md border border-line max-w-[760px] -mt-4">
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

        {{-- Địa chỉ có mã: thư tự chuyển tiếp không qua kiểm người gửi, nên địa chỉ là bí mật --}}
        <section aria-labelledby="auto-forward">
            <h2 id="auto-forward" class="text-[15px] font-semibold">For Gmail auto-forwarding rules</h2>
            <p class="mt-0.5 mb-2 text-[13px] text-fg-2">Automatically forwarded emails keep the original sender, so use this private address in a forwarding rule instead. Its tasks go to My tasks.</p>
            <div class="flex items-center gap-2">
                <input class="input num text-[14px] !h-10 max-w-[460px]" readonly value="{{ $address }}" aria-label="Private forwarding address" @focus="$el.select()">
                <x-btn icon="copy" class="!h-10" @click="copy({{ \Illuminate\Support\Js::from($address) }}, 'me')"><span x-text="copied === 'me' ? 'Copied' : 'Copy'"></span></x-btn>
            </div>
            <p class="mt-2 text-[12px] text-fg-3">Anyone who knows this address can add tasks for you, so treat it like a password.
                <button type="button" class="text-accent-text underline underline-offset-2 hover:no-underline" x-show="!confirm" @click="confirm = true">Generate a new address</button></p>
            <form method="POST" action="{{ route('inbox-address') }}" x-cloak x-show="confirm" class="mt-3 flex items-center gap-3 rounded-md border border-line bg-panel px-3 py-2.5 w-fit">
                @csrf
                <p class="text-[13px]">The old address stops working right away. Continue?</p>
                <x-btn size="sm" variant="danger" type="submit">Yes, generate</x-btn>
                <x-btn size="sm" variant="quiet" @click="confirm = false">Cancel</x-btn>
            </form>
        </section>

        <section aria-label="Recent emails">
            <h2 class="text-[15px] font-semibold mb-2">Recent emails</h2>
            @if ($emails->isEmpty())
                <p class="text-[13px] text-fg-2">Nothing yet. Forward an email to the address above and it will show up here.</p>
            @else
                <table class="tbl">
                    <thead><tr><th>Subject</th><th>From</th><th>To</th><th>Received</th><th>Result</th></tr></thead>
                    <tbody>
                        @foreach ($emails as $e)
                            <tr>
                                <td>{{ $e->subject ?: 'No subject' }}</td>
                                <td class="text-fg-2">{{ $e->sender }}</td>
                                {{-- địa chỉ có mã chỉ hiện "Private address": không lộ mã khi chia sẻ màn hình --}}
                                <td class="num text-fg-2 break-all">{{ match (true) {
                                    ! $e->recipient => '—',
                                    str_starts_with($e->recipient, config('services.inbound_email.shared').'@') || str_starts_with($e->recipient, config('services.inbound_email.shared').'+') => $e->recipient,
                                    default => 'Private address',
                                } }}</td>
                                <td class="num text-fg-2">{{ $e->received_at->tz($tz)->format('M j, H:i') }}</td>
                                <td>
                                    @if ($e->task)
                                        <span class="badge badge-ok"><x-icon name="circle-check" :size="12" />{{ match (true) {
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
