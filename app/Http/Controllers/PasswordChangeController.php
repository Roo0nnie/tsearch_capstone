<?php

namespace App\Http\Controllers;

use App\Services\Auth\BirthdayPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PasswordChangeController extends Controller
{
    public function edit(Request $request)
    {
        return BirthdayPassword::accountNeedingChange($request)
            ? view('auth.change_password')
            : redirect()->route('landing.page');
    }

    public function update(Request $request)
    {
        $account = BirthdayPassword::accountNeedingChange($request);

        if (!$account) {
            return redirect()->route('landing.page');
        }

        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed', 'not_in:' . BirthdayPassword::of($account)],
        ], ['password.not_in' => 'Your new password cannot be your birthday.']);

        $account->forceFill(['password' => Hash::make($request->password)])->save();

        return redirect()->route('landing.page')->with('success', 'Password has been changed.');
    }
}
