@extends('layouts.admin')

@section('title', 'Legal Pages — '.config('app.name'))

@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4 fw-bold mb-3">Legal Pages</h1>
    <ul class="list-unstyled mb-0">
        @foreach ($labels as $key => $label)
        @php($page = $pages->get($key))
        <li class="admin-list-row d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div>
                <h2 class="h6 mb-1">{{ $label }}</h2>
                <span class="small text-secondary">{{ $page ? ucfirst($page->status->value) : 'Unavailable' }}</span>
            </div>
            @if ($page)
            <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.pages.edit', $page) }}" aria-label="Edit {{ $label }}">Edit</a>
            @endif
        </li>
        @endforeach
    </ul>
</section>
@endsection
