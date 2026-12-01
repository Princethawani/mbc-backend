@extends('layouts.app')

@section('title', config('app.name').": voting")

@section('vendor-css')
    {{-- add css links used in current page--}}
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/typeahead-js/typeahead.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-bs5/datatables.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css">
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/flatpickr/flatpickr.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/css/pages/card-analytics.css" />
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}

@endsection

@section('content')

    <div class="content-wrapper" style="margin-top: -25px; width: 100%;">
        <div>
            <div class="card">
                <div class=" row g-3 ">
                    <div class="col-sm-6 co-md-6">
                        <h5 class="card-header">External Voting System Links</h5>
                    </div>
                    <div class="col-sm-6 col-md-6 pt-3" align="right">
                            <a href="{{route('create-voting-link')}}" class="btn btn-primary">Add voting link</a>
                    </div>
                </div>
                <div class="card-datatable text-nowrap">
                    <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                        <div class="table-responsive">
                            <table class="datatables table table-bordered dataTable no-footer" id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info" style="width: 1039px;">
                                <thead>
                                <tr>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 100px;" aria-label="title: activate to sort column ascending">title</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 80px;" aria-label="link: activate to sort column ascending">voting link</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 80px;" aria-label="startDate: activate to sort column ascending">start date</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 80px;" aria-label="endDate: activate to sort column ascending">end date</th>
                                    <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1" style="width: 50px;" aria-label="actions: activate to sort column ascending">actions</th>
                                </tr>
                                </thead>
                                <tbody>
    @foreach($links  as $link)
       <tr>
           <td style="white-space: normal; word-break: break-word;">{{$link->title}}</td>
           <td style="white-space: normal; word-break: break-word;">{{$link->link}}</td>
           <td style="white-space: normal; word-break: break-word;">{{$link->startDate}}</td>
           <td style="white-space: normal; word-break: break-word;">{{$link->endDate}}</td>
           <td style="white-space: normal; word-break: break-word;">
               <button type="button" class="btn btn-sm btn-icon item-edit editButton" data-id="{{$link->id}}"><i class="bx bxs-edit"></i></button>
               <button type="button" class="btn btn-sm btn-icon item-trash deleteButton" data-id="{{$link->id}}"><i class="bx bxs-trash text-danger"></i></button>
           </td>
       </tr>
   @endforeach
   </tbody>
</table>
</div>
</div>
</div>
</div>
</div>
</div>

@endsection


@section('vendors-js')
{{-- add js scripts used in current page--}}
<script src="{{ asset('') }}cms/vendor/libs/apexcharts/apexcharts.min.js"></script>
<script src="{{ asset('') }}cms/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
<script src="{{asset('')}}cms/vendor/libs/datatables/jquery.dataTables.js"></script>
<script src="{{asset('')}}cms/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
<script src="{{asset('')}}cms/vendor/libs/datatables-responsive/datatables.responsive.js"></script>
<script src="{{asset('')}}cms/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js"></script>
<script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>
@endsection

@section('page-js')
<script>


</script>

<script>
$(function() {
// Initialize DataTables plugin
var table = $('#DataTables_Table_0').DataTable({
});

$('#DataTables_Table_0').on('click', '.editButton', function() {
var linkId = $(this).data('id');

// Redirect or perform other actions for editing
window.location.href = '{{ url('/') }}/voting/' + linkId +'/edit';
});
// Delete button click event
    $('.deleteButton').on('click', function() {

        var linkId = $(this).data('id');
        // Show confirmation dialog
        Swal.fire({
            title: 'Are you sure?',
            text: 'You are about to delete the link.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                // Perform deletion logic
                $.ajax({
                    url: '{{ url('/') }}/voting/' + linkId +'/delete',
                    type: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    success: function(response) {
                        // Show success message
                        Swal.fire({
                            title: 'Deleted!',
                            text: response.message,
                            icon: 'success'
                        });

                        location.reload(); // Refresh window
                    },
                    error: function(xhr, status, error) {
                        // Handle error response
                        Swal.fire({
                            title: 'Error!',
                            text: xhr.responseJSON.error,
                            icon: 'error'
                        });
                    }
                });
            }
        });
    });
});

</script>
@endsection

