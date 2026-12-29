<?php

namespace Tests\Feature;

use App\Mail\SendEmail;
use App\Models\Admin;
use App\Models\GuestAccount;
use App\Notifications\ConfirmGuestEmail;
use App\Notifications\CustomResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

class PublicFormsTest extends TestCase
{
    use RefreshDatabase;

    private function message(string $to): array
    {
        return ['email' => 'visitor@example.com', 'message' => 'Hello', 'admin_email' => $to];
    }

    public function test_the_contact_form_only_mails_admins(): void
    {
        Mail::fake();
        Admin::forceCreate(['name' => 'A', 'user_code' => '19000001', 'email' => 'librarian@test.local', 'password' => 'secret-password']);

        $this->post(route('guest.send.email'), $this->message('stranger@example.com'))->assertSessionHasErrors('admin_email');
        Mail::assertNothingSent();

        $this->post(route('guest.send.email'), $this->message('librarian@test.local'))->assertSessionHas('success');
        Mail::assertSent(SendEmail::class, fn ($mail) => $mail->hasTo('librarian@test.local'));
    }

    public function test_the_contact_form_is_rate_limited(): void
    {
        foreach (range(1, 3) as $ignored) {
            $this->post(route('guest.send.email'), [])->assertStatus(302);
        }

        $this->post(route('guest.send.email'), [])->assertStatus(429);
    }

    private function registration(string $email): array
    {
        return [
            'name' => 'New Student', 'email' => $email, 'password' => 'a-good-secret',
            'password_confirmation' => 'a-good-secret', 'type' => 'faculty', 'status' => 'Blocked',
        ];
    }

    public function test_registration_ignores_type_and_status_from_the_browser(): void
    {
        Notification::fake();

        $this->post(route('guest.account.register.submit'), $this->registration('new@sorsu.edu.ph'))
            ->assertRedirect(route('guest.account.login'));

        $account = GuestAccount::where('email', 'new@sorsu.edu.ph')->firstOrFail();
        $this->assertSame(['student', 'Active'], [$account->type, $account->status]);
        Notification::assertSentTo($account, ConfirmGuestEmail::class);
    }

    public function test_a_new_account_cannot_sign_in_until_the_email_is_confirmed(): void
    {
        Notification::fake();
        $this->post(route('guest.account.register.submit'), $this->registration('new@sorsu.edu.ph'));
        $account = GuestAccount::where('email', 'new@sorsu.edu.ph')->firstOrFail();
        $credentials = ['email' => $account->email, 'password' => 'a-good-secret'];

        $this->post(route('guest.account.login.submit'), $credentials)->assertSessionHasErrors('email');
        $this->assertGuest('guest_account');

        $this->get(route('guest.account.confirm', [$account->id, sha1($account->email)]))->assertForbidden();
        $this->get(ConfirmGuestEmail::link($account))->assertRedirect(route('guest.account.login'));

        $this->post(route('guest.account.login.submit'), $credentials)->assertRedirect(route('guest.account.home'));
        $this->assertAuthenticatedAs($account->fresh(), 'guest_account');
    }

    private function signInWithGoogle(string $email)
    {
        $google = (new \Laravel\Socialite\Two\User())->map(['id' => 'g-1', 'name' => 'Student', 'email' => $email]);
        Socialite::shouldReceive('driver->user')->andReturn($google);

        return $this->get('guest/auth/google/call-back');
    }

    public function test_google_sign_in_only_creates_university_accounts(): void
    {
        $this->signInWithGoogle('someone@gmail.com')->assertRedirect(route('guest.account.login'));
        $this->assertDatabaseCount('guest_account', 0);
        $this->assertGuest('guest_account');
    }

    public function test_google_sign_in_accepts_the_university_domain(): void
    {
        $this->signInWithGoogle('Student@SorSU.edu.ph')->assertRedirect(route('guest.account.home'));
        $this->assertDatabaseHas('guest_account', ['email' => 'student@sorsu.edu.ph', 'awaiting_email_confirmation' => false]);
        $this->assertAuthenticated('guest_account');
    }

    public function test_google_sign_in_discards_an_unconfirmed_password(): void
    {
        Notification::fake();
        $this->post(route('guest.account.register.submit'), $this->registration('new@sorsu.edu.ph'));

        $this->signInWithGoogle('new@sorsu.edu.ph')->assertRedirect(route('guest.account.home'));

        $this->assertNull(GuestAccount::firstOrFail()->password);
    }

    public function test_registration_needs_a_university_address(): void
    {
        $this->get(route('guest.account.register'))->assertOk()->assertDontSee('name="type"', false);

        $this->post(route('guest.account.register.submit'), $this->registration('someone@gmail.com'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('guest_account', 0);
    }

    public function test_a_guest_can_reset_a_forgotten_password(): void
    {
        Notification::fake();
        $this->post(route('guest.account.register.submit'), $this->registration('new@sorsu.edu.ph'));
        $account = GuestAccount::firstOrFail();

        $this->post(route('password.email'), ['email' => $account->email])->assertSessionHas('status');

        $token = '';
        Notification::assertSentTo($account, CustomResetPassword::class, function ($mail) use (&$token) {
            $token = $mail->token;

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $account->email, 'user_code' => $account->user_code,
            'password' => 'another-secret', 'password_confirmation' => 'another-secret',
        ])->assertRedirect(route('guest.account.home'));

        $this->assertTrue(Hash::check('another-secret', $account->fresh()->password));
        $this->assertFalse($account->fresh()->awaiting_email_confirmation);
        $this->assertAuthenticated('guest_account');
    }

    public function test_a_blocked_guest_gets_no_reset_link(): void
    {
        Notification::fake();
        $account = GuestAccount::create(['name' => 'B', 'email' => 'b@sorsu.edu.ph', 'account_status' => 'blocked']);

        $this->post(route('password.email'), ['email' => $account->email])->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_demo_accounts_are_not_seeded_on_a_live_server(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('admins', 0);
        $this->assertDatabaseCount('super_admins', 0);
    }
}
