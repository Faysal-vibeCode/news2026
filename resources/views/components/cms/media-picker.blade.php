@props(['name','value'=>null])
@can('media.manage')
<div class="d-flex flex-wrap align-items-center gap-2 my-2">
    <button type="button" class="btn btn-outline-dark" data-open-media-picker="{{ $name }}">Browse Media</button>
    <a class="btn btn-outline-dark" target="_blank" rel="noopener" href="{{ route('admin.media.create') }}">Upload Image</a>
    <img data-selected-media-preview="{{ $name }}" class="admin-media-thumb" width="80" height="64" alt="Selected image preview" @if ($value) src="{{ route('admin.media.preview',$value) }}" @else hidden @endif>
</div>
@endcan
