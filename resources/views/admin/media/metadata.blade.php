<x-cms.field name="alt_text" label="Alternative text" :value="$media?->alt_text ?? ''" max="255" help="Describe meaningful image content. Required before public release." />
<x-cms.field name="caption" label="Caption" type="textarea" rows="3" :value="$media?->caption ?? ''" max="3000" />
<x-cms.field name="attribution" label="Creator or photographer attribution" :value="$media?->attribution ?? ''" max="255" />
<x-cms.field name="rights_source" label="Rights or license source" :value="$media?->rights_source ?? ''" max="255" />
<label for="rights-status" class="form-label">Usage rights</label><select id="rights-status" name="rights_status" class="form-select mb-3">@foreach (['pending'=>'Pending review','cleared'=>'Cleared by responsible editor','restricted'=>'Restricted'] as $value=>$label)<option value="{{ $value }}" @selected(old('rights_status',$media?->rights_status->value ?? 'pending') === $value)>{{ $label }}</option>@endforeach</select>
