@props(['name'])
@php use App\Support\MockData; $members = MockData::members(); $me = MockData::user()['name']; @endphp
<div x-cloak x-show="share" x-transition.opacity.duration.150ms class="fixed inset-0 z-50 bg-black/55" @click.self="share = false"
     x-data="{ email: '', role: 'Editor', invited: [], removed: 0, get valid() { return /^\S+@\S+\.\S+$/.test(this.email) } }"
     x-effect="if (share) $nextTick(() => $refs.email.focus())">
    <section role="dialog" aria-label="Share {{ $name }}" class="panel-slide mx-auto mt-[10vh] w-[520px] max-w-[calc(100%-3rem)] rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)]">
        <header class="flex items-center gap-2 h-14 px-5 border-b border-line">
            <h2 class="text-[15px] font-semibold truncate">Share {{ $name }}</h2>
            <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="share = false" aria-label="Close"><x-icon name="x" :size="16" /></button>
        </header>

        <div class="px-5 py-4 border-b border-line">
            <h3 class="text-[13px] font-semibold mb-2">Invite with email</h3>
            <form onsubmit="return false" @submit="if (valid) { invited.push({ email: email.trim(), role }); $dispatch('app-toast', 'Invited ' + email.trim() + ' as ' + role); email = '' }" class="flex items-center gap-2">
                <label class="sr-only" for="share-email">Email</label>
                <input id="share-email" x-ref="email" x-model="email" type="email" class="input flex-1" placeholder="Add members by email" autocomplete="off">
                <label class="sr-only" for="share-role">Role</label>
                <select id="share-role" x-model="role" class="input w-28"><option>Editor</option><option>Viewer</option></select>
                <button type="submit" class="btn btn-primary" :disabled="!valid">Invite</button>
            </form>
            <p class="mt-1.5 text-[12px] text-fg-3">They need an account already. Editors can change tasks, Viewers can only read.</p>
        </div>

        <div class="px-5 py-4 max-h-[44vh] overflow-y-auto">
            <h3 class="text-[13px] font-semibold mb-1">Who has access <span class="text-fg-3 font-normal num" x-text="{{ count($members) }} + invited.length - removed"></span></h3>
            <ul class="flex flex-col">
                @foreach ($members as $m)
                    <li x-data="{ ask: false, gone: false }" x-show="!gone" class="flex items-center gap-3 py-2.5 border-b border-line last:border-b-0">
                        <x-avatar :name="$m['name']" :size="32" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold truncate">{{ $m['name'] }}@if ($m['name'] === $me) <span class="text-fg-3 font-normal">(you)</span>@endif</p>
                            <p class="text-[12px] text-fg-3 truncate">{{ $m['email'] }}</p>
                        </div>
                        @if ($m['role'] === 'owner')
                            <span class="badge badge-accent"><x-icon name="key-round" :size="12" />Owner</span>
                        @else
                            <div class="flex items-center gap-2" x-show="!ask">
                                <select class="input w-28" aria-label="Role of {{ $m['name'] }}"><option @selected($m['role'] === 'editor')>Editor</option><option @selected($m['role'] === 'viewer')>Viewer</option></select>
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="ask = true" aria-label="Remove {{ $m['name'] }}" title="Remove from project"><x-icon name="trash-2" :size="15" /></button>
                            </div>
                            <div class="flex items-center gap-2" x-show="ask" x-cloak>
                                <span class="text-[12px] text-fg-2">Remove?</span>
                                <x-btn size="sm" variant="danger" @click="gone = true; removed++; $dispatch('app-toast', '{{ $m['name'] }} removed from the project')">Remove</x-btn>
                                <x-btn size="sm" @click="ask = false">Cancel</x-btn>
                            </div>
                        @endif
                    </li>
                @endforeach
                <template x-for="p in invited" :key="p.email">
                    <li class="flex items-center gap-3 py-2.5 border-b border-line last:border-b-0">
                        <span class="grid place-items-center size-8 rounded-full bg-raised text-fg-3"><x-icon name="mail" :size="15" /></span>
                        <div class="min-w-0 flex-1"><p class="font-semibold truncate" x-text="p.email"></p><p class="text-[12px] text-fg-3">Just added</p></div>
                        <span class="badge" x-text="p.role"></span>
                    </li>
                </template>
            </ul>
            <p class="mt-3 flex items-start gap-2 text-[12px] text-fg-3"><x-icon name="info" :size="14" class="mt-px" />A project has exactly one owner, who cannot be removed or demoted. Only the owner can invite people or change roles.</p>
        </div>

        <footer class="flex items-center justify-end px-5 h-14 border-t border-line">
            <x-btn icon="link" @click="$dispatch('app-toast', 'Project link copied')">Copy project link</x-btn>
        </footer>
    </section>
</div>
