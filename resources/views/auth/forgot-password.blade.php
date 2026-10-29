{{-- UC02 1a: email không tồn tại vẫn hiện cùng thông báo (PasswordResetLinkController). --}}
<x-guest title="Reset password">
    <h1 class="text-2xl font-semibold tracking-tight">Reset your password</h1>
    <p class="mt-1.5 text-fg-3 text-[13px]">Enter your email and we will send you a link to choose a new password.</p>
    @if (session('status'))
        <p class="mt-6 text-[13px] text-ok" role="status">{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('password.email') }}" class="mt-8 flex flex-col gap-4 max-w-[360px]">
        @csrf
        <x-field label="Email" for="f-email" :error="$errors->first('email')">
            <input id="f-email" name="email" class="input" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </x-field>
        <x-btn variant="primary" type="submit" class="!h-10">Send reset link</x-btn>
        <p class="text-[13px] text-fg-3"><a href="{{ route('login') }}" class="text-accent-text hover:underline underline-offset-2">Back to sign in</a></p>
    </form>
</x-guest>
