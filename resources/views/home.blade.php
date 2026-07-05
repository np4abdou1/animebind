@extends('layouts.app')

@section('title', 'الرئيسية')

@section('content')
    <!-- Search Bar & Filters -->
    <div class="mb-10 bg-[#141414] p-6 rounded-lg border border-[#222]">
        <h2 class="text-lg font-bold mb-4 text-white">بحث متقدم في الأرشيف</h2>
        <form action="{{ route('search') }}" method="GET" class="space-y-4">
            <div class="flex flex-col md:flex-row gap-3">
                <input type="text" name="q" placeholder="ابحث عن أنمي بالاسم العربي أو الإنجليزي..." 
                       class="flex-grow bg-[#0b0b0b] border border-[#2c2c2c] px-4 py-2 rounded text-white text-sm focus:outline-none focus:border-gray-500">
                <button type="submit" class="bg-white text-black px-6 py-2 rounded font-bold hover:bg-gray-200 transition text-sm">
                    بحث
                </button>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <select name="genre" class="bg-[#0b0b0b] border border-[#2c2c2c] p-2 rounded text-sm text-gray-300 focus:outline-none">
                    <option value="">كل التصانيف</option>
                    @foreach($genres as $genre)
                        <option value="{{ $genre->id }}">{{ $genre->name }}</option>
                    @endforeach
                </select>

                <select name="year" class="bg-[#0b0b0b] border border-[#2c2c2c] p-2 rounded text-sm text-gray-300 focus:outline-none">
                    <option value="">كل السنوات</option>
                    @foreach($years as $year)
                        <option value="{{ $year->name }}">{{ $year->name }}</option>
                    @endforeach
                </select>

                <select name="studio" class="bg-[#0b0b0b] border border-[#2c2c2c] p-2 rounded text-sm text-gray-300 focus:outline-none">
                    <option value="">كل الأستوديوهات</option>
                    @foreach($studios as $studio)
                        <option value="{{ $studio->id }}">{{ $studio->name }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <!-- Main Grid (Latest Episodes & Sidebar) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Latest Episodes (Left 2 Columns) -->
        <div class="lg:col-span-2">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold text-white tracking-wide border-r-4 border-white pr-3">آخر الحلقات المضافة</h3>
            </div>
            
            <div class="grid grid-cols-2 sm:grid-cols-2 gap-4">
                @foreach($latestEpisodes as $ep)
                    <div class="bg-[#121212] border border-[#1c1c1c] rounded overflow-hidden hover:border-gray-500 transition group flex flex-col">
                        <div class="relative aspect-video bg-black overflow-hidden">
                            <img src="{{ $ep->anime_cover_image_url }}" alt="{{ $ep->anime_name }}" 
                                 class="w-full h-full object-cover opacity-80 group-hover:opacity-100 transition duration-300">
                            <div class="absolute bottom-2 right-2 bg-black bg-opacity-80 px-2 py-1 rounded text-xs font-semibold text-white">
                                {{ $ep->episode_name }}
                            </div>
                        </div>
                        <div class="p-3 flex-grow flex flex-col justify-between">
                            <h4 class="text-sm font-semibold text-white line-clamp-1 group-hover:text-gray-300 transition">
                                {{ $ep->anime_name }}
                            </h4>
                            <a href="{{ route('episode.show', $ep->episode_id) }}" 
                               class="mt-3 block text-center text-xs bg-[#222] hover:bg-white hover:text-black transition text-gray-300 py-1.5 rounded font-bold">
                                مشاهدة الآن
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Sidebar: Top Rated (Right Column) -->
        <div>
            <h3 class="text-xl font-bold text-white mb-6 tracking-wide border-r-4 border-gray-500 pr-3">الأعلى تقييماً</h3>
            <div class="space-y-4">
                @foreach($topAnime as $index => $anime)
                    <a href="{{ route('anime.show', $anime->anime_id) }}" class="flex items-center gap-3 p-2 rounded hover:bg-[#121212] transition group border border-transparent hover:border-[#222]">
                        <span class="text-lg font-bold text-gray-500 group-hover:text-white transition w-6 text-center">
                            {{ $index + 1 }}
                        </span>
                        <img src="{{ $anime->anime_cover_image_url }}" alt="{{ $anime->anime_name }}" class="w-12 h-16 object-cover rounded bg-black">
                        <div>
                            <h4 class="text-sm font-semibold text-white line-clamp-1">{{ $anime->anime_name }}</h4>
                            <p class="text-xs text-gray-500 mt-1">★ {{ $anime->anime_rating }} / 10</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

    </div>
@endsection
