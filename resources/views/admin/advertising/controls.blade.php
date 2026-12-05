@extends('layouts.admin')
@section('title', 'Advertising controls')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Advertising controls</h1>
    @include('admin.advertising.nav')
    <dl class="row mb-3">
        <dt class="col-sm-5">Direct delivery runtime</dt><dd class="col-sm-7">{{ $fixtureMode ? 'Isolated fixtures only' : ($directServing ? 'Host gate enabled' : 'Host gate disabled') }}</dd>
        <dt class="col-sm-5">Primary network proposal</dt><dd class="col-sm-7">Google AdSense</dd>
        <dt class="col-sm-5">AdSense serving</dt><dd class="col-sm-7">{{ $fixtureMode ? 'Isolated fixtures only' : 'Disabled' }}</dd>
        <dt class="col-sm-5">AdSense account and site</dt><dd class="col-sm-7">{{ $controls['publisher'] ? 'Publisher configured. Google review and approval pending.' : 'Publisher pending configuration.' }}</dd>
        <dt class="col-sm-5">Proposed consent platform</dt><dd class="col-sm-7">Google Privacy &amp; Messaging. Isolated testing only.</dd>
        <dt class="col-sm-5">Vignette format</dt><dd class="col-sm-7">Disabled in the owner proposal. Managed in AdSense.</dd>
        <dt class="col-sm-5">Seller and site verification gates</dt><dd class="col-sm-7">Seller {{ $sellerPublication ? 'permitted' : 'disabled' }}. Site verification {{ $siteVerification ? 'permitted' : 'disabled' }}.</dd>
    </dl>
    <form method="post" action="{{ route('admin.ads.controls.save') }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ $controls['version'] }}">
        <fieldset class="mb-3">
            <legend class="h6">Delivery and editorial controls</legend>
            @foreach (['master' => 'Enable advertising', 'direct' => 'Enable direct sponsorship', 'adsense' => 'Enable isolated Google display fixtures', 'catalog_approved' => 'Allow homepage and category placements on eligible editorial listings'] as $key => $label)
                <input type="hidden" name="{{ $key }}" value="0">
                <label class="form-check"><input class="form-check-input" type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $controls[$key]))> {{ $label }}</label>
            @endforeach
        </fieldset>
        <fieldset class="mb-3">
            <legend class="h6">Banner placements</legend>
            @foreach ($placements as $placement)
                <input type="hidden" name="placements[{{ $placement->placement_key }}]" value="0">
                <label class="form-check"><input class="form-check-input" type="checkbox" name="placements[{{ $placement->placement_key }}]" value="1" @checked(old('placements.'.$placement->placement_key, $placement->is_active))> {{ \App\Services\Advertising\AdRegistry::PLACEMENTS[$placement->placement_key] }}</label>
            @endforeach
        </fieldset>
        <fieldset class="mb-3">
            <legend class="h6">Google publisher and seller record</legend>
            <label class="form-label d-block">Publisher ID<input class="form-control mt-1" name="publisher" maxlength="23" value="{{ old('publisher', $controls['publisher']) }}" placeholder="ca-pub- followed by 16 digits"></label>
            @foreach (['seller_authorized' => 'Authorize this publisher’s Google DIRECT record in ads.txt', 'verification_authorized' => 'Authorize this publisher’s site verification meta tag'] as $key => $label)
                <input type="hidden" name="{{ $key }}" value="0">
                <label class="form-check"><input class="form-check-input" type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $controls[$key]))> {{ $label }}</label>
            @endforeach
            <label class="form-check mt-2"><input class="form-check-input" type="checkbox" name="confirm_publisher" value="1"> Confirm ownership and authorization when adding or changing authorized publisher records</label>
            <p class="form-text">Seller and verification records operate independently of the delivery switch. <a href="{{ route('ads.sellers') }}">View ads.txt</a></p>
        </fieldset>
        <button class="btn btn-admin-red" type="submit">Save controls</button>
    </form>
</section>
@endsection
