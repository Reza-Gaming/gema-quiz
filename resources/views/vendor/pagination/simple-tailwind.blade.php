@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="inline-flex items-center gap-2 rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-300">
                {!! __('pagination.previous') !!}
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition hover:border-[#17664e] hover:bg-emerald-50 hover:text-[#17664e] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#17664e]/25">
                {!! __('pagination.previous') !!}
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition hover:border-[#17664e] hover:bg-emerald-50 hover:text-[#17664e] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#17664e]/25">
                {!! __('pagination.next') !!}
            </a>
        @else
            <span aria-disabled="true" class="inline-flex items-center gap-2 rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-300">
                {!! __('pagination.next') !!}
            </span>
        @endif
    </nav>
@endif
