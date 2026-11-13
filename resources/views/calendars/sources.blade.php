{{-- Settings → Calendar sources (UC28, UC29). Chép từ mockup/sources; logic calendarSources ở modules/calendars.js.
     Chỉ hiện tên máy chủ của link, không bao giờ hiện link (NFR05). --}}
<x-app-shell title="Calendar sources" active="settings">
    <x-settings-tabs active="sources" />
    {{-- ?add=1 (menu + Create > Calendar link): focus ô dán link --}}
    <div x-data="calendarSources(@js($rows))" x-init="new URLSearchParams(location.search).has('add') && $nextTick(() => document.getElementById('src-url').focus())">
        <x-page-head title="Calendar sources" sub="Paste an .ics link from your school or another calendar. Events show up as read-only busy time in your planner.">
            <x-slot:actions><x-btn icon="refresh-cw" x-bind:disabled="!rows.length || busy.length" @click="sync(rows.map((r) => r.id))">Sync all</x-btn></x-slot:actions>
        </x-page-head>

        <div class="px-6 pb-8 max-w-[1040px]">
            <section class="rounded-lg border border-line bg-panel p-4 mb-7" aria-label="Add a calendar source">
                <h2 class="text-[15px] font-semibold mb-3">Add a source</h2>
                <form @submit.prevent="add()" class="grid grid-cols-[1fr_1.6fr_auto_auto] gap-3 items-start">
                    <div class="flex flex-col gap-1.5">
                        <label for="src-name" class="text-[13px] font-semibold text-fg-2">Name</label>
                        <input id="src-name" class="input" placeholder="University Timetable" x-model="form.name" required maxlength="255" :aria-invalid="!!errors.name">
                        <p x-show="errors.name" x-cloak class="text-[12px] text-danger" x-text="errors.name?.[0]"></p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="src-url" class="text-[13px] font-semibold text-fg-2">Link (.ics)</label>
                        <input id="src-url" class="input" type="url" placeholder="https://courses.example.edu/calendar/export.ics" x-model="form.url" required :aria-invalid="!!errors.url" aria-describedby="src-url-help">
                        <p id="src-url-help" class="text-[12px]" :class="errors.url ? 'text-danger' : 'text-fg-3'"
                           x-text="errors.url?.[0] || 'http or https only. The link may contain a secret, so we store it encrypted and only ever show the host.'"></p>
                    </div>
                    <fieldset>
                        <legend class="text-[13px] font-semibold text-fg-2 mb-1.5">Color</legend>
                        <div class="flex gap-1.5 h-8 items-center" role="radiogroup">
                            @foreach ([1, 2, 3, 4, 5, 6] as $r)
                                <label class="cursor-pointer" data-route="{{ $r }}"><input type="radio" name="color" class="peer sr-only" value="{{ $r }}" x-model.number="form.color" aria-label="Ink {{ $r }}"><span class="block size-6 rounded-md bg-[var(--ink)] peer-checked:ring-2 peer-checked:ring-fg peer-checked:ring-offset-2 peer-checked:ring-offset-panel peer-focus-visible:outline-2 peer-focus-visible:outline-accent"></span></label>
                            @endforeach
                        </div>
                    </fieldset>
                    <x-btn variant="primary" icon="plus" type="submit" class="mt-[26px]" x-bind:disabled="adding"><span x-text="adding ? 'Checking the link…' : 'Add source'">Add source</span></x-btn>
                    <label class="col-span-4 flex items-center gap-2.5 text-[13px] text-fg-2">
                        <input type="checkbox" role="switch" class="size-4 accent-[var(--accent)]" x-model="form.send_to_inbox">Send new events to my Inbox
                    </label>
                </form>
            </section>

            <p x-show="!rows.length" class="py-8 text-center text-[13px] text-fg-3">No calendars yet. Add the .ics link of your timetable above, for example the one Moodle gives you.</p>
            <table x-show="rows.length" class="tbl">
                <thead><tr><th>Source</th><th>Status</th><th>Last sync</th><th>Events</th><th class="w-60"><span class="sr-only">Actions</span></th></tr></thead>
                <template x-for="s in rows" :key="s.id">
                    <tbody>
                        <tr :data-route="s.color">
                            <td>
                                <div x-show="edit?.id !== s.id" class="flex items-center gap-2.5"><span class="dot-route"></span><div><p class="font-semibold" x-text="s.name"></p><p class="text-[12px] text-fg-3" x-text="s.host"></p></div></div>
                                {{-- UC28 1a: tên, màu, "Gửi vào Inbox" --}}
                                <form x-show="edit?.id === s.id" x-cloak class="flex flex-col gap-2" @submit.prevent="save()" @keydown.escape.stop="edit = null">
                                    <input class="input" :value="edit?.name" @input="edit.name = $event.target.value" required maxlength="255" aria-label="Name">
                                    <div class="flex gap-1.5 items-center" role="radiogroup" aria-label="Color">
                                        @foreach ([1, 2, 3, 4, 5, 6] as $r)
                                            <label class="cursor-pointer" data-route="{{ $r }}"><input type="radio" class="peer sr-only" value="{{ $r }}" :checked="edit?.color === {{ $r }}" @change="edit.color = {{ $r }}" aria-label="Ink {{ $r }}"><span class="block size-5 rounded-md bg-[var(--ink)] peer-checked:ring-2 peer-checked:ring-fg peer-checked:ring-offset-2 peer-checked:ring-offset-panel"></span></label>
                                        @endforeach
                                    </div>
                                    <label class="flex items-center gap-2 text-[13px] text-fg-2"><input type="checkbox" role="switch" class="size-4 accent-[var(--accent)]" :checked="edit?.send_to_inbox" @change="edit.send_to_inbox = $event.target.checked">Send new events to my Inbox</label>
                                    {{-- Đợt 15: bỏ qua sự kiện theo cụm chữ trong tiêu đề, mỗi dòng một cụm --}}
                                    <label class="flex flex-col gap-1 text-[13px] text-fg-2">Skip events containing
                                        <textarea class="input min-h-16 py-1.5" rows="2" maxlength="1000" :value="edit?.skip_words" @input="edit.skip_words = $event.target.value" placeholder="One phrase per line, e.g. is due" aria-describedby="skip-help"></textarea>
                                        <span id="skip-help" class="text-[12px] text-fg-3">Events whose title contains a phrase are left out, with their Inbox items. Not case sensitive.</span>
                                    </label>
                                    <div class="flex gap-2"><x-btn variant="primary" size="sm" type="submit">Save</x-btn><x-btn size="sm" @click="edit = null">Cancel</x-btn></div>
                                </form>
                            </td>
                            <td>
                                <span x-show="s.error" class="badge badge-warn"><x-icon name="triangle-alert" :size="12" />Sync failed</span>
                                <span x-show="!s.error" class="badge badge-ok"><x-icon name="circle-check" :size="12" />Up to date</span>
                            </td>
                            <td class="text-fg-2 num" x-text="ago(s.synced_at)"></td>
                            <td class="num text-fg-2" x-text="s.count"></td>
                            <td class="text-right whitespace-nowrap">
                                <x-btn size="sm" icon="refresh-cw" x-bind:disabled="busy.includes(s.id)" @click="sync([s.id])"><span x-text="busy.includes(s.id) ? 'Syncing…' : 'Sync now'">Sync now</span></x-btn>
                                <x-btn size="sm" variant="quiet" icon="pencil" @click="edit = { id: s.id, name: s.name, color: s.color, send_to_inbox: s.send_to_inbox, skip_words: s.skip_words }">Edit</x-btn>
                                <x-btn size="sm" variant="quiet" icon="trash-2" x-bind:aria-label="'Delete ' + s.name" @click="remove(s)"></x-btn>
                            </td>
                        </tr>
                        <tr x-show="s.error">
                            <td colspan="5" class="!bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))]">
                                <p class="flex items-start gap-2 text-[13px] text-fg-2"><x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" /><span x-text="s.error"></span></p>
                            </td>
                        </tr>
                    </tbody>
                </template>
            </table>
            <p class="mt-4 flex items-start gap-2 text-[12px] text-fg-3"><x-icon name="info" :size="14" class="mt-px" />Sources refresh on their own about every 15 minutes. Events from 7 days back to 90 days ahead are kept. Deleting a source removes its events but never the tasks you already created from them.</p>
        </div>
    </div>
</x-app-shell>
