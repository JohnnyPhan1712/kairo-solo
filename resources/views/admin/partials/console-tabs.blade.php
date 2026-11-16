{{-- Đợt 25: Admin console (mở từ menu avatar như Asana, không còn ở sidebar): hai trang Users và Audit log thành hai tab. --}}
<nav class="flex items-end gap-1 border-b border-line px-6 pt-3" aria-label="Admin console">
    <span class="mr-4 self-center text-[15px] font-semibold">Admin console</span>
    @foreach (['admin-users' => ['Users', '/admin/users', 'shield'], 'audit' => ['Audit log', '/admin/audit-logs', 'history']] as $key => [$label, $path, $icon])
        <a href="{{ url($path) }}" aria-current="{{ $active === $key ? 'page' : 'false' }}"
           class="-mb-px flex h-10 items-center gap-2 rounded-t-md border-b-2 border-transparent px-3.5 text-[13px] font-semibold text-fg-3 hover:bg-hover hover:text-fg aria-[current=page]:border-accent aria-[current=page]:text-accent-text">
            <x-icon :name="$icon" :size="16" />{{ $label }}
        </a>
    @endforeach
</nav>
