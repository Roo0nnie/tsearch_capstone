<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\UpdateSessionWithUserCode;
use App\Http\Middleware\CheckIfUserLoggedIn;
use App\Http\Middleware\SessionTimeout;
use App\Http\Middleware\SuperAdminVerified;
use App\Http\Middleware\AdminVerified;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRole;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware) {
        $middleware->use([
            UpdateSessionWithUserCode::class,
            SuperAdminVerified::class,
            AdminVerified::class,
        ]);

        // Signed-out visitors go to the login page that matches the area they asked for.
        $middleware->redirectGuestsTo(fn ($request) => match (true) {
            $request->is('admin/*', 'report/*') => route('login', ['userType' => 'admin']),
            $request->is('super_admin/*', 'superadmin/*') => route('login', ['userType' => 'superadmin']),
            $request->is('guest/account/*') => route('guest.account.login'),
            default => route('landing.page'),
        });

        $middleware->alias([
            'role' => EnsureRole::class,
            'permission' => EnsurePermission::class,
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
