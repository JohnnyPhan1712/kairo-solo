{{-- Phụ trách: Khang. Nút Lịch (chấm báo nguồn lỗi) trên thanh trên; nút đồng bộ mọi nguồn nằm ở đầu ngăn Lịch (drawer).
     Mở ngăn Lịch thì đóng ngăn Schedule ngày (biến day của <body>), chỉ một ngăn bên phải mở một lúc.
     Shell thật (components/app-shell.blade.php) đã @include file này; chỉ sửa ở đây, không sửa shell.
     Mockup: hai nút Calendars và Sync trong components/shell.blade.php. --}}
@php $calSources = auth()->user()?->calendarSources()->get(['id', 'last_error']) ?? collect(); @endphp
<button type="button" class="btn btn-quiet btn-icon relative" :class="drawer && 'bg-hover'" @click="drawer = !drawer; panel = null; if (drawer) day = false" :aria-expanded="drawer" aria-label="Calendars" title="Calendars">
    <x-icon name="calendar-sync" :size="19" />
    @if ($calSources->whereNotNull('last_error')->isNotEmpty())<span class="absolute top-1.5 right-1.5 size-2 rounded-full bg-warn ring-2 ring-bg" aria-hidden="true"></span>@endif
</button>
