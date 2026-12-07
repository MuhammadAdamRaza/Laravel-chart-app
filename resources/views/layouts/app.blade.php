<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'PulseChat' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
        if (localStorage.getItem('pulsechat_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif; }
        .chat-scroll { scrollbar-width: thin; scrollbar-color: rgba(148, 163, 184, 0.38) transparent; }
        .chat-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
        .chat-scroll::-webkit-scrollbar-track { background: transparent; }
        .chat-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.38); border-radius: 9999px; }
        .chat-scroll::-webkit-scrollbar-thumb:hover { background: rgba(100, 116, 139, 0.65); }
        .chat-wallpaper {
            background-color: #eef2f6;
            background-image:
                radial-gradient(at 0% 0%, rgba(16, 185, 129, 0.06) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(14, 165, 233, 0.05) 0px, transparent 50%),
                radial-gradient(rgba(15, 23, 42, 0.045) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 22px 22px;
        }
        .dark .chat-wallpaper {
            background-color: #0b1219;
            background-image:
                radial-gradient(at 0% 0%, rgba(16, 185, 129, 0.07) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(15, 23, 42, 0.5) 0px, transparent 50%),
                radial-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 22px 22px;
        }
        @keyframes bubbleIn {
            from { opacity: 0; transform: translateY(6px) scale(0.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .msg-animate { animation: bubbleIn 0.18s cubic-bezier(0.16, 1, 0.3, 1) both; }
        @keyframes modalPop {
            from { opacity: 0; transform: scale(0.96) translateY(6px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .modal-card { animation: modalPop 0.18s cubic-bezier(0.16, 1, 0.3, 1) both; }
        audio { border-radius: 9999px; }
    </style>
</head>
<body class="bg-slate-100 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased selection:bg-emerald-500/20">
    @yield('content')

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

            function withAs(urlStr) {
                if (!urlStr || urlStr.startsWith('#') || urlStr.startsWith('javascript:')) return urlStr;
                try {
                    const u = new URL(urlStr, window.location.origin);
                    if (u.origin !== window.location.origin) return urlStr;
                    if (u.pathname.startsWith('/accounts/switch/') || u.pathname === '/accounts/add') return urlStr;
                    if (!u.searchParams.has('as')) {
                        u.searchParams.set('as', tabUserId);
                    }
                    return u.pathname + u.search + u.hash;
                } catch (_) {
                    return urlStr;
                }
            }

            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('a[href]').forEach((a) => {
                    if (a.dataset.noTabAs !== undefined) return;
                    a.setAttribute('href', withAs(a.getAttribute('href')));
                });
                document.querySelectorAll('form[action]').forEach((f) => {
                    f.setAttribute('action', withAs(f.getAttribute('action')));
                });
            });
        })();
    </script>
    @endauth
</body>
</html>
