@extends('layouts.guest')

@section('title', "JitBrains: Reset Password Page")

@section('content')
    <h4 class="mb-2">Reset Password 🔒</h4>
    <p class="mb-4">for <span class="fw-bold">{{$request->email}}</span></p>

    <form method="POST" action="{{ route('password.update') }}" id="reset-password-form" name="reset-password-form" class="mb-3">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        @include('layouts.status')

        <input type="hidden" id="email" name="email" value="{{$request->email}}">

        <div class="mb-3 form-password-toggle">
            <label class="form-label" for="password">New Password</label>
            <div class="input-group input-group-merge">
                <input type="password" id="password" class="form-control" name="password" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" aria-describedby="password" />
                <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
            </div>
        </div>
        <div class="mb-3 form-password-toggle">
            <label class="form-label" for="password_confirmation">Confirm Password</label>
            <div class="input-group input-group-merge">
                <input type="password" id="password_confirmation" class="form-control" name="password_confirmation" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" aria-describedby="password" />
                <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
            </div>
        </div>
        <button type="submit" class="btn btn-primary d-grid w-100 mb-3">
            Set new password
        </button>
    </form>

    <div class="text-center">
        <a href="{{url('/login')}}" class="d-flex align-items-center justify-content-center">
            <i class="bx bx-chevron-left scaleX-n1-rtl bx-sm"></i>
            Go to login
        </a>
    </div>
@endsection


@section('script')
    <script src="{{asset('')}}cms//js/pages-auth.js"></script>
@endsection

