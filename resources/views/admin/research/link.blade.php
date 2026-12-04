<div class="border rounded p-3 mb-3" data-repeat-row>
<label for="evidence-{{ $index }}" class="form-label">Evidence record</label><select id="evidence-{{ $index }}" class="form-select mb-2" name="links[{{ $index }}][evidence_id]">@foreach($research->evidence as $evidence)<option value="{{ $evidence->id }}">#{{ $evidence->id }} {{ $evidence->title }}</option>@endforeach</select>
<label for="stance-{{ $index }}" class="form-label">Relationship</label><select id="stance-{{ $index }}" class="form-select mb-2" name="links[{{ $index }}][stance]">@foreach(['supports','contradicts','context'] as $stance)<option value="{{ $stance }}">{{ ucfirst($stance) }}</option>@endforeach</select>
<label for="quote-{{ $index }}" class="form-label">Exact evidence quotation (maximum 1,000 characters)</label><textarea id="quote-{{ $index }}" name="links[{{ $index }}][quote]" class="form-control mb-2" maxlength="1000" required></textarea>
<button class="btn btn-outline-dark" type="button" data-repeat-remove>Remove Evidence Link</button>
</div>
