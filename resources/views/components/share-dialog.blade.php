@props(['name'])
{{-- Share box of a project (UC17, FR19, BR13, BR17). The owner invites by email (one or several, each with its own check),
     turns an invite link on or off per role, revokes pending invitations, changes roles, removes people. Anyone else sees
     who has access, nothing more. A link or an email invitation lands on /invitations/{token} (mockup/invite). --}}
@php use App\Support\MockData; $members = MockData::members(); $me = MockData::user()['name']; @endphp
<div x-cloak x-show="share" x-transition.opacity.duration.150ms class="fixed inset-0 z-50 bg-black/55" @click.self="share = false"
     x-data="{ text: '', role: 'Editor', problems: [], skipped: [], invited: [], removed: 0, mail: 'ok', resetting: null,
        pending: [{ id: 'p0', email: 'bao.nguyen2@example.edu', role: 'Editor', left: 5, failed: false, url: '' }],
        links: { Editor: { on: true, url: '' }, Viewer: { on: false, url: '' } },
        known: @js(collect($members)->pluck('email')->all()),
        get owner() { return (this.$store.tasks.project('WDG') || {}).role === 'owner' },
        get emails() { return this.text.split(/[\s,;]+/).filter(Boolean) },
        token() { return 'https://kairo.example/invitations/' + Array.from({ length: 24 }, () => Math.random().toString(36)[2]).join('') },
        // UC17 2, 2a, 2b: each address on its own; a wrong one does not stop the others
        invite() {
            const made = [], bad = [], skip = [];
            this.emails.forEach((e) => {
                const low = e.toLowerCase();
                if (!/^\S+@\S+\.\S+$/.test(e)) bad.push(e);
                else if (this.known.includes(low) || this.pending.some((p) => p.email === low) || made.some((m) => m.email === low)) skip.push(low);
                else made.push({ id: 'p' + Date.now() + made.length, email: low, role: this.role, left: 7, failed: this.mail === 'fail', url: this.token(), fresh: true });
            });
            this.pending.unshift(...made);
            this.problems = bad; this.skipped = skip; this.text = bad.join(' ');
            if (made.length) this.$dispatch('app-toast', made.length === 1 ? 'Invited ' + made[0].email + ' as ' + this.role : 'Invited ' + made.length + ' people as ' + this.role);
        },
        revoke(p) { this.pending = this.pending.filter((x) => x.id !== p.id); this.$dispatch('app-toast', 'Invitation to ' + p.email + ' revoked. Its link no longer works') },
        copy(what) { this.$dispatch('app-toast', what + ' copied') },
        flip(r) {
            const l = this.links[r];
            l.on = !l.on; l.url = l.on ? this.token() : ''; this.resetting = null;
            this.$dispatch('app-toast', l.on ? r + ' link is on' : r + ' link turned off. It no longer works');
        },
        reset(r) { this.links[r].url = this.token(); this.resetting = null; this.$dispatch('app-toast', 'New ' + r + ' link created. The old one no longer works') } }"
     x-init="links.Editor.url = token(); pending[0].url = token()"
     x-effect="if (share) $nextTick(() => ($refs.email || $refs.close).focus())">
    <section role="dialog" aria-label="Share {{ $name }}" class="panel-slide mx-auto mt-[6vh] w-[560px] max-w-[calc(100%-3rem)] rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)]">
        <header class="flex items-center gap-2 h-14 px-5 border-b border-line">
            <h2 class="text-[15px] font-semibold truncate">Share {{ $name }}</h2>
            <button type="button" x-ref="close" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="share = false" aria-label="Close"><x-icon name="x" :size="16" /></button>
        </header>

        <div class="max-h-[68vh] overflow-y-auto">
            {{-- Invite with email --}}
            <div x-show="owner" class="px-5 py-4 border-b border-line">
                <h3 class="text-[13px] font-semibold mb-2">Invite with email</h3>
                <form onsubmit="return false" @submit="if (emails.length) invite()" class="flex items-center gap-2">
                    <label class="sr-only" for="share-email">Email addresses</label>
                    <input id="share-email" x-ref="email" x-model="text" type="text" class="input flex-1" placeholder="Add people by email, one or several" autocomplete="off" :aria-invalid="problems.length ? 'true' : null" aria-describedby="share-feedback">
                    <label class="sr-only" for="share-role">Role</label>
                    <select id="share-role" x-model="role" class="input w-28"><option>Editor</option><option>Viewer</option></select>
                    <button type="submit" class="btn btn-primary" :disabled="!emails.length">Invite</button>
                </form>
                <div id="share-feedback" aria-live="polite">
                    <template x-for="e in problems" :key="e"><p class="mt-1.5 flex items-center gap-1.5 text-[12px] text-danger"><x-icon name="circle-alert" :size="14" /><span><span x-text="'“' + e + '”'"></span> is not a valid email address.</span></p></template>
                    <template x-for="e in skipped" :key="e"><p class="mt-1.5 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="info" :size="14" /><span x-text="e + ' is already in the project or has an invitation waiting.'"></span></p></template>
                </div>
                <p class="mt-1.5 text-[12px] text-fg-3">They get an email with a link, good for 7 days. They do not need an account yet. Editors can change tasks, Viewers can only read.</p>
            </div>

            {{-- Invite link: one per role, on until the owner turns it off or makes a new one --}}
            <div x-show="owner" class="px-5 py-4 border-b border-line">
                <h3 class="text-[13px] font-semibold">Invite link</h3>
                <p class="mt-0.5 text-[12px] text-fg-3">Send it in a chat. People sign in or create an account first, then join.</p>
                @foreach (['Editor' => 'can change tasks', 'Viewer' => 'can only read'] as $r => $what)
                    <div class="mt-3">
                        <div class="flex items-center gap-2.5">
                            <input type="checkbox" role="switch" class="switch" :checked="links.{{ $r }}.on" aria-label="{{ $r }} link" @change="flip('{{ $r }}')">
                            <p class="text-[13px]"><span class="font-semibold">{{ $r }}s</span> <span class="text-fg-3">{{ $what }}</span></p>
                        </div>
                        <div x-show="links.{{ $r }}.on" x-cloak x-transition:enter="transition duration-150" x-transition:enter-start="opacity-0 -translate-y-1" class="mt-2 pl-[2.6rem]">
                            <div class="flex items-center gap-2">
                                <input type="text" readonly class="input flex-1 num text-[12px]" :value="links.{{ $r }}.url" aria-label="{{ $r }} invite link" @focus="$event.target.select()">
                                <x-btn size="sm" icon="copy" @click="copy('{{ $r }} link')">Copy</x-btn>
                                <x-btn size="sm" variant="quiet" icon="refresh-cw" x-show="resetting !== '{{ $r }}'" @click="resetting = '{{ $r }}'" aria-label="Make a new {{ $r }} link" title="Make a new link">New link</x-btn>
                            </div>
                            <div x-show="resetting === '{{ $r }}'" x-cloak x-transition:enter="transition duration-150" x-transition:enter-start="opacity-0 -translate-y-1" role="group" aria-label="Confirm a new {{ $r }} link" @keydown.escape.stop="resetting = null"
                                 class="mt-2 flex items-start gap-2 rounded-md border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3">
                                <x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" />
                                <div class="min-w-0 text-[13px]">
                                    <p class="text-fg-2">The current link stops working. Anyone who has not joined yet needs the new one. People already in the project stay.</p>
                                    <div class="mt-2.5 flex gap-2"><x-btn variant="primary" size="sm" @click="reset('{{ $r }}')">Make a new link anyway</x-btn><x-btn size="sm" @click="resetting = null">Cancel</x-btn></div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Waiting invitations --}}
            <div x-show="owner && pending.length" class="px-5 py-4 border-b border-line">
                <h3 class="text-[13px] font-semibold mb-1">Pending invitations <span class="text-fg-3 font-normal num" x-text="pending.length"></span></h3>
                <ul class="flex flex-col">
                    <template x-for="p in pending" :key="p.id">
                        <li class="flex items-center gap-3 py-2.5 border-b border-line last:border-b-0" :class="p.fresh && 'hist-new'">
                            <span class="grid place-items-center size-8 shrink-0 rounded-full bg-raised text-fg-3"><x-icon name="mail" :size="15" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold truncate" x-text="p.email"></p>
                                <p class="text-[12px]" :class="p.failed ? 'text-warn' : 'text-fg-3'" x-text="p.failed ? 'The email could not be sent. The invitation is valid: copy its link and send it yourself.' : p.role + ' · expires in ' + p.left + ' days'"></p>
                            </div>
                            <x-btn size="sm" icon="copy" x-show="p.failed" @click="copy('Link for ' + p.email)">Copy link</x-btn>
                            <x-btn size="sm" variant="quiet" @click="revoke(p)" x-bind:aria-label="'Revoke the invitation to ' + p.email">Revoke</x-btn>
                        </li>
                    </template>
                </ul>
            </div>

            {{-- Who has access --}}
            <div class="px-5 py-4">
                <h3 class="text-[13px] font-semibold mb-1">Who has access <span class="text-fg-3 font-normal num" x-text="{{ count($members) }} - removed"></span></h3>
                <ul class="flex flex-col">
                    @foreach ($members as $m)
                        <li x-data="{ ask: false, gone: false, role: '{{ ucfirst($m['role']) }}' }" x-show="!gone" class="flex items-center gap-3 py-2.5 border-b border-line last:border-b-0">
                            <x-avatar :name="$m['name']" :size="32" />
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold truncate">{{ $m['name'] }}@if ($m['name'] === $me) <span class="text-fg-3 font-normal">(you)</span>@endif</p>
                                <p class="text-[12px] text-fg-3 truncate">{{ $m['email'] }}</p>
                            </div>
                            @if ($m['role'] === 'owner')
                                <span class="badge badge-accent"><x-icon name="key-round" :size="12" />Owner</span>
                            @else
                                <span x-show="!owner" class="badge" x-text="role"></span>
                                <div class="flex items-center gap-2" x-show="owner && !ask">
                                    <select class="input w-28" aria-label="Role of {{ $m['name'] }}" x-model="role" @change="$dispatch('app-toast', '{{ $m['name'] }} is now a' + (role === 'Editor' ? 'n ' : ' ') + role)"><option>Editor</option><option>Viewer</option></select>
                                    <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="ask = true" aria-label="Remove {{ $m['name'] }}" title="Remove from project"><x-icon name="trash-2" :size="15" /></button>
                                </div>
                                <div class="flex items-center gap-2" x-show="owner && ask" x-cloak>
                                    <span class="text-[12px] text-fg-2">Remove?</span>
                                    <x-btn size="sm" variant="danger" @click="gone = true; removed++; $dispatch('app-toast', '{{ $m['name'] }} removed from the project')">Remove</x-btn>
                                    <x-btn size="sm" @click="ask = false">Cancel</x-btn>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 flex items-start gap-2 text-[12px] text-fg-3"><x-icon name="info" :size="14" class="mt-px shrink-0" /><span>A project has exactly one owner, who cannot be removed or demoted. Only the owner can invite people or change roles. Tasks given to someone who is removed become unassigned.</span></p>
            </div>
        </div>

        <footer class="flex items-center justify-end px-5 h-14 border-t border-line">
            <x-btn icon="link" @click="$dispatch('app-toast', 'Project link copied')">Copy project link</x-btn>
        </footer>
    </section>

    {{-- Mockup only, not part of the design: look at the box as an editor or a viewer, make the invitation email fail. --}}
    <div class="fixed bottom-5 left-5 z-[55] flex items-center gap-2 rounded-lg border border-dashed border-line-strong bg-raised/95 px-3 py-2 text-[12px] text-fg-3" aria-label="Mockup controls">
        <span class="font-semibold uppercase tracking-wide">Mockup</span>
        <label class="flex items-center gap-1.5">Role
            <select class="input h-7 w-24 py-0 text-[12px]" @change="$store.tasks.project('WDG').role = $event.target.value">
                <option value="owner">Owner</option><option value="editor">Editor</option><option value="viewer">Viewer</option>
            </select>
        </label>
        <label class="flex items-center gap-1.5">Invitation email
            <select class="input h-7 w-28 py-0 text-[12px]" x-model="mail"><option value="ok">Is sent</option><option value="fail">Fails</option></select>
        </label>
    </div>
</div>
