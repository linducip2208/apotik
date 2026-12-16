<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\SystemSetting;
use App\Services\Pharmacy\PharmacyFinanceService;
use App\Services\Pharmacy\PharmacyRegulatoryService;
use App\Services\SimpleXlsxService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PharmacyExportController extends Controller
{
    public function export(
        Request $request,
        string $report,
        string $format,
        PharmacyFinanceService $finance,
        PharmacyRegulatoryService $regulatory
    ): mixed {
        $user = $request->user();
        abort_unless($user?->hasPermission('view-farmasi'), 403, 'Anda tidak memiliki akses modul farmasi.');

        $accessible = $user->getAccessibleOutletIds();
        $outletId = $request->filled('outlet_id') ? (int) $request->outlet_id : ($accessible[0] ?? null);
        if ($outletId === null || ! in_array($outletId, $accessible, true)) {
            abort(403, 'Akses ditolak untuk outlet ini.');
        }
        $outlet = Outlet::find($outletId);
        $start = $request->input('start_date', now()->startOfMonth()->toDateString());
        $end = $request->input('end_date', now()->toDateString());
        $target = (float) $request->input('target_profit', 0);

        $built = $this->buildReport($report, $outletId, $accessible, $start, $end, $target, $finance, $regulatory);
        $filename = 'laporan-'.$report.'-'.now()->format('Ymd-His');

        if ($format === 'pdf') {
            return Pdf::loadView('pdf.pharmacy-report', [
                'title' => $built['title'],
                'outletName' => $outlet?->name ?? ('Outlet #'.$outletId),
                'period' => $built['period'],
                'summary' => $built['summary'],
                'tables' => $built['tables'],
            ])->setPaper('a4', 'landscape')->download($filename.'.pdf');
        }

        $sheets = [[
            'name' => 'Ringkasan',
            'headers' => ['Metrik', 'Nilai'],
            'rows' => collect($built['summary'])->map(fn ($v, $k) => [$k, $v])->values()->all(),
        ]];
        foreach ($built['tables'] as $table) {
            $sheets[] = [
                'name' => $table['title'],
                'headers' => $table['headers'],
                'rows' => $table['rows'],
            ];
        }

        return SimpleXlsxService::downloadMulti($filename.'.xlsx', $sheets);
    }

    private function buildReport(
        string $report,
        int $outletId,
        array $accessible,
        string $start,
        string $end,
        float $target,
        PharmacyFinanceService $finance,
        PharmacyRegulatoryService $regulatory
    ): array {
        $period = $start.' s/d '.$end;

        if ($report === 'finance') {
            $s = $finance->summary($outletId, $start, $end, $target);
            $best = $finance->bestSellers($outletId, $start, $end, 50);
            $slow = $finance->slowOrDeadStock($outletId, 30, false);
            $dead = $finance->slowOrDeadStock($outletId, 90, true);
            $profit = $finance->profitability($outletId, $start, $end);
            $bep = $s['break_even'];

            return [
                'title' => 'Laporan Keuangan Farmasi',
                'period' => $period,
                'summary' => [
                    'Omzet Bruto' => $s['gross_revenue'],
                    'Retur' => $s['returns'],
                    'Omzet Bersih' => $s['net_revenue'],
                    'HPP Neto (Batch)' => $s['cogs'],
                    'Laba Kotor' => $s['gross_profit'],
                    'Margin Kotor (%)' => $s['gross_margin_percent'],
                    'Biaya Operasional' => $s['operating_expenses'],
                    'Laba Bersih' => $s['net_profit'],
                    'Valuasi Persediaan' => $s['inventory_valuation'],
                    'Kerugian Expired' => $s['expired_inventory_loss'],
                    'BEP Omzet' => $bep['break_even_revenue'] ?? '-',
                    'Target Omzet (Laba '.$target.')' => $bep['target_revenue'] ?? '-',
                ],
                'tables' => [
                    ['title' => 'Obat Terlaris', 'headers' => ['Obat', 'Qty', 'Omzet', 'HPP', 'Laba'], 'rows' => array_map(fn ($r) => [$r['name'], $r['qty_sold'], $r['revenue'], $r['cogs'], $r['profit']], $best)],
                    ['title' => 'Profit per Kategori', 'headers' => ['Kategori', 'Qty', 'Omzet', 'HPP', 'Laba', 'Margin %'], 'rows' => array_map(fn ($r) => [$r['category_name'], $r['qty_sold'], $r['revenue'], $r['cogs'], $r['profit'], $r['margin_percent']], $profit['by_category'])],
                    ['title' => 'Profit per Obat', 'headers' => ['Obat', 'Kategori', 'Qty', 'Omzet', 'HPP', 'Laba', 'Margin %'], 'rows' => array_map(fn ($r) => [$r['product_name'], $r['category_name'], $r['qty_sold'], $r['revenue'], $r['cogs'], $r['profit'], $r['margin_percent']], $profit['by_medicine'])],
                    ['title' => 'Slow Moving 30 Hari', 'headers' => ['Obat', 'Stok', 'Nilai'], 'rows' => array_map(fn ($r) => [$r['name'], $r['stock'], $r['value']], $slow)],
                    ['title' => 'Dead Stock 90 Hari', 'headers' => ['Obat', 'Stok', 'Nilai'], 'rows' => array_map(fn ($r) => [$r['name'], $r['stock'], $r['value']], $dead)],
                ],
            ];
        }

        if ($report === 'expiry') {
            $near = $finance->nearExpiry($outletId, SystemSetting::pharmacyExpiryThresholds($outletId));

            return [
                'title' => 'Laporan Kedaluwarsa Obat',
                'period' => 'Per '.now()->toDateString(),
                'summary' => [
                    'Ambang (hari)' => implode(', ', $near['thresholds']),
                    'Jumlah Batch Mendekati Expired' => count($near['items']),
                    'Nilai Kerugian Expired' => $finance->expiredLoss($outletId),
                ],
                'tables' => [
                    ['title' => 'Batch Mendekati Kedaluwarsa', 'headers' => ['Obat', 'Batch', 'Kedaluwarsa', 'Hari', 'Sisa', 'Nilai'], 'rows' => array_map(fn ($r) => [$r['product_name'], $r['batch_number'], $r['expiry_date'], $r['days_to_expiry'], $r['quantity_available'], $r['value']], $near['items'])],
                ],
            ];
        }

        if ($report === 'inventory') {
            $slow = $finance->slowOrDeadStock($outletId, 30, false);
            $dead = $finance->slowOrDeadStock($outletId, 90, true);

            return [
                'title' => 'Laporan Persediaan Farmasi',
                'period' => 'Per '.now()->toDateString(),
                'summary' => [
                    'Valuasi Persediaan' => $finance->inventoryValuation($outletId),
                    'Kerugian Expired' => $finance->expiredLoss($outletId),
                    'Jumlah Slow Moving 30 Hari' => count($slow),
                    'Jumlah Dead Stock 90 Hari' => count($dead),
                ],
                'tables' => [
                    ['title' => 'Slow Moving 30 Hari', 'headers' => ['Obat', 'Stok', 'Nilai'], 'rows' => array_map(fn ($r) => [$r['name'], $r['stock'], $r['value']], $slow)],
                    ['title' => 'Dead Stock 90 Hari', 'headers' => ['Obat', 'Stok', 'Nilai'], 'rows' => array_map(fn ($r) => [$r['name'], $r['stock'], $r['value']], $dead)],
                ],
            ];
        }

        if ($report === 'controlled') {
            $c = $regulatory->controlledReport($outletId, $start, $end);

            return [
                'title' => 'Laporan Obat Terkontrol (Narkotika/Pikotropika/Prekursor)',
                'period' => $period,
                'summary' => [
                    'Kelas' => implode(', ', $c['classes']),
                    'Total Qty Penerimaan' => $c['totals']['purchase_quantity'],
                    'Nilai Penerimaan' => $c['totals']['purchase_value'],
                    'Total Qty Penyerahan' => $c['totals']['dispensing_quantity'],
                ],
                'tables' => [
                    ['title' => 'Rekap Produk', 'headers' => ['Obat', 'Kelas', 'Diterima', 'Diserahkan', 'Stok Tersedia', 'Karantina'], 'rows' => array_map(fn ($r) => [$r['product_name'], $r['prescription_class'], $r['purchased_quantity'], $r['dispensed_quantity'], $r['available_stock'], $r['quarantined_stock']], $c['summary'])],
                    ['title' => 'Penerimaan Batch', 'headers' => ['Tanggal', 'No. Receipt', 'Supplier', 'Obat', 'Batch', 'Expiry', 'Qty', 'Harga', 'Total'], 'rows' => array_map(fn ($r) => [$r['received_date'], $r['receipt_number'], $r['supplier_name'], $r['product_name'], $r['batch_number'], $r['expiry_date'], $r['quantity'], $r['unit_price'], $r['total']], $c['purchases'])],
                    ['title' => 'Penyerahan Resep', 'headers' => ['Waktu', 'No. Resep', 'Pasien', 'Dokter', 'Obat', 'Batch', 'Qty'], 'rows' => array_map(fn ($r) => [$r['dispensed_at'], $r['prescription_number'], $r['patient_name'], $r['practitioner_name'], $r['product_name'], $r['batch_numbers'], $r['quantity']], $c['dispensing'])],
                ],
            ];
        }

        // branches
        $rows = collect($finance->branchComparison($accessible, $start, $end))->map(fn ($s) => [
            'Outlet #'.$s['outlet_id'], $s['net_revenue'], $s['cogs'], $s['gross_profit'],
            $s['gross_margin_percent'], $s['operating_expenses'], $s['net_profit'],
        ])->all();

        return [
            'title' => 'Perbandingan Kinerja Cabang',
            'period' => $period,
            'summary' => ['Jumlah Cabang' => count($accessible), 'Periode' => $period],
            'tables' => [
                ['title' => 'Perbandingan Cabang', 'headers' => ['Cabang', 'Omzet Bersih', 'HPP', 'Laba Kotor', 'Margin %', 'Biaya', 'Laba Bersih'], 'rows' => $rows],
            ],
        ];
    }
}
