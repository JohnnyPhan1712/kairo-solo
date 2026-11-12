@php
    // Invitation page (UC22, FR21, BR17): GET /invitations/{token}. One page, eight outcomes the server decides from the
    // token and the signed-in account. ?state= picks one; the Mockup bar switches between them.
    $states = [
        'ok' => 'Valid, signed in', 'guest' => 'Not signed in', 'member' => 'Already a member', 'revoked' => 'Revoked', 'expired' => 'Expired',
        'used' => 'Already used', 'wrong' => 'Another account\'s email', 'archived' => 'Project archived',
    ];
    $state = array_key_exists(request('state'), $states) ? request('state') : 'ok';
    $by = 'Lan Pham';
@endphp
<x-guest title="Project invitation">
<div x-data="{ s: @js($state), by: @js($by), joining: false, role: 'Editor', mine: 'minh.tran@example.edu',
        // somebody else's project, except when the account is in it already (then it is the one the signed-in user owns)
        get proj() { return this.s === 'member' ? { code: 'WDG', name: 'Web Dev Group Project', n: 4, role: 'Owner', route: 1 } : { code: 'UXR', name: 'UX Research Team', n: 5, role: this.role, route: 3 } },
        join() {
            this.joining = true;
            setTimeout(() => location.href = @js(url('/mockup/project')), 700);
        },
        // The reasons a link cannot be used (UC22 2b, 2d): what happened, then who can fix it.
        get refusal() {
            return {
                revoked: ['The invitation was withdrawn', this.by + ' took this invitation back. The link does not work anymore.', 'Ask ' + this.by + ' to send you a new one.'],
                expired: ['The invitation has expired', 'Invitations by email are good for 7 days, and this one was sent 9 days ago.', 'Ask ' + this.by + ' to invite you again.'],
                used: ['This invitation was already used', 'An invitation by email works once, and it has been used.', 'If it was not you, ask ' + this.by + ' for an invite link.'],
                archived: ['You cannot join this project', 'The project was archived, so no one can join it now.', 'Ask ' + this.by + ' whether it will be restored.'],
            }[this.s];
        } }">

    {{-- Valid link --}}
    <div x-show="['ok', 'guest', 'member'].includes(s)" x-cloak>
        <p class="text-[12px] font-bold uppercase tracking-wider text-fg-3">Project invitation</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight"><span x-text="s === 'member' ? 'You are already in this project' : by + ' invited you to join'"></span></h1>

        <div class="mt-6 flex max-w-[400px] items-center gap-3 rounded-lg border border-line bg-panel p-4" :data-route="proj.route">
            <span class="chip-route" x-text="proj.code"></span>
            <div class="min-w-0">
                <p class="font-semibold" x-text="proj.name"></p>
                <p class="mt-0.5 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="users" :size="13" /><span x-text="proj.n + ' members · ' + (s === 'member' ? 'you are the' : 'you join as')"></span> <span class="font-semibold text-fg-2" x-text="proj.role"></span></p>
            </div>
        </div>
        <p class="mt-3 max-w-[400px] text-[13px] text-fg-3" x-show="s !== 'member'">
            <span x-show="role === 'Editor'">Editors can create and change tasks, pages and files.</span><span x-show="role !== 'Editor'">Viewers can read everything but cannot change anything.</span>
            Everyone in the project sees your name and your tasks in it.
        </p>

        {{-- signed in --}}
        <div x-show="s === 'ok'" class="mt-6 max-w-[400px]">
            <div class="flex items-center gap-2.5 rounded-md bg-raised px-3 py-2 text-[13px]">
                <x-avatar name="Minh Tran" :size="24" /><p class="min-w-0 text-fg-2">Joining as <span class="font-semibold text-fg">Minh Tran</span> <span class="text-fg-3" x-text="'(' + mine + ')'"></span></p>
            </div>
            <x-btn variant="primary" class="!h-10 mt-4 w-full" @click="join()" x-bind:disabled="joining"><span x-text="joining ? 'Joining…' : 'Join project'"></span></x-btn>
            <p class="mt-3 text-[13px] text-fg-3">Not you? <a href="{{ url('/mockup/login') }}" class="text-accent-text hover:underline underline-offset-2">Sign in with another account</a></p>
        </div>

        {{-- UC22 1a: not signed in; they come back here afterwards --}}
        <div x-show="s === 'guest'" x-cloak class="mt-6 max-w-[400px]">
            <div class="flex gap-2.5">
                <x-btn variant="primary" class="!h-10 flex-1" href="{{ url('/mockup/login') }}">Sign in to join</x-btn>
                <x-btn class="!h-10 flex-1" href="{{ url('/mockup/register') }}">Create an account</x-btn>
            </div>
            <p class="mt-3 flex items-start gap-2 text-[13px] text-fg-3"><x-icon name="info" :size="14" class="mt-0.5 shrink-0" />You come back to this page afterwards to join. A new account gets a short tour once you are in.</p>
        </div>

        {{-- UC22 2a: already in, the role stays --}}
        <div x-show="s === 'member'" x-cloak class="mt-6 max-w-[400px]">
            <p class="text-[13px] text-fg-2">Your role does not change. Only the owner can change it.</p>
            <x-btn variant="primary" class="!h-10 mt-4 w-full" href="{{ url('/mockup/project') }}">Open project</x-btn>
        </div>
    </div>

    {{-- The link cannot be used: what happened, then who can fix it --}}
    <div x-show="refusal" x-cloak x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0" role="alert" class="max-w-[420px]">
        <span class="grid size-10 place-items-center rounded-lg bg-raised text-fg-3"><x-icon name="circle-minus" :size="20" /></span>
        <h1 class="mt-4 text-2xl font-semibold tracking-tight" x-text="refusal && refusal[0]"></h1>
        <p class="mt-2 text-[13px] text-fg-2" x-text="refusal && refusal[1]"></p>
        <p class="mt-1 text-[13px] text-fg-2" x-text="refusal && refusal[2]"></p>
        <x-btn variant="primary" class="!h-10 mt-6" href="{{ url('/mockup/schedule') }}">Go to Schedule</x-btn>
    </div>

    {{-- UC22 2c: an invitation by email works only for the address it was sent to --}}
    <div x-show="s === 'wrong'" x-cloak x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0" role="alert" class="max-w-[420px]">
        <span class="grid size-10 place-items-center rounded-lg bg-raised text-fg-3"><x-icon name="circle-minus" :size="20" /></span>
        <h1 class="mt-4 text-2xl font-semibold tracking-tight">This invitation is for another email</h1>
        <p class="mt-2 text-[13px] text-fg-2">It was sent to <span class="font-semibold text-fg">tran.minh.work@gmail.com</span>, and you are signed in as <span class="font-semibold text-fg" x-text="mine"></span>.</p>
        <p class="mt-1 text-[13px] text-fg-2">Sign in with the right account, or ask <span x-text="by"></span> for an invite link.</p>
        <div class="mt-6 flex gap-2.5"><x-btn variant="primary" class="!h-10" href="{{ url('/mockup/login') }}">Sign in with another account</x-btn><x-btn class="!h-10" href="{{ url('/mockup/schedule') }}">Go to Schedule</x-btn></div>
    </div>

    {{-- Mockup only, not part of the design: the outcomes of the same link. --}}
    <div class="fixed bottom-5 left-5 z-[55] flex items-center gap-2 rounded-lg border border-dashed border-line-strong bg-raised/95 px-3 py-2 text-[12px] text-fg-3" aria-label="Mockup controls">
        <span class="font-semibold uppercase tracking-wide">Mockup</span>
        <label class="flex items-center gap-1.5">Link
            <select class="input h-7 w-52 py-0 text-[12px]" @change="s = $event.target.value; joining = false">
                @foreach ($states as $k => $label)<option value="{{ $k }}" @selected($k === $state)>{{ $label }}</option>@endforeach
            </select>
        </label>
    </div>
</div>
</x-guest>
