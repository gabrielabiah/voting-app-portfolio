<!DOCTYPE html>
<html lang="en" data-theme="{{ $uiTheme ?? 'default' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'EC') — Voting</title>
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
            <a class="site-header__brand" href="{{ route('ec.dashboard') }}">EC</a>
            <a href="{{ route('ec.tokens.index') }}">Tokens</a>
            <a href="{{ route('ec.tokens.lookup') }}">Check token</a>
            <a href="{{ route('ec.voted-lists') }}">List of votes cast</a>
            <a href="{{ route('ec.results') }}">Results</a>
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
