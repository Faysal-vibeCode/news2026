<div class="news-editor-section" role="group" aria-label="Generate News">
    <div class="news-editor-fields">
        <div>
            <label for="editor-provider">AI Provider</label>
            <div class="news-editor-choice">
                <input id="editor-provider" class="form-control" maxlength="150" list="editor-providers" placeholder="Select or type provider" autocomplete="off" @disabled($providerChoices->isEmpty())>
                <datalist id="editor-providers">@foreach ($providerChoices as $provider)<option value="{{ $provider['name'] }} (#{{ $provider['id'] }})">@endforeach</datalist>
            </div>
        </div>
        <div>
            <label for="editor-model">AI Model</label>
            <div class="news-editor-choice">
                <input id="editor-model" class="form-control" maxlength="120" list="editor-models" placeholder="Select or type model" autocomplete="off" @disabled($providerChoices->isEmpty())>
                <datalist id="editor-models"></datalist>
            </div>
        </div>
        <div>
            <label for="content-type">Content Type</label>
            <div class="news-editor-choice">
                <input id="content-type" form="news-editor-form" name="content_type" class="form-control" list="content-types" value="{{ is_string(old('content_type')) ? old('content_type') : ($article->exists ? $fields['content_type'] : '') }}" placeholder="News / Blog / Approved type" maxlength="12" autocomplete="off">
                <datalist id="content-types"><option value="news">News</option><option value="blog">Blog</option></datalist>
            </div>
        </div>
        <div>
            <label for="editor-research">Resource From</label>
            <div class="news-editor-choice">
                <input id="editor-research" class="form-control" list="editor-research-options" placeholder="Select or type source" autocomplete="off" maxlength="535" @if($editor && ! $article->exists) data-refresh-url="{{ route('admin.news-editor.resources') }}" @else disabled @endif>
                <datalist id="editor-research-options">@foreach ($editor['research'] ?? [] as $run)<option value="{{ $run['topic'] }} (#{{ $run['id'] }})" label="{{ $run['locale'] }}">@endforeach</datalist>
            </div>
        </div>
    </div>
    <div class="news-editor-resources" role="group" aria-label="Source options">
        @foreach (['Google' => 'Google Custom Search is unavailable', 'Yahoo' => 'Yahoo web search is unavailable', 'Bing' => 'Bing Search is unavailable'] as $name => $reason)
        <button type="button" class="news-editor-chip" aria-disabled="true" aria-label="{{ $reason }}" title="{{ $reason }}">{{ $name }}</button>
        @endforeach
        @if ($editor && ! $article->exists)
        <button type="button" class="news-editor-chip" data-editor-panel="editor-research-settings" aria-controls="editor-research-settings" aria-expanded="false">RSS</button>
        @else
        <button type="button" class="news-editor-chip" disabled>RSS</button>
        @endif
        <button type="button" class="news-editor-chip" data-editor-focus="editor-source-url">Direct URL</button>
        @if ($editor && ! $article->exists)
        <button type="button" class="news-editor-chip" data-editor-panel="editor-generation-options" aria-controls="editor-generation-options" aria-expanded="false">Other</button>
        @else
        <button type="button" class="news-editor-chip" disabled>Other</button>
        @endif
    </div>
    @if ($editor && ! $article->exists)
    @include('admin.ai.news-editor-research')
    @endif
    <div class="news-editor-field">
        <label for="editor-topic">News topic / AI prompt</label>
        <textarea id="editor-topic" class="form-control news-editor-topic" maxlength="500" placeholder="Enter a news topic or custom generation instructions..." @disabled($article->exists || ! $editor)></textarea>
    </div>
    <div class="news-editor-field">
        <label for="editor-source-url">Source URL (Optional)</label>
        <input type="url" id="editor-source-url" class="form-control" placeholder="https://..." maxlength="1000">
    </div>
    @if ($editor && ! $article->exists)
    <div class="news-editor-tool-panel" id="editor-generation-options" hidden>
        <label for="editor-prompt">Custom AI prompt</label>
        <textarea id="editor-prompt" class="form-control mb-3" rows="2" maxlength="2000"></textarea>
        <label for="editor-length">Content length preference</label>
        <select id="editor-length" class="form-select"><option value="standard">Standard</option><option value="brief">Brief</option><option value="extended">Extended</option></select>
    </div>
    @endif
    <button data-editor-action="draft" @disabled($article->exists || $providerChoices->isEmpty()) @if($providerChoices->isEmpty()) aria-describedby="editor-ai-unavailable" @endif type="button" class="news-editor-primary">
        <x-interface-icon name="sparkles" /> Generate News
    </button>
    @if ($providerChoices->isEmpty())
        <p class="news-editor-help" id="editor-ai-unavailable">@if ($editor) Select an enabled and verified model in <a href="{{ route('admin.ai.providers.index') }}">AI Providers &amp; Connections</a>. @else AI generation requires AI management access. @endif</p>
    @endif
    @if ($providerChoices->isNotEmpty() || $imageChoices->isNotEmpty())
        <div class="news-editor-tool-panel" id="editor-consent-panel" hidden>
            <label class="form-check m-0"><input id="editor-ai-consent" class="form-check-input" type="checkbox"><span>Authorize the selected AI operation. Live requests may incur API charges.</span></label>
        </div>
    @endif
</div>
