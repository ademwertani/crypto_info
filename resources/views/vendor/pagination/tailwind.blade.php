@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col items-center gap-3">
        <div class="flex flex-wrap items-center justify-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="chip opacity-50" aria-disabled="true">
                    <x-ui.icon name="chevron-left" class="h-4 w-4 rtl:rotate-180" /><span class="sr-only">{!! __('pagination.previous') !!}</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="chip">
                    <x-ui.icon name="chevron-left" class="h-4 w-4 rtl:rotate-180" /><span class="sr-only">{!! __('pagination.previous') !!}</span>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-1 text-sm text-ink-faint" aria-hidden="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="chip min-w-[2.125rem] justify-center tabular-nums" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="chip min-w-[2.125rem] justify-center tabular-nums" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="chip">
                    <span class="sr-only">{!! __('pagination.next') !!}</span><x-ui.icon name="chevron-left" class="h-4 w-4 rotate-180 rtl:rotate-0" />
                </a>
            @else
                <span class="chip opacity-50" aria-disabled="true">
                    <span class="sr-only">{!! __('pagination.next') !!}</span><x-ui.icon name="chevron-left" class="h-4 w-4 rotate-180 rtl:rotate-0" />
                </span>
            @endif
        </div>

        <p class="text-xs text-ink-faint">
            {!! __('Showing') !!}
            @if ($paginator->firstItem())
                <span class="font-medium tabular-nums">{{ $paginator->firstItem() }}</span>
                {!! __('to') !!}
                <span class="font-medium tabular-nums">{{ $paginator->lastItem() }}</span>
            @else
                {{ $paginator->count() }}
            @endif
            {!! __('of') !!}
            <span class="font-medium tabular-nums">{{ $paginator->total() }}</span>
            {!! __('results') !!}
        </p>
    </nav>
@endif
