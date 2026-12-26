@if ($paginator->hasPages())
  <nav class="table-footer pagination">
    <span>{{ __('ui.common.showing', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</span>
    <div class="actions">
      @if ($paginator->onFirstPage())
        <span class="page-link disabled">{!! __('pagination.previous') !!}</span>
      @else
        <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">{!! __('pagination.previous') !!}</a>
      @endif
      @foreach ($elements as $element)
        @if (is_string($element))
          <span class="page-link disabled">{{ $element }}</span>
        @else
          @foreach ($element as $page => $url)
            <a @class(['page-link', 'active' => $page === $paginator->currentPage()]) href="{{ $url }}">{{ $page }}</a>
          @endforeach
        @endif
      @endforeach
      @if ($paginator->hasMorePages())
        <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">{!! __('pagination.next') !!}</a>
      @else
        <span class="page-link disabled">{!! __('pagination.next') !!}</span>
      @endif
    </div>
  </nav>
@endif
