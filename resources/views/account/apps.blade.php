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

        {{-- 2026-11-26, Meeting bước 4: bản chép lời Meet; 2026-11-27: thêm lịch Google (đọc sự kiện, ghi Due + Planned có giờ) --}}
        @php
            $perms = [
                [\App\Services\GoogleService::MEET_SCOPE, 'Meet transcripts', 'minutes and suggested tasks after your calls'],
                [\App\Services\GoogleService::CALENDAR_READ_SCOPE, 'Read calendar', 'add your Google calendars in Integrations'],
                [\App\Services\GoogleService::CALENDAR_WRITE_SCOPE, 'Write calendar', 'show your Due and Planned times in Google Calendar'],
            ];
            $missing = $google && collect($perms)->contains(fn ($p) => ! $google->allows($p[0]));
        @endphp
        <div class="mt-4">
            <h2 class="text-[15px] font-semibold">Google</h2>
            <p class="mt-0.5 text-[13px] text-fg-2">Kairo reads your Meet transcripts and calendars, and writes your Due and Planned times to your Google Calendar. It cannot see recordings or join calls, and it only changes the calendar events it created.</p>
        </div>
        <div class="flex items-center gap-4 rounded-md border border-line px-4 py-3">
            <div class="min-w-0 flex-1">
                @if ($google)
                    <p class="truncate text-[14px] font-medium">{{ $google->email }}</p>
                    <p class="mt-0.5 text-[12px] {{ $google->needs_reconnect ? 'text-warn' : 'text-fg-3' }}">{{ $google->needs_reconnect ? 'Access ended. Connect again.' : 'Connected '.$google->created_at->tz(auth()->user()->timezone)->format('M j, Y') }}</p>
                    <ul class="mt-2 space-y-0.5 text-[12px]">
                        @foreach ($perms as [$scope, $label, $what])
                            <li class="{{ $google->allows($scope) ? 'text-fg-2' : 'text-fg-3' }}">{{ $google->allows($scope) ? '✓' : '–' }} {{ $label }}<span class="text-fg-3">: {{ $what }}</span></li>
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
                <form method="POST" action="{{ route('google.disconnect') }}">
                    @csrf
                    @method('DELETE')
                    <x-btn type="submit">Disconnect</x-btn>
                </form>
            @endif
        </div>
        {{-- 2026-11-27: ghi Due + Planned có giờ lên lịch chính (thay Calendar export .ics) --}}
        @if ($google && $google->allows(\App\Services\GoogleService::CALENDAR_WRITE_SCOPE) && ! $google->needs_reconnect)
            <form method="POST" action="{{ route('google.push') }}" class="flex items-center gap-4 rounded-md border border-line px-4 py-3">
                @csrf
                <input type="hidden" name="on" value="{{ $google->push_calendar ? 0 : 1 }}">
                <div class="min-w-0 flex-1">
                    <p class="text-[14px] font-medium">Show my schedule in Google Calendar</p>
                    <p class="mt-0.5 text-[12px] text-fg-3">{{ $google->push_calendar
                        ? 'On. Your Due dates and Planned times are on your main Google calendar; Planned times show you as busy. Changes reach Google in about a minute.'
                        : 'Adds your Due dates and Planned times to your main Google calendar, so others see when you are busy. Turning it off removes them.' }}
                        Task names show to anyone who can see your calendar's event details. Subscribed to Kairo's old calendar link (.ics)? Remove it from Google Calendar, it no longer works.</p>
                </div>
                <x-btn type="submit" :variant="$google->push_calendar ? null : 'primary'">{{ $google->push_calendar ? 'Turn off' : 'Turn on' }}</x-btn>
            </form>
        @endif
    </div>
</x-app-shell>
