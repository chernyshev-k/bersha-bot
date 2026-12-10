<?php

namespace Tests\Feature;

use Google\Service\Sheets as GoogleSheets;
use Revolution\Google\Sheets\Facades\Sheets;
use SapientPro\ImageComparator\ImageComparator;
use Tests\TestCase;

class LaravelUpgradeTest extends TestCase
{
    public function test_application_runs_on_laravel_13(): void
    {
        $this->assertStringStartsWith('13.', app()->version());
        $this->get('/')->assertOk();
    }

    public function test_google_sheets_client_resolves_after_upgrade(): void
    {
        config(['google.service.enable' => false]);
        $this->assertInstanceOf(GoogleSheets::class, Sheets::getService());
    }

    public function test_image_comparison_remains_available(): void
    {
        $this->assertInstanceOf(ImageComparator::class, app(ImageComparator::class));
    }
}
