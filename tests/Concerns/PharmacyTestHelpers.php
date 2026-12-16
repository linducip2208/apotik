<?php

namespace Tests\Concerns;

use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Services\Pharmacy\BatchInventoryService;

trait PharmacyTestHelpers
{
    protected function outlet(string $code = 'OUT1', string $name = 'Apotek Utama'): Outlet
    {
        return Outlet::create(['name' => $name, 'code' => $code.uniqid(), 'active' => true]);
    }

    protected function owner(string ...$outletIds): User
    {
        return User::create([
            'name' => 'Owner Farmasi',
            'email' => 'owner-'.uniqid().'@pharma.test',
            'password' => 'password',
            'role' => 'owner',
            'active' => true,
        ]);
    }

    protected function staff(string $roleSlug, array $outlets = [], array $permissions = []): User
    {
        $user = User::create([
            'name' => 'Staff '.$roleSlug,
            'email' => $roleSlug.'-'.uniqid().'@pharma.test',
            'password' => 'password',
            'role' => $roleSlug,
            'active' => true,
        ]);
        foreach ($outlets as $outlet) {
            $user->outlets()->attach($outlet instanceof Outlet ? $outlet->id : $outlet);
        }
        if ($permissions) {
            $role = Role::firstOrCreate(['slug' => $roleSlug], ['name' => ucfirst($roleSlug), 'is_system' => false]);
            $ids = [];
            foreach ($permissions as $slug) {
                $perm = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'group' => 'farmasi']);
                $ids[] = $perm->id;
            }
            $role->permissions()->syncWithoutDetaching($ids);
            $role->save();
            $user->roles()->syncWithoutDetaching([$role->id]);
        }

        return $user;
    }

    protected function unit(string $code, string $name = null): Unit
    {
        return Unit::firstOrCreate(['code' => $code], ['name' => $name ?? $code]);
    }

    protected function medicine(array $overrides = []): Product
    {
        $outlet = $overrides['outlet_id'] ?? $this->outlet()->id;
        $unit = $overrides['unit_id'] ?? $this->unit('TAB'.uniqid())->id;
        $slug = 'obat-'.uniqid();
        $code = strtoupper(substr(uniqid(), -8));

        return Product::create(array_merge([
            'name' => 'Amoxicillin '.$code,
            'slug' => $slug,
            'sku' => 'OB-'.$code,
            'barcode' => '899'.random_int(1000000000, 9999999999),
            'outlet_id' => $outlet,
            'unit_id' => $unit,
            'cost_price' => 10000,
            'selling_price' => 15000,
            'current_stock' => 0,
            'active' => true,
            'batch_tracked' => true,
            'prescription_class' => 'bebas',
            'requires_prescription' => false,
        ], $overrides));
    }

    protected function receive(Product $product, int $qty, string $batch = null, string $expiry = null, float $cost = 10000, array $overrides = []): \App\Models\ProductBatch
    {
        return app(BatchInventoryService::class)->receiveBatch(array_merge([
            'outlet_id' => $product->outlet_id,
            'product_id' => $product->id,
            'batch_number' => $batch ?? 'B-'.uniqid(),
            'expiry_date' => $expiry ?? today()->addMonths(6)->toDateString(),
            'quantity' => $qty,
            'unit_cost' => $cost,
        ], $overrides), auth()->id());
    }

    protected function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::firstOrCreate(['code' => 'CASH'], ['name' => 'Tunai', 'active' => true]);
    }
}
