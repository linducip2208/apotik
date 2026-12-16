<?php

namespace Tests\Feature;

use App\Models\CompoundingPreparation;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Scopes\OutletScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PharmacyTestHelpers;
use Tests\TestCase;

class PharmacyWebTest extends TestCase
{
    use PharmacyTestHelpers, RefreshDatabase;

    public function test_pharmacy_pages_render_for_owner_and_forbid_unauthorized_user(): void
    {
        $outlet = $this->outlet();
        $owner = $this->owner();
        $this->medicine(['outlet_id' => $outlet->id]);
        $staff = $this->staff('kasir', [$outlet]);

        foreach (['/app/pharmacy', '/app/pharmacy/medicines', '/app/pharmacy/batches', '/app/pharmacy/expiration', '/app/pharmacy/prescriptions', '/app/pharmacy/compounding', '/app/pharmacy/finance'] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
            $this->actingAs($staff)->get($url)->assertStatus(403);
        }
        $this->actingAs($owner)->get('/app/pharmacy')->assertSee('Dashboard Farmasi');
        $this->actingAs($owner)->get('/app/pharmacy/expiration')->assertSee('Pemantauan Kedaluwarsa');
    }

    public function test_web_pharmacy_workflow_medicine_batch_prescription_and_compounding(): void
    {
        $outlet = $this->outlet();
        $owner = $this->owner();
        $tablet = $this->unit('TAB', 'Tablet');
        $this->actingAs($owner);

        $this->post('/app/pharmacy/medicines', [
            'name' => 'Ibuprofen 400',
            'generic_name' => 'Ibuprofen',
            'prescription_class' => 'bebas_terbatas',
            'unit_id' => $tablet->id,
            'outlet_id' => $outlet->id,
            'selling_price' => 5000,
            'cost_price' => 3000,
            'batch_tracked' => '1',
            'requires_prescription' => '0',
        ])->assertRedirect('/app/pharmacy/medicines');
        $product = Product::where('name', 'Ibuprofen 400')->firstOrFail();
        $this->assertTrue($product->batch_tracked);
        $this->assertFalse($product->requiresPrescription());

        $this->post('/app/pharmacy/batches', [
            'outlet_id' => $outlet->id,
            'product_id' => $product->id,
            'batch_number' => 'WEB-LOT-1',
            'expiry_date' => today()->addMonths(6)->toDateString(),
            'quantity' => 20,
            'unit_cost' => 3000,
        ])->assertRedirect('/app/pharmacy/batches?outlet_id='.$outlet->id);
        $batch = ProductBatch::withoutGlobalScope(OutletScope::class)->firstOrFail();
        $this->assertEquals(20.0, (float) $batch->quantity_available);
        $this->assertSame(20, (int) $product->fresh()->current_stock);

        $this->post("/app/pharmacy/batches/{$batch->id}/adjust", [
            'action' => 'status', 'status' => 'quarantined', 'reason' => 'Cek mutu',
        ])->assertRedirect('/app/pharmacy/batches?outlet_id='.$outlet->id);
        $this->assertSame('quarantined', $batch->fresh()->status);
        $this->post("/app/pharmacy/batches/{$batch->id}/adjust", [
            'action' => 'status', 'status' => 'active',
        ])->assertRedirect();
        $this->assertSame('active', $batch->fresh()->status);

        $this->post('/app/pharmacy/prescriptions', [
            'outlet_id' => $outlet->id,
            'patient_name' => 'Dewi',
            'practitioner_name' => 'dr. Tono',
            'prescribed_date' => today()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity_prescribed' => 10, 'dosage' => '3x1']],
        ])->assertRedirect('/app/pharmacy/prescriptions?outlet_id='.$outlet->id);
        $rx = Prescription::withoutGlobalScope(OutletScope::class)->firstOrFail();
        $this->assertSame('draft', $rx->status);

        $this->post("/app/pharmacy/prescriptions/{$rx->id}/verify")->assertRedirect();
        $this->assertSame('verified', $rx->fresh()->status);

        $this->post('/app/pharmacy/compounding', [
            'outlet_id' => $outlet->id,
            'prescription_id' => $rx->id,
            'preparation_type' => 'puyer',
            'name' => 'Puyer Batuk',
            'quantity' => 5,
            'packaging_cost' => 100,
            'service_fee' => 500,
            'ingredients' => [['product_id' => $product->id, 'unit_id' => $tablet->id, 'quantity' => 4]],
        ])->assertRedirect('/app/pharmacy/compounding?outlet_id='.$outlet->id);
        $prep = CompoundingPreparation::withoutGlobalScope(OutletScope::class)->firstOrFail();
        $this->assertSame('draft', $prep->status);

        $this->post("/app/pharmacy/compounding/{$prep->id}/verify")->assertRedirect();
        $this->assertSame('verified', $prep->fresh()->status);
        $this->post("/app/pharmacy/compounding/{$prep->id}/dispense")->assertRedirect();
        $this->assertSame('dispensed', $prep->fresh()->status);
        $this->assertEquals(16.0, (float) $batch->fresh()->quantity_available);
        $this->assertSame(16, (int) $product->fresh()->current_stock);
    }
}
