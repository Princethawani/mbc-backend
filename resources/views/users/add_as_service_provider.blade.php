@extends('layouts.app')

@section('title', config('app.name').'| Make user service provider')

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
                <h5 class="card-header">{{$formTitle}}</h5>
                <div class="card-body">

                    <form id="makeUserAsServiceProviderForm" action="{{route('save_user_as_service_provider')}}" class="row g-3" method="post" enctype="multipart/form-data">
                        @csrf

                        <input type="hidden", name="reference" value="{{$user->unique_code}}">
{{--                        <input type="hidden", name="phone" value="{{$user->phone}}">--}}
{{--                        <input type="hidden", name="email" value="{{$user->email}}">--}}
                        <input type="hidden", name="parallel_avatar" value="">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Phone</label>
                            <input readonly type="text" id="phone" class="form-control" placeholder="John Doe" name="phone" value="@empty(old('phone')) {{$user->phone}} @else {{old('phone')}} @endempty" required/>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="name">Email</label>
                            <input type="text" id="email" class="form-control" placeholder="John Doe" name="email" value="@empty(old('email')) {{$user->email}} @else {{old('email')}} @endempty"/>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="business_name">Business Name</label>
                            <input type="text" id="business_name" class="form-control" placeholder="John Doe" name="business_name" value="@if(empty(old('name'))) {{$user->name}} @else {{old('name')}} @endempty" required/>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="areas">Operating Areas</label>
                            <input type="text" id="operating_areas" class="form-control" placeholder="Ndirande - Blantyre, Lilongwe" name="operating_areas" value="{{old('operating_areas')}}" required />
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="business_type">Business Type</label>
                            <select id="business_type" name="business_type" class="form-select select2" data-allow-clear="true">
                                <option value="">Select</option>
                                @foreach($services as $service)
                                    <option value="{{$service->slug}}" @if(old('business_type') === "{$service->slug}") {{"selected"}} @endif>
                                        {{$service->name}}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="name">Avatar</label>
                            <input type="file" id="avatar" class="form-control" placeholder="John Doe" name="avatar" required />
                        </div>

                        <div class="col-12">
                            <button type="submit" name="submitButton" class="btn btn-primary">Submit</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- /FormValidation -->
    </div>

{{--    <div class="row">--}}
{{--        <!-- Basic  -->--}}
{{--        <div class="col-12">--}}
{{--            <div class="card mb-4">--}}
{{--                <h5 class="card-header">Avator</h5>--}}
{{--                <div class="card-body">--}}
{{--                    <form method="post" enctype="multipart/form-data" action="{{route('ajax_file_upload')}}" class="dropzone needsclick" id="dropzone-basic">--}}
{{--                        <div class="dz-message needsclick">--}}
{{--                            Drop files here or click to upload--}}
{{--                            <span class="note needsclick">(This is just a demo dropzone. Selected files are <strong>not</strong> actually uploaded.)</span>--}}
{{--                        </div>--}}
{{--                        <div class="fallback">--}}
{{--                            <input name="file" type="file" />--}}
{{--                        </div>--}}
{{--                    </form>--}}
{{--                </div>--}}
{{--            </div>--}}
{{--        </div>--}}
{{--    </div>--}}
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
            new Dropzone("#dropzone-basic",{
                previewTemplate:a,
                parallelUploads:1,
                maxFilesize:5,
                addRemoveLinks:!0,
                maxFiles:1,
                url: "{{route('ajax_file_upload')}}",
                method: "post",
                acceptedFiles: "image/*",
                init: function () {
                    let thisDropzone = this;
                    let totalFiles = 0,
                        completeFiles = 0;
                    this.on("addedfile", function (file) {
                        totalFiles += 1;
                    });
                    this.on("removed file", function (file) {
                        totalFiles -= 1;
                    });
                    this.on("complete", function (file) {
                        completeFiles += 1;
                        if (completeFiles === totalFiles) {
                            // doSomething();
                            console.log("completed")
                        }
                    });
                    this.on("success", function(file, responseText) {
                        var fileID = file.id // or however you would point to your assigned file ID here;
                        console.log(`RESPONSE_TEXT: ${responseText}; FILE_ID: ${fileID}`); // console should show the ID you pointed to
                        // do stuff with file.id ...
                    });
                }
            });
        }();
    </script>

    <script>
        document.addEventListener("DOMContentLoaded", function (e) {
            {
                const t = document.getElementById("makeUserAsServiceProviderForm"),
                    o = jQuery(t.querySelector('[name="business_type"]'));
                o.length && (o.wrap('<div class="position-relative"></div>'), o.select2({
                    placeholder: "Select Business Type",
                    dropdownParent: o.parent()
                }).on("change.select2", function () {
                    r.revalidateField("formValidationSelect2")
                }));
            }
        });

    </script>
{{--    <script src="{{asset('')}}cms/js/form-validation.js"></script>--}}
@endsection

