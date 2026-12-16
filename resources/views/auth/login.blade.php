@extends('layouts.app')

@section('title', 'Log in')

@section('content')
<div class="auth-card">
    <h1>ReliefLink</h1>
    <p class="muted">Flood relief aid coordination — sign in to continue</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <label for="email">Email address</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email') <span class="field-error">{{ $message }}</span> @enderror

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
        @error('password') <span class="field-error">{{ $message }}</span> @enderror

        <label class="checkbox-row">
            <input type="checkbox" name="remember"> Remember me
        </label>

        <button type="submit" class="btn btn-primary btn-block">Log in</button>
    </form>

    <p class="muted center">No account yet? <a href="{{ route('register') }}">Register here</a></p>
</div>
@endsection
