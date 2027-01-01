<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ReliefLink') — ReliefLink</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    @auth
    <nav class="navbar">
        <a class="brand" href="{{ route('dashboard') }}">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z" fill="rgba(255,255,255,0.18)"/>
                <path d="M12 5.5c1.8 1.9 4.5 4.6 4.5 7.3a4.5 4.5 0 1 1-9 0c0-2.7 2.7-5.4 4.5-7.3z" fill="#7dd3fc"/>
                <path d="M12 15.6a2.6 2.6 0 0 0 2.6-2.6c0-1-.8-2.2-2.6-4-1.8 1.8-2.6 3-2.6 4A2.6 2.6 0 0 0 12 15.6z" fill="#fff"/>
            </svg>
            ReliefLink
        </a>
        <div class="nav-links">
            @if(auth()->user()->isRequester())
                <a href="{{ route('requests.index') }}" class="{{ request()->routeIs('requests.*') ? 'active' : '' }}">My Requests</a>
            @elseif(auth()->user()->isProvider())
                <a href="{{ route('browse.index') }}" class="{{ request()->routeIs('browse.*') || request()->routeIs('requests.show') ? 'active' : '' }}">Browse Requests</a>
                <a href="{{ route('commitments.index') }}" class="{{ request()->routeIs('commitments.*') ? 'active' : '' }}">My Commitments</a>
            @elseif(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
                <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">Categories</a>
            @endif
            <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">Reports</a>
            <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">Profile</a>
        </div>
    </nav>
    @endauth

    @guest
    <div class="auth-page split">
    <div class="auth-visual">
        <div class="visual-badge">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 5.5c1.8 1.9 4.5 4.6 4.5 7.3a4.5 4.5 0 1 1-9 0c0-2.7 2.7-5.4 4.5-7.3z" fill="#7dd3fc"/>
            </svg>
            ReliefLink
        </div>
        <div class="visual-caption">
            <h2>Connecting flood-affected communities with relief providers.</h2>
            <p>Post what you need, commit to what you can deliver, and track every aid request from posting to fulfilment.</p>
        </div>
    </div>
    <div class="auth-form-side">
    @endguest

    <main class="{{ auth()->check() ? 'container' : '' }}" style="{{ auth()->guest() ? 'width:100%;' : '' }}">
        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    @guest
    </div>
    </div>
    @endguest
</body>
</html>
