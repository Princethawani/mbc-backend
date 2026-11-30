@extends('layouts.guest')

@section('title', 'Forgot password')

@section('content')
    <h4 class="mb-1">Forgot your password? 🔒</h4>
    <p class="text-muted mb-4">Enter your account email and we'll send you a link to set a new password.</p>

    @include('auth.partials.alerts')

    <form method="POST" action="{{ route('password.email') }}" id="forgot-password-form" class="mb-3">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <div class="input-group input-group-merge">
                <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                       value="{{ old('email') }}" placeholder="Enter your email" required autofocus autocomplete="username">
            </div>
        </div>
        <button type="submit" class="btn btn-brand w-100">Send reset link</button>
    </form>

    <div class="text-center">
        <a href="{{ route('login') }}" class="d-inline-flex align-items-center">
            <i class="bx bx-chevron-left bx-sm"></i>Back to sign in
        </a>
    </div>
@endsection
