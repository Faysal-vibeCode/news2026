@extends('layouts.admin')
@section('title', 'Article Editor — '.config('app.name'))
@php
$fields = ($copy['article'] ?? []) + ($copy['translations'][$locale] ?? []);
$state = $copy['status'];
$sources = array_filter((array) old('sources', $copy['sources'] ?? []), 'is_array');
$available = match ($state) { 'draft', 'needs_review' => ['submit'], 'verification_pending' => ['verify', 'reject'], 'verified' => ['approve', 'reject'], 'approved' => ['publish', 'schedule', 'reject'], 'scheduled' => ['publish', 'cancel-schedule'], default => [] };
if ($article->status === \App\Enums\ArticleStatus::Published) $available[] = 'withdraw';
if ($article->exists && ! $article->published_at) $available[] = 'delete';
@endphp
@section('content')
@if ($workspace)
<script defer src="{{ asset('assets/js/news-editor.js').'?v='.config('asset_versions')['js/news-editor.js'] }}"></script>
@endif
<section class="admin-card p-3 p-lg-4 mb-4">
    <h1 class="h4">{{ $workspace ? 'AI News Editor' : ($article->exists ? 'Edit Article' : 'Create Article') }}</h1>
    @if (! $workspace)
    <a class="btn btn-outline-dark mb-3" href="{{ $article->exists ? route('admin.news-editor.edit',['article' => $article,'locale' => $locale]) : route('admin.news-editor.create') }}">AI News Editor</a>
    @endif
    @if ($article->exists)
    @can('articles.verify')<a class="btn btn-outline-dark mb-3" href="{{ route('admin.articles.validation',$article) }}">Claim-Level Validation</a>@endcan
    <p>Public state: <strong>{{ $article->status->value }}</strong> · Working revision: <strong>{{ $state }}</strong></p>
    <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Article languages">@foreach ($locales as $language)<a class="btn btn-sm btn-outline-dark" href="{{ route($workspace ? 'admin.news-editor.edit' : 'admin.articles.edit', ['article' => $article, 'locale' => $language->code]) }}" lang="{{ $language->code }}" @if ($language->code === $locale) aria-current="page" @endif>{{ $language->native_name }}</a>@endforeach</nav>
    @endif
    @can($article->exists ? 'update' : 'create', $article->exists ? $article : \App\Models\Article::class)
    <form method="POST" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}" data-single-submit novalidate @if ($workspace) id="news-editor-form" @endif>
        @csrf @if ($article->exists) @method('PUT') @endif
        @if ($workspace)
        <input type="hidden" name="workspace" value="1">
        <input type="hidden" name="editor_ai_run_id" value="{{ old('editor_ai_run_id') }}">
        @endif
        <input type="hidden" name="revision_id" value="{{ $article->current_revision_id ?? 0 }}">
        <div class="row g-3">
            @if ($article->exists)
                <input type="hidden" name="locale" value="{{ old('locale', $locale) }}">
            @else
                <div class="col-12 col-lg-6"><label for="article-locale" class="form-label">Language</label><select id="article-locale" name="locale" class="form-select">@foreach ($locales as $language)<option value="{{ $language->code }}" @selected(old('locale', $locale) === $language->code)>{{ $language->native_name }}</option>@endforeach</select></div>
            @endif
            <div class="col-12 col-lg-6">
                <label for="content-type" class="form-label">Content type</label>
                @if ($workspace)
                    <input id="content-type" name="content_type" class="form-control" list="content-types" value="{{ is_string(old('content_type')) ? old('content_type') : ($fields['content_type'] ?? 'news') }}" maxlength="12" autocomplete="off" required>
                    <datalist id="content-types"><option value="news">News</option><option value="blog">Blog</option></datalist>
                @else
                    <select id="content-type" name="content_type" class="form-select">@foreach (['news' => 'News', 'blog' => 'Blog'] as $value => $label)<option value="{{ $value }}" @selected(old('content_type', $fields['content_type'] ?? 'news') === $value)>{{ $label }}</option>@endforeach</select>
                @endif
            </div>
        </div>
        <x-cms.field name="headline" label="Headline" :value="$fields['headline'] ?? ''" :required="true" max="255" />
        <x-cms.field name="slug" label="URL slug" :value="$fields['slug'] ?? ''" max="180" help="Leave blank to generate from the headline. Published URLs stay fixed." />
        <x-cms.field name="summary" label="Summary" type="textarea" rows="3" :value="$fields['summary'] ?? ''" max="3000" />
        <x-cms.field name="body" label="Article body" type="richtext" rows="15" :value="$fields['body'] ?? ''" max="200000" help="Formatting buttons insert HTML around selected text. Edit link destinations in the source. Save, then preview the sanitized result." />
        @if ($workspace)
        <p class="small text-secondary" data-news-word-count>0 words</p>
        @endif
        <div class="row g-3 mb-3">
            <div class="col-12 col-lg-6"><label for="category-id" class="form-label">Category</label><select id="category-id" name="category_id" class="form-select" required><option value="">Select category</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $fields['category_id'] ?? '') == $category->id)>{{ $category->default_name }}{{ $category->is_active ? '' : ' (hidden)' }}</option>@endforeach</select></div>
            <div class="col-12 col-lg-6"><label for="author-id" class="form-label">Author</label><select id="author-id" name="author_id" class="form-select" required>@foreach ($authors as $author)<option value="{{ $author->id }}" @selected(old('author_id', $fields['author_id'] ?? '') == $author->id)>{{ $author->name }}</option>@endforeach</select></div>
            @foreach (['featured_media_id' => 'Featured image', 'og_image_media_id' => 'Social image'] as $key => $label)
            <div class="col-12 col-lg-6"><label for="{{ $key }}" class="form-label">{{ $label }}</label><select id="{{ $key }}" name="{{ $key }}" class="form-select"><option value="">None</option>@foreach ($media as $image)<option value="{{ $image->id }}" @selected(old($key, $fields[$key] ?? '') == $image->id)>#{{ $image->id }} · {{ $image->alt_text ?: $image->original_filename }} ({{ $image->visibility->value }})</option>@endforeach</select><x-cms.media-picker :name="$key" :value="$fields[$key] ?? null" /><div class="form-text">Private media may be saved in drafts. Release an image with cleared rights and alternative text before editorial submission.</div></div>
            @endforeach
            @if ($featuredImage)
            <div class="col-12 small">
                <a href="{{ route('admin.media.edit', $featuredImage) }}">Edit featured image caption and alternative text</a>
                @if ($featuredImage->caption)<p class="mb-0">{{ $featuredImage->caption }}</p>@endif
                @if ($featuredImage->alt_text)<p class="mb-0">Alternative text: {{ $featuredImage->alt_text }}</p>@endif
            </div>
            @endif
            <div class="col-12 col-lg-6"><x-cms.field name="event_date" label="Event date" type="date" :value="$fields['event_date'] ?? ''" /></div>
            <div class="col-12 col-lg-6"><x-cms.field name="event_occurred_at" label="Event time (UTC)" type="datetime-local" :value="\App\Support\CmsContent::dateInput($fields['event_occurred_at'] ?? null)" /></div>
        </div>
        <fieldset class="border rounded p-3 mb-3"><legend class="float-none w-auto px-2 fs-6">Homepage selection</legend>
            <x-cms.check name="is_featured" label="Eligible for featured News" :value="$fields['is_featured'] ?? false" />
            <x-cms.check name="is_story" label="Include in Stories" :value="$fields['is_story'] ?? false" />
            <x-cms.field name="story_expires_at" label="Optional story expiration (UTC)" type="datetime-local" :value="\App\Support\CmsContent::dateInput($fields['story_expires_at'] ?? null)" />
        </fieldset>
        <fieldset class="border rounded p-3 mb-3"><legend class="float-none w-auto px-2 fs-6">Sources and evidence</legend>
            <p class="small">Record actual attribution and evidence. A valid URL alone does not verify a story. All translations in this revision are reviewed together.</p>
            <div data-repeat-list="sources" data-next-index="{{ $sources ? max(array_map('intval', array_keys($sources))) + 1 : 0 }}">
                @foreach ($sources as $index => $source) @include('admin.cms.articles.source', compact('index', 'source')) @endforeach
            </div>
            <template data-repeat-template="sources">@include('admin.cms.articles.source', ['index' => '__INDEX__', 'source' => []])</template>
            <button type="button" class="btn btn-outline-dark" data-repeat-add="sources">Add source</button>
        </fieldset>
        <details class="border rounded p-3 mb-3"><summary class="fw-semibold">SEO and sharing metadata</summary>
            @foreach (['seo_title' => 'SEO title', 'seo_description' => 'Meta description', 'canonical_url' => 'Canonical URL', 'og_title' => 'Social title', 'og_description' => 'Social description'] as $key => $label)
            <x-cms.field :name="$key" :label="$label" :value="$fields[$key] ?? ''" :max="in_array($key, ['seo_title', 'og_title']) ? 255 : 500" />
            @endforeach
            @if ($workspace)<x-cms.field name="focus_keyword" label="Focus keyword or topic" :value="$fields['focus_keyword'] ?? ''" max="120" />@endif
            <x-cms.check name="robots_index" label="Allow indexing on the production site" :value="$fields['robots_index'] ?? true" />
        </details>
        @if ($article->published_at)<x-cms.check name="is_significant_correction" label="Substantive correction (updates the public correction notice)" :value="true" />@endif
        <x-cms.field name="correction_reason" label="Correction reason (required for substantive corrections)" type="textarea" rows="3" :value="$copy['correction_reason'] ?? ''" max="3000" />
        @if ($workspace && $categories->where('is_active', true)->isEmpty())
            <p class="small" id="editor-category-required">Saving a draft requires an active category. @can('categories.manage')<a href="{{ route('admin.categories.create') }}">Add a category</a>.@endcan</p>
        @endif
        <div class="d-flex flex-wrap gap-2"><button type="submit" class="btn btn-admin-red" @if($workspace && $categories->where('is_active', true)->isEmpty()) disabled aria-describedby="editor-category-required" @endif>Save Draft</button><a class="btn btn-outline-dark" href="{{ route('admin.articles.index') }}">Cancel</a></div>
    </form>
    @endcan
    @if ($article->exists)
    <a class="btn btn-outline-dark mt-3" href="{{ route('admin.articles.preview', ['article' => $article, 'locale' => $locale]) }}" target="_blank" rel="noopener">Preview saved revision</a>
    @if ($article->status === \App\Enums\ArticleStatus::Published && $article->translations->firstWhere('locale', $locale))
    <a class="btn btn-outline-dark mt-3" href="{{ route($article->content_type->value === 'blog' ? 'blog.show' : 'news.show', ['slug' => $article->translations->firstWhere('locale', $locale)->slug, 'locale' => $locale]) }}">View public article</a>
    @endif
    @endif
</section>
@if ($workspace && Gate::allows($article->exists ? 'update' : 'create', $article->exists ? $article : \App\Models\Article::class))
@include('admin.ai.news-editor-tools')
@endif
@if ($article->exists)
<section class="admin-card p-3 p-lg-4 mb-4"><h2 class="h5">Editorial workflow</h2>
    @if (! empty($copy['verification_report']))<p>Verified manually by user #{{ $copy['verification_report']['reviewer_id'] }} · {{ $copy['verification_report']['reviewed_at'] }}</p><p>{{ $copy['verification_report']['notes'] }}</p>@endif
    @if (! empty($copy['approval']))<p>Approved by user #{{ $copy['approval']['actor_id'] }} · {{ $copy['approval']['approved_at'] }}</p>@endif
    @if ($state === 'scheduled')<p>Scheduled for {{ $copy['scheduled_at'] }}. Automatic execution depends on the existing approved-revisions scheduler settings.</p>@endif
    <form method="POST" action="{{ route('admin.articles.action', ['article' => $article, 'action' => 'submit']) }}" data-single-submit novalidate>
        @csrf
        @if ($workspace)<input type="hidden" name="workspace" value="1"><input type="hidden" name="editor_locale" value="{{ $locale }}">@endif
        <input type="hidden" name="revision_id" value="{{ $article->current_revision_id ?? 0 }}">
        <x-cms.field name="notes" label="Review, approval or withdrawal notes" type="textarea" rows="3" max="5000" />
        @if (in_array('schedule', $available))
            <div class="row g-3">
                <div class="col-12 col-lg-6"><x-cms.field name="scheduled_at" :label="$workspace ? 'Schedule date and time' : 'Schedule time (UTC)'" type="datetime-local" /></div>
                <div class="col-12 col-lg-6">
                    <label for="schedule-timezone" class="form-label fw-semibold">Schedule timezone</label>
                    <input id="schedule-timezone" name="schedule_timezone" class="form-control" list="schedule-timezones" value="{{ old('schedule_timezone', 'UTC') }}" required>
                    <datalist id="schedule-timezones">
                        @foreach (timezone_identifiers_list() as $zone)<option value="{{ $zone }}">@endforeach
                    </datalist>
                </div>
            </div>
        @endif
        <label class="form-check admin-check"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required><span>Confirm this editorial action</span></label>
        <div class="d-flex flex-wrap gap-2 mt-3">
        @foreach ($available as $action)
        @php $ability = in_array($action, ['approve','publish','schedule','cancel-schedule','withdraw']) ? 'publish' : ($action === 'delete' ? 'delete' : 'update'); @endphp
        @can($ability, $article)<button type="submit" name="operation" value="{{ $action }}" class="btn {{ $action === 'publish' ? 'btn-admin-red' : 'btn-outline-dark' }}" formaction="{{ route('admin.articles.action', ['article' => $article, 'action' => $action]) }}">{{ $workspace && $action === 'submit' ? 'Submit for Review' : ucfirst(str_replace('-', ' ', $action)) }}</button>@endcan
        @endforeach
        </div>
    </form>
</section>
@include('admin.cms.history', ['kind' => 'article'])
@endif
@endsection
