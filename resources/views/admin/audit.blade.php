{{-- Admin → Audit log (UC43, FR45, BR39). Chép từ mockup/audit; lọc là form GET, phân trang ở máy chủ.
     Chỉ siêu dữ liệu: không tiêu đề, giá trị cũ, mới, cũng không liên kết vào việc. Chỉ đọc. --}}
@php
    $filtering = collect($filters)->filter()->isNotEmpty();
    $types = ['task' => 'Task', 'project' => 'Project', 'project_member' => 'Member', 'project_invitation' => 'Invitation', 'page' => 'Page', 'message' => 'Message',
        'comment' => 'Comment', 'attachment' => 'File', 'calendar_source' => 'Calendar source', 'time_block' => 'Time block', 'field' => 'Field', 'view' => 'View', 'user' => 'Account'];
@endphp
<x-app-shell title="Admin: audit log" active="audit">
    @include('admin.partials.console-tabs', ['active' => 'audit'])
    <x-page-head title="Audit log" />
    <div class="px-6 pb-8">
        <p class="mb-4 flex max-w-2xl items-start gap-2 text-[12px] text-fg-3"><x-icon name="eye-off" :size="14" class="mt-px shrink-0" />Task titles, descriptions and values are not shown here. This log can be read but never edited or deleted.</p>

        <form method="GET" action="{{ route('admin.audit-logs') }}" class="flex flex-wrap items-end gap-2" role="group" aria-label="Filter the audit log">
            <label class="flex flex-col gap-1 text-[12px] text-fg-3">User
                <select name="user" class="input w-44" onchange="this.form.requestSubmit()">
                    <option value="">Everyone</option>
                    <option value="system" @selected(($filters['user'] ?? '') === 'system')>System</option>
                    @foreach ($people as $id => $name)<option value="{{ $id }}" @selected(($filters['user'] ?? '') == $id)>{{ $name }}</option>@endforeach
                </select></label>
            <label class="flex flex-col gap-1 text-[12px] text-fg-3">Action
                <select name="action" class="input w-56" onchange="this.form.requestSubmit()">
                    <option value="">All actions</option>
                    @foreach ($actions as $a)<option value="{{ $a }}" @selected(($filters['action'] ?? '') === $a)>{{ $a }}</option>@endforeach
                </select></label>
            <label class="flex flex-col gap-1 text-[12px] text-fg-3">From<input type="date" name="from" class="input w-40" value="{{ $filters['from'] ?? '' }}" max="{{ $filters['to'] ?? '' }}" onchange="this.form.requestSubmit()"></label>
            <label class="flex flex-col gap-1 text-[12px] text-fg-3">To<input type="date" name="to" class="input w-40" value="{{ $filters['to'] ?? '' }}" min="{{ $filters['from'] ?? '' }}" onchange="this.form.requestSubmit()"></label>
            @if ($filtering)<x-btn variant="quiet" :href="route('admin.audit-logs')">Clear filters</x-btn>@endif
        </form>
        @if ($errors->any())
            <p class="mt-3 text-[12px] text-danger" role="alert">{{ $errors->first() }}</p>
        @endif

        @if ($logs->isEmpty())
            @if ($filtering)
                <p class="py-12 text-center text-[13px] text-fg-3">No entries match these filters. <a class="text-accent-text hover:underline" href="{{ route('admin.audit-logs') }}">Clear filters</a></p>
            @else
                <p class="py-12 text-center text-[13px] text-fg-3">Nothing has been logged yet. Changes people make show up here as they happen.</p>
            @endif
        @else
            <table class="tbl mt-4">
                <thead><tr><th class="w-44">When</th><th class="w-48">User</th><th class="w-60">Action</th><th>Object</th><th class="w-36">IP address</th></tr></thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            @php $at = $log->created_at->tz($tz); @endphp
                            <td class="num text-fg-2"><time datetime="{{ $log->created_at->toIso8601String() }}">{{ $at->format('M j, Y H:i') }}</time></td>
                            <td>
                                @if ($log->user)
                                    <span class="flex items-center gap-2"><x-avatar :name="$log->user->name" :size="22" /><span>{{ $log->user->name }}</span></span>
                                @else
                                    <span class="flex items-center gap-2 text-fg-2"><span class="grid size-[22px] place-items-center rounded-full bg-hover text-fg-3"><x-icon name="cpu" :size="13" /></span>System</span>
                                @endif
                            </td>
                            <td><span class="badge">{{ $log->action }}</span></td>
                            <td class="whitespace-nowrap text-fg-2"><span>{{ $types[$log->auditable_type] ?? $log->auditable_type }}</span> <span class="num text-fg-3">#{{ $log->auditable_id }}</span></td>
                            <td class="num {{ $log->ip ? 'text-fg-2' : 'text-fg-3' }}">{{ $log->ip ?? 'Not recorded' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.partials.pager', ['page' => $logs, 'what' => 'entries'])
        @endif
    </div>
</x-app-shell>
