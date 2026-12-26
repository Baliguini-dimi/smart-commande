@if($pages->hasPages())
<nav class="mt-6 flex justify-between gap-3" aria-label="Pages">
    @if($pages->previousPageUrl())<a class="btn-trait" href="{{ $pages->previousPageUrl() }}">Page précédente</a>@else<span></span>@endif
    @if($pages->nextPageUrl())<a class="btn-trait" href="{{ $pages->nextPageUrl() }}">Page suivante</a>@endif
</nav>
@endif
