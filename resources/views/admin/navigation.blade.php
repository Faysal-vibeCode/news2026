@php
$groups = [
    'Content Management' => [
        ['AI News Editor', 'admin.news-editor.create', 'admin.news-editor.*', 'articles.manage'],
        ['News Post Library', 'admin.articles.index', 'admin.articles.*', 'viewAny', \App\Models\Article::class],
        ['Categories', 'admin.categories.index', 'admin.categories.*', 'categories.manage'],
        ['Pages', 'admin.pages.index', 'admin.pages.*', 'pages.manage'],
    ],
    'Automation' => [
        ['Research', 'admin.research.index', 'admin.research.*', 'ai.manage'],
        ['Publishing Automation', 'admin.automation.index', 'admin.automation.*', 'ai.manage'],
        ['Social Distribution', 'admin.social.index', 'admin.social.*', 'social.manage'],
        ['AI Providers & Connections', 'admin.ai.providers.index', 'admin.ai.*', 'ai.manage'],
    ],
    'Website Management' => [
        ['Navigation', 'admin.settings.navigation', 'admin.settings.navigation*', 'settings.manage'],
        ['Homepage', 'admin.settings.homepage', 'admin.settings.homepage*', 'settings.manage'],
        ['SEO', 'admin.settings.seo', 'admin.settings.seo*', 'settings.manage'],
        ['Advertising', 'admin.ads.index', 'admin.ads.*', 'ads.manage'],
        ['Public Homepage', 'home', 'home', null],
    ],
    'Settings' => [
        ['Company Name', 'admin.settings.company', 'admin.settings.company*', 'settings.manage'],
        ['Legal Pages', 'admin.settings.legal', 'admin.settings.legal', 'pages.manage'],
        ['Logo', 'admin.settings.logo', 'admin.settings.logo*', 'settings.manage'],
        ['Footer', 'admin.settings.footer', 'admin.settings.footer*', 'settings.manage'],
    ],
    'User' => [
        ['Access & Permissions', 'admin.security.permissions', 'admin.security.permissions', 'settings.manage'],
        ['Password Security', 'admin.password.edit', 'admin.password.*', null],
    ],
];
@endphp
@foreach ($groups as $title => $entries)
    @php($visible = collect($entries)->filter(fn ($entry) => ! $entry[3] || Gate::allows($entry[3], $entry[4] ?? [])))
    @if ($visible->isNotEmpty())
        <details class="admin-nav-group" @if($visible->contains(fn ($entry) => request()->routeIs($entry[2])) || $title === 'Content Management') open @endif>
            <summary class="admin-nav-label">{{ $title }}</summary>
            <div class="d-grid gap-1 mt-1">
                @foreach ($visible as [$label, $route, $active, $ability])
                    <a href="{{ route($route) }}" class="btn-admin-nav {{ request()->routeIs($active) ? 'is-active' : '' }}"
                       @if (request()->routeIs($active)) aria-current="{{ request()->routeIs($route) ? 'page' : 'true' }}" @endif
                       @if ($route === 'home') target="_blank" rel="noopener noreferrer" @endif>{{ $label }}</a>
                @endforeach
            </div>
        </details>
    @endif
@endforeach
