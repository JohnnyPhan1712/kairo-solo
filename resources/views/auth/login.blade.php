{{-- UC01.02. Đợt 26 như Atlassian: bước 1 email, máy chủ cho biết email đã có tài khoản chưa (POST /login/check); chưa có thì
     sang Sign up kèm email đó, có rồi thì bước 2 mật khẩu (email khóa lại, bút chì để sửa). Vẫn một POST /login; lỗi chung
     và chặn thử lại do LoginRequest. Logic authSteps ở modules/auth.js. --}}
<x-guest title="Log in">
    {{-- Không JS: hiện đủ cả hai bước để vẫn đăng nhập được, ẩn các nút chỉ chạy bằng JS. Phải nằm trong @layer base
         và đứng sau app.css: [x-cloak] ở đó là !important trong layer, luật !important ngoài layer thua nó. --}}
    <noscript><style>@layer base { [x-cloak] { display: block !important; } .flex[x-cloak] { display: flex !important; } .js-only { display: none !important; } }</style></noscript>
    <h1 class="text-center text-[16px] font-semibold">Log in to continue</h1>
    @if (session('status'))
        <p class="mt-4 text-center text-[13px] text-ok" role="status">{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('login') }}" class="mt-5 flex flex-col gap-4"
          x-data="authSteps({ mode: 'login', check: @js(config('app.registration')), step: {{ $errors->any() ? 2 : 1 }}, email: @js(old('email', request('email', ''))) })">
        @csrf
        <x-field label="Email" for="l-email" required>
            <div class="relative">
                <input id="l-email" name="email" x-ref="email" class="input w-full" :class="step === 2 && '!bg-raised !text-fg-3 pr-10'" :readonly="step === 2"
                       type="email" value="{{ old('email', request('email')) }}" x-model="email" placeholder="Enter your email" required
                       @unless ($errors->any()) autofocus @endunless autocomplete="username" @keydown.enter.prevent="step === 1 && next()">
                <button type="button" x-show="step === 2" x-cloak class="js-only btn btn-quiet btn-icon btn-sm absolute right-1 top-1/2 -translate-y-1/2" @click="edit()" aria-label="Change email" title="Change email"><x-icon name="pencil" :size="15" /></button>
            </div>
        </x-field>
        <div x-show="step === 2" x-cloak class="flex flex-col gap-4">
            <x-field label="Password" for="l-pass" required :error="$errors->first('email') ?: $errors->first('password')">
                <div class="relative">
                    <input id="l-pass" name="password" x-ref="next" class="input w-full pr-10" type="password" :type="showPass ? 'text' : 'password'" placeholder="Enter password" required
                           @if ($errors->any()) autofocus aria-invalid="true" @endif autocomplete="current-password">
                    <button type="button" class="js-only btn btn-quiet btn-icon btn-sm absolute right-1 top-1/2 -translate-y-1/2" @click="showPass = !showPass" :aria-pressed="showPass" aria-label="Show password">
                        <x-icon name="eye" :size="16" x-show="!showPass" /><x-icon name="eye-off" :size="16" x-show="showPass" x-cloak />
                    </button>
                </div>
            </x-field>
            <label class="flex items-center gap-2 text-[13px] text-fg-2"><input type="checkbox" name="remember" class="check" @checked(old('remember'))>Remember me</label>
        </div>
        <x-btn variant="primary" type="button" class="js-only !h-10 w-full text-[14px]" x-show="step === 1" x-cloak @click="next()" x-bind:disabled="busy">Continue</x-btn>
        <x-btn variant="primary" type="submit" class="!h-10 w-full text-[14px]" x-show="step === 2" x-cloak>Log in</x-btn>
    </form>
    <x-slot:footer>
        <a href="{{ route('password.request') }}" class="text-accent-text underline underline-offset-2 hover:no-underline">Can't log in?</a>
        @if (config('app.registration'))
            <span aria-hidden="true">•</span>
            <a href="{{ route('register') }}" class="text-accent-text underline underline-offset-2 hover:no-underline">Create an account</a>
        @endif
    </x-slot:footer>
</x-guest>
