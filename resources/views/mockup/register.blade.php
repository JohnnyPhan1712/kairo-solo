<x-guest title="Create account">
    <h1 class="text-2xl font-semibold tracking-tight">Create your account</h1>
    <p class="mt-1.5 text-fg-3 text-[13px]">One place for your timetable, deadlines and group work.</p>
    <form onsubmit="return false" class="mt-8 flex flex-col gap-4 max-w-[360px]">
        <x-field label="Name" for="r-name"><input id="r-name" class="input" autocomplete="name"></x-field>
        <x-field label="Email" for="r-email" error="This email is already registered. Sign in instead?"><input id="r-email" class="input" type="email" value="minh.tran@example.edu" aria-invalid="true"></x-field>
        <x-field label="Password" for="r-pass" hint="At least 8 characters."><input id="r-pass" class="input" type="password" autocomplete="new-password"></x-field>
        <x-field label="Confirm password" for="r-pass2"><input id="r-pass2" class="input" type="password" autocomplete="new-password"></x-field>
        <x-btn variant="primary" type="submit" class="!h-10">Create account</x-btn>
        <p class="text-[13px] text-fg-3">Already have an account? <a href="{{ url('/mockup/login') }}" class="text-accent-text hover:underline underline-offset-2">Sign in</a></p>
    </form>
</x-guest>
