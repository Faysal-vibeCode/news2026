@extends('layouts.admin')

@section('title', 'SEO & AI')
@section('workspaceTitle', 'SEO & AI')

@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4 mb-3">SEO &amp; AI</h1>
    <nav class="nav nav-pills gap-2 mb-4" aria-label="Optimization mode">
        @foreach (\App\Support\WorkspaceSeo::MODES as $key => $label)
        <a class="btn {{ $key === $mode ? 'btn-admin-red' : 'btn-outline-dark' }}" href="{{ route('admin.settings.seo', ['mode' => $key]) }}" @if ($key === $mode) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <form method="POST" action="{{ route('admin.settings.seo.profile') }}" data-single-submit>
        @csrf @method('PUT')
        <input type="hidden" name="mode" value="{{ $mode }}">
        <x-cms.field name="url" label="Page URL" :value="$profile['url'] ?? ''" max="500" :required="true" />
        <x-cms.field name="description" label="Description" type="textarea" rows="3" :value="$profile['description'] ?? ''" max="200" :required="true" />
        <label for="workspace-seo-banner" class="form-label">Banner image</label>
        <select id="workspace-seo-banner" name="og_image_media_id" class="form-select mb-2">
            <option value="">None</option>
            @foreach ($images as $image)
            <option value="{{ $image['id'] }}" @selected((string) old('og_image_media_id', $profile['banner_media_id'] ?? '') === (string) $image['id'])>{{ $image['label'] }}</option>
            @endforeach
        </select>
        <x-cms.media-picker name="og_image_media_id" :value="$profile['banner_media_id'] ?? null" />
        <x-cms.field name="code" label="Paste structured data code" type="textarea" rows="4" :value="empty($profile['schema']) ? '' : json_encode(['@context' => 'https://schema.org', '@type' => 'WebPage'] + $profile['schema'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)" max="2000" help="WebPage JSON-LD with @context, @type and name." />
        <button class="btn btn-admin-red" type="submit">Save SEO</button>
        @if ($record)<a class="btn btn-outline-dark" href="{{ route('admin.settings.seo', ['mode' => $mode]) }}">New URL</a>@endif
    </form>

    @if ($saved->isNotEmpty())
    <h2 class="h6 mt-4">Saved URLs</h2>
    <ul class="list-unstyled mb-0">
        @foreach ($saved as $item)
            @php($savedProfile = json_decode($item->value ?? '', true))
            @if (isset($savedProfile['url']))
                <li class="admin-list-row"><a class="text-break" href="{{ route('admin.settings.seo', ['mode' => $mode, 'profile' => $item->id]) }}">{{ $savedProfile['url'] }}</a></li>
            @endif
        @endforeach
    </ul>
    {{ $saved->links() }}
    @endif
</section>
@endsection
