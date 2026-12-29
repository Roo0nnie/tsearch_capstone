<?php

namespace Tests\Feature;

use App\Http\Controllers\ImradExportController;
use App\Http\Controllers\UserExportController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sdg_export_builds(): void
    {
        Excel::fake();

        app()->call([app(ImradExportController::class), 'downloadSDGExcel'], ['request' => Request::create('/')]);

        Excel::assertDownloaded('File.xlsx', fn ($export) => is_array($export->array()));
    }

    public function test_the_invalid_students_export_builds(): void
    {
        Excel::fake();

        app(UserExportController::class)->invalidUserExportExcel();

        Excel::assertDownloaded('user_invalid_pdf.xlsx', fn ($export) => $export->array() === []);
    }
}
