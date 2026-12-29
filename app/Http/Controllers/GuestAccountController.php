<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GuestAccount;
use App\Models\DeletedUsers;
use App\Models\LogHistory;
use App\Models\Preference;
use App\Models\Rating;
use App\Models\SetDeleteDate;
use App\Models\MyLibrary;
use App\Models\Imrad;
use App\Models\MyThesis;
use App\Models\InvalidFaculty;
use App\Notifications\ConfirmGuestEmail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Intervention\Image\Facades\Image;


class GuestAccountController extends Controller
{

    public function landingPage()
    {
        // pupunta cya sa welcome page
        return view('welcome');
    }

    public function showLoginForm()
    {

        return view('auth.login');
    }

    public function login(Request $request)
    {
        //validate if and inpass na value is meron laman.
        $request->validate([
            'email' => 'required',
            'password' => 'required|min:6',
        ]);

        $errors = [];
        //kukunin first data sa guest_account na may kapareho sa input email.
        $user = GuestAccount::where('email', $request->email)->first();

        //if hindi parehas, failed email.
        if (!$user) {
            $errors['email'] = trans('auth.failed_email');
        } else {
            //if parehas, check the password. else password failed
            if (!Hash::check($request->password, $user->password)) {
                $errors['password'] = trans('auth.failed_password');
            } elseif ($user->action === 'deleted' || $user->account_status === 'blocked') {
                $errors['email'] = 'This account can no longer sign in.';
            } elseif ($user->awaiting_email_confirmation) {
                $errors['email'] = $this->sendConfirmation($user)
                    ? 'Confirm your email address first. We have sent you a new link.'
                    : 'Confirm your email address first. We could not send a new link, please try again later.';
            } else {

                if (Auth::guard('guest_account')->attempt(['email' => $request->email, 'password' => $request->password])) {

                    $this->deleteOtherSessions($user);
                    $request->session()->regenerate();

                    return redirect()->intended(route('guest.account.home'));
                }
                $errors['email'] = trans('auth.failed_email');
            }
        }

        if (!empty($errors)) {
            return back()->withErrors($errors)->withInput();
        }
    }

    protected function deleteOtherSessions(GuestAccount $user)
    {
        DB::table('sessions')
            ->where('user_code', $user->email)
            ->delete();
    }

    public function logout()
    {
        $user = Auth::guard('guest_account')->user();
        if (!$user) {
            return redirect()->route('guest.account.login')->with('error', 'Please log in to continue.');
        }

        $logHistoryCount = LogHistory::where('user_code', $user->user_code)
        ->whereNull('logout')
        ->count();

        if ($logHistoryCount > 1) {
            GuestAccount::where('user_code', $user->user_code)->update(['status' => 'Active']);
        } else {
            GuestAccount::where('user_code', $user->user_code)->update(['status' => 'Inactive']);
        }

        Auth::guard('guest_account')->logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect('/')->with('success', 'You have been logged out.');

    }

    public function showRegistrationForm()
    {
        return view('guestAccount.register');
    }

    public function register(Request $request)
    {
        $this->validator($request->all())->validate();

        $user = $this->create($request->all());

        if (!$this->sendConfirmation($user)) {
            // without the email the address could never be confirmed, so let them register again
            $user->delete();

            return back()->withErrors(['email' => 'Failed to send the confirmation email. Please try again.'])->withInput();
        }

        return redirect()->route('guest.account.login')
            ->with('status', 'Check your email and click the link to finish creating your account.');
    }

    public function confirmEmail(GuestAccount $account, string $hash)
    {
        abort_unless(hash_equals(sha1($account->email), $hash), 403);

        $account->update(['awaiting_email_confirmation' => false]);

        return redirect()->route('guest.account.login')->with('status', 'Email confirmed. You can sign in now.');
    }

    private function sendConfirmation(GuestAccount $account): bool
    {
        try {
            $account->notify(new ConfirmGuestEmail());

            return true;
        } catch (\Exception $e) {
            report($e);

            return false;
        }
    }

    protected function validator(array $data)
    {

        $domain = config('auth.registration_email_domain');

        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:guest_account',
                'regex:/@' . preg_quote(config('auth.registration_email_domain'), '/') . '$/i'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], ['email.regex' => "Please register with your @$domain email address."]);
    }

    public function createfromadmin() {
        return view('admin.admin_page.guest_account.guestAccountCreate');
    }

    public function storefromadmin(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:guest_account'],
            'phone' => ['nullable', 'string', 'max:255', 'unique:guest_account', 'regex:/^09\d{9}$/'],
            'bday' => ['required', 'date'],
            'type' => ['required', 'string'],
            // 'status' => ['required', 'string', 'in:Active,Deactive'],
            'status' => ['required', 'string'],
        ]);

        // Format the birthday date
        $BdayToPass = \Carbon\Carbon::createFromFormat('Y-m-d', $data['bday'])->format('Y-m-d');

        $password = $BdayToPass;
        $user_code = $this->generateUserCode();


        // Create the admin record
        $user = GuestAccount::create([
            'user_code' => $user_code,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?: null,
            'birthday' => $BdayToPass,
            'password' => Hash::make($password),
            'type' => $data['type'],
            'status' => $data['status'],
        ]);

        return redirect()->route('admin.guestAccount')->with('success', 'Added guest successfully.');
    }



    protected function create(array $data)
    {

        $user = GuestAccount::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            // never taken from the request; an admin can change the type afterwards
            'type' => 'student',
            'status' => 'Active',
            'awaiting_email_confirmation' => true,
        ]);

        $user->user_code = $this->generateUserCode();

        $user->save();

        return $user;
    }

    public function generateUserCode()
    {

        do {
            $randomNumber = mt_rand(100000, 999999);
            $user_code = '09' . $randomNumber;
        } while ($this->userCodeExists($user_code));

        return $user_code;
    }

    public static function userCodeExists($user_code)
    {
        return GuestAccount::where('user_code', $user_code)->exists();
    }

    public function verifyEmail($user_code) {

        $user = GuestAccount::where('user_code', $user_code)->first();

        if ($user) {

            $user->status = 'Active';
            $user->save();

            return redirect()->route('guest.account.home')->with('success', 'Email verified successfully!');
        }

        return redirect()->route('guest.account.login')->with('error', 'Invalid verification link.');
    }

    public function view(Request $request)
    {

        $filter_type = $request->input('filter_type');

        if ($filter_type === 'published') {
            $query = GuestAccount::query();

            $this->applyFilters($request, $query);

            $guestAccounts = $query->where('type', 'student')->get();

            return view('admin.admin_page.guest_account.guestAccount', compact('guestAccounts'));
        }

        $guestAccounts = GuestAccount::where('type', 'student')->get();
        return view('admin.admin_page.guest_account.guestAccount', compact('guestAccounts'));
    }

    public function facultyView(Request $request)
    {

        $filter_type = $request->input('filter_type');

        if ($filter_type === 'published') {
            $query = GuestAccount::query();

            $this->applyFilters($request, $query);

            $guestAccounts = $query->where('type', 'faculty')->get();

            return view('admin.admin_page.faculty.faculty', compact('guestAccounts'));
        }

        $guestAccounts = GuestAccount::where('type', 'faculty')->get();
        return view('admin.admin_page.faculty.faculty', compact('guestAccounts'));
    }

    public function changeToFaculty(Request $request)
    {
        $ids = $request->input('ids', []);

        if (!is_array($ids) || empty($ids)) {
            return response()->json(['message' => 'No items selected for archiving'], 400);
        }

        try {
            $files = GuestAccount::whereIn('id', $ids)->get();

            foreach ($files as $file) {
                $file->update([
                    'type' => 'faculty',
                ]);
            }

            return response()->json(['message' => 'Selected items archived successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error deleting items: ' . $e->getMessage()], 500);
        }
    }

    public function changeToStudent(Request $request)
    {
        $ids = $request->input('ids', []);

        if (!is_array($ids) || empty($ids)) {
            return response()->json(['message' => 'No items selected for archiving'], 400);
        }

        try {
            $files = GuestAccount::whereIn('id', $ids)->get();

            foreach ($files as $file) {
                $file->update([
                    'type' => 'student',
                ]);
            }

            return response()->json(['message' => 'Selected items archived successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error deleting items: ' . $e->getMessage()], 500);
        }
    }

    protected function applyFilters(Request $request, $query)
    {

        if($request->filled('status')) {
            $statuses = $request->input('status');
            $query->whereIn('status', $statuses);
        }
    }

    public function searchguestAccount(Request $request)
    {
        $query = $request->input('query_faculty');
        $users = GuestAccount::where('name', 'LIKE', "%{$query}%")
            ->orWhere('email', 'LIKE', "%{$query}%")
            ->orWhere('user_code', 'LIKE', "%{$query}%")
            ->orWhere('phone', 'LIKE', "%{$query}%")
            ->orWhere('birthday', 'LIKE', "%{$query}%")
            ->orWhere('status', 'LIKE', "%{$query}%")
            ->get();

        return response()->json($users);
    }

// User login using google api
public function googleLogin() {
    return Socialite::driver('google')->redirect();
}

public function callbackGoogle(Request $request) {
    $fail = fn (string $message) => redirect()->route('guest.account.login')->with('error', $message);

    try {
        $google = Socialite::driver('google')->user();
    } catch (\Exception $ex) {
        report($ex);

        return $fail('Google authentication failed. Please try again.');
    }

    $email = strtolower((string) $google->getEmail());
    $account = GuestAccount::where('email', $google->getEmail())->first();

    if ($account && $account->action === 'deleted') {
        return $fail('Your account has been deleted.');
    }

    if ($account && $account->account_status === 'blocked') {
        return $fail('Your account has been blocked due to multiple failed login attempts.');
    }

    if (!$account) {
        $domain = config('auth.registration_email_domain');

        if (!str_ends_with($email, '@' . $domain)) {
            return $fail("Please sign in with your @$domain email address.");
        }

        $userCode = $this->generateUserCode();

        $account = GuestAccount::create([
            'profile' => $this->saveGoogleAvatar($google->getAvatar(), $userCode),
            'name' => $google->getName(),
            'email' => $email,
            'type' => 'student',
            'user_code' => $userCode,
        ]);
    }

    if ($account->awaiting_email_confirmation) {
        // whoever registered this address never proved they own it, so their password must not survive
        $account->password = null;
        $account->awaiting_email_confirmation = false;
    }

    $account->google_id = $google->getId();
    $account->status = 'Active';
    $account->save();

    Auth::guard('guest_account')->login($account, true);
    $request->session()->regenerate();

    return redirect()->route('guest.account.home')->with('success', 'Welcome to our T-search Management System!');
}

/** The picture is a nicety: signing in must work without it. */
private function saveGoogleAvatar(?string $url, string $userCode): ?string
{
    try {
        $image = $url ? imagecreatefromstring(file_get_contents($url)) : false;

        if ($image === false) {
            return null;
        }

        $directory = public_path('assets/img/guest_profile');
        is_dir($directory) || mkdir($directory, 0755, true);

        $filename = time() . '_' . $userCode . '.png';
        imagepng($image, $directory . '/' . $filename);

        return $filename;
    } catch (\Exception $ex) {
        report($ex);

        return null;
    }
}

    public function destroy(Request $request) {

        $deleted_date = SetDeleteDate::first();
        $ids = $request->input('ids', []);

        if (!is_array($ids) || empty($ids)) {
            return response()->json(['message' => 'No items selected for deletion'], 400);
        }

        try {
            $users = GuestAccount::whereIn('id', $ids)->get();

            foreach ($users as $user) {
                $user->update([
                    'action' => 'deleted',
                    'deleted_time' => now(),
                    'delete_by' => auth()->user()->name,
                    'permanent_delete' => now()->addDays((int) $deleted_date->delete_date),
                ]);
            }

            return response()->json(['message' => 'Selected items deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error deleting items: ' . $e->getMessage()], 500);
        }
    }

    public function edit(GuestAccount $guestAccount)
    {
        return view('admin.admin_page.guest_account.guestAccountEdit', ['guestAccount' => $guestAccount]);
    }

    public function update(GuestAccount $guestAccount, Request $request)
    {
        // input field names must meet the required validation before storing into the database
        $data = $request->validate([
            'user_code' => 'required|string|max:255|unique:guest_account,user_code,' . $guestAccount->id .'|regex:/^09\d{6}$/',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:guest_account,email,' . $guestAccount->id,
            'phone' => 'nullable|unique:guest_account,phone,' . $guestAccount->id . '|regex:/^09\d{9}$/',
            'bday' => ['nullable', 'date'],
            'age' => 'nullable|integer|min:0',
            'gender' => 'nullable|in:male,female,other',
            'status' => 'required|string|in:active,blocked',
        ]);

        $guestAccount->user_code = $data['user_code'];
        $guestAccount->name = $data['name'];
        $guestAccount->email = $data['email'];
        $guestAccount->gender = $data['gender'] ?: 'other';
        $guestAccount->age = $data['age'] ?: null;
        $guestAccount->phone = $data['phone'] ?: null;
        $guestAccount->birthday = $data['bday'] ?: null;
        $guestAccount->account_status = $data['status'];

        $guestAccount->save();

        return redirect()->route('admin.guestAccount')->with('success', 'Guest updated successfully.');
    }

    public function userview(GuestAccount $guestAccount) {
        $logs = LogHistory::all();
        $userPreferences = Preference::where('user_code', $guestAccount->user_code)->first();

        $title_ratings = Rating::where('user_code', $guestAccount->user_code)
        ->with('imrad_metric.imrad')
        ->get();

        $saved = MyLibrary::with('imrad')
        ->where('user_code', $guestAccount->user_code)
        ->get();

        $myTheses = MyThesis::with('imrad')->where('user_code', $guestAccount->user_code)->get();
        $myThesesID = $myTheses->pluck('imrad_id')->toArray();

        $thesisFileList = Imrad::whereNotIn('id', $myThesesID)->get();

        $selectedAuthors = $userPreferences ? explode(',', $userPreferences->authors) : [];
        $selectedAdvisers = $userPreferences ? explode(',', $userPreferences->advisers) : [];
        $selectedDepartments = $userPreferences ? explode(',', $userPreferences->departments) : [];

        return view('admin.admin_page.guest_account.guestAccountView', compact('guestAccount', 'myTheses','logs','thesisFileList', 'selectedAuthors', 'selectedAdvisers', 'selectedDepartments', 'title_ratings', 'saved'));
    }

    public function mythesisdestroy($id)
    {
        $myThesis = MyThesis::findOrFail($id);

        if ($myThesis->delete()) {
            return redirect()->back()->with('success', 'File successfully removed.');
        }

        return redirect()->back()->with('error', 'Failed to unselect the thesis.');
    }


    public function storeSelectedThesis(Request $request)
    {

        try {
            $request->validate([
                'ids' => 'required|array',
                'user_code' => 'required|string',
                'user_type' => 'required|string',
            ]);

            // $validatedData = $request->validate([
            //     'ids' => 'required|array',
            //     'user_code' => 'required|string',
            //     'user_type' => 'required|string',
            // ]);

            // return response()->json([
            //     'message' => 'Validation successful',
            //     'data' => $validatedData
            // ], 200);

            foreach ($request->ids as $id) {
                MyThesis::create([
                    'user_code' => $request->user_code,
                    'user_type' => $request->user_type,
                    'imrad_id' => $id,
                ]);
            }

            return response()->json(['message' => 'Selected theses successfully stored.']);
        } catch (\Exception $e) {
            \Log::error('Error storing theses: ' . $e->getMessage());

            return response()->json(['message' => 'An error occurred while processing your request.'], 500);
        }
    }


}

