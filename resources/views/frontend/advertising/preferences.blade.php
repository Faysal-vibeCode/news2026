@extends('layouts.frontend')
@php
    $bn = app()->getLocale() === 'bn';
    $title = $bn ? 'বিজ্ঞাপন পছন্দ' : 'Advertising preferences';
    $meta = ['title' => $title, 'og_title' => $title, 'og_description' => null, 'robots' => 'noindex, nofollow'];
@endphp
@section('title', $title)
@section('main')
<section class="page-section">
    <h1>{{ $title }}</h1>
    <p>{{ $bn ? 'আপনি চাইলে এই ব্রাউজারে স্পনসর ব্যানার দেখতে পারেন। আপনার পছন্দ ১৮০ দিনের জন্য একটি প্রথম-পক্ষের কুকিতে থাকে।' : 'You can choose to see sponsorship banners in this browser. A first-party cookie keeps your preference for 180 days.' }}</p>
    @if (session('advertising_preference_saved'))
        <p role="status">{{ $bn ? 'আপনার পছন্দ সংরক্ষণ করা হয়েছে।' : 'Your preference was saved.' }}</p>
    @endif
    <form method="post" action="{{ route('ads.preferences.save') }}">
        @csrf
        <fieldset class="mb-3">
            <legend class="h6">{{ $bn ? 'স্পনসর ব্যানার' : 'Sponsorship banners' }}</legend>
            <label class="form-check"><input class="form-check-input" type="radio" name="choice" value="allow" required @checked($choice === 'allow')> {{ $bn ? 'অনুমতি দিন' : 'Allow' }}</label>
            <label class="form-check"><input class="form-check-input" type="radio" name="choice" value="deny" required @checked($choice === 'deny')> {{ $bn ? 'অনুমতি দেবেন না' : 'Decline' }}</label>
        </fieldset>
        <button class="btn btn-dark" type="submit">{{ $bn ? 'পছন্দ সংরক্ষণ করুন' : 'Save preference' }}</button>
        <a class="btn btn-outline-dark" href="{{ route('pages.privacy-policy') }}">{{ $bn ? 'গোপনীয়তা নীতি' : 'Privacy policy' }}</a>
        <a class="btn btn-link" href="{{ route('home') }}">{{ $bn ? 'প্রচ্ছদ' : 'Homepage' }}</a>
    </form>
</section>
@endsection
