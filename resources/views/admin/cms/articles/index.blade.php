@extends('layouts.admin')
@section('title', 'News & Blog — '.config('app.name'))
@section('content')
<section class="admin-card p-3 p-lg-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h4 m-0">News &amp; Blog</h1>
        @can('create', \App\Models\Article::class)<a class="btn btn-admin-red" href="{{ route('admin.articles.create') }}">Create Article</a>@endcan
    </div>
    <form method="GET" class="row g-2 mb-4">
        <div class="col-12 col-lg-6"><x-cms.field name="q" label="Search headline" :value="$filters['q'] ?? ''" max="120" /></div>
        @foreach (['status' => ['' => 'Any', ...array_combine(array_column(\App\Enums\ArticleStatus::cases(), 'value'), array_column(\App\Enums\ArticleStatus::cases(), 'value'))], 'type' => ['' => 'Any', 'news' => 'News', 'blog' => 'Blog'], 'verification' => ['' => 'Any', ...array_combine(array_column(\App\Enums\VerificationStatus::cases(), 'value'), array_column(\App\Enums\VerificationStatus::cases(), 'value'))], 'sort' => ['updated_at' => 'Updated', 'published_at' => 'Published', 'id' => 'Created']] as $key => $options)
        <div class="col-6 col-lg-3"><label class="form-label" for="filter-{{ $key }}">{{ ucfirst($key) }}</label><select id="filter-{{ $key }}" name="{{ $key }}" class="form-select">@foreach ($options as $value => $label)<option value="{{ $value }}" @selected(($filters[$key] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
        @endforeach
        <div class="col-6 col-lg-3"><label class="form-label" for="filter-category">Category</label><select id="filter-category" name="category_id" class="form-select"><option value="">Any</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->default_name }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-3"><label class="form-label" for="filter-locale">Language</label><select id="filter-locale" name="locale" class="form-select"><option value="">Any</option>@foreach ($locales as $language)<option value="{{ $language->code }}" @selected(($filters['locale'] ?? '') === $language->code)>{{ $language->native_name }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-3"><x-cms.field name="author_id" label="Author ID" type="number" :value="$filters['author_id'] ?? ''" min="1" /></div>
        <div class="col-6 col-lg-3"><x-cms.field name="date" label="Publication date (UTC)" type="date" :value="$filters['date'] ?? ''" /></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-outline-dark" type="submit">Filter</button><a class="btn btn-outline-dark" href="{{ route('admin.articles.index') }}">Reset</a></div>
    </form>
    <div class="admin-table-wrap" role="region" aria-label="Articles" tabindex="0">
        <table class="table align-middle"><thead><tr><th scope="col">Headline / Type</th><th scope="col">Category / Author</th><th scope="col">Public / Working status</th><th scope="col">Published / Updated (UTC)</th><th scope="col">Actions</th></tr></thead><tbody>
        @forelse ($articles as $row)
        @php $workingTranslations = $row->currentRevision?->snapshot_json['translations'] ?? []; $workingTitle = $workingTranslations[$filters['locale'] ?? 'en']['headline'] ?? (collect($workingTranslations)->first()['headline'] ?? null); @endphp
        <tr><td>{{ $workingTitle ?: ($row->translations->first()?->headline ?: 'Untitled draft') }}<br><small>{{ $row->content_type->value }}</small></td><td>{{ $row->category?->default_name }}<br><small>{{ $row->author?->name }}</small></td><td>{{ $row->status->value }}<br><small>{{ $row->currentRevision?->snapshot_json['status'] ?? $row->status->value }}</small></td><td>{{ $row->published_at?->format('Y-m-d H:i') ?: '—' }}<br><small>{{ $row->updated_at?->format('Y-m-d H:i') }}</small></td><td><a class="btn btn-sm btn-outline-dark" href="{{ route('admin.articles.edit', $row) }}">Open</a></td></tr>
        @empty<tr><td colspan="5">No articles match these filters.</td></tr>@endforelse
        </tbody></table>
    </div>
    {{ $articles->links('pagination::bootstrap-5') }}
</section>
@endsection
