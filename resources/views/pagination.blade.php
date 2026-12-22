@if($paginator->hasPages())
<div class="pagination">
    @if($paginator->previousPageUrl())<a class="outline" href="{{ $paginator->previousPageUrl() }}">Previous</a>@else<span></span>@endif
    <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
    @if($paginator->nextPageUrl())<a class="outline" href="{{ $paginator->nextPageUrl() }}">Next</a>@else<span></span>@endif
</div>
@endif
