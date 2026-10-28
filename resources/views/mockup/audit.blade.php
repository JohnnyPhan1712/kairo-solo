@php
    use App\Support\MockData;
    // Admin audit log (UC35, FR35, BR36): audit_logs as GET /admin/audit-logs?user=&action=&from=&to=&page= returns them.
    // Metadata only: who (or System), action, type and id of the object, when, IP. No title, no old or new value, no link
    // into a task; an admin investigates, they do not read other people's work. Read only, nothing here edits a row.
    $rows = MockData::audit();
    $types = ['task' => 'Task', 'project' => 'Project', 'project_member' => 'Member', 'page' => 'Page', 'message' => 'Message', 'comment' => 'Comment',
        'attachment' => 'File', 'calendar_source' => 'Calendar source', 'time_block' => 'Time block', 'user' => 'Account'];
@endphp
<x-shell title="Admin: audit log" active="audit">
<div class="flex h-full flex-col" x-data="{ rows: @js($rows), who: '', what: '', from: '', to: '', page: 1, per: 10, state: 'loading', timer: null,
        load() {
            this.state = 'loading'; clearTimeout(this.timer);
            const mode = this.$store.mockup.load;
            if (mode !== 'slow') this.timer = setTimeout(() => this.state = mode === 'fail' ? 'error' : 'ready', 450);
        },
        get people() { return [...new Set(this.rows.map((r) => r.user).filter(Boolean))].sort() },
        get actions() { return [...new Set(this.rows.map((r) => r.action))].sort() },
        get filtered() {
            if (this.$store.mockup.load === 'empty') return [];
            return this.rows.filter((r) => (!this.who || (this.who === '__system' ? !r.user : r.user === this.who)) && (!this.what || r.action === this.what)
                && (!this.from || r.at.slice(0, 10) >= this.from) && (!this.to || r.at.slice(0, 10) <= this.to));
        },
        get pages() { return Math.max(1, Math.ceil(this.filtered.length / this.per)) },
        get shown() { return this.filtered.slice((this.page - 1) * this.per, this.page * this.per) },
        get filtering() { return !!(this.who || this.what || this.from || this.to) },
        clear() { this.who = this.what = this.from = this.to = '' } }"
     x-init="load(); $watch('who', () => page = 1); $watch('what', () => page = 1); $watch('from', () => page = 1); $watch('to', () => page = 1)"
     @mockup-reload.window="load()">

    <x-page-head title="Audit log" sub="Who did what, when and from where. Never what was in it." />

    <div class="min-h-0 flex-1 overflow-auto px-6 pb-24">
        {{-- UC35 1a: not an administrator --}}
        <div x-show="$store.mockup.admin === false" x-cloak role="alert" class="flex max-w-xl items-start gap-3 rounded-lg border border-line-strong bg-raised p-3.5">
            <x-icon name="circle-minus" :size="16" class="mt-0.5 shrink-0 text-fg-3" />
            <div class="text-[13px]"><p class="font-semibold">You can't open the audit log</p><p class="mt-0.5 text-fg-2">Only administrators can. Your own work is in the History of each task and in your projects' Activity.</p>
                <x-btn size="sm" href="{{ url('/mockup/my-tasks') }}" class="mt-2.5">Back to My tasks</x-btn></div>
        </div>

        <div x-show="$store.mockup.admin !== false">
            <p class="mb-4 flex max-w-2xl items-start gap-2 text-[12px] text-fg-3"><x-icon name="eye-off" :size="14" class="mt-px shrink-0" />Task titles, descriptions and values are not shown here. This log can be read but never edited or deleted.</p>

            <div class="flex flex-wrap items-end gap-2" role="group" aria-label="Filter the audit log">
                <label class="flex flex-col gap-1 text-[12px] text-fg-3">User
                    <select class="input w-44" x-model="who"><option value="">Everyone</option><option value="__system">System</option><template x-for="p in people" :key="p"><option :value="p" x-text="p"></option></template></select></label>
                <label class="flex flex-col gap-1 text-[12px] text-fg-3">Action
                    <select class="input w-56" x-model="what"><option value="">All actions</option><template x-for="a in actions" :key="a"><option :value="a" x-text="a"></option></template></select></label>
                <label class="flex flex-col gap-1 text-[12px] text-fg-3">From<input type="date" class="input w-40" x-model="from" :max="to || null"></label>
                <label class="flex flex-col gap-1 text-[12px] text-fg-3">To<input type="date" class="input w-40" x-model="to" :min="from || null"></label>
                <x-btn variant="quiet" x-show="filtering" x-cloak @click="clear()">Clear filters</x-btn>
            </div>

            <div x-show="state === 'loading'" class="mt-5 flex flex-col gap-4" aria-busy="true" aria-label="Loading the audit log">
                @foreach ([52, 38, 60, 44, 56, 40] as $w)
                    <div class="flex items-center gap-4"><div class="skeleton h-3 w-28"></div><div class="skeleton h-3 w-24"></div><div class="skeleton h-3" style="width: {{ $w }}%"></div></div>
                @endforeach
            </div>

            <div x-show="state === 'error'" x-cloak role="alert" class="mt-5 flex max-w-xl items-start gap-3 rounded-lg border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3.5">
                <x-icon name="triangle-alert" :size="16" class="mt-0.5 text-warn" />
                <div class="text-[13px]"><p class="font-semibold">The audit log could not be loaded</p><p class="mt-0.5 text-fg-2">Check your connection. No entries were lost.</p>
                    <x-btn size="sm" icon="refresh-cw" class="mt-2.5" @click="load()">Try again</x-btn></div>
            </div>

            <div x-show="state === 'ready'" x-cloak x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0" class="mt-4">
                <p x-show="!filtered.length && !filtering" class="py-12 text-center text-[13px] text-fg-3">Nothing has been logged yet. Changes people make show up here as they happen.</p>
                <p x-show="!filtered.length && filtering" class="py-12 text-center text-[13px] text-fg-3">No entries match these filters. <button type="button" class="text-accent-text hover:underline" @click="clear()">Clear filters</button></p>

                <table x-show="filtered.length" class="tbl">
                    <thead><tr><th class="w-44">When</th><th class="w-48">User</th><th class="w-60">Action</th><th>Object</th><th class="w-36">IP address</th></tr></thead>
                    <tbody>
                        <template x-for="r in shown" :key="r.id">
                            <tr>
                                <td class="num text-fg-2"><time :datetime="r.at" x-text="$store.tasks.fmtWhen(new Date(r.at))"></time></td>
                                <td>
                                    <span x-show="r.user" class="flex items-center gap-2"><x-avatar-js expr="r.user" :size="22" /><span x-text="r.user"></span></span>
                                    <span x-show="!r.user" class="flex items-center gap-2 text-fg-2"><span class="grid size-[22px] place-items-center rounded-full bg-hover text-fg-3"><x-icon name="cpu" :size="13" /></span>System</span>
                                </td>
                                <td><span class="badge" x-text="r.action"></span></td>
                                <td class="whitespace-nowrap text-fg-2"><span x-text="@js($types)[r.type]"></span> <span class="num text-fg-3" x-text="'#' + r.oid"></span></td>
                                <td class="num text-fg-2" x-text="r.ip || 'Not recorded'" :class="!r.ip && 'text-fg-3'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <div x-show="filtered.length" class="mt-4 flex items-center justify-between text-[12px] text-fg-3">
                    <span x-text="'Showing ' + ((page - 1) * per + 1) + ' to ' + Math.min(page * per, filtered.length) + ' of ' + filtered.length + ' entries'"></span>
                    <nav class="flex items-center gap-2" aria-label="Pages"><span class="num" x-text="'Page ' + page + ' of ' + pages"></span>
                        <x-btn size="sm" icon="chevron-left" x-bind:disabled="page === 1" @click="page--">Previous</x-btn>
                        <x-btn size="sm" x-bind:disabled="page === pages" @click="page++">Next</x-btn></nav>
                </div>
            </div>
        </div>
    </div>

    {{-- Mockup only, not part of the design: look at it as a normal user (403), make it slow, fail or empty. --}}
    <script>
        document.addEventListener('alpine:init', () => Alpine.store('mockup', { admin: true, load: 'ok' }));
    </script>
    <div class="fixed bottom-5 left-5 z-[55] flex items-center gap-2 rounded-lg border border-dashed border-line-strong bg-raised/95 px-3 py-2 text-[12px] text-fg-3" aria-label="Mockup controls">
        <span class="font-semibold uppercase tracking-wide">Mockup</span>
        <label class="flex items-center gap-1.5">Signed in as
            <select class="input h-7 w-28 py-0 text-[12px]" @change="$store.mockup.admin = $event.target.value === 'admin'">
                <option value="admin">Admin</option><option value="user">Normal user</option>
            </select>
        </label>
        <label class="flex items-center gap-1.5">Load
            <select class="input h-7 w-32 py-0 text-[12px]" @change="$store.mockup.load = $event.target.value; $dispatch('mockup-reload')">
                <option value="ok">Loads</option><option value="slow">Keeps loading</option><option value="fail">Fails</option><option value="empty">Empty</option>
            </select>
        </label>
    </div>
</div>
</x-shell>
