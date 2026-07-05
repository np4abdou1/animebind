@props(['anime', 'href' => '', 'showRating' => true, 'showType' => true])

<a href="{{ $href ?: route('anime.show', $anime->anime_id) }}" class="anime-card">
    <div class="anime-card-image">
        <img src="{{ $anime->anime_cover_image_url }}" alt="{{ $anime->anime_name }}" loading="lazy">
        <div class="anime-card-gradient"></div>
        @if($showType && !empty($anime->anime_type))
            <span class="anime-card-type">{{ $anime->anime_type }}</span>
        @endif
    </div>
    <div class="anime-card-body">
        <h3 class="line-clamp-2">{{ $anime->anime_name }}</h3>
        @if($showRating && !empty($anime->anime_rating))
            <span class="rating">★ {{ $anime->anime_rating }}</span>
        @endif
    </div>
</a>
