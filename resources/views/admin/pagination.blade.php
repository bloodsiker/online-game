@once
    <style>
        .admin-pagination {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: space-between;
        }
        .admin-pagination__info {
            color: var(--adm-muted, #7c8598);
            font-size: 12px;
        }
        .admin-pagination__list {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .admin-pagination__link,
        .admin-pagination__disabled,
        .admin-pagination__active {
            align-items: center;
            border: 1px solid var(--adm-border, #e4e8ef);
            border-radius: 8px;
            display: inline-flex;
            font-size: 13px;
            font-weight: 500;
            height: 34px;
            justify-content: center;
            line-height: 34px;
            min-width: 34px;
            padding: 0 9px;
        }
        .admin-pagination__link {
            background: #fff;
            color: var(--adm-text-2, #4a5468);
            text-decoration: none;
        }
        .admin-pagination__link:hover {
            background: var(--adm-accent-soft, #e8f3fc);
            border-color: transparent;
            color: var(--adm-accent, #3d93e0);
            text-decoration: none;
        }
        .admin-pagination__active {
            background: var(--adm-accent, #3d93e0);
            border-color: var(--adm-accent, #3d93e0);
            color: #fff;
        }
        .admin-pagination__disabled {
            background: #f8f8f8;
            color: #b5b5b5;
        }
    </style>
@endonce

@if ($paginator->hasPages())
    <nav class="admin-pagination" role="navigation" aria-label="Pagination Navigation">
        <div class="admin-pagination__info">
            Показано {{ $paginator->firstItem() }}-{{ $paginator->lastItem() }} из {{ $paginator->total() }}
        </div>

        <ul class="admin-pagination__list">
            @if ($paginator->onFirstPage())
                <li><span class="admin-pagination__disabled">«</span></li>
            @else
                <li><a class="admin-pagination__link" href="{{ $paginator->url(1) }}" rel="first">«</a></li>
            @endif

            @if ($paginator->onFirstPage())
                <li><span class="admin-pagination__disabled">‹</span></li>
            @else
                <li><a class="admin-pagination__link" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="admin-pagination__disabled">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="admin-pagination__active">{{ $page }}</span></li>
                        @else
                            <li><a class="admin-pagination__link" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a class="admin-pagination__link" href="{{ $paginator->nextPageUrl() }}" rel="next">›</a></li>
            @else
                <li><span class="admin-pagination__disabled">›</span></li>
            @endif

            @if ($paginator->hasMorePages())
                <li><a class="admin-pagination__link" href="{{ $paginator->url($paginator->lastPage()) }}" rel="last">»</a></li>
            @else
                <li><span class="admin-pagination__disabled">»</span></li>
            @endif
        </ul>
    </nav>
@elseif ($paginator->total() > 0)
    <div class="admin-pagination">
        <div class="admin-pagination__info">
            Показано {{ $paginator->firstItem() }}-{{ $paginator->lastItem() }} из {{ $paginator->total() }}
        </div>
    </div>
@endif
