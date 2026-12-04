@extends('layouts.app')

@section('title', config('app.name').": ".$category->name)

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    <style>
        .category-hero { border-radius: 15px; }
        .category-thumb {
            width: 96px; height: 96px; flex-shrink: 0; border-radius: 14px;
            object-fit: cover; background: #f2f2f4;
        }
        .stat-chip {
            display: inline-flex; align-items: center; gap: .4rem;
            padding: .35rem .75rem; border-radius: 999px;
            background: rgba(148, 30, 37, .08); color: #941e25; font-size: .85rem; font-weight: 600;
        }
        .sub-thumb { width: 56px; height: 56px; border-radius: 10px; object-fit: cover; background: #f2f2f4; flex-shrink: 0; }
        .sub-desc { max-width: 340px; white-space: normal; }
        .season-list { display: flex; flex-wrap: wrap; gap: .4rem; }
        .season-badge {
            display: inline-flex; align-items: center; gap: .35rem;
            padding: .2rem .25rem .2rem .6rem; border-radius: 8px;
            background: #f5f5f9; border: 1px solid #e7e7ef; font-size: .8rem; white-space: nowrap;
        }
        .season-badge .num { font-weight: 700; color: #941e25; }
        .season-badge .count { color: #a1acb8; }
        .season-badge .btn { --bs-btn-padding-y: 0; --bs-btn-padding-x: .2rem; line-height: 1; }
        .btn-brand { background-color: #941e25; border-color: #941e25; color: #fff; }
        .btn-brand:hover { background-color: #7c1920; border-color: #7c1920; color: #fff; }
        #subcategoriesTable td { vertical-align: middle; }
        .empty-state { padding: 3rem 1rem; text-align: center; color: #a1acb8; }
        .empty-state i { font-size: 3rem; display: block; margin-bottom: .5rem; }
    </style>
@endsection

@section('content')
    <div class="content-wrapper">
        {{-- Breadcrumb --}}
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('categories') }}">Categories</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $category->name }}</li>
            </ol>
        </nav>

        @include('partials.flash-alerts')
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        {{-- Category header --}}
        <div class="card category-hero border-0 shadow-sm mb-4">
            <div class="card-body d-flex flex-column flex-md-row align-items-md-center gap-4">
                <img src="{{ $category->thumbnailUrl }}" alt="{{ $category->name }}" class="category-thumb"
                     onerror="this.style.visibility='hidden'">
                <div class="flex-grow-1">
                    <small class="text-uppercase text-muted fw-semibold">Category</small>
                    <h3 class="fw-bold mb-2">{{ $category->name }}</h3>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="stat-chip"><i class="bx bx-category"></i>{{ $stats['subcategories'] }} {{ \Illuminate\Support\Str::plural('subcategory', $stats['subcategories']) }}</span>
                        <span class="stat-chip"><i class="bx bx-layer"></i>{{ $stats['seasons'] }} {{ \Illuminate\Support\Str::plural('season', $stats['seasons']) }}</span>
                        <span class="stat-chip"><i class="bx bx-slideshow"></i>{{ $stats['programs'] }} {{ \Illuminate\Support\Str::plural('program', $stats['programs']) }}</span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('edit-category', ['id' => $category->id]) }}" class="btn btn-outline-secondary">
                        <i class="bx bx-edit-alt me-1"></i> Edit category
                    </a>
                    <a href="{{ route('upload-subCategory', ['id' => $category->id]) }}" class="btn btn-brand">
                        <i class="bx bx-plus me-1"></i> Add subcategory
                    </a>
                </div>
            </div>
        </div>

        {{-- Subcategories --}}
        <div class="card border-0 shadow-sm" style="border-radius: 15px;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Subcategories</h5>
            </div>

            @if ($subCategories->isEmpty())
                <div class="empty-state">
                    <i class="bx bx-folder-open"></i>
                    <p class="mb-3">No subcategories in {{ $category->name }} yet.</p>
                    <a href="{{ route('upload-subCategory', ['id' => $category->id]) }}" class="btn btn-brand btn-sm">
                        <i class="bx bx-plus me-1"></i> Add the first subcategory
                    </a>
                </div>
            @else
                <div class="card-datatable table-responsive">
                    <table class="table table-hover" id="subcategoriesTable" style="width: 100%;">
                        <thead>
                        <tr>
                            <th>Subcategory</th>
                            <th class="text-center">Programs</th>
                            <th>Seasons</th>
                            <th class="text-end">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($subCategories as $subCategory)
                            @php
                                $subPrograms = (int) ($programsPerSub[$subCategory->id] ?? 0);
                                $nextSeason = ((int) $subCategory->seasons->max('season_number')) + 1;
                            @endphp
                            <tr>
                                <td data-order="{{ $subCategory->name }}">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="{{ $subCategory->thumbnailUrl }}" alt="" class="sub-thumb"
                                             onerror="this.style.visibility='hidden'">
                                        <div>
                                            <div class="fw-semibold">{{ $subCategory->name }}</div>
                                            @if ($subCategory->description)
                                                <small class="text-muted sub-desc d-block">{{ \Illuminate\Support\Str::limit($subCategory->description, 90) }}</small>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center" data-order="{{ $subPrograms }}">
                                    <span class="badge bg-label-secondary">{{ $subPrograms }}</span>
                                </td>
                                <td data-order="{{ $subCategory->seasons->count() }}">
                                    <div class="season-list">
                                        @forelse($subCategory->seasons as $season)
                                            <span class="season-badge">
                                                @if ($season->season_number)
                                                    <span class="num">S{{ $season->season_number }}</span>
                                                @endif
                                                <span>{{ $season->name }}</span>
                                                <span class="count" title="Programs in this season">· {{ (int) ($programsPerSeason[$season->id] ?? 0) }}</span>
                                                <a href="{{ route('edit-season', ['id' => $season->id]) }}" class="btn btn-sm btn-icon" title="Edit season">
                                                    <i class="bx bx-edit-alt"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-icon text-danger deleteSeasonButton"
                                                        data-id="{{ $season->id }}" data-name="{{ $season->name }}" title="Delete season">
                                                    <i class="bx bx-trash"></i>
                                                </button>
                                            </span>
                                        @empty
                                            <span class="text-muted small">No seasons</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary addSeasonButton"
                                            data-id="{{ $subCategory->id }}" data-name="{{ $subCategory->name }}" data-next="{{ $nextSeason }}">
                                        <i class="bx bx-plus"></i> Season
                                    </button>
                                    <a href="{{ route('edit-subCategory', ['id' => $subCategory->id]) }}" class="btn btn-sm btn-icon btn-outline-secondary" title="Edit subcategory">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-icon btn-outline-danger deleteSubcategoryButton"
                                            data-id="{{ $subCategory->id }}" data-name="{{ $subCategory->name }}"
                                            data-seasons="{{ $subCategory->seasons->count() }}" data-programs="{{ $subPrograms }}"
                                            title="Delete subcategory">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Add season --}}
    <div class="modal fade" id="addSeasonModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('store-season') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add season <small class="text-muted fw-normal" id="addSeasonSubName"></small></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="subcategoryId" id="addSeasonSubId">
                        <div class="mb-3">
                            <label class="form-label" for="season_number">Season number</label>
                            <input type="number" min="1" id="season_number" class="form-control" name="season_number" required>
                        </div>
                        <div>
                            <label class="form-label" for="season_name">Season name</label>
                            <input type="text" id="season_name" class="form-control" name="name" maxlength="100" placeholder="e.g. Season 2" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-brand">Add season</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('vendors-js')
    <script src="{{ asset('') }}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/datatables/jquery.dataTables.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/datatables-responsive/datatables.responsive.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endsection

@section('page-js')
    <script>
        $(function () {
            var csrf = @json(csrf_token());
            var baseUrl = @json(url('/'));
            var $table = $('#subcategoriesTable');

            if ($table.length) {
                $table.DataTable({
                    pageLength: 10,
                    order: [[0, 'asc']],
                    columnDefs: [{ targets: 3, orderable: false, searchable: false }],
                    language: { search: '', searchPlaceholder: 'Search subcategories…' }
                });
            }

            function escapeHtml(text) {
                return $('<div>').text(text).html();
            }

            // Confirm, DELETE, then reload. Handlers are delegated so they keep working
            // on every DataTables page (the old ones only worked on page 1).
            function confirmDelete(url, title, html) {
                Swal.fire({
                    title: title,
                    html: html,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete',
                    showLoaderOnConfirm: true,
                    preConfirm: function () {
                        return $.ajax({ url: url, type: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf } })
                            .catch(function (xhr) {
                                var msg = (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message)) || 'Could not delete. Please try again.';
                                Swal.showValidationMessage(msg);
                            });
                    },
                    allowOutsideClick: function () { return !Swal.isLoading(); }
                }).then(function (result) {
                    if (result.isConfirmed && result.value) {
                        Swal.fire({ title: 'Deleted', text: result.value.message || 'Deleted.', icon: 'success', timer: 1200, showConfirmButton: false })
                            .then(function () { location.reload(); });
                    }
                });
            }

            $(document).on('click', '.deleteSubcategoryButton', function () {
                var b = $(this).data();
                var extra = [];
                if (b.seasons > 0) extra.push(b.seasons + ' season' + (b.seasons == 1 ? '' : 's'));
                if (b.programs > 0) extra.push(b.programs + ' program' + (b.programs == 1 ? '' : 's'));
                confirmDelete(
                    baseUrl + '/sub-categories/' + b.id + '/delete',
                    'Delete subcategory?',
                    'You are about to delete <b>' + escapeHtml(b.name) + '</b>.' +
                    (extra.length ? '<br><span class="text-danger">It still has ' + extra.join(' and ') + '.</span>' : '')
                );
            });

            $(document).on('click', '.deleteSeasonButton', function () {
                var b = $(this).data();
                confirmDelete(baseUrl + '/seasons/' + b.id + '/delete', 'Delete season?',
                    'You are about to delete the season <b>' + escapeHtml(b.name) + '</b>.');
            });

            $(document).on('click', '.addSeasonButton', function () {
                var b = $(this).data();
                $('#addSeasonSubId').val(b.id);
                $('#addSeasonSubName').text('· ' + b.name);
                $('#season_number').val(b.next);
                $('#season_name').val('Season ' + b.next);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('addSeasonModal')).show();
            });
        });
    </script>
@endsection
