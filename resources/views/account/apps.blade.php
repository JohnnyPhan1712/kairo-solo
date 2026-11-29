{{-- Settings › Apps (MCP, 2026-11-25): ứng dụng đã được Cho phép (OAuth), như "Apps" của Asana; Disconnect thu hồi chìa khóa ngay. --}}
<x-app-shell title="Apps" active="settings">
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <div class="flex max-w-[640px] flex-col gap-4 px-6 py-5">
        <div>
            <h2 class="text-[15px] font-semibold">Connected apps</h2>
            <p class="mt-0.5 text-[13px] text-fg-2">Apps like Claude that you allowed to use Kairo for you. They act with your permissions; anything they delete goes to your Trash for 30 days.</p>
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

        {{-- 2026-11-29, BR34: link iCal của lịch kế hoạch (khối giờ, việc định làm trong ngày); Reset thu hồi link cũ ngay --}}
        @php
            $planToken = auth()->user()->calendar_token;
            $planUrl = $planToken ? route('plan-feed', ['user' => auth()->id(), 'token' => $planToken]) : null;
        @endphp
        <div class="mt-4">
            <h2 class="text-[15px] font-semibold">Subscribe to your plan in a calendar app</h2>
            <p class="mt-0.5 text-[13px] text-fg-2">A private link to your time blocks and the tasks you planned for a day, from 30 days ago to 90 days ahead. Add it in Google Calendar (Other calendars › From URL), Apple Calendar or Outlook. Due dates are not in it.</p>
        </div>
        <div class="flex flex-col gap-3 rounded-md border border-line px-4 py-3">
            @if ($planToken)
                <div class="flex items-center gap-2" x-data>
                    <label class="sr-only" for="plan-link">Calendar link</label>
                    <input id="plan-link" type="text" readonly value="{{ $planUrl }}" x-ref="link" class="input h-8 min-w-0 flex-1 text-[12px]" @focus="$el.select()">
                    <x-btn type="button" @click="navigator.clipboard?.writeText($refs.link.value).then(() => $dispatch('app-toast', 'Link copied'), () => $dispatch('app-toast', 'Could not copy the link'))"><x-icon name="copy" :size="14" />Copy</x-btn>
                </div>
            @endif
            <div class="flex items-center gap-4">
                <p class="min-w-0 flex-1 text-[12px] text-fg-3">Anyone with the link can see the names of these tasks, so keep it to yourself. Google Calendar refreshes it every 8 to 24 hours, so changes show up late there.</p>
                <form method="POST" action="{{ route('plan-feed.regenerate') }}" @if ($planToken) x-data @submit="confirm('Reset the link? The old one stops working right away, and calendar apps that use it must subscribe to the new one.') || $event.preventDefault()" @endif>
                    @csrf
                    <x-btn type="submit" :variant="$planToken ? null : 'primary'">{{ $planToken ? 'Reset link' : 'Create link' }}</x-btn>
                </form>
            </div>
        </div>

        {{-- 2026-11-26, Meeting bước 4: bản chép lời Meet; 2026-11-27: thêm lịch Google (đọc sự kiện, ghi Due) --}}
        @php
            $perms = [
                [\App\Services\GoogleService::MEET_SCOPE, 'Meet transcripts', 'minutes and suggested tasks after your calls'],
                [\App\Services\GoogleService::CALENDAR_READ_SCOPE, 'Read calendar', 'add your Google calendars in Integrations'],
                [\App\Services\GoogleService::CALENDAR_WRITE_SCOPE, 'Write calendar', 'show your due dates in Google Calendar'],
            ];
            $missing = $google && collect($perms)->contains(fn ($p) => ! $google->allows($p[0]));
            // 2026-11-29: Drive chỉ xin khi bấm Google Drive lần đầu, nên không tính vào "Allow the rest"
            $perms[] = [\App\Services\GoogleService::DRIVE_SCOPE, 'Google Drive', 'attach files you pick (asked the first time you use it)'];
        @endphp
        <div class="mt-4">
            <h2 class="text-[15px] font-semibold">Google</h2>
            <p class="mt-0.5 text-[13px] text-fg-2">Kairo reads your Meet transcripts and calendars, and writes your due dates to your Google Calendar. With Google Drive it only sees the files you pick to attach. It cannot see recordings or join calls, and it only changes the calendar events it created.</p>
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
                    <p class="mt-0.5 text-[12px] text-fg-3">{{ $google->push_calendar
                        ? 'On. Your open tasks with a due date are on your main Google calendar (no time: all day; with a time: ending at that time). Changes reach Google in about a minute.'
                        : 'Adds your open tasks with a due date to your main Google calendar. They do not mark you as busy. Turning it off removes them.' }}
                        Task names show to anyone who can see your calendar's event details.</p>
                </div>
                <x-btn type="submit" :variant="$google->push_calendar ? null : 'primary'" x-bind:disabled="busy" x-bind:aria-busy="busy">
                    <span x-text="busy ? @js($google->push_calendar ? 'Removing…' : 'Turning on…') : @js($google->push_calendar ? 'Turn off' : 'Turn on')">{{ $google->push_calendar ? 'Turn off' : 'Turn on' }}</span>
                </x-btn>
            </form>
        @endif
    </div>
</x-app-shell>
