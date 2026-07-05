@props(['episode'])

<a href="{{ route('episode.show', [$episode->anime_id, $episode->episode_id]) }}" class="episode-h-card group">
    <div class="episode-h-card-img">
        <img src="{{ $episode->anime_cover_image_url }}" alt="{{ $episode->anime_name }}" loading="lazy">
        <div class="episode-h-card-gradient"></div>
        <span class="episode-h-badge">{{ $episode->episode_number }}</span>
    </div>
    <div class="episode-h-card-body">
        <h3 class="line-clamp-1">{{ $episode->anime_name }}</h3>
        <span class="line-clamp-1">{{ $episode->episode_name }}</span>
    </div>
</a>
