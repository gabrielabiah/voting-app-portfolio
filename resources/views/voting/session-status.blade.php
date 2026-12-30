<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $uiTheme ?? 'default' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Voting') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="home-body voter-fullscreen" @include('partials.voter-keepalive')>
<div class="auth-page">
    <div class="welcome-card">
        <div class="welcome-card__accent" aria-hidden="true"></div>
        <div class="welcome-card__body">
            <div class="welcome-card__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M12 8v4"/>
                    <path d="M12 16h.01"/>
                </svg>
            </div>
            <h1 class="welcome-card__title">eVote</h1>

            @if ($votingStatus === \App\Models\ElectionSetting::VOTING_CLOSED)
                <p class="voter-session-status__message">Sorry, the voting session has been closed.</p>
            @else
                <p class="voter-session-status__message">Voting is not active at the moment. Please check back when the election officials open the session.</p>
            @endif
        </div>
    </div>
</div>
</body>
</html>
