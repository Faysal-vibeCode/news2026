<fieldset class="border rounded p-3 mb-3" data-repeat-row><legend class="float-none w-auto px-2 fs-6">Supplied Source</legend>
<x-cms.field :name="'sources['.$index.'][url]'" label="Source HTTPS URL" type="url" :value="$source['url'] ?? ''" max="1000" :required="true" />
<x-cms.field :name="'sources['.$index.'][publisher_name]'" label="Source organization" :value="$source['publisher_name'] ?? ''" max="255" :required="true" />
<x-cms.field :name="'sources['.$index.'][retrieved_at]'" label="Source reviewed time (UTC)" type="datetime-local" :value="$source['retrieved_at'] ?? ''" :required="true" />
<x-cms.field :name="'sources['.$index.'][evidence_excerpt]'" label="Supplied evidence excerpt" type="textarea" rows="4" :value="$source['evidence_excerpt'] ?? ''" max="3000" :required="true" />
<button class="btn btn-outline-dark" type="button" data-repeat-remove>Remove Source</button></fieldset>
