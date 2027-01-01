@extends('layouts.app')

@section('title', 'Profile')

@section('content')
<h1>My Profile</h1>
<p class="muted">
    Role: <span class="badge badge-role">{{ ucfirst($user->role) }}</span>
    Account: <span class="badge badge-{{ strtolower($user->account_status) }}">{{ $user->account_status }}</span>
</p>

<div class="card">
    <h2>Profile details</h2>
    <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PATCH')

        <label for="organization_name">Organisation / household name</label>
        <input type="text" id="organization_name" name="organization_name" value="{{ old('organization_name', $user->organization_name) }}" required>
        @error('organization_name') <span class="field-error">{{ $message }}</span> @enderror

        <label for="email">Email address</label>
        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
        @error('email') <span class="field-error">{{ $message }}</span> @enderror

        <label for="phone_number">Phone number</label>
        <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" required>
        @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror

        <button type="submit" class="btn btn-primary">Save details</button>
    </form>
</div>

<div class="card">
    <h2>Change password</h2>
    <form method="POST" action="{{ route('profile.password') }}">
        @csrf
        @method('PATCH')

        <label for="current_password">Current password</label>
        <input type="password" id="current_password" name="current_password" required>
        @error('current_password') <span class="field-error">{{ $message }}</span> @enderror

        <label for="password">New password (min. 8 characters)</label>
        <input type="password" id="password" name="password" required>
        @error('password') <span class="field-error">{{ $message }}</span> @enderror

        <label for="password_confirmation">Confirm new password</label>
        <input type="password" id="password_confirmation" name="password_confirmation" required>

        <button type="submit" class="btn btn-primary">Change password</button>
    </form>
</div>

<div class="card logout-card">
    <h2>Session</h2>
    <p class="muted">Signed in as <strong>{{ $user->email }}</strong>.</p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-danger">Log out</button>
    </form>
</div>
@endsection
