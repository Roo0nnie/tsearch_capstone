<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use App\Models\Admin;
use App\Models\SuperAdmin;
use App\Services\Auth\AccountLookup;


class ProfileController extends Controller
{
    private const PICTURE_RULES = 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048';

    public function __construct(private AccountLookup $accountLookup)
    {
    }

    public function view(Request $request, $user_code)
    {
        $user = $this->ownAccount($request, $user_code);

        return view('profile.profile', compact('user'));
    }

    public function update($user_code, Request $request)
    {
        $user = $this->ownAccount($request, $user_code);
        $profileDirectory = $this->accountLookup->profileDirectoryForCode((string) $user->user_code);

        if (!$profileDirectory) {
            return back()->withErrors(['error' => 'Invalid user_code']);
        }

        $table = $user->getTable();

        // user_code is deliberately not accepted: it identifies the account and is never self-service.
        $rules = [
            'name' => 'required|string|max:255',
            'age' => 'nullable|integer|min:0',
            'gender' => 'nullable|in:male,female,other',
            'email' => 'required|string|email|max:255|unique:' . $table . ',email,' . $user->id,
            'phone' => 'nullable|string|max:255|unique:' . $table . ',phone,' . $user->id . '|regex:/^09\d{9}$/',
            'profile' => self::PICTURE_RULES,
        ];

        if (str_starts_with((string) $user->user_code, '09')) {
            $rules['birthday'] = 'nullable|date|before_or_equal:' . now()->subYears(12)->format('Y-m-d');
        } else {
            $rules['birthday'] = 'required|date|before_or_equal:' . now()->subYears(12)->format('Y-m-d');
        }

        $data = $request->validate($rules);

        if ($request->hasFile('profile')) {
            $user->profile = $this->storePicture($request->file('profile'), $profileDirectory, (string) $user->user_code);
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        // Student and faculty tables have no age or gender columns.
        if (Schema::hasColumn($table, 'age')) {
            $user->age = ($data['age'] ?? null) ?: null;
            $user->gender = $data['gender'] ?? null;
        }
        $user->phone = ($data['phone'] ?? null) ?: null;
        $user->birthday = ($data['birthday'] ?? null) ?: null;

        $user->save();

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword($user_code, Request $request)
    {
        $user = $this->ownAccount($request, $user_code);

        $request->validate([
            'currpass' => ['required', function ($attribute, $value, $fail) use ($user) {
                if (!Hash::check($value, $user->password)) {
                    $fail('Current password is incorrect.');
                }
            }],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->password = $request['password'];
        $user->save();

        return redirect()->back()->with('success', 'Password has been changed');
    }

    public function currPass($user_code, Request $request)
    {
        $user = $this->ownAccount($request, $user_code);

        return response()->json(['valid' => Hash::check((string) $request->currPass, $user->password)]);
    }

    // Admin profile
    public function adminProfile($admin) {

        $admin = Admin::findOrFail(decrypt($admin));
        $this->ensureSelf($admin, 'admin');
        return view('admin.admin_profile', compact('admin'));
    }

    public function superadminProfile(SuperAdmin $superadmin) {
        $this->ensureSelf($superadmin, 'superadmin');

        return view('superadmin.superadmin_profile', compact('superadmin'));
    }

    public function adminProfileUpdate(Admin $admin, Request $request)
    {
        $this->ensureSelf($admin, 'admin');


        $model = new Admin();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'nullable|integer|min:0',
            'gender' => 'nullable|in:male,female,other',
            'email' => 'required|string|email|max:255|unique:' . $model->getTable() . ',email,' . $admin->id,
            'phone' => 'nullable|string|max:255|unique:' . $model->getTable() . ',phone,' . $admin->id . '|regex:/^09\d{9}$/',
            'birthday' => 'nullable|date|before_or_equal:' . now()->subYears(12)->format('Y-m-d'),
        ]);

        $admin->name = $data['name'];
        $admin->email = $data['email'];
        $admin->age = $data['age'] ?? null;
        $admin->gender = $data['gender'];
        $admin->phone = $data['phone'] ?? null;
        $admin->birthday = $data['birthday'] ?? null;

        $admin->save();

        return back()->with('success', 'Profile updated successfully.');
    }

    public function superadminProfileUpdate(SuperAdmin $superadmin, Request $request)
    {
        $this->ensureSelf($superadmin, 'superadmin');


        $model = new SuperAdmin();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:' . $model->getTable() . ',email,' . $superadmin->id,
        ]);

        $superadmin->name = $data['name'];
        $superadmin->email = $data['email'];
        $superadmin->save();

        return back()->with('success', 'Profile updated successfully.');
    }

    public function adminupdatePassword(Admin $admin, Request $request) {
        $this->ensureSelf($admin, 'admin');


        $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/',
                'confirmed',
            ],
        ]);

        if (Hash::check($request->currpass, $admin->password)) {

            $admin->password = Hash::make($request->password);
            $admin->save();

            return redirect()->back()->with('success', 'Password has been changed');
        } else {
            return back()->withErrors(['currpass' => 'Current password is incorrect.']);
        }

    }

    public function superadminupdatePassword(SuperAdmin $superadmin, Request $request) {
        $this->ensureSelf($superadmin, 'superadmin');


        $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/',
                'confirmed',
            ],
        ]);


        if (Hash::check($request->currpass, $superadmin->password)) {

            $superadmin->password = Hash::make($request->password);
            $superadmin->save();

            return redirect()->back()->with('success', 'Password has been changed');
        } else {
            return back()->withErrors(['currpass' => 'Current password is incorrect.']);
        }

    }

    public function profilePicture(Admin $admin,Request $request) {
        $this->ensureSelf($admin, 'admin');


        $request->validate(['profile' => self::PICTURE_RULES]);

        if ($request->hasFile('profile')) {
            $admin->profile = $this->storePicture($request->file('profile'), public_path('assets/img/admin_profile'), (string) $admin->user_code);
        }

        $admin->save();

        return back()->with('success', 'Profile Picture successfully updated.');
     }

     public function superadminprofilePicture(SuperAdmin $superadmin, Request $request) {
        $this->ensureSelf($superadmin, 'superadmin');


        $request->validate(['profile' => self::PICTURE_RULES]);

        if ($request->hasFile('profile')) {
            $superadmin->profile = $this->storePicture($request->file('profile'), public_path('assets/img/superadmin_profile'), (string) $superadmin->id);
        }

        $superadmin->save();

        return back()->with('success', 'Profile Picture successfully updated.');
     }

    /** The signed-in account, provided the URL refers to it. */
    private function ownAccount(Request $request, string $encryptedCode)
    {
        try {
            $code = (string) decrypt($encryptedCode);
        } catch (DecryptException) {
            abort(404);
        }

        $user = $request->user();

        abort_unless($user && (string) $user->user_code === $code, 403);

        return $user;
    }

    private function ensureSelf($account, string $guard): void
    {
        abort_unless($account->is(Auth::guard($guard)->user()), 403);
    }

    /** Save a validated picture under an extension taken from its contents, replacing older ones. */
    private function storePicture(UploadedFile $file, string $directory, string $owner): string
    {
        $owner = preg_replace('/[^A-Za-z0-9_-]/', '', $owner);
        $filename = time() . '_' . $owner . '.' . $file->extension();

        if ($owner !== '') {
            foreach (glob($directory . '/*_' . $owner . '.*') as $existingFile) {
                unlink($existingFile);
            }
        }

        $file->move($directory, $filename);

        return $filename;
    }
}
