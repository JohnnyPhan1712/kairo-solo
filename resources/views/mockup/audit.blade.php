@php use App\Support\MockData; @endphp
<x-shell title="Admin: audit log" active="audit">
    <x-page-head title="Audit log" sub="Who did what and when. Entries can be read but never edited." />
    <div class="px-6 pb-8">
        <div class="flex items-center gap-2 mb-3">
            <select class="input w-44" aria-label="User"><option>All users</option>@foreach (['Minh Tran', 'Lan Pham', 'Admin Ops'] as $n)<option>{{ $n }}</option>@endforeach</select>
            <select class="input w-52" aria-label="Action"><option>All actions</option><option>task.created</option><option>task.completed</option><option>time_block.created</option><option>calendar_source.synced</option><option>member.role_changed</option><option>user.locked</option></select>
            <x-btn icon="download" class="ml-auto">Export</x-btn>
        </div>
        <table class="tbl">
            <thead><tr><th class="w-40">When</th><th class="w-40">User</th><th class="w-60">Action</th><th>Subject</th></tr></thead>
            <tbody>
                @foreach (MockData::audit() as $a)
                    <tr>
                        <td class="num text-fg-2">{{ $a['at'] }}</td>
                        <td>{{ $a['user'] }}</td>
                        <td><span class="badge">{{ $a['action'] }}</span></td>
                        <td class="text-fg-2">{{ $a['subject'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4 flex items-center justify-between text-[12px] text-fg-3"><span>Showing 1 to 8 of 214 entries</span><div class="flex gap-1.5"><x-btn size="sm" disabled>Previous</x-btn><x-btn size="sm">Next</x-btn></div></div>
    </div>
</x-shell>
