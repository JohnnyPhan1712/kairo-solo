<x-guest title="Choose a new password">
    <h1 class="text-center text-[16px] font-semibold">Choose a new password</h1>
    <form method="POST" action="{{ route('password.store') }}" class="mt-5 flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field label="Email" for="n-email" :error="$errors->first('email')">
            <input id="n-email" name="email" class="input" type="email" value="{{ old('email', $request->email) }}" required autocomplete="username">
        </x-field>
        <x-field label="New password" for="n-pass" hint="At least 8 characters." :error="$errors->first('password')">
            <input id="n-pass" name="password" class="input" type="password" required autofocus autocomplete="new-password">
        </x-field>
        <x-field label="Confirm password" for="n-pass2">
            <input id="n-pass2" name="password_confirmation" class="input" type="password" required autocomplete="new-password">
        </x-field>
        <x-btn variant="primary" type="submit" class="!h-10 w-full text-[14px]">Reset password</x-btn>
    </form>
</x-guest>
