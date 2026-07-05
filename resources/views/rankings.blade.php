@extends('layouts.app')

@section('title', 'ترتيب الأنمي')

@section('content')
    <x-section-heading>ترتيب أنمي بايند</x-section-heading>

    <div class="mb-6 border-b border-border flex flex-wrap gap-1 text-sm">
        @foreach([
            'top_anime' => 'تقييم التطبيق',
            'top_anime_mal' => 'تقييم MAL',
            'top_currently_airing' => 'الأكثر مشاهدة',
            'top_movie' => 'أفلام',
            'top_upcoming' => 'القادم',
        ] as $key => $label)
            <a href="{{ route('rankings', ['type' => $key]) }}"
               class="px-3 py-2.5 border-b-2 font-medium transition {{ $type === $key ? 'border-accent text-text' : 'border-transparent text-dim hover:text-muted' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="space-y-2 mb-6">
        @foreach($animes as $anime)
            <div class="anime-card-row group">
                <span class="text-base font-bold text-dim w-6 text-center shrink-0">{{ sprintf('%02d', $anime->rank_position) }}</span>
                <a href="{{ route('anime.show', $anime->anime_id) }}" class="shrink-0">
                    <img src="{{ $anime->anime_cover_image_url }}" alt="{{ $anime->anime_name }}" class="w-10 h-14 object-cover rounded-lg bg-deep">
                </a>
                <div class="min-w-0 flex-grow">
                    <a href="{{ route('anime.show', $anime->anime_id) }}" class="text-sm font-semibold text-text hover:text-accent transition line-clamp-1">{{ $anime->anime_name }}</a>
                    <div class="flex gap-3 text-xs text-dim mt-0.5">
                        <span>{{ $anime->anime_type }}</span>
                        <span>{{ $anime->anime_season }} {{ $anime->anime_release_year }}</span>
                    </div>
                </div>
                <div class="text-left font-bold text-gold text-sm shrink-0">★ {{ $anime->anime_rating }}</div>
            </div>
        @endforeach
    </div>
    <div class="flex justify-center">{{ $animes->appends(request()->query())->links('vendor.pagination.tailwind') }}</div>
@endsection
