{{-- Settings › Account (hộp Settings, Đợt 25), 2026-11-29 như Asana: Manage emails (email đăng nhập + email phụ, dời từ Profile; email phụ
     chỉ để nhận ra người gửi thư tới địa chỉ chung, xác minh bằng link 24 giờ), Password và Security là dòng "… ›" mở hộp con.
     Form trong hộp con vẫn gửi qua hộp Settings (vẽ lại phần thân); có lỗi thì hộp con mở lại kèm lỗi.
     Không có xóa tài khoản (BR16.03: chỉ bị khóa), không có workspace, 2FA. --}}
@php
    $row = 'flex items-start gap-4 border-b border-line py-5';
    $link = 'flex shrink-0 items-center gap-1 text-[13px] text-fg-2 hover:text-fg';
    $pwErr = $errors->has('current_password') || $errors->has('password');
@endphp
<x-app-shell title="Account" active="settings">
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <div class="flex max-w-[680px] flex-col px-6 pb-5 text-[13px]" x-data="{ sub: @js($pwErr ? 'password' : ($errors->logout->any() ? 'logout' : null)), from: null,
             open(k) { this.from = document.activeElement; this.sub = k },
             shut() { this.sub = null; this.$nextTick(() => this.from?.focus()) } }">
        <section class="border-b border-line py-5" aria-labelledby="a-emails">
            <h2 id="a-emails" class="text-[15px] font-semibold">Manage emails</h2>
            <ul class="mt-3 flex flex-col">
                <li class="flex h-9 items-center gap-3">
                    <span class="min-w-0 truncate">{{ $user->email }}</span>
                    <span class="badge">Sign-in email</span>
                </li>
                @foreach ($emails as $e)
                    <li class="flex h-9 items-center gap-3">
                        <span class="min-w-0 truncate">{{ $e->email }}</span>
                        @if ($e->verified_at)
                            <span class="badge badge-ok"><x-icon name="circle-check" :size="12" />Confirmed</span>
                        @else
                            <span class="text-[12px] text-fg-3">Waiting for confirmation</span>
                            <form method="POST" action="{{ route('emails.resend', $e) }}">
                                @csrf
                                <x-btn size="sm" variant="quiet" type="submit">Resend link</x-btn>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('emails.destroy', $e) }}" class="ml-auto">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[12px] text-fg-3 hover:text-fg" aria-label="Remove {{ $e->email }}">Remove</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            @if ($emails->count() < \App\Services\UserEmailService::MAX)
                <form method="POST" action="{{ route('emails.store') }}" class="mt-2 flex flex-col gap-1" x-data="{ add: @js($errors->has('address')) }">
                    @csrf
                    <button type="button" x-show="!add" class="flex h-8 items-center gap-1.5 text-fg-2 hover:text-fg" @click="add = true; setTimeout(() => $refs.addr.focus())"><x-icon name="plus" :size="15" />Add new email</button>
                    <div x-show="add" x-cloak class="flex items-center gap-2">
                        <input x-ref="addr" name="address" type="email" class="input max-w-[320px]" value="{{ old('address') }}" placeholder="name@example.com" aria-label="New email" required autocomplete="email" @keydown.escape.stop="add = false" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>
                        <x-btn type="submit">Add email</x-btn>
                        <x-btn variant="quiet" @click="add = false">Cancel</x-btn>
                    </div>
                    @error('address')<p id="address-error" class="text-[12px] text-danger">{{ $message }}</p>@enderror
                </form>
            @endif
        </section>

        <div class="{{ $row }}">
            <div class="min-w-0 flex-1">
                <h2 class="text-[15px] font-semibold">Password</h2>
                <p class="mt-1 text-fg-2">Change the password for your account</p>
            </div>
            <button type="button" class="{{ $link }}" @click="open('password')">Change password<x-icon name="chevron-right" :size="15" /></button>
        </div>
        <div class="{{ $row }}">
            <div class="min-w-0 flex-1">
                <h2 class="text-[15px] font-semibold">Security</h2>
                <p class="mt-1 text-fg-2">Log out of all sessions except this current browser</p>
            </div>
            <button type="button" class="{{ $link }}" @click="open('logout')">Log out other sessions<x-icon name="chevron-right" :size="15" /></button>
        </div>

        {{-- Hộp con như Asana; Escape chỉ đóng hộp con (hộp Settings bỏ qua Escape khi có [data-sub-dialog]), đóng thì trả focus về nút mở --}}
        <template x-if="sub">
            <div data-sub-dialog class="fixed inset-0 z-[55] grid grid-cols-1 place-items-center bg-black/60 p-4" @mousedown.self="shut()" @keydown.escape.window="shut()"
                 x-init="$nextTick(() => $el.querySelector('input:not([type=hidden])')?.focus())">
                <section role="dialog" aria-modal="true" aria-labelledby="a-sub-title" class="panel-slide flex w-[440px] max-w-full flex-col rounded-xl border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
                    <div class="flex items-center border-b border-line px-6 py-4">
                        <h2 id="a-sub-title" class="text-[18px] font-semibold" x-text="sub === 'password' ? 'Change password' : 'Log out other sessions'"></h2>
                        <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="shut()" aria-label="Close"><x-icon name="x" :size="16" /></button>
                    </div>
                    <template x-if="sub === 'password'"><form method="POST" action="{{ route('settings.password') }}" class="flex flex-col gap-4 px-6 py-5">
                        @csrf
                        @method('PUT')
                        <x-field label="Current password" for="a-cur" :error="$errors->first('current_password')">
                            <input id="a-cur" name="current_password" class="input" type="password" autocomplete="current-password" required @error('current_password') aria-invalid="true" @enderror>
                        </x-field>
                        <x-field label="New password" for="a-new" :error="$errors->first('password')" hint="At least 8 characters">
                            <input id="a-new" name="password" class="input" type="password" autocomplete="new-password" required @error('password') aria-invalid="true" @enderror>
                        </x-field>
                        <x-field label="Confirm new password" for="a-new2">
                            <input id="a-new2" name="password_confirmation" class="input" type="password" autocomplete="new-password" required>
                        </x-field>
                        <div class="flex justify-end gap-2"><x-btn variant="quiet" @click="shut()">Cancel</x-btn><x-btn variant="primary" type="submit">Change password</x-btn></div>
                    </form></template>
                    <template x-if="sub === 'logout'"><form method="POST" action="{{ route('settings.logout-others') }}" class="flex flex-col gap-4 px-6 py-5">
                        @csrf
                        <x-field label="Your password" for="a-out" :error="$errors->logout->first('password')">
                            <input id="a-out" name="password" class="input" type="password" autocomplete="current-password" required @if ($errors->logout->has('password')) aria-invalid="true" @endif>
                        </x-field>
                        <div class="flex justify-end gap-2"><x-btn variant="quiet" @click="shut()">Cancel</x-btn><x-btn variant="primary" type="submit">Log out other sessions</x-btn></div>
                    </form></template>
                </section>
            </div>
        </template>
    </div>
</x-app-shell>
