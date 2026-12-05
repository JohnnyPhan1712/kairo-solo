{{-- Settings › Email forwarding (UC13.09, FR34, UC13.08). Gọn như Asana (2026-11-30): địa chỉ chung `x@` nhận ra người qua email gửi
     (email chính, email phụ đã xác minh ở Account; kiểm chữ ký DKIM) và bảng email gửi. Địa chỉ từng dự án `x+p<id>` ở menu ⌄ của
     dự án (projects/partials/email-dialog); mỗi email thành việc đã có dòng Inbox nên bỏ Recent emails. Địa chỉ có mã bí mật cho
     quy tắc tự chuyển tiếp của Gmail (thư tự chuyển tiếp mang From của người gửi gốc) nằm trong Advanced; tạo lại thì địa chỉ cũ
     ngừng nhận. --}}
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
                <li>To add a task to a project, use the address in that project's menu › Add tasks via email</li>
            </ul>
        </section>

        <section aria-label="Emails sent from">
            <div class="max-lg:overflow-x-auto"><table class="tbl">
                <thead><tr><th>Emails sent from</th><th>Create tasks in</th></tr></thead>
                <tbody>
                    @forelse ($senders as $email)
                        <tr><td>{{ $email }}</td><td class="text-fg-2">My tasks</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-fg-3">No confirmed email yet</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            <p class="mt-2 text-fg-2">Add or remove emails from the <button type="button" class="text-accent-text underline underline-offset-2 hover:no-underline" @click="$dispatch('open-settings', 'account')">Account tab</button>.</p>
        </section>

        {{-- Địa chỉ có mã: thư tự chuyển tiếp không qua kiểm người gửi, nên địa chỉ là bí mật --}}
        <details class="group border-t border-line pt-4" @if (session('status')) open @endif>
            <summary class="flex w-fit cursor-pointer list-none items-center gap-1.5 font-semibold text-fg-2 hover:text-fg">
                <x-icon name="chevron-right" :size="14" class="transition-transform group-open:rotate-90" />Advanced
            </summary>
            <section aria-labelledby="auto-forward" class="mt-4">
                <h2 id="auto-forward" class="text-[15px] font-semibold">For Gmail auto-forwarding rules</h2>
                <p class="mb-2 mt-1 text-fg-2">Forwarded emails keep the original sender, so rules need this private address instead.</p>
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
        </details>
    </div>
</x-app-shell>
