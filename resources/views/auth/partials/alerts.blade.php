{{-- Messages for the sign-in / password pages. Field errors are shown under their inputs too. --}}
@if (session('status'))
    <div class="alert alert-info d-flex align-items-start gap-2 py-2" role="status">
        <i class="bx bx-info-circle mt-1"></i><span>{{ session('status') }}</span>
    </div>
@endif

@if (session('msg'))
    <div class="alert alert-warning d-flex align-items-start gap-2 py-2" role="alert">
        <i class="bx bx-error mt-1"></i><span>{{ session('msg') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger d-flex align-items-start gap-2 py-2" role="alert">
        <i class="bx bx-error-circle mt-1"></i>
        <span>{{ $errors->first() }}</span>
    </div>
@endif
