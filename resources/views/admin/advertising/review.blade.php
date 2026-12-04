@extends('layouts.admin')
@section('title', 'Article advertising eligibility')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Article advertising eligibility</h1>
    @include('admin.advertising.nav')
    <form method="get" action="{{ route('admin.ads.review') }}" class="row g-2 align-items-end mb-3">
        <label class="col-sm">Published article ID<input class="form-control" type="number" min="1" required name="article_id" value="{{ $article?->id }}"></label>
        <div class="col-auto"><button type="submit" class="btn btn-dark">Load article</button></div>
    </form>
    @if ($article)
        <p>Current review: {{ $article->advertising_review_hash === $fingerprint ? 'Eligible copy approved' : 'On hold' }}.</p>
        <p>Review the sponsor policy and each published translation before allowing banners. Content or revision changes require another review.</p>
        @foreach ($article->translations as $translation)
            <details class="border rounded p-2 my-2">
                <summary>{{ $translation->locale }} · {{ $translation->headline }}</summary>
                <p class="my-2">{{ $translation->summary }}</p>
                {!! \App\Support\InputSanitizer::sanitizeBasicRichText($translation->body ?? '') !!}
            </details>
        @endforeach
        <form method="post" action="{{ route('admin.ads.review.save', $article) }}" class="d-flex flex-wrap gap-2 mt-3">
            @csrf
            <input type="hidden" name="fingerprint" value="{{ $fingerprint }}">
            <button type="submit" name="choice" value="allow" class="btn btn-admin-red">Approve this copy for banners</button>
            <button type="submit" name="choice" value="hold" class="btn btn-outline-dark">Hold advertising</button>
        </form>
    @else
        <p>Find the article ID in the CMS. Only published, verified articles can be reviewed.</p>
    @endif
</section>
@endsection
