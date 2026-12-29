<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\GuestAccount;
use App\Models\Imrad;
use App\Models\InvalidAdmin;
use App\Models\SetDeleteDate;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = 'hardening-test.pdf';

    protected function tearDown(): void
    {
        @unlink(storage_path('app/pdf/' . self::PDF));

        parent::tearDown();
    }

    private function admin(string $password = 'secret-password'): Admin
    {
        return Admin::forceCreate([
            'name' => 'Admin', 'user_code' => '19000001', 'email' => 'admin@test.local',
            'birthday' => '1990-05-04', 'password' => $password, 'status' => 'active',
        ])->fresh();
    }

    private function student(): User
    {
        return User::forceCreate([
            'name' => 'Student', 'user_code' => '21000001', 'email' => 's@test.local',
            'birthday' => '2000-01-01', 'password' => 'secret-password',
        ])->fresh();
    }

    public function test_a_birthday_password_must_be_changed_before_anything_else(): void
    {
        $admin = $this->admin('1990-05-04');

        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertRedirect(route('password.change'));
        $this->get(route('password.change'))->assertOk();

        $this->put(route('password.change.update'), ['password' => '1990-05-04', 'password_confirmation' => '1990-05-04'])
            ->assertSessionHasErrors('password');

        $this->put(route('password.change.update'), ['password' => 'a-better-secret', 'password_confirmation' => 'a-better-secret'])
            ->assertRedirect(route('landing.page'));

        $this->assertTrue(Hash::check('a-better-secret', $admin->fresh()->password));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_thesis_files_are_only_sent_to_signed_in_accounts(): void
    {
        is_dir(Imrad::pdfDirectory()) || mkdir(Imrad::pdfDirectory(), 0755, true);
        file_put_contents(Imrad::pdfDirectory() . self::PDF, '%PDF-1.4 test');

        $this->get('/assets/pdf/' . self::PDF)->assertRedirect(route('guest.account.login'));

        $guest = GuestAccount::forceCreate(['name' => 'G', 'user_code' => '09000001', 'email' => 'g@test.local', 'password' => 'secret-password']);
        $this->actingAs($guest->fresh(), 'guest_account')->get('/assets/pdf/' . self::PDF)->assertOk();
        $this->get('/assets/pdf/..%2F..%2F.env')->assertNotFound();
    }

    public function test_deleted_students_are_kept_for_the_configured_number_of_days(): void
    {
        SetDeleteDate::forceCreate(['delete_date' => 12]);
        $student = $this->student();
        $this->freezeSecond();

        $this->actingAs($this->admin(), 'admin')->delete(route('admin.user.delete', $student))->assertRedirect();

        $this->assertSame(now()->addDays(12)->toDateTimeString(),
            (string) DB::table('deleted_users')->value('permanent_delete'));
    }

    public function test_changing_a_password_needs_the_current_one(): void
    {
        $student = $this->student();
        $url = route('home.password.update', ['user_code' => encrypt($student->user_code)]);
        $new = ['password' => 'a-better-secret', 'password_confirmation' => 'a-better-secret'];

        $this->actingAs($student, 'user')->put($url, $new + ['currpass' => 'wrong'])->assertSessionHasErrors('currpass');
        $this->assertTrue(Hash::check('secret-password', $student->fresh()->password));

        $this->put($url, $new + ['currpass' => 'secret-password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('a-better-secret', $student->fresh()->password));
    }

    public function test_a_super_admin_can_fix_an_imported_admin(): void
    {
        $super = SuperAdmin::forceCreate(['name' => 'S', 'email' => 'super@test.local', 'password' => 'secret-password']);
        $row = InvalidAdmin::forceCreate([
            'name' => 'Imported', 'user_code' => '19000002', 'email' => 'i@test.local',
            'type' => 'admin', 'status' => 'Active', 'error_message' => 'Birthday is required.',
        ]);
        $this->actingAs($super->fresh(), 'superadmin');

        $this->get(route('super_admin.admin'))->assertOk()->assertSee('Birthday is required.');
        $this->get(route('super_admin.invalidadmin.edit', $row))->assertOk();
        $this->put(route('super_admin.invalidadmin.update', $row), [
            'user_code' => '19000002', 'name' => 'Imported', 'email' => 'i@test.local',
            'bday' => '1991-02-03', 'type' => 'admin', 'status' => 'Active',
        ])->assertRedirect(route('super_admin.admin'));

        $this->assertDatabaseHas('admins', ['email' => 'i@test.local']);
        $this->assertDatabaseCount('invalid_admins', 0);
    }

    public function test_search_boxes_still_accept_an_empty_query(): void
    {
        $this->actingAs($this->admin(), 'admin');

        foreach (['admin.user.search', 'admin.invaliduser.search', 'admin.faculty.search', 'admin.invalidfaculty.search',
            'admin.guestAccount.search', 'admin.imrad.search', 'admin.temp.search', 'admin.archive.search'] as $route) {
            $this->post(route($route), ['query' => '', 'query_faculty' => ''])->assertOk();
        }
    }
}
