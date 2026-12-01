@extends('layouts.app')
@section('title', config('app.name'). ": Permission - Roles Assigment Page")
@section('vendor-css')
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')

@endsection

@section('content')
    <div class="card mt-3 custom-yellow-border">
        <h5 class="card-header custom-heading-with-button">Add <b>{{$permission->name}}</b> permission to Roles</h5>
        <div class="card-body">
            <form action="{{route('assign_permission_roles_save')}}" method="post" id="add_permission_role_form" class="row g-3">

                <div class="row">
                    <div class="col-md-5">
                        <label for="from[]"><h4>Roles without this Permission</h4></label>
                        <select name="from[]" id="multiselect" class="form-control" size="10" multiple="multiple">
                            @foreach($unAssignedRoles as $key => $unAssignedRole)
                                <option value="{{$unAssignedRole->id}}">{{$unAssignedRole->name}}</option>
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
                        <label for="from[]"><h4>Roles with this Permission</h4></label>
                        <select name="to[]" id="multiselect_to" class="form-control assigned_roles" size="10" multiple="multiple">
                            @foreach($assignedRoles as $key => $assignedRole)
                                <option value="{{$assignedRole->id}}">{{$assignedRole->name}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-12 mt-5">
                    <input type="submit" name="saveButton" id="saveButton" class="btn btn-primary" value="Save"> <!-- Submit</input> -->
                </div>
            </form>
        </div>
    </div>
@endsection

@section('vendors-js')
    <script src="{{asset('')}}cms/vendor/libs/jitbrains/js/multiselect.min.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endsection

@section('page-js')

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

    $("#add_permission_role_form").on("submit", function (event, submit=false) {
        if(!submit) {
            event.preventDefault();
            let assignedRoles = serializeSelect($(".assigned_roles"));
            $.ajax({
                url: "{{route('assign_permission_roles_save')}}",
                type: "post",
                dataType: "json",
                data: {
                    _token: "{{csrf_token()}}",
                    permission_id: "{{$permission->id}}",
                    roles: assignedRoles
                },
                success: function (response) {
                    Swal.fire(
                        'Adding Permission to Roles',
                        response.msg,
                        'success'
                    )
                    setTimeout(function () {
                        window.location.href= response.data['url'];
                    }, 2000);
                },
                error: function (status, xhr, error) {
                    Swal.fire(
                        'Adding Permission to Roles',
                        error.responseText.msg,
                        'error'
                    )
                }
            });
        }
    });
</script>
@endsection
