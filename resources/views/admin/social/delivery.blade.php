@extends('layouts.admin')
@section('title', 'Social delivery detail')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Social delivery #{{ $delivery->id }}</h1>
    @include('admin.social.nav')
    <dl class="text-break">
        <dt>Article</dt><dd>#{{ $delivery->publicationEvent->article_id }} · {{ $delivery->payload_json['headline'] ?? 'No payload' }}</dd>
        <dt>Publication event and revision</dt><dd>#{{ $delivery->publication_event_id }} · #{{ $delivery->publicationEvent->revision_id }}</dd>
        <dt>Destination and language</dt><dd>{{ $delivery->socialAccount->account_name }} · {{ $delivery->payload_json['locale'] ?? 'None' }}</dd>
        <dt>Status</dt><dd>{{ str_replace('_', ' ', $delivery->status->value) }}{{ $delivery->is_simulated ? ' · fixture' : '' }}</dd>
        <dt>Queued / delivery confirmed</dt><dd>{{ $delivery->created_at->toIso8601String() }} / {{ $delivery->delivered_at?->toIso8601String() ?? 'Unconfirmed' }}</dd>
        <dt>Latest result</dt><dd>{{ $delivery->last_error_redacted ?? 'None' }}</dd>
        <dt>Retry eligible at</dt><dd>{{ $delivery->next_retry_at?->toIso8601String() ?? 'Not scheduled' }}</dd>
        @if ($delivery->provider_media_json)
            <dt>Provider media</dt><dd>{{ $delivery->provider_media_json['ready'] ? 'Ready' : 'Processing' }} · #{{ $delivery->provider_media_json['id'] }}</dd>
        @endif
        @if ($delivery->remote_post_id)<dt>Provider post ID</dt><dd>{{ $delivery->remote_post_id }}</dd>@endif
        @if ($delivery->remote_post_url && preg_match('~^https://(?:x\.com/i/status/[0-9]+|t\.me/[A-Za-z0-9_]+/[0-9]+)$~D', $delivery->remote_post_url))
            <dt>Publication link</dt><dd><a rel="noopener noreferrer" target="_blank" href="{{ $delivery->remote_post_url }}">Open provider post</a></dd>
        @endif
    </dl>
    @if ($delivery->payload_json)
        <details class="border rounded p-3 mb-3 text-break">
            <summary>Delivery payload preview</summary>
            <p class="mt-2">{{ $delivery->payload_json['text'] ?: $delivery->payload_json['headline'] }}</p>
            @if ($delivery->payload_json['image_credit'] ?? null)<p>{{ $delivery->payload_json['image_credit'] }}</p>@endif
            <p class="mb-0">{{ $delivery->payload_json['url'] }}</p>
        </details>
    @endif
    <h2 class="h5">Attempts</h2>
    <ul>@forelse ($delivery->attempts as $attempt)
        <li>#{{ $attempt->attempt_no }} · {{ $attempt->created_at->toIso8601String() }} · {{ str_replace('_', ' ', $attempt->result_category->value) }}{{ $attempt->http_status ? ' (HTTP '.$attempt->http_status.')' : '' }}</li>
    @empty
        <li>No recorded attempts.</li>
    @endforelse</ul>
    @if (in_array($delivery->status->value, ['pending', 'queued', 'retry_wait'], true))
        <form method="POST" action="{{ route('admin.social.delivery.action', [$delivery, 'cancel']) }}" class="mb-3">
            @csrf
            <label class="form-check mb-1"><input name="confirm" type="checkbox" value="yes" class="form-check-input" required> Confirm cancellation</label>
            <button class="btn btn-outline-dark" type="submit">Cancel pending delivery</button>
        </form>
    @endif
    @can('articles.publish')
        @if ($delivery->status->value === 'retry_wait')
            <form method="POST" action="{{ route('admin.social.delivery.action', [$delivery, 'retry']) }}" class="mb-3">
                @csrf
                <label class="form-check mb-1"><input name="confirm" type="checkbox" value="yes" class="form-check-input" required> Confirm retry of the rate-limited attempt</label>
                <button class="btn btn-outline-dark" type="submit" @disabled(! $delivery->next_retry_at?->lte(now()))>Queue eligible retry</button>
            </form>
        @endif
    @endcan
    @if ($delivery->status->value === 'unknown')
        <form method="POST" action="{{ route('admin.social.delivery.action', [$delivery, 'reconcile']) }}">
            @csrf
            @if ($delivery->socialAccount->platform === 'x' && ! isset($delivery->payload_json['image_url']))
                <label for="social-reference" class="form-label">Known X post ID (optional)</label>
                <input name="reference" id="social-reference" class="form-control mb-2" maxlength="22" inputmode="numeric">
            @endif
            <label for="social-notes" class="form-label">Investigation findings</label>
            <textarea name="notes" id="social-notes" class="form-control mb-2" maxlength="500" required></textarea>
            <label class="form-check mb-1"><input name="confirm" type="checkbox" value="yes" class="form-check-input" required> Record evidence without sending another post</label>
            <button class="btn btn-outline-dark" type="submit">Reconcile unknown outcome</button>
        </form>
    @endif
</section>
@endsection
