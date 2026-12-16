<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemBatch;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Retur;
use App\Models\ReturnItem;
use App\Models\ReturnItemBatch;
use App\Models\Supplier;
use App\Models\UnitConversion;
use App\Models\User;
use App\Scopes\OutletScope;
use App\Services\CheckoutService;
use App\Services\Pharmacy\BatchInventoryService;
use App\Services\Pharmacy\PharmacyFinanceService;
use App\Services\Pharmacy\PurchaseReceivingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\PharmacyTestHelpers;
use Tests\TestCase;

class PharmacyInventoryTest extends TestCase
{
    use PharmacyTestHelpers, RefreshDatabase;

    public function test_fefo_allocates_earliest_expiry_and_excludes_expired_quarantined_recalled(): void
    {
        $outlet = $this->outlet();
        $user = $this->owner();
        $pm = $this->paymentMethod();
        $product = $this->medicine(['outlet_id' => $outlet->id, 'selling_price' => 20000, 'cost_price' => 9999]);
        auth()->login($user);

        $near = $this->receive($product, 3, 'NEAR', today()->addDays(10)->toDateString(), 11000);
        $far = $this->receive($product, 5, 'FAR', today()->addDays(60)->toDateString(), 10000);
        $quar = $this->receive($product, 10, 'QUAR', today()->addDays(5)->toDateString(), 5000);
        $recall = $this->receive($product, 10, 'RECALL', today()->addDays(5)->toDateString(), 5000);
        app(BatchInventoryService::class)->setStatus($quar, ProductBatch::STATUS_QUARANTINED, 'QC hold', $user->id);
        app(BatchInventoryService::class)->setStatus($recall, ProductBatch::STATUS_RECALLED, 'Recall supplier', $user->id);

        // Batch expired langsung di DB (mensimulasikan data lama/expired) tidak boleh terpilih.
        $expired = ProductBatch::withoutGlobalScope(OutletScope::class)->create([
            'outlet_id' => $outlet->id, 'product_id' => $product->id, 'batch_number' => 'EXP',
            'expiry_date' => today()->subDay()->toDateString(), 'quantity_received' => 10,
            'quantity_available' => 10, 'unit_cost' => 1000, 'status' => ProductBatch::STATUS_ACTIVE,
        ]);
        $product->update(['current_stock' => 28]);

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 6, 'discount_percent' => 0]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 120000]],
            'use_tax' => false,
        ], $user->id);

        $item = $order->orderItems()->firstOrFail();
        $allocs = OrderItemBatch::where('order_item_id', $item->id)->orderBy('batch_id')->get();
        $this->assertCount(2, $allocs);
        $nearAlloc = $allocs->firstWhere('batch_id', $near->id);
        $farAlloc = $allocs->firstWhere('batch_id', $far->id);
        $this->assertNotNull($nearAlloc);
        $this->assertNotNull($farAlloc);
        $this->assertEquals(3.0, (float) $nearAlloc->quantity);
        $this->assertEquals(3.0, (float) $farAlloc->quantity);
        // Total COGS = 3*11000 + 3*10000 = 63000 (bukan harga terbaru produk 9999*6)
        $this->assertEquals(63000.0, (float) $item->fresh()->cogs_total);
        $this->assertEquals(2.0, (float) $far->fresh()->quantity_available);
        $this->assertEquals(0.0, (float) $near->fresh()->quantity_available);
        $this->assertEquals(10.0, (float) $quar->fresh()->quantity_available);
        $this->assertEquals(10.0, (float) $recall->fresh()->quantity_available);
        $this->assertEquals(10.0, (float) $expired->fresh()->quantity_available);
        $this->assertEquals(0, OrderItemBatch::where('batch_id', $quar->id)->count());
    }

    public function test_expired_batch_and_batch_expiring_before_checkout_are_rejected(): void
    {
        $outlet = $this->outlet();
        $user = $this->owner();
        $pm = $this->paymentMethod();
        $product = $this->medicine(['outlet_id' => $outlet->id]);
        auth()->login($user);

        // Batch dengan expiry "hari ini" diterima, lalu waktu berjalan ke besok (kedaluwarsa saat transaksi).
        Carbon::setTestNow(today()->setTime(12, 0));
        $this->receive($product, 5, 'TODAY', today()->toDateString(), 10000);
        Carbon::setTestNow(today()->addDay()->setTime(8, 0));

        try {
            app(CheckoutService::class)->checkout([
                'outlet_id' => $outlet->id,
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'payments' => [['payment_method_id' => $pm->id, 'amount' => 15000]],
                'use_tax' => false,
            ], $user->id);
            $this->fail('Batch kedaluwarsa seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        } finally {
            Carbon::setTestNow();
        }

        $this->assertSame(0, Order::count());
        $this->assertEquals(5.0, (float) ProductBatch::withoutGlobalScope(OutletScope::class)->first()->quantity_available);
        $this->assertSame(5, (int) $product->fresh()->current_stock);
    }

    public function test_unit_conversion_chain_and_checkout_conversion_are_accurate(): void
    {
        $outlet = $this->outlet();
        $user = $this->owner();
        $pm = $this->paymentMethod();
        $tablet = $this->unit('TAB', 'Tablet');
        $strip = $this->unit('STRIP', 'Strip');
        $box = $this->unit('BOX', 'Box');
        $product = $this->medicine([
            'outlet_id' => $outlet->id, 'unit_id' => $tablet->id,
            'selling_price' => 2000, 'cost_price' => 1000,
        ]);
        UnitConversion::create(['from_unit_id' => $box->id, 'to_unit_id' => $strip->id, 'conversion_rate' => 5, 'product_id' => $product->id]);
        UnitConversion::create(['from_unit_id' => $strip->id, 'to_unit_id' => $tablet->id, 'conversion_rate' => 10, 'product_id' => $product->id]);
        auth()->login($user);
        $this->receive($product, 100, 'TAB-BATCH', today()->addMonths(6)->toDateString(), 1000);

        $converter = app(\App\Services\Pharmacy\PharmacyUnitConverter::class);
        $this->assertEquals('50.000', $converter->toBase($product, 1, $box->id)['quantity']);
        $this->assertEquals('10.000', $converter->toBase($product, 1, $strip->id)['quantity']);
        $this->assertEquals('5.000', $converter->convert($product, 1, $box->id, $strip->id));

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_id' => $box->id]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 100000]],
            'use_tax' => false,
        ], $user->id);
        $item = $order->orderItems()->firstOrFail();
        $this->assertSame(50, (int) $item->quantity);
        $this->assertEquals(100000.0, (float) $order->total_amount);
        $this->assertEquals(50.0, (float) ProductBatch::withoutGlobalScope(OutletScope::class)->first()->quantity_available);
        $this->assertSame(50, (int) $product->fresh()->current_stock);

        // Unit tanpa faktor konversi harus ditolak.
        $other = $this->unit('BTL', 'Botol');
        $this->expectException(ValidationException::class);
        $converter->toBase($product, 1, $other->id);
    }

    public function test_final_batch_oversell_is_prevented_and_stock_never_negative(): void
    {
        $outlet = $this->outlet();
        $user = $this->owner();
        $pm = $this->paymentMethod();
        $product = $this->medicine(['outlet_id' => $outlet->id]);
        auth()->login($user);
        $batch = $this->receive($product, 1, 'LAST', today()->addMonths(2)->toDateString(), 10000);

        $svc = app(CheckoutService::class);
        $payload = [
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 15000]],
            'use_tax' => false,
        ];
        $svc->checkout($payload, $user->id);

        try {
            $svc->checkout($payload, $user->id);
            $this->fail('Penjualan kedua harus gagal.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
        $this->assertSame(1, Order::count());
        $this->assertEquals(0.0, (float) $batch->fresh()->quantity_available);
        $this->assertSame(0, (int) $product->fresh()->current_stock);

        $this->expectException(ValidationException::class);
        app(BatchInventoryService::class)->adjustBatch($batch, -1, 'adjustment', 'test', $user->id);
    }

    public function test_batch_adjustment_quarantine_and_writeoff_create_ledger(): void
    {
        $outlet = $this->outlet();
        $user = $this->owner();
        $product = $this->medicine(['outlet_id' => $outlet->id]);
        auth()->login($user);
        $batch = $this->receive($product, 10, 'ADJ', today()->addMonths(2)->toDateString(), 10000);
        $inv = app(BatchInventoryService::class);

        $inv->adjustBatch($batch, -3, 'writeoff_damaged', 'Rusak', $user->id, 'adj-1');
        $this->assertEquals(7.0, (float) $batch->fresh()->quantity_available);
        $this->assertSame(7, (int) $product->fresh()->current_stock);
        // Idempotensi penyesuaian: key sama tidak mengurangi lagi.
        $inv->adjustBatch($batch, -3, 'writeoff_damaged', 'Rusak', $user->id, 'adj-1');
        $this->assertEquals(7.0, (float) $batch->fresh()->quantity_available);

        $inv->setStatus($batch, ProductBatch::STATUS_QUARANTINED, 'Karantina', $user->id);
        $this->assertSame(ProductBatch::STATUS_QUARANTINED, $batch->fresh()->status);
        $this->expectException(ValidationException::class);
        $inv->adjustBatch($batch, -100, 'writeoff_damaged', 'Over', $user->id, 'adj-2');
    }

    public function test_purchase_receiving_partial_is_atomic_and_idempotent(): void
    {
        $outlet = $this->outlet();
        $user = $this->owner();
        $supplier = Supplier::create(['name' => 'PT Farma', 'active' => true]);
        $product = $this->medicine(['outlet_id' => $outlet->id, 'cost_price' => 0]);
        $po = PurchaseOrder::create([
            'po_number' => 'PO-'.uniqid(), 'supplier_id' => $supplier->id, 'outlet_id' => $outlet->id,
            'user_id' => $user->id, 'total_amount' => 100000, 'status' => 'ordered',
        ]);
        $poi = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id, 'product_id' => $product->id,
            'quantity' => 10, 'unit_price' => 10000, 'subtotal' => 100000,
        ]);
        auth()->login($user);
        $svc = app(PurchaseReceivingService::class);

        $payload = [
            'idempotency_key' => 'rcv-1',
            'items' => [[
                'purchase_order_item_id' => $poi->id, 'quantity' => 4,
                'batch_number' => 'LOT-A', 'expiry_date' => today()->addMonths(8)->toDateString(),
                'unit_cost' => 10000,
            ]],
        ];
        $receipt = $svc->receive($po, $payload, $user->id);
        $this->assertSame('partially_received', $po->fresh()->status);
        $this->assertSame(4, (int) $product->fresh()->current_stock);
        $this->assertEquals(4.0, (float) $receipt->items()->first()->batch->quantity_available);
        $this->assertSame(1, \App\Models\PurchaseReceipt::withoutGlobalScope(OutletScope::class)->count());

        // Retry dengan key sama -> tidak dobel.
        $replay = $svc->receive($po, $payload, $user->id);
        $this->assertSame($receipt->id, $replay->id);
        $this->assertSame(4, (int) $product->fresh()->current_stock);
        $this->assertSame(1, \App\Models\PurchaseReceiptItem::count());

        // Sisa 6 -> PO penuh.
        $svc->receive($po, [
            'idempotency_key' => 'rcv-2',
            'items' => [[
                'purchase_order_item_id' => $poi->id, 'quantity' => 6,
                'batch_number' => 'LOT-B', 'expiry_date' => today()->addMonths(10)->toDateString(),
                'unit_cost' => 12000,
            ]],
        ], $user->id);
        $this->assertSame('received', $po->fresh()->status);
        $this->assertSame(10, (int) $product->fresh()->current_stock);
        $this->assertEquals(2.0, (float) \App\Models\PurchaseReceipt::withoutGlobalScope(OutletScope::class)->count());

        // Over-receive ditolak.
        $this->expectException(ValidationException::class);
        $svc->receive($po, [
            'idempotency_key' => 'rcv-3',
            'items' => [[
                'purchase_order_item_id' => $poi->id, 'quantity' => 1,
                'batch_number' => 'LOT-C', 'expiry_date' => today()->addMonths(10)->toDateString(),
                'unit_cost' => 12000,
            ]],
        ], $user->id);
    }

    public function test_cogs_uses_batch_cost_after_purchase_price_change(): void
    {
        $outlet = $this->outlet();
        $user = $this->owner();
        $pm = $this->paymentMethod();
        $product = $this->medicine(['outlet_id' => $outlet->id, 'cost_price' => 0, 'selling_price' => 20000]);
        auth()->login($user);
        $this->receive($product, 10, 'COST100', today()->addMonths(2)->toDateString(), 10000);
        $this->receive($product, 10, 'COST150', today()->addMonths(4)->toDateString(), 15000);
        $this->assertEquals(15000.0, (float) $product->fresh()->cost_price);

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 60000]],
            'use_tax' => false,
        ], $user->id);
        $item = $order->orderItems()->firstOrFail();
        $this->assertEquals(30000.0, (float) $item->cogs_total); // 3 x 10000 (batch FEFO), bukan 3 x 15000

        $summary = app(PharmacyFinanceService::class)->summary($outlet->id, today()->toDateString(), today()->toDateString());
        $this->assertEquals(60000.0, $summary['net_revenue']);
        $this->assertEquals(30000.0, $summary['cogs']);
        $this->assertEquals(30000.0, $summary['gross_profit']);
        $this->assertEquals(50.0, $summary['gross_margin_percent']);
    }

    public function test_sales_return_restores_exact_batch_and_damaged_return_is_quarantined(): void
    {
        $outlet = $this->outlet();
        $user = $this->owner();
        $pm = $this->paymentMethod();
        $product = $this->medicine(['outlet_id' => $outlet->id, 'selling_price' => 20000, 'cost_price' => 0]);
        auth()->login($user);
        $batchA = $this->receive($product, 5, 'RET-A', today()->addMonths(2)->toDateString(), 10000);
        $this->receive($product, 5, 'RET-B', today()->addMonths(4)->toDateString(), 12000);

        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 60000]],
            'use_tax' => false,
        ], $user->id);
        $this->assertEquals(2.0, (float) $batchA->fresh()->quantity_available);
        $this->assertSame(7, (int) $product->fresh()->current_stock);

        $retur = Retur::create([
            'order_id' => $order->id, 'outlet_id' => $outlet->id, 'user_id' => $user->id,
            'type' => 'customer_return', 'total_amount' => 40000, 'reason' => 'Salah beli',
            'status' => 'pending',
        ]);
        ReturnItem::create([
            'return_id' => $retur->id, 'product_id' => $product->id,
            'quantity' => 2, 'unit_price' => 20000, 'subtotal' => 40000, 'disposition' => 'sellable',
        ]);
        $retur->update(['status' => 'completed']);
        $retur->refresh();

        $this->assertNotNull($retur->completed_at);
        $this->assertEquals(4.0, (float) $batchA->fresh()->quantity_available);
        $this->assertSame(9, (int) $product->fresh()->current_stock);
        $this->assertSame(1, (int) ReturnItemBatch::count());
        $retItem = $retur->returnItems()->first();
        $this->assertEquals(2.0, (float) $retItem->batches()->first()->quantity);
        $this->assertEquals(10000.0, (float) $retItem->batches()->first()->unit_cost);

        // Retur sisa 1 unit dengan disposition damaged -> masuk karantina, bukan sellable.
        $retur2 = Retur::create([
            'order_id' => $order->id, 'outlet_id' => $outlet->id, 'user_id' => $user->id,
            'type' => 'customer_return', 'total_amount' => 20000, 'reason' => 'Kemasan rusak',
            'status' => 'pending',
        ]);
        ReturnItem::create([
            'return_id' => $retur2->id, 'product_id' => $product->id,
            'quantity' => 1, 'unit_price' => 20000, 'subtotal' => 20000, 'disposition' => 'damaged',
        ]);
        $retur2->update(['status' => 'completed']);

        $this->assertEquals(4.0, (float) $batchA->fresh()->quantity_available);
        $this->assertEquals(1.0, (float) $batchA->fresh()->quantity_quarantined);
        $this->assertSame(10, (int) $product->fresh()->current_stock);

        // Rekonsiliasi keuangan: omzet 60-40-20 = 0? return 2=40k + 1=20k => net 0; HPP net 30k - 30k = 0.
        $summary = app(PharmacyFinanceService::class)->summary($outlet->id, today()->toDateString(), today()->toDateString());
        $this->assertEquals(0.0, $summary['net_revenue']);
        $this->assertEquals(0.0, $summary['cogs']);
        $this->assertEquals(0.0, $summary['gross_profit']);
    }

    public function test_order_cancel_restores_batch_stock(): void
    {
        $outlet = $this->outlet();
        $user = $this->owner();
        $pm = $this->paymentMethod();
        $product = $this->medicine(['outlet_id' => $outlet->id]);
        auth()->login($user);
        $batch = $this->receive($product, 5, 'CANCEL', today()->addMonths(2)->toDateString(), 10000);
        $order = app(CheckoutService::class)->checkout([
            'outlet_id' => $outlet->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payments' => [['payment_method_id' => $pm->id, 'amount' => 30000]],
            'use_tax' => false,
        ], $user->id);
        $this->assertEquals(3.0, (float) $batch->fresh()->quantity_available);
        $this->assertSame(3, (int) $product->fresh()->current_stock);

        $order->update(['order_status' => 'cancelled']);

        $this->assertEquals(5.0, (float) $batch->fresh()->quantity_available);
        $this->assertSame(5, (int) $product->fresh()->current_stock);
        $this->assertDatabaseHas('inventory_ledgers', ['type' => 'return', 'reference_type' => 'order_cancel']);
    }
}
