@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <h4 class="mb-1">Welcome back</h4>
    <p class="text-muted mb-4">Sign in to manage the MBC app.</p>

    @include('auth.partials.alerts')

    <form method="POST" action="{{ route('login') }}" id="login-form" class="mb-3" novalidate>
        @csrf

        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <div class="input-group input-group-merge">
                <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                       value="{{ old('email', session('email')) }}" placeholder="Enter your email"
                       required autofocus autocomplete="username">
            </div>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label class="form-label" for="password">Password</label>
                <a href="{{ route('password.request') }}" class="small">Forgot password?</a>
            </div>
            <div class="input-group input-group-merge">
                <span class="input-group-text"><i class="bx bx-lock-alt"></i></span>
                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                       placeholder="Your password" required autocomplete="current-password">
                <button type="button" class="input-group-text cursor-pointer js-toggle-password" aria-label="Show password" aria-pressed="false"><i class="bx bx-hide"></i></button>
            </div>
            <small class="text-muted d-none mt-1" id="capsWarning"><i class="bx bx-error-circle me-1"></i>Caps Lock is on</small>
        </div>

        <button type="submit" class="btn btn-brand w-100 mt-2" id="loginButton">
            <span class="spinner-border spinner-border-sm me-2 d-none" role="status" aria-hidden="true"></span>
            <span class="label">Sign in</span>
        </button>
    </form>

    <p class="auth-legal text-center mb-0 mt-4">
        Staff access only. Problems signing in? Contact your portal administrator or ICT team.
    </p>
@endsection

@section('script')
    <script>
        (function () {
            const form = document.getElementById('login-form');
            const button = document.getElementById('loginButton');
            const password = document.getElementById('password');
            const caps = document.getElementById('capsWarning');

            // Prevent double submits and show progress.
            form.addEventListener('submit', function (e) {
                if (!form.checkValidity()) {
                    e.preventDefault();
                    form.reportValidity();
                    return;
                }
                button.disabled = true;
                button.querySelector('.spinner-border').classList.remove('d-none');
                button.querySelector('.label').textContent = 'Signing in…';
            });

            // Show / hide password.
            document.querySelector('.js-toggle-password').addEventListener('click', function () {
                const show = password.type === 'password';
                password.type = show ? 'text' : 'password';
                this.querySelector('i').className = 'bx ' + (show ? 'bx-show' : 'bx-hide');
                this.setAttribute('aria-pressed', String(show));
                this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                password.focus();
            });

            // Warn when Caps Lock is on while typing the password.
            ['keyup', 'keydown'].forEach(evt => password.addEventListener(evt, e => {
                if (e.getModifierState) caps.classList.toggle('d-none', !e.getModifierState('CapsLock'));
            }));
            password.addEventListener('blur', () => caps.classList.add('d-none'));
        })();
    </script>
@endsection
