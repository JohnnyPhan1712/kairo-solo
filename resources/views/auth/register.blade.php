{{-- UC01. Múi giờ lấy từ trình duyệt (sửa được ở Profile). --}}
<x-guest title="Create account">
    <h1 class="text-2xl font-semibold tracking-tight">Create your account</h1>
    <p class="mt-1.5 text-fg-3 text-[13px]">One place for your timetable, deadlines and group work.</p>
    <form method="POST" action="{{ route('register') }}" class="mt-8 flex flex-col gap-4 max-w-[360px]">
        @csrf
        <input type="hidden" name="timezone" x-data x-init="try { $el.value = Intl.DateTimeFormat().resolvedOptions().timeZone } catch {}">
        <x-field label="Name" for="r-name" :error="$errors->first('name')">
            <input id="r-name" name="name" class="input" value="{{ old('name') }}" required autofocus autocomplete="name" @error('name') aria-invalid="true" @enderror>
        </x-field>
        <x-field label="Email" for="r-email" :error="$errors->first('email')">
            <input id="r-email" name="email" class="input" type="email" value="{{ old('email', request('email')) }}" required autocomplete="username" @error('email') aria-invalid="true" @enderror>
        </x-field>
        <x-field label="Password" for="r-pass" hint="At least 8 characters." :error="$errors->first('password')">
            <input id="r-pass" name="password" class="input" type="password" required autocomplete="new-password" @error('password') aria-invalid="true" @enderror>
        </x-field>
        <x-field label="Confirm password" for="r-pass2">
            <input id="r-pass2" name="password_confirmation" class="input" type="password" required autocomplete="new-password">
        </x-field>
        <x-btn variant="primary" type="submit" class="!h-10">Create account</x-btn>
        <p class="text-[13px] text-fg-3">Already have an account? <a href="{{ route('login') }}" class="text-accent-text hover:underline underline-offset-2">Sign in</a></p>
    </form>
</x-guest>
