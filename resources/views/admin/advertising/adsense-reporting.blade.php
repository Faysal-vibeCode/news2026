@extends('layouts.admin')
@section('title', 'AdSense accounts and reports')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">AdSense accounts and reports</h1>
    @include('admin.advertising.nav')
    @if ($isolated)
        <p class="alert alert-light border" role="status">Isolated reporting fixture. Metrics on this page are simulated.</p>
    @endif
    <p>Connection status: {{ match ($connection?->state) {
        'connected' => 'Connected', 'select_account' => 'Account selection required',
        'reconnect_required' => 'Reauthorization required', default => 'Disconnected',
    } }}</p>
    @unless ($enabled)
        <p>Live reporting access is disabled. Previously synchronized records may still be available.</p>
    @endunless
    @if ($enabled && ! in_array($connection?->state, ['connected', 'select_account'], true))
        <form method="post" action="{{ route('admin.ads.reporting.connect') }}" class="mb-3">
            @csrf
            <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="confirm" value="1" required> Authorize a read-only AdSense reporting account</label>
            <button class="btn btn-admin-red" type="submit">Connect reporting account</button>
        </form>
    @elseif ($enabled && $connection?->state === 'select_account')
        @if ($connection->choices)
            <form method="post" action="{{ route('admin.ads.reporting.select') }}" class="mb-3">
                @csrf
                <label class="form-label" for="report-account">Verified reporting account</label>
                <select id="report-account" name="account" class="form-select mb-2" required>
                    <option value="">Choose an account</option>
                    @foreach ($connection->choices as $choice)
                        <option value="{{ $choice['name'] }}">{{ $choice['name'] }} ({{ $choice['timezone'] }})</option>
                    @endforeach
                </select>
                <button class="btn btn-admin-red" type="submit">Select account</button>
            </form>
        @else
            <p>No reporting accounts were available with this grant.</p>
        @endif
    @endif

    @if ($connection?->account)
        <p>{{ $connection->account }} · {{ $connection->reporting_timezone }}</p>
        <p>Last successful synchronization (UTC) {{ $connection->last_synced_at?->format('Y-m-d H:i') ?? 'Unavailable' }}</p>
        @if ($connection->retry_at?->isFuture())
            <p role="status">Provider retry time (UTC) {{ $connection->retry_at->format('Y-m-d H:i') }}</p>
        @endif
        @if ($enabled && $connection->state === 'connected')
            <form method="post" action="{{ route('admin.ads.reporting.sync') }}" class="row g-2 align-items-end mb-3">
                @csrf
                <label class="col-sm">Sync start date<input name="start" type="date" required class="form-control"></label>
                <label class="col-sm">Sync end date<input name="end" type="date" required class="form-control"></label>
                <div class="col-auto"><button class="btn btn-admin-red" type="submit">Synchronize report</button></div>
            </form>
        @endif
        <form method="get" action="{{ route('admin.ads.reporting.index') }}" class="row g-2 align-items-end mb-3">
            <label class="col-sm">From date<input name="start" type="date" class="form-control" value="{{ $filters['start'] ?? '' }}"></label>
            <label class="col-sm">To date<input name="end" type="date" class="form-control" value="{{ $filters['end'] ?? '' }}"></label>
            <label class="col-sm">Exact advertisement unit<input name="unit" class="form-control" maxlength="64" value="{{ $filters['unit'] ?? '' }}"></label>
            <div class="col-auto"><button class="btn btn-outline-dark" type="submit">Filter reports</button></div>
        </form>
        <div class="table-responsive" role="region" aria-label="AdSense report rows" tabindex="0">
            <table class="table">
                <caption class="visually-hidden">Provider-reported daily AdSense metrics</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Unit</th><th scope="col">Impressions</th><th scope="col">Clicks</th><th scope="col">Estimated earnings</th><th scope="col">Currency</th><th scope="col">Timezone</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr><td>{{ $row->report_date }}</td><td>{{ $row->unit }}</td><td>{{ $row->impressions ?? 'Unavailable' }}</td><td>{{ $row->clicks ?? 'Unavailable' }}</td><td>{{ $row->estimated_earnings ?? 'Unavailable' }}</td><td>{{ $row->currency }}</td><td>{{ $row->reporting_timezone }}</td></tr>
                    @empty
                        <tr><td colspan="7">No report rows match this selection.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $rows->links() }}
        <h2 class="h5">Recent synchronization</h2>
        <ul>
            @forelse ($runs as $run)
                <li>{{ $run->start_date }} – {{ $run->end_date }} · {{ ucfirst($run->status) }} @if ($run->row_count !== null) · {{ $run->row_count }} rows @endif</li>
            @empty
                <li>No synchronization history.</li>
            @endforelse
        </ul>
    @endif
    @if ($connection && in_array($connection->state, ['connected', 'select_account', 'reconnect_required'], true))
        <form method="post" action="{{ route('admin.ads.reporting.disconnect') }}" class="border-top mt-3 pt-3">
            @csrf
            <label class="form-check"><input class="form-check-input" type="checkbox" name="confirm" value="1" required> Confirm removal of locally stored reporting credentials</label>
            @if ($enabled && $connection->state !== 'reconnect_required')
                <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="revoke" value="1"> Also revoke the AdSense reporting grant with Google</label>
            @endif
            <button class="btn btn-outline-danger" type="submit">Disconnect reporting</button>
        </form>
    @endif
</section>
@endsection
