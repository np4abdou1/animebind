@extends('layouts.app')

@section('title', 'نتائج البحث')

@section('content')
    <h1 class="text-2xl font-bold text-white mb-6 border-r-4 border-white pr-3">نتائج البحث في الأرشيف</h1>

    @if($animes->isEmpty())
        <div class="text-center py-12 bg-[#121212] rounded-lg border border-[#222]">
            <span class="text-4xl">🔍</span>
            <h3 class="text-md font-bold text-white mt-3">لم يتم العثور على نتائج</h3>
            <p class="text-xs text-gray-500 mt-1">تأكد من كتابة اسم الأنمي بشكل صحيح أو تغيير معايير البحث.</p>
            <a href="{{ route('home') }}" class="mt-4 inline-block text-xs bg-white text-black font-bold px-4 py-2 rounded hover:bg-gray-200 transition">
                العودة للرئيسية
            </a>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
            @foreach($animes as $anime)
                <a href="{{ route('anime.show', $anime->anime_id) }}" class="group bg-[#121212] border border-[#1c1c1c] hover:border-gray-500 rounded overflow-hidden flex flex-col transition">
                    <div class="aspect-[3/4] bg-black overflow-hidden relative">
                        <img src="{{ $anime->anime_cover_image_url }}" alt="{{ $anime->anime_name }}" 
                             class="w-full h-full object-cover opacity-80 group-hover:opacity-100 transition duration-300">
                        <div class="absolute top-2 right-2 bg-black bg-opacity-80 px-2 py-0.5 rounded text-[10px] text-white">
                            {{ $anime->anime_type }}
                        </div>
                    </div>
                    <div class="p-3 flex-grow flex flex-col justify-between">
                        <h4 class="text-sm font-semibold text-white line-clamp-2 group-hover:text-gray-300 transition">
                            {{ $anime->anime_name }}
                        </h4>
                        <span class="text-xs text-gray-500 mt-2 block">★ {{ $anime->anime_rating }} / 10</span>
                    </div>
                </a>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-8 flex justify-center">
            {{ $animes->appends(request()->query())->links('pagination::tailwind') }}
        </div>
    @endif
@endsection
