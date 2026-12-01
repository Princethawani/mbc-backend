@extends('layouts.base')
@section('title', config('app.name'). ": Permissions Assigment Page")
@section('style')
    <link rel="stylesheet" href="{{asset('')}}assets/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('content')
    <!-- Content -->

    <div class="container-xxl flex-grow-1 container-p-y">

        @include('layouts.status')
        <form action="{{route('assign_role_permission')}}" method="post" id="assign_role_permission_form" class="row g-3">
            <div class="card mt-3 custom-yellow-border">
                <h5 class="card-header custom-heading-with-button">Assign Permissions to <b>{{$role->name}}</b></h5>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-5">
                            <label for="from[]"><h4>Permissions not Assigned Yet</h4></label>
                            <select name="from[]" id="multiselect" class="form-control" size="10" multiple="multiple">
                                @foreach($unAssignedPermissions as $key => $unAssignedPermission)
                                    <option value="{{$unAssignedPermission->id}}">{{$unAssignedPermission->name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2 pt-4">
                            <button type="button" id="multiselect_rightAll" class="multiselect_button btn btn-danger w-100 mb-4"><i class="fa fa-undo"></i></button>
                            <button type="button" id="multiselect_rightSelected" class="multiselect_button btn btn-primary w-100 mb-4"><i class="fa fa-chevron-right"></i></button>
                            <button type="button" id="multiselect_leftSelected" class="multiselect_button btn btn-warning w-100 mb-4"><i class="fa fa-chevron-left"></i></button>
                            <button type="button" id="multiselect_leftAll" class="multiselect_button btn btn-info w-100 mb-4"><i class="fa fa-redo"></i></button>
                        </div>

                        <div class="col-md-5">
                            <label for="from[]"><h4>Permissions Assigned</h4></label>
                            <select name="to[]" id="multiselect_to" class="form-control assigned_permissions" size="10" multiple="multiple">
                                @foreach($assignedPermissions as $key => $assignedPermission)
                                    <option value="{{$assignedPermission->id}}">{{$assignedPermission->name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-12 mt-5">
                        <input type="submit" name="saveButton" id="saveButton" class="btn btn-primary" value="Save"> <!-- Submit</input> -->
                    </div>
                </div>
            </div>
        </form>
    </div>
    <!--/ Content -->
@endsection

@section('script')
    <script src="{{asset('')}}assets/vendor/libs/jitbrains-cloud/js/multiselect.min.js"></script>
    <script src="{{asset('')}}assets/vendor/libs/sweetalert2/sweetalert2.js"></script>
<script>
    $(document).ready(function($){
        $('#multiselect').multiselect({
            search: {
                left: '<input type="text" name="q" class="form-control" placeholder="Search..." />',
                right: '<input type="text" name="q" class="form-control" placeholder="Search..." />',
            },
            fireSearch: function(value) {
                return value.length > 3;
            }
        });
    });

    function serializeSelect(select) {
        var array =[];
        select.children().each(function (index) {
            array.push($(this).val())
            $(this).prop('selected', true);
        });

        return array;
    }

    $("#assign_role_permission_form").on("submit", function (event, submit=false) {
        if(!submit) {
            event.preventDefault();
            let assignedPermissions = serializeSelect($(".assigned_permissions"));
            $.ajax({
                url: "{{route('assign_role_permission')}}",
                type: "post",
                dataType: "json",
                data: {
                    _token: "{{csrf_token()}}",
                    role_id: "{{$role->id}}",
                    permissions: assignedPermissions
                },
                success: function (response) {
                    Swal.fire(
                        'Role Permissions Assignment',
                        response.MSG,
                        'success'
                    )
                    setTimeout(function () {
                        window.location.href= response.DATA['url'];
                    }, 2000);
                },
                error: function (status, xhr, error) {
                    Swal.fire(
                        'Role Permissions Assignment',
                        response.responseText.MSG,
                        'error'
                    )
                }
            });
        }
    });
</script>
@endsection
