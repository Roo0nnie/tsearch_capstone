<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Mail\SendEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class SendEmailController extends Controller
{
    public function sendEmail(Request $request)
{
    $validated = $request->validate([
        'email' => 'required|email',
        'message' => 'required|string|max:2000',
        // only our own admins can receive mail, so the form cannot be used to mail strangers
        'admin_email' => ['required', 'email', Rule::exists('admins', 'email')->whereNull('action')],
    ]);

    $userEmail = $validated['email'];
    $userMessage = $validated['message'];
    $adminEmail = $validated['admin_email'];


    try {

        $data = [
            'message' => $userMessage,
            'user_email' => $userEmail,
        ];

        Mail::mailer('smtp')->to($adminEmail)->send(new SendEmail($data));

        return redirect()->back()->with('success', 'Email sent successfully!');

    } catch (\Exception $e) {
        return redirect()->back()->with('error', 'Failed to send. Try again.');
    }
}
}
