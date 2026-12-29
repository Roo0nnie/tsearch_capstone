<?php

namespace App\Http\Controllers\UserAuth;

use App\Http\Controllers\Controller;
use App\Notifications\CustomResetPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use App\Models\Admin;
use App\Models\GuestAccount;


class UserForgotPasswordController extends Controller
{
    public function showLinkRequestForm()
    {
        return view('auth.passwords.email');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required']);

        // this form is shared by the admin and guest sign-in pages
        $user = Admin::where('email', $request->email)->first()
            ?? GuestAccount::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'User not found.'])->withInput();
        }

        if ($user instanceof GuestAccount && ($user->action === 'deleted' || $user->account_status === 'blocked')) {
            return back()->withErrors(['email' => 'This account can no longer sign in.'])->withInput();
        }

        $token = app('auth.password.broker')->createToken($user);

        try {
            Notification::send($user, new CustomResetPassword($token, $user->user_code));
            return back()->with(['status' => 'Password reset link sent to your email address.']);
        } catch (\Exception $e) {
            report($e);

            return back()->withErrors(['email' => 'Failed to send the password reset link. Please try again.']);
        }
    }

    private function getModelClassForUserType($user_type)
    {
        switch ($user_type) {
            case 'users':
                return \App\Models\User::class;
            case 'faculties':
                return \App\Models\Faculty::class;
            case 'admins':
                return \App\Models\Admin::class;
            case 'guest_account':
                return \App\Models\GuestAccount::class;
            default:
                throw new \Exception('Invalid user type');
        }
    }
}
