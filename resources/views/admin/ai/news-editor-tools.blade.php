<div class="news-editor-tools" role="group" aria-label="Editorial tools">
    @foreach ([
        'rewrite' => ['AI Rewrite', 'rewrite', $providerChoices->isEmpty()],
        'translate' => ['Translate', 'translate', ! $article->exists || $providerChoices->isEmpty()],
        'fact_check' => ['Fact Check', 'shield', Gate::denies('articles.verify')],
        'image' => ['Generate Image', 'image-ai', $imageChoices->isEmpty()],
        'seo_optimize' => ['SEO Optimize', 'search', $providerChoices->isEmpty()],
        'duplicates' => ['Duplicate Check', 'copy', false],
    ] as $task => [$text, $icon, $disabled])
        @if (in_array($task, ['rewrite', 'translate', 'image', 'seo_optimize'], true))
        <button type="button" data-editor-panel="editor-tool-{{ $task }}" aria-controls="editor-tool-{{ $task }}" aria-expanded="false" @if(in_array($task, ['rewrite', 'seo_optimize'], true)) @disabled($disabled) @endif>
            <x-interface-icon :name="$icon" />{{ $text }}
        </button>
        @else
        <button type="button" data-editor-action="{{ $task }}" @disabled($disabled)><x-interface-icon :name="$icon" />{{ $text }}</button>
        @endif
    @endforeach
</div>
<div class="news-editor-tool-panel" id="editor-tool-rewrite" hidden>
    <label for="editor-scope">Rewrite scope</label>
    <select id="editor-scope" class="form-select mb-3"><option value="headline">Headline</option><option value="selection">Selected body text</option><option value="article">Full article</option></select>
    <label for="editor-instruction">Rewrite instructions</label>
    <textarea id="editor-instruction" class="form-control mb-3" rows="2" maxlength="2000"></textarea>
    <button data-editor-action="rewrite" @disabled($providerChoices->isEmpty()) type="button" class="news-editor-secondary">Run Rewrite</button>
</div>
<div class="news-editor-tool-panel" id="editor-tool-translate" hidden>
    @if ($article->exists && $providerChoices->isNotEmpty())
        <label for="editor-language">Target language</label>
        <input id="editor-language" class="form-control mb-3" list="editor-languages" maxlength="16" placeholder="Locale code" autocomplete="off">
        <datalist id="editor-languages">@foreach ($locales as $language)<option value="{{ $language->code }}" label="{{ $language->native_name }}">@endforeach</datalist>
        <button data-editor-action="translate" type="button" class="news-editor-secondary">Run Translation</button>
    @else
        <p class="m-0">{{ $article->exists ? 'Translation requires a verified model.' : 'Save a draft to translate its working revision.' }}</p>
    @endif
</div>
<div class="news-editor-tool-panel" id="editor-tool-image" hidden>
    @if ($imageChoices->isEmpty())
        <p class="m-0" id="editor-image-unavailable">Image generation is available with an isolated OpenAI fixture. Live image generation is unavailable.</p>
    @else
        <div class="news-editor-fields">
            <div><label for="editor-image-provider">Image provider</label><select id="editor-image-provider" class="form-select">@foreach ($imageChoices as $provider)<option value="{{ $provider['id'] }}">{{ $provider['name'] }}</option>@endforeach</select></div>
            <div><label for="editor-image-model">Image model</label><input id="editor-image-model" class="form-control" value="{{ $editor['imageModel'] }}" readonly></div>
        </div>
        <div class="news-editor-field"><label for="editor-ratio">Aspect ratio</label><select id="editor-ratio" class="form-select">@foreach (\App\Services\Ai\EditorImage::SIZES as $ratio => $size)<option value="{{ $ratio }}">{{ $ratio }}</option>@endforeach</select></div>
        <div class="news-editor-field"><label for="editor-image-prompt">Illustration prompt</label><textarea id="editor-image-prompt" class="form-control" rows="3" maxlength="2000"></textarea></div>
        <div class="news-editor-field"><label for="editor-image-alt">Image alternative text</label><input id="editor-image-alt" class="form-control" maxlength="300"></div>
        <div class="news-editor-field"><label for="editor-image-caption">Image caption</label><input id="editor-image-caption" class="form-control" maxlength="500"></div>
        <button data-editor-action="image" type="button" class="news-editor-secondary">Generate Illustration</button>
    @endif
</div>
<div class="news-editor-tool-panel" id="editor-tool-seo_optimize" hidden>
    <label for="editor-seo-instruction">SEO instructions</label>
    <textarea id="editor-seo-instruction" class="form-control mb-3" rows="2" maxlength="2000"></textarea>
    <button data-editor-action="seo_optimize" @disabled($providerChoices->isEmpty()) type="button" class="news-editor-secondary">Run SEO Optimization</button>
</div>
<div data-editor-status role="status" aria-live="polite"></div>
<div data-editor-result role="region" tabindex="-1" aria-label="Editorial result" hidden></div>
