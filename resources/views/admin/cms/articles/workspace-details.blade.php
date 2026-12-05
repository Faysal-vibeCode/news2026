<details class="news-editor-disclosure" id="editor-article-details" @if($errors->any()) open @endif>
    <summary>Article details</summary>
    <div class="news-editor-tool-panel">
        <x-cms.field name="slug" label="URL slug" :value="$fields['slug'] ?? ''" max="180" help="Leave blank to generate from the headline. Published URLs stay fixed." />
        <x-cms.field name="summary" label="Summary" type="textarea" rows="3" :value="$fields['summary'] ?? ''" max="3000" />
        <div class="row g-3 mb-3">
            <div class="col-12 col-lg-6">
                <label for="author-id">Author</label>
                <select id="author-id" name="author_id" class="form-select" required>@foreach ($authors as $author)<option value="{{ $author->id }}" @selected(old('author_id', $fields['author_id'] ?? '') == $author->id)>{{ $author->name }}</option>@endforeach</select>
            </div>
            @include('admin.cms.articles.media-fields', ['workspace' => true])
            <div class="col-12 col-lg-6"><x-cms.field name="event_date" label="Event date" type="date" :value="$fields['event_date'] ?? ''" /></div>
            <div class="col-12 col-lg-6"><x-cms.field name="event_occurred_at" label="Event time (UTC)" type="datetime-local" :value="\App\Support\CmsContent::dateInput($fields['event_occurred_at'] ?? null)" /></div>
        </div>
        <fieldset class="border rounded p-3 mb-3"><legend class="float-none w-auto px-2 fs-6">Homepage selection</legend>
            <x-cms.check name="is_featured" label="Eligible for featured News" :value="$fields['is_featured'] ?? false" />
            <x-cms.check name="is_story" label="Include in Stories" :value="$fields['is_story'] ?? false" />
            <x-cms.field name="story_expires_at" label="Optional story expiration (UTC)" type="datetime-local" :value="\App\Support\CmsContent::dateInput($fields['story_expires_at'] ?? null)" />
        </fieldset>
        @include('admin.cms.articles.sources')
        <details class="news-editor-disclosure">
            <summary>Sharing metadata</summary>
            @foreach (['canonical_url' => 'Canonical URL', 'og_title' => 'Social title', 'og_description' => 'Social description'] as $key => $label)
            <x-cms.field :name="$key" :label="$label" :value="$fields[$key] ?? ''" :max="$key === 'og_title' ? 255 : 500" />
            @endforeach
            <x-cms.field name="focus_keyword" label="Focus keyword or topic" :value="$fields['focus_keyword'] ?? ''" max="120" />
            <x-cms.check name="robots_index" label="Allow indexing on the production site" :value="$fields['robots_index'] ?? true" />
        </details>
        @if ($article->published_at)<x-cms.check name="is_significant_correction" label="Substantive correction (updates the public correction notice)" :value="true" />@endif
        <x-cms.field name="correction_reason" label="Correction reason (required for substantive corrections)" type="textarea" rows="3" :value="$copy['correction_reason'] ?? ''" max="3000" />
    </div>
</details>
