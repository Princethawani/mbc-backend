@extends('layouts.app')

@section('title', config('app.name').": Categories")

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/css/pages/card-analytics.css" />
    <style>
        .category-card { border-radius: 15px; overflow: hidden; transition: transform .15s ease, box-shadow .15s ease; }
        .category-card:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1.25rem rgba(0,0,0,.08) !important; }
        .category-thumb { aspect-ratio: 16 / 9; object-fit: cover; width: 100%; background: #f2f2f4; }
        .category-thumb-placeholder { aspect-ratio: 16 / 9; background: linear-gradient(135deg, #941e25, #5c1217); }
    </style>
@endsection

@section('content')
    <div class="content-wrapper">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <h4 class="fw-bold mb-1">Categories</h4>
                <p class="text-muted mb-0">Group on-demand programs into categories, subcategories and seasons.</p>
            </div>
            <a href="{{ route('upload-category') }}" class="btn btn-primary"><i class="bx bx-plus me-1"></i>Add category</a>
        </div>

        @include('partials.flash-alerts')

        <div class="row g-4 mb-4">
            <div class="col-sm-6">
                @include('partials.stat-card', ['label' => 'Categories', 'icon' => 'bx-category', 'value' => number_format($stats['categories'])])
            </div>
            <div class="col-sm-6">
                @include('partials.stat-card', ['label' => 'Subcategories', 'icon' => 'bx-folder', 'value' => number_format($stats['subcategories'])])
            </div>
        </div>

        @include('partials.index-search', [
            'action' => route('categories'), 'search' => $search, 'placeholder' => 'Search categories…',
            'paginator' => $categories, 'noun' => 'category',
        ])

        <div class="row g-4">
            @forelse($categories as $category)
                <div class="col-sm-6 col-lg-4 col-xxl-3">
                    <div class="card category-card border-0 shadow-sm h-100">
                        <a href="{{ route('show-category', ['id' => $category->id]) }}" aria-label="Open {{ $category->name }}">
                            @if($category->thumbnailUrl)
                                <img src="{{ $category->thumbnailUrl }}" class="category-thumb" alt="" loading="lazy">
                            @else
                                <div class="category-thumb-placeholder d-flex align-items-center justify-content-center">
                                    <i class="bx bx-category text-white" style="font-size: 3rem; opacity: .6;"></i>
                                </div>
                            @endif
                        </a>
                        <div class="card-body">
                            <h5 class="card-title text-truncate mb-2">
                                <a href="{{ route('show-category', ['id' => $category->id]) }}" class="text-body">{{ $category->name }}</a>
                            </h5>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge bg-label-primary">
                                    <i class="bx bx-video me-1"></i>{{ number_format($category->programs_count) }} {{ \Illuminate\Support\Str::plural('program', $category->programs_count) }}
                                </span>
                                <span class="badge bg-label-secondary">
                                    <i class="bx bx-folder me-1"></i>{{ number_format($category->subcategories_count) }} {{ \Illuminate\Support\Str::plural('subcategory', $category->subcategories_count) }}
                                </span>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent border-top d-flex justify-content-between align-items-center">
                            <a href="{{ route('show-category', ['id' => $category->id]) }}" class="btn btn-sm btn-outline-primary">Manage</a>
                            <div class="d-flex gap-1">
                                <a href="{{ route('edit-category', ['id' => $category->id]) }}" class="btn btn-sm btn-icon btn-outline-secondary" title="Edit" aria-label="Edit"><i class="bx bx-edit"></i></a>
                                <button type="button" class="btn btn-sm btn-icon btn-outline-danger js-delete" title="Delete" aria-label="Delete"
                                        data-url="{{ route('categories.destroy', $category->id) }}" data-method="DELETE" data-name="“{{ $category->name }}”">
                                    <i class="bx bx-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                @include('partials.empty-state', [
                    'icon' => 'bx-category',
                    'message' => $search !== '' ? 'No categories match “' . $search . '”.' : 'No categories yet. Add one to start organising programs.',
                    'clearUrl' => $search !== '' ? route('categories') : null,
                ])
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $categories->links() }}
        </div>
    </div>
@endsection

@section('vendors-js')
    <script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endsection

@section('page-js')
    @include('partials.delete-confirm-script')
@endsection
