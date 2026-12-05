@extends($picker ? 'layouts.media-picker' : 'layouts.admin')
@section('title','Media Library — '.config('app.name'))
@section('content')
<section class="admin-card p-3 p-lg-4"><div class="d-flex flex-wrap justify-content-between gap-2 mb-3"><h1 class="h4">{{ $picker ? 'Select Media' : 'Media Library' }}</h1>@if (! $picker)<a class="btn btn-admin-red" href="{{ route('admin.media.create') }}">Upload Image</a>@endif</div>
    <p class="small">Storage: <strong>{{ $storageStatus['status'] }}</strong>. Uploads begin private. Public release requires cleared rights and a separate public delivery bucket.</p>
    @if (! $picker)@can('settings.manage')<a class="btn btn-outline-dark mb-3" href="{{ route('admin.media.storage') }}">Storage Status</a>@endcan @endif
    <form method="GET" class="row g-2 align-items-end mb-4">@if ($picker)<input type="hidden" name="picker" value="{{ $picker }}">@endif
        <div class="col-12 col-lg-5"><x-cms.field name="q" label="Search filename or alternative text" :value="$filters['q'] ?? ''" max="120" /></div>
        <div class="col-6 col-lg-3"><label for="media-type" class="form-label">Format</label><select name="mime" id="media-type" class="form-select"><option value="">Any</option>@foreach (['jpeg','png','webp','avif'] as $format)<option value="image/{{ $format }}" @selected(($filters['mime'] ?? '') === 'image/'.$format)>{{ strtoupper($format) }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><label for="media-visibility" class="form-label">Visibility</label><select name="visibility" id="media-visibility" class="form-select">@foreach ([''=>'Any','private'=>'Private','public'=>'Public'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['visibility'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-12 col-lg-2"><button class="btn btn-outline-dark mb-3" type="submit">Filter</button></div>
    </form>
    <p class="small d-lg-none">Scroll the media list horizontally to view all columns and actions.</p>
    <div class="admin-table-wrap" tabindex="0" role="region" aria-label="Media list, scroll horizontally for all columns"><table class="table align-middle admin-media-table"><thead><tr><th scope="col">Image</th><th scope="col">File / Format</th><th scope="col">Dimensions / Bytes</th><th scope="col">State / Rights</th><th scope="col">Uploaded (UTC)</th><th scope="col">Actions</th></tr></thead><tbody>
    @forelse ($media as $item)<tr><td>@if ($item->processing_status === 'ready')<img class="admin-media-thumb" src="{{ route('admin.media.preview',$item) }}" alt="{{ $item->alt_text ?? '' }}" width="80" height="64" loading="lazy" decoding="async">@else<span>Unavailable</span>@endif</td><td>{{ $item->original_filename }}<br><small>#{{ $item->id }} · {{ $item->mime_type }}</small></td><td>{{ $item->width }} × {{ $item->height }}<br>{{ number_format($item->byte_size) }} bytes</td><td>{{ $item->processing_status }} · {{ $item->visibility->value }}<br><small>{{ $item->rights_status->value }}</small></td><td>{{ $item->created_at?->format('Y-m-d H:i') }}</td><td>
    @if ($picker)<button type="button" class="btn btn-admin-red" aria-label="Select {{ $item->alt_text ?: $item->original_filename }}" data-media-select="{{ $item->id }}" data-media-target="{{ $picker }}" data-media-label="#{{ $item->id }} · {{ $item->alt_text ?: $item->original_filename }}" data-media-preview="{{ route('admin.media.preview',$item) }}">Select</button>
    @else<a class="btn btn-sm btn-outline-dark" href="{{ route('admin.media.edit',$item) }}">Details / Edit</a>@endif
    </td></tr>@empty<tr><td colspan="6">No media matches these filters.</td></tr>@endforelse
    </tbody></table></div>{{ $media->links('pagination::bootstrap-5') }}
    @if (! $picker)<form method="POST" action="{{ route('admin.media.reconcile') }}" class="mt-3" data-single-submit>@csrf<x-cms.field name="after" label="Reconciliation: after media ID (up to 20 records)" type="number" value="0" min="0" /><button class="btn btn-outline-dark" type="submit">Run Report Only</button></form>
    @if (session()->has('reconciliation'))<ul class="mt-3">@forelse(session('reconciliation') as $finding)<li>Media #{{ $finding['media_id'] }}: {{ $finding['status'] }}</li>@empty<li>No missing object was found in the inspected batch.</li>@endforelse</ul>@endif @endif
</section>
@endsection
