@if ($target === 'admin.logout')
<form method="POST" action="{{ route($target) }}" data-single-submit>
    @csrf
    <button type="submit" class="workspace-nav-item" data-loading-text="Signing out…"><i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span></button>
</form>
@else
<a class="workspace-nav-item" href="{{ route($target) }}" @if (\App\Support\AdminNavigation::active($target, $pattern)) aria-current="page" @endif
   @if ($target === 'home') target="_blank" rel="noopener noreferrer" @endif>
    <i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
</a>
@endif
