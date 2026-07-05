@extends('layouts.app')

@section('title', 'توصيات الأنمي')

@section('content')
    <h1 class="text-2xl font-bold text-white mb-6 border-r-4 border-white pr-3">توصيات مجتمع أنمي بايند</h1>

    @if($recommendations->isEmpty())
        <p class="text-sm text-gray-500">لا توجد توصيات منشورة حالياً.</p>
    @else
        <div class="space-y-6 mb-8">
            @foreach($recommendations as $rec)
                <div class="bg-[#121212] border border-[#1c1c1c] p-6 rounded-lg hover:border-gray-500 transition flex flex-col md:flex-row gap-6 items-center">
                    
                    <!-- Anime 1 -->
                    <div class="flex items-center gap-3 w-full md:w-1/3">
                        <a href="{{ route('anime.show', $rec->anime_id) }}" class="flex-shrink-0 w-12 h-16 bg-black rounded overflow-hidden">
                            <img src="{{ $rec->anime_cover_1 }}" alt="{{ $rec->anime_name_1 }}" class="w-full h-full object-cover">
                        </a>
                        <div>
                            <span class="text-[10px] text-gray-600 block">إذا أعجبك:</span>
                            <a href="{{ route('anime.show', $rec->anime_id) }}" class="text-sm font-semibold text-white hover:underline line-clamp-1">
                                {{ $rec->anime_name_1 }}
                            </a>
                        </div>
                    </div>
                    
                    <!-- Spacer / Indicator -->
                    <div class="text-xl text-gray-600 font-bold hidden md:block">&rarr;</div>
                    <div class="text-xs text-gray-600 font-bold md:hidden">ننصح بمتابعة:</div>
                    
                    <!-- Anime 2 -->
                    <div class="flex items-center gap-3 w-full md:w-1/3">
                        <a href="{{ route('anime.show', $rec->recommended_anime_id) }}" class="flex-shrink-0 w-12 h-16 bg-black rounded overflow-hidden">
                            <img src="{{ $rec->anime_cover_2 }}" alt="{{ $rec->anime_name_2 }}" class="w-full h-full object-cover">
                        </a>
                        <div>
                            <span class="text-[10px] text-gray-600 block">ننصحك بـ:</span>
                            <a href="{{ route('anime.show', $rec->recommended_anime_id) }}" class="text-sm font-semibold text-white hover:underline line-clamp-1">
                                {{ $rec->anime_name_2 }}
                            </a>
                        </div>
                    </div>
                    
                    <!-- Comments Column -->
                    <div class="w-full md:w-1/3 text-sm text-gray-400 bg-[#0d0d0d] p-3 rounded border border-[#222]">
                        <span class="text-[10px] text-gray-600 font-bold block mb-1">سبب التوصية:</span>
                        <p class="text-xs leading-relaxed line-clamp-3">{{ $rec->comments }}</p>
                    </div>
                    
                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="flex justify-center">
            {{ $recommendations->links('pagination::tailwind') }}
        </div>
    @endif
@endsection
