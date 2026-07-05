@extends('layouts.app')

@section('title', 'ترتيب الأنمي')

@section('content')
    <h1 class="text-2xl font-bold text-white mb-6 border-r-4 border-white pr-3">ترتيب أنمي بايند</h1>

    <!-- Sub-navigation Tabs -->
    <div class="mb-8 border-b border-[#222] flex flex-wrap gap-2 pb-px text-sm">
        <a href="{{ route('rankings', ['type' => 'top_anime']) }}" 
           class="px-4 py-2 border-b-2 font-medium {{ $type === 'top_anime' ? 'border-white text-white' : 'border-transparent text-gray-500 hover:text-white' }}">
            تقييم التطبيق
        </a>
        <a href="{{ route('rankings', ['type' => 'top_anime_mal']) }}" 
           class="px-4 py-2 border-b-2 font-medium {{ $type === 'top_anime_mal' ? 'border-white text-white' : 'border-transparent text-gray-500 hover:text-white' }}">
            تقييم MAL العالمي
        </a>
        <a href="{{ route('rankings', ['type' => 'top_currently_airing']) }}" 
           class="px-4 py-2 border-b-2 font-medium {{ $type === 'top_currently_airing' ? 'border-white text-white' : 'border-transparent text-gray-500 hover:text-white' }}">
            الأكثر شعبية المستمر
        </a>
        <a href="{{ route('rankings', ['type' => 'top_movie']) }}" 
           class="px-4 py-2 border-b-2 font-medium {{ $type === 'top_movie' ? 'border-white text-white' : 'border-transparent text-gray-500 hover:text-white' }}">
            أفلام
        </a>
        <a href="{{ route('rankings', ['type' => 'top_upcoming']) }}" 
           class="px-4 py-2 border-b-2 font-medium {{ $type === 'top_upcoming' ? 'border-white text-white' : 'border-transparent text-gray-500 hover:text-white' }}">
            القادم قريباً
        </a>
    </div>

    <!-- Listings -->
    <div class="space-y-4 mb-8">
        @foreach($animes as $index => $anime)
            <div class="bg-[#121212] border border-[#1c1c1c] p-4 rounded-lg flex items-center justify-between hover:border-gray-500 transition">
                <div class="flex items-center gap-4">
                    <span class="text-xl font-bold text-gray-600 w-8 text-center">
                        {{ $anime->rank_position }}
                    </span>
                    <a href="{{ route('anime.show', $anime->anime_id) }}" class="flex-shrink-0 w-12 h-16 bg-black rounded overflow-hidden">
                        <img src="{{ $anime->anime_cover_image_url }}" alt="{{ $anime->anime_name }}" class="w-full h-full object-cover">
                    </a>
                    <div>
                        <a href="{{ route('anime.show', $anime->anime_id) }}" class="text-sm font-semibold text-white hover:text-gray-300 transition">
                            {{ $anime->anime_name }}
                        </a>
                        <div class="flex gap-4 text-xs text-gray-500 mt-2">
                            <span>{{ $anime->anime_type }}</span>
                            <span>{{ $anime->anime_season }} {{ $anime->anime_release_year }}</span>
                        </div>
                    </div>
                </div>
                
                <div class="text-left font-bold text-white text-sm">
                    ★ {{ $anime->anime_rating }} / 10
                </div>
            </div>
        @endforeach
    </div>

    <!-- Pagination -->
    <div class="flex justify-center">
        {{ $animes->appends(request()->query())->links('pagination::tailwind') }}
    </div>
@endsection
