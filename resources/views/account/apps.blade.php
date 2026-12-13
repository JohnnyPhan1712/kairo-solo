{{-- Settings › Integrations, phần đầu (MCP, 2026-11-25; 2026-11-29 gộp mục Apps vào Integrations như Asana, phần sau là Calendars):
     ứng dụng đã được Cho phép (OAuth, Disconnect thu hồi chìa khóa ngay), Google (link iCal của lịch kế hoạch ở Settings › Schedule). Chỉ giữ chữ cảnh báo quyền riêng tư (Q7). --}}
<x-app-shell title="Apps" active="settings">
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    @php
        $mcpUrl = url('/mcp');
        $cliCmd = 'claude mcp add --transport http kairo '.$mcpUrl;
        $localJson = json_encode(['mcpServers' => ['kairo' => ['command' => 'npx', 'args' => ['-y', 'mcp-remote', $mcpUrl]]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    @endphp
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
            <p class="text-[13px] text-fg-3">No apps connected yet. Use the MCP endpoint below to connect an AI assistant.</p>
        @endforelse

        {{-- WS6: Thẻ hướng dẫn kết nối nhanh MCP luôn hiển thị kể cả khi đã có ứng dụng ủy quyền --}}
        <section aria-label="Connect via MCP" class="rounded-md border border-line bg-panel p-4"
                 x-data="{
                     url: @js($mcpUrl),
                     cli: @js($cliCmd),
                     json: @js($localJson),
                     copied: '',
                     async copy(key, text) {
                         try {
                             await navigator.clipboard.writeText(text);
                             this.copied = key;
                             this.$dispatch('app-toast', 'Copied to clipboard');
                             setTimeout(() => this.copied === key && (this.copied = ''), 1800);
                         } catch {
                             this.$dispatch('app-toast', { kind: 'error', text: 'Could not copy to clipboard' });
                         }
                     }
                 }">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-[14px] font-semibold">Connect an AI assistant (MCP)</h3>
                    <p class="mt-0.5 text-[12px] text-fg-3">Sign in with OAuth when prompted. Access matches your Kairo permissions.</p>
                </div>
            </div>

            <div class="mt-3 flex min-w-0 items-center gap-2 rounded-md border border-line bg-hover/60 px-2.5 py-1.5">
                <code class="min-w-0 flex-1 overflow-x-auto whitespace-nowrap text-[12px] text-fg">{{ $mcpUrl }}</code>
                <button type="button" class="btn btn-sm shrink-0" @click="copy('url', url)">
                    <span x-show="copied !== 'url'">Copy URL</span>
                    <span x-show="copied === 'url'" x-cloak class="text-ok">Copied</span>
                </button>
            </div>

            <div class="mt-3 grid gap-2.5 text-[12px]">
                <div class="flex flex-col gap-1">
                    <p class="font-semibold text-fg-2">Claude.ai</p>
                    <p class="text-fg-3">Open <span class="text-fg-2">Settings › Connectors › Add custom connector</span>, paste the URL above, then approve access.</p>
                </div>

                <div class="flex min-w-0 flex-col gap-1">
                    <p class="font-semibold text-fg-2">Claude Code CLI</p>
                    <div class="flex min-w-0 items-center gap-2 rounded-md border border-line bg-hover/60 px-2.5 py-1.5">
                        <code class="min-w-0 flex-1 overflow-x-auto whitespace-nowrap text-[12px] text-fg">{{ $cliCmd }}</code>
                        <button type="button" class="btn btn-sm shrink-0" @click="copy('cli', cli)">
                            <span x-show="copied !== 'cli'">Copy</span>
                            <span x-show="copied === 'cli'" x-cloak class="text-ok">Copied</span>
                        </button>
                    </div>
                </div>

                <details class="min-w-0 rounded-md border border-line px-2.5 py-2">
                    <summary class="cursor-pointer font-semibold text-fg-2 select-none">Local MCP clients (Claude Desktop, Cursor, VS Code)</summary>
                    <p class="mt-1.5 text-fg-3">Use the remote HTTP URL directly if your client supports Streamable HTTP OAuth, or bridge via <code class="text-fg-2">mcp-remote</code>:</p>
                    <div class="mt-1.5 flex min-w-0 items-start gap-2 rounded-md border border-line bg-hover/60 p-2">
                        <pre class="min-w-0 flex-1 overflow-x-auto text-[11px] leading-relaxed text-fg"><code>{{ $localJson }}</code></pre>
                        <button type="button" class="btn btn-sm shrink-0" @click="copy('json', json)">
                            <span x-show="copied !== 'json'">Copy</span>
                            <span x-show="copied === 'json'" x-cloak class="text-ok">Copied</span>
                        </button>
                    </div>
                </details>
            </div>
        </section>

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
