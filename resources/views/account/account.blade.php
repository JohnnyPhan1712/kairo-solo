{{-- Settings › Account (hộp Settings, Đợt 25, như Asana): đổi mật khẩu; Security: đăng xuất mọi nơi khác trừ trình duyệt này.
     Không có xóa tài khoản (BR43: chỉ bị khóa), không có workspace, nhiều email, 2FA. --}}
<x-app-shell title="Account" active="settings">
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <div class="flex max-w-[640px] flex-col gap-6 px-6 py-5">
        <form method="POST" action="{{ route('settings.password') }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')
            <div>
                <h2 class="text-[15px] font-semibold">Password</h2>
                <p class="mt-0.5 text-[12px] text-fg-3">At least 8 characters.</p>
            </div>
            <x-field label="Current password" for="a-cur" :error="$errors->first('current_password')">
                <input id="a-cur" name="current_password" class="input" type="password" autocomplete="current-password" required @error('current_password') aria-invalid="true" @enderror>
            </x-field>
            <x-field label="New password" for="a-new" :error="$errors->first('password')">
                <input id="a-new" name="password" class="input" type="password" autocomplete="new-password" required @error('password') aria-invalid="true" @enderror>
            </x-field>
            <x-field label="Confirm new password" for="a-new2">
                <input id="a-new2" name="password_confirmation" class="input" type="password" autocomplete="new-password" required>
            </x-field>
            <div><x-btn variant="primary" type="submit">Change password</x-btn></div>
        </form>

        <form method="POST" action="{{ route('settings.logout-others') }}" class="flex flex-col gap-3 border-t border-line pt-6">
            @csrf
            <div>
                <h2 class="text-[15px] font-semibold">Security</h2>
                <p class="mt-0.5 text-[13px] text-fg-2">Log out of all sessions except this current browser.</p>
            </div>
            <x-field label="Your password" for="a-out" :error="$errors->logout->first('password')">
                <input id="a-out" name="password" class="input" type="password" autocomplete="current-password" required @if ($errors->logout->has('password')) aria-invalid="true" @endif>
            </x-field>
            <div><x-btn type="submit">Log out other sessions</x-btn></div>
        </form>
    </div>
</x-app-shell>
