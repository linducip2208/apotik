<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_home_redirects_to_app_dashboard(): void
    {
        // active diisi default DB (true); refresh agar atribut ada di model memori.
        $user = User::factory()->create(['role' => 'admin', 'active' => true]);

        // /admin sengaja dialihkan ke dashboard retail /app.
        $this->actingAs($user)->get('/admin')->assertRedirect('/app');
        // Pengecualian sadar: /admin?panel=1 lolos ke panel Filament.
        $this->actingAs($user)->get('/admin?panel=1')->assertOk();

        $response = $this->actingAs($user)->get('/app');
        $response->assertOk();
        $response->assertSee('app-topbar', false);
    }

    public function test_menu_panel_admin_hanya_untuk_berhak(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'active' => true]);
        $this->actingAs($owner)->get('/app')
            ->assertOk()
            ->assertSee('Panel Admin', false);

        $kasir = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $this->actingAs($kasir)->get('/app')
            ->assertOk()
            ->assertDontSee('Panel Admin', false);
    }
}
