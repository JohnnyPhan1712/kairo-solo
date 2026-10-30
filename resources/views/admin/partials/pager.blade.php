{{-- Phân trang của hai trang Admin; $page là LengthAwarePaginator đã withQueryString, $what là "accounts" hoặc "entries". --}}
@if ($page->total())
    <div class="mt-4 flex items-center justify-between text-[12px] text-fg-3">
        <span>Showing {{ $page->firstItem() }} to {{ $page->lastItem() }} of {{ $page->total() }} {{ $what }}</span>
        <nav class="flex items-center gap-2" aria-label="Pages"><span class="num">Page {{ $page->currentPage() }} of {{ $page->lastPage() }}</span>
            <x-btn size="sm" icon="chevron-left" :href="$page->previousPageUrl()" :disabled="! $page->previousPageUrl()">Previous</x-btn>
            <x-btn size="sm" :href="$page->nextPageUrl()" :disabled="! $page->nextPageUrl()">Next</x-btn></nav>
    </div>
@endif
