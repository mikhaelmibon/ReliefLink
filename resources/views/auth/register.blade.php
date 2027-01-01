@extends('layouts.app')

@section('title', 'Register')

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
        <h1>Register</h1>
        <p class="muted auth-sub">Create a ReliefLink account</p>
    </div>

    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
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

        <div id="verification-doc-field" style="display: {{ old('role') === 'provider' ? 'block' : 'none' }};">
            <label for="verification_document">Verification document <span class="muted">(optional)</span></label>
            <input type="file" id="verification_document" name="verification_document" accept=".pdf,.jpg,.jpeg,.png">
            <span class="muted" style="display:block; margin-top:0.2rem; font-size:0.8rem;">SSM certificate, NGO registration or similar — PDF/JPG/PNG, max 2 MB. Helps the admin verify your organisation faster.</span>
            @error('verification_document') <span class="field-error">{{ $message }}</span> @enderror
        </div>

        <label for="password">Password (min. 8 characters)</label>
        <input type="password" id="password" name="password" required>
        @error('password') <span class="field-error">{{ $message }}</span> @enderror

        <label for="password_confirmation">Confirm password</label>
        <input type="password" id="password_confirmation" name="password_confirmation" required>

        <button type="submit" class="btn btn-primary btn-block">Register</button>
    </form>

    <p class="muted center">Already registered? <a href="{{ route('login') }}">Log in here</a></p>
</div>

<script>
document.querySelectorAll('input[name="role"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
        document.getElementById('verification-doc-field').style.display =
            this.value === 'provider' ? 'block' : 'none';
    });
});
</script>
@endsection
