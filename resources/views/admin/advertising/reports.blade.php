@extends('layouts.admin')
@section('title', 'Advertising reports and history')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Advertising reports and history</h1>
    @include('admin.advertising.nav')
    <h2 class="h5">AdSense reporting</h2>
    <p>{{ $reportingConnected ? 'A reporting account is connected. Open its reports for available results.' : 'Provider reporting is disconnected. Impressions, clicks and earnings are unavailable.' }}</p>
    <p><a class="btn btn-outline-dark btn-sm" href="{{ route('admin.ads.reporting.index') }}">AdSense accounts and reports</a></p>
    <h2 class="h5">Configuration history</h2>
    <div class="table-responsive" role="region" aria-label="Reporting availability" tabindex="0">
        <table class="table">
            <caption class="visually-hidden">Advertising administration events</caption>
            <thead><tr><th scope="col">Time (UTC)</th><th scope="col">Action</th><th scope="col">Record</th><th scope="col">Actor ID</th></tr></thead>
            <tbody>
                @forelse ($entries as $entry)
                    <tr><td>{{ $entry->created_at->format('Y-m-d H:i') }}</td><td>{{ str_replace('_', ' ', substr($entry->action, 4)) }}</td><td>{{ $entry->entity_type }} {{ $entry->entity_id }}</td><td>{{ $entry->actor_id ?? 'System' }}</td></tr>
                @empty
                    <tr><td colspan="4">No advertising administration events recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $entries->links() }}
</section>
@endsection
