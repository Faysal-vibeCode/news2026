<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Advertising management">
    @foreach (['index' => 'Inventory', 'create' => 'New advertisement', 'controls' => 'Controls', 'review' => 'Article eligibility', 'reports' => 'Reports and history'] as $route => $label)
        <a href="{{ route('admin.ads.'.$route) }}" @if (request()->routeIs('admin.ads.'.$route)) aria-current="page" @endif class="btn btn-sm {{ request()->routeIs('admin.ads.'.$route) ? 'btn-dark' : 'btn-outline-dark' }}">{{ $label }}</a>
    @endforeach
</nav>
