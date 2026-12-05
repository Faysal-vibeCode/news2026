<details class="news-editor-disclosure" @if(in_array($state, ['verification_pending','verified','approved','scheduled'], true) || $errors->has('notes')) open @endif>
    <summary>Editorial workflow</summary>
    <section class="news-editor-tool-panel" aria-label="Editorial workflow">
        <p>Public state: <strong>{{ $article->status->value }}</strong> · Working revision: <strong>{{ $state }}</strong></p>
        @can('articles.verify')<a href="{{ route('admin.articles.validation', $article) }}">Claim-Level Validation</a>@endcan
        @if (! empty($copy['verification_report']))<p>Verified manually by user #{{ $copy['verification_report']['reviewer_id'] }} · {{ $copy['verification_report']['reviewed_at'] }}</p><p>{{ $copy['verification_report']['notes'] }}</p>@endif
        @if (! empty($copy['approval']))<p>Approved by user #{{ $copy['approval']['actor_id'] }} · {{ $copy['approval']['approved_at'] }}</p>@endif
        @if ($state === 'scheduled')<p>Scheduled for {{ $copy['scheduled_at'] }}. Automatic execution depends on the existing approved-revisions scheduler settings.</p>@endif
        @if ($article->status === \App\Enums\ArticleStatus::Published && $article->translations->firstWhere('locale', $locale))
        <p><a href="{{ route($article->content_type->value === 'blog' ? 'blog.show' : 'news.show', ['slug' => $article->translations->firstWhere('locale', $locale)->slug, 'locale' => $locale]) }}">View public article</a></p>
        @endif
        @php($workflowActions = array_diff($available, ['submit', 'schedule']))
        @if ($workflowActions)
        <form method="POST" action="{{ $actionRoute('submit') }}" data-single-submit>
            @csrf
            <input type="hidden" name="workspace" value="1">
            <input type="hidden" name="editor_locale" value="{{ $locale }}">
            <input type="hidden" name="revision_id" value="{{ $article->current_revision_id }}">
            <x-cms.field name="notes" label="Review, approval or withdrawal notes" type="textarea" rows="3" max="5000" />
            <label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required><span>Confirm this editorial action</span></label>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($workflowActions as $action)
                @php($ability = in_array($action, ['approve','publish','cancel-schedule','withdraw'], true) ? 'publish' : ($action === 'delete' ? 'delete' : 'update'))
                @can($ability, $article)
                <button type="submit" name="operation" value="{{ $action }}" formaction="{{ $actionRoute($action) }}" class="news-editor-secondary">{{ ucfirst(str_replace('-', ' ', $action)) }}</button>
                @endcan
                @endforeach
            </div>
        </form>
        @endif
    </section>
    @include('admin.cms.history', ['kind' => 'article'])
</details>
