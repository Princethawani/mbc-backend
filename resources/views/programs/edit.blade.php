@extends('layouts.app')

@section('title', env('APP_NAME').'| Upload')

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
    <div class="row">
        <!-- FormValidation -->
        <div class="col-12">
            <div class="card">
                <h5 class="card-header">Program Update Form</h5>
                <div class="card-body">

                    <form id="programForm" class="row g-3" action="{{ route('update-program', ['id' => $program->id]) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="col-12">
                            <h6 class="fw-semibold">Details</h6>
                            <hr class="mt-0" />
                        </div>
                        @if(session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif
                        @if(session('error'))
                            <div class="alert alert-danger">
                                {{ session('error') }}
                            </div>
                        @endif

                        <div class="col-md-6">
                            <label class="form-label" for="title">program title</label>
                            <input type="text" id="programTitle" class="form-control"  name="title" value="{{$program->title}}"/>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="description">Program Description</label>
                            <textarea class="form-control" id="description" name="description" > {{$program->description}}</textarea>
                        </div>


                        <div class="col-md-4">
                            <label class="form-label" for="category">Program Category:</label>
                            <select class="form-control" id="category" name="category">
                                <option value="{{$program->category->id}}">select category</option>
                            @foreach($categories as $category)
                                <option value="{{$category->id}}">{{$category->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="subcategory">Sub category:</label>
                            <select id="subcategory" name="subcategory" class="form-control">
                                <!-- Subcategories will be populated dynamically -->
                                <option>select subcategory</option>

                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="season">Season:</label>
                            <select id="season" name="season" class="form-control">
                                <!-- Subcategories will be populated dynamically -->
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="thumbnail">program thumbnail</label>
                            <input class="form-control" type="file" id="duration" name="thumbnail" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="video">Program video</label>
                           <input class="form-control" type="file" id="video" name="video" />
                       </div>

                        <div class="col-12">
                            <button type="submit" name="submitButton" class="btn" style="background-color: #02964D; color: white;">Submit</button>
                        </div>
                        </form>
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
                    <script>

                        $(document).ready(function() {
                            // When the category selection change
                            $('#category').on('change', function () {
                                var categoryId = $(this).val();
                                var subcategoryDropdown = $('#subcategory');
                                var seasonDropdown = $('#season');

                                // Clear the subcategory dropdown
                                subcategoryDropdown.empty();
                                seasonDropdown.empty();

                                // If a category is selected
                                if (categoryId) {
                                    // Perform an AJAX request to retrieve the subcategories
                                    $.ajax({
                                        url: ' https://dev.imosys.mw/mibawa/sub-categories/' + categoryId + '/get',
                                        type: 'GET',
                                        success: function (response) {
                                            // If the category has subcategories
                                            if (response.length > 0) {
                                                // Show the subcategory dropdown and populate it with options
                                                subcategoryDropdown.closest('.form-group').show();
                                                subcategoryDropdown.append(
                                                    $('<option>').text('select subcategory'));
                                                // Append the subcategory options to the dropdown
                                                $.each(response, function (index, subcategory) {
                                                    subcategoryDropdown.append(
                                                        $('<option>').val(subcategory.id).text(subcategory.name)
                                                    );
                                                });
                                            } else {
                                                // If the category has no subcategories, hide the subcategory dropdown
                                                subcategoryDropdown.closest('.form-group').hide();
                                                seasonDropdown.closest('.form-group').hide();
                                            }
                                        },
                                        error: function (xhr, status, error) {
                                            console.error('Error fetching subcategories:', error);
                                        }
                                    });
                                } else {
                                    // If no category is selected, hide the subcategory dropdown
                                    subcategoryDropdown.closest('.form-group').hide();
                                    seasonDropdown.closest('.form-group').hide();
                                }
                            });

                            $('#subcategory').on('change', function () {
                                var subcategoryId = $(this).val();
                                var seasonDropdown = $('#season');

                                // Clear the subcategory dropdown
                                seasonDropdown.empty();

                                // If a category is selected
                                if (subcategoryId) {
                                    // Perform an AJAX request to retrieve the subcategories
                                    $.ajax({
                                        url: ' https://dev.imosys.mw/mibawa/seasons/' + subcategoryId + '/get',
                                        type: 'GET',
                                        success: function (response) {
                                            // If the category has subcategories
                                            if (response.length > 0) {
                                                // Show the subcategory dropdown and populate it with options
                                                seasonDropdown.closest('.form-group').show();

                                                // Append the subcategory options to the dropdown
                                                $.each(response, function (index, season) {
                                                    seasonDropdown.append(
                                                        $('<option>').val(season.id).text(season.name)
                                                    );
                                                });
                                            } else {
                                                // If the category has no subcategories, hide the subcategory dropdown
                                                seasonDropdown.closest('.form-group').hide();
                                            }
                                        },
                                        error: function (xhr, status, error) {
                                            console.error('Error fetching seasons:', error);
                                        }
                                    });
                                } else {
                                    // If no category is selected, hide the subcategory dropdown
                                    seasonDropdown.closest('.form-group').hide();
                                }

                            });
                        });

                    </script>
    <script>
        "use strict";!function(){
            var a=`<div class="dz-preview dz-file-preview">
                    <div class="dz-details">
                      <div class="dz-thumbnail">
                        <img data-dz-thumbnail>
                        <span class="dz-nopreview">No preview</span>
                        <div class="dz-success-mark"></div>
                        <div class="dz-error-mark"></div>
                        <div class="dz-error-message"><span data-dz-errormessage></span></div>
                        <div class="progress">
                          <div class="progress-bar progress-bar-primary" role="progressbar" aria-valuemin="0" aria-valuemax="100" data-dz-uploadprogress></div>
                        </div>
                      </div>
                      <div class="dz-filename" data-dz-name></div>
                      <div class="dz-size" data-dz-size></div>
                    </div>
            </div>`;
            new Dropzone("#dropzone-basic",{previewTemplate:a,parallelUploads:1,maxFilesize:5,addRemoveLinks:!0,maxFiles:1}),
                new Dropzone("#dropzone-multi",{previewTemplate:a,parallelUploads:1,maxFilesize:5,addRemoveLinks:!0})}();
    </script>
    <script src="{{asset('')}}cms/js/form-validation.js"></script>
@endsection

