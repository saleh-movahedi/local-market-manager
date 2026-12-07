<?php

namespace Tests;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
        $this->artisan('vendor:publish', ['--provider' => 'Spatie\Permission\PermissionServiceProvider', '--tag' => 'permission-migrations', '--force' => true]);
        $this->artisan('migrate', ['--force' => true]);

        // Ensure Filament panel routes are registered in tests
        // The routes/filament-admin.php must be loaded after Filament panels are registered
        // We do this in setUp to ensure routes are available before any test runs
        if (Filament::getPanels()) {
            require base_path('routes/filament-admin.php');
        }
    }
}