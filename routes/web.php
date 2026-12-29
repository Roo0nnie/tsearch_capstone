<?php

use Illuminate\Support\Facades\Route;

$routes = [
    __DIR__ . '/web/superadmin.php',
    __DIR__ . '/web/public.php',
    __DIR__ . '/web/student.php',
    __DIR__ . '/web/faculty.php',
    __DIR__ . '/web/guest-account.php',
    __DIR__ . '/web/admin.php',
];

foreach ($routes as $routeFile) {
    require $routeFile;
}
Route::get('assets/pdf/{file}', [\App\Http\Controllers\ThesisFileController::class, 'show'])->name('thesis.file');

Route::get('password/change', [\App\Http\Controllers\PasswordChangeController::class, 'edit'])->name('password.change');
Route::put('password/change', [\App\Http\Controllers\PasswordChangeController::class, 'update'])
    ->middleware('throttle:10,1,password-change')->name('password.change.update');
