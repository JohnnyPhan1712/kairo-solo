{{-- MCP (2026-11-25): màn "Cho phép" của OAuth (Passport::authorizationView), thay màn mặc định của laravel/mcp; màu Kairo. --}}
@php($uri = request()->query('redirect_uri', $client->redirect_uris[0] ?? ''))
@php($redirect = is_string($uri) ? (parse_url($uri, PHP_URL_HOST) ?: 'unknown') : 'unknown')
<x-guest title="Allow access">
    <h1 class="text-center text-[16px] font-semibold">{{ $client->name }} wants to access your Kairo</h1>
    <p class="mt-1.5 text-center text-[13px] text-fg-3">Signed in as <span class="font-medium text-fg-2">{{ $user->email }}</span></p>

    <div class="mt-5 rounded-md border border-line bg-bg px-4 py-3 text-[13px]">
        <p class="font-medium">It will act as you, with your permissions, to:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-fg-2">
            <li>see your projects, tasks, pages, meetings, comments, Inbox and schedule</li>
            <li>create, edit and delete tasks and pages, comment, and mark notifications read</li>
            <li>create and update projects, post messages, and add members after you confirm</li>
            <li>plan tasks, add, move or remove time blocks, and set your Out of office days</li>
        </ul>
        <p class="mt-2 text-fg-3">Anything it deletes goes to your Trash for 30 days. You can disconnect it any time in Settings › Integrations.</p>
    </div>
    @if (in_array($redirect, ['claude.ai', 'claude.com'], true))
        <p class="mt-3 break-all text-center text-[12px] text-fg-3">After you choose, you go back to {{ $redirect }}</p>
    @else
        {{-- Tên ứng dụng do chính nó tự khai: ứng dụng chạy trên máy (Claude Code) thì nhắc chỉ cho phép khi mình vừa bấm kết nối --}}
        <p class="mt-3 rounded-md border border-line bg-bg px-3 py-2 text-[12px] text-fg-2">
            This is an app on your computer ({{ $redirect }}). Allow it only if you just started connecting Kairo from it.
        </p>
    @endif

    <div class="mt-5 flex gap-3">
        <form method="POST" action="{{ route('passport.authorizations.deny') }}" class="flex-1">
            @csrf
            @method('DELETE')
            <input type="hidden" name="state" value="">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <x-btn type="submit" class="!h-10 w-full text-[14px]">Deny</x-btn>
        </form>
        <form method="POST" action="{{ route('passport.authorizations.approve') }}" class="flex-1">
            @csrf
            <input type="hidden" name="state" value="">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <x-btn variant="primary" type="submit" class="!h-10 w-full text-[14px]">Allow</x-btn>
        </form>
    </div>
</x-guest>
