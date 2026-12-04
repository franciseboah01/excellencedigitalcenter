@if ($paginator->hasPages())
    <nav class="edc-pagination" role="navigation" aria-label="Pagination">
        <div class="edc-pagination-info">
            Affichage de <strong>{{ $paginator->firstItem() }}</strong> à <strong>{{ $paginator->lastItem() }}</strong>
            sur <strong>{{ $paginator->total() }}</strong> résultats
        </div>

        <ul class="edc-pagination-list">
            {{-- Page précédente --}}
            @if ($paginator->onFirstPage())
                <li class="edc-page-item disabled" aria-disabled="true">
                    <span class="edc-page-link">← Précédent</span>
                </li>
            @else
                <li class="edc-page-item">
                    <a class="edc-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Précédent</a>
                </li>
            @endif

            {{-- Numéros de page --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="edc-page-item disabled" aria-disabled="true">
                        <span class="edc-page-link">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="edc-page-item active" aria-current="page">
                                <span class="edc-page-link">{{ $page }}</span>
                            </li>
                        @else
                            <li class="edc-page-item">
                                <a class="edc-page-link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Page suivante --}}
            @if ($paginator->hasMorePages())
                <li class="edc-page-item">
                    <a class="edc-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant →</a>
                </li>
            @else
                <li class="edc-page-item disabled" aria-disabled="true">
                    <span class="edc-page-link">Suivant →</span>
                </li>
            @endif
        </ul>
    </nav>
@endif

