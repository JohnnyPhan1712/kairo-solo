@php
    // UC03.04, FR21, BR03.02. Chép từ mockup/invite; trạng thái do MembershipService::check quyết định.
    $by = $invitation?->inviter?->name ?? 'the project owner';
    $roleName = ucfirst($invitation->role ?? 'viewer');
    $refusal = [
        'missing' => ['This invitation link does not work', 'It was withdrawn, replaced by a new link, or never existed.', 'Ask the person who sent it for a new invitation or invite link.'],
        'expired' => ['The invitation has expired', 'Invitations by email are good for 7 days.', "Ask $by to invite you again."],
        'used' => ['This invitation was already used', 'An invitation by email works once, and it has been used.', "If it was not you, ask $by for an invite link."],
        'archived' => ['You cannot join this project', 'The project was archived or deleted, so no one can join it now.', "Ask $by whether it will be restored."],
    ][$state] ?? null;
    $btn = 'btn !h-10';
@endphp
<x-guest title="Project invitation">
    @if (in_array($state, ['ok', 'guest']))
        <p class="text-[12px] font-bold uppercase tracking-wider text-fg-3">Project invitation</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight">{{ $by }} invited you to join</h1>

        <div class="mt-6 flex max-w-[400px] items-center gap-3 rounded-lg border border-line bg-panel p-4" data-route="{{ $project->route_color }}">
            <span class="dot-route size-3"></span>
            <div class="min-w-0">
                <p class="font-semibold">{{ $project->name }}</p>
                <p class="mt-0.5 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="users" :size="13" />{{ $members }} {{ $members === 1 ? 'member' : 'members' }} · you join as <span class="font-semibold text-fg-2">{{ $roleName }}</span></p>
            </div>
        </div>
        <p class="mt-3 max-w-[400px] text-[13px] text-fg-3">
            {{ ['Editor' => 'Editors can create and change tasks, pages and files.', 'Commenter' => 'Commenters can read everything, comment and reply to messages, but cannot change anything else.', 'Viewer' => 'Viewers can read everything but cannot change anything.'][$roleName] }}
            Everyone in the project sees your name and your tasks in it.
        </p>

        @if ($state === 'ok')
            <form method="POST" action="{{ url('/invitations/' . $invitation->token) }}" class="mt-6 max-w-[400px]" x-data="{ joining: false }" @submit="joining = true">
                @csrf
                <div class="flex items-center gap-2.5 rounded-md bg-raised px-3 py-2 text-[13px]">
                    <x-avatar :name="auth()->user()->name" :size="24" /><p class="min-w-0 text-fg-2">Joining as <span class="font-semibold text-fg">{{ auth()->user()->name }}</span> <span class="text-fg-3">({{ auth()->user()->email }})</span></p>
                </div>
                <button type="submit" class="btn btn-primary !h-10 mt-4 w-full text-[14px]" :disabled="joining"><span x-text="joining ? 'Joining…' : 'Join project'">Join project</span></button>
                <p class="mt-3 text-[13px] text-fg-3">Not you? <a href="{{ route('login') }}" class="text-accent-text hover:underline underline-offset-2" onclick="event.preventDefault(); document.getElementById('switch-account').submit()">Sign in with another account</a></p>
            </form>
            <form id="switch-account" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>
        @else
            {{-- UC03.04 1a: chưa đăng nhập; xong thì quay lại trang này --}}
            <div class="mt-6 max-w-[400px]">
                <div class="flex gap-2.5">
                    <a class="{{ $btn }} btn-primary flex-1" href="{{ route('login', array_filter(['email' => $invitation->email])) }}">Sign in to join</a>
                    @if (config('app.registration'))<a class="{{ $btn }} flex-1" href="{{ route('register', array_filter(['email' => $invitation->email])) }}">Create an account</a>@endif
                </div>
                <p class="mt-3 flex items-start gap-2 text-[13px] text-fg-3"><x-icon name="info" :size="14" class="mt-0.5 shrink-0" />You come back to this page afterwards to join.@if (config('app.registration')) A new account gets a short tour once you are in.@else No account yet? Ask an administrator to create one.@endif</p>
            </div>
        @endif
    @elseif ($state === 'wrong')
        {{-- UC03.04 2c: lời mời theo email chỉ cho đúng địa chỉ đó --}}
        <div role="alert" class="max-w-[420px]">
            <span class="grid size-10 place-items-center rounded-lg bg-raised text-fg-3"><x-icon name="circle-minus" :size="20" /></span>
            <h1 class="mt-4 text-2xl font-semibold tracking-tight">This invitation is for another email</h1>
            <p class="mt-2 text-[13px] text-fg-2">It was sent to <span class="font-semibold text-fg">{{ $invitation->email }}</span>, and you are signed in as <span class="font-semibold text-fg">{{ auth()->user()->email }}</span>.</p>
            <p class="mt-1 text-[13px] text-fg-2">Sign in with the right account, or ask {{ $by }} for an invite link.</p>
            <div class="mt-6 flex gap-2.5">
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="{{ $btn }} btn-primary">Sign in with another account</button></form>
                <a class="{{ $btn }}" href="{{ route('my-tasks') }}">Go to My tasks</a>
            </div>
        </div>
    @else
        {{-- UC03.04 2b, 2d: chuyện gì đã xảy ra, rồi ai sửa được --}}
        <div role="alert" class="max-w-[420px]">
            <span class="grid size-10 place-items-center rounded-lg bg-raised text-fg-3"><x-icon name="circle-minus" :size="20" /></span>
            <h1 class="mt-4 text-2xl font-semibold tracking-tight">{{ $refusal[0] }}</h1>
            <p class="mt-2 text-[13px] text-fg-2">{{ $refusal[1] }}</p>
            <p class="mt-1 text-[13px] text-fg-2">{{ $refusal[2] }}</p>
            <a class="{{ $btn }} btn-primary mt-6" href="{{ route('my-tasks') }}">Go to My tasks</a>
        </div>
    @endif
</x-guest>
