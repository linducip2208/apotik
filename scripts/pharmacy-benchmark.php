<?php

/**
 * Benchmark ringan laporan/checkout farmasi dengan data sintetis.
 * Jalankan pada DB yang sudah dimigrasi (disarankan DB sementara):
 *   DB_CONNECTION=sqlite DB_DATABASE=/tmp/bench.sqlite php scripts/pharmacy-benchmark.php
 * Atau via env MySQL/PostgreSQL sementara. Script menambah data berprefiks QA-BENCH.
 */

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Unit;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\Pharmacy\BatchInventoryService;
use App\Services\Pharmacy\PharmacyFinanceService;
use Illuminate\Support\Facades\DB;

$products = (int) (getenv('BENCH_PRODUCTS') ?: 500);
$ordersCount = (int) (getenv('BENCH_ORDERS') ?: 2000);
$itemsPerOrder = 3;

$now = now()->toDateTimeString();
$outlet = Outlet::firstOrCreate(['code' => 'QA-BENCH'], ['name' => 'Apotek Benchmark', 'active' => true]);
$user = User::firstOrCreate(['email' => 'bench@qa.local'], ['name' => 'Bench Owner', 'password' => 'password', 'role' => 'owner', 'active' => true]);
$pm = PaymentMethod::firstOrCreate(['code' => 'CASH'], ['name' => 'Tunai', 'active' => true]);
$unit = Unit::firstOrCreate(['code' => 'TAB-B'], ['name' => 'Tablet']);

if (DB::table('products')->where('sku', 'like', 'BENCH-%')->exists()) {
    echo json_encode(['skipped' => true, 'reason' => 'Data BENCH sudah ada; gunakan DB sementara yang bersih.'], JSON_PRETTY_PRINT).PHP_EOL;
    exit(0);
}

$productIds = [];
$productRows = [];
for ($i = 1; $i <= $products; $i++) {
    $productRows[] = [
        'name' => 'Obat Benchmark '.$i, 'slug' => 'obat-benchmark-'.$i, 'sku' => 'BENCH-'.$i,
        'barcode' => '8999'.str_pad((string) $i, 9, '0', STR_PAD_LEFT),
        'outlet_id' => $outlet->id, 'unit_id' => $unit->id,
        'cost_price' => 1000, 'selling_price' => 2000, 'current_stock' => 100,
        'active' => true, 'batch_tracked' => true, 'prescription_class' => 'bebas',
        'requires_prescription' => false, 'min_stock' => 5, 'max_stock' => 200,
        'created_at' => $now, 'updated_at' => $now,
    ];
}
foreach (array_chunk($productRows, 200) as $chunk) {
    DB::table('products')->insert($chunk);
}
$productIds = DB::table('products')->where('sku', 'like', 'BENCH-%')->pluck('id')->all();

// 2 batch per produk (stok cukup untuk benchmark checkout)
$batchRows = [];
foreach ($productIds as $pid) {
    foreach ([30, 90] as $idx => $days) {
        $batchRows[] = [
            'outlet_id' => $outlet->id, 'product_id' => $pid,
            'batch_number' => 'BENCH-LOT-'.$pid.'-'.$idx,
            'expiry_date' => now()->addDays($days)->toDateString(),
            'received_date' => today()->toDateString(),
            'unit_cost' => 1000 + ($idx * 100), 'quantity_received' => 50, 'quantity_available' => 50,
            'quantity_quarantined' => 0, 'status' => 'active',
            'created_at' => $now, 'updated_at' => $now,
        ];
    }
}
foreach (array_chunk($batchRows, 300) as $chunk) {
    DB::table('product_batches')->insert($chunk);
}

// Order + item sintetis (bulk; tanpa event)
$orderRows = [];
for ($i = 1; $i <= $ordersCount; $i++) {
    $date = now()->subDays($i % 30)->toDateTimeString();
    $orderRows[] = [
        'order_number' => 'BENCH-ORD-'.str_pad((string) $i, 7, '0', STR_PAD_LEFT),
        'outlet_id' => $outlet->id, 'user_id' => $user->id,
        'subtotal' => 6000, 'discount_amount' => 0, 'tax_amount' => 0, 'total_amount' => 6000,
        'payment_status' => 'paid', 'order_status' => 'completed',
        'created_at' => $date, 'updated_at' => $date,
    ];
}
foreach (array_chunk($orderRows, 400) as $chunk) {
    DB::table('orders')->insert($chunk);
}
$orderIds = DB::table('orders')->where('order_number', 'like', 'BENCH-ORD-%')->pluck('id')->all();
$itemRows = [];
foreach ($orderIds as $idx => $oid) {
    for ($k = 0; $k < $itemsPerOrder; $k++) {
        $pid = $productIds[($idx * $itemsPerOrder + $k) % count($productIds)];
        $itemRows[] = [
            'order_id' => $oid, 'product_id' => $pid, 'quantity' => 1,
            'unit_price' => 2000, 'discount_percent' => 0, 'discount_amount' => 0,
            'subtotal' => 2000, 'cogs_total' => 1000, 'created_at' => $now, 'updated_at' => $now,
        ];
    }
}
foreach (array_chunk($itemRows, 500) as $chunk) {
    DB::table('order_items')->insert($chunk);
}

$queries = 0;
$slowest = ['ms' => 0.0, 'sql' => ''];
DB::listen(function ($query) use (&$queries, &$slowest) {
    $queries++;
    $ms = (float) ($query->time ?? 0);
    if ($ms > $slowest['ms']) {
        $slowest = ['ms' => round($ms, 2), 'sql' => mb_substr($query->sql, 0, 300)];
    }
});

$measure = function (string $label, callable $fn) use (&$queries, &$slowest) {
    $queries = 0;
    $slowest = ['ms' => 0.0, 'sql' => ''];
    $start = microtime(true);
    $result = $fn();
    $ms = round((microtime(true) - $start) * 1000, 2);

    return [$label, ['ms' => $ms, 'queries' => $queries, 'slowest_query' => $slowest, 'result' => $result]];
};

$finance = app(PharmacyFinanceService::class);
$startDate = now()->subDays(30)->toDateString();
$endDate = now()->toDateString();
$results = [];
foreach ([
    $measure('finance_summary_30d', fn () => $finance->summary($outlet->id, $startDate, $endDate)['net_revenue']),
    $measure('near_expiry', fn () => count($finance->nearExpiry($outlet->id, [180, 90, 60, 30, 7])['items'])),
    $measure('best_sellers', fn () => count($finance->bestSellers($outlet->id, $startDate, $endDate, 10))),
    $measure('slow_moving_30d', fn () => count($finance->slowOrDeadStock($outlet->id, 30, false))),
    $measure('dead_stock_90d', fn () => count($finance->slowOrDeadStock($outlet->id, 90, true))),
] as [$label, $data]) {
    $results[$label] = $data;
}

$results['checkout_fefo_single'] = $measure('checkout_fefo_single', function () use ($outlet, $user, $pm, $productIds) {
    $order = app(CheckoutService::class)->checkout([
        'outlet_id' => $outlet->id,
        'items' => [['product_id' => $productIds[0], 'quantity' => 1]],
        'payments' => [['payment_method_id' => $pm->id, 'amount' => 2000]],
        'use_tax' => false,
    ], $user->id);

    return ['order_id' => $order->id, 'cogs' => (float) $order->orderItems()->first()->cogs_total];
})[1];

$results['direct_allocate_fefo'] = $measure('direct_allocate_fefo', function () use ($outlet, $user, $productIds) {
    return DB::transaction(function () use ($outlet, $user, $productIds) {
        return count(app(BatchInventoryService::class)->allocateFefo($productIds[1], $outlet->id, 2, [
            'type' => 'bench', 'reference_type' => 'bench', 'reference_id' => random_int(1, 999999),
        ], $user->id));
    });
})[1];

echo json_encode([
    'dataset' => ['products' => count($productIds), 'batches' => count($batchRows), 'orders' => count($orderIds), 'order_items' => count($itemRows)],
    'timings' => $results,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;
