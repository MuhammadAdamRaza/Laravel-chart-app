<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title inertia>PulseChat</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        if (localStorage.getItem('pulsechat_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="bg-slate-100 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased selection:bg-emerald-500/20">
    @inertia

    @auth
    <script>
        (function () {
            const params = new URLSearchParams(window.location.search);
            const urlAs = params.get('as');
            const tabUserId = urlAs || sessionStorage.getItem('pulsechat_as') || '{{ auth()->id() }}';
            if (!tabUserId) return;
            sessionStorage.setItem('pulsechat_as', tabUserId);

            if (!urlAs && tabUserId !== '{{ auth()->id() }}') {
                const u = new URL(window.location.href);
                u.searchParams.set('as', tabUserId);
                window.location.replace(u.toString());
                return;
            }

            const origFetch = window.fetch;
            window.fetch = function (input, init = {}) {
                const headers = new Headers(init.headers || {});
                if (!headers.has('X-Tab-User')) {
                    headers.set('X-Tab-User', tabUserId);
                }
                return origFetch(input, { ...init, headers });
            };
        })();
    </script>
    @endauth
</body>
</html>
