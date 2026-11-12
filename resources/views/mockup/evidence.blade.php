{{-- Contribution evidence (UC41 step 5, BR42): a printable page, opened from Export evidence on the project's Dashboard.
     Paper colours on purpose, whatever the app's theme; the browser's print dialog saves it as PDF. The real app renders it
     on the server (GET /projects/{project}/contribution/export?format=pdf); the mockup reads the table the Dashboard handed
     over. --}}
<!DOCTYPE html>
<html lang="en" class="bg-white">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contribution evidence{{ isset($evidence) ? ', '.$evidence['project'] : ' · '.config('app.name', 'Kairo') }}</title>
    @vite(['resources/css/app.css'])
    <style>
        body { background: #fff; color: #16181d; }
        @media print { .no-print { display: none !important } @page { margin: 16mm } }
    </style>
</head>
<body>
<main class="mx-auto max-w-[820px] px-6 py-10 text-[13px]" id="paper">
    <div class="no-print mb-8 flex items-center gap-3 rounded-md border border-[#d9dce3] bg-[#f5f6f8] px-4 py-3">
        <p class="flex-1 text-[#4b5060]">This page is made for printing. Choose “Save as PDF” in the print dialog to keep a file.</p>
        <button type="button" class="rounded-md bg-[#16181d] px-3 py-1.5 font-semibold text-white" onclick="print()">Print or save as PDF</button>
    </div>

    <p class="text-[12px] font-semibold uppercase tracking-wide text-[#6b7080]">Kairo · Contribution evidence</p>
    <h1 class="mt-1 text-[24px] font-semibold tracking-tight" data-f="project">{{ $evidence['project'] ?? 'Web Dev Group Project' }}</h1>
    <dl class="mt-3 grid grid-cols-[9rem_1fr] gap-y-1 text-[#4b5060]">
        <dt>Exported</dt><dd class="text-[#16181d]" data-f="at">{{ $evidence['at'] ?? '' }}</dd>
        <dt>Exported by</dt><dd class="text-[#16181d]" data-f="by">{{ $evidence['by'] ?? 'Minh Tran' }}</dd>
        <dt>Period</dt><dd class="text-[#16181d]">The whole project, from its start to the moment of export</dd>
    </dl>

    <table class="mt-6 w-full border-collapse text-left">
        <thead class="text-[12px] text-[#4b5060]">
            <tr class="border-y-2 border-[#16181d]">
                <th class="py-2 pr-3 font-semibold">Member</th>
                <th class="px-3 py-2 text-right font-semibold">Assigned</th>
                <th class="px-3 py-2 text-right font-semibold">Done</th>
                <th class="px-3 py-2 text-right font-semibold" data-f="pts-head">{{ isset($evidence) && ! $evidence['points'] ? 'Story points done (not used)' : 'Story points done' }}</th>
                <th class="px-3 py-2 text-right font-semibold">Updates</th>
                <th class="py-2 pl-3 text-right font-semibold">Comments</th>
            </tr>
        </thead>
        <tbody data-f="rows">
            @foreach ($evidence['rows'] ?? [] as $r)
                @php $td = 'border-b border-[#d9dce3] px-3 py-2 text-right tabular-nums'; @endphp
                <tr>
                    <td class="border-b border-[#d9dce3] py-2 pr-3">{{ $r['name'] }}@if ($r['former']) <span class="text-[#6b7080]">(former member)</span>@endif</td>
                    <td class="{{ $td }}">{{ $r['assigned'] }}</td>
                    <td class="{{ $td }}">{{ $r['done'] }}</td>
                    <td class="{{ $td }}">{{ $evidence['points'] ? $r['points'] : '–' }}</td>
                    <td class="{{ $td }}">{{ $r['updates'] }}</td>
                    <td class="{{ $td }} pr-0">{{ $r['comments'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-6 border-t border-[#d9dce3] pt-3 text-[12px] leading-relaxed text-[#4b5060]">
        <p><strong class="text-[#16181d]">Figures are calculated from the system's activity log.</strong> Assigned counts the tasks given to the person now (a reassigned task counts for its current assignee); Done, the ones of those that are complete; Updates, the changes they made to the project's tasks and pages (edits within 5 minutes count once); Comments, their comments, messages and replies still there. Kairo gives no score and no ranking.</p>
    </div>
</main>
@empty($evidence)
<script>
    (() => {
        let d = null;
        try { d = JSON.parse(localStorage.getItem('kairo.evidence')) } catch {}
        d ||= { project: 'Web Dev Group Project', by: 'Minh Tran', at: new Date().toISOString(), points: true, rows: [] };
        const $ = (f) => document.querySelector(`[data-f="${f}"]`);
        const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
        $('project').textContent = d.project;
        $('by').textContent = d.by;
        $('at').textContent = new Date(d.at).toLocaleString('en-GB', { dateStyle: 'long', timeStyle: 'short' });
        if (!d.points) $('pts-head').textContent = 'Story points done (not used)';
        const td = 'border-b border-[#d9dce3] px-3 py-2 text-right tabular-nums';
        $('rows').innerHTML = d.rows.map((r) => `<tr>
            <td class="border-b border-[#d9dce3] py-2 pr-3">${esc(r.name)}${r.former ? ' <span class="text-[#6b7080]">(former member)</span>' : ''}</td>
            <td class="${td}">${r.assigned}</td><td class="${td}">${r.done}</td><td class="${td}">${d.points ? r.points : '–'}</td>
            <td class="${td}">${r.updates}</td><td class="${td} pr-0">${r.comments}</td></tr>`).join('');
        document.title = 'Contribution evidence, ' + d.project;
    })();
</script>
@endempty
</body>
</html>
