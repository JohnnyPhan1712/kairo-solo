{{-- Settings → Inbox address (UC32, FR34, UC31). Như Email forwarding của Asana (2026-11-28): địa chỉ chung dễ gõ `x@` nhận ra
     người qua email gửi (email chính, email phụ đã xác minh ở Account; kiểm chữ ký DKIM), `x+p<id>` cho dự án (giao cho người đầu
     tiên ở To nhận việc được). Địa chỉ có mã bí mật bên dưới cho quy tắc tự chuyển tiếp của Gmail (thư tự chuyển tiếp mang From
     của người gửi gốc); tạo lại thì địa chỉ cũ ngừng nhận. Mất quyền dự án thì việc vào My tasks kèm lý do ở Inbox (2026-11-19). --}}
<x-app-shell title="Inbox address" active="settings">
    <x-settings-tabs active="email" />
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    {{-- 2026-11-29: chữ và bố cục theo Email forwarding của Asana; bảng email gửi, thêm bớt email ở Settings › Account --}}
    <div class="px-6 py-5 pb-8 max-w-[680px] flex flex-col gap-8 text-[13px]" x-data="{ copied: null, confirm: false, copy(text, key) { navigator.clipboard.writeText(text).then(() => { this.copied = key; setTimeout(() => this.copied = null, 1800) }, () => {}) } }">
        <section aria-label="Your address" class="flex flex-col gap-3">
            <p>You can create tasks from email addresses associated with Kairo.</p>
            <p class="flex flex-wrap items-center gap-x-1.5 gap-y-1">Create tasks by emailing <span class="num font-semibold">{{ $shared }}</span>
                <x-btn size="sm" variant="quiet" icon="copy" aria-label="Copy address" @click="copy({{ \Illuminate\Support\Js::from($shared) }}, 'shared')"><span x-text="copied === 'shared' ? 'Copied' : 'Copy'"></span></x-btn>
                Tasks emailed will appear in your My tasks list.</p>
            <ul class="list-disc pl-5 text-fg-2 [&>li]:mt-1">
                <li>The subject line will be the task name</li>
                <li>The body will be the task description</li>
                <li>All email attachments will be attached to the task</li>
                <li>Put the address in To or Cc, not Bcc</li>
                <li>Add <span class="num">+p</span> and the project number before the @ to create the task in that project</li>
            </ul>
        </section>

        @if ($projects->isNotEmpty())
            <details class="group rounded-md border border-line -mt-4">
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

        <section aria-label="Emails sent from">
            <table class="tbl">
                <thead><tr><th>Emails sent from</th><th>Create tasks in</th></tr></thead>
                <tbody>
                    @forelse ($senders as $email)
                        <tr><td>{{ $email }}</td><td class="text-fg-2">My tasks</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-fg-3">No confirmed email yet</td></tr>
                    @endforelse
                </tbody>
            </table>
            <p class="mt-2 text-fg-2">Add or remove emails from the <button type="button" class="text-accent-text underline underline-offset-2 hover:no-underline" @click="$dispatch('open-settings', 'account')">Account tab</button>.</p>
        </section>

        {{-- Địa chỉ có mã: thư tự chuyển tiếp không qua kiểm người gửi, nên địa chỉ là bí mật --}}
        <section aria-labelledby="auto-forward">
            <h2 id="auto-forward" class="text-[15px] font-semibold">For Gmail auto-forwarding rules</h2>
            <div class="mb-2"></div>
            <div class="flex items-center gap-2">
                <input class="input num text-[14px] !h-10 max-w-[460px]" readonly value="{{ $address }}" aria-label="Private forwarding address" @focus="$el.select()">
                <x-btn icon="copy" class="!h-10" @click="copy({{ \Illuminate\Support\Js::from($address) }}, 'me')"><span x-text="copied === 'me' ? 'Copied' : 'Copy'"></span></x-btn>
            </div>
            <p class="mt-2 text-[12px] text-fg-3">Anyone with this address can add tasks for you.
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
                <p class="text-fg-3">No emails yet</p>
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
