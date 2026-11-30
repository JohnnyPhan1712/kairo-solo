{{-- 2026-11-21: lần đăng nhập đầu của tài khoản do quản trị viên cấp (FirstPasswordController) --}}
<x-guest title="Choose your password">
    <h1 class="text-center text-[16px] font-semibold">Choose your password</h1>
    <p class="mt-1.5 text-center text-[13px] text-fg-3">Your account was created with the password in your email. Pick your own to keep using Kairo.</p>
    <form method="POST" action="{{ route('password.first.store') }}" class="mt-5 flex flex-col gap-4">
        @csrf
        <x-field label="New password" for="f-pass" hint="At least 8 characters." :error="$errors->first('password')">
            <input id="f-pass" name="password" class="input" type="password" required autofocus autocomplete="new-password">
        </x-field>
        <x-field label="Confirm password" for="f-pass2">
            <input id="f-pass2" name="password_confirmation" class="input" type="password" required autocomplete="new-password">
        </x-field>
        <x-btn variant="primary" type="submit" class="!h-10 w-full text-[14px]">Save password</x-btn>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-[13px] text-accent-text underline">Log out</button>
    </form>
</x-guest>
