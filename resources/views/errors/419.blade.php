<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $uiTheme ?? 'default' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Session expired — {{ config('app.name', 'Voting') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="home-body voter-fullscreen">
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
            <h1 class="welcome-card__title">Session expired</h1>
            <p class="welcome-card__subtitle">This page was inactive for a while, so the secure connection ended.</p>

            <div class="alert alert--info welcome-card__already-voted" role="alert">
                <p class="welcome-card__already-voted-message mb-0">
                    Reload the page to continue. If you were about to vote, your token has not been used — enter your token and PIN again after refreshing.
                </p>
            </div>

            <button type="button" class="btn btn--primary btn--block" onclick="window.location.reload()">
                Reload page
            </button>
        </div>
    </div>
</div>
</body>
</html>
