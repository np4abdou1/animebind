@extends('layouts.app')

@section('title', $anime->anime_name)

@section('content')
    @if($anime->anime_banner_image_url)
        <div class="relative w-full h-44 md:h-56 rounded-xl overflow-hidden border border-border mb-6">
            <img src="{{ $anime->anime_banner_image_url }}" alt="{{ $anime->anime_name }}" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-base via-base/30 to-transparent"></div>
        </div>
    @endif

    <div class="flex flex-col md:flex-row gap-6 mb-10">
        <div class="w-40 mx-auto md:mx-0 flex-shrink-0">
            <img src="{{ $anime->anime_cover_image_url }}" alt="{{ $anime->anime_name }}"
                 class="w-full aspect-[3/4] object-cover rounded-xl border border-border bg-deep">
        </div>
        <div class="flex-grow">
            <h1 class="text-2xl font-bold font-display text-text mb-1">{{ $anime->anime_name }}</h1>
            @if($anime->anime_english_title)
                <p class="text-sm text-muted mb-3">{{ $anime->anime_english_title }}</p>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs bg-surface p-3 rounded-xl border border-border mb-4">
                <div><span class="block text-dim font-medium mb-0.5">النوع</span><span class="text-text font-semibold">{{ $anime->anime_type }}</span></div>
                <div><span class="block text-dim font-medium mb-0.5">الحالة</span><span class="text-text font-semibold">{{ $anime->anime_status }}</span></div>
                <div><span class="block text-dim font-medium mb-0.5">الموسم</span><span class="text-text font-semibold">{{ $anime->anime_season }} {{ $anime->anime_release_year }}</span></div>
                <div><span class="block text-dim font-medium mb-0.5">التقييم</span><span class="text-gold font-bold">★ {{ $anime->anime_rating }}</span></div>
            </div>

            <p class="text-sm leading-relaxed text-muted text-justify">{{ $anime->anime_description ?? 'لا يوجد وصف متاح حالياً.' }}</p>
        </div>
    </div>

    <div class="mb-10">
        <x-section-heading>قائمة الحلقات</x-section-heading>
        @if($episodes->isEmpty())
            <p class="text-sm text-dim">لا توجد حلقات متوفرة حالياً.</p>
        @else
            <div class="grid grid-cols-4 sm:grid-cols-6 md:grid-cols-8 xl:grid-cols-10 gap-1.5">
                @foreach($episodes as $ep)
                    <a href="{{ route('episode.show', [$ep->anime_id, $ep->episode_id]) }}" class="episode-grid-btn">{{ $ep->episode_number }}</a>
                @endforeach
            </div>
        @endif
    </div>

    @if(!$characters->isEmpty())
        <div class="mb-10">
            <x-section-heading>الشخصيات ومؤدي الأصوات</x-section-heading>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach($characters->take(6) as $char)
                    <div class="card-base p-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="{{ $char->char_image }}" alt="{{ $char->char_name }}" class="w-9 h-9 rounded-full object-cover bg-deep shrink-0">
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold text-text line-clamp-1">{{ $char->char_name }}</h3>
                                <span class="text-[10px] text-dim">{{ $char->role }}</span>
                            </div>
                        </div>
                        @if($char->actor_name)
                            <div class="flex items-center gap-3 text-left shrink-0">
                                <div class="text-right min-w-0">
                                    <h3 class="text-xs font-semibold text-muted line-clamp-1">{{ $char->actor_name }}</h3>
                                    <span class="text-[10px] text-dim block">مؤدي صوت</span>
                                </div>
                                <img src="{{ $char->actor_image }}" alt="{{ $char->actor_name }}" class="w-7 h-7 rounded-full object-cover bg-deep shrink-0">
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if(!$related->isEmpty())
        <div class="mb-10">
            <x-section-heading>سلسلة الأنمي</x-section-heading>
            <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                @foreach($related as $rel)
                    <x-anime-card :anime="$rel" :href="route('anime.show', $rel->anime_id)" />
                @endforeach
            </div>
        </div>
    @endif

    @if(!$recommendations->isEmpty())
        <div>
            <x-section-heading>توصيات المجتمع</x-section-heading>
            <div class="space-y-3">
                @foreach($recommendations->take(3) as $rec)
                    <div class="card-base p-4 flex gap-4">
                        <a href="{{ route('anime.show', $rec->anime_id) }}" class="shrink-0 w-12">
                            <img src="{{ $rec->anime_cover_image_url }}" alt="{{ $rec->anime_name }}" class="w-full aspect-[3/4] object-cover rounded-lg border border-border">
                        </a>
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-text mb-1">ينصح به لمتابعي: <span class="text-accent">{{ $rec->anime_name }}</span></h3>
                            <p class="text-xs text-muted leading-relaxed">{{ $rec->recommendation_comments }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
