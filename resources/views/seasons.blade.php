@extends('layouts.app')

@section('title', 'أرشيف المواسم')

@section('content')
    <h1 class="text-2xl font-bold text-white mb-6 border-r-4 border-white pr-3">مواسم الأنمي</h1>

    <!-- Season Filters Form -->
    <div class="mb-8 bg-[#141414] p-4 rounded-lg border border-[#222]">
        <form action="{{ route('seasons') }}" method="GET" class="flex flex-col sm:flex-row gap-4 items-center justify-between">
            <div class="flex gap-3 w-full sm:w-auto">
                <select name="season" class="bg-[#0b0b0b] border border-[#2c2c2c] p-2 rounded text-sm text-gray-300 focus:outline-none flex-grow sm:flex-grow-0">
                    @foreach($seasons as $s)
                        <option value="{{ $s }}" {{ $season === $s ? 'selected' : '' }}>{{ $s }}</option>
                    @endforeach
                </select>

                <select name="year" class="bg-[#0b0b0b] border border-[#2c2c2c] p-2 rounded text-sm text-gray-300 focus:outline-none flex-grow sm:flex-grow-0">
                    @foreach($years as $y)
                        <option value="{{ $y->name }}" {{ $year === $y->name ? 'selected' : '' }}>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            
            <button type="submit" class="w-full sm:w-auto bg-white text-black px-6 py-2 rounded font-bold hover:bg-gray-200 transition text-sm">
                تصفية
            </button>
        </form>
    </div>

    <!-- Listings Grid -->
    @if($animes->isEmpty())
        <div class="text-center py-12 bg-[#121212] rounded-lg border border-[#222]">
            <span class="text-4xl">🍂</span>
            <h3 class="text-md font-bold text-white mt-3">لا توجد أعمال في هذا الموسم</h3>
            <p class="text-xs text-gray-500 mt-1">تأكد من اختيار تاريخ أحدث أو مواسم أخرى.</p>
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
