@extends('layouts.app')

@section('title', 'أخبار الأنمي')

@section('content')
    <x-section-heading>أخبار الأنمي</x-section-heading>

    @if($news->isEmpty())
        <p class="text-sm text-dim">لا توجد أخبار منشورة حالياً.</p>
    @else
        <div class="space-y-4 mb-6">
            @foreach($news as $item)
                <div class="card-base p-4 flex flex-col md:flex-row gap-4 hover:border-border-hover">
                    @if($item->image_url)
                        <div class="md:w-44 h-24 bg-deep rounded-lg overflow-hidden shrink-0">
                            <img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="w-full h-full object-cover">
                        </div>
                    @endif
                    <div class="flex-grow flex flex-col justify-between min-w-0">
                        <div>
                            <h2 class="text-sm font-bold text-text mb-1">{{ $item->title }}</h2>
                            <p class="text-xs text-dim mb-2">{{ $item->published_at }}</p>
                            <p class="text-xs text-muted leading-relaxed line-clamp-3">{{ strip_tags($item->body) }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="flex justify-center">{{ $news->links('vendor.pagination.tailwind') }}</div>
    @endif
@endsection
