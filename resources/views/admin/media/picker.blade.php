@extends('layouts.media-picker')
@section('title', 'Select Image — '.config('app.name'))
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4 mb-3">Select Image</h1>
    <form method="GET" class="row g-2 align-items-end mb-4">
        <input type="hidden" name="picker" value="{{ $picker }}">
        <div class="col-12 col-lg-5"><x-cms.field name="q" label="Search filename or alternative text" :value="$filters['q'] ?? ''" max="120" /></div>
        <div class="col-6 col-lg-3"><label for="media-type" class="form-label">Format</label><select name="mime" id="media-type" class="form-select"><option value="">Any</option>@foreach (['jpeg','png','webp','avif'] as $format)<option value="image/{{ $format }}" @selected(($filters['mime'] ?? '') === 'image/'.$format)>{{ strtoupper($format) }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><label for="media-visibility" class="form-label">Visibility</label><select name="visibility" id="media-visibility" class="form-select">@foreach ([''=>'Any','private'=>'Private','public'=>'Public'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['visibility'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-12 col-lg-2"><button class="btn btn-outline-dark mb-3" type="submit">Filter</button></div>
    </form>
    <p class="small d-lg-none">Scroll the image results horizontally to view all columns and actions.</p>
    <div class="admin-table-wrap" tabindex="0" role="region" aria-label="Image results, scroll horizontally for all columns">
        <table class="table align-middle admin-media-table">
            <thead><tr><th scope="col">Image</th><th scope="col">File / Format</th><th scope="col">Dimensions / Bytes</th><th scope="col">Visibility / Rights</th><th scope="col">Uploaded (UTC)</th><th scope="col">Actions</th></tr></thead>
            <tbody>
            @forelse ($media as $item)
                <tr>
                    <td><img class="admin-media-thumb" src="{{ route('admin.media.preview', $item) }}" alt="" width="80" height="64" loading="lazy" decoding="async"></td>
                    <td>{{ $item->original_filename }}<br><small>#{{ $item->id }} · {{ $item->mime_type }}</small></td>
                    <td>{{ $item->width }} × {{ $item->height }}<br>{{ number_format($item->byte_size) }} bytes</td>
                    <td>{{ $item->visibility->value }}<br><small>{{ $item->rights_status->value }}</small></td>
                    <td>{{ $item->created_at?->format('Y-m-d H:i') }}</td>
                    <td><button type="button" class="btn btn-admin-red" aria-label="Select {{ $item->alt_text ?: $item->original_filename }}" data-media-select="{{ $item->id }}" data-media-target="{{ $picker }}" data-media-label="#{{ $item->id }} · {{ $item->alt_text ?: $item->original_filename }}" data-media-preview="{{ route('admin.media.preview', $item) }}">Select</button></td>
                </tr>
            @empty
                <tr><td colspan="6">No images match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $media->links('pagination::bootstrap-5') }}
</section>
@endsection
