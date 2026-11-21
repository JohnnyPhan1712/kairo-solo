{{-- Hộp Share (UC17, FR19, BR13, BR17). Chép từ components/share-dialog của mockup; dữ liệu thật qua shareDialog
     (modules/projects.js). Đặt trong phần tử có x-data { share } (đầu trang dự án); cần $project. --}}
<div x-cloak x-show="share" x-transition.opacity.duration.150ms class="fixed inset-0 z-50 bg-black/55" @click.self="share = false"
     x-data="shareDialog({{ $project->id }})" x-effect="if (share) { load(); $nextTick(() => ($refs.email || $refs.close).focus()) }">
    <section role="dialog" aria-label="Share {{ $project->name }}" class="panel-slide mx-auto mt-[6vh] w-[560px] max-w-[calc(100%-3rem)] rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)]">
        <header class="flex items-center gap-2 h-14 px-5 border-b border-line">
            <h2 class="text-[15px] font-semibold truncate">Share {{ $project->name }}</h2>
            <button type="button" x-ref="close" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="share = false" aria-label="Close"><x-icon name="x" :size="16" /></button>
        </header>

        <div class="max-h-[68vh] overflow-y-auto">
            <div x-show="!loaded" class="flex flex-col gap-3 px-5 py-4" aria-busy="true" aria-label="Loading">
                @foreach ([60, 45, 70] as $w)<div class="skeleton h-3" style="width: {{ $w }}%"></div>@endforeach
            </div>

            {{-- Mời theo email --}}
            <div x-show="loaded && owner" class="px-5 py-4 border-b border-line">
                <h3 class="text-[13px] font-semibold mb-2">Invite with email</h3>
                <form @submit.prevent="if (emails.length) invite()" class="flex items-center gap-2">
                    <label class="sr-only" for="share-email">Email addresses</label>
                    <input id="share-email" x-ref="email" x-model="text" type="text" class="input flex-1" placeholder="Add people by email, one or several" autocomplete="off" :aria-invalid="problems.length ? 'true' : null" aria-describedby="share-feedback">
                    <label class="sr-only" for="share-role">Role</label>
                    <select id="share-role" x-model="role" class="input w-28"><option value="editor">Editor</option><option value="viewer">Viewer</option></select>
                    <button type="submit" class="btn btn-primary" :disabled="!emails.length">Invite</button>
                </form>
                <div id="share-feedback" aria-live="polite">
                    <template x-for="e in problems" :key="e"><p class="mt-1.5 flex items-center gap-1.5 text-[12px] text-danger"><x-icon name="circle-alert" :size="14" /><span><span x-text="'“' + e + '”'"></span> is not a valid email address.</span></p></template>
                    <template x-for="e in skipped" :key="e"><p class="mt-1.5 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="info" :size="14" /><span x-text="e + ' is already in the project or has an invitation waiting.'"></span></p></template>
                    <template x-for="e in unknown" :key="e"><p class="mt-1.5 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="info" :size="14" /><span x-text="e + ' has no Kairo account yet. Ask an administrator to create one, then invite again.'"></span></p></template>
                </div>
                <p class="mt-1.5 text-[12px] text-fg-3">People with a Kairo account join right away and get an email and an Inbox notification.@if (config('app.registration')) Others get an email with a link, good for 7 days.@else Only people with a Kairo account can be invited.@endif Editors can change tasks, Viewers can only read.</p>
            </div>

            {{-- Invite link: mỗi vai trò một link, dùng tới khi tắt hoặc tạo lại --}}
            <div x-show="loaded && owner" class="px-5 py-4 border-b border-line">
                <h3 class="text-[13px] font-semibold">Invite link</h3>
                <p class="mt-0.5 text-[12px] text-fg-3">Send it in a chat. People sign in @if (config('app.registration'))or create an account @endif first, then join.</p>
                @foreach (['editor' => 'can change tasks', 'viewer' => 'can only read'] as $r => $what)
                    <div class="mt-3">
                        <div class="flex items-center gap-2.5">
                            <input type="checkbox" role="switch" class="switch" :checked="!!links.{{ $r }}" aria-label="{{ ucfirst($r) }} link" @change="setLink('{{ $r }}', links.{{ $r }} ? 'off' : 'on')">
                            <p class="text-[13px]"><span class="font-semibold">{{ ucfirst($r) }}s</span> <span class="text-fg-3">{{ $what }}</span></p>
                        </div>
                        <div x-show="links.{{ $r }}" x-cloak class="mt-2 pl-[2.6rem]">
                            <div class="flex items-center gap-2">
                                <input type="text" readonly class="input flex-1 num text-[12px]" :value="links.{{ $r }}" aria-label="{{ ucfirst($r) }} invite link" @focus="$event.target.select()">
                                <x-btn size="sm" icon="copy" @click="copy(links.{{ $r }}, '{{ ucfirst($r) }} link')">Copy</x-btn>
                                <x-btn size="sm" variant="quiet" icon="refresh-cw" x-show="resetting !== '{{ $r }}'" @click="resetting = '{{ $r }}'" aria-label="Make a new {{ $r }} link" title="Make a new link">New link</x-btn>
                            </div>
                            <div x-show="resetting === '{{ $r }}'" x-cloak role="group" aria-label="Confirm a new {{ $r }} link" @keydown.escape.stop="resetting = null"
                                 class="mt-2 flex items-start gap-2 rounded-md border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3">
                                <x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" />
                                <div class="min-w-0 text-[13px]">
                                    <p class="text-fg-2">The current link stops working. Anyone who has not joined yet needs the new one. People already in the project stay.</p>
                                    <div class="mt-2.5 flex gap-2"><x-btn variant="primary" size="sm" @click="setLink('{{ $r }}', 'reset')">Make a new link anyway</x-btn><x-btn size="sm" @click="resetting = null">Cancel</x-btn></div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Lời mời đang chờ --}}
            <div x-show="loaded && owner && pending.length" class="px-5 py-4 border-b border-line">
                <h3 class="text-[13px] font-semibold mb-1">Pending invitations <span class="text-fg-3 font-normal num" x-text="pending.length"></span></h3>
                <ul class="flex flex-col">
                    <template x-for="p in pending" :key="p.id">
                        <li class="flex items-center gap-3 py-2.5 border-b border-line last:border-b-0" :class="p.fresh && 'hist-new'">
                            <span class="grid place-items-center size-8 shrink-0 rounded-full bg-raised text-fg-3"><x-icon name="mail" :size="15" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold truncate" x-text="p.email"></p>
                                <p class="text-[12px]" :class="p.failed ? 'text-warn' : 'text-fg-3'" x-text="p.failed ? 'The email could not be sent. The invitation is valid: copy its link and send it yourself.' : label(p.role) + ' · expires in ' + p.left + (p.left === 1 ? ' day' : ' days')"></p>
                            </div>
                            <x-btn size="sm" icon="copy" x-show="p.failed" @click="copy(p.url, 'Link for ' + p.email)">Copy link</x-btn>
                            <x-btn size="sm" variant="quiet" @click="revoke(p)" x-bind:aria-label="'Revoke the invitation to ' + p.email">Revoke</x-btn>
                        </li>
                    </template>
                </ul>
            </div>

            {{-- Ai đang vào được --}}
            <div x-show="loaded" class="px-5 py-4">
                <h3 class="text-[13px] font-semibold mb-1">Who has access <span class="text-fg-3 font-normal num" x-text="members.length"></span></h3>
                <ul class="flex flex-col">
                    <template x-for="m in members" :key="m.id">
                        <li class="flex items-center gap-3 py-2.5 border-b border-line last:border-b-0">
                            <span class="avatar grid place-items-center size-8 shrink-0 rounded-full text-[12px] font-semibold" :data-av="avIndex(m.name)" x-text="m.name.split(' ').map((p) => p[0]).slice(0, 2).join('')"></span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold truncate"><span x-text="m.name"></span><span x-show="m.id === {{ auth()->id() }}" class="text-fg-3 font-normal"> (you)</span></p>
                                <p class="text-[12px] text-fg-3 truncate" x-text="m.email"></p>
                            </div>
                            <span x-show="m.role === 'owner'" class="badge badge-accent"><x-icon name="key-round" :size="12" />Owner</span>
                            <span x-show="m.role !== 'owner' && !owner" class="badge" x-text="label(m.role)"></span>
                            <div class="flex items-center gap-2" x-show="m.role !== 'owner' && owner && ask !== m.id">
                                <select class="input w-28" :aria-label="'Role of ' + m.name" :value="m.role" @change="setRole(m, $event.target.value)"><option value="editor">Editor</option><option value="viewer">Viewer</option></select>
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="ask = m.id" :aria-label="'Remove ' + m.name" title="Remove from project"><x-icon name="trash-2" :size="15" /></button>
                            </div>
                            <div class="flex items-center gap-2" x-show="owner && ask === m.id" x-cloak>
                                <span class="text-[12px] text-fg-2">Remove?</span>
                                <x-btn size="sm" variant="danger" @click="remove(m)">Remove</x-btn>
                                <x-btn size="sm" @click="ask = null">Cancel</x-btn>
                            </div>
                        </li>
                    </template>
                </ul>
                <p class="mt-3 flex items-start gap-2 text-[12px] text-fg-3"><x-icon name="info" :size="14" class="mt-px shrink-0" /><span>A project has exactly one owner, who cannot be removed or demoted. Only the owner can invite people or change roles. Other members can leave from the project menu. Tasks given to someone who is removed or leaves become unassigned.</span></p>
            </div>
        </div>

        <footer class="flex items-center justify-end px-5 h-14 border-t border-line">
            <x-btn icon="link" @click="copy('{{ route('projects.show', $project) }}', 'Project link')">Copy project link</x-btn>
        </footer>
    </section>
</div>
