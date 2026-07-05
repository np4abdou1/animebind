<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'الرئيسية') | AnimeBind</title>
    <meta name="description" content="@yield('description', 'أنمي بايند - أرشيف الأنمي العربي')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@300;400;500;600;700&family=Readex+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite('resources/css/app.css')

    <script>
        (function(){var s=localStorage.getItem('animebind-theme');document.documentElement.setAttribute('data-theme',s||'dark')})();
    </script>

    @yield('styles')
</head>
<body class="font-body antialiased min-h-screen flex flex-col">

    <div class="max-w-7xl mx-auto w-full min-h-screen flex flex-col px-4 md:px-6 lg:px-8">

        <header class="py-3 border-b border-border flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="text-lg md:text-xl font-bold tracking-wider font-display shrink-0">
                <span class="text-accent-gradient">ANIME</span><span class="text-muted">BIND</span>
            </a>

            <div class="header-search hidden md:block">
                <form action="{{ route('search') }}" method="GET" role="search">
                    <input type="text" name="q" placeholder="ابحث عن أنمي..." aria-label="بحث">
                    <button type="submit" aria-label="بحث">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </button>
                </form>
            </div>

            <nav class="hidden lg:flex items-center gap-1">
                <a href="{{ route('home') }}" class="nav-link">الرئيسية</a>
                <a href="{{ route('rankings') }}" class="nav-link">الترتيب</a>
                <a href="{{ route('seasons') }}" class="nav-link">المواسم</a>
                <a href="{{ route('news') }}" class="nav-link">الأخبار</a>
                <a href="{{ route('recommendations') }}" class="nav-link">التوصيات</a>
            </nav>

            <div class="flex items-center gap-2">
                <button onclick="toggleTheme()" class="theme-toggle" aria-label="تبديل السمة">
                    <svg class="sun-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <svg class="moon-icon" fill="currentColor" viewBox="0 0 24 24"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/></svg>
                </button>
                <button onclick="toggleMobileMenu()" class="md:hidden theme-toggle" aria-label="القائمة">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </header>

        <div class="header-search md:hidden py-3 border-b border-border">
            <form action="{{ route('search') }}" method="GET" role="search">
                <input type="text" name="q" placeholder="ابحث عن أنمي..." aria-label="بحث">
                <button type="submit" aria-label="بحث">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </button>
            </form>
        </div>

        <nav id="mobile-nav" class="md:hidden hidden flex-col gap-1 py-3 border-b border-border">
            <a href="{{ route('home') }}" class="nav-link">الرئيسية</a>
            <a href="{{ route('rankings') }}" class="nav-link">الترتيب</a>
            <a href="{{ route('seasons') }}" class="nav-link">المواسم</a>
            <a href="{{ route('news') }}" class="nav-link">الأخبار</a>
            <a href="{{ route('recommendations') }}" class="nav-link">التوصيات</a>
        </nav>

        <div class="layout-grid py-6 md:py-8">
            <x-sidebar />

            <main>
                @yield('content')
            </main>
        </div>

        <footer class="mt-8 pt-8 pb-6 border-t border-border">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <div>
                    <a href="{{ route('home') }}" class="text-lg font-bold tracking-wider font-display">
                        <span class="text-accent-gradient">ANIME</span><span class="text-muted">BIND</span>
                    </a>
                    <p class="text-sm text-dim leading-relaxed mt-3">
                        أرشيف عربي شامل للأنمي. نوفر قاعدة بيانات متكاملة مع روابط المشاهدة والتقييمات والتوصيات.
                    </p>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-muted uppercase tracking-wider mb-3">التصفح</h4>
                    <ul class="space-y-1.5 text-sm">
                        <li><a href="{{ route('home') }}" class="text-dim hover:text-accent transition">الرئيسية</a></li>
                        <li><a href="{{ route('rankings') }}" class="text-dim hover:text-accent transition">الترتيب</a></li>
                        <li><a href="{{ route('seasons') }}" class="text-dim hover:text-accent transition">المواسم</a></li>
                        <li><a href="{{ route('news') }}" class="text-dim hover:text-accent transition">الأخبار</a></li>
                        <li><a href="{{ route('recommendations') }}" class="text-dim hover:text-accent transition">التوصيات</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-muted uppercase tracking-wider mb-3">الأقسام</h4>
                    <ul class="space-y-1.5 text-sm">
                        <li><a href="{{ route('rankings', ['type' => 'top_anime']) }}" class="text-dim hover:text-accent transition">الأعلى تقييماً</a></li>
                        <li><a href="{{ route('rankings', ['type' => 'top_currently_airing']) }}" class="text-dim hover:text-accent transition">الأكثر مشاهدة</a></li>
                        <li><a href="{{ route('rankings', ['type' => 'top_movie']) }}" class="text-dim hover:text-accent transition">أفضل الأفلام</a></li>
                        <li><a href="{{ route('seasons', ['season' => 'Summer', 'year' => date('Y')]) }}" class="text-dim hover:text-accent transition">الموسم الحالي</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-muted uppercase tracking-wider mb-3">معلومات</h4>
                    <ul class="space-y-1.5 text-sm">
                        <li class="text-dim flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 shrink-0 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            info@animebind.com
                        </li>
                        <li class="text-dim flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 shrink-0 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"/></svg>
                            @animebind
                        </li>
                    </ul>
                </div>
            </div>
            <div class="pt-4 border-t border-border flex flex-col sm:flex-row items-center justify-between gap-2">
                <p class="text-xs text-dim">&copy; {{ date('Y') }} <span class="text-accent-gradient font-semibold">AnimeBind</span></p>
                <a href="#" class="text-xs text-dim hover:text-accent transition flex items-center gap-1.5"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>العودة للأعلى</a>
            </div>
        </footer>
    </div>

    <script>
        function toggleTheme(){var h=document.documentElement,a=h.getAttribute('data-theme'),n=a==='dark'?'light':'dark';h.setAttribute('data-theme',n);localStorage.setItem('animebind-theme',n)}
        function toggleMobileMenu(){document.getElementById('mobile-nav').classList.toggle('hidden')}
    </script>
    @yield('scripts')
</body>
</html>
