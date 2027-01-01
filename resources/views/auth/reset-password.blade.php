@extends('layouts.app')

@section('title', 'Reset password')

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
        <h1>Reset password</h1>
        <p class="muted auth-sub">Choose a new password for your account</p>
    </div>

    @error('email')
    <div class="alert alert-error auth-alert" role="alert">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 8v4.5M12 16v.5"/>
        </svg>
        <div>{{ $message }}</div>
    </div>
    @enderror

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <label for="email">Email address</label>
        <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required>

        <label for="password">New password (min. 8 characters)</label>
        <input type="password" id="password" name="password" required autofocus>
        @error('password') <span class="field-error">{{ $message }}</span> @enderror

        <label for="password_confirmation">Confirm new password</label>
        <input type="password" id="password_confirmation" name="password_confirmation" required>

        <button type="submit" class="btn btn-primary btn-block">Reset password</button>
    </form>
</div>
@endsection
