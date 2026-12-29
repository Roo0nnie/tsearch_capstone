<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ArchiveDate;
use App\Models\Imrad;
use App\Models\SetDeleteDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetentionTest extends TestCase
{
    use RefreshDatabase;

    private function thesis(int $ageInYears): Imrad
    {
        return Imrad::forceCreate([
            'title' => "Thesis $ageInYears", 'author' => 'A', 'department' => 'D', 'abstract' => 'x',
            'publication_date' => '2020', 'created_at' => now()->subYears($ageInYears)->subDay(),
        ]);
    }

    public function test_auto_archive_uses_the_configured_number_of_years(): void
    {
        ArchiveDate::forceCreate(['archive_date' => 3]);
        $old = $this->thesis(3);
        $recent = $this->thesis(2);

        $this->artisan('data:auto-archive')->assertSuccessful();

        $this->assertSame('archive', $old->fresh()->status);
        $this->assertSame('published', $recent->fresh()->status);
    }

    public function test_auto_archive_does_nothing_without_a_period(): void
    {
        $old = $this->thesis(10);

        $this->artisan('data:auto-archive')->assertSuccessful();

        $this->assertSame('published', $old->fresh()->status);
    }

    public function test_a_deleted_thesis_is_kept_for_the_configured_number_of_days(): void
    {
        SetDeleteDate::forceCreate(['delete_date' => 25]);
        $thesis = $this->thesis(1);
        $admin = Admin::forceCreate([
            'name' => 'Admin', 'user_code' => '19000001', 'email' => 'a@test.local',
            'password' => 'secret-password', 'status' => 'active',
        ]);

        $this->freezeSecond();
        $this->actingAs($admin, 'admin')->delete(route('admin.imrad.delete', $thesis))->assertRedirect();

        $this->assertSame(
            now()->addDays(25)->toDateTimeString(),
            (string) $thesis->fresh()->permanent_delete,
        );
    }
}
