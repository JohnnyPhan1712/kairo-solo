{{-- Settings › Profile (hộp Settings, Đợt 25), 2026-11-29 như Asana: lưới 2 cột, Email mờ chỉ xem (Q13: không sửa ở đây),
     About me, Out of office, ngày tạo tài khoản; không nút Save, rời ô là lưu (PATCH /profile JSON). Email phụ ở Settings › Account. --}}
<x-app-shell title="Profile" active="settings">
    <x-settings-tabs active="profile" />
    <form class="grid max-w-[680px] grid-cols-2 gap-x-6 gap-y-5 px-6 py-5" @submit.prevent
          x-data="{ err: '',
              async save() {
                  const f = new FormData($el);
                  try {
                      const r = await fetch('{{ route('profile.update') }}', { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ name: f.get('name'), about: f.get('about') }) });
                      if (r.status === 422) { const e = (await r.json()).errors || {}; this.err = (e.name || e.about || [''])[0]; return }
                      if (!r.ok) throw new Error();
                      window.kairoSync?.ackResponse?.(r);
                      const d = await r.json().catch(() => ({}));
                      this.err = '';
                      window.dispatchEvent(new CustomEvent('profile-changed', { detail: { name: d.name ?? f.get('name'), about: d.about ?? f.get('about') } }));
                      $dispatch('app-toast', 'Saved');
                  } catch { $dispatch('app-toast', { kind: 'error', text: 'Could not save. Try again.' }) }
              } }" @change="save()">
        <x-field label="Your full name" for="p-name" required>
            <input id="p-name" name="name" class="input" value="{{ $user->name }}" required maxlength="255" autocomplete="name" :aria-invalid="!!err" aria-describedby="p-err">
        </x-field>
        <x-field label="Email" for="p-email">
            <input id="p-email" class="input cursor-default !bg-panel !text-fg-3 hover:!border-line-strong focus:!border-line-strong focus:!shadow-none" type="email" value="{{ $user->email }}" readonly>
        </x-field>
        <p id="p-err" x-show="err" x-cloak class="col-span-2 -mt-3 flex items-center gap-1.5 text-[12px] text-danger" role="alert"><x-icon name="circle-alert" :size="14" /><span x-text="err"></span></p>
        <x-field label="About me" for="p-about" class="col-span-2">
            <textarea id="p-about" name="about" rows="3" maxlength="500" class="input h-auto py-2" placeholder="I usually work in the evenings. Feel free to give me a task with a due date anytime.">{{ $user->about }}</textarea>
        </x-field>
        {{-- Như Asana: Out of office ngay trong Profile --}}
        <div class="col-span-2 flex items-center gap-3 rounded-lg border border-line bg-panel p-4">
            <div class="min-w-0 flex-1">
                <p class="font-semibold">Out of office</p>
                <p class="mt-0.5 text-[12px] text-fg-3" x-data x-text="$store.away?.until ? 'Away until ' + new Date($store.away.until + 'T00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : 'Indicate when you are away to your teammates'"></p>
            </div>
            <button type="button" class="btn" @click="$dispatch('open-away')"><x-icon name="calendar" :size="15" />Set out of office</button>
        </div>
        <p class="col-span-2 text-[12px] text-fg-3">Signed up on {{ $user->created_at?->tz($user->timezone)->format('M j, Y') }}</p>
    </form>
</x-app-shell>
