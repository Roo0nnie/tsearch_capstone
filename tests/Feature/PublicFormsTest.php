<?php

namespace Tests\Feature;

use App\Mail\SendEmail;
use App\Models\Admin;
use App\Models\GuestAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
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
    }

    public function test_registration_needs_a_university_address(): void
    {
        $this->get(route('guest.account.register'))->assertOk()->assertDontSee('name="type"', false);

        $this->post(route('guest.account.register.submit'), $this->registration('someone@gmail.com'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('guest_account', 0);
    }

    public function test_demo_accounts_are_not_seeded_on_a_live_server(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('admins', 0);
        $this->assertDatabaseCount('super_admins', 0);
    }
}
