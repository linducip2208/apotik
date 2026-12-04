<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationRecipientsTest extends TestCase
{
    use RefreshDatabase;

    public function test_notify_targets_mencakup_pivot_dan_owner_string(): void
    {
        $perm = Permission::create(['name' => 'Lihat Finance', 'slug' => 'view-finance', 'group' => 'finance']);
        $role = Role::create(['name' => 'Keuangan', 'slug' => 'keuangan', 'description' => 'test']);
        $role->permissions()->attach($perm->id);

        // User dengan hak via pivot saja (role string 'kasir' tanpa star).
        $pivot = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $pivot->roles()->attach($role->id);

        // Owner string lawas selalu masuk walau tanpa pivot.
        $owner = User::factory()->create(['role' => 'owner', 'active' => true]);

        // Kasir polos tanpa hak apa pun + user nonaktif ber-hak.
        $plain = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $inactive = User::factory()->create(['role' => 'kasir', 'active' => false]);
        $inactive->roles()->attach($role->id);

        $ids = User::notifyTargets(['*', 'view-finance'])->pluck('id')->all();

        $this->assertContains($pivot->id, $ids);
        $this->assertContains($owner->id, $ids);
        $this->assertNotContains($plain->id, $ids);
        $this->assertNotContains($inactive->id, $ids);
    }

    public function test_notify_targets_tanpa_perm_hanya_owner_dan_star(): void
    {
        $star = Permission::create(['name' => 'Super Admin', 'slug' => '*', 'group' => 'special']);
        $role = Role::create(['name' => 'Bos', 'slug' => 'bos', 'description' => 'test']);
        $role->permissions()->attach($star->id);
        $starUser = User::factory()->create(['role' => 'manager', 'active' => true]);
        $starUser->roles()->attach($role->id);

        $owner = User::factory()->create(['role' => 'owner', 'active' => true]);
        $plain = User::factory()->create(['role' => 'kasir', 'active' => true]);

        $ids = User::notifyTargets()->pluck('id')->all();

        $this->assertContains($starUser->id, $ids);
        $this->assertContains($owner->id, $ids);
        $this->assertNotContains($plain->id, $ids);
    }
}
