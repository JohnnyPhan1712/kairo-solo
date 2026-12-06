{{-- Settings › Display (hộp Settings, Đợt 25, như Asana; 2026-11-29: nhãn trên, ô chọn rộng xếp dọc, Advanced là checkbox): ngày đầu tuần, thời gian thông báo nhỏ (toast), compact mode,
     số dòng ở List. Lưu ngay (PATCH /settings/display) rồi áp dụng luôn, không cần tải lại (window.kairoPrefs). --}}
<x-app-shell title="Display" active="settings">
    <div class="flex max-w-[680px] flex-col px-6 py-5 text-[13px]"
         x-data="{ p: @js(['week_start' => $user->week_start, 'toast_seconds' => $user->toast_seconds, 'compact' => $user->compact, 'row_numbers' => $user->row_numbers]),
             async save(key, v) {
                 this.p[key] = v;
                 try {
                     const r = await fetch('{{ url('/settings/display') }}', { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ [key]: v }) });
                     if (!r.ok) throw new Error();
                     window.kairoSync?.ackResponse?.(r);
                     window.dispatchEvent(new CustomEvent('prefs-changed', { detail: { [key]: v } }));
                     $dispatch('app-toast', 'Saved');
                 } catch { $dispatch('app-toast', { kind: 'error', text: 'Could not save. Try again.' }) }
             } }">
        {{-- Light mode: lưu trên trình duyệt này (kairo.theme), không lưu máy chủ; System = theo hệ điều hành --}}
        <label class="flex flex-col gap-1.5 pb-5"
               x-data="{ theme: (() => { try { return localStorage.getItem('kairo.theme') || 'system' } catch { return 'system' } })(),
                   setTheme() {
                       try { this.theme === 'system' ? localStorage.removeItem('kairo.theme') : localStorage.setItem('kairo.theme', this.theme) } catch {}
                       window.kairoTheme();
                   } }">
            <span class="font-semibold text-fg-2">Theme</span>
            <select class="input h-9 w-full max-w-[400px]" x-model="theme" @change="setTheme()">
                <option value="light">Light</option>
                <option value="dark">Dark</option>
                <option value="system">System</option>
            </select>
        </label>
        <label class="flex flex-col gap-1.5 pb-5">
            <span class="font-semibold text-fg-2">First day of the week</span>
            <select class="input h-9 w-full max-w-[400px]" @change="save('week_start', +$event.target.value)">
                <option value="1" :selected="p.week_start == 1">Monday</option>
                <option value="0" :selected="p.week_start == 0">Sunday</option>
            </select>
        </label>
        <label class="flex flex-col gap-1.5 pb-5">
            <span class="font-semibold text-fg-2">Pop-up notification duration</span>
            <select class="input h-9 w-full max-w-[400px]" @change="save('toast_seconds', $event.target.value ? +$event.target.value : null)">
                <option value="" :selected="!p.toast_seconds">Default</option>
                <option value="5" :selected="p.toast_seconds == 5">5 seconds</option>
                <option value="10" :selected="p.toast_seconds == 10">10 seconds</option>
                <option value="20" :selected="p.toast_seconds == 20">20 seconds</option>
            </select>
        </label>
        <h2 class="mb-2 font-semibold text-fg-2">Advanced options</h2>
        <label class="flex cursor-pointer items-center gap-3 py-1"><input type="checkbox" class="check" :checked="p.row_numbers" @change="save('row_numbers', $event.target.checked)">Show row numbers</label>
        <label class="flex cursor-pointer items-center gap-3 py-1"><input type="checkbox" class="check" :checked="p.compact" @change="save('compact', $event.target.checked)">Enable compact mode</label>
    </div>
</x-app-shell>
