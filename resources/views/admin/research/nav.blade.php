<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Research navigation">
    <a class="btn btn-outline-dark" href="{{ route('admin.research.sources') }}">Sources</a>
    <a class="btn btn-outline-dark" href="{{ route('admin.research.create') }}">New Research</a>
    <a class="btn btn-outline-dark" href="{{ route('admin.research.index') }}">Research History</a>
    @can('viewAny', \App\Models\Article::class)
    <a class="btn btn-outline-dark" href="{{ route('admin.research.schedule') }}">Post Schedule</a>
    @endcan
    <a class="btn btn-outline-dark" href="{{ route('admin.research.create', ['plan' => 'tomorrow']) }}">Prepare Tomorrow’s Draft</a>
</nav>
