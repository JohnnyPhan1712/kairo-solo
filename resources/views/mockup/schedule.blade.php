@php use App\Support\MockData; @endphp
<x-shell title="Schedule" active="schedule">
    @include('mockup._planner', ['view' => request('view', 'day')])
    <x-slot:panel><x-detail-panel :tasks="MockData::tasks()" /></x-slot:panel>
</x-shell>
