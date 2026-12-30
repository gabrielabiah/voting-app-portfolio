<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureVoter;
use App\Http\Middleware\EnsureVotingOpen;
use App\Http\Middleware\ForceHttps;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            ForceHttps::class,
        ]);

        $middleware->alias([
            'role' => EnsureRole::class,
            'voter' => EnsureVoter::class,
            'voting.open' => EnsureVotingOpen::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
