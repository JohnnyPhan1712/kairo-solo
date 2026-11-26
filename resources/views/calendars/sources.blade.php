{{-- Settings → Integrations → Calendars (UC28, UC29). Logic calendarSources ở modules/calendars.js.
     Chỉ hiện tên máy chủ của link, không bao giờ hiện link (NFR05). Đợt 26: danh sách hàng, form thêm/sửa tại chỗ. --}}
@php
    // Ô chọn màu, dùng cho form thêm (model form) và form sửa (model edit)
    // Rà soát N1, N2: loại nguồn và tần suất đồng bộ, dùng cho form thêm (đổi loại thì tần suất về mặc định) và form sửa
    $kindAndSync = fn ($model, $onKind = '') => '<div class="flex flex-wrap gap-3">'
        .'<label class="flex flex-col gap-1.5 text-[13px] font-semibold text-fg-2">Type<select class="input h-9 w-44 font-normal" :value="'.$model.'?.kind" @change="'.$model.'.kind = $event.target.value'.$onKind.'"><option value="event">Event</option><option value="task">Task</option></select></label>'
        .'<label class="flex flex-col gap-1.5 text-[13px] font-semibold text-fg-2">Sync every<select class="input h-9 w-44 font-normal" :value="'.$model.'?.sync_minutes" @change="'.$model.'.sync_minutes = +$event.target.value"><option value="5">5 minutes</option><option value="15">15 minutes</option><option value="30">30 minutes</option><option value="60">1 hour</option></select></label>'
        .'</div><p class="-mt-1.5 text-[12px] text-fg-3" x-text="'.$model.'?.kind === `task` ? `Every new event becomes a task in My tasks, planned at its time.` : `Events are busy time only. They do not become tasks.`"></p>';
    $colors = fn ($model, $size) => collect([1, 2, 3, 4, 5, 6])->map(fn ($r) => '<label class="cursor-pointer" data-route="'.$r.'"><input type="radio" class="peer sr-only" value="'.$r.'" :checked="'.$model.'?.color === '.$r.'" @change="'.$model.'.color = '.$r.'" aria-label="Ink '.$r.'"><span class="block size-'.$size.' rounded-md bg-[var(--ink)] peer-checked:ring-2 peer-checked:ring-fg peer-checked:ring-offset-2 peer-checked:ring-offset-panel peer-focus-visible:outline-2 peer-focus-visible:outline-accent"></span></label>')->implode('');
@endphp
<x-app-shell title="Calendar sources" active="settings">
    <x-settings-tabs active="sources" />
    {{-- ?add=1 (nút + ở ngăn Calendars, menu + Create > Calendar link): form thêm mở sẵn, focus ô dán link --}}
    <div x-data="calendarSources(@js($rows), @js(request()->has('add')))" x-init="showAdd && $nextTick(() => document.getElementById('src-url')?.focus())" class="px-6 py-5 max-w-[1040px]">
        <div class="flex items-center gap-3 mb-2">
            <h2 class="text-[15px] font-semibold">Calendars</h2>
            <x-btn size="sm" icon="refresh-cw" class="ml-auto" x-bind:disabled="!rows.length || busy.length" @click="sync(rows.map((r) => r.id))">Sync all</x-btn>
        </div>

        <ul>
            <template x-for="s in rows" :key="s.id">
                <li class="border-b border-line py-2.5" :data-route="s.color">
                    <div class="flex items-center gap-3">
                        <span class="dot-route shrink-0"></span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold truncate" x-text="s.name"></p>
                            <p class="text-[12px] text-fg-3 truncate" x-text="s.host + ' · ' + (s.kind === 'task' ? 'Task' : 'Event') + ' · Synced ' + ago(s.synced_at)"></p>
                        </div>
                        <span x-show="s.error" x-cloak class="badge badge-warn"><x-icon name="triangle-alert" :size="12" />Sync failed</span>
                        <x-popover align="right" panel-class="w-56 p-1">
                            <x-slot:trigger>
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" x-bind:aria-label="'Options for ' + s.name"><x-icon name="ellipsis" :size="16" /></button>
                            </x-slot:trigger>
                            <ul role="menu">
                                <li><button type="button" role="menuitem" class="nav-item w-full" :disabled="busy.includes(s.id)" @click="close(); sync([s.id])"><x-icon name="refresh-cw" :size="16" />Sync now</button></li>
                                <li x-show="s.switchable"><button type="button" role="menuitem" class="nav-item w-full" :disabled="busy.includes(s.id)" @click="close(); switchToGoogle(s)"><x-icon name="arrow-right" :size="16" />Sync through Google</button></li>
                                <li><button type="button" role="menuitem" class="nav-item w-full" @click="close(); edit = { id: s.id, name: s.name, color: s.color, kind: s.kind, sync_minutes: s.sync_minutes, only_words: s.only_words, skip_words: s.skip_words }"><x-icon name="pencil" :size="16" />Edit</button></li>
                                <li><button type="button" role="menuitem" class="nav-item w-full" @click="close(); remove(s)"><x-icon name="trash-2" :size="16" />Delete</button></li>
                            </ul>
                        </x-popover>
                    </div>
                    <p x-show="s.error" x-cloak class="mt-2 flex items-start gap-2 text-[13px] text-fg-2"><x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" /><span x-text="s.error"></span></p>

                    {{-- UC28 1a: sửa tại chỗ dưới hàng --}}
                    <form x-show="edit?.id === s.id" x-cloak class="mt-3 flex flex-col gap-3 max-w-[520px]" @submit.prevent="save()" @keydown.escape.stop="edit = null">
                        <label class="flex flex-col gap-1.5 text-[13px] font-semibold text-fg-2">Name
                            <input class="input font-normal" :value="edit?.name" @input="edit.name = $event.target.value" required maxlength="255">
                        </label>
                        <div class="flex gap-1.5 items-center" role="radiogroup" aria-label="Color">{!! $colors('edit', 5) !!}</div>
                        {!! $kindAndSync('edit') !!}
                        <label class="flex flex-col gap-1.5 text-[13px] font-semibold text-fg-2">Only events containing
                            <textarea class="input min-h-16 py-1.5 font-normal" rows="2" maxlength="1000" :value="edit?.only_words" @input="edit.only_words = $event.target.value" placeholder="One phrase per line"></textarea>
                        </label>
                        <label class="flex flex-col gap-1.5 text-[13px] font-semibold text-fg-2">Skip events containing
                            <textarea class="input min-h-16 py-1.5 font-normal" rows="2" maxlength="1000" :value="edit?.skip_words" @input="edit.skip_words = $event.target.value" placeholder="One phrase per line"></textarea>
                        </label>
                        <div class="flex gap-2"><x-btn variant="primary" size="sm" type="submit">Save</x-btn><x-btn size="sm" @click="edit = null">Cancel</x-btn></div>
                    </form>
                </li>
            </template>
        </ul>

        <x-btn size="sm" icon="plus" class="mt-3" x-show="!showAdd" @click="showAdd = true; $nextTick(() => document.getElementById('src-url')?.focus())">Add calendar</x-btn>

        {{-- UC28: thêm tại chỗ, không popup --}}
        <form x-show="showAdd" x-cloak @submit.prevent="add()" @keydown.escape.stop="rows.length && (showAdd = false)" class="mt-3 flex flex-col gap-3 max-w-[520px]" aria-label="Add a calendar">
            {{-- 2026-11-27: lịch Google chọn từ danh sách (đọc qua Calendar API), lịch khác dán link .ics --}}
            <label class="flex flex-col gap-1.5 text-[13px] font-semibold text-fg-2">From
                <select class="input h-9 w-56 font-normal" x-model="mode" @change="mode === 'google' && loadGoogle()">
                    <option value="link">A link (.ics)</option>
                    <option value="google">My Google calendars</option>
                </select>
            </label>
            <div class="flex flex-col gap-1.5" x-show="mode === 'link'">
                <label for="src-url" class="text-[13px] font-semibold text-fg-2">Link (.ics)</label>
                <input id="src-url" class="input" type="url" placeholder="https://courses.example.edu/calendar/export.ics" x-model="form.url" :required="mode === 'link'" :aria-invalid="!!errors.url">
                <p x-show="errors.url" x-cloak class="text-[12px] text-danger" x-text="errors.url?.[0]"></p>
            </div>
            <div class="flex flex-col gap-1.5" x-show="mode === 'google'" x-cloak>
                <label for="src-google" class="text-[13px] font-semibold text-fg-2">Google calendar</label>
                <p x-show="google === null" class="text-[13px] text-fg-3">Loading your calendars…</p>
                <select id="src-google" x-show="google?.length" class="input h-9 font-normal" x-model="form.google_calendar_id" :required="mode === 'google'"
                        @change="form.name ||= google.find((c) => c.id === form.google_calendar_id)?.name || ''" :aria-invalid="!!errors.google_calendar_id">
                    <option value="">Choose a calendar</option>
                    <template x-for="c in google || []" :key="c.id">
                        <option :value="c.id" :disabled="c.added" x-text="c.name + (c.primary ? ' (main)' : '') + (c.added ? ' · added' : '')"></option>
                    </template>
                </select>
                <p x-show="errors.google_calendar_id" x-cloak class="text-[12px] text-danger" x-text="errors.google_calendar_id?.[0]"></p>
                <p x-show="googleError" x-cloak class="text-[13px] text-fg-2"><span x-text="googleError"></span>
                    <a href="{{ url('/google/connect?back=calendars') }}" target="_top" class="text-accent-text underline">Connect Google</a></p>
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="src-name" class="text-[13px] font-semibold text-fg-2">Name</label>
                <input id="src-name" class="input" placeholder="University Timetable" x-model="form.name" required maxlength="255" :aria-invalid="!!errors.name">
                <p x-show="errors.name" x-cloak class="text-[12px] text-danger" x-text="errors.name?.[0]"></p>
            </div>
            <fieldset>
                <legend class="text-[13px] font-semibold text-fg-2 mb-1.5">Color</legend>
                <div class="flex gap-1.5 items-center" role="radiogroup">{!! $colors('form', 6) !!}</div>
            </fieldset>
            {!! $kindAndSync('form', "; form.sync_minutes = form.kind === 'task' ? 5 : 30") !!}
            <label class="flex flex-col gap-1.5 text-[13px] font-semibold text-fg-2">Only events containing
                <textarea class="input min-h-16 py-1.5 font-normal" rows="2" maxlength="1000" x-model="form.only_words" placeholder="One phrase per line"></textarea>
            </label>
            <label class="flex flex-col gap-1.5 text-[13px] font-semibold text-fg-2">Skip events containing
                <textarea class="input min-h-16 py-1.5 font-normal" rows="2" maxlength="1000" x-model="form.skip_words" placeholder="One phrase per line"></textarea>
            </label>
            <div class="flex gap-2">
                <x-btn variant="primary" icon="plus" type="submit" size="sm" x-bind:disabled="adding"><span x-text="adding ? (mode === 'google' ? 'Reading the calendar…' : 'Checking the link…') : 'Add calendar'">Add calendar</span></x-btn>
                <x-btn size="sm" x-show="rows.length" @click="showAdd = false">Cancel</x-btn>
            </div>
        </form>
    </div>
</x-app-shell>
