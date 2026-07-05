@extends('layouts.app')

@section('title', 'أخبار الأنمي')

@section('content')
    <h1 class="text-2xl font-bold text-white mb-6 border-r-4 border-white pr-3">أخبار الأنمي والمخيمات</h1>

    @if($news->isEmpty())
        <p class="text-sm text-gray-500">لا توجد أخبار منشورة حالياً.</p>
    @else
        <div class="space-y-6 mb-8">
            @foreach($news as $item)
                <div class="bg-[#121212] border border-[#1c1c1c] p-6 rounded-lg hover:border-gray-500 transition flex flex-col md:flex-row gap-6">
                    @if($item->image_url)
                        <div class="md:w-48 h-32 bg-black rounded overflow-hidden flex-shrink-0">
                            <img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="w-full h-full object-cover">
                        </div>
                    @endif
                    
                    <div class="flex-grow flex flex-col justify-between">
                        <div>
                            <h2 class="text-lg font-bold text-white mb-2">{{ $item->title }}</h2>
                            <p class="text-xs text-gray-500 mb-4">{{ $item->published_at }}</p>
                            <p class="text-sm text-gray-300 leading-relaxed line-clamp-3">
                                {{ strip_tags($item->body) }}
                            </p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="flex justify-center">
            {{ $news->links('pagination::tailwind') }}
        </div>
    @endif
@endsection
