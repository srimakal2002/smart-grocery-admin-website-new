@extends('admin.layouts.app')

@section('title', 'Add Category')
@section('page_title', 'Add Category')
@section('page_subtitle', 'Create a new grocery product category')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Create New Category</h4>
            <p class="text-muted small mb-0">Add a grocery category with a unique slug and optional banner image.</p>
        </div>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Categories
        </a>
    </div>

    <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.categories._form')
    </form>
@endsection
