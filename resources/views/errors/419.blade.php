{{-- Form hết hạn CSRF: quay lại trang chứa form để tải lại (trang hiện tại là địa chỉ POST). --}}
<x-error-page code="419" icon="clock" title="This page expired"
    text="You were away for a while. Reload the page and try again; nothing was saved."
    cta="Reload the page" :href="url()->previous(url('/'))" />
