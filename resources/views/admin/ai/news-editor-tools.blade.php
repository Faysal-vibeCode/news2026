<section class="admin-card p-3 p-lg-4 mb-4"
    data-news-editor
    data-article="{{ $article->id }}"
    data-operation-url="{{ route('admin.news-editor.operate', ['operation' => '__operation__']) }}"
    data-published="{{ $article->published_at ? '1' : '0' }}">
    <h2 class="h5">Editorial tools</h2>
    <div class="d-flex flex-wrap gap-2 mb-3">
        @can('articles.verify')
        <button data-editor-action="fact_check" type="button" class="btn btn-outline-dark">Fact Check</button>
        @endcan
        <button data-editor-action="duplicates" type="button" class="btn btn-outline-dark">Duplicate Check</button>
        <button data-editor-action="auto_meta" type="button" class="btn btn-outline-dark">Auto Generate SEO &amp; Meta</button>
    </div>

    @if ($editor)
        @php
            $providerChoices = $editor['providers']->map(fn ($provider) => ['id' => $provider->id, 'name' => $provider->display_name, 'model' => $provider->model_identifier]);
            $imageChoices = $editor['imageProviders']->map(fn ($provider) => ['id' => $provider->id, 'name' => $provider->display_name, 'model' => $editor['imageModel']]);
        @endphp
        <template data-editor-config>{{ json_encode(['providers' => $providerChoices, 'imageProviders' => $imageChoices, 'defaults' => $editor['defaults'], 'research' => $editor['research']], JSON_THROW_ON_ERROR) }}</template>
        <details class="border rounded p-3 mb-3" @if (! $article->exists) open @endif>
            <summary class="fw-semibold">AI text tools</summary>
            @if ($providerChoices->isEmpty())
                <p class="mt-3 mb-0" id="editor-ai-unavailable">Text generation requires an enabled and verified model. Check <a href="{{ route('admin.ai.providers.index') }}">AI Providers &amp; Connections</a> for the current status.</p>
            @endif
                <div class="row g-3 my-1">
                    <div class="col-12 col-lg-6"><label for="editor-provider" class="form-label">AI provider</label><input id="editor-provider" class="form-control" maxlength="120" list="editor-providers" autocomplete="off" @disabled($providerChoices->isEmpty())>
                        <datalist id="editor-providers">@foreach ($providerChoices as $provider)<option value="{{ $provider['name'] }} (#{{ $provider['id'] }})">@endforeach</datalist></div>
                    <div class="col-12 col-lg-6"><label for="editor-model" class="form-label">AI model</label><input id="editor-model" class="form-control" maxlength="120" list="editor-models" autocomplete="off" @disabled($providerChoices->isEmpty())><datalist id="editor-models"></datalist></div>
                </div>

                @if (! $article->exists)
                <fieldset class="mt-3 mb-4">
                    <legend class="h6">Generate News</legend>
                    <div class="mb-3"><label for="editor-topic" class="form-label">News topic</label><input id="editor-topic" class="form-control" maxlength="500"></div>
                    <div class="mb-3"><label for="editor-prompt" class="form-label">Custom AI prompt</label><textarea id="editor-prompt" class="form-control" rows="3" maxlength="2000"></textarea></div>
                    <div class="mb-3"><label for="editor-length" class="form-label">Content length preference</label><select id="editor-length" class="form-select"><option value="standard">Standard</option><option value="brief">Brief</option><option value="extended">Extended</option></select></div>
                    <div class="mb-3"><label for="editor-research" class="form-label">Resource From</label>
                        <input id="editor-research" class="form-control" list="editor-research-options" autocomplete="off" maxlength="535" aria-describedby="editor-research-help" data-refresh-url="{{ route('admin.news-editor.resources') }}">
                        <datalist id="editor-research-options">
                            @foreach ($editor['research'] as $run)
                            <option value="{{ $run['topic'] }} (#{{ $run['id'] }})" label="{{ $run['locale'] }}">@endforeach
                        </datalist>
                        <div class="form-text" id="editor-research-help">Leave blank to use only direct source URLs and reviewed excerpts. Type a reviewed research title to select additional evidence.</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-dark mb-3" data-refresh-evidence>Refresh Reviewed Evidence</button>
                    <div data-editor-evidence></div>
                    <button data-editor-action="draft" @disabled($providerChoices->isEmpty()) type="button" class="btn btn-admin-red">Generate News</button>
                </fieldset>
                @endif

                <div class="mb-3"><label for="editor-instruction" class="form-label">Rewrite or SEO instructions</label><textarea id="editor-instruction" class="form-control" rows="2" maxlength="2000"></textarea></div>
                <div class="d-flex flex-wrap align-items-end gap-2 mb-3">
                    <div><label for="editor-scope" class="form-label">Rewrite scope</label><select id="editor-scope" class="form-select"><option value="headline">Headline</option><option value="selection">Selected body text</option><option value="article">Full article</option></select></div>
                    <button data-editor-action="rewrite" @disabled($providerChoices->isEmpty()) type="button" class="btn btn-outline-dark">AI Rewrite</button>
                    <button data-editor-action="seo_optimize" @disabled($providerChoices->isEmpty()) type="button" class="btn btn-outline-dark">SEO Optimize</button>
                </div>
                <p class="small">Full-body proposals use plain paragraphs. Review formatting and links when applying.</p>

                    <div class="d-flex flex-wrap align-items-end gap-2 mb-3">
                        <div>
                            <label for="editor-language" class="form-label">Target language</label>
                            <input id="editor-language" class="form-control" list="editor-languages" maxlength="16" placeholder="Locale code" autocomplete="off" @disabled(! $article->exists || $providerChoices->isEmpty())>
                            <datalist id="editor-languages">@foreach ($locales as $language)<option value="{{ $language->code }}" label="{{ $language->native_name }}">@endforeach</datalist>
                        </div>
                        <button data-editor-action="translate" @disabled(! $article->exists || $providerChoices->isEmpty()) type="button" class="btn btn-outline-dark">Translate</button>
                    </div>
                    @if (! $article->exists)<p class="small mb-0">Save a draft to translate its working revision.</p>@endif
        </details>

        <details class="border rounded p-3 mb-3">
            <summary class="fw-semibold">Research and Resource Settings</summary>
            <p class="mt-3 mb-2">Approved RSS and Atom feeds, including official publishers, supply discoverable evidence. Direct references come from the article form.</p>
            <ul class="small">
                @foreach ($editor['resourceAvailability'] as $source)
                <li><strong>{{ $source['name'] }}</strong> {{ $source['status'] }}</li>
                @endforeach
            </ul>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <a class="btn btn-outline-dark" href="{{ route('admin.research.sources') }}" target="_blank" rel="noopener">Resource Settings</a>
                <a class="btn btn-outline-dark" href="{{ route('admin.research.index') }}" target="_blank" rel="noopener">Research History</a>
            </div>
            @if ($editor['retrievalEnabled'] && $editor['feeds']->isNotEmpty())
            <form method="POST" action="{{ route('admin.research.store') }}" target="_blank" data-editor-retrieval>
                @csrf
                <input type="hidden" name="request_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div class="mb-2"><label for="editor-research-topic" class="form-label">Research topic</label><input id="editor-research-topic" name="topic" class="form-control" required maxlength="500"></div>
                <div class="mb-2"><label for="editor-research-locale" class="form-label">Research language</label><select id="editor-research-locale" name="locale" class="form-select">@foreach ($locales as $language)<option value="{{ $language->code }}" @selected($language->code === $locale)>{{ $language->native_name }}</option>@endforeach</select></div>
                <fieldset class="mb-2">
                    <legend class="h6">Approved feeds (up to four)</legend>
                    @foreach ($editor['feeds'] as $feed)
                        <label class="form-check"><input class="form-check-input" type="checkbox" name="source_ids[]" value="{{ $feed->id }}"><span>{{ $feed->name }} · {{ $feed->host }}</span></label>
                    @endforeach
                </fieldset>
                <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required><span>Authorize retrieval from these approved feeds.</span></label>
                <button type="submit" class="btn btn-outline-dark">Retrieve Evidence in a New Tab</button>
            </form>
            @else
                <p class="small mb-0">{{ $editor['retrievalEnabled'] ? 'Add at least one approved feed in Resource Settings.' : 'External retrieval is disabled in this environment.' }}</p>
            @endif
        </details>

        @can('media.manage')
        <details class="border rounded p-3 mb-3">
            <summary class="fw-semibold">AI Image</summary>
            @if ($imageChoices->isEmpty())
                <p class="mt-3 mb-2" id="editor-image-unavailable">Image generation is available only with an isolated OpenAI fixture connection. Live image generation is unavailable.</p>
            @endif
            <fieldset @disabled($imageChoices->isEmpty())>
                <div class="row g-3 my-1">
                    <div class="col-12 col-md-6"><label for="editor-image-provider" class="form-label">Image provider</label><select id="editor-image-provider" class="form-select">@foreach ($imageChoices as $provider)<option value="{{ $provider['id'] }}">{{ $provider['name'] }}</option>@endforeach</select></div>
                    <div class="col-12 col-md-6"><label for="editor-image-model" class="form-label">Image model</label><input id="editor-image-model" class="form-control" value="{{ $editor['imageModel'] }}" readonly></div>
                    <div class="col-12 col-md-6"><label for="editor-ratio" class="form-label">Aspect ratio</label><select id="editor-ratio" class="form-select">@foreach (\App\Services\Ai\EditorImage::SIZES as $ratio => $size)<option value="{{ $ratio }}">{{ $ratio }}</option>@endforeach</select></div>
                    <div class="col-12"><label for="editor-image-prompt" class="form-label">Illustration prompt</label><textarea id="editor-image-prompt" class="form-control" rows="3" maxlength="2000"></textarea></div>
                    <div class="col-12 col-lg-6"><label for="editor-image-alt" class="form-label">Image alternative text</label><input id="editor-image-alt" class="form-control" maxlength="300"></div>
                    <div class="col-12 col-lg-6"><label for="editor-image-caption" class="form-label">Image caption</label><input id="editor-image-caption" class="form-control" maxlength="500"></div>
                </div>
                <p class="small">Isolated illustration fixture. Public release is blocked.</p>
                <button data-editor-action="image" @disabled($imageChoices->isEmpty()) type="button" class="btn btn-outline-dark">Generate Image</button>
            </fieldset>
        </details>
        @endcan
        @if ($providerChoices->isNotEmpty() || $imageChoices->isNotEmpty())
        <label class="form-check mb-3"><input id="editor-ai-consent" class="form-check-input" type="checkbox"><span>Authorize the selected AI operation. Live text requests may incur API charges when enabled.</span></label>
        @endif
    @endif
    <div data-editor-status role="status" aria-live="polite"></div>
    <div data-editor-result class="mt-3" tabindex="-1" aria-label="Editorial result" hidden></div>
</section>
