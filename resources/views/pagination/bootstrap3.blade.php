@if ($paginator->hasPages())
<nav aria-label="Pagination"><ul class="pagination">
    <li class="{{ $paginator->onFirstPage() ? 'disabled' : '' }}">
        @if($paginator->onFirstPage())<span aria-hidden="true">&laquo;</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">&laquo;</a>@endif
    </li>
    @foreach ($elements as $element)
        @if (is_string($element))<li class="disabled"><span>{{ $element }}</span></li>@endif
        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())<li class="active" aria-current="page"><span>{{ $page }}</span></li>
                @else<li><a href="{{ $url }}">{{ $page }}</a></li>@endif
            @endforeach
        @endif
    @endforeach
    <li class="{{ $paginator->hasMorePages() ? '' : 'disabled' }}">
        @if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">&raquo;</a>@else<span aria-hidden="true">&raquo;</span>@endif
    </li>
</ul></nav>
@endif