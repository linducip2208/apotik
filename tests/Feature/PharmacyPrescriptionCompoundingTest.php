<?php

namespace Tests\Feature;

use App\Models\CompoundingConsumption;
use App\Models\CompoundingPreparation;
use App\Models\Prescription;
use App\Models\PrescriptionDispensing;
use App\Models\ProductBatch;
use App\Models\UnitConversion;
use App\Scopes\OutletScope;
use App\Services\CheckoutService;
use App\Services\Pharmacy\CompoundingService;
use App\Services\Pharmacy\PrescriptionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\PharmacyTestHelpers;
use Tests\TestCase;

class PharmacyPrescriptionCompoundingTest extends TestCase
{
    use PharmacyTestHelpers, RefreshDatabase;

    private function pharmacist($outlet)
    {
        return $this->staff('apoteker', [$outlet], [
            'view-farmasi', 'create-farmasi', 'edit-farmasi',
            'verify-prescription', 'dispense-prescription',
            'verify-compounding', 'dispense-compounding',
        ]);
    }

    public function test_prescription_requires_pharmacist_verification_and_supports_partial_fulfillment(): void
    {
        $outlet = $this->outlet();
        $owner = $this->owner();
        $pharmacist = $this->pharmacist($outlet);
        $cashier = $this->staff('kasir', [$outlet]);
        $pm = $this->paymentMethod();
        $medicine = $this->medicine([
            'outlet_id' => $outlet->id,
            'prescription_class' => 'keras',
            'requires_prescription' => true,
            'selling_price' => 10000,
        ]);
        auth()->login($owner);
        $batch = $this->receive($medicine, 10, 'RX-BATCH', today()->addMonths(3)->toDateString(), 6000);

        $rxService = app(PrescriptionService::class);
        $rx = $rxService->create([
            'outlet_id' => $outlet->id,
            'patient_name' => 'Budi',
            'practitioner_name' => 'dr. Sari',
            'prescribed_date' => today()->toDateString(),
            'idempotency_key' => 'rx-key-1',
            'items' => [
                ['product_id' => $medicine->id, 'quantity_prescribed' => 6, 'dosage' => '3x1', 'frequency' => 'sesudah makan', 'duration' => '2 hari'],
            ],
        ], $owner);
        $this->assertSame(Prescription::STATUS_DRAFT, $rx->status);
        $this->assertSame(1, $rx->items()->count());

        // Retry idempotent tidak membuat resep baru.
        $rxAgain = $rxService->create([
            'outlet_id' => $outlet->id, 'patient_name' => 'Budi', 'practitioner_name' => 'dr. Sari',
            'prescribed_date' => today()->toDateString(), 'idempotency_key' => 'rx-key-1',
            'items' => [['product_id' => $medicine->id, 'quantity_prescribed' => 6]],
        ], $owner);
        $this->assertSame($rx->id, $rxAgain->id);
        $this->assertSame(1, Prescription::withoutGlobalScope(OutletScope::class)->count());

        // Kasir tidak boleh verifikasi resep.
        try {
            $rxService->verify($rx, $cashier);
            $this->fail('Kasir seharusnya tidak boleh memverifikasi resep.');
        } catch (AuthorizationException) {
            // expected
        }
        $this->assertSame(Prescription::STATUS_DRAFT, $rx->fresh()->status);

        // Apoteker verifikasi.
        $rx = $rxService->verify($rx, $pharmacist);
        $this->assertSame(Prescription::STATUS_VERIFIED, $rx->status);
        $this->assertSame($pharmacist->id, $rx->verified_by);
        $item = $rx->items()->firstOrFail();

        // Penjualan obat keras tanpa resep ditolak.
        $checkout = app(CheckoutService::class);
        try {
            $checkout->checkout([
                'outlet_id' => $outlet->id,
                'items' => [['product_id' => $medicine->id, 'quantity' => 1]],
                'payments' => [['payment_method_id' => $pm->id, 'amount' => 10000]],
                'use_tax' => false,
            ], $owner->id);
            $this->fail('Obat keras tanpa resep seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items.0.product_id', $e->errors());
        }
        $this->assertSame(0, \App\Models\Order::count());
        $this->assertEquals(10.0, (float) $batch->fresh()->quantity_available);

        // Penyerahan parsial pertama: 4 dari 6.
        $order1 = $checkout->checkout([
            'outlet_id' => $outlet->id,
            'prescription_id' => $rx->id,
            'items' => [[
                'product_id' => $medicine->id, 'quantity' => 4,
                'prescription_item_id' => $item->id,
            ]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 40000]],
            'use_tax' => false,
        ], $owner->id);
        $this->assertSame(Prescription::STATUS_PARTIALLY_DISPENSED, $rx->fresh()->status);
        $this->assertEquals(4.0, (float) $item->fresh()->quantity_dispensed);
        $this->assertEquals(2.0, (float) $item->fresh()->remainingQuantity());
        $this->assertEquals(6.0, (float) $batch->fresh()->quantity_available);
        $this->assertSame(1, PrescriptionDispensing::count());

        // Minta 3 (sisa 2) ditolak, tidak ada order/stok berubah.
        try {
            $checkout->checkout([
                'outlet_id' => $outlet->id,
                'prescription_id' => $rx->id,
                'items' => [['product_id' => $medicine->id, 'quantity' => 3, 'prescription_item_id' => $item->id]],
                'payments' => [['payment_method_id' => $pm->id, 'amount' => 30000]],
                'use_tax' => false,
            ], $owner->id);
            $this->fail('Jumlah melebihi sisa resep seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items.0.quantity', $e->errors());
        }
        $this->assertSame(1, \App\Models\Order::count());
        $this->assertEquals(6.0, (float) $batch->fresh()->quantity_available);

        // Sisa 2 diserahkan -> status dispensed.
        $checkout->checkout([
            'outlet_id' => $outlet->id,
            'prescription_id' => $rx->id,
            'items' => [['product_id' => $medicine->id, 'quantity' => 2, 'prescription_item_id' => $item->id]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 20000]],
            'use_tax' => false,
        ], $owner->id);
        $this->assertSame(Prescription::STATUS_DISPENSED, $rx->fresh()->status);
        $this->assertEquals(6.0, (float) $item->fresh()->quantity_dispensed);
        $this->assertEquals(4.0, (float) $batch->fresh()->quantity_available);
        $this->assertSame(2, PrescriptionDispensing::count());

        // Resep yang sudah habis tidak bisa dipakai lagi.
        $this->expectException(ValidationException::class);
        $checkout->checkout([
            'outlet_id' => $outlet->id,
            'prescription_id' => $rx->id,
            'items' => [['product_id' => $medicine->id, 'quantity' => 1, 'prescription_item_id' => $item->id]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 10000]],
            'use_tax' => false,
        ], $owner->id);
    }

    public function test_compounding_consumes_ingredients_once_and_calculates_cost(): void
    {
        $outlet = $this->outlet();
        $owner = $this->owner();
        $pharmacist = $this->pharmacist($outlet);
        $cashier = $this->staff('kasir', [$outlet]);
        $ml = $this->unit('ML', 'Mililiter');
        $botol = $this->unit('BTL', 'Botol');
        $tablet = $this->unit('TAB', 'Tablet');

        $ingA = $this->medicine([
            'outlet_id' => $outlet->id, 'name' => 'Paracetamol Sirup', 'unit_id' => $ml->id, 'cost_price' => 0,
        ]);
        UnitConversion::create(['from_unit_id' => $botol->id, 'to_unit_id' => $ml->id, 'conversion_rate' => 100, 'product_id' => $ingA->id]);
        $ingB = $this->medicine([
            'outlet_id' => $outlet->id, 'name' => 'CTM Tablet', 'unit_id' => $tablet->id, 'cost_price' => 0,
        ]);
        auth()->login($owner);
        $batchA = $this->receive($ingA, 100, 'ING-A', today()->addMonths(3)->toDateString(), 100);
        $batchB = $this->receive($ingB, 50, 'ING-B', today()->addMonths(4)->toDateString(), 200);

        $rxService = app(PrescriptionService::class);
        $rx = $rxService->create([
            'outlet_id' => $outlet->id, 'patient_name' => 'Ani', 'practitioner_name' => 'dr. Joko',
            'prescribed_date' => today()->toDateString(),
            'items' => [['product_id' => $ingB->id, 'quantity_prescribed' => 10]],
        ], $owner);
        $rx = $rxService->verify($rx, $pharmacist);

        $svc = app(CompoundingService::class);
        $payload = [
            'outlet_id' => $outlet->id,
            'prescription_id' => $rx->id,
            'preparation_type' => 'puyer',
            'name' => 'Puyer Demam',
            'quantity' => 10,
            'unit_label' => 'bungkus',
            'packaging_cost' => 500,
            'service_fee' => 2000,
            'idempotency_key' => 'racik-1',
            'ingredients' => [
                // 0.5 botol = 50 mL (konversi satuan)
                ['product_id' => $ingA->id, 'unit_id' => $botol->id, 'quantity' => 0.5],
                ['product_id' => $ingB->id, 'unit_id' => $tablet->id, 'quantity' => 5],
            ],
        ];
        $prep = $svc->create($payload, $owner);
        $this->assertSame(CompoundingPreparation::STATUS_DRAFT, $prep->status);
        // Biaya bahan: 50*100 + 5*200 = 6000; + kemasan 500 + jasa 2000 = 8500
        $this->assertEquals(6000.0, (float) $prep->ingredient_cost);
        $this->assertEquals(8500.0, (float) $prep->total_cost);
        $this->assertCount(2, $prep->ingredients);

        // Idempotensi create.
        $prepAgain = $svc->create($payload, $owner);
        $this->assertSame($prep->id, $prepAgain->id);
        $this->assertSame(1, CompoundingPreparation::withoutGlobalScope(OutletScope::class)->count());

        // Kasir tidak boleh verifikasi racikan.
        try {
            $svc->verify($prep, $cashier);
            $this->fail('Kasir seharusnya tidak boleh verifikasi racikan.');
        } catch (AuthorizationException) {
        }
        $prep = $svc->verify($prep, $pharmacist);
        $this->assertSame(CompoundingPreparation::STATUS_VERIFIED, $prep->status);

        $dispensed = $svc->dispense($prep, $pharmacist);
        $this->assertSame(CompoundingPreparation::STATUS_DISPENSED, $dispensed->status);
        $this->assertEquals(50.0, (float) $batchA->fresh()->quantity_available);
        $this->assertEquals(45.0, (float) $batchB->fresh()->quantity_available);
        $this->assertSame(50, (int) $ingA->fresh()->current_stock);
        $this->assertSame(45, (int) $ingB->fresh()->current_stock);
        $this->assertSame(2, CompoundingConsumption::count());
        $this->assertEquals(6000.0, (float) $dispensed->ingredient_cost);
        $this->assertEquals(8500.0, (float) $dispensed->total_cost);

        $label = $svc->labelData($dispensed);
        $this->assertSame('Puyer Demam', $label['name']);
        $this->assertSame('Ani', $label['patient_name']);
        $this->assertCount(2, $label['ingredients']);

        // Retry penyerahan tidak mengonsumsi stok lagi.
        $again = $svc->dispense($prep->fresh(), $pharmacist);
        $this->assertSame(CompoundingPreparation::STATUS_DISPENSED, $again->status);
        $this->assertEquals(50.0, (float) $batchA->fresh()->quantity_available);
        $this->assertEquals(45.0, (float) $batchB->fresh()->quantity_available);
        $this->assertSame(2, CompoundingConsumption::count());
    }

    public function test_compounding_cannot_dispense_with_unverified_prescription(): void
    {
        $outlet = $this->outlet();
        $owner = $this->owner();
        $pharmacist = $this->pharmacist($outlet);
        $tablet = $this->unit('TAB', 'Tablet');
        $ing = $this->medicine(['outlet_id' => $outlet->id, 'unit_id' => $tablet->id, 'cost_price' => 0]);
        auth()->login($owner);
        $batch = $this->receive($ing, 20, 'UNVER', today()->addMonths(2)->toDateString(), 100);

        $rx = app(PrescriptionService::class)->create([
            'outlet_id' => $outlet->id, 'patient_name' => 'Cici', 'practitioner_name' => 'dr. Rina',
            'prescribed_date' => today()->toDateString(),
            'items' => [['product_id' => $ing->id, 'quantity_prescribed' => 5]],
        ], $owner);
        $svc = app(CompoundingService::class);
        $prep = $svc->create([
            'outlet_id' => $outlet->id, 'prescription_id' => $rx->id, 'preparation_type' => 'kapsul',
            'name' => 'Kapsul Racik', 'ingredients' => [['product_id' => $ing->id, 'unit_id' => $tablet->id, 'quantity' => 10]],
        ], $owner);
        $prep = $svc->verify($prep, $pharmacist);

        try {
            $svc->dispense($prep, $pharmacist);
            $this->fail('Racikan dengan resep draft tidak boleh diserahkan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('prescription_id', $e->errors());
        }
        $this->assertEquals(20.0, (float) $batch->fresh()->quantity_available);
        $this->assertSame(0, CompoundingConsumption::count());
        $this->assertSame(CompoundingPreparation::STATUS_VERIFIED, $prep->fresh()->status);
    }
}
