
@extends('layouts.guest')

@section('title', env('APP_NAME')." Login")

@section('content')

    <form method="POST" action="{{ route('login') }}" id="login-form" name="login-form" class="mb-3">
        @csrf

        @include('layouts.status')

        <div class="mb-3">
            <label class="form-label" for="form-alignment-username" style="color: #fff;">Email</label>
            <input type="email" class="form-control" 
                   placeholder="Email" id="email" name="email" required="required" autofocus="autofocus" value="{{session('email')}}"/>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label class="form-label" for="password" style="color: #fff;">Password</label>
                <a href="{{ route('password.request') }}">
                    <small style="color: #fff;">Forgot Password?</small>
                </a>
            </div>

            <input type="password" class="form-control"
                   placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                   aria-describedby="form-alignment-password2" id="password" name="password" required="required" autocomplete="current-password"/>
        </div>
        <div class="mb-3" hidden>
            <label class="form-check m-0">
                 <input type="checkbox" class="form-check-input" id="remember_me" name="remember"/>
                 <span class="form-check-label">Remember me</span>
            </label>
        </div>
        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary" style="background-color: #02964D !important; border: 2px solid #02964D;">Login</button>
        </div>
    </form>
@endsection


@section('script')
    <script src="{{asset('')}}cms//js/pages-auth.js"></script>
@endsection
