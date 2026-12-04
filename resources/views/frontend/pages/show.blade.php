@extends('layouts.frontend')

@section('title', $meta['title'] ?? config('app.name'))

@section('main')
@php
$plain = trim(strip_tags((string) ($bodyHtml ?? '')));
@endphp
<article class="page-copy @if (! empty($isContact)) page-contact @endif">
    <h1>{{ $pageTitle }}</h1>
    @if (! empty($pageImage))<figure class="article-hero-image"><x-media.image :set="$pageImage" :alt="$pageImage['alt']" :priority="true" /></figure>@endif
    @if ($plain !== '')
    <div class="page-body">{!! $bodyHtml !!}</div>
    @else
    <p>Published text for this page is not available yet.</p>
    @endif
    @if (! empty($faqItems))
    <dl class="faq-list">
        @foreach ($faqItems as $item)
        <dt>{{ $item['question'] }}</dt>
        <dd>{{ $item['answer'] }}</dd>
        @endforeach
    </dl>
    @endif
</article>
@endsection
