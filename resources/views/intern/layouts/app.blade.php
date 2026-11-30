<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Attendance Magangers')</title>

    <!-- PWA -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#F97316">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Attendance Magangers">
    <link rel="icon" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <script>
        (() => {
            try {
                const savedTheme = localStorage.getItem('attendance-magangers-theme');
                document.documentElement.dataset.theme = savedTheme || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            } catch (error) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>

    <style>
        :root {
            --orange: #F97316;
            --orange-dark: #EA580C;
            --orange-soft: #FFF7ED;
            --orange-border: #FED7AA;
            --cream: #FFFAF5;
            --white: #FFFFFF;
            --dark: #1E293B;
            --muted: #64748B;
            --border: #E8EDF3;
            --green: #16A34A;
            --shadow: 0 8px 28px rgba(15, 23, 42, .05);
        }

        @keyframes pageEnter { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }


        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            min-height: 100vh;
            background: radial-gradient(ellipse at 8% 0%, rgba(249, 115, 22, .055), transparent 32%), var(--cream);
            color: var(--dark);
            font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        button, a { -webkit-tap-highlight-color: transparent; }

        .app-shell { min-height: 100vh; }
        .app-header {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(255, 250, 245, .92);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(232, 237, 243, .85);
            animation: pageEnter .45s ease-out both;
        }
        .header-inner {
            width: min(100% - 36px, 1120px);
            min-height: 72px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            text-decoration: none;
            color: var(--dark);
            min-width: 0;
        }
        .brand-icon { width: 40px; height: 40px; object-fit: contain; border-radius: 12px; }
        .brand-name { font-size: 15px; font-weight: 800; letter-spacing: -.3px; }
        .brand-name span { color: var(--orange-dark); }
        .header-right { display: flex; align-items: center; gap: 12px; }
        .header-user { color: var(--muted); font-size: 12px; font-weight: 600; }
        .logout-form { margin: 0; }
        .logout-btn {
            border: 1px solid var(--border);
            background: white;
            color: #475569;
            border-radius: 11px;
            padding: 9px 12px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s ease;
        }
        .logout-btn:hover { border-color: #FECACA; color: #B91C1C; background: #FEF2F2; }

        .page-wrap { width: min(100% - 36px, 1120px); margin: 0 auto; padding: 28px 0 120px; }
        .page-heading { margin-bottom: 24px; animation: pageEnter .55s .04s ease-out both; }
        .page-heading h1 { font-size: clamp(22px, 3vw, 30px); letter-spacing: -.7px; font-weight: 800; }
        .page-heading p { color: var(--muted); font-size: 13px; line-height: 1.6; margin-top: 7px; }
        .page-content { min-width: 0; animation: pageEnter .6s .1s ease-out both; }

        /* Shared surface styles for child pages */
        .card, .panel {
            background: var(--white);
            border: 1px solid #F1F0ED;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }
        .btn-primary {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            border: 0; border-radius: 13px; background: var(--orange); color: white;
            padding: 13px 18px; font-weight: 750; font-size: 14px; text-decoration: none; cursor: pointer;
            transition: .2s ease;
        }
        .btn-primary:hover { background: var(--orange-dark); transform: translateY(-1px); }
        .muted { color: var(--muted); }

        /* Persistent bottom navigation */
        .bottom-nav-wrap {
            position: fixed;
            z-index: 100;
            bottom: 0; left: 0; right: 0;
            padding: 9px 12px calc(9px + env(safe-area-inset-bottom));
            background: rgba(255, 255, 255, .96);
            backdrop-filter: blur(16px);
            border-top: 1px solid #EEF2F6;
            box-shadow: 0 -8px 24px rgba(15, 23, 42, .045);
        }
        .bottom-nav {
            width: min(100%, 560px);
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            align-items: center;
            gap: 5px;
        }
        .nav-item {
            min-height: 54px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 5px;
            border-radius: 13px;
            text-decoration: none;
            color: #94A3B8;
            font-size: 10px;
            font-weight: 700;
            transition: color .22s, background .22s, transform .22s, box-shadow .22s;
        }
        .nav-item svg { width: 21px; height: 21px; stroke: currentColor; fill: none; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .nav-item:hover { background: #F8FAFC; color: #64748B; transform: translateY(-2px); }
        .nav-item.active { color: var(--orange-dark); background: var(--orange-soft); }
        .nav-item.active svg { stroke-width: 2.2; }
        .nav-item.nav-home.active { background: transparent; color: var(--orange-dark); }
        .nav-item.nav-home.active svg { width: 25px; height: 25px; }
        .app-footer { text-align: center; color: #94A3B8; font-size: 11px; padding: 24px 0 0; }

        @media (min-width: 768px) {
            .header-inner { min-height: 78px; }
            .page-wrap { padding-top: 36px; }
            .bottom-nav-wrap { padding-top: 10px; padding-bottom: 10px; }
            .bottom-nav { max-width: 640px; }
            .nav-item { min-height: 58px; font-size: 11px; }
        }
        @media (max-width: 480px) {
            .header-inner { width: calc(100% - 28px); min-height: 64px; }
            .brand-icon { width: 35px; height: 35px; }
            .brand-name { font-size: 14px; }
            .header-user { display: none; }
            .logout-btn { padding: 8px 10px; font-size: 11px; }
            .page-wrap { width: calc(100% - 28px); padding-top: 22px; padding-bottom: 115px; }
            .page-heading { margin-bottom: 19px; }
            .page-heading p { font-size: 12px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
        }
        /* Render destination pages immediately after each navigation. */
        *, *::before, *::after { animation: none !important; transition-duration: .01s !important; }
    </style>

    @stack('styles')
    <link rel="stylesheet" href="/css/theme.css">
    <script src="/js/theme.js" defer></script>
</head>
<body>
<div class="app-shell">
    <!-- APP HEADER -->
    <header class="app-header">
        <div class="header-inner">
            <a href="/intern/dashboard" class="brand" aria-label="Attendance Magangers - Beranda">
                <img src="/icons/icon-192.png" alt="" class="brand-icon">
                <div class="brand-name">Attendance <span>Magangers</span></div>
            </a>

            <div class="header-right">
                <button class="theme-toggle" type="button" data-theme-toggle aria-label="Aktifkan tema gelap" title="Aktifkan tema gelap"><span class="theme-toggle-icon" aria-hidden="true">&#9790;</span><span class="theme-toggle-label">Gelap</span></button>
                @auth('intern')
                    <span class="header-user">{{ Auth::guard('intern')->user()->name ?? 'Magangers' }}</span>
                @endauth
                <form action="{{ route('intern.logout') }}" method="POST" class="logout-form">
                    @csrf
                    <button type="submit" class="logout-btn" data-loading-label="Keluar...">Keluar ↗</button>
                </form>
            </div>
        </div>
    </header>


    <!-- PAGE CONTENT -->
    <main class="page-wrap">
        @hasSection('page_heading')
            <section class="page-heading">
                <h1>@yield('page_heading')</h1>
                @hasSection('page_description')
                    <p>@yield('page_description')</p>
                @endif
            </section>
        @endif


        <div class="page-content">
            @yield('content')
        </div>


        <footer class="app-footer">
            © {{ date('Y') }} Attendance Magangers
        </footer>
    </main>


    <!-- BOTTOM NAVIGATION -->
    <div class="bottom-nav-wrap">
        <nav class="bottom-nav" aria-label="Navigasi utama">
            <a href="{{ route('intern.schedule') }}" class="nav-item @if(request()->routeIs('intern.schedule')) active @endif" aria-label="Jadwal">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4M17 3v4M3 10h18M8 14h2M14 14h2M8 17h2"/></svg>
                <span>Jadwal</span>
            </a>
            <a href="{{ route('intern.dashboard') }}" class="nav-item nav-home @if(request()->is('intern/dashboard')) active @endif" aria-label="Beranda">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"/><path d="M5 9.5V20h14V9.5M9 20v-6h6v6"/></svg>
                <span>Beranda</span>
            </a>
            <a href="{{ route('intern.profile') }}" class="nav-item @if(request()->routeIs('intern.profile')) active @endif" aria-label="Profil">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.3 3.1-5 7-5s6.2 1.7 7 5"/></svg>
                <span>Profil</span>
            </a>
        </nav>
    </div>
</div>


@stack('scripts')
<script>
document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const button = event.submitter ?? form.querySelector('button[type="submit"]');
        if (!button) return;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        if (button.dataset.loadingLabel) button.textContent = button.dataset.loadingLabel;
    });
});
</script>
</body>
</html>
