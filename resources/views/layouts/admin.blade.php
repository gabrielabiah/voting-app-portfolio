<!DOCTYPE html>
<html lang="en" data-theme="{{ $uiTheme ?? 'default' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') — Voting</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
@php
    $totalVoted = \App\Models\Voter::where('has_voted', true)->count();
@endphp
<header class="site-header no-print">
    <div class="container site-header__inner">
        <nav class="site-header__nav">
            <a class="site-header__brand" href="{{ route('admin.dashboard') }}">Admin</a>
            <a href="{{ route('admin.positions.index') }}">Positions</a>
            <a href="{{ route('admin.candidates.index') }}">Candidates</a>
            <a href="{{ route('admin.tokens.index') }}">Tokens</a>
            <a href="{{ route('admin.tokens.lookup') }}">Check token</a>
            <a href="{{ route('admin.results') }}">Results</a>
            <a href="{{ route('admin.voted-list') }}">Voted list</a>
            <a href="{{ route('admin.configuration.index') }}" class="site-header__icon-link" aria-label="Settings" title="Settings">
                <svg class="site-header__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"></path>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"></path>
                </svg>
            </a>
        </nav>
        <div class="site-header__meta">
            <span>Voted: <strong>{{ number_format($totalVoted) }}</strong></span>
            <form action="{{ route('logout') }}" method="post">@csrf
                <button type="submit" class="btn btn--danger btn--sm">Logout</button>
            </form>
        </div>
    </div>
</header>
<main class="site-main">
    <div class="container">
        @if (session('status'))
            <div class="alert alert--success">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert--danger">{{ session('error') }}</div>
        @endif
        @yield('content')
    </div>
</main>
@stack('scripts')
</body>
</html>
