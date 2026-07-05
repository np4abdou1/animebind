@if ($paginator->hasPages())
    <nav role="navigation" aria-label="التنقل بين الصفحات" class="flex items-center justify-between">
        <div class="flex sm:hidden gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn-ghost opacity-40 cursor-not-allowed">{!! __('pagination.previous') !!}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-ghost">{!! __('pagination.previous') !!}</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-ghost">{!! __('pagination.next') !!}</a>
            @else
                <span class="btn-ghost opacity-40 cursor-not-allowed">{!! __('pagination.next') !!}</span>
            @endif
        </div>
        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
            <div>
                <p class="text-xs text-dim">{!! __('Showing') !!} <span class="font-semibold text-muted">{{ $paginator->firstItem() }}</span> {!! __('to') !!} <span class="font-semibold text-muted">{{ $paginator->lastItem() }}</span> {!! __('of') !!} <span class="font-semibold text-muted">{{ $paginator->total() }}</span> {!! __('results') !!}</p>
            </div>
            <div>
                <span class="inline-flex rtl:flex-row-reverse gap-1">
                    @if ($paginator->onFirstPage())
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-dim bg-surface border border-border cursor-not-allowed"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-muted bg-surface border border-border hover:bg-elevated hover:text-text transition"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg></a>
                    @endif
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-dim bg-surface border border-border text-xs">{{ $element }}</span>
                        @endif
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-xs bg-accent text-deep font-bold border border-accent">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-xs text-muted bg-surface border border-border hover:bg-elevated hover:text-text transition">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-muted bg-surface border border-border hover:bg-elevated hover:text-text transition"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg></a>
                    @else
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-dim bg-surface border border-border cursor-not-allowed"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg></span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
