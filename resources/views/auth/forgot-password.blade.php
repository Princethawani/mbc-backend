@extends('layouts.guest')

@section('title', "JitBrains: Forgot Password Page")

@section('content')
    <form method="POST" action="{{ route('password.email') }}" id="forgot-password-form" name="forgot-password-form" class="mb-3">
        @csrf

        @include('layouts.status')

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email"  name="email" placeholder="Enter your email" autofocus>
        </div>
        <button type="submit" class="btn btn-warning d-grid w-100">Send Reset Link</button>
    </form>

    <div class="text-center">
        <a href="{{url('/login')}}" class="d-flex align-items-center justify-content-center">
            <i class="bx bx-chevron-left scaleX-n1-rtl bx-sm"></i>
            Back to login
        </a>
    </div>
@endsection


@section('script')
    <script src="{{asset('')}}cms//js/pages-auth.js"></script>
@endsection

