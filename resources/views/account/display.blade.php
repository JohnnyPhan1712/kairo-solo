{{-- Settings › Display (hộp Settings, Đợt 25, như Asana): ngày đầu tuần, thời gian thông báo nhỏ (toast), compact mode,
     số dòng ở List. Lưu ngay (PATCH /settings/display) rồi áp dụng luôn, không cần tải lại (window.kairoPrefs). --}}
<x-app-shell title="Display" active="settings">
    <div class="flex max-w-[640px] flex-col px-6 py-5 text-[13px]"
         x-data="{ p: @js(['week_start' => $user->week_start, 'toast_seconds' => $user->toast_seconds, 'compact' => $user->compact, 'row_numbers' => $user->row_numbers]),
             async save(key, v) {
                 this.p[key] = v;
                 try {
                     const r = await fetch('{{ url('/settings/display') }}', { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ [key]: v }) });
                     if (!r.ok) throw new Error();
                     window.dispatchEvent(new CustomEvent('prefs-changed', { detail: { [key]: v } }));
                     $dispatch('app-toast', 'Saved');
                 } catch { $dispatch('app-toast', { kind: 'error', text: 'Could not save. Try again.' }) }
             } }">
        {{-- Light mode: lưu trên trình duyệt này (kairo.theme), không lưu máy chủ; System = theo hệ điều hành --}}
        <label class="flex items-center justify-between gap-4 border-b border-line py-3"
               x-data="{ theme: (() => { try { return localStorage.getItem('kairo.theme') || 'system' } catch { return 'system' } })(),
                   setTheme() {
                       try { this.theme === 'system' ? localStorage.removeItem('kairo.theme') : localStorage.setItem('kairo.theme', this.theme) } catch {}
                       window.kairoTheme();
                   } }">
            <span class="block font-semibold">Theme</span>
            <select class="input h-9 w-44" x-model="theme" @change="setTheme()">
                <option value="light">Light</option>
                <option value="dark">Dark</option>
                <option value="system">System</option>
            </select>
        </label>
        <label class="flex items-center justify-between gap-4 border-b border-line py-3">
            <span class="block font-semibold">First day of the week</span>
            <select class="input h-9 w-44" @change="save('week_start', +$event.target.value)">
                <option value="1" :selected="p.week_start == 1">Monday</option>
                <option value="0" :selected="p.week_start == 0">Sunday</option>
            </select>
        </label>
        <label class="flex items-center justify-between gap-4 border-b border-line py-3">
            <span class="block font-semibold">Pop-up notification duration</span>
            <select class="input h-9 w-44" @change="save('toast_seconds', $event.target.value ? +$event.target.value : null)">
                <option value="" :selected="!p.toast_seconds">Default</option>
                <option value="5" :selected="p.toast_seconds == 5">5 seconds</option>
                <option value="10" :selected="p.toast_seconds == 10">10 seconds</option>
                <option value="20" :selected="p.toast_seconds == 20">20 seconds</option>
            </select>
        </label>
        <h2 class="mt-6 mb-1 font-semibold text-fg-2">Advanced options</h2>
        <label class="flex items-center justify-between gap-4 border-b border-line py-3">
            <span class="block font-semibold">Show row numbers</span>
            <input type="checkbox" role="switch" class="switch" :checked="p.row_numbers" @change="save('row_numbers', $event.target.checked)" aria-label="Show row numbers">
        </label>
        <label class="flex items-center justify-between gap-4 border-b border-line py-3">
            <span class="block font-semibold">Enable compact mode</span>
            <input type="checkbox" role="switch" class="switch" :checked="p.compact" @change="save('compact', $event.target.checked)" aria-label="Enable compact mode">
        </label>
    </div>
</x-app-shell>
