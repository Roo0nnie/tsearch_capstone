<?php

namespace App\Http\Controllers;

use App\Models\Imrad;
use Illuminate\Support\Facades\Auth;

/** Thesis PDFs live outside the public folder and are only sent to signed-in accounts. */
class ThesisFileController extends Controller
{
    public function show(string $file)
    {
        $signedIn = collect(['user', 'faculty', 'guest_account', 'admin', 'superadmin'])
            ->contains(fn ($guard) => Auth::guard($guard)->check());

        if (!$signedIn) {
            return redirect()->guest(route('guest.account.login'));
        }

        $path = Imrad::pdfDirectory() . basename($file);

        abort_unless(str_ends_with(strtolower($file), '.pdf') && is_file($path), 404);

        return response()->file($path);
    }
}
