@extends('layouts.admin')
@section('title', 'Social delivery history')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Social delivery history</h1>
    @include('admin.social.nav')
    <form class="row g-2 align-items-end mb-3" method="GET" action="{{ route('admin.social.deliveries') }}">
        <div class="col-12 col-lg"><label class="form-label" for="social-status">Status</label><select class="form-select" id="social-status" name="status"><option value="">All</option>
            @foreach ($states as $state)<option value="{{ $state->value }}" @selected(($filters['status'] ?? '') === $state->value)>{{ str_replace('_', ' ', $state->value) }}</option>@endforeach
        </select></div>
        <div class="col-12 col-lg"><label class="form-label" for="social-platform">Platform</label><select class="form-select" id="social-platform" name="platform"><option value="">All</option>
            @foreach ($platforms as $key => $name)<option value="{{ $key }}" @selected(($filters['platform'] ?? '') === $key)>{{ $name }}</option>@endforeach
        </select></div>
        <div class="col-12 col-lg"><label class="form-label" for="social-article">Article ID</label><input id="social-article" class="form-control" name="article" type="number" min="1" value="{{ $filters['article'] ?? '' }}"></div>
        <div class="col-12 col-lg"><label class="form-label" for="social-date">Recorded date</label><input id="social-date" class="form-control" name="date" type="date" value="{{ $filters['date'] ?? '' }}"></div>
        <div class="col-auto"><button type="submit" class="btn btn-outline-dark">Filter deliveries</button></div>
    </form>
    @forelse ($deliveries as $delivery)
        <article class="border rounded p-3 mb-2">
            <h2 class="h6 text-break"><a href="{{ route('admin.social.delivery', $delivery) }}">{{ $delivery->payload_json['headline'] ?? 'Article #'.$delivery->publicationEvent->article_id }}</a></h2>
            <p class="mb-0 text-break">{{ $delivery->socialAccount->account_name }} · {{ str_replace('_', ' ', $delivery->status->value) }} · {{ $delivery->attempt_count }} attempts{{ $delivery->is_simulated ? ' · fixture' : '' }}</p>
        </article>
    @empty
        <p>No matching deliveries.</p>
    @endforelse
    {{ $deliveries->links() }}
</section>
@endsection
