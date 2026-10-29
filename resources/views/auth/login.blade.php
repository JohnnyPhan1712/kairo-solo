{{-- UC02. Lỗi chung "email hoặc mật khẩu không đúng" và chặn thử lại do LoginRequest. --}}
<x-guest title="Sign in">
    <h1 class="text-2xl font-semibold tracking-tight">Sign in</h1>
    <p class="mt-1.5 text-fg-3 text-[13px]">Plan the day around the time you actually have.</p>
    @if (session('status'))
        <p class="mt-6 text-[13px] text-ok" role="status">{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('login') }}" class="mt-8 flex flex-col gap-4 max-w-[360px]">
        @csrf
        <x-field label="Email" for="l-email" :error="$errors->first('email')">
            <input id="l-email" name="email" class="input" type="email" value="{{ old('email', request('email')) }}" required autofocus autocomplete="username" @error('email') aria-invalid="true" @enderror>
        </x-field>
        <x-field label="Password" for="l-pass" :error="$errors->first('password')">
            <input id="l-pass" name="password" class="input" type="password" required autocomplete="current-password">
        </x-field>
        <div class="flex items-center justify-between text-[13px]">
            <label class="flex items-center gap-2 text-fg-2"><input type="checkbox" name="remember" class="check" @checked(old('remember'))>Keep me signed in</label>
            <a href="{{ route('password.request') }}" class="text-accent-text hover:underline underline-offset-2">Forgot password?</a>
        </div>
        <x-btn variant="primary" type="submit" class="!h-10">Sign in</x-btn>
        <p class="text-[13px] text-fg-3">New here? <a href="{{ route('register') }}" class="text-accent-text hover:underline underline-offset-2">Create an account</a></p>
    </form>
</x-guest>
