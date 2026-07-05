@extends('layouts.app')

@section('title', $anime->anime_name)

@section('content')
    <!-- Banner -->
    @if($anime->anime_banner_image_url)
        <div class="relative w-full h-48 md:h-64 rounded-lg overflow-hidden border border-[#222] mb-8">
            <img src="{{ $anime->anime_banner_image_url }}" alt="{{ $anime->anime_name }}" class="w-full h-full object-cover opacity-60">
            <div class="absolute inset-0 bg-gradient-to-t from-[#0f0f0f] to-transparent"></div>
        </div>
    @endif

    <!-- Main Details Row -->
    <div class="flex flex-col md:flex-row gap-8 mb-10">
        <!-- Cover Image -->
        <div class="w-48 mx-auto md:mx-0 flex-shrink-0">
            <img src="{{ $anime->anime_cover_image_url }}" alt="{{ $anime->anime_name }}" 
                 class="w-full aspect-[3/4] object-cover rounded-lg border border-[#222] bg-black shadow-lg">
        </div>
        
        <!-- Metadata -->
        <div class="flex-grow">
            <h1 class="text-3xl font-bold text-white mb-2">{{ $anime->anime_name }}</h1>
            @if($anime->anime_english_title)
                <h2 class="text-md text-gray-500 mb-4">{{ $anime->anime_english_title }}</h2>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs text-gray-400 bg-[#121212] p-4 rounded-lg border border-[#1c1c1c] mb-6">
                <div>
                    <span class="block text-gray-600 font-bold mb-1">النوع:</span>
                    <span class="text-white">{{ $anime->anime_type }}</span>
                </div>
                <div>
                    <span class="block text-gray-600 font-bold mb-1">الحالة:</span>
                    <span class="text-white">{{ $anime->anime_status }}</span>
                </div>
                <div>
                    <span class="block text-gray-600 font-bold mb-1">الموسم:</span>
                    <span class="text-white">{{ $anime->anime_season }} {{ $anime->anime_release_year }}</span>
                </div>
                <div>
                    <span class="block text-gray-600 font-bold mb-1">التقييم:</span>
                    <span class="text-white font-bold">★ {{ $anime->anime_rating }} / 10</span>
                </div>
            </div>

            <p class="text-sm leading-relaxed text-gray-300 text-justify">
                {{ $anime->anime_description ?? 'لا يوجد وصف متاح حالياً.' }}
            </p>
        </div>
    </div>

    <!-- Episodes Grid -->
    <div class="mb-10">
        <h3 class="text-xl font-bold text-white mb-6 border-r-4 border-white pr-3">قائمة الحلقات</h3>
        @if($episodes->isEmpty())
            <p class="text-sm text-gray-500">لا توجد حلقات متوفرة حالياً.</p>
        @else
            <div class="grid grid-cols-3 sm:grid-cols-6 gap-3">
                @foreach($episodes as $ep)
                    <a href="{{ route('episode.show', $ep->episode_id) }}" 
                       class="bg-[#121212] hover:bg-white hover:text-black transition border border-[#222] py-3 rounded text-center text-sm font-bold text-white">
                        {{ $ep->episode_number }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Cast / Characters -->
    @if(!$characters->isEmpty())
        <div class="mb-10">
            <h3 class="text-xl font-bold text-white mb-6 border-r-4 border-white pr-3">الشخصيات ومؤدي الأصوات</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach($characters->take(6) as $char)
                    <div class="bg-[#121212] border border-[#222] p-3 rounded flex justify-between items-center gap-3">
                        <!-- Character Info -->
                        <div class="flex items-center gap-3">
                            <img src="{{ $char->char_image }}" alt="{{ $char->char_name }}" class="w-10 h-10 rounded-full object-cover bg-black">
                            <div>
                                <h4 class="text-sm font-semibold text-white">{{ $char->char_name }}</h4>
                                <span class="text-xs text-gray-600">{{ $char->role }}</span>
                            </div>
                        </div>
                        <!-- Actor Info -->
                        @if($char->actor_name)
                            <div class="text-left flex items-center gap-3">
                                <div class="text-right">
                                    <h4 class="text-xs font-semibold text-gray-300">{{ $char->actor_name }}</h4>
                                    <span class="text-[10px] text-gray-600">مؤدي صوت</span>
                                </div>
                                <img src="{{ $char->actor_image }}" alt="{{ $char->actor_name }}" class="w-8 h-8 rounded-full object-cover bg-black">
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Related Shows -->
    @if(!$related->isEmpty())
        <div class="mb-10">
            <h3 class="text-xl font-bold text-white mb-6 border-r-4 border-white pr-3">سلسلة الأنمي</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                @foreach($related as $rel)
                    <a href="{{ route('anime.show', $rel->anime_id) }}" class="group bg-[#121212] border border-[#1c1c1c] hover:border-gray-500 rounded overflow-hidden flex flex-col transition">
                        <img src="{{ $rel->anime_cover_image_url }}" alt="{{ $rel->anime_name }}" class="w-full aspect-[3/4] object-cover opacity-80 group-hover:opacity-100 transition">
                        <div class="p-3">
                            <h4 class="text-xs font-semibold text-white line-clamp-1 group-hover:text-gray-300 transition">{{ $rel->anime_name }}</h4>
                            <span class="text-[10px] text-gray-600 mt-1 block">{{ $rel->relation_type ?? 'علاقة أخرى' }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Recommendations -->
    @if(!$recommendations->isEmpty())
        <div>
            <h3 class="text-xl font-bold text-white mb-6 border-r-4 border-white pr-3">توصيات المجتمع</h3>
            <div class="space-y-4">
                @foreach($recommendations->take(3) as $rec)
                    <div class="bg-[#121212] border border-[#222] p-4 rounded-lg flex gap-4">
                        <a href="{{ route('anime.show', $rec->anime_id) }}" class="flex-shrink-0 w-12">
                            <img src="{{ $rec->anime_cover_image_url }}" alt="{{ $rec->anime_name }}" class="w-full aspect-[3/4] object-cover rounded border border-[#333]">
                        </a>
                        <div>
                            <h4 class="text-sm font-semibold text-white mb-2">ينصح به لمتابعي: <span class="underline">{{ $rec->anime_name }}</span></h4>
                            <p class="text-xs text-gray-400 leading-relaxed">{{ $rec->recommendation_comments }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
