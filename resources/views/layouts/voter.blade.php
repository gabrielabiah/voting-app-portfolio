<!DOCTYPE html>
<html lang="en" data-theme="{{ $uiTheme ?? 'default' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Vote')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="voter-body voter-fullscreen" @include('partials.voter-keepalive')>
<header class="site-header no-print">
    <div class="container site-header__inner">
        <span class="site-header__brand">Church voting</span>
    </div>
</header>
<main class="site-main">
    <div class="container">
        @yield('content')
    </div>
</main>
@stack('scripts')
</body>
</html>
