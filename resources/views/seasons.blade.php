@extends('layouts.app')

@section('title', 'أرشيف المواسم')

@section('content')
    <x-section-heading>مواسم الأنمي</x-section-heading>

    <div class="card-base p-4 mb-6">
        <form action="{{ route('seasons') }}" method="GET" class="flex flex-col sm:flex-row gap-3 items-center justify-between">
            <div class="flex gap-3 w-full sm:w-auto">
                <select name="season" class="select-field flex-grow sm:flex-grow-0">
                    @foreach($seasons as $s)
                        <option value="{{ $s }}" {{ $season === $s ? 'selected' : '' }}>{{ $s }}</option>
                    @endforeach
                </select>
                <select name="year" class="select-field flex-grow sm:flex-grow-0">
                    @foreach($years as $y)
                        <option value="{{ $y->name }}" {{ $year === $y->name ? 'selected' : '' }}>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary w-full sm:w-auto text-xs">تصفية</button>
        </form>
    </div>

    @if($animes->isEmpty())
        <div class="card-base p-10 text-center">
            <div class="w-12 h-12 rounded-full bg-elevated flex items-center justify-center mx-auto mb-3">
                <svg class="w-5 h-5 text-dim" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <h3 class="text-sm font-bold text-text mb-1">لا توجد أعمال في هذا الموسم</h3>
            <p class="text-xs text-dim">تأكد من اختيار تاريخ أحدث أو مواسم أخرى.</p>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3 mb-6">
            @foreach($animes as $anime)
                <x-anime-card :anime="$anime" />
            @endforeach
        </div>
        <div class="flex justify-center">{{ $animes->links('vendor.pagination.tailwind') }}</div>
    @endif
@endsection
