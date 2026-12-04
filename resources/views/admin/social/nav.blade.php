<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Social distribution">
    <a class="btn btn-outline-dark" href="{{ route('admin.social.index') }}">Destinations</a>
    <a class="btn btn-outline-dark" href="{{ route('admin.social.settings') }}">Distribution settings</a>
    <a class="btn btn-outline-dark" href="{{ route('admin.social.deliveries') }}">Delivery history</a>
    @can('settings.manage')<a class="btn btn-outline-dark" href="{{ route('admin.settings.navigation') }}">Public social links</a>@endcan
</nav>
