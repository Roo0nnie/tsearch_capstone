<?php

namespace App\Services\Auth;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class BirthdayPassword
{
    private const GUARDS = ['admin', 'user', 'faculty', 'guest_account'];

    /** The signed-in account whose password is still its birthday, if any. */
    public static function accountNeedingChange(Request $request)
    {
        foreach (self::GUARDS as $guard) {
            $account = Auth::guard($guard)->user();

            // An admin finishes email verification first.
            if (!$account || !$account->birthday || ($guard === 'admin' && $account->verification_code)) {
                continue;
            }

            // Hashing is deliberately slow, so remember each password that already passed.
            $key = "password_checked.$guard";
            $fingerprint = hash('sha256', (string) $account->password);

            if ($request->session()->get($key) === $fingerprint) {
                continue;
            }

            if (self::matches($account, (string) $account->password)) {
                return $account;
            }

            $request->session()->put($key, $fingerprint);
        }

        return null;
    }

    public static function of($account): string
    {
        return Carbon::parse($account->birthday)->format('Y-m-d');
    }

    private static function matches($account, string $hash): bool
    {
        return $hash !== '' && Hash::check(self::of($account), $hash);
    }
}
