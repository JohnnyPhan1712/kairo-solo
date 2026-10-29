{{-- Phụ trách: Quân. Số việc Inbox trên thanh bên (FR08). Trang đổi Inbox thì $dispatch('inbox-count', -1 | 1). --}}
@php $inboxCount = auth()->check() ? \App\Models\Task::inboxOf(auth()->user())->count() : 0; @endphp
<span class="ml-auto badge badge-accent nav-count" x-data="{ n: {{ $inboxCount }} }" @inbox-count.window="n = Math.max(0, n + $event.detail)" x-show="n" x-text="n" @if (! $inboxCount) x-cloak @endif>{{ $inboxCount }}</span>
