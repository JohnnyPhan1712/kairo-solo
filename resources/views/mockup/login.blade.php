<x-guest title="Sign in">
    <h1 class="text-2xl font-semibold tracking-tight">Sign in</h1>
    <p class="mt-1.5 text-fg-3 text-[13px]">Plan the day around the time you actually have.</p>
    <form onsubmit="window.location='{{ url('/mockup/schedule') }}'; return false" class="mt-8 flex flex-col gap-4 max-w-[360px]">
        <x-field label="Email" for="l-email"><input id="l-email" class="input" type="email" value="minh.tran@example.edu" autocomplete="email"></x-field>
        <x-field label="Password" for="l-pass"><input id="l-pass" class="input" type="password" value="password" autocomplete="current-password"></x-field>
        <div class="flex items-center justify-between text-[13px]">
            <label class="flex items-center gap-2 text-fg-2"><input type="checkbox" class="check" checked>Keep me signed in</label>
            <a href="#" class="text-accent-text hover:underline underline-offset-2">Forgot password?</a>
        </div>
        <x-btn variant="primary" type="submit" class="!h-10">Sign in</x-btn>
        <p class="text-[13px] text-fg-3">New here? <a href="{{ url('/mockup/register') }}" class="text-accent-text hover:underline underline-offset-2">Create an account</a></p>
    </form>
</x-guest>
