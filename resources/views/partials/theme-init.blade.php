<script>
    (function () {
        var root = document.documentElement;

        try {
            var stored = localStorage.getItem('himasi-theme');
            var theme = stored === 'dark' || stored === 'light'
                ? stored
                : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

            root.setAttribute('data-bs-theme', theme);
        } catch (error) {
            root.setAttribute('data-bs-theme', 'light');
        }
    })();
</script>
