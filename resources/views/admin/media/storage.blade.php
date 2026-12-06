@extends('layouts.admin')
@section('title','R2 Storage Status — '.config('app.name'))
@section('content')
<section class="admin-card p-3 p-lg-4"><h1 class="h4">Cloudflare R2 Storage</h1><p>Status: <strong>{{ $storageStatus['status'] }}</strong></p><dl><dt>Private bucket</dt><dd>{{ $storageStatus['private']['bucket'] ?? 'Not configured or not confirmed private' }}</dd><dt>Public bucket</dt><dd>{{ $storageStatus['public']['bucket'] ?? 'Not configured' }}</dd><dt>Public media domain</dt><dd>{{ $storageStatus['public']['domain'] ?? 'Not configured' }}</dd><dt>Last verification</dt><dd>{{ $storageStatus['last']['checked_at'] ?? 'Not run' }}</dd></dl>
    <p class="small">Credentials remain environment-managed. Private and public buckets must differ. The connection result verifies S3 object operations; custom-domain CDN behavior requires separate HTTP verification. No bucket, DNS record or paid service is created by this screen.</p>
    @if(!empty($storageStatus['last']['operations']))<ul>@foreach($storageStatus['last']['operations'] as $operation)<li>{{ $operation['disk'] }}: {{ $operation['operation'] }} — {{ $operation['status'] }}</li>@endforeach</ul>@endif
    <form method="POST" action="{{ route('admin.media.verify') }}" data-single-submit>@csrf<label class="form-check admin-check"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required><span>Verify unique synthetic test objects in the configured authorized buckets, then delete only those objects</span></label><button class="btn btn-outline-dark" type="submit">Test Connection</button></form>
    <h2 class="h5 mt-4">Local Processing Capabilities</h2><div class="admin-table-wrap" role="region" aria-label="Local media codec capabilities" tabindex="0"><table class="table"><thead><tr><th scope="col">Format</th><th scope="col">Decode function</th><th scope="col">Encode function</th></tr></thead><tbody>@foreach ($capabilities as $format=>$support)<tr><td>{{ strtoupper($format) }}</td><td>{{ $support['decode'] ? 'Available' : 'Unavailable' }}</td><td>{{ $support['encode'] ? 'Available' : 'Unavailable' }}</td></tr>@endforeach</tbody></table></div><dl>@foreach ($limits as $key=>$value)<dt>{{ $key }}</dt><dd>{{ $value }}</dd>@endforeach</dl>
    <h2 class="h5 mt-4">Storage Reconciliation</h2>
    <form method="POST" action="{{ route('admin.media.reconcile') }}" data-single-submit>
        @csrf
        <x-cms.field name="after" label="After image ID (up to 20 records)" type="number" value="0" min="0" />
        <button class="btn btn-outline-dark" type="submit">Run Report Only</button>
    </form>
    @if (session()->has('reconciliation'))
    <ul class="mt-3">@forelse(session('reconciliation') as $finding)<li>{{ $finding['media_id'] ? '#'.$finding['media_id'].' · ' : '' }}{{ $finding['status'] }}</li>@empty<li>No missing object was found in the inspected batch.</li>@endforelse</ul>
    @endif
</section>
@endsection
