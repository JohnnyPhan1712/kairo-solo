{{-- Lúc deploy (php artisan down): không có nút, trang tự hết khi up. --}}
<x-error-page code="503" icon="clock" title="Kairo is updating"
    text="This usually takes less than a minute. Reload the page shortly; nothing you saved is lost."
    :cta="null" href="" />
