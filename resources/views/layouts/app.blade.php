<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ReliefLink') — ReliefLink</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    @auth
    <nav class="navbar">
        <a class="brand" href="{{ route('dashboard') }}">ReliefLink</a>
        <div class="nav-links">
            @if(auth()->user()->isRequester())
                <a href="{{ route('requests.index') }}">My Requests</a>
            @elseif(auth()->user()->isProvider())
                <a href="{{ route('browse.index') }}">Browse Requests</a>
                <a href="{{ route('commitments.index') }}">My Commitments</a>
            @elseif(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                <a href="{{ route('admin.categories.index') }}">Categories</a>
            @endif
            <a href="{{ route('reports.index') }}">Reports</a>
            <a href="{{ route('profile.edit') }}">Profile</a>
            <form method="POST" action="{{ route('logout') }}" class="inline-form">
                @csrf
                <button type="submit" class="link-button">Log out</button>
            </form>
        </div>
    </nav>
    @endauth

    <main class="container">
        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
