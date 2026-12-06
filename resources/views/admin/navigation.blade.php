<nav aria-label="Administrative sections">
    @foreach (\App\Support\AdminNavigation::groups() as $group)
    @if ($group !== [])
    <div class="workspace-nav-group">
        @foreach ($group as [$label, $icon, $target, $pattern])
            @if (is_array($target))
            @php($dashboard = $label === 'Dashboard')
            <details class="workspace-nav-details" @if ($dashboard || collect($target)->contains(fn ($item) => \App\Support\AdminNavigation::active($item[2], $item[3]))) open @endif>
                <summary class="workspace-nav-item {{ $dashboard ? 'workspace-nav-dashboard' : '' }}">
                    <i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                    <i class="fa-solid fa-chevron-down workspace-nav-chevron" aria-hidden="true"></i>
                </summary>
                <div class="workspace-nav-children">
                    @foreach ($target as [$childLabel, $childIcon, $childRoute, $childPattern])
                        @include('admin.navigation-item', ['label' => $childLabel, 'icon' => $childIcon, 'target' => $childRoute, 'pattern' => $childPattern])
                    @endforeach
                </div>
            </details>
            @else
            @include('admin.navigation-item')
            @endif
        @endforeach
    </div>
    @endif
    @endforeach
</nav>
