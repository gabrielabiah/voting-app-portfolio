<!DOCTYPE html>
<html lang="en" data-theme="{{ $uiTheme ?? 'default' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff login</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <h1>Staff login</h1>
        <p class="text-muted text-center mb-4">Administrator or election commission</p>
        @if ($errors->any())
            <div class="alert alert--danger">{{ $errors->first() }}</div>
        @endif
        <form method="post" action="{{ route('login') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input type="text" name="username" id="username" class="form-control" value="{{ old('username') }}" required autofocus autocomplete="username">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" name="password" id="password" class="form-control" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn--primary btn--block">Sign in</button>
        </form>
        <p class="text-center text-muted mt-4 mb-0" style="font-size: 0.875rem;">
            <a href="{{ route('vote.login') }}">Voter login</a>
        </p>
    </div>
</div>
</body>
</html>
