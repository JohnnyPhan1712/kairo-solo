{{-- Settings › Integrations, phần đầu (MCP, 2026-11-25; 2026-11-29 gộp mục Apps vào Integrations như Asana, phần sau là Calendars):
     ứng dụng đã được Cho phép (OAuth, Disconnect thu hồi chìa khóa ngay), Google (link iCal của lịch kế hoạch ở Settings › Schedule). Chỉ giữ chữ cảnh báo quyền riêng tư (Q7). --}}
<x-app-shell title="Apps" active="settings">
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <div class="flex max-w-[680px] flex-col gap-4 px-6 py-5">
        <h2 class="text-[15px] font-semibold">Authorized integrations</h2>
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
            <p class="text-[13px] text-fg-3">No apps connected yet. Add Kairo as a connector in Claude with {{ url('/mcp') }}</p>
        @endforelse

        {{-- 2026-11-26, Meeting bước 4: bản chép lời Meet; 2026-11-27: thêm lịch Google (đọc sự kiện, ghi Due) --}}
        @php
            $perms = [
                [\App\Services\GoogleService::MEET_SCOPE, 'Meet transcripts'],
                [\App\Services\GoogleService::CALENDAR_READ_SCOPE, 'Read calendar'],
                [\App\Services\GoogleService::CALENDAR_WRITE_SCOPE, 'Write calendar'],
            ];
            $missing = $google && collect($perms)->contains(fn ($p) => ! $google->allows($p[0]));
            // 2026-11-29: Drive chỉ xin khi bấm Google Drive lần đầu, nên không tính vào "Allow the rest"
            $perms[] = [\App\Services\GoogleService::DRIVE_SCOPE, 'Google Drive'];
        @endphp
        <h2 class="mt-4 text-[15px] font-semibold">Google</h2>
        <div class="flex items-center gap-4 rounded-md border border-line px-4 py-3">
            <div class="min-w-0 flex-1">
                @if ($google)
                    <p class="truncate text-[14px] font-medium">{{ $google->email }}</p>
                    <p class="mt-0.5 text-[12px] {{ $google->needs_reconnect ? 'text-warn' : 'text-fg-3' }}">{{ $google->needs_reconnect ? 'Access ended. Connect again.' : 'Connected '.$google->created_at->tz(auth()->user()->timezone)->format('M j, Y') }}</p>
                    <ul class="mt-2 space-y-0.5 text-[12px]">
                        @foreach ($perms as [$scope, $label])
                            <li class="{{ $google->allows($scope) ? 'text-fg-2' : 'text-fg-3' }}">{{ $google->allows($scope) ? '✓' : '–' }} {{ $label }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-[13px] text-fg-3">Not connected</p>
                @endif
            </div>
            @if (! $google || $google->needs_reconnect || $missing)
                <x-btn variant="primary" href="{{ url('/google/connect?back=apps') }}" target="_top">{{ ! $google ? 'Connect' : ($google->needs_reconnect ? 'Reconnect' : 'Allow the rest') }}</x-btn>
            @endif
            @if ($google)
                <form method="POST" action="{{ route('google.disconnect') }}" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    @method('DELETE')
                    {{-- Ngắt kết nối dọn cả sự kiện Kairo trên Google: hiện đang xử lý để người dùng không bấm lại --}}
                    <x-btn type="submit" x-bind:disabled="busy" x-bind:aria-busy="busy"><span x-text="busy ? 'Disconnecting…' : 'Disconnect'">Disconnect</span></x-btn>
                </form>
            @endif
        </div>
        {{-- 2026-11-27: ghi Due lên lịch chính (thay Calendar export .ics) --}}
        @if ($google && $google->allows(\App\Services\GoogleService::CALENDAR_WRITE_SCOPE) && ! $google->needs_reconnect)
            <form method="POST" action="{{ route('google.push') }}" class="flex items-center gap-4 rounded-md border border-line px-4 py-3" x-data="{ busy: false }" @submit="busy = true">
                @csrf
                <input type="hidden" name="on" value="{{ $google->push_calendar ? 0 : 1 }}">
                <div class="min-w-0 flex-1">
                    <p class="text-[14px] font-medium">Show my due dates in Google Calendar</p>
                    <p class="mt-0.5 text-[12px] text-fg-3">Task names show to anyone who can see your calendar's event details.</p>
                </div>
                <x-btn type="submit" :variant="$google->push_calendar ? null : 'primary'" x-bind:disabled="busy" x-bind:aria-busy="busy">
                    <span x-text="busy ? @js($google->push_calendar ? 'Removing…' : 'Turning on…') : @js($google->push_calendar ? 'Turn off' : 'Turn on')">{{ $google->push_calendar ? 'Turn off' : 'Turn on' }}</span>
                </x-btn>
            </form>
        @endif
    </div>
</x-app-shell>
