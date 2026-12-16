@extends('layouts.app')

@section('title', 'Register')

@section('content')
<div class="auth-card">
    <h1>Register</h1>
    <p class="muted">Create a ReliefLink account</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <label for="organization_name">Organisation / household name</label>
        <input type="text" id="organization_name" name="organization_name" value="{{ old('organization_name') }}" required autofocus>
        @error('organization_name') <span class="field-error">{{ $message }}</span> @enderror

        <label for="email">Email address</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required>
        @error('email') <span class="field-error">{{ $message }}</span> @enderror

        <label for="phone_number">Phone number</label>
        <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number') }}" required>
        @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror

        <fieldset class="role-picker">
            <legend>I am registering as a…</legend>
            <label class="radio-card">
                <input type="radio" name="role" value="requester" {{ old('role', 'requester') === 'requester' ? 'checked' : '' }}>
                <strong>Aid requester</strong>
                <span class="muted">Post requests for flood-affected communities</span>
            </label>
            <label class="radio-card">
                <input type="radio" name="role" value="provider" {{ old('role') === 'provider' ? 'checked' : '' }}>
                <strong>Relief provider</strong>
                <span class="muted">Fulfil requests as an NGO or donor group (requires admin verification)</span>
            </label>
        </fieldset>
        @error('role') <span class="field-error">{{ $message }}</span> @enderror

        <label for="password">Password (min. 8 characters)</label>
        <input type="password" id="password" name="password" required>
        @error('password') <span class="field-error">{{ $message }}</span> @enderror

        <label for="password_confirmation">Confirm password</label>
        <input type="password" id="password_confirmation" name="password_confirmation" required>

        <button type="submit" class="btn btn-primary btn-block">Register</button>
    </form>

    <p class="muted center">Already registered? <a href="{{ route('login') }}">Log in here</a></p>
</div>
@endsection
