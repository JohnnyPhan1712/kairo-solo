{{-- UC01.02 1a: email không tồn tại vẫn hiện cùng thông báo (PasswordResetLinkController). --}}
<x-guest title="Reset password">
    <h1 class="text-center text-[16px] font-semibold">Can't log in?</h1>
    <p class="mt-2 text-center text-[13px] text-fg-3">We'll send a recovery link to your email.</p>
    @if (session('status'))
        <p class="mt-4 text-center text-[13px] text-ok" role="status">{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('password.email') }}" class="mt-5 flex flex-col gap-4">
        @csrf
        <x-field label="Email" for="f-email" :error="$errors->first('email')">
            <input id="f-email" name="email" class="input" type="email" value="{{ old('email') }}" placeholder="Enter your email" required autofocus autocomplete="username">
        </x-field>
        <x-btn variant="primary" type="submit" class="!h-10 w-full text-[14px]">Send recovery link</x-btn>
    </form>
    <x-slot:footer><a href="{{ route('login') }}" class="text-accent-text hover:underline underline-offset-2">Return to log in</a></x-slot:footer>
</x-guest>
