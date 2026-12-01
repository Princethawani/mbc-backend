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
    <div class="row">
        <!-- FormValidation -->
        <div class="col-12">
            <div class="card">
                <h5 class="card-header">Adding sub category Form</h5>
                <div class="card-body">
                    <form id="subCategoryForm" class="row g-3" action="{{ route('store-subCategory') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="col-12">
                            <h6 class="fw-semibold">Details</h6>
                            <hr class="mt-0" />
                        </div>
                        @if(session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif

                        <div class="col-md-6">
                            <label class="form-label" for="name">Sub category Name</label>
                            <input type="text" id="name" class="form-control" placeholder="sub category name" name="name" required/>
                        </div>
                        <input type="text" id="categoryId" class="hidden" name="categoryId" value="{{$categoryId}}" hidden=""/>

                        <div class="col-md-6">
                            <label class="form-label" for="thumbnail">Upload category Image</label>
                            <input class="form-control" type="file" id="thumbnail" name="thumbnail" accept="image|mimes:jpeg,png,jpg,gif|max:11048" required/>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label" for="description">sub category Description</label>
                            <textarea class="form-control" id="description" name="description" placeholder="Enter subcategory description" required></textarea>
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

