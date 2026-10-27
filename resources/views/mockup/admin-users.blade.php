@php use App\Support\MockData; @endphp
<x-shell title="Admin: users" active="admin-users">
    <x-page-head title="Users" sub="Manage accounts. Administrators cannot read anyone's tasks." />
    <div class="px-6 pb-8">
        <div class="flex items-center gap-2 mb-3">
            <div class="relative"><x-icon name="search" :size="14" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-fg-3" /><input class="input w-64 pl-8" placeholder="Search name or email" aria-label="Search users"></div>
            <select class="input w-36" aria-label="Role"><option>All roles</option><option>User</option><option>Admin</option></select>
            <select class="input w-36" aria-label="Status"><option>All accounts</option><option>Active</option><option>Locked</option></select>
        </div>
        <table class="tbl">
            <thead><tr><th>User</th><th>Role</th><th>Projects</th><th>Last sign-in</th><th>Status</th><th class="w-32"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach (MockData::adminUsers() as $u)
                    <tr>
                        <td><div class="flex items-center gap-2.5"><x-avatar :name="$u['name']" :size="28" /><div><p class="font-semibold">{{ $u['name'] }}</p><p class="text-[12px] text-fg-3">{{ $u['email'] }}</p></div></div></td>
                        <td><span class="badge {{ $u['role'] === 'admin' ? 'badge-accent' : '' }}">{{ ucfirst($u['role']) }}</span></td>
                        <td class="num text-fg-2">{{ $u['projects'] }}</td>
                        <td class="num text-fg-2">{{ $u['last'] }}</td>
                        <td>@if ($u['locked'])<span class="badge badge-danger"><x-icon name="lock" :size="12" />Locked</span>@else<span class="badge badge-ok">Active</span>@endif</td>
                        <td class="text-right">@if ($u['role'] !== 'admin')<x-btn size="sm" :variant="$u['locked'] ? 'default' : 'danger'" :icon="$u['locked'] ? 'check' : 'lock'">{{ $u['locked'] ? 'Unlock' : 'Lock' }}</x-btn>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="mt-4 flex items-start gap-2 text-[12px] text-fg-3"><x-icon name="info" :size="14" class="mt-px" />A locked account cannot sign in, and emails sent to its Inbox address are ignored.</p>
    </div>
</x-shell>
