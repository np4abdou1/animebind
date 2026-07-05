@extends('layouts.app')

@section('title', 'نتائج البحث')

@section('content')
    <x-section-heading>نتائج البحث</x-section-heading>

    @if($animes->isEmpty())
        <div class="card-base p-10 text-center">
            <div class="w-12 h-12 rounded-full bg-elevated flex items-center justify-center mx-auto mb-3">
                <svg class="w-5 h-5 text-dim" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <h3 class="text-sm font-bold text-text mb-1">لم يتم العثور على نتائج</h3>
            <p class="text-xs text-dim mb-3">تأكد من كتابة الاسم بشكل صحيح أو تغيير معايير البحث.</p>
            <a href="{{ route('home') }}" class="btn-primary inline-block text-xs">العودة للرئيسية</a>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3 mb-6">
            @foreach($animes as $anime)
                <x-anime-card :anime="$anime" />
            @endforeach
        </div>
        <div class="flex justify-center">
            {{ $animes->appends(request()->query())->links('vendor.pagination.tailwind') }}
        </div>
    @endif
@endsection
