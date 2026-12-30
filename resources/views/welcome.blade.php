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
                    <path d="M9 11l3 3L22 4"/>
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                </svg>
            </div>
            <h1 class="welcome-card__title">eVote</h1>
            <p class="welcome-card__subtitle">Enter your token number and PIN to begin.</p>

            @if (session('already_voted'))
                <div class="alert alert--info welcome-card__already-voted" role="alert">
                    <strong class="welcome-card__already-voted-title">Vote already submitted</strong>
                    <p class="welcome-card__already-voted-message">{{ $alreadyVotedMessage }}</p>
                </div>
            @elseif ($errors->any())
                <div class="alert alert--danger">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('vote.login') }}" class="welcome-card__form">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="ref_number">Token number</label>
                    <input type="text" name="ref_number" id="ref_number" class="form-control" value="{{ old('ref_number') }}" required autocomplete="off" placeholder="e.g. 1001">
                </div>
                <div class="form-group">
                    <label class="form-label" for="pin">PIN</label>
                    <input type="text" name="pin" id="pin" class="form-control welcome-card__pin-input" required autocomplete="off" placeholder="PIN" inputmode="numeric">
                </div>
                <button type="submit" class="btn btn--primary btn--block">Continue to ballot</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
