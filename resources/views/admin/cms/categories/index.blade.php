@extends('layouts.admin')
@section('title', 'Categories — '.config('app.name'))
@section('content')
<section class="admin-card p-3 p-lg-4">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <h1 class="h4">Categories</h1>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-dark" href="{{ route('categories.index') }}">View catalog</a>
            @can('settings.manage')
            <form method="POST" action="{{ route('admin.categories.reference-catalog') }}">
                @csrf
                <button type="submit" class="btn btn-outline-dark">Add reference categories and menu</button>
            </form>
            @endcan
            <a class="btn btn-admin-red" href="{{ route('admin.categories.create') }}">Add Category</a>
        </div>
    </div>
    <form method="GET" class="row g-2 mb-3"><div class="col-12 col-lg-6"><x-cms.field name="q" label="Search category" :value="$filters['q'] ?? ''" max="120" /></div><div class="col-12 col-lg-6"><label for="category-status" class="form-label">Visibility</label><select id="category-status" class="form-select" name="status">@foreach (['' => 'Any', 'active' => 'Active', 'hidden' => 'Hidden'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div><div class="col-12"><button type="submit" class="btn btn-outline-dark">Filter</button></div></form>
    <div class="admin-table-wrap" role="region" aria-label="Categories" tabindex="0"><table class="table align-middle"><thead><tr><th scope="col">Name</th><th scope="col">Slug</th><th scope="col">Visibility / Order</th><th scope="col">Articles</th><th scope="col">Actions</th></tr></thead><tbody>
    @forelse ($categories as $row)<tr><td>{{ $row->default_name }}</td><td>{{ $row->slug }}</td><td>{{ $row->is_active ? 'Active' : 'Hidden' }} / {{ $row->sort_order }}</td><td>{{ $row->articles_count }}</td><td><a class="btn btn-sm btn-outline-dark" href="{{ route('admin.categories.edit', $row) }}">Edit</a></td></tr>@empty<tr><td colspan="5">No categories match these filters.</td></tr>@endforelse
    </tbody></table></div>{{ $categories->links('pagination::bootstrap-5') }}
</section>
@endsection
