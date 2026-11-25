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
                    <p class="truncate text-[14px] font-medium">{{ $app->client?->name ?? 'Unknown app' }}</p>
                    <p class="mt-0.5 text-[12px] text-fg-3">
                        Connected {{ \Illuminate\Support\Carbon::parse($app->connected_at)->tz($tz)->format('M j, Y') }}
                        · Last used {{ \Illuminate\Support\Carbon::parse($app->used_at)->diffForHumans() }}
                    </p>
                </div>
                <form method="POST" action="{{ route('settings.apps.destroy', $app->client_id) }}">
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
    </div>
</x-app-shell>
