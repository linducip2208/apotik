<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_view_hides_demo_block_when_demo_mode_off(): void
    {
        $this->app['env'] = 'production';
        config(['pos.demo_mode' => false]);

        $html = $this->app['view']
            ->make('auth.login', ['errors' => new \Illuminate\Support\ViewErrorBag()])
            ->render();

        $this->assertStringNotContainsString('owner@pos-retail.test', $html);
    }

    public function test_demo_seeder_is_skipped_in_production(): void
    {
        $this->app['env'] = 'production';
        config(['pos.allow_demo_seed' => false]);

        (new DemoDataSeeder())->run();

        $this->assertDatabaseMissing('users', ['email' => 'owner@pos-retail.test']);
    }

    public function test_disable_demo_accounts_command(): void
    {
        $user = User::factory()->create(['email' => 'owner@pos-retail.test', 'active' => true]);

        $this->artisan('pos:disable-demo-accounts', ['--force' => true])->assertSuccessful();

        $this->assertFalse((bool) $user->fresh()->active);
    }
}
