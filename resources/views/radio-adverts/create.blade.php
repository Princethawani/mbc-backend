@extends('layouts.app')

@section('title', config('app.name').'| Upload')

@section('vendor-css')
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/bootstrap-select/bootstrap-select.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/select2/select2.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/tagify/tagify.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/formvalidation/dist/css/formValidation.min.css" />
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/dropzone/dropzone.css" />
@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}
@endsection


@section('content')
    <div class ="row justify-content-center">
        <div class="col-lg-12 col-md-12 col-sm-12">
            <div class="card shadow-lg border-0 rounded-4">
                <div class="card-header bg-gradient text-white text-center py-3">
                    <h4 class="mb-0">Advert Upload Form</h4>
                </div>
                <div class="card-body p-4">
                    <!-- Success Message -->
                    <div id="successMessage" class="alert alert-success text-center d-none">
                        Your advert has been uploaded successfully.
                    </div>
    
                    <form id="advertForm" class="row g-3" action="{{ route('store-radio-advert') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-4">
                            <!-- Title -->
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" id="advertTitle" class="form-control" name="title" placeholder="Enter Advert Title" required>
                                    <label for="advertTitle">Advert Title</label>
                                </div>
                            </div>
    
                            <!-- Start Date -->
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="datetime-local" id="startDate" class="form-control" name="startDate" required>
                                    <label for="startDate">Advert Start Date</label>
                                </div>
                            </div>
    
                            <!-- End Date -->
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="datetime-local" id="endDate" class="form-control" name="endDate" required>
                                    <label for="endDate">Advert End Date</label>
                                </div>
                            </div>
    
                            <!-- Advert Video -->
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="file" id="advertAudio" name="advertAudio" class="form-control" accept="audio/*" required>
                                    <label for="advertAudio">Advert Audio</label>
                                </div>
                            </div>
                        </div>
    
                        <!-- Centered Submit Button -->
                        <div class="d-flex justify-content-center mt-4">
                            <button type="submit" class="btn btn-lg rounded-pill px-4 py-2" style="background-color: #02964D; color: white;">
                                <i class="bi bi-cloud-upload"></i> Submit Advert
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Progress Bar Modal -->
    <div id="progressModal" class="modal fade" tabindex="-1" aria-labelledby="progressModalLabel" aria-hidden="true" data-bs-backdrop="static">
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
@endsection

@section('page-js')
<!-- jQuery & Bootstrap -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.form/4.3.0/jquery.form.min.js"></script>

<script>
    $(document).ready(function () {
        $('#advertForm').ajaxForm({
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
                    $('#advertForm')[0].reset();
                    $('#successMessage').removeClass('d-none');

                    // Hide success message after 2 seconds
                    setTimeout(function () {
                        $('#successMessage').addClass('d-none');
                    }, 2000);
                }, 500);
            },
            error: function () {
                $('#progressModal').modal('hide');
                Swal.fire('Error!', 'Upload failed. Please try again.', 'error');
            }
        });
    });
</script>

<script src="{{ asset('cms/js/form-validation.js') }}"></script>
@endsection

