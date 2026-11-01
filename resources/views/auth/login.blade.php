{{-- UC02. Đăng nhập hai bước trên một trang (email -> password), vẫn một POST /login.
     Lỗi chung "email hoặc mật khẩu không đúng" và chặn thử lại do LoginRequest. --}}
<x-guest title="Sign in">
    {{-- Không JS: hiện đủ cả hai bước để vẫn đăng nhập được --}}
    <noscript><style>[x-cloak] { display: block !important; }</style></noscript>
    <h1 class="text-3xl font-semibold tracking-tight">Welcome to Kairo</h1>
    <p class="mt-2 text-fg-3 text-[14px]">To get started, please sign in</p>
    @if (session('status'))
        <p class="mt-6 text-[13px] text-ok" role="status">{{ session('status') }}</p>
    @endif
    {{-- Chừa chỗ cho nút đăng nhập bên thứ ba (nếu làm sau) --}}
    <form method="POST" action="{{ route('login') }}" class="mt-8 flex flex-col gap-4"
          x-data="{ step: {{ $errors->any() ? 2 : 1 }}, next() { if (this.$refs.email.reportValidity()) { this.step = 2; this.$nextTick(() => this.$refs.pass.focus()); } } }">
        @csrf
        <div x-show="step === 1" x-cloak>
            <x-field label="Email address" for="l-email">
                <input id="l-email" name="email" x-ref="email" class="input" type="email" value="{{ old('email', request('email')) }}" required @unless ($errors->any()) autofocus @endunless autocomplete="username" @keydown.enter.prevent="next()">
            </x-field>
        </div>
        <div x-show="step === 2" x-cloak class="flex flex-col gap-4">
            <p class="text-[13px] text-fg-2">Signing in as <span class="font-semibold" x-text="$refs.email.value">{{ old('email', request('email')) }}</span></p>
            <x-field label="Password" for="l-pass" :error="$errors->first('email') ?: $errors->first('password')">
                <input id="l-pass" name="password" x-ref="pass" class="input" type="password" required @if ($errors->any()) autofocus aria-invalid="true" @endif autocomplete="current-password">
            </x-field>
            <label class="flex items-center gap-2 text-[13px] text-fg-2"><input type="checkbox" name="remember" class="check" @checked(old('remember'))>Keep me signed in</label>
        </div>
        <x-btn variant="primary" type="button" class="!h-10 w-full" x-show="step === 1" x-cloak @click="next()">Continue</x-btn>
        <div x-show="step === 2" x-cloak class="flex flex-col gap-3">
            <x-btn variant="primary" type="submit" class="!h-10 w-full">Sign in</x-btn>
            <button type="button" class="self-start text-[13px] text-accent-text hover:underline underline-offset-2" @click="step = 1; $nextTick(() => $refs.email.focus())">Use a different email</button>
        </div>
    </form>
    <p class="mt-10 flex gap-4 text-[12px] text-fg-3">
        <a href="{{ route('password.request') }}" class="hover:text-fg-2 hover:underline underline-offset-2">Forgot password?</a>
        <a href="{{ route('register') }}" class="hover:text-fg-2 hover:underline underline-offset-2">Create an account</a>
    </p>
</x-guest>
