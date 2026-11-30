@php
    /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator */
    $paginator = $paginator ?? null;
@endphp

@if ($paginator && $paginator->hasPages())
    <div class="pagination">
        <div>
            Showing <strong>{{ $paginator->firstItem() }}</strong>&ndash;<strong>{{ $paginator->lastItem() }}</strong>
            of <strong>{{ $paginator->total() }}</strong>
        </div>
        <div class="pagination__links">
            @if ($paginator->onFirstPage())
                <span class="disabled" aria-disabled="true">&larr; Prev</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">&larr; Prev</a>
            @endif

            @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span class="current" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next &rarr;</a>
            @else
                <span class="disabled" aria-disabled="true">Next &rarr;</span>
            @endif
        </div>
    </div>
@elseif ($paginator && $paginator->total() > 0)
    <div class="pagination">
        <div>Showing all {{ $paginator->total() }} record{{ $paginator->total() === 1 ? '' : 's' }}</div>
    </div>
@endif
