@if ($paginator->hasPages())
    <nav role="navigation" class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-4 py-3">
        <p class="text-xs text-gray-500">
            {{ __('crm.pagination.showing', ['from' => fa($paginator->firstItem()), 'to' => fa($paginator->lastItem()), 'total' => fa($paginator->total())]) }}
        </p>

        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="rounded-lg px-3 py-1.5 text-xs text-gray-300">{{ __('crm.pagination.previous') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-lg px-3 py-1.5 text-xs text-gray-600 transition hover:bg-gray-100">{{ __('crm.pagination.previous') }}</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-1 text-xs text-gray-400">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white">{{ fa($page) }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-lg px-3 py-1.5 text-xs text-gray-600 transition hover:bg-gray-100">{{ fa($page) }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-lg px-3 py-1.5 text-xs text-gray-600 transition hover:bg-gray-100">{{ __('crm.pagination.next') }}</a>
            @else
                <span class="rounded-lg px-3 py-1.5 text-xs text-gray-300">{{ __('crm.pagination.next') }}</span>
            @endif
        </div>
    </nav>
@endif
