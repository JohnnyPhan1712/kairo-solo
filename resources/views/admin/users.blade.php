{{-- Admin → Users (UC42, BR43). Lọc là form GET, khóa là PATCH /admin/users/{user}, Create user là POST /admin/users
     (dùng nội bộ, rà soát S3: quản trị viên cấp tài khoản với mật khẩu tạm). --}}
@php $filtering = collect($filters)->filter()->isNotEmpty(); @endphp
<x-app-shell title="Admin: users" active="admin-users">
    @include('admin.partials.console-tabs', ['active' => 'admin-users'])
    @php $creating = $errors->hasAny(['name', 'email', 'password']); @endphp
    <div x-data="{ creating: @js($creating) }">
    {{-- Không tiêu đề "Users" (đã có tab); Create user nằm cuối hàng lọc --}}
    <div class="flex justify-end px-6 pt-5" x-show="!creating"><x-btn variant="primary" icon="plus" @click="creating = true; $nextTick(() => $refs.newName.focus())">Create user</x-btn></div>
    <form method="POST" action="{{ url('/admin/users') }}" x-show="creating" @unless ($creating) x-cloak @endunless class="mx-6 mt-5 max-w-[760px] rounded-md border border-line bg-panel p-4" aria-labelledby="new-user-title">
        @csrf
        <h2 id="new-user-title" class="text-[14px] font-semibold">New account</h2>
        <p class="mt-1 text-[12px] text-fg-3">Share the email and temporary password with the person. They can change the password in Settings › Account.</p>
        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <x-field label="Name" for="nu-name" required :error="$errors->first('name')"><input id="nu-name" x-ref="newName" name="name" class="input w-full" value="{{ old('name') }}" maxlength="255" required autocomplete="off"></x-field>
            <x-field label="Email" for="nu-email" required :error="$errors->first('email')"><input id="nu-email" name="email" type="email" class="input w-full" value="{{ old('email') }}" maxlength="255" required autocomplete="off"></x-field>
            <x-field label="Temporary password" for="nu-pass" required :error="$errors->first('password')"><input id="nu-pass" name="password" type="text" class="input w-full" minlength="8" required autocomplete="new-password"></x-field>
        </div>
        <div class="mt-3 flex gap-2">
            <x-btn variant="primary" type="submit" size="sm">Create account</x-btn>
            <x-btn variant="quiet" size="sm" @click="creating = false">Cancel</x-btn>
        </div>
    </form>
    </div>
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    @if ($errors->has('is_locked'))
        <div x-data x-init="$dispatch('app-toast', { kind: 'error', text: @js($errors->first('is_locked')) })"></div>
    @endif
    <div class="px-6 pb-8">
        <form method="GET" action="{{ route('admin.users') }}" class="flex items-center gap-2 mb-3" role="search">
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
            <x-btn type="submit" size="sm">Search</x-btn>
            @if ($filtering)<x-btn variant="quiet" :href="route('admin.users')">Clear filters</x-btn>@endif
        </form>

        @if ($users->isEmpty())
            <p class="py-12 text-center text-[13px] text-fg-3">No accounts match these filters.</p>
        @else
            <table class="tbl">
                <thead><tr><th>User</th><th>Role</th><th>Projects</th><th>Joined</th><th>Status</th><th class="w-32"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td><div class="flex items-center gap-2.5"><x-avatar :name="$u->name" :size="28" /><div><p class="font-semibold">{{ $u->name }}@if ($u->is(auth()->user())) <span class="text-fg-3 font-normal">(you)</span>@endif</p><p class="text-[12px] text-fg-3">{{ $u->email }}</p></div></div></td>
                            <td><span class="badge {{ $u->isAdmin() ? 'badge-accent' : '' }}">{{ ucfirst($u->role) }}</span></td>
                            <td class="num text-fg-2">{{ $u->memberships_count }}</td>
                            <td class="num text-fg-2">{{ $u->created_at->tz(auth()->user()->timezone)->format('M j, Y') }}</td>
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
                    @endforeach
                </tbody>
            </table>
            @include('admin.partials.pager', ['page' => $users, 'what' => 'accounts'])
        @endif
        <p class="mt-4 flex items-start gap-2 text-[12px] text-fg-3"><x-icon name="info" :size="14" class="mt-px" />A locked account cannot sign in, and emails sent to its Inbox address are ignored.</p>
    </div>
</x-app-shell>
