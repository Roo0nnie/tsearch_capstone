<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminVerified;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PICTURES = ['student_profile', 'admin_profile'];

    // null until setUp has listed the real files, so a failed setUp can never delete them.
    private ?array $existingPictures = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->existingPictures = $this->pictures();
    }

    protected function tearDown(): void
    {
        if ($this->existingPictures !== null) {
            array_map('unlink', array_diff($this->pictures(), $this->existingPictures));
        }

        parent::tearDown();
    }

    private function pictures(): array
    {
        return array_merge(...array_map(fn ($dir) => glob(public_path("assets/img/$dir/*")), self::PICTURES));
    }

    private function student(string $code = '21000001'): User
    {
        return User::forceCreate([
            'name' => 'Student', 'user_code' => $code, 'email' => "$code@test.local",
            'birthday' => '2000-01-01', 'password' => 'secret-password',
        ])->fresh();
    }

    private function admin(string $code): Admin
    {
        return Admin::forceCreate([
            'name' => 'Admin', 'user_code' => $code, 'email' => "$code@test.local",
            'birthday' => '1990-01-01', 'password' => 'secret-password', 'status' => 'active',
        ])->fresh();
    }

    private function profile(User $user, array $overrides = []): array
    {
        return $overrides + [
            'name' => $user->name, 'email' => $user->email, 'birthday' => '2000-01-01', 'gender' => 'other',
        ];
    }

    private function updateOwnProfile(User $user, array $data)
    {
        return $this->actingAs($user, 'user')
            ->put(route('home.update', ['user_code' => encrypt($user->user_code)]), $data);
    }

    public function test_a_script_cannot_be_uploaded_as_a_profile_picture(): void
    {
        $user = $this->student();
        $script = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');

        $this->updateOwnProfile($user, $this->profile($user, ['profile' => $script]))
            ->assertSessionHasErrors('profile');

        $this->assertNull($user->fresh()->profile);
        $this->assertSame($this->existingPictures, $this->pictures());
    }

    public function test_an_image_named_like_a_script_is_saved_as_an_image(): void
    {
        $user = $this->student();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $image = UploadedFile::fake()->createWithContent('photo.png', $png);

        $this->updateOwnProfile($user, $this->profile($user, ['profile' => $image]))->assertSessionHasNoErrors();

        $this->assertStringEndsWith('.png', $user->fresh()->profile);
    }

    public function test_a_user_cannot_change_their_user_code(): void
    {
        $user = $this->student();

        $this->updateOwnProfile($user, $this->profile($user, ['user_code' => '19000001', 'name' => 'Renamed']))
            ->assertSessionHasNoErrors();

        $this->assertSame('21000001', $user->fresh()->user_code);
        $this->assertSame('Renamed', $user->fresh()->name);
    }

    public function test_a_user_cannot_reach_another_account_through_the_url(): void
    {
        $user = $this->student();
        $admin = $this->admin('19000001');

        $this->actingAs($user, 'user')
            ->put(route('home.password.update', ['user_code' => encrypt($admin->user_code)]), [
                'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
            ])
            ->assertForbidden();

        $this->assertTrue(Hash::check('secret-password', $admin->fresh()->password));
    }

    public function test_an_admin_cannot_edit_another_admin(): void
    {
        $me = $this->admin('19000001');
        $other = $this->admin('19000002');

        $this->actingAs($me, 'admin')
            ->put(route('admin.profile.update', $other), ['name' => 'Taken', 'email' => 'mine@test.local'])
            ->assertForbidden();
        $this->actingAs($me, 'admin')->get(route('admin.profile', encrypt($other->id)))->assertForbidden();

        $this->assertSame('19000002@test.local', $other->fresh()->email);
    }

    public function test_own_profile_pages_still_open(): void
    {
        $user = $this->student();
        $this->actingAs($user, 'user')
            ->get(route('home.profile', ['user_code' => encrypt($user->user_code)]))
            ->assertOk()
            ->assertSee('home/profile/');

        $admin = $this->admin('19000001');
        $this->actingAs($admin, 'admin')->get(route('admin.profile', encrypt($admin->id)))->assertOk();
    }

    public function test_email_verification_links_must_be_signed(): void
    {
        $user = $this->student();

        $this->get(route('verify.email', ['user_code' => $user->user_code]))->assertForbidden();
        $this->assertNotSame('online', $user->fresh()->status);

        $this->get(URL::temporarySignedRoute('verify.email', now()->addDay(), ['user_code' => $user->user_code]))
            ->assertRedirect();
        $this->assertSame('online', $user->fresh()->status);
    }

    public function test_verification_code_attempts_are_limited(): void
    {
        $admin = $this->admin('19000001');
        $admin->forceFill(['verification_code' => '123456', 'verification_code_expires_at' => now()->addMinutes(3)])->save();
        // Global middleware runs before the session in real requests, but sees actingAs() users in tests.
        $this->withoutMiddleware(AdminVerified::class)->actingAs($admin, 'admin');

        foreach (range(1, 5) as $ignored) {
            $this->post(route('admin.verify.code'), ['verification_code' => '000000'])->assertStatus(302);
        }

        $this->post(route('admin.verify.code'), ['verification_code' => '123456'])->assertStatus(429);
    }
}
