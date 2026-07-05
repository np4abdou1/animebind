@extends('layouts.app')

@section('title', 'توصيات الأنمي')

@section('content')
    <x-section-heading>توصيات المجتمع</x-section-heading>

    @if($recommendations->isEmpty())
        <p class="text-sm text-dim">لا توجد توصيات منشورة حالياً.</p>
    @else
        <div class="space-y-4 mb-6">
            @foreach($recommendations as $rec)
                <div class="card-base p-4 flex flex-col md:flex-row gap-4 items-center hover:border-border-hover">
                    <div class="flex items-center gap-3 w-full md:w-[28%] min-w-0">
                        <a href="{{ route('anime.show', $rec->anime_id) }}" class="shrink-0 w-11 h-15 bg-deep rounded-lg overflow-hidden">
                            <img src="{{ $rec->anime_cover_1 }}" alt="{{ $rec->anime_name_1 }}" class="w-full h-full object-cover">
                        </a>
                        <div class="min-w-0">
                            <span class="text-[10px] text-dim block">إذا أعجبك</span>
                            <a href="{{ route('anime.show', $rec->anime_id) }}" class="text-sm font-semibold text-text hover:text-accent transition line-clamp-1">{{ $rec->anime_name_1 }}</a>
                        </div>
                    </div>
                    <div class="hidden md:flex shrink-0">
                        <svg class="w-5 h-5 text-accent2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </div>
                    <div class="text-xs text-accent font-semibold md:hidden">ننصح بمتابعة</div>
                    <div class="flex items-center gap-3 w-full md:w-[28%] min-w-0">
                        <a href="{{ route('anime.show', $rec->recommended_anime_id) }}" class="shrink-0 w-11 h-15 bg-deep rounded-lg overflow-hidden">
                            <img src="{{ $rec->anime_cover_2 }}" alt="{{ $rec->anime_name_2 }}" class="w-full h-full object-cover">
                        </a>
                        <div class="min-w-0">
                            <span class="text-[10px] text-dim block">ننصحك بـ</span>
                            <a href="{{ route('anime.show', $rec->recommended_anime_id) }}" class="text-sm font-semibold text-text hover:text-accent transition line-clamp-1">{{ $rec->anime_name_2 }}</a>
                        </div>
                    </div>
                    <div class="w-full md:w-[35%] text-sm bg-base p-3 rounded-lg border border-border min-w-0">
                        <span class="text-[10px] text-dim font-semibold block mb-1">سبب التوصية</span>
                        <p class="text-xs text-muted leading-relaxed line-clamp-3">{{ $rec->comments }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="flex justify-center">{{ $recommendations->links('vendor.pagination.tailwind') }}</div>
    @endif
@endsection
