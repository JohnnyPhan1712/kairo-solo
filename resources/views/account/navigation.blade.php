{{-- Settings › Navigation (hộp Settings, Đợt 26, như Asana): ẩn/hiện và đổi thứ tự các mục chính của sidebar. Lưu ngay
     (PATCH /settings/navigation) rồi phát 'nav-changed' để sidebar áp dụng luôn. Hàng dùng CSS order theo thứ tự hiện tại
     (icon vẽ bằng Blade nên không cần x-for); kéo thả HTML5 hoặc Alt + mũi tên khi đang focus hàng. --}}
<x-app-shell title="Navigation" active="settings">
    <div class="flex max-w-[640px] flex-col px-6 py-5 text-[13px]"
         x-data="{ list: @js(collect($items)->map(fn ($on, $key) => ['key' => $key, 'on' => $on])->values()), drag: null,
             idx(key) { return this.list.findIndex((r) => r.key === key) },
             over(key) {
                 const from = this.idx(this.drag), to = this.idx(key);
                 if (this.drag && from !== to) this.list.splice(to, 0, this.list.splice(from, 1)[0]);
             },
             step(key, d) {
                 const i = this.idx(key), j = i + d;
                 if (j < 0 || j >= this.list.length) return;
                 this.list.splice(j, 0, this.list.splice(i, 1)[0]);
                 this.save();
                 this.$nextTick(() => this.$root.querySelector(`[data-key=${key}]`)?.focus());
             },
             async save() {
                 const nav = this.list.map((r) => ({ key: r.key, on: r.on }));
                 try {
                     const r = await fetch('{{ url('/settings/navigation') }}', { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ nav }) });
                     if (!r.ok) throw new Error();
                     window.dispatchEvent(new CustomEvent('nav-changed', { detail: nav }));
                     $dispatch('app-toast', 'Saved');
                 } catch { $dispatch('app-toast', { kind: 'error', text: 'Could not save. Try again.' }) }
             } }">
        <h2 class="font-semibold">Navigation visibility and ordering</h2>
        <p class="mb-3 text-[12px] text-fg-3">Hidden items are accessible in 'More'</p>
        <div class="flex flex-col">
            @foreach (\App\Models\User::NAV as $key => [$label, $icon])
                <div class="flex items-center gap-3 border-b border-line py-2.5 outline-none focus-visible:bg-hover" draggable="true" tabindex="0" data-key="{{ $key }}"
                     :style="{ order: idx('{{ $key }}') }" :class="drag === '{{ $key }}' && 'opacity-50'"
                     @dragstart="drag = '{{ $key }}'; $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', '{{ $key }}')"
                     @dragover.prevent="over('{{ $key }}')" @drop.prevent @dragend="drag && save(); drag = null"
                     @keydown.alt.arrow-up.prevent="step('{{ $key }}', -1)" @keydown.alt.arrow-down.prevent="step('{{ $key }}', 1)">
                    <span class="cursor-grab text-fg-3" aria-hidden="true"><x-icon name="grip-vertical" :size="16" /></span>
                    <x-icon :name="$icon" :size="17" class="text-fg-2" />
                    <span class="font-semibold">{{ $label }}</span>
                    <input type="checkbox" role="switch" class="switch ml-auto" :checked="list[idx('{{ $key }}')].on" @change="list[idx('{{ $key }}')].on = $event.target.checked; save()" aria-label="Show {{ $label }} in the sidebar">
                </div>
            @endforeach
        </div>
    </div>
</x-app-shell>
