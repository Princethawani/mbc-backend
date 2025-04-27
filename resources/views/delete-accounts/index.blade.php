@extends('layouts.guest')

@section('title', "Mibawa: delete account Page")

@section('content')
    <form method="POST" action="{{ route('get-email') }}" id="forgot-password-form" name="forgot-password-form" class="mb-3">
        @csrf

        @include('layouts.status')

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

        <div class="mb-3">
            <label for="email" class="form-label">enter your Account Email Address</label>
            <input type="email" class="form-control" id="email"  name="email" placeholder="Enter your email" autofocus required>
        </div>
        <button type="submit" class="btn btn-warning d-grid w-100">Request Account Deletion</button>
    </form>

    <div class="text-center">

    </div>
@endsection


@section('script')
    <script src="{{asset('')}}cms//js/pages-auth.js"></script>
@endsection

