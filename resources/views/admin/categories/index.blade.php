@extends('admin.layouts.app')

@section('title', 'Category Management')
@section('page_title', 'Category Management')
@section('page_subtitle', 'Organize grocery catalog categories, slugs, and visibility')

@section('content')
    <!-- Page Header & Quick Stats -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Grocery Categories</h4>
            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                <span>Total: <strong class="text-dark">{{ $stats['total'] }}</strong></span>
                <span>&middot;</span>
                <span class="text-success">Active: <strong>{{ $stats['active'] }}</strong></span>
                <span>&middot;</span>
                <span>Inactive: <strong class="text-dark">{{ $stats['inactive'] }}</strong></span>
            </div>
        </div>

        <a href="{{ route('admin.categories.create') }}" class="btn btn-emerald fw-semibold">
            <i class="bi bi-plus-lg me-1"></i> Add Category
        </a>
    </div>

    <!-- Search & Filter Bar -->
    <div class="card card-clean p-3 mb-4">
        <form method="GET" action="{{ route('admin.categories.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-6 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        class="form-control border-start-0"
                        placeholder="Search by category name, slug, or description..."
                    >
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <select name="status" class="form-select" aria-label="Filter by status">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-auto d-flex gap-2">
                <button type="submit" class="btn btn-emerald px-3">
                    Filter
                </button>
                @if ($search !== '' || ($status !== '' && $status !== 'all'))
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-light border">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Categories Table -->
    <div class="card card-clean overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover table-clean mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width: 84px;">Image</th>
                        <th>Category Name</th>
                        <th>Slug</th>
                        <th>Products</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="ps-4">
                                @if ($category->image_url)
                                    <img
                                        src="{{ $category->image_url }}"
                                        alt="{{ $category->name }}"
                                        class="rounded border object-fit-cover"
                                        style="width: 48px; height: 48px;"
                                    >
                                @else
                                    <div class="rounded bg-success-subtle text-success d-flex align-items-center justify-content-center border border-success-subtle"
                                         style="width: 48px; height: 48px;">
                                        <i class="bi bi-image fs-5"></i>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $category->name }}</div>
                                @if ($category->description)
                                    <div class="text-muted small text-truncate" style="max-width: 320px;">
                                        {{ $category->description }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <code class="bg-light text-dark px-2 py-1 rounded border small">{{ $category->slug }}</code>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $category->products_count }} {{ Str::plural('item', $category->products_count) }}
                                </span>
                            </td>
                            <td>
                                @if ($category->status === 'active')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-check-circle me-1"></i>Active
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                        <i class="bi bi-pause-circle me-1"></i>Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="text-muted small">
                                {{ optional($category->created_at)->format('d M Y') }}
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-2">
                                    <a href="{{ route('admin.categories.edit', $category) }}"
                                       class="btn btn-sm btn-outline-success"
                                       title="Edit Category">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </a>

                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            data-confirm-form="#delete-category-{{ $category->id }}"
                                            data-confirm-message="Are you sure you want to delete the category &quot;{{ $category->name }}&quot;? This action cannot be undone.">
                                        <i class="bi bi-trash me-1"></i>Delete
                                    </button>

                                    <form id="delete-category-{{ $category->id }}"
                                          method="POST"
                                          action="{{ route('admin.categories.destroy', $category) }}"
                                          class="d-none">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-tags fs-2 d-block mb-2 text-success opacity-50"></i>
                                <div class="fw-semibold text-dark mb-1">No categories found</div>
                                <p class="small mb-3">
                                    @if ($search !== '' || ($status !== '' && $status !== 'all'))
                                        Try clearing your search or status filter.
                                    @else
                                        Create your first grocery category to start organizing products.
                                    @endif
                                </p>
                                <a href="{{ route('admin.categories.create') }}" class="btn btn-emerald btn-sm">
                                    <i class="bi bi-plus-lg me-1"></i> Add Category
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="px-4 py-3 border-top bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing {{ $categories->firstItem() }} to {{ $categories->lastItem() }} of {{ $categories->total() }} categories
                </div>
                <div>
                    {{ $categories->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection
