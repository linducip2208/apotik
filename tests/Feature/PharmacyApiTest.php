<?php

namespace Tests\Feature;

use App\Models\CompoundingPreparation;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReceipt;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Models\User;
use App\Scopes\OutletScope;
use App\Services\Pharmacy\BatchInventoryService;
use App\Services\Pharmacy\CompoundingService;
use App\Services\Pharmacy\PrescriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\PharmacyTestHelpers;
use Tests\TestCase;

class PharmacyApiTest extends TestCase
{
    use PharmacyTestHelpers, RefreshDatabase;

    private function apotekerUser($outlet): User
    {
        return $this->staff('apoteker', [$outlet], [
            'view-farmasi', 'create-farmasi', 'edit-farmasi', 'delete-farmasi',
            'verify-prescription', 'dispense-prescription',
            'verify-compounding', 'dispense-compounding',
            'view-pembelian', 'edit-pembelian', 'create-pembelian',
            'view-transaksi', 'create-transaksi', 'edit-transaksi',
            'view-inventori', 'create-inventori', 'edit-inventori',
            'view-master-data', 'create-master-data',
        ]);
    }

    public function test_medicine_and_batch_api_validation_idempotency_and_adjustment(): void
    {
        $outletA = $this->outlet('A', 'Apotek A');
        $outletB = $this->outlet('B', 'Apotek B');
        $userA = $this->apotekerUser($outletA);

        $res = $this->actingAs($userA, 'api')->postJson('/api/v1/pharmacy/medicines', [
            'name' => 'Amoxicillin 500',
            'generic_name' => 'Amoxicillin',
            'active_ingredients' => 'Amoxicillin trihydrate',
            'strength' => '500 mg',
            'dosage_form' => 'Kapsul',
            'prescription_class' => 'keras',
            'requires_prescription' => false,
            'outlet_id' => $outletA->id,
            'selling_price' => 15000,
            'cost_price' => 10000,
        ]);
        $res->assertCreated()->assertJsonPath('data.requires_prescription', true)->assertJsonPath('data.batch_tracked', true);
        $productId = $res->json('data.id');

        // Outlet asing ditolak.
        $this->actingAs($userA, 'api')->postJson('/api/v1/pharmacy/medicines', [
            'name' => 'Obat Outlet B', 'outlet_id' => $outletB->id, 'selling_price' => 1000,
        ])->assertStatus(403);
        $this->actingAs($userA, 'api')->postJson('/api/v1/pharmacy/batches', [
            'outlet_id' => $outletB->id, 'product_id' => $productId, 'batch_number' => 'X',
            'expiry_date' => today()->addMonth()->toDateString(), 'quantity' => 5, 'unit_cost' => 1000,
        ])->assertStatus(403);

        $batchPayload = [
            'outlet_id' => $outletA->id, 'product_id' => $productId, 'batch_number' => 'API-LOT-1',
            'expiry_date' => today()->addMonths(6)->toDateString(), 'quantity' => 5,
            'unit_cost' => 10000, 'idempotency_key' => 'api-batch-1',
        ];
        $b1 = $this->actingAs($userA, 'api')->postJson('/api/v1/pharmacy/batches', $batchPayload)->assertCreated();
        $batchId = $b1->json('data.id');
        // Retry key sama tidak menggandakan stok.
        $b2 = $this->actingAs($userA, 'api')->postJson('/api/v1/pharmacy/batches', $batchPayload)->assertCreated();
        $this->assertSame($batchId, $b2->json('data.id'));
        $this->assertSame(5, (int) Product::find($productId)->current_stock);

        // Expired date ditolak.
        $this->actingAs($userA, 'api')->postJson('/api/v1/pharmacy/batches', [
            'outlet_id' => $outletA->id, 'product_id' => $productId, 'batch_number' => 'OLD',
            'expiry_date' => today()->subDay()->toDateString(), 'quantity' => 1, 'unit_cost' => 100,
        ])->assertStatus(422);

        // Penyesuaian idempoten.
        $this->actingAs($userA, 'api')->postJson("/api/v1/pharmacy/batches/{$batchId}/adjust", [
            'quantity' => -2, 'reason' => 'Rusak', 'idempotency_key' => 'api-adjust-1',
        ])->assertOk()->assertJsonPath('data.quantity_available', '3.000');
        $this->actingAs($userA, 'api')->postJson("/api/v1/pharmacy/batches/{$batchId}/adjust", [
            'quantity' => -2, 'reason' => 'Rusak', 'idempotency_key' => 'api-adjust-1',
        ])->assertOk();
        $this->assertSame(3, (int) Product::find($productId)->current_stock);

        $this->actingAs($userA, 'api')->postJson("/api/v1/pharmacy/batches/{$batchId}/status", [
            'status' => 'quarantined', 'reason' => 'QC',
        ])->assertOk()->assertJsonPath('data.status', 'quarantined');

        $this->actingAs($userA, 'api')->getJson('/api/v1/pharmacy/expiration?outlet_id='.$outletA->id)
            ->assertOk()->assertJsonStructure(['data']);
    }

    public function test_prescription_compounding_api_and_authorization(): void
    {
        $outletA = $this->outlet('A', 'Apotek A');
        $outletB = $this->outlet('B', 'Apotek B');
        $owner = $this->owner();
        $userA = $this->apotekerUser($outletA);
        $cashier = $this->staff('kasir', [$outletA]);

        $medicine = $this->medicine(['outlet_id' => $outletA->id, 'prescription_class' => 'keras', 'requires_prescription' => true]);
        $ingredient = $this->medicine(['outlet_id' => $outletA->id, 'name' => 'Bahan Racik', 'unit_id' => $this->unit('TAB'.uniqid())->id]);
        auth('web')->login($owner);
        $this->receive($medicine, 10, 'RX-API', today()->addMonths(3)->toDateString(), 1000);
        $this->receive($ingredient, 20, 'ING-API', today()->addMonths(3)->toDateString(), 500);

        $rxRes = $this->actingAs($userA, 'api')->postJson('/api/v1/pharmacy/prescriptions', [
            'outlet_id' => $outletA->id,
            'patient_name' => 'Siti',
            'practitioner_name' => 'dr. Andi',
            'prescribed_date' => today()->toDateString(),
            'idempotency_key' => 'rx-api-1',
            'items' => [['product_id' => $medicine->id, 'quantity_prescribed' => 4]],
        ])->assertCreated();
        $rxId = $rxRes->json('data.id');
        $this->actingAs($userA, 'api')->postJson('/api/v1/pharmacy/prescriptions', [
            'outlet_id' => $outletA->id, 'patient_name' => 'Siti', 'practitioner_name' => 'dr. Andi',
            'prescribed_date' => today()->toDateString(), 'idempotency_key' => 'rx-api-1',
            'items' => [['product_id' => $medicine->id, 'quantity_prescribed' => 4]],
        ])->assertCreated();
        $this->assertSame(1, Prescription::withoutGlobalScope(OutletScope::class)->count());

        // Kasir tanpa izin verifikasi -> 403.
        $this->actingAs($cashier, 'api')->postJson("/api/v1/pharmacy/prescriptions/{$rxId}/verify")->assertStatus(403);
        $this->actingAs($userA, 'api')->postJson("/api/v1/pharmacy/prescriptions/{$rxId}/verify")
            ->assertOk()->assertJsonPath('data.status', 'verified');

        // Outlet asing membuat/melihat resep -> 403.
        $this->actingAs($userA, 'api')->postJson('/api/v1/pharmacy/prescriptions', [
            'outlet_id' => $outletB->id, 'patient_name' => 'X', 'practitioner_name' => 'dr. X',
            'items' => [['product_id' => $medicine->id, 'quantity_prescribed' => 1]],
        ])->assertStatus(403);
        auth('web')->login($owner);
        $medicineB = $this->medicine(['outlet_id' => $outletB->id]);
        $rxB = app(PrescriptionService::class)->create([
            'outlet_id' => $outletB->id, 'patient_name' => 'B', 'practitioner_name' => 'dr. B',
            'prescribed_date' => today()->toDateString(),
            'items' => [['product_id' => $medicineB->id, 'quantity_prescribed' => 1]],
        ], $owner);
        $this->assertContains(
            $this->actingAs($userA, 'api')->getJson("/api/v1/pharmacy/prescriptions/{$rxB->id}")->status(),
            [403, 404]
        );
        $this->assertContains(
            $this->actingAs($userA, 'api')->postJson("/api/v1/pharmacy/prescriptions/{$rxB->id}/verify")->status(),
            [403, 404]
        );
        $list = $this->actingAs($userA, 'api')->getJson('/api/v1/pharmacy/prescriptions')->assertOk();
        $this->assertNotContains($rxB->id, collect($list->json('data'))->pluck('id')->all());

        // Racikan via API.
        $prepRes = $this->actingAs($userA, 'api')->postJson('/api/v1/pharmacy/compounding', [
            'outlet_id' => $outletA->id,
            'prescription_id' => $rxId,
            'preparation_type' => 'puyer',
            'name' => 'Puyer API',
            'quantity' => 5,
            'packaging_cost' => 200,
            'service_fee' => 1000,
            'idempotency_key' => 'cmp-api-1',
            'ingredients' => [['product_id' => $ingredient->id, 'quantity' => 3]],
        ])->assertCreated();
        $prepId = $prepRes->json('data.id');
        $this->actingAs($cashier, 'api')->postJson("/api/v1/pharmacy/compounding/{$prepId}/verify")->assertStatus(403);
        $this->actingAs($userA, 'api')->postJson("/api/v1/pharmacy/compounding/{$prepId}/verify")->assertOk();
        $disp = $this->actingAs($userA, 'api')->postJson("/api/v1/pharmacy/compounding/{$prepId}/dispense")->assertOk();
        $disp->assertJsonPath('data.status', 'dispensed')->assertJsonPath('label.name', 'Puyer API');
        $this->assertSame(17, (int) $ingredient->fresh()->current_stock);

        // Retry dispense tidak konsumsi lagi.
        $this->actingAs($userA, 'api')->postJson("/api/v1/pharmacy/compounding/{$prepId}/dispense")->assertOk();
        $this->assertSame(17, (int) $ingredient->fresh()->current_stock);
        $this->assertSame(1, \App\Models\CompoundingConsumption::count());

        // Racikan outlet B tidak bisa diakses user A.
        auth('web')->login($owner);
        $ingredientB = $this->medicine(['outlet_id' => $outletB->id, 'name' => 'Bahan B', 'unit_id' => $this->unit('TABB'.uniqid())->id]);
        $this->receive($ingredientB, 10, 'ING-B-API', today()->addMonths(3)->toDateString(), 500);
        $rxB2 = app(PrescriptionService::class)->create([
            'outlet_id' => $outletB->id, 'patient_name' => 'B2', 'practitioner_name' => 'dr. B',
            'prescribed_date' => today()->toDateString(),
            'items' => [['product_id' => $medicineB->id, 'quantity_prescribed' => 1]],
        ], $owner);
        $rxB2 = app(PrescriptionService::class)->verify($rxB2, $owner);
        $prepB = app(CompoundingService::class)->create([
            'outlet_id' => $outletB->id, 'prescription_id' => $rxB2->id, 'preparation_type' => 'puyer',
            'name' => 'Puyer B', 'ingredients' => [['product_id' => $ingredientB->id, 'quantity' => 1]],
        ], $owner);
        $this->assertContains(
            $this->actingAs($userA, 'api')->getJson("/api/v1/pharmacy/compounding/{$prepB->id}")->status(),
            [403, 404]
        );
    }

    public function test_purchase_receipt_api_checkout_return_and_reports(): void
    {
        $outletA = $this->outlet('A', 'Apotek A');
        $outletB = $this->outlet('B', 'Apotek B');
        $owner = $this->owner();
        $userA = $this->apotekerUser($outletA);
        $pm = $this->paymentMethod();
        $medicine = $this->medicine(['outlet_id' => $outletA->id, 'selling_price' => 20000, 'cost_price' => 0]);
        $supplier = Supplier::create(['name' => 'PT Sehat', 'active' => true]);
        $po = PurchaseOrder::create([
            'po_number' => 'PO-API-'.uniqid(), 'supplier_id' => $supplier->id, 'outlet_id' => $outletA->id,
            'user_id' => $owner->id, 'total_amount' => 100000, 'status' => 'ordered',
        ]);
        $poi = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id, 'product_id' => $medicine->id,
            'quantity' => 10, 'unit_price' => 10000, 'subtotal' => 100000,
        ]);

        $payload = [
            'idempotency_key' => 'grn-api-1',
            'items' => [[
                'purchase_order_item_id' => $poi->id, 'quantity' => 10,
                'batch_number' => 'GRN-LOT-1', 'expiry_date' => today()->addMonths(6)->toDateString(),
                'unit_cost' => 10000,
            ]],
        ];
        $r1 = $this->actingAs($userA, 'api')->postJson("/api/v1/pharmacy/purchase-orders/{$po->id}/receipts", $payload)
            ->assertCreated();
        $receiptId = $r1->json('data.id');
        $this->actingAs($userA, 'api')->postJson("/api/v1/pharmacy/purchase-orders/{$po->id}/receipts", $payload)
            ->assertCreated();
        $this->assertSame(1, PurchaseReceipt::withoutGlobalScope(OutletScope::class)->count());
        $this->assertSame(10, (int) $medicine->fresh()->current_stock);
        $batch = ProductBatch::withoutGlobalScope(OutletScope::class)->firstOrFail();

        // Receipt outlet B tidak bisa dilihat user A.
        auth('web')->login($owner);
        $medB = $this->medicine(['outlet_id' => $outletB->id]);
        $batchB = $this->receive($medB, 1, 'B-LOT', today()->addMonth()->toDateString(), 1000);
        $receiptB = PurchaseReceipt::withoutGlobalScope(OutletScope::class)->create([
            'receipt_number' => 'GRN-B-'.uniqid(), 'purchase_order_id' => $po->id, 'outlet_id' => $outletB->id,
            'user_id' => $owner->id, 'received_date' => today()->toDateString(),
        ]);
        $this->assertContains(
            $this->actingAs($userA, 'api')->getJson("/api/v1/pharmacy/purchase-receipts/{$receiptB->id}")->status(),
            [403, 404]
        );

        // Checkout API dengan batch FEFO.
        $orderRes = $this->actingAs($userA, 'api')->postJson('/api/v1/orders', [
            'outlet_id' => $outletA->id,
            'client_uuid' => 'pharma-order-1',
            'items' => [['product_id' => $medicine->id, 'quantity' => 3]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 60000]],
        ])->assertCreated();
        $orderId = $orderRes->json('data.id');
        $this->assertEquals(7.0, (float) $batch->fresh()->quantity_available);
        $orderItem = \App\Models\OrderItem::where('order_id', $orderId)->firstOrFail();
        $this->assertEquals(30000.0, (float) $orderItem->cogs_total);

        // Return API batch-aware (damaged -> karantina).
        $retRes = $this->actingAs($userA, 'api')->postJson('/api/v1/returns', [
            'order_id' => $orderId,
            'reason' => 'Rusak',
            'items' => [[
                'product_id' => $medicine->id, 'quantity' => 1,
                'disposition' => 'damaged',
                'batches' => [['batch_id' => $batch->id, 'quantity' => 1, 'disposition' => 'damaged']],
            ]],
        ])->assertCreated();
        $retId = $retRes->json('data.id');
        $this->actingAs($userA, 'api')->postJson("/api/v1/returns/{$retId}/approve")->assertOk();
        $this->assertEquals(7.0, (float) $batch->fresh()->quantity_available);
        $this->assertEquals(1.0, (float) $batch->fresh()->quantity_quarantined);
        $this->assertSame(8, (int) $medicine->fresh()->current_stock);

        // Reports.
        foreach (['dashboard', 'finance', 'inventory', 'expiry', 'best-sellers', 'break-even', 'branches'] as $report) {
            $this->actingAs($userA, 'api')->getJson("/api/v1/pharmacy/reports/{$report}?outlet_id={$outletA->id}")
                ->assertOk()->assertJsonStructure(['data']);
            $this->actingAs($userA, 'api')->getJson("/api/v1/pharmacy/reports/{$report}?outlet_id={$outletB->id}")
                ->assertStatus(403);
        }
        $finance = $this->actingAs($userA, 'api')
            ->getJson("/api/v1/pharmacy/reports/finance?outlet_id={$outletA->id}&start_date=".today()->toDateString().'&end_date='.today()->toDateString())
            ->assertOk();
        $row = $finance->json('data.0');
        // Omzet 60.000 - retur 20.000 = 40.000; HPP 30.000 - retur HPP 10.000 = 20.000.
        $this->assertEquals(40000.0, $row['net_revenue']);
        $this->assertEquals(20000.0, $row['cogs']);
        $this->assertEquals(20000.0, $row['gross_profit']);
    }

    public function test_checkout_api_idempotency_does_not_deduct_batch_twice(): void
    {
        $outlet = $this->outlet('I', 'Apotek Idempotent');
        $owner = $this->owner();
        $user = $this->apotekerUser($outlet);
        $pm = $this->paymentMethod();
        $medicine = $this->medicine(['outlet_id' => $outlet->id, 'selling_price' => 10000, 'cost_price' => 0]);
        auth('web')->login($owner);
        $batch = $this->receive($medicine, 5, 'IDEMP', today()->addMonths(3)->toDateString(), 6000);

        $payload = [
            'outlet_id' => $outlet->id,
            'client_uuid' => 'pharma-idemp-1',
            'items' => [['product_id' => $medicine->id, 'quantity' => 2]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 20000]],
        ];
        $first = $this->actingAs($user, 'api')->postJson('/api/v1/orders', $payload)->assertCreated();
        $second = $this->actingAs($user, 'api')->postJson('/api/v1/orders', $payload)->assertOk();
        $second->assertJsonPath('duplicate', true);
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertEquals(3.0, (float) $batch->fresh()->quantity_available);
        $this->assertSame(3, (int) $medicine->fresh()->current_stock);
        $this->assertSame(1, \App\Models\Order::where('outlet_id', $outlet->id)->count());
    }

    public function test_expiry_alerts_command_respects_configured_thresholds_and_marks_expired(): void
    {
        $outlet = $this->outlet('E', 'Apotek Expiry');
        $owner = $this->owner();
        $product = $this->medicine(['outlet_id' => $outlet->id]);
        auth('web')->login($owner);
        SystemSetting::setValue('pharmacy_expiry_thresholds', '30,7');

        $this->receive($product, 5, 'D5', today()->addDays(5)->toDateString(), 1000);
        $this->receive($product, 5, 'D20', today()->addDays(20)->toDateString(), 1000);
        $this->receive($product, 5, 'D50', today()->addDays(50)->toDateString(), 1000);
        $expired = ProductBatch::withoutGlobalScope(OutletScope::class)->create([
            'outlet_id' => $outlet->id, 'product_id' => $product->id, 'batch_number' => 'OLD-ACTIVE',
            'expiry_date' => today()->subDay()->toDateString(), 'quantity_received' => 2,
            'quantity_available' => 2, 'unit_cost' => 1000, 'status' => ProductBatch::STATUS_ACTIVE,
        ]);

        Artisan::call('pharmacy:expiry-alerts', ['--outlet' => $outlet->id, '--json' => true]);
        $out = json_decode(Artisan::output(), true);
        $this->assertSame([30, 7], $out['thresholds']);
        $this->assertSame(1, $out['summary']['expired'] ?? null);
        $this->assertSame(1, $out['summary']['7'] ?? null);
        $this->assertSame(1, $out['summary']['30'] ?? null);
        $this->assertArrayNotHasKey('180', $out['summary']);
        $this->assertSame(ProductBatch::STATUS_EXPIRED, $expired->fresh()->status);

        $report = app(\App\Services\Pharmacy\PharmacyFinanceService::class)->nearExpiry($outlet->id, [30, 7]);
        $this->assertCount(2, $report['items']);
        $this->assertCount(1, $report['buckets'][7]);
        $this->assertCount(1, $report['buckets'][30]);
    }
}
