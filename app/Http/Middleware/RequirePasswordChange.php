<?php

namespace App\Http\Middleware;

use App\Services\Auth\BirthdayPassword;
use Closure;
use Illuminate\Http\Request;

/** Keeps accounts that still use their birthday as password on the change-password page. */
class RequirePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        // Signing out, verifying and changing the password must stay reachable.
        if ($request->is('password/change', '*logout', 'login/*', 'verify-email/*', 'admin/reset/verification')) {
            return $next($request);
        }

        if (BirthdayPassword::accountNeedingChange($request)) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
