@extends('layouts.admin')

@section('title', 'Post Schedule')
@section('workspaceTitle', 'Research Room')

@section('content')
@include('admin.research.nav')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Post Schedule</h1>
    <p class="text-secondary">Tomorrow is {{ $tomorrow->format('l, j F Y') }} in {{ $timezone }}.</p>
    <h2 class="h5 mt-4">Scheduled posts</h2>
    <ul class="list-unstyled mb-3">
        @forelse ($scheduled as $article)
        @php
            $copy = $article->currentRevision->snapshot_json;
            $translations = $copy['translations'] ?? [];
            $locale = isset($translations['en']) ? 'en' : array_key_first($translations);
            $headline = $translations[$locale]['headline'] ?? '';
            $scheduledAt = \Illuminate\Support\Carbon::parse($copy['scheduled_at'])->setTimezone($timezone);
        @endphp
        <li class="admin-list-row d-flex flex-wrap justify-content-between gap-2">
            <a href="{{ route('admin.articles.edit', ['article' => $article, 'locale' => $locale]) }}">{{ $headline ?: 'Post #'.$article->id }}</a>
            <span><time datetime="{{ $scheduledAt->toAtomString() }}">{{ $scheduledAt->format('j M Y, H:i') }}</time>@if ($scheduledAt->lte(now())) <span class="fw-semibold">· Due</span>@endif</span>
        </li>
        @empty
        <li>No posts are scheduled.</li>
        @endforelse
    </ul>
    {{ $scheduled->withQueryString()->links() }}
    @can('articles.publish')
    <h2 class="h5 mt-4">Schedule an approved post</h2>
    @forelse ($approved as $article)
        @php($translations = $article->currentRevision->snapshot_json['translations'] ?? [])
        @php($translation = $translations['en'] ?? reset($translations))
        <form class="admin-list-row" method="POST" action="{{ route('admin.research.schedule.store', $article) }}" data-single-submit>
            @csrf
            <input type="hidden" name="revision_id" value="{{ $article->current_revision_id }}">
            <input type="hidden" name="schedule_timezone" value="{{ $timezone }}">
            <label class="form-label" for="post-schedule-{{ $article->id }}">{{ ($translation['headline'] ?? '') ?: 'Post #'.$article->id }}</label>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <input id="post-schedule-{{ $article->id }}" class="form-control w-auto" type="datetime-local" name="scheduled_at" value="{{ $tomorrow->format('Y-m-d\TH:i') }}" required>
                <label class="form-check mb-0"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required> Confirm</label>
                <button class="btn btn-admin-red" type="submit">Schedule Post</button>
            </div>
        </form>
    @empty
    <p class="mb-0">No approved posts are ready to schedule.</p>
    @endforelse
    {{ $approved->withQueryString()->links() }}
    @endcan
</section>
@endsection
