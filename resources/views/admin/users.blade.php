{{-- Admin → Users (UC16.01, BR16.03). Lọc là form GET, khóa là PATCH /admin/users/{user}, Create user là POST /admin/users
     (dùng nội bộ, rà soát S3; 2026-11-21: chỉ tên + email, mật khẩu tự sinh gửi qua email, lần đầu phải đổi).
     Người duyệt timesheet (BR07.05): hộp chọn chung, PUT /admin/users/{user}/reviewer. --}}
@php $filtering = collect($filters)->filter()->isNotEmpty(); @endphp
<x-app-shell title="Admin: users" active="admin-users">
    @include('admin.partials.console-tabs', ['active' => 'admin-users'])
    @php $creating = $errors->hasAny(['name', 'email']); @endphp
    <div x-data="{ creating: @js($creating), pick: null }">
    <form method="POST" action="{{ url('/admin/users') }}" x-show="creating" @unless ($creating) x-cloak @endunless class="mx-6 mt-5 max-w-[760px] rounded-md border border-line bg-panel p-4" aria-labelledby="new-user-title">
        @csrf
        <h2 id="new-user-title" class="text-[14px] font-semibold">New account</h2>
        <p class="mt-1 text-[12px] text-fg-3">Kairo makes a password and emails the sign-in details to this address. On first sign-in they choose their own password.</p>
        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <x-field label="Name" for="nu-name" required :error="$errors->first('name')"><input id="nu-name" x-ref="newName" name="name" class="input w-full" value="{{ old('name') }}" maxlength="255" required autocomplete="off"></x-field>
            <x-field label="Email" for="nu-email" required :error="$errors->first('email')"><input id="nu-email" name="email" type="email" class="input w-full" value="{{ old('email') }}" maxlength="255" required autocomplete="off"></x-field>
        </div>
        <div class="mt-3 flex gap-2">
            <x-btn variant="primary" type="submit" size="sm">Create account</x-btn>
            <x-btn variant="quiet" size="sm" @click="creating = false">Cancel</x-btn>
        </div>
    </form>
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    @if ($errors->hasAny(['is_locked', 'user_id', 'reviewer_id']))
        <div x-data x-init="$dispatch('app-toast', { kind: 'error', text: @js($errors->first('is_locked') ?: $errors->first('user_id') ?: $errors->first('reviewer_id')) })"></div>
    @endif
    <div class="px-6 pt-5 pb-8">
        {{-- Không tiêu đề "Users" (đã có tab); Create user nằm cuối hàng lọc --}}
        <div class="flex items-center gap-2 mb-3">
        <form method="GET" action="{{ route('admin.users') }}" class="flex items-center gap-2" role="search">
            <div class="relative"><x-icon name="search" :size="14" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-fg-3" /><input name="q" value="{{ $filters['q'] ?? '' }}" class="input w-64 pl-8" placeholder="Search name or email" aria-label="Search users" maxlength="100"></div>
            <select name="role" class="input w-36" aria-label="Role" onchange="this.form.requestSubmit()">
                <option value="">All roles</option>
                <option value="user" @selected(($filters['role'] ?? '') === 'user')>User</option>
                <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>Admin</option>
            </select>
            <select name="status" class="input w-36" aria-label="Status" onchange="this.form.requestSubmit()">
                <option value="">All accounts</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                <option value="locked" @selected(($filters['status'] ?? '') === 'locked')>Locked</option>
            </select>
            @if ($filtering)<x-btn variant="quiet" :href="route('admin.users')">Clear filters</x-btn>@endif
        </form>
        <x-btn variant="primary" icon="plus" class="ml-auto" x-show="!creating" @click="creating = true; $nextTick(() => $refs.newName.focus())">Create user</x-btn>
        </div>

        @if ($users->isEmpty())
            <p class="py-12 text-center text-[13px] text-fg-3">No accounts match these filters.</p>
        @else
            <div class="max-lg:overflow-x-auto"><table class="tbl">
                <thead><tr><th>User</th><th>Role</th><th>Projects</th><th>Joined</th><th>Timesheet reviewer</th><th>Status</th><th class="w-32"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td><div class="flex items-center gap-2.5"><x-avatar :name="$u->name" :size="28" /><div><p class="font-semibold">{{ $u->name }}@if ($u->is(auth()->user())) <span class="text-fg-3 font-normal">(you)</span>@endif</p><p class="text-[12px] text-fg-3">{{ $u->email }}</p></div></div></td>
                            <td><span class="badge {{ $u->isAdmin() ? 'badge-accent' : '' }}">{{ ucfirst($u->role) }}</span></td>
                            <td class="num text-fg-2">{{ $u->memberships_count }}</td>
                            <td class="num text-fg-2">{{ $u->created_at->tz(auth()->user()->timezone)->format('M j, Y') }}</td>
                            <td><button type="button" class="-ml-2 flex max-w-48 items-center gap-2 rounded-md px-2 py-1 text-left hover:bg-hover" aria-haspopup="dialog" aria-label="Timesheet reviewer of {{ $u->name }}: {{ $u->timesheetReviewer->name ?? 'project owners' }}"
                                        @click="pick = { id: {{ $u->id }}, name: @js($u->name), reviewer: '{{ $u->timesheetReviewer?->id }}' }">
                                    @if ($u->timesheetReviewer)<x-avatar :name="$u->timesheetReviewer->name" :size="20" /><span class="truncate">{{ $u->timesheetReviewer->name }}</span>@else<span class="text-fg-3">Project owners</span>@endif
                                </button></td>
                            <td>@if ($u->is_locked)<span class="badge badge-danger"><x-icon name="lock" :size="12" />Locked</span>@else<span class="badge badge-ok">Active</span>@endif</td>
                            <td class="text-right">
                                @unless ($u->is(auth()->user()))
                                    <form method="POST" action="{{ url('/admin/users/'.$u->id) }}" x-data
                                          @if (! $u->is_locked) @submit="confirm(@js('Lock '.$u->name.'? They are signed out now and cannot sign in until you unlock the account.')) || $event.preventDefault()" @endif>
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_locked" value="{{ $u->is_locked ? 0 : 1 }}">
                                        <x-btn type="submit" size="sm" :variant="$u->is_locked ? 'default' : 'danger'" :icon="$u->is_locked ? 'check' : 'lock'">{{ $u->is_locked ? 'Unlock' : 'Lock' }}</x-btn>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                        @if ($u->is_locked && $u->memberships->isNotEmpty())
                            <tr>
                                <td colspan="7" class="!pt-0">
                                    <div class="ml-[38px] flex max-w-[640px] flex-col gap-2 rounded-md border border-line bg-panel p-3">
                                        <p class="text-[12px] text-fg-2">This locked account still owns {{ $u->memberships->count() === 1 ? 'a project' : $u->memberships->count().' projects' }}. Make one of the Editors the owner.</p>
                                        @foreach ($u->memberships as $m)
                                            <form method="POST" action="{{ url("/admin/projects/{$m->project_id}/owner") }}" class="flex items-center gap-2">
                                                @csrf
                                                @method('PUT')
                                                <span class="min-w-0 flex-1 truncate text-[13px] font-semibold">{{ $m->project->name }}</span>
                                                @if ($m->project->members->isEmpty())
                                                    <span class="text-[12px] text-fg-3">No active Editor to take over</span>
                                                @else
                                                    <select name="user_id" class="input w-48" aria-label="New owner of {{ $m->project->name }}" required>
                                                        <option value="">Choose a new owner</option>
                                                        @foreach ($m->project->members->sortBy('user.name') as $e)<option value="{{ $e->user_id }}">{{ $e->user->name }}</option>@endforeach
                                                    </select>
                                                    <x-btn type="submit" size="sm" icon="key-round">Make owner</x-btn>
                                                @endif
                                            </form>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table></div>
            @include('admin.partials.pager', ['page' => $users, 'what' => 'accounts'])
        @endif
        <p class="mt-4 flex items-start gap-2 text-[12px] text-fg-3"><x-icon name="info" :size="14" class="mt-px" />A locked account cannot sign in, and emails sent to its Inbox address are ignored.</p>
    </div>
    <template x-if="pick">
        <div class="fixed inset-0 z-[55] grid grid-cols-1 place-items-center bg-black/60 p-4" @mousedown.self="pick = null" @keydown.escape.window.stop="pick = null">
            <form method="POST" :action="'/admin/users/' + pick.id + '/reviewer'" role="dialog" aria-modal="true" aria-labelledby="ts-reviewer" class="panel-slide w-[440px] max-w-full rounded-xl border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
                @csrf
                @method('PUT')
                <div class="flex items-center border-b border-line px-6 py-4">
                    <h2 id="ts-reviewer" class="text-[18px] font-semibold">Timesheet management</h2>
                    <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="pick = null" aria-label="Close"><x-icon name="x" :size="16" /></button>
                </div>
                <div class="px-6 py-5 text-[13px]">
                    <label class="flex flex-col gap-1.5"><span class="font-semibold text-fg-2" x-text="'Reviewer of ' + pick.name"></span>
                        <select name="reviewer_id" class="input h-9" x-init="$nextTick(() => $el.focus())">
                            <option value="" :selected="!pick.reviewer">Project owners</option>
                            @foreach ($reviewers as $r)<template x-if="pick.id !== {{ $r->id }}"><option value="{{ $r->id }}" :selected="pick.reviewer === '{{ $r->id }}'">{{ $r->name }} ({{ $r->email }})</option></template>
                            @endforeach
                        </select></label>
                    <p class="mt-3 text-fg-3">The reviewer sees the hours of the whole week and approves or rejects it. On projects they are not in, they only see the project name and the hours. Project owners keep seeing the time on their projects.</p>
                </div>
                <div class="flex justify-end gap-2 border-t border-line px-6 py-4">
                    <x-btn @click="pick = null">Cancel</x-btn>
                    <x-btn variant="primary" type="submit">Save</x-btn>
                </div>
            </form>
        </div>
    </template>
    </div>
</x-app-shell>
