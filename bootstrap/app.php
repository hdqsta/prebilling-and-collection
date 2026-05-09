<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Configuration\Commands;
use Illuminate\Console\Scheduling\Schedule;
use App\Providers\BroadcastServiceProvider;
use App\Console\Commands\CheckDeadlines; // Pastikan ini ada

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withCommands([
        CheckDeadlines::class,
    ])
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('deadlines:check')->daily();
    })
    ->withProviders([
        BroadcastServiceProvider::class,
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();