@extends('layouts.guest')

@section('title', 'Reset password')

@section('content')
    <h4 class="mb-1">Set a new password 🔑</h4>
    <p class="text-muted mb-4">For <span class="fw-semibold text-body">{{ $request->email }}</span></p>

    @include('auth.partials.alerts')

    <form method="POST" action="{{ route('password.update') }}" id="reset-password-form" class="mb-3">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <input type="hidden" name="email" value="{{ $request->email }}">

        <div class="mb-3 form-password-toggle">
            <label class="form-label" for="password">New password</label>
            <div class="input-group input-group-merge">
                <input type="password" id="password" class="form-control @error('password') is-invalid @enderror" name="password"
                       placeholder="At least 8 characters" required autofocus autocomplete="new-password" />
                <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
            </div>
        </div>
        <div class="mb-3 form-password-toggle">
            <label class="form-label" for="password_confirmation">Confirm password</label>
            <div class="input-group input-group-merge">
                <input type="password" id="password_confirmation" class="form-control" name="password_confirmation"
                       placeholder="Repeat the new password" required autocomplete="new-password" />
                <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
            </div>
        </div>
        <button type="submit" class="btn btn-brand w-100">Set new password</button>
    </form>

    <div class="text-center">
        <a href="{{ route('login') }}" class="d-inline-flex align-items-center">
            <i class="bx bx-chevron-left bx-sm"></i>Back to sign in
        </a>
    </div>
@endsection
