@extends('layouts.app')

@section('title', 'الرئيسية')

@section('content')
    <x-section-heading>آخر الحلقات المضافة</x-section-heading>
    <div class="h-scroll">
        @foreach($latestEpisodes as $ep)
            <x-anime-episode-card :episode="$ep" />
        @endforeach
    </div>

    <div class="mt-8">
        <x-section-heading>الأعلى تقييماً</x-section-heading>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            @foreach($topAnime as $index => $anime)
                <a href="{{ route('anime.show', $anime->anime_id) }}" class="anime-card-row group">
                    <span class="text-base font-bold text-dim w-6 text-center shrink-0">{{ sprintf('%02d', $index + 1) }}</span>
                    <img src="{{ $anime->anime_cover_image_url }}" alt="{{ $anime->anime_name }}"
                         class="w-10 h-14 object-cover rounded-lg bg-deep shrink-0">
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold text-text line-clamp-1 group-hover:text-accent transition-colors">{{ $anime->anime_name }}</h3>
                        <span class="text-xs text-gold mt-0.5 block">★ {{ $anime->anime_rating }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
@endsection
