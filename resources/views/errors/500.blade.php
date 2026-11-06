<x-error-page code="500" icon="triangle-alert" title="Something went wrong on our side"
    text="Your data is safe. Try again in a moment. If it keeps happening, tell the administrator the time it happened."
    cta="Try again" :href="request()->isMethod('get') ? url()->full() : url()->previous(url('/'))" />
