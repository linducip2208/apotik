<?php

namespace Tests\Feature;

use App\Models\CompoundingPreparation;
use App\Models\Order;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReceipt;
use App\Models\Retur;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\SystemSetting;
use App\Models\User;
use App\Scopes\OutletScope;
use App\Services\CheckoutService;
use App\Services\Pharmacy\PrescriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\PharmacyTestHelpers;
use Tests\TestCase;

class PharmacyExtensionsTest extends TestCase
{
    use PharmacyTestHelpers, RefreshDatabase;

    private function apoteker($outlet): User
    {
        return $this->staff('apoteker', [$outlet], [
            'view-farmasi', 'create-farmasi', 'edit-farmasi', 'delete-farmasi',
            'verify-prescription', 'dispense-prescription',
            'verify-compounding', 'dispense-compounding',
            'view-pembelian', 'edit-pembelian', 'create-pembelian',
            'view-transaksi', 'create-transaksi', 'edit-transaksi',
            'view-inventori', 'create-inventori', 'edit-inventori',
            'pos-access', 'dashboard-access',
        ]);
    }

    private function makeVerifiedRx($outlet, $owner, $medicine, int $qty = 5): Prescription
    {
        $svc = app(PrescriptionService::class);
        $rx = $svc->create([
            'outlet_id' => $outlet->id,
            'patient_name' => 'Pasien Uji',
            'practitioner_name' => 'dr. Uji',
            'prescribed_date' => today()->toDateString(),
            'items' => [['product_id' => $medicine->id, 'quantity_prescribed' => $qty]],
        ], $owner);

        return $svc->verify($rx, $owner);
    }

    public function test_prescription_document_upload_is_private_authorized_and_can_be_downloaded(): void
    {
        Storage::fake('local');
        $outletA = $this->outlet('A', 'Apotek A');
        $outletB = $this->outlet('B', 'Apotek B');
        $owner = $this->owner();
        $apotekerA = $this->apoteker($outletA);
        $apotekerB = $this->apoteker($outletB);
        $medicineA = $this->medicine(['outlet_id' => $outletA->id]);
        $medicineB = $this->medicine(['outlet_id' => $outletB->id]);
        auth('web')->login($owner);
        $rxA = $this->makeVerifiedRx($outletA, $owner, $medicineA, 2);
        $rxB = $this->makeVerifiedRx($outletB, $owner, $medicineB, 2);

        // Upload web.
        $this->actingAs($apotekerA)->post(route('pharmacy.prescriptions.document.store', $rxA), [
            'document' => UploadedFile::fake()->create('resep-asli.pdf', 120, 'application/pdf'),
        ])->assertRedirect();
        $rxA->refresh();
        $this->assertStringStartsWith('pharmacy/prescriptions/'.$outletA->id.'/', $rxA->document_path);
        Storage::disk('local')->assertExists($rxA->document_path);
        $this->assertSame('resep-asli.pdf', $rxA->document_original_name);
        $this->assertNotNull($rxA->document_uploaded_at);
        // Tidak tersimpan di disk public.
        Storage::disk('public')->assertMissing($rxA->document_path);

        // Download web oleh outlet yang berhak.
        $dl = $this->actingAs($apotekerA)->get(route('pharmacy.prescriptions.document.download', $rxA))->assertOk();
        $this->assertStringContainsString('application/pdf', $dl->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $dl->headers->get('Content-Disposition'));

        // Outlet lain ditolak (403/404).
        $this->assertContains(
            $this->actingAs($apotekerB)->get(route('pharmacy.prescriptions.document.download', $rxA))->status(),
            [403, 404]
        );
        $this->assertContains(
            $this->actingAs($apotekerB)->post(route('pharmacy.prescriptions.document.store', $rxA), [
                'document' => UploadedFile::fake()->create('resep.pdf', 10, 'application/pdf'),
            ])->status(),
            [403, 404]
        );

        // Upload API & download API.
        $this->actingAs($apotekerA, 'api')->post("/api/v1/pharmacy/prescriptions/{$rxA->id}/document", [
            'document' => UploadedFile::fake()->create('resep-api.png', 50, 'image/png'),
        ])->assertCreated()->assertJsonPath('data.document_original_name', 'resep-api.png');
        $oldPath = $rxA->document_path;
        $rxA->refresh();
        $this->assertNotSame($oldPath, $rxA->document_path);
        Storage::disk('local')->assertMissing($oldPath);
        $apiDl = $this->actingAs($apotekerA, 'api')->get("/api/v1/pharmacy/prescriptions/{$rxA->id}/document")->assertOk();
        $this->assertStringContainsString('image/png', $apiDl->headers->get('Content-Type'));
        $this->assertContains(
            $this->actingAs($apotekerB, 'api')->get("/api/v1/pharmacy/prescriptions/{$rxA->id}/document")->status(),
            [403, 404]
        );

        // File tipe berbahaya ditolak.
        $this->actingAs($apotekerA, 'api')->post("/api/v1/pharmacy/prescriptions/{$rxA->id}/document", [
            'document' => UploadedFile::fake()->create('shell.php', 5, 'application/x-php'),
        ])->assertStatus(422);

        // Dokumen resep outlet B belum ada -> 404 saat download oleh yang berhak.
        $this->actingAs($apotekerB, 'api')->get("/api/v1/pharmacy/prescriptions/{$rxB->id}/document")->assertStatus(404);
    }

    public function test_controlled_report_receipts_dispensing_and_exports(): void
    {
        $outlet = $this->outlet('C', 'Apotek Kontrol');
        $owner = $this->owner();
        $apoteker = $this->apoteker($outlet);
        $pm = $this->paymentMethod();
        $supplier = Supplier::create(['name' => 'PT Obat Khusus', 'active' => true]);
        $narcotic = $this->medicine([
            'outlet_id' => $outlet->id, 'name' => 'Morfin 10mg', 'prescription_class' => 'narkotika',
            'requires_prescription' => true, 'selling_price' => 50000, 'cost_price' => 0, 'unit_id' => $this->unit('TABN'.uniqid())->id,
        ]);
        auth('web')->login($owner);

        $po = PurchaseOrder::create([
            'po_number' => 'PO-NARC-'.uniqid(), 'supplier_id' => $supplier->id, 'outlet_id' => $outlet->id,
            'user_id' => $owner->id, 'total_amount' => 100000, 'status' => 'ordered',
        ]);
        $poi = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id, 'product_id' => $narcotic->id,
            'quantity' => 10, 'unit_price' => 10000, 'subtotal' => 100000,
        ]);
        $receipt = app(\App\Services\Pharmacy\PurchaseReceivingService::class)->receive($po, [
            'idempotency_key' => 'narc-recv-1',
            'items' => [[
                'purchase_order_item_id' => $poi->id, 'quantity' => 10,
                'batch_number' => 'NARC-LOT-1', 'expiry_date' => today()->addMonths(6)->toDateString(),
                'unit_cost' => 10000,
            ]],
        ], $owner->id);
        $batch = $receipt->items()->first()->batch;

        $rx = $this->makeVerifiedRx($outlet, $owner, $narcotic, 4);
        app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'prescription_id' => $rx->id,
            'items' => [['product_id' => $narcotic->id, 'quantity' => 4, 'prescription_item_id' => $rx->items->first()->id]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 200000]],
            'use_tax' => false,
        ], $owner->id);

        // API report controlled.
        $res = $this->actingAs($apoteker, 'api')
            ->getJson('/api/v1/pharmacy/reports/controlled?outlet_id='.$outlet->id.'&start_date='.today()->toDateString().'&end_date='.today()->toDateString())
            ->assertOk()->assertJsonStructure(['data']);
        $report = $res->json('data.0');
        $this->assertEquals(10.0, $report['totals']['purchase_quantity']);
        $this->assertEquals(4.0, $report['totals']['dispensing_quantity']);
        $this->assertSame('NARC-LOT-1', $report['purchases'][0]['batch_number']);
        $this->assertSame('Morfin 10mg', $report['dispensing'][0]['product_name']);
        $this->assertStringContainsString('NARC-LOT-1', $report['dispensing'][0]['batch_numbers']);
        $summaryRow = collect($report['summary'])->firstWhere('product_id', $narcotic->id);
        $this->assertEquals(6.0, $summaryRow['available_stock']);
        $this->assertEquals(4.0, $summaryRow['dispensed_quantity']);

        // Web reports page + settings branches pages render.
        foreach (['/app/pharmacy/reports', '/app/pharmacy/branches', '/app/pharmacy/settings', '/app/pharmacy/inventory', '/app/pharmacy/purchases', '/app/pharmacy/returns', '/app/pharmacy/pos'] as $url) {
            $this->actingAs($apoteker)->get($url)->assertOk();
        }
        $reportsPage = $this->actingAs($apoteker)->get('/app/pharmacy/reports?outlet_id='.$outlet->id)->assertOk();
        $reportsPage->assertSee('Rekap obat terkontrol');

        // Exports PDF & XLSX untuk semua jenis laporan.
        foreach (['finance', 'expiry', 'inventory', 'controlled', 'branches'] as $reportType) {
            $pdf = $this->actingAs($apoteker)->get("/app/pharmacy/export/{$reportType}/pdf?outlet_id={$outlet->id}");
            $pdf->assertOk();
            $this->assertStringContainsString('application/pdf', $pdf->headers->get('Content-Type'));
            $xlsx = $this->actingAs($apoteker)->get("/app/pharmacy/export/{$reportType}/xlsx?outlet_id={$outlet->id}");
            $xlsx->assertOk();
            $this->assertStringContainsString('spreadsheetml', $xlsx->headers->get('Content-Type'));
        }

        // User tanpa view-farmasi ditolak.
        $kasir = $this->staff('kasir', [$outlet]);
        $this->actingAs($kasir)->get("/app/pharmacy/export/finance/pdf?outlet_id={$outlet->id}")->assertStatus(403);
        // Outlet asing ditolak.
        $outletB = $this->outlet('Z', 'Apotek Lain');
        $this->actingAs($apoteker)->get("/app/pharmacy/export/finance/pdf?outlet_id={$outletB->id}")->assertStatus(403);
    }

    public function test_pharmacy_pos_web_checkout_with_prescription_and_fefo(): void
    {
        $outlet = $this->outlet('P', 'Apotek POS');
        $owner = $this->owner();
        $apoteker = $this->apoteker($outlet);
        $pm = $this->paymentMethod();
        $medicine = $this->medicine([
            'outlet_id' => $outlet->id, 'prescription_class' => 'keras', 'requires_prescription' => true,
            'selling_price' => 10000, 'cost_price' => 0, 'unit_id' => $this->unit('TABP'.uniqid())->id,
        ]);
        auth('web')->login($owner);
        $batch = $this->receive($medicine, 10, 'POS-LOT', today()->addMonths(3)->toDateString(), 6000);
        $rx = $this->makeVerifiedRx($outlet, $owner, $medicine, 5);
        $item = $rx->items->first();

        // Halaman POS memuat data resep & produk.
        $page = $this->actingAs($apoteker)->get('/app/pharmacy/pos?outlet_id='.$outlet->id)->assertOk();
        $page->assertSee('POS Farmasi')->assertSee($rx->prescription_number);

        // Checkout via web dengan item resep.
        $res = $this->actingAs($apoteker)->post(route('pharmacy.pos.checkout'), [
            'outlet_id' => $outlet->id,
            'payment_method_id' => $pm->id,
            'paid_amount' => 30000,
            'prescription_id' => $rx->id,
            'client_uuid' => 'pos-web-rx-1',
            'items' => [[
                'product_id' => $medicine->id,
                'quantity' => 3,
                'prescription_item_id' => $item->id,
            ]],
        ]);
        $order = Order::withoutGlobalScope(OutletScope::class)->firstOrFail();
        $res->assertRedirect('/app/orders/'.$order->id.'/receipt');
        $this->assertSame(3, (int) $order->orderItems()->first()->quantity);
        $this->assertSame(Prescription::STATUS_PARTIALLY_DISPENSED, $rx->fresh()->status);
        $this->assertEquals(7.0, (float) $batch->fresh()->quantity_available);
        $this->assertEquals(18000.0, (float) $order->orderItems()->first()->cogs_total);

        // Tanpa resep untuk obat keras ditolak dan tidak membuat order baru.
        $this->actingAs($apoteker)->from('/app/pharmacy/pos?outlet_id='.$outlet->id)->post(route('pharmacy.pos.checkout'), [
            'outlet_id' => $outlet->id,
            'payment_method_id' => $pm->id,
            'paid_amount' => 10000,
            'items' => [['product_id' => $medicine->id, 'quantity' => 1]],
        ])->assertRedirect('/app/pharmacy/pos?outlet_id='.$outlet->id)->assertSessionHasErrors();
        $this->assertSame(1, Order::withoutGlobalScope(OutletScope::class)->count());
        $this->assertEquals(7.0, (float) $batch->fresh()->quantity_available);
    }

    public function test_web_purchase_receiving_return_flow_and_settings_validation(): void
    {
        $outlet = $this->outlet('W', 'Apotek Web');
        $owner = $this->owner();
        $apoteker = $this->apoteker($outlet);
        $pm = $this->paymentMethod();
        $supplier = Supplier::create(['name' => 'PT Web Farma', 'active' => true]);
        $medicine = $this->medicine(['outlet_id' => $outlet->id, 'selling_price' => 10000, 'cost_price' => 0, 'unit_id' => $this->unit('TABW'.uniqid())->id]);
        $po = PurchaseOrder::create([
            'po_number' => 'PO-WEB-'.uniqid(), 'supplier_id' => $supplier->id, 'outlet_id' => $outlet->id,
            'user_id' => $owner->id, 'total_amount' => 50000, 'status' => 'ordered',
        ]);
        $poi = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id, 'product_id' => $medicine->id,
            'quantity' => 5, 'unit_price' => 10000, 'subtotal' => 50000,
        ]);
        $this->actingAs($apoteker)->get('/app/pharmacy/purchases?outlet_id='.$outlet->id.'&po_id='.$po->id)
            ->assertOk()->assertSee($po->po_number);

        // Terima via web.
        $this->actingAs($apoteker)->post(route('pharmacy.purchases.receive'), [
            'outlet_id' => $outlet->id,
            'purchase_order_id' => $po->id,
            'idempotency_key' => 'web-grn-test-1',
            'items' => [[
                'purchase_order_item_id' => $poi->id,
                'batch_number' => 'WEB-GRN-LOT',
                'expiry_date' => today()->addMonths(6)->toDateString(),
                'quantity' => 5,
                'unit_cost' => 10000,
            ]],
        ])->assertRedirect('/app/pharmacy/purchases?outlet_id='.$outlet->id);
        $this->assertSame('received', $po->fresh()->status);
        $this->assertSame(5, (int) $medicine->fresh()->current_stock);
        $batch = ProductBatch::withoutGlobalScope(OutletScope::class)->firstOrFail();

        // Jual via CheckoutService lalu retur damaged via web flow.
        auth('web')->login($owner);
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $medicine->id, 'quantity' => 2]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 20000]],
            'use_tax' => false,
        ], $owner->id);

        $this->actingAs($apoteker)->get('/app/pharmacy/returns/baru?outlet_id='.$outlet->id.'&order_id='.$order->id)
            ->assertOk()->assertSee($order->order_number)->assertSee('WEB-GRN-LOT');
        $this->actingAs($apoteker)->post(route('pharmacy.returns.store'), [
            'order_id' => $order->id,
            'reason' => 'Rusak',
            'items' => [[
                'product_id' => $medicine->id,
                'quantity' => 1,
                'unit_price' => 10000,
                'batch_id' => $batch->id,
                'disposition' => 'damaged',
            ]],
        ])->assertRedirect('/app/pharmacy/returns?outlet_id='.$outlet->id);
        $retur = Retur::withoutGlobalScope(OutletScope::class)->latest('id')->firstOrFail();
        $this->assertSame('pending', $retur->status);
        $this->actingAs($apoteker)->get('/app/pharmacy/returns?outlet_id='.$outlet->id)->assertOk()->assertSee($retur->return_number);
        $this->actingAs($apoteker)->post(route('pharmacy.returns.complete', $retur))
            ->assertRedirect('/app/pharmacy/returns?outlet_id='.$outlet->id);
        $this->assertSame('completed', $retur->fresh()->status);
        $this->assertEquals(3.0, (float) $batch->fresh()->quantity_available);
        $this->assertEquals(1.0, (float) $batch->fresh()->quantity_quarantined);
        $this->assertSame(4, (int) $medicine->fresh()->current_stock);

        // Settings update & validasi.
        $this->actingAs($apoteker)->get('/app/pharmacy/settings')->assertOk();
        $this->actingAs($apoteker)->put(route('pharmacy.settings.update'), [
            'thresholds' => '90,30,7',
            'validity_days' => 30,
        ])->assertRedirect('/app/pharmacy/settings');
        $this->assertSame('90,30,7', SystemSetting::getValue('pharmacy_expiry_thresholds'));
        $this->assertSame('30', SystemSetting::getValue('pharmacy_prescription_validity_days'));
        $this->actingAs($apoteker)->put(route('pharmacy.settings.update'), [
            'thresholds' => '90,abc',
            'validity_days' => 30,
        ])->assertSessionHasErrors('thresholds');
        $this->assertSame('90,30,7', SystemSetting::getValue('pharmacy_expiry_thresholds'));
    }

    public function test_expiry_command_can_send_database_notification(): void
    {
        $outlet = $this->outlet('N', 'Apotek Notif');
        $owner = $this->owner();
        $product = $this->medicine(['outlet_id' => $outlet->id]);
        auth('web')->login($owner);
        $this->receive($product, 2, 'NOTIF-LOT', today()->addDays(5)->toDateString(), 1000);

        \Illuminate\Support\Facades\Artisan::call('pharmacy:expiry-alerts', [
            '--outlet' => $outlet->id,
            '--notify' => true,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $owner->id,
            'notifiable_type' => User::class,
            'type' => \App\Notifications\PharmacyExpiryAlert::class,
        ]);
        $notification = \Illuminate\Notifications\DatabaseNotification::where('notifiable_id', $owner->id)->latest('created_at')->firstOrFail();
        $this->assertSame('pharmacy_expiry_alert', $notification->data['type']);
        $this->assertSame('/app/pharmacy/expiration?outlet_id='.$outlet->id, $notification->data['url']);
    }

    public function test_supplier_return_web_form_exposes_batches_and_accepts_batch_selection(): void
    {
        $outlet = $this->outlet('SW', 'Apotek Supplier Web');
        $owner = $this->owner();
        $apoteker = $this->apoteker($outlet);
        $supplier = Supplier::create(['name' => 'PT Web Retur', 'active' => true]);
        $medicine = $this->medicine(['outlet_id' => $outlet->id, 'unit_id' => $this->unit('TABSW'.uniqid())->id]);
        auth('web')->login($owner);
        $batch = $this->receive($medicine, 8, 'SUP-WEB-LOT', today()->addMonths(3)->toDateString(), 4000);

        $this->actingAs($apoteker)->get('/app/sales/supplier-returns/baru')
            ->assertOk()->assertSee('SUP-WEB-LOT');

        $this->actingAs($apoteker)->post(route('sales.supplier-returns.store'), [
            'supplier_id' => $supplier->id,
            'outlet_id' => $outlet->id,
            'reason' => 'Retur batch web',
            'items' => [[
                'product_id' => $medicine->id,
                'batch_id' => $batch->id,
                'quantity' => 3,
                'unit_price' => 4000,
            ]],
        ])->assertRedirect('/app/pharmacy/purchases?outlet_id='.$outlet->id);
        $retur = SupplierReturn::withoutGlobalScope(OutletScope::class)->latest('id')->firstOrFail();
        $this->assertSame($batch->id, (int) $retur->items()->first()->batch_id);
        $this->actingAs($apoteker)->post(route('sales.supplier-returns.receive', $retur))
            ->assertRedirect('/app/pharmacy/purchases?outlet_id='.$outlet->id);
        $this->assertSame('received', $retur->fresh()->status);
        $this->assertEquals(5.0, (float) $batch->fresh()->quantity_available);
        $this->assertSame(5, (int) $medicine->fresh()->current_stock);
    }

    public function test_batch_stock_transfer_between_outlets_moves_batch_and_is_validated(): void
    {
        $outletA = $this->outlet('TA', 'Apotek Asal');
        $outletB = $this->outlet('TB', 'Apotek Tujuan');
        $owner = $this->owner();
        $apoteker = $this->apoteker($outletA);
        $apoteker->outlets()->attach($outletB->id);
        $medicine = $this->medicine(['outlet_id' => $outletA->id, 'unit_id' => $this->unit('TABT'.uniqid())->id]);
        auth('web')->login($owner);
        $batch = $this->receive($medicine, 5, 'TRF-LOT', today()->addMonths(4)->toDateString(), 2000);

        $create = $this->actingAs($apoteker, 'api')->postJson('/api/v1/stock-transfers', [
            'from_outlet_id' => $outletA->id,
            'to_outlet_id' => $outletB->id,
            'notes' => 'Mutasi batch',
            'items' => [['product_id' => $medicine->id, 'batch_id' => $batch->id, 'quantity' => 3]],
        ])->assertCreated();
        $transferId = $create->json('data.id');
        $this->actingAs($apoteker, 'api')->postJson("/api/v1/stock-transfers/{$transferId}/send")->assertOk();
        $this->actingAs($apoteker, 'api')->postJson("/api/v1/stock-transfers/{$transferId}/receive")->assertOk();

        $this->assertEquals(2.0, (float) $batch->fresh()->quantity_available);
        $dest = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletB->id)->where('product_id', $medicine->id)->firstOrFail();
        $this->assertEquals(3.0, (float) $dest->quantity_available);
        $this->assertSame('TRF-LOT', $dest->batch_number);
        // Total stok fisik produk tidak berubah (pindah outlet, bukan jual).
        $this->assertSame(5, (int) $medicine->fresh()->current_stock);
        $this->assertDatabaseHas('inventory_ledgers', ['type' => 'transfer_out', 'batch_id' => $batch->id]);
        $this->assertDatabaseHas('inventory_ledgers', ['type' => 'transfer_in', 'batch_id' => $dest->id]);

        // Transfer melebihi stok batch gagal saat receive; status tetap sent.
        $bad = $this->actingAs($apoteker, 'api')->postJson('/api/v1/stock-transfers', [
            'from_outlet_id' => $outletA->id,
            'to_outlet_id' => $outletB->id,
            'items' => [['product_id' => $medicine->id, 'batch_id' => $batch->id, 'quantity' => 99]],
        ])->assertCreated();
        $badId = $bad->json('data.id');
        $this->actingAs($apoteker, 'api')->postJson("/api/v1/stock-transfers/{$badId}/send")->assertOk();
        $this->actingAs($apoteker, 'api')->postJson("/api/v1/stock-transfers/{$badId}/receive")->assertStatus(422);
        $this->assertSame('sent', \App\Models\StockTransfer::find($badId)->status);
        $this->assertEquals(2.0, (float) $batch->fresh()->quantity_available);
    }

    public function test_profitability_by_category_and_medicine_and_compounding_label_print(): void
    {
        $outlet = $this->outlet('PR', 'Apotek Profit');
        $other = $this->outlet('PR2', 'Apotek Lain');
        $owner = $this->owner();
        $apoteker = $this->apoteker($outlet);
        $otherApoteker = $this->apoteker($other);
        $pm = $this->paymentMethod();
        $category = \App\Models\Category::create(['name' => 'Analgesik QA', 'slug' => 'analgesik-qa-'.uniqid(), 'active' => true]);
        $medicine = $this->medicine([
            'outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Paracetamol Profit QA',
            'selling_price' => 10000, 'cost_price' => 0, 'unit_id' => $this->unit('TABPR'.uniqid())->id,
        ]);
        auth('web')->login($owner);
        $this->receive($medicine, 10, 'PROFIT-LOT', today()->addMonths(3)->toDateString(), 4000);

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $medicine->id, 'quantity' => 3]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 30000]],
            'use_tax' => false,
        ], $owner->id);
        $this->assertSame(3, (int) $order->orderItems()->first()->quantity);

        $res = $this->actingAs($apoteker, 'api')
            ->getJson('/api/v1/pharmacy/reports/profitability?outlet_id='.$outlet->id.'&start_date='.today()->toDateString().'&end_date='.today()->toDateString())
            ->assertOk();
        $data = $res->json('data.0');
        $cat = collect($data['by_category'])->firstWhere('category_id', $category->id);
        $med = collect($data['by_medicine'])->firstWhere('product_id', $medicine->id);
        $this->assertNotNull($cat);
        $this->assertNotNull($med);
        $this->assertEquals(30000.0, $cat['revenue']);
        $this->assertEquals(12000.0, $cat['cogs']);
        $this->assertEquals(18000.0, $cat['profit']);
        $this->assertEquals(60.0, $cat['margin_percent']);
        $this->assertEquals(18000.0, $med['profit']);
        // Outlet asing ditolak.
        $this->actingAs($apoteker, 'api')->getJson('/api/v1/pharmacy/reports/profitability?outlet_id='.$other->id)->assertStatus(403);

        // Label racikan dapat dicetak dan terisolasi per outlet.
        $rx = $this->makeVerifiedRx($outlet, $owner, $medicine, 3);
        $prep = app(\App\Services\Pharmacy\CompoundingService::class)->create([
            'outlet_id' => $outlet->id, 'prescription_id' => $rx->id, 'preparation_type' => 'kapsul',
            'name' => 'Kapsul Profit QA', 'quantity' => 3,
            'ingredients' => [['product_id' => $medicine->id, 'quantity' => 1]],
        ], $owner);
        $prep = app(\App\Services\Pharmacy\CompoundingService::class)->verify($prep, $owner);
        $this->actingAs($apoteker)->get(route('pharmacy.compounding.label', $prep))
            ->assertOk()->assertSee($prep->preparation_number)->assertSee('Kapsul Profit QA')->assertSee('Pasien Uji');
        $this->assertContains(
            $this->actingAs($otherApoteker)->get(route('pharmacy.compounding.label', $prep))->status(),
            [403, 404]
        );
    }

    public function test_prescription_refill_count_controls_repeat_dispensing(): void
    {
        $outlet = $this->outlet('RF', 'Apotek Refill');
        $owner = $this->owner();
        $pm = $this->paymentMethod();
        $medicine = $this->medicine([
            'outlet_id' => $outlet->id, 'prescription_class' => 'keras', 'requires_prescription' => true,
            'selling_price' => 10000, 'cost_price' => 0, 'unit_id' => $this->unit('TABRF'.uniqid())->id,
        ]);
        auth('web')->login($owner);
        $this->receive($medicine, 10, 'REFILL-LOT', today()->addMonths(3)->toDateString(), 5000);

        $rxSvc = app(PrescriptionService::class);
        $rx = $rxSvc->create([
            'outlet_id' => $outlet->id, 'patient_name' => 'Rina', 'practitioner_name' => 'dr. Refill',
            'prescribed_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $medicine->id, 'quantity_prescribed' => 2,
                'refill_allowed' => true, 'refill_count' => 1,
            ]],
        ], $owner);
        $rx = $rxSvc->verify($rx, $owner);
        $item = $rx->items()->firstOrFail();
        $this->assertEquals(4.0, (float) $item->totalAuthorizedQuantity());

        $checkout = app(CheckoutService::class);
        $payload = [
            'outlet_id' => $outlet->id, 'prescription_id' => $rx->id,
            'items' => [['product_id' => $medicine->id, 'quantity' => 2, 'prescription_item_id' => $item->id]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 20000]],
            'use_tax' => false,
        ];
        $checkout->checkout($payload, $owner->id);
        $this->assertSame(Prescription::STATUS_PARTIALLY_DISPENSED, $rx->fresh()->status);
        $this->assertEquals(2.0, (float) $item->fresh()->remainingQuantity());
        $this->assertSame(0, (int) $item->fresh()->refill_used);

        $checkout->checkout($payload, $owner->id);
        $this->assertSame(Prescription::STATUS_DISPENSED, $rx->fresh()->status);
        $this->assertEquals(4.0, (float) $item->fresh()->quantity_dispensed);
        $this->assertSame(1, (int) $item->fresh()->refill_used);
        $this->assertEquals(6.0, (float) ProductBatch::withoutGlobalScope(OutletScope::class)->first()->quantity_available);

        $this->expectException(ValidationException::class);
        $checkout->checkout($payload, $owner->id);
    }

    public function test_prescription_validity_days_setting_blocks_old_prescription(): void
    {
        $outlet = $this->outlet('V', 'Apotek Validitas');
        $owner = $this->owner();
        $pm = $this->paymentMethod();
        $medicine = $this->medicine(['outlet_id' => $outlet->id, 'prescription_class' => 'keras', 'requires_prescription' => true, 'cost_price' => 0, 'unit_id' => $this->unit('TABV'.uniqid())->id]);
        auth('web')->login($owner);
        $this->receive($medicine, 5, 'VAL-LOT', today()->addMonths(3)->toDateString(), 1000);
        $hasRx = $this->staff('apoteker', [$outlet], ['verify-prescription', 'view-farmasi', 'create-farmasi']);
        $rx = app(PrescriptionService::class)->create([
            'outlet_id' => $outlet->id, 'patient_name' => 'Lama', 'practitioner_name' => 'dr. Lama',
            'prescribed_date' => today()->subDays(10)->toDateString(),
            'items' => [['product_id' => $medicine->id, 'quantity_prescribed' => 2]],
        ], $owner);
        $rx = app(PrescriptionService::class)->verify($rx, $hasRx);
        SystemSetting::setValue('pharmacy_prescription_validity_days', '7');

        try {
            app(CheckoutService::class)->checkout([
                'outlet_id' => $outlet->id,
                'prescription_id' => $rx->id,
                'items' => [['product_id' => $medicine->id, 'quantity' => 1, 'prescription_item_id' => $rx->items->first()->id]],
                'payments' => [['payment_method_id' => $pm->id, 'amount' => 10000]],
                'use_tax' => false,
            ], $owner->id);
            $this->fail('Resep melewati masa berlaku seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('prescription_id', $e->errors());
        }
        $this->assertSame(0, Order::withoutGlobalScope(OutletScope::class)->count());
    }

    public function test_supplier_return_is_batch_aware_via_api_and_rejects_insufficient_batch(): void
    {
        $outlet = $this->outlet('S', 'Apotek Supplier');
        $owner = $this->owner();
        $apoteker = $this->apoteker($outlet);
        $supplier = Supplier::create(['name' => 'PT Retur', 'active' => true]);
        $medicine = $this->medicine(['outlet_id' => $outlet->id, 'cost_price' => 0, 'unit_id' => $this->unit('TABS'.uniqid())->id]);
        auth('web')->login($owner);
        $batch = $this->receive($medicine, 10, 'SUP-LOT', today()->addMonths(4)->toDateString(), 5000);

        $res = $this->actingAs($apoteker, 'api')->postJson('/api/v1/pharmacy/supplier-returns', [
            'supplier_id' => $supplier->id,
            'outlet_id' => $outlet->id,
            'reason' => 'Kemasan rusak dari pabrik',
            'items' => [[
                'product_id' => $medicine->id,
                'batch_id' => $batch->id,
                'quantity' => 4,
                'unit_price' => 5000,
            ]],
        ])->assertCreated();
        $returnId = $res->json('data.id');
        $this->assertSame('draft', $res->json('data.status'));

        $this->actingAs($apoteker, 'api')->postJson("/api/v1/pharmacy/supplier-returns/{$returnId}/receive")
            ->assertOk()->assertJsonPath('data.status', 'received');
        $this->assertEquals(6.0, (float) $batch->fresh()->quantity_available);
        $this->assertSame(6, (int) $medicine->fresh()->current_stock);
        $this->assertDatabaseHas('inventory_ledgers', ['type' => 'supplier_return', 'batch_id' => $batch->id]);

        // Retur berikutnya melebihi stok batch -> ditolak & status tetap draft.
        $big = $this->actingAs($apoteker, 'api')->postJson('/api/v1/pharmacy/supplier-returns', [
            'supplier_id' => $supplier->id,
            'outlet_id' => $outlet->id,
            'reason' => 'Over',
            'items' => [[
                'product_id' => $medicine->id, 'batch_id' => $batch->id, 'quantity' => 99, 'unit_price' => 5000,
            ]],
        ])->assertCreated();
        $bigId = $big->json('data.id');
        $this->actingAs($apoteker, 'api')->postJson("/api/v1/pharmacy/supplier-returns/{$bigId}/receive")
            ->assertStatus(422);
        $this->assertSame('draft', SupplierReturn::withoutGlobalScope(OutletScope::class)->find($bigId)->status);
        $this->assertEquals(6.0, (float) $batch->fresh()->quantity_available);

        // Outlet asing ditolak.
        $outletB = $this->outlet('S2', 'Apotek Lain');
        $apotekerB = $this->apoteker($outletB);
        $this->assertContains(
            $this->actingAs($apotekerB, 'api')->postJson("/api/v1/pharmacy/supplier-returns/{$returnId}/receive")->status(),
            [403, 404]
        );
    }
}
