@php
    $errors_ = [
        ['403', 'You do not have access to this', 'This project or task belongs to someone else, or your role is Viewer. Ask the project owner to change your role.', 'Back to Schedule', 'lock'],
        ['404', 'We could not find that', 'The page, task or calendar link does not exist anymore. If it was a calendar link, it may have been regenerated.', 'Back to Schedule', 'search'],
        ['419', 'This page expired', 'You were away for a while. Reload the page and try again; nothing was saved.', 'Reload the page', 'clock'],
        ['500', 'Something went wrong on our side', 'Your data is safe. Try again in a moment. If it keeps happening, tell the administrator the time it happened.', 'Try again', 'triangle-alert'],
    ];
@endphp
<x-shell title="Error pages" active="">
    <x-page-head title="Error pages" sub="What people see when something fails. No technical details are ever shown." />
    <div class="px-6 pb-10 grid grid-cols-2 gap-6 max-w-[1100px]">
        @foreach ($errors_ as [$code, $title, $text, $cta, $icon])
            <section class="rounded-lg border border-line bg-panel p-8 flex flex-col items-start gap-3" aria-label="Error {{ $code }}">
                <span class="grid place-items-center size-10 rounded-lg bg-raised text-fg-2"><x-icon :name="$icon" :size="20" /></span>
                <p class="text-[12px] font-bold tracking-wider text-fg-3 num">ERROR {{ $code }}</p>
                <h2 class="text-lg font-semibold tracking-tight">{{ $title }}</h2>
                <p class="text-fg-2 text-[13px] max-w-[46ch]">{{ $text }}</p>
                <x-btn variant="primary" class="mt-1" href="{{ url('/mockup/schedule') }}">{{ $cta }}</x-btn>
            </section>
        @endforeach
    </div>
</x-shell>
