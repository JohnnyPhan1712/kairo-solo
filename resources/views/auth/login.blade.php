{{-- UC02. Đăng nhập hai bước trên một trang (email -> password), vẫn một POST /login.
     Lỗi chung "email hoặc mật khẩu không đúng" và chặn thử lại do LoginRequest. --}}
<x-guest title="Sign in">
    {{-- Không JS: hiện đủ cả hai bước để vẫn đăng nhập được, ẩn hai nút chỉ chạy bằng JS. Phải nằm trong @layer base
         và đứng sau app.css: [x-cloak] ở đó là !important trong layer, luật !important ngoài layer thua nó. --}}
    <noscript><style>@layer base { [x-cloak] { display: block !important; } .flex[x-cloak] { display: flex !important; } .js-only { display: none !important; } }</style></noscript>
    <h1 class="text-3xl font-semibold tracking-tight">Welcome to Kairo</h1>
    <p class="mt-2 text-fg-3 text-[14px]">To get started, please sign in</p>
    @if (session('status'))
        <p class="mt-6 text-[13px] text-ok" role="status">{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('login') }}" class="mt-8 flex flex-col gap-4"
          x-data="{ step: {{ $errors->any() ? 2 : 1 }}, email: @js(old('email', request('email', ''))), next() { if (this.$refs.email.reportValidity()) { this.step = 2; this.$nextTick(() => this.$refs.pass.focus()); } } }">
        @csrf
        <div x-show="step === 1" x-cloak>
            <x-field label="Email address" for="l-email">
                <input id="l-email" name="email" x-ref="email" class="input" type="email" value="{{ old('email', request('email')) }}" x-model="email" required @unless ($errors->any()) autofocus @endunless autocomplete="username" @keydown.enter.prevent="next()">
            </x-field>
        </div>
        <div x-show="step === 2" x-cloak class="flex flex-col gap-4">
            {{-- Email đang dùng và lối quay lại bước 1 nằm cùng một dòng --}}
            <div class="flex items-baseline gap-3 text-[13px]">
                <p class="min-w-0 truncate text-fg-2" :title="email">Signing in as <span class="font-semibold text-fg" x-text="email">{{ old('email', request('email')) }}</span></p>
                <button type="button" class="js-only ml-auto shrink-0 text-accent-text hover:underline underline-offset-2" @click="step = 1; $nextTick(() => $refs.email.focus())">Use a different email</button>
            </div>
            <x-field label="Password" for="l-pass" :error="$errors->first('email') ?: $errors->first('password')">
                <input id="l-pass" name="password" x-ref="pass" class="input" type="password" required @if ($errors->any()) autofocus aria-invalid="true" @endif autocomplete="current-password">
            </x-field>
            <label class="flex items-center gap-2 text-[13px] text-fg-2"><input type="checkbox" name="remember" class="check" @checked(old('remember'))>Keep me signed in</label>
        </div>
        <x-btn variant="primary" type="button" class="js-only !h-10 w-full" x-show="step === 1" x-cloak @click="next()">Continue</x-btn>
        <x-btn variant="primary" type="submit" class="!h-10 w-full" x-show="step === 2" x-cloak>Sign in</x-btn>
    </form>
    {{-- Mục 18 điểm 5: chân trang chữ nhỏ ở đáy trang --}}
    <x-slot:footer>
        <a href="{{ route('password.request') }}" class="hover:text-fg-2 hover:underline underline-offset-2">Forgot password?</a>
        <a href="{{ route('register') }}" class="hover:text-fg-2 hover:underline underline-offset-2">Create an account</a>
    </x-slot:footer>
</x-guest>
