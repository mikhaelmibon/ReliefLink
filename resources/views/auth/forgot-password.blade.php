@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
<div class="auth-card">
    <div class="auth-brand">
        <span class="logo-mark">
            <svg width="46" height="46" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="11" fill="#0c4a6e"/>
                <path d="M12 5.5c1.8 1.9 4.5 4.6 4.5 7.3a4.5 4.5 0 1 1-9 0c0-2.7 2.7-5.4 4.5-7.3z" fill="#7dd3fc"/>
                <path d="M12 15.6a2.6 2.6 0 0 0 2.6-2.6c0-1-.8-2.2-2.6-4-1.8 1.8-2.6 3-2.6 4A2.6 2.6 0 0 0 12 15.6z" fill="#fff"/>
            </svg>
        </span>
        <h1>Forgot password</h1>
        <p class="muted auth-sub">Enter your email and we will send you a reset link</p>
    </div>

    @if(session('status'))
    <div class="alert alert-success auth-alert" role="alert">
        <div>{{ session('status') }}</div>
    </div>
    @endif

    @if(session('dev_reset_url'))
    <div class="alert auth-alert dev-reset-box" role="note">
        <div>
            <strong>Development mode</strong> — no real mail server is configured, so here is the reset link directly:
            <a href="{{ session('dev_reset_url') }}" class="dev-reset-link">Reset password for this account</a>
        </div>
    </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <label for="email">Email address</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email') <span class="field-error">{{ $message }}</span> @enderror

        <button type="submit" class="btn btn-primary btn-block">Send reset link</button>
    </form>

    <p class="muted center">Remembered it? <a href="{{ route('login') }}">Back to login</a></p>
</div>
@endsection
