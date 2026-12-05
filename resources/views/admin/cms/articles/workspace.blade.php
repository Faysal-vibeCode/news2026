@php
$providerChoices = collect($editor['providers'] ?? [])->map(fn ($provider) => ['id' => $provider->id, 'name' => $provider->display_name, 'model' => $provider->model_identifier]);
$imageChoices = collect($editor['imageProviders'] ?? [])->map(fn ($provider) => ['id' => $provider->id, 'name' => $provider->display_name, 'model' => $editor['imageModel']]);
$canEdit = Gate::allows($article->exists ? 'update' : 'create', $article->exists ? $article : \App\Models\Article::class);
$canSchedule = $canEdit && in_array('schedule', $available, true) && Gate::allows('publish', $article);
$canSubmit = $canEdit && $article->exists && in_array('submit', $available, true);
$needsCategory = $categories->where('is_active', true)->isEmpty();
$actionRoute = fn (string $action) => route('admin.articles.action', ['article' => $article, 'action' => $action]);
@endphp
<script defer src="{{ asset('assets/js/news-editor.js').'?v='.config('asset_versions')['js/news-editor.js'] }}"></script>
<section class="news-editor"
    data-news-editor
    data-article="{{ $article->id }}"
    data-operation-url="{{ route('admin.news-editor.operate', ['operation' => '__operation__']) }}"
    data-published="{{ $article->published_at ? '1' : '0' }}">
    <h1 class="news-editor-title"><x-interface-icon name="sparkles" />AI News Editor</h1>
    @if ($canEdit)
    <template data-editor-config>{{ json_encode(['providers' => $providerChoices, 'imageProviders' => $imageChoices, 'defaults' => $editor['defaults'] ?? [], 'research' => $editor['research'] ?? []], JSON_THROW_ON_ERROR) }}</template>
    @include('admin.ai.news-editor-generation')
    <form method="POST" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}" id="news-editor-form" data-single-submit novalidate>
        @csrf
        @if ($article->exists) @method('PUT') @endif
        <input type="hidden" name="workspace" value="1">
        <input type="hidden" name="editor_ai_run_id" value="{{ old('editor_ai_run_id') }}">
        <input type="hidden" name="revision_id" value="{{ $article->current_revision_id ?? 0 }}">
        @if ($article->exists)<input type="hidden" name="locale" value="{{ $locale }}">@endif
        <section class="news-editor-section" aria-labelledby="news-editor-writing">
            <h2 id="news-editor-writing">News Editor</h2>
            <x-cms.field name="headline" label="Headline" :value="$fields['headline'] ?? ''" :required="true" max="255" placeholder="Enter or generate headline" />
            <label for="field-body">Article Content</label>
            <div class="news-editor-composer">
                <div class="news-editor-toolbar" role="group" aria-label="Article formatting">
                    @foreach ([
                        'strong' => ['bold', 'Bold'], 'em' => ['italic', 'Italic'], 'u' => ['underline', 'Underline'],
                        'h2' => ['heading', 'Heading'], 'ul' => ['bullets', 'Bulleted list'], 'ol' => ['numbers', 'Numbered list'], 'a' => ['link', 'Link'],
                    ] as $tag => [$icon, $text])
                    <button type="button" data-editor-format="{{ $tag }}" title="{{ $text }}" aria-label="{{ $text }}"><x-interface-icon :name="$icon" /></button>
                    @endforeach
                    @can('media.manage')
                    <button type="button" data-open-media-picker="featured_media_id" title="Choose featured image" aria-label="Choose featured image"><x-interface-icon name="image" /></button>
                    @endcan
                    <button type="button" data-editor-history="-1" title="Undo" aria-label="Undo" disabled><x-interface-icon name="undo" /></button>
                    <button type="button" data-editor-history="1" title="Redo" aria-label="Redo" disabled><x-interface-icon name="redo" /></button>
                </div>
                <textarea id="field-body" name="body" class="form-control" rows="6" maxlength="200000" placeholder="Write, generate or edit article content...">{{ is_string(old('body')) ? old('body') : ($fields['body'] ?? '') }}</textarea>
                <p data-news-word-count>Word count: 0</p>
            </div>
            @include('admin.ai.news-editor-tools')
        </section>
        <section class="news-editor-section" aria-labelledby="news-editor-seo">
            <h2 id="news-editor-seo">SEO &amp; Metadata</h2>
            <x-cms.field name="seo_title" label="Meta Title" :value="$fields['seo_title'] ?? ''" max="255" placeholder="Enter or generate SEO title" />
            <x-cms.field name="seo_description" label="Meta Description" type="textarea" rows="2" :value="$fields['seo_description'] ?? ''" max="500" placeholder="Enter or generate meta description" />
            <button data-editor-action="auto_meta" type="button" class="news-editor-outline"><x-interface-icon name="sparkles" /> Auto Generate SEO &amp; Meta</button>
        </section>
        <section class="news-editor-section" aria-labelledby="news-editor-publication">
            <h2 id="news-editor-publication">Publication Settings</h2>
            <div class="news-editor-fields">
                <div>
                    <label for="category-id">Category</label>
                    <select id="category-id" name="category_id" class="form-select" required>
                        <option value="">Select category</option>
                        @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $fields['category_id'] ?? '') == $category->id) @disabled(! $category->is_active)>{{ $category->default_name }}{{ $category->is_active ? '' : ' (hidden)' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="article-locale">Language</label>
                    <select id="article-locale" class="form-select" @if ($article->exists) data-editor-locale @else name="locale" @endif>
                        @foreach ($locales as $language)
                        <option value="{{ $language->code }}" @if ($article->exists) data-url="{{ route('admin.news-editor.edit', ['article' => $article, 'locale' => $language->code]) }}" @endif @selected(old('locale', $locale) === $language->code)>{{ $language->native_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="publication-date">Publication date</label>
                    <input type="date" class="form-control" id="publication-date" name="publication_date" form="news-editor-publication-action" value="{{ is_string(old('publication_date')) ? old('publication_date') : '' }}" @disabled(! $canSchedule)>
                </div>
                <div>
                    <label for="publication-time">Publication time</label>
                    <input type="time" class="form-control" id="publication-time" name="publication_time" form="news-editor-publication-action" value="{{ is_string(old('publication_time')) ? old('publication_time') : '' }}" @disabled(! $canSchedule)>
                </div>
            </div>
            @if ($canSchedule)
            <details class="news-editor-disclosure my-2" @if($errors->has('schedule_timezone')) open @endif>
                <summary>Schedule timezone</summary>
                <label for="schedule-timezone" class="visually-hidden">Schedule timezone</label>
                <input id="schedule-timezone" name="schedule_timezone" form="news-editor-publication-action" class="form-control" list="schedule-timezones" value="{{ is_string(old('schedule_timezone')) ? old('schedule_timezone') : 'UTC' }}">
                <datalist id="schedule-timezones">@foreach (timezone_identifiers_list() as $zone)<option value="{{ $zone }}">@endforeach</datalist>
                <label for="editor-schedule-notes" class="mt-3">Scheduling notes</label>
                <textarea id="editor-schedule-notes" name="notes" form="news-editor-publication-action" class="form-control" rows="2" maxlength="5000">{{ is_string(old('notes')) ? old('notes') : '' }}</textarea>
            </details>
            @endif
            @if ($needsCategory)
            <p class="news-editor-help" id="editor-category-required">Saving a draft requires an active category. @can('categories.manage')<a href="{{ route('admin.categories.create') }}">Add a category</a>.@endcan</p>
            @endif
            <div class="news-editor-publication-actions">
                <button type="submit" class="news-editor-secondary" @if ($needsCategory) disabled aria-describedby="editor-category-required" @endif>Save Draft</button>
                @if (isset($copy['translations'][$locale]))
                <a class="news-editor-secondary" href="{{ route('admin.articles.preview', ['article' => $article, 'locale' => $locale]) }}" target="_blank" rel="noopener">Preview</a>
                @else
                <button type="button" class="news-editor-secondary" disabled title="Save a draft before previewing">Preview</button>
                @endif
                <button type="submit" class="news-editor-secondary" form="news-editor-publication-action" @if($canSchedule) formaction="{{ $actionRoute('schedule') }}" @else disabled title="Scheduling requires editorial approval" @endif>Schedule</button>
            </div>
            <button type="submit" class="news-editor-primary" form="news-editor-publication-action" @if($canSubmit) formaction="{{ $actionRoute('submit') }}" @else disabled title="Save a draft before submitting it for editorial review" @endif>Submit for Editorial Review</button>
        </section>
        @include('admin.cms.articles.workspace-details')
    </form>
    @if ($canSchedule || $canSubmit)
    <form method="POST" id="news-editor-publication-action" action="{{ $actionRoute($canSchedule ? 'schedule' : 'submit') }}" data-single-submit>
        @csrf
        <input type="hidden" name="workspace" value="1">
        <input type="hidden" name="editor_locale" value="{{ $locale }}">
        <input type="hidden" name="revision_id" value="{{ $article->current_revision_id ?? 0 }}">
        <input type="hidden" name="confirm" value="yes">
    </form>
    @endif
    @endif
    @if ($article->exists)
    @include('admin.cms.articles.workspace-workflow')
    @endif
</section>
