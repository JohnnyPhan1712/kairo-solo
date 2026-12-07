{{-- Hộp Share (UC03.03, FR19, BR03.01, BR03.02). Chép từ components/share-dialog của mockup; dữ liệu thật qua shareDialog
     (modules/projects.js). Đặt trong phần tử có x-data { share } (đầu trang dự án); cần $project. --}}
<div x-cloak x-show="share" x-transition.opacity.duration.150ms class="fixed inset-0 z-50 bg-black/55" @click.self="share = false"
     x-data="shareDialog({{ $project->id }})" x-effect="if (share) { load(); $nextTick(() => ($refs.email || $refs.close).focus()) }">
    <section role="dialog" :aria-label="'Share ' + (name || {{ \Illuminate\Support\Js::from($project->name) }})" class="panel-slide mx-auto mt-[6vh] w-[560px] max-w-[calc(100%-3rem)] rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
        <header class="flex items-center gap-2 h-14 px-5 border-b border-line">
            <h2 class="text-[15px] font-semibold truncate" x-text="'Share ' + (name || @js($project->name))">Share {{ $project->name }}</h2>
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
                    <x-popover id="share-role" panel-class="w-72 p-1" align="right">
                        <x-slot:trigger><button type="button" class="btn btn-quiet" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Role: ' + label(role)"><span x-text="label(role)"></span><x-icon name="chevron-down" :size="14" /></button></x-slot:trigger>
                        <div role="menu" aria-label="Role">
                            <template x-for="r in ['editor', 'commenter', 'viewer']" :key="r">
                                <button type="button" role="menuitemradio" :aria-checked="role === r" class="role-item" @click="role = r; close()"><span class="w-4 shrink-0"><x-icon name="check" :size="14" x-show="role === r" /></span><span><b x-text="label(r)"></b><small x-text="roles[r][1]"></small></span></button>
                            </template>
                        </div>
                    </x-popover>
                    <button type="submit" class="btn btn-primary" :disabled="!emails.length">Invite</button>
                </form>
                <div id="share-feedback" aria-live="polite">
                    <template x-for="e in problems" :key="e"><p class="mt-1.5 flex items-center gap-1.5 text-[12px] text-danger"><x-icon name="circle-alert" :size="14" /><span><span x-text="'“' + e + '”'"></span> is not a valid email address.</span></p></template>
                    <template x-for="e in skipped" :key="e"><p class="mt-1.5 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="info" :size="14" /><span x-text="e + ' is already in the project or has an invitation waiting.'"></span></p></template>
                    <template x-for="e in unknown" :key="e"><p class="mt-1.5 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="info" :size="14" /><span x-text="e + ' has no Kairo account yet. Ask an administrator to create one, then invite again.'"></span></p></template>
                </div>
                <p class="mt-1.5 text-[12px] text-fg-3">People with a Kairo account join right away and get an email and an Inbox notification.@if (config('app.registration')) Others get an email with a link, good for 7 days.@else Only people with a Kairo account can be invited.@endif</p>
            </div>

            {{-- Invite link: mỗi vai trò một link, dùng tới khi tắt hoặc tạo lại --}}
            <div x-show="loaded && owner" class="px-5 py-4 border-b border-line">
                <h3 class="text-[13px] font-semibold">Invite link</h3>
                <p class="mt-0.5 text-[12px] text-fg-3">Send it in a chat. People sign in @if (config('app.registration'))or create an account @endif first, then join.</p>
                @foreach (['editor' => 'can change tasks', 'commenter' => 'can comment', 'viewer' => 'can only read'] as $r => $what)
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
                            <span x-show="m.role !== 'owner' && !owner && !transfer" class="badge" x-text="label(m.role)"></span>
                            {{-- 2026-11-30, như Asana: nút vai trò mở menu các vai trò kèm mô tả, cuối là Remove --}}
                            <template x-if="m.role !== 'owner' && (owner || transfer)">
                                <x-popover panel-class="w-72 p-1" align="right" x-effect="if (!open) ask = null">
                                    <x-slot:trigger><button type="button" class="btn btn-quiet btn-sm" @click="ask = null; toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Role of ' + m.name + ': ' + label(m.role)"><span x-text="label(m.role)"></span><x-icon name="chevron-down" :size="14" /></button></x-slot:trigger>
                                    <div x-show="!ask" role="menu" :aria-label="'Role of ' + m.name">
                                        <template x-for="r in rolesFor(m)" :key="r">
                                            <button type="button" role="menuitemradio" :aria-checked="m.role === r" class="role-item" @click="r === 'owner' ? (ask = 'owner') : (close(), r !== m.role && setRole(m, r))"><span class="w-4 shrink-0"><x-icon name="check" :size="14" x-show="m.role === r" /></span><span><b x-text="label(r)"></b><small x-text="roles[r][1]"></small></span></button>
                                        </template>
                                        <button type="button" role="menuitem" x-show="owner" class="role-item text-danger" @click="ask = 'remove'"><span class="w-4 shrink-0"><x-icon name="log-out" :size="14" /></span><span><b>Remove from project</b></span></button>
                                    </div>
                                    <div x-show="ask" class="p-2 text-[13px]">
                                        <p class="font-semibold" x-text="ask === 'owner' ? `Make ${m.name} the owner?` : `Remove ${m.name}?`"></p>
                                        <p class="mt-1 text-fg-2" x-text="ask === 'owner' ? 'You become an Editor. Only the new owner can change this back.' : 'Tasks assigned to them here become unassigned.'"></p>
                                        <div class="mt-3 flex justify-end gap-2">
                                            <x-btn size="sm" variant="quiet" @click="ask = null">Cancel</x-btn>
                                            <x-btn size="sm" variant="primary" x-show="ask === 'owner'" @click="makeOwner(m)">Make owner</x-btn>
                                            <x-btn size="sm" variant="danger" x-show="ask === 'remove'" @click="remove(m)">Remove</x-btn>
                                        </div>
                                    </div>
                                </x-popover>
                            </template>
                        </li>
                    </template>
                </ul>
                <p class="mt-3 flex items-start gap-2 text-[12px] text-fg-3"><x-icon name="info" :size="14" class="mt-px shrink-0" /><span>A project has exactly one owner, who invites people, changes roles and can make an Editor the owner. Other members can leave from the project menu. Tasks given to someone who is removed or leaves become unassigned.</span></p>
            </div>
        </div>

        <footer class="flex items-center justify-end px-5 h-14 border-t border-line">
            <x-btn icon="link" @click="copy('{{ route('projects.show', $project) }}', 'Project link')">Copy project link</x-btn>
        </footer>
    </section>
</div>
