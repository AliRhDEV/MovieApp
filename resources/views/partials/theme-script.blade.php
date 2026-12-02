{{-- Applies the theme before the first paint, so there is no flash (S3-32 FR-2, NFR-2: inline, under 1 KB).
     Members: the server already set data-theme; keep a copy for the offline page. Guests: the browser's choice.
     The Midnight palette is a browser-only choice (data-palette): it is not saved to the account. --}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var root = document.documentElement;
        root.classList.add('js');
        try {
            if (localStorage.getItem('palette') === 'midnight') {
                root.setAttribute('data-palette', 'midnight');
            }
            var account = root.getAttribute('data-theme-account');
            if (account) {
                localStorage.setItem('theme', account);
                return;
            }
            var theme = localStorage.getItem('theme');
            if (theme === 'light' || theme === 'dark') {
                root.setAttribute('data-theme', theme);
            }
        } catch (e) {}
    })();
</script>
