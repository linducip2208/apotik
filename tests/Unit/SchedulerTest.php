<?php

namespace Tests\Unit;

use Tests\TestCase;

class SchedulerTest extends TestCase
{
    public function test_pharmacy_expiry_command_exists(): void
    {
        $this->assertTrue(class_exists(\App\Console\Commands\PharmacyExpiryAlerts::class));
        $this->assertArrayHasKey('pharmacy:expiry-alerts', \Illuminate\Support\Facades\Artisan::all());
    }

    public function test_scheduled_pharmacy_alert_uses_notify(): void
    {
        $source = file_get_contents(base_path('routes/console.php'));
        $this->assertStringContainsString('pharmacy:expiry-alerts --notify', $source);
    }
}
