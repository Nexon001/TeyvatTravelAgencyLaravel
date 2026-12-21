{{-- Previous / next links for the traveller's booking list. --}}
@if ($paginator->hasPages())
  <nav class="acct-pager" role="navigation" aria-label="Pages">
    @if ($paginator->onFirstPage())
      <span aria-disabled="true">Previous</span>
    @else
      <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
    @endif

    <span class="acct-pager__page">Page {{ $paginator->currentPage() }}</span>

    @if ($paginator->hasMorePages())
      <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
    @else
      <span aria-disabled="true">Next</span>
    @endif
  </nav>
@endif
