@extends('layouts.app')

@section('title', config('app.name').'| Upload')

@section('vendor-css')
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/tagify/tagify.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/formvalidation/dist/css/formValidation.min.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/dropzone/dropzone.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    {{-- Add CSS links and style tag for the current page --}}
@endsection

@section('head-js')
    {{-- Add JS script to be included in head section --}}
@endsection

@section('content')

     {{-- Upload Form --}}
     <div class="row justify-content-center">
        <div class="col-lg-12 col-md-10 col-sm-12">
            <div class="card shadow-lg border-0 rounded-4">
                <div class="card-header bg-gradient text-white text-center py-4">
                    <h4 class="mb-0">Program Upload Form</h4>
                </div>
                <div class="card-body p-5">
                    <form id="programForm" action="{{ route('store-program') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-4">
                            @if(session('success'))
                                <div class="alert alert-success">
                                    {{ session('success') }}
                                </div>
                            @endif
                            
                            <!-- Title -->
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" id="title" class="form-control" name="title" placeholder="Enter program title" required>
                                    <label for="title">Program Title</label>
                                </div>
                            </div>
    
                            <!-- Description -->
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <textarea id="description" class="form-control" name="description" placeholder="Enter program description" required></textarea>
                                    <label for="description">Program Description</label>
                                </div>
                            </div>
    
                            <!-- Category -->
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select name="category" id="category" class="form-select" required>
                                        <option value="">Select Category</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    <label for="category">Program Category</label>
                                </div>
                            </div>
    
                            <!-- Subcategory -->
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select id="subcategory" name="subcategory" class="form-select">
                                        <option value="">Select subcategory</option>
                                    </select>
                                    <label for="subcategory">Subcategory</label>
                                </div>
                            </div>
    
                            <!-- Season -->
                            <div class="col-md-4">
                                <div class="form-floating">
                                    <select id="season" name="season" class="form-select">
                                        <option value="">Select Season</option>
                                    </select>
                                    <label for="season">Season</label>
                                </div>
                            </div>
    
                            <!-- Thumbnail -->
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="file" id="thumbnail" name="thumbnail" class="form-control" accept="image/*" required>
                                    <label for="thumbnail">Program Thumbnail</label>
                                </div>
                            </div>
    
                            <!-- Video -->
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="file" id="video" name="video" class="form-control" accept="video/*" required>
                                    <label for="video">Program Video</label>
                                </div>
                            </div>
    
                            <!-- Progress Bar -->
                            <div class="col-md-12">
                                <div class="progress" id="progress" style="display:none;">
                                    <div id="bar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width: 0%"></div>
                                    <div id="percent">0%</div>
                                </div>
                            </div>
                        </div>
    
                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-lg btn-primary rounded-pill px-4 py-2">
                                <i class="bi bi-cloud-upload"></i> Upload Program
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    
    {{-- End Upload Form --}}


    <!-- Progress Bar Modal -->
    <div id="progressModal" class="modal fade" tabindex="-1" aria-labelledby="progressModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="progressModalLabel">Uploading...</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                    <div class="modal-body">
                        <div class="progress">
                            <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <p id="progressPercentage" class="text-center mt-2">0%</p>
                    </div>
                </div>
            </div>
        </div>
@endsection

@section('vendors-js')
    <script src="{{asset('')}}cms/vendor/libs/select2/select2.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/moment/moment.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/tagify/tagify.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/formvalidation/dist/js/FormValidation.min.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/formvalidation/dist/js/plugins/Bootstrap5.min.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/formvalidation/dist/js/plugins/AutoFocus.min.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/dropzone/dropzone.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endsection

@section('page-js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.form/4.3.0/jquery.form.min.js" integrity="sha384-qlmct0AOBiA2VPZkMY3+2WqkHtIQ9lSdAsAn5RUJD/3vA5MKDgSGcdmIv4ycVxyn" crossorigin="anonymous"></script>

    <script>
        $(document).ready(function () {
            // Initialize AJAX form submission with progress tracking
            $('#programForm').ajaxForm({
                beforeSend: function () {
                    $('#progressModal').modal('show');
                    $('#progressBar').css('width', '0%').attr('aria-valuenow', 0);
                    $('#progressPercentage').text('0%');
                },
                uploadProgress: function (event, position, total, percentComplete) {
                    $('#progressBar').css('width', percentComplete + '%').attr('aria-valuenow', percentComplete);
                    $('#progressPercentage').text(percentComplete + '%');
                },
                success: function (response) {
                    setTimeout(function () {
                        $('#progressModal').modal('hide');
                        $('#programForm')[0].reset();
                        Swal.fire('Success!', 'Your program has been uploaded successfully.', 'success');
                    }, 500);
                },
                error: function () {
                    $('#progressModal').modal('hide');
                    Swal.fire('Error!', 'Upload failed. Please try again.', 'error');
                }
            });
    
            // Load subcategories when category changes
            $('#category').on('change', function () {
                var categoryId = $(this).val();
                var subcategoryDropdown = $('#subcategory');
                var seasonDropdown = $('#season');
    
                subcategoryDropdown.empty().append('<option value="">Select subcategory</option>').closest('.form-group').toggle(!!categoryId);
                seasonDropdown.empty().closest('.form-group').hide();
    
                if (categoryId) {
                    $.ajax({
                        url: `https://www.portal.mbc.mw/sub-categories/${categoryId}/get`,
                        type: 'GET',
                        success: function (response) {
                            if (response.length > 0) {
                                response.forEach(subcategory => {
                                    subcategoryDropdown.append(`<option value="${subcategory.id}">${subcategory.name}</option>`);
                                });
                            } else {
                                subcategoryDropdown.closest('.form-group').hide();
                            }
                        }
                    });
                }
            });
    
            // Load seasons when subcategory changes
            $('#subcategory').on('change', function () {
                var subcategoryId = $(this).val();
                var seasonDropdown = $('#season');
    
                seasonDropdown.empty().append('<option value="">Select season</option>').closest('.form-group').toggle(!!subcategoryId);
    
                if (subcategoryId) {
                    $.ajax({
                        url: `https://www.portal.mbc.mw/seasons/${subcategoryId}/get`,
                        type: 'GET',
                        success: function (response) {
                            if (response.length > 0) {
                                response.forEach(season => {
                                    seasonDropdown.append(`<option value="${season.id}">${season.name}</option>`);
                                });
                            } else {
                                seasonDropdown.closest('.form-group').hide();
                            }
                        }
                    });
                }
            });
        });
    </script>
    
@endsection
