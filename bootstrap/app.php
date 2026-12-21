<?php

use App\Console\Commands\UpdateIsRentedCommand;
use App\Http\Middleware\OnlyBorrower;
use App\Http\Middleware\OnlyGovernment;
use App\Http\Middleware\OnlyGuest;
use App\Http\Middleware\OnlyLender;
use App\Http\Middleware\OnlySuperadmin;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'only_superadmin' => OnlySuperadmin::class,
            'only_borrower' => OnlyBorrower::class,
            'only_government' => OnlyGovernment::class,
            'only_lender' => OnlyLender::class,
            'only_guest' => OnlyGuest::class,
        ]);
    })
    ->withCommands([
        UpdateIsRentedCommand::class,
    ])
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('app:update-is-rented-command')->everyMinute();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Keep Laravel's default exception handler binding registered.
    })
    ->create();
