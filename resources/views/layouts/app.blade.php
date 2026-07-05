<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'أنمي بايند') | AnimeBind</title>
    
    <!-- Google Arabic Fonts (Cairo & Tajawal) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS (Clean Monochrome Palette) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Cairo', 'Tajawal', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    
    <style>
        body {
            background-color: #0b0b0b;
            color: #e5e5e5;
        }
        /* Custom scrollbar for monochrome theme */
        ::-webkit-scrollbar {
            width: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #121212;
        }
        ::-webkit-scrollbar-thumb {
            background: #2f2f2f;
            border-radius: 3px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #444;
        }
    </style>
    @yield('styles')
</head>
<body class="font-sans antialiased">

    <!-- Centered Container -->
    <div class="max-w-4xl mx-auto min-h-screen flex flex-col px-4 border-x border-[#1a1a1a] bg-[#0f0f0f]">
        
        <!-- Header -->
        <header class="py-6 border-b border-[#1a1a1a] flex justify-between items-center">
            <a href="{{ route('home') }}" class="text-2xl font-bold tracking-wider text-white hover:text-gray-300 transition">
                ANIME<span class="text-gray-400">BIND</span>
            </a>
            <nav class="flex space-x-reverse space-x-4 text-sm font-medium">
                <a href="{{ route('home') }}" class="text-gray-400 hover:text-white transition">الرئيسية</a>
                <a href="{{ route('rankings') }}" class="text-gray-400 hover:text-white transition">الترتيب</a>
                <a href="{{ route('seasons') }}" class="text-gray-400 hover:text-white transition">المواسم</a>
                <a href="{{ route('news') }}" class="text-gray-400 hover:text-white transition">الأخبار</a>
                <a href="{{ route('recommendations') }}" class="text-gray-400 hover:text-white transition">التوصيات</a>
            </nav>
        </header>

        <!-- Main Content -->
        <main class="flex-grow py-8">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="py-6 border-t border-[#1a1a1a] text-center text-xs text-gray-500">
            &copy; {{ date('Y') }} أنمي بايند. جميع الحقوق محفوظة. البيانات مستخرجة بالكامل من التطبيق الأصلي.
        </footer>
        
    </div>

    @yield('scripts')
</body>
</html>
