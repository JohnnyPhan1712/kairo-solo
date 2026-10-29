{{-- Phụ trách: Khang. Nút Lịch (chấm báo nguồn lỗi) và nút đồng bộ trên thanh trên.
     Shell thật (components/app-shell.blade.php) đã @include file này; chỉ sửa ở đây, không sửa shell.
     Mockup: hai nút Calendars và Sync trong components/shell.blade.php. --}}
@php $calSources = auth()->user()?->calendarSources()->get(['id', 'last_error', 'last_synced_at']) ?? collect(); @endphp
<button type="button" class="btn btn-quiet btn-icon relative" :class="drawer && 'bg-hover'" @click="drawer = !drawer; panel = null" :aria-expanded="drawer" aria-label="Calendars" title="Calendars">
    <x-icon name="calendar-sync" :size="19" />
    @if ($calSources->whereNotNull('last_error')->isNotEmpty())<span class="absolute top-1.5 right-1.5 size-2 rounded-full bg-warn ring-2 ring-bg" aria-hidden="true"></span>@endif
</button>
<button type="button" class="btn btn-quiet btn-icon" x-data="calendarSyncAll(@js($calSources->pluck('id')))" @click="run()" :disabled="syncing"
        aria-label="Sync all calendars" title="{{ $calSources->isEmpty() ? 'Add a calendar source' : 'Sync all calendars now' }}">
    <x-icon name="refresh-cw" :size="18" x-bind:class="syncing && 'animate-spin'" />
</button>
