{{-- Light mode (2026-11-26): đặt data-theme trước lần vẽ đầu. Lựa chọn lưu trên trình duyệt (kairo.theme = light|dark,
     không có = theo hệ điều hành); Settings › Display gọi window.kairoTheme() sau khi đổi. --}}
<script>(() => {
    const os = matchMedia('(prefers-color-scheme: light)');
    const apply = () => {
        let t = null;
        try { t = localStorage.getItem('kairo.theme') } catch {}
        document.documentElement.dataset.theme = t === 'light' || t === 'dark' ? t : (os.matches ? 'light' : 'dark');
    };
    apply();
    os.addEventListener('change', apply);
    addEventListener('storage', (e) => e.key === 'kairo.theme' && apply());
    window.kairoTheme = apply;
})()</script>
