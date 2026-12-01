@extends('layouts.app')

@section('title', config('app.name').'| Form')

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
                <h5 class="card-header">FormValidation</h5>
                <div class="card-body">

                    <form id="formValidationExamples" class="row g-3">

                        <!-- Account Details -->

                        <div class="col-12">
                            <h6 class="fw-semibold">1. Account Details</h6>
                            <hr class="mt-0" />
                        </div>


                        <div class="col-md-6">
                            <label class="form-label" for="formValidationName">Full Name</label>
                            <input type="text" id="formValidationName" class="form-control" placeholder="John Doe" name="formValidationName" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="formValidationEmail">Email</label>
                            <input class="form-control" type="email" id="formValidationEmail" name="formValidationEmail" placeholder="john.doe" />
                        </div>

                        <div class="col-md-6">
                            <div class="form-password-toggle">
                                <label class="form-label" for="formValidationPass">Password</label>
                                <div class="input-group input-group-merge">
                                    <input class="form-control" type="password" id="formValidationPass" name="formValidationPass" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" aria-describedby="multicol-password2" />
                                    <span class="input-group-text cursor-pointer" id="multicol-password2"><i class="bx bx-hide"></i></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-password-toggle">
                                <label class="form-label" for="formValidationConfirmPass">Confirm Password</label>
                                <div class="input-group input-group-merge">
                                    <input class="form-control" type="password" id="formValidationConfirmPass" name="formValidationConfirmPass" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" aria-describedby="multicol-confirm-password2" />
                                    <span class="input-group-text cursor-pointer" id="multicol-confirm-password2"><i class="bx bx-hide"></i></span>
                                </div>
                            </div>
                        </div>


                        <!-- Personal Info -->

                        <div class="col-12">
                            <h6 class="mt-2 fw-semibold">2. Personal Info</h6>
                            <hr class="mt-0" />
                        </div>

                        <div class="col-md-6">
                            <label for="formValidationFile" class="form-label">Profile Pic</label>
                            <input class="form-control" type="file" id="formValidationFile" name="formValidationFile">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="formValidationDob">DOB</label>
                            <input type="text" class="form-control flatpickr-validation" name="formValidationDob" id="formValidationDob" required />
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="formValidationSelect2">Country</label>
                            <select id="formValidationSelect2" name="formValidationSelect2" class="form-select select2" data-allow-clear="true">
                                <option value="">Select</option>
                                <option value="Australia">Australia</option>
                                <option value="Bangladesh">Bangladesh</option>
                                <option value="Belarus">Belarus</option>
                                <option value="Brazil">Brazil</option>
                                <option value="Canada">Canada</option>
                                <option value="China">China</option>
                                <option value="France">France</option>
                                <option value="Germany">Germany</option>
                                <option value="India">India</option>
                                <option value="Indonesia">Indonesia</option>
                                <option value="Israel">Israel</option>
                                <option value="Italy">Italy</option>
                                <option value="Japan">Japan</option>
                                <option value="Korea">Korea, Republic of</option>
                                <option value="Mexico">Mexico</option>
                                <option value="Philippines">Philippines</option>
                                <option value="Russia">Russian Federation</option>
                                <option value="South Africa">South Africa</option>
                                <option value="Thailand">Thailand</option>
                                <option value="Turkey">Turkey</option>
                                <option value="Ukraine">Ukraine</option>
                                <option value="United Arab Emirates">United Arab Emirates</option>
                                <option value="United Kingdom">United Kingdom</option>
                                <option value="United States">United States</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="formValidationLang">Languages</label>
                            <input type="text" value="" class="form-control" name="formValidationLang" id="formValidationLang" />
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="formValidationTech">Tech</label>
                            <input class="form-control typeahead" type="text" id="formValidationTech" name="formValidationTech" autocomplete="off" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="formValidationHobbies">Hobbies</label>
                            <select class="selectpicker hobbies-select w-100" id="formValidationHobbies" data-style="btn-default" data-icon-base="bx" data-tick-icon="bx-check text-white" name="formValidationHobbies" multiple>
                                <option>Sports</option>
                                <option>Movies</option>
                                <option>Books</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="formValidationBio">Bio</label>
                            <textarea class="form-control" id="formValidationBio" name="formValidationBio" rows="3"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Gender</label>
                            <div class="form-check custom mb-2">
                                <input type="radio" id="formValidationGender" name="formValidationGender" class="form-check-input" />
                                <label class="form-check-label" for="formValidationGender">Male</label>
                            </div>

                            <div class="form-check custom">
                                <input type="radio" id="formValidationGender2" name="formValidationGender" class="form-check-input" />
                                <label class="form-check-label" for="formValidationGender2">Female</label>
                            </div>
                        </div>


                        <!-- Choose Your Plan -->

                        <div class="col-12">
                            <h6 class="mt-2 fw-semibold">3. Choose Your Plan</h6>
                            <hr class="mt-0" />
                        </div>
                        <div class="row gy-3 mt-0">
                            <div class="col-xl-3 col-md-5 col-sm-6 col-12">
                                <div class="form-check custom-option custom-option-icon">
                                    <label class="form-check-label custom-option-content" for="basicPlanMain1">
                  <span class="custom-option-body">
                    <i class="bx bx-rocket"></i>
                    <span class="custom-option-title"> Starter </span>
                    <small> Get 5gb of space and 1 team member. </small>
                  </span>
                                        <input name="formValidationPlan" class="form-check-input" type="radio" value="" id="basicPlanMain1" checked />
                                    </label>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-5 col-sm-6 col-12">
                                <div class="form-check custom-option custom-option-icon">
                                    <label class="form-check-label custom-option-content" for="basicPlanMain2">
                  <span class="custom-option-body">
                    <i class="bx bx-user"></i>
                    <span class="custom-option-title"> Personal </span>
                    <small> Get 15gb of space and 5 team member. </small>
                  </span>
                                        <input name="formValidationPlan" class="form-check-input" type="radio" value="" id="basicPlanMain2" />
                                    </label>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-5 col-sm-6 col-12">
                                <div class="form-check custom-option custom-option-icon">
                                    <label class="form-check-label custom-option-content" for="basicPlanMain3">
                  <span class="custom-option-body">
                    <i class="bx bx-crown"></i>
                    <span class="custom-option-title"> Premium </span>
                    <small> Get 25gb of space and 15 members. </small>
                  </span>
                                        <input name="formValidationPlan" class="form-check-input" type="radio" value="" id="basicPlanMain3" />
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="switch switch-primary">
                                <input type="checkbox" class="switch-input" name="formValidationSwitch" />
                                <span class="switch-toggle-slider">
                <span class="switch-on"></span>
                <span class="switch-off"></span>
              </span>
                                <span class="switch-label">Send me related emails</span>
                            </label>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="formValidationCheckbox" name="formValidationCheckbox" />
                                <label class="form-check-label" for="formValidationCheckbox">Agree to our terms and conditions</label>
                            </div>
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

    <h4 class="fw-bold py-3 mb-4">
        <span class="text-muted fw-light">Forms /</span> File upload
    </h4>

    <div class="row">
        <!-- Basic  -->
        <div class="col-12">
            <div class="card mb-4">
                <h5 class="card-header">Basic</h5>
                <div class="card-body">
                    <form action="https://demos.themeselection.com/upload" class="dropzone needsclick" id="dropzone-basic">
                        <div class="dz-message needsclick">
                            Drop files here or click to upload
                            <span class="note needsclick">(This is just a demo dropzone. Selected files are <strong>not</strong> actually uploaded.)</span>
                        </div>
                        <div class="fallback">
                            <input name="file" type="file" />
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- /Basic  -->
        <!-- Multi  -->
        <div class="col-12">
            <div class="card">
                <h5 class="card-header">Multiple</h5>
                <div class="card-body">
                    <form action="https://demos.themeselection.com/upload" class="dropzone needsclick" id="dropzone-multi">
                        <div class="dz-message needsclick">
                            Drop files here or click to upload
                            <span class="note needsclick">(This is just a demo dropzone. Selected files are <strong>not</strong> actually uploaded.)</span>
                        </div>
                        <div class="fallback">
                            <input name="file" type="file" />
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Multi  -->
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

