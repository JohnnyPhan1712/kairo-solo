@props(['active'])
@php
    // [nhãn, icon, đường dẫn thật (bảng 2.16)]; trong mockup trỏ /mockup/<khóa>
    $tabs = [
        'profile' => ['Profile', 'user', '/profile'],
        'schedule' => ['Schedule', 'clock', '/settings/schedule'], // Đợt 26
        'sources' => ['Calendar sources', 'calendar-sync', '/calendar-sources'],
        'email' => ['Inbox address', 'mail', '/settings/inbox-address'],
        'export' => ['Calendar export', 'link', '/settings/calendar-export'],
        'reminders' => ['Notifications', 'bell', '/settings/notifications'],
    ];
    $mockup = request()->is('mockup*');
@endphp
@unless (request()->boolean('partial')) {{-- Đợt 25: trong hộp Settings đã có cột mục --}}
<nav class="flex items-end gap-1 px-6 pt-3 border-b border-line" aria-label="Settings">
    <span class="self-center mr-4 text-[15px] font-semibold">Settings</span>
    @foreach ($tabs as $key => [$label, $icon, $path])
        <a href="{{ url($mockup ? '/mockup/' . $key : $path) }}" aria-current="{{ $active === $key ? 'page' : 'false' }}"
           class="flex items-center gap-2 px-3.5 h-10 -mb-px border-b-2 border-transparent text-[13px] font-semibold text-fg-3 hover:text-fg hover:bg-hover rounded-t-md aria-[current=page]:text-accent-text aria-[current=page]:border-accent">
            <x-icon :name="$icon" :size="16" />{{ $label }}
        </a>
    @endforeach
</nav>
@endunless
