{{-- Settings › Apps (MCP, 2026-11-25): ứng dụng đã được Cho phép (OAuth), như "Apps" của Asana; Disconnect thu hồi chìa khóa ngay. --}}
<x-app-shell title="Apps" active="settings">
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <div class="flex max-w-[640px] flex-col gap-4 px-6 py-5">
        <div>
            <h2 class="text-[15px] font-semibold">Connected apps</h2>
            <p class="mt-0.5 text-[13px] text-fg-2">Apps like Claude that you allowed to use Kairo for you. They act with your permissions and cannot delete anything.</p>
        </div>
        @forelse ($apps as $app)
            <div class="flex items-center gap-4 rounded-md border border-line px-4 py-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[14px] font-medium">{{ $app['name'] }}</p>
                    <p class="mt-0.5 text-[12px] text-fg-3">Connected {{ $app['connected'] }} · Last used {{ $app['used']->diffForHumans() }}</p>
                </div>
                <form method="POST" action="{{ route('settings.apps.destroy', $app['id']) }}">
                    @csrf
                    @method('DELETE')
                    <x-btn type="submit">Disconnect</x-btn>
                </form>
            </div>
        @empty
            <p class="rounded-md border border-dashed border-line px-4 py-6 text-center text-[13px] text-fg-3">
                No apps connected. Add Kairo as a connector in Claude with the address {{ url('/mcp') }}.
            </p>
        @endforelse

        {{-- 2026-11-26, Meeting bước 4: Kairo đọc bản chép lời Google Meet của bạn --}}
        <div class="mt-4">
            <h2 class="text-[15px] font-semibold">Google Meet</h2>
            <p class="mt-0.5 text-[13px] text-fg-2">Kairo reads the transcripts of your Meet calls to write minutes and suggest tasks. It cannot see recordings or join calls.</p>
        </div>
        <div class="flex items-center gap-4 rounded-md border border-line px-4 py-3">
            <div class="min-w-0 flex-1">
                @if ($google)
                    <p class="truncate text-[14px] font-medium">{{ $google->email }}</p>
                    <p class="mt-0.5 text-[12px] {{ $google->needs_reconnect ? 'text-warn' : 'text-fg-3' }}">{{ $google->needs_reconnect ? 'Access ended. Connect again.' : 'Connected '.$google->created_at->tz(auth()->user()->timezone)->format('M j, Y') }}</p>
                @else
                    <p class="text-[13px] text-fg-3">Not connected</p>
                @endif
            </div>
            @if (! $google || $google->needs_reconnect)
                <x-btn variant="primary" href="{{ url('/google/connect') }}" target="_top">{{ $google ? 'Reconnect' : 'Connect' }}</x-btn>
            @endif
            @if ($google)
                <form method="POST" action="{{ route('google.disconnect') }}">
                    @csrf
                    @method('DELETE')
                    <x-btn type="submit">Disconnect</x-btn>
                </form>
            @endif
        </div>
    </div>
</x-app-shell>
