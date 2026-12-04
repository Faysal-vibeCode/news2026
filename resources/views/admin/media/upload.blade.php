@extends('layouts.admin')
@section('title','Upload Image — '.config('app.name'))
@section('content')
<section class="admin-card p-3 p-lg-4"><h1 class="h4">Upload Image</h1><p class="small">JPEG, PNG, WebP and supported AVIF. Maximum {{ config('media.max_upload_kb') }} KB and {{ number_format(config('media.max_pixels')) }} decoded pixels. Images are processed without cropping or upscaling and stored privately.</p>
    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.media.store') }}" data-single-submit>@csrf<input type="hidden" name="upload_token" value="{{ old('upload_token',$token) }}">
    <x-cms.field type="file" name="file" label="Image file" accept="image/jpeg,image/png,image/webp,image/avif" :required="true" />
    @include('admin.media.metadata',['media'=>null])
    <div class="d-flex flex-wrap gap-2"><button class="btn btn-admin-red" type="submit">Upload Privately</button><a class="btn btn-outline-dark" href="{{ route('admin.media.index') }}">Cancel</a></div></form>
</section>
@endsection
