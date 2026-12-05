<fieldset class="border rounded p-3 mb-3"><legend class="float-none w-auto px-2 fs-6">Sources and evidence</legend>
            <p class="small">Record actual attribution and evidence. A valid URL alone does not verify a story. All translations in this revision are reviewed together.</p>
            <div data-repeat-list="sources" data-next-index="{{ $sources ? max(array_map('intval', array_keys($sources))) + 1 : 0 }}">
                @foreach ($sources as $index => $source) @include('admin.cms.articles.source', compact('index', 'source')) @endforeach
            </div>
            <template data-repeat-template="sources">@include('admin.cms.articles.source', ['index' => '__INDEX__', 'source' => []])</template>
            <button type="button" class="btn btn-outline-dark" data-repeat-add="sources">Add source</button>
        </fieldset>
