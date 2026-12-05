<div class="news-editor-tool-panel" id="editor-research-settings" hidden>
            <h3 class="h6">Research and Resource Settings</h3>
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
            <button type="button" class="news-editor-chip mt-2" data-refresh-evidence>Refresh Reviewed Evidence</button>
        </div>

<div data-editor-evidence></div>
