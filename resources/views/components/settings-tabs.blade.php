@props(['active'])
@php
    $tabs = [
        'profile' => ['Profile and hours', 'user'],
        'sources' => ['Calendar sources', 'calendar-sync'],
        'email' => ['Inbox address', 'mail'],
        'export' => ['Calendar export', 'link'],
        'reminders' => ['Notifications', 'bell'],
    ];
@endphp
<nav class="flex items-end gap-1 px-6 pt-3 border-b border-line" aria-label="Settings">
    <span class="self-center mr-4 text-[15px] font-semibold">Settings</span>
    @foreach ($tabs as $key => [$label, $icon])
        <a href="{{ url('/mockup/' . $key) }}" aria-current="{{ $active === $key ? 'page' : 'false' }}"
           class="flex items-center gap-2 px-3.5 h-10 -mb-px border-b-2 border-transparent text-[13px] font-semibold text-fg-3 hover:text-fg hover:bg-hover rounded-t-md aria-[current=page]:text-accent-text aria-[current=page]:border-accent">
            <x-icon :name="$icon" :size="16" />{{ $label }}
        </a>
    @endforeach
</nav>
