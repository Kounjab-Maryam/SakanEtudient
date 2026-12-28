{{-- resources/views/vendor/pagination/catalog.blade.php --}}
@if ($paginator->hasPages())
<style>
    .pg { margin: 8px 0 0; display: flex; flex-direction: column; align-items: center; gap: 12px; }
    .pg-links { display: flex; gap: 8px; flex-wrap: wrap; justify-content: center; align-items: center; }
    .pg-btn, .pg-num { min-width: 44px; height: 44px; padding: 0 18px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;
        border-radius: 999px; border: 1px solid #d5e0da; background: #fff; color: #1e3a2f; font-weight: 600; font-size: 15px; text-decoration: none; transition: background .15s, border-color .15s; }
    .pg-num { padding: 0; }
    a.pg-btn:hover, a.pg-num:hover { background: #eef6f1; border-color: #3f7f65; }
    .pg-num.is-current { background: #1e3a2f; border-color: #1e3a2f; color: #fff; }
    .pg-btn.is-disabled { opacity: .4; cursor: not-allowed; }
    .pg-dots { padding: 0 6px; color: #6b8176; }
    .pg-info { margin: 0; color: #6b8176; font-size: 14px; }
</style>

<nav class="pg" role="navigation" aria-label="Pagination">
    <div class="pg-links">
        @if ($paginator->onFirstPage())
            <span class="pg-btn is-disabled">← Précédent</span>
        @else
            <a class="pg-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Précédent</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pg-dots">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pg-num is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pg-num" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="pg-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant →</a>
        @else
            <span class="pg-btn is-disabled">Suivant →</span>
        @endif
    </div>

    <p class="pg-info">Affichage de {{ $paginator->firstItem() }} à {{ $paginator->lastItem() }} sur {{ $paginator->total() }} résultats</p>
</nav>
@endif
