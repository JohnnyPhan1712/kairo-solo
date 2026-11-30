{{-- UC01.01. Đợt 26 như Atlassian: bước 1 "Sign up to continue" (email; đã có tài khoản thì sang Log in kèm email đó), bước 2
     "Finish setting up your account" (họ tên, mật khẩu có nút hiện). Một POST /register. Múi giờ lấy từ trình duyệt. --}}
<x-guest title="Sign up">
    <noscript><style>@layer base { [x-cloak] { display: block !important; } .flex[x-cloak] { display: flex !important; } .js-only { display: none !important; } }</style></noscript>
    <div x-data="authSteps({ mode: 'register', step: {{ $errors->hasAny(['name', 'password']) ? 2 : 1 }}, email: @js(old('email', request('email', ''))) })">
        <h1 class="text-center text-[16px] font-semibold" x-text="step === 1 ? 'Sign up to continue' : 'Finish setting up your account'">Sign up to continue</h1>
        <form method="POST" action="{{ route('register') }}" class="mt-5 flex flex-col gap-4">
            @csrf
            <input type="hidden" name="timezone" x-init="try { $el.value = Intl.DateTimeFormat().resolvedOptions().timeZone } catch {}">
            <div x-show="step === 1" x-cloak>
                <x-field label="Email" for="r-email" required :error="$errors->first('email')">
                    <input id="r-email" name="email" x-ref="email" class="input" type="email" value="{{ old('email', request('email')) }}" x-model="email" placeholder="Enter your email" required
                           @unless ($errors->hasAny(['name', 'password'])) autofocus @endunless autocomplete="username" @error('email') aria-invalid="true" @enderror @keydown.enter.prevent="next()">
                </x-field>
            </div>
            <div x-show="step === 2" x-cloak class="flex flex-col gap-4">
                <div class="js-only">
                    <p class="text-[13px] font-semibold text-fg-2">Email</p>
                    <p class="mt-1 flex items-center gap-2"><span class="min-w-0 truncate font-semibold" x-text="email"></span>
                        <button type="button" class="ml-auto shrink-0 text-[13px] text-accent-text hover:underline underline-offset-2" @click="edit()">Change</button></p>
                </div>
                <x-field label="Full name" for="r-name" required :error="$errors->first('name')">
                    <input id="r-name" name="name" x-ref="next" class="input" value="{{ old('name') }}" placeholder="Enter full name" required autocomplete="name"
                           @if ($errors->has('name')) autofocus aria-invalid="true" @endif>
                </x-field>
                <x-field label="Password" for="r-pass" required hint="Password must have at least 8 characters" :error="$errors->first('password')">
                    <div class="relative">
                        <input id="r-pass" name="password" class="input w-full pr-10" type="password" :type="showPass ? 'text' : 'password'" placeholder="Create password" required autocomplete="new-password"
                               @if ($errors->has('password') && ! $errors->has('name')) autofocus @endif @error('password') aria-invalid="true" @enderror>
                        <button type="button" class="js-only btn btn-quiet btn-icon btn-sm absolute right-1 top-1/2 -translate-y-1/2" @click="showPass = !showPass" :aria-pressed="showPass" aria-label="Show password">
                            <x-icon name="eye" :size="16" x-show="!showPass" /><x-icon name="eye-off" :size="16" x-show="showPass" x-cloak />
                        </button>
                    </div>
                </x-field>
            </div>
            <x-btn variant="primary" type="button" class="js-only !h-10 w-full text-[14px]" x-show="step === 1" x-cloak @click="next()" x-bind:disabled="busy">Sign up</x-btn>
            <x-btn variant="primary" type="submit" class="!h-10 w-full text-[14px]" x-show="step === 2" x-cloak>Continue</x-btn>
        </form>
    </div>
    <x-slot:footer>
        <a href="{{ route('login') }}" class="text-accent-text hover:underline underline-offset-2">Already have a Kairo account? Log in</a>
    </x-slot:footer>
</x-guest>
