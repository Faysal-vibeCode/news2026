<fieldset class="border rounded p-3 mb-3" data-repeat-row>
    <legend class="float-none w-auto px-2 fs-6">Source</legend>
    <x-cms.field :name="'sources['.$index.'][url]'" label="Original HTTPS URL" type="url" :value="$source['url'] ?? ''" :required="true" max="1000" />
    <x-cms.field :name="'sources['.$index.'][publisher_name]'" label="Publisher" :value="$source['publisher_name'] ?? ''" :required="true" max="190" />
    <label class="form-label" for="source-type-{{ $index }}">Source type</label><select id="source-type-{{ $index }}" class="form-select mb-3" name="sources[{{ $index }}][source_type]">@foreach (['primary','official','secondary'] as $value)<option value="{{ $value }}" @selected(($source['source_type'] ?? 'secondary') === $value)>{{ ucfirst($value) }}</option>@endforeach</select>
    @foreach (['source_published_at' => 'Source publication time (UTC)', 'retrieved_at' => 'Reviewed or retrieved time (UTC)'] as $key => $label)
    <x-cms.field :name="'sources['.$index.']['.$key.']'" :label="$label" type="datetime-local" :value="\App\Support\CmsContent::dateInput($source[$key] ?? null)" :required="$key === 'retrieved_at'" />
    @endforeach
    <x-cms.field :name="'sources['.$index.'][evidence_excerpt]'" label="Supporting evidence excerpt" type="textarea" rows="3" :value="$source['evidence_excerpt'] ?? ''" max="10000" />
    <x-cms.field :name="'sources['.$index.'][verification_notes]'" label="Verification and corroboration notes" type="textarea" rows="3" :value="$source['verification_notes'] ?? ''" max="5000" />
    <button type="button" class="btn btn-outline-dark" data-repeat-remove>Remove source</button>
</fieldset>
