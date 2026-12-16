<?php

namespace App\Console\Commands;

use App\Models\ProductBatch;
use App\Models\SystemSetting;
use App\Scopes\OutletScope;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PharmacyExpiryAlerts extends Command
{
    protected $signature = 'pharmacy:expiry-alerts {--outlet= : ID outlet (opsional)} {--json : Output JSON} {--notify : Kirim notifikasi database ke apoteker/owner}';

    protected $description = 'Peringatan batch farmasi mendekati/melewati kedaluwarsa (ambang konfigurasi: 180/90/60/30/7 hari)';

    public function handle(): int
    {
        $outletId = $this->option('outlet') ? (int) $this->option('outlet') : null;
        $thresholds = SystemSetting::pharmacyExpiryThresholds($outletId);
        $today = today();

        // Tandai batch kedaluwarsa yang masih active agar tidak pernah dijual.
        ProductBatch::withoutGlobalScope(OutletScope::class)
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
            ->where('status', ProductBatch::STATUS_ACTIVE)
            ->whereDate('expiry_date', '<', $today)
            ->where('quantity_available', '>', 0)
            ->update([
                'status' => ProductBatch::STATUS_EXPIRED,
                'status_reason' => 'Auto-expired oleh pharmacy:expiry-alerts',
            ]);

        $query = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->with(['product:id,name,sku', 'outlet:id,name'])
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
            ->whereIn('status', [ProductBatch::STATUS_ACTIVE, ProductBatch::STATUS_EXPIRED])
            ->where(function ($q) use ($today, $thresholds) {
                $q->where('quantity_available', '>', 0)
                    ->whereDate('expiry_date', '<=', $today->copy()->addDays(max($thresholds)));
            })
            ->orderBy('expiry_date');

        $items = $query->get()->map(function (ProductBatch $batch) use ($today, $thresholds) {
            $days = $today->diffInDays($batch->expiry_date, false);
            $bucket = null;
            if ($days < 0) {
                $bucket = 'expired';
            } else {
                // Ambil ambang terkecil yang masih mencakup umur batch (mis. 5 hari -> bucket 7, bukan 30).
                foreach (array_reverse($thresholds) as $t) {
                    if ($days <= $t) {
                        $bucket = (string) $t;
                        break;
                    }
                }
            }

            return [
                'outlet_id' => $batch->outlet_id,
                'outlet_name' => $batch->outlet?->name,
                'batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'product_id' => $batch->product_id,
                'product_name' => $batch->product?->name,
                'expiry_date' => $batch->expiry_date?->toDateString(),
                'days_to_expiry' => (int) $days,
                'quantity_available' => (float) $batch->quantity_available,
                'quantity_quarantined' => (float) $batch->quantity_quarantined,
                'status' => $batch->status,
                'bucket' => $bucket,
            ];
        })->filter(fn ($row) => $row['bucket'] !== null)->values();

        $summary = $items->groupBy('bucket')->map->count()->all();
        $payload = [
            'thresholds' => $thresholds,
            'generated_at' => now()->toIso8601String(),
            'summary' => $summary,
            'items' => $items->all(),
        ];

        Log::info('Pharmacy expiry alerts generated', ['summary' => $summary, 'outlet_id' => $outletId]);

        if ($this->option('notify') && $items->isNotEmpty()) {
            $users = \App\Models\User::query()->notifyTargets(['view-farmasi', '*'])->get();
            foreach ($items->groupBy('outlet_id') as $shipmentOutletId => $rows) {
                $outletName = $rows->first()['outlet_name'] ?? ('Outlet #'.$shipmentOutletId);
                $summaryForOutlet = $rows->groupBy('bucket')->map->count()->all();
                foreach ($users as $user) {
                    if (! in_array((int) $shipmentOutletId, $user->getAccessibleOutletIds(), true)) {
                        continue;
                    }
                    $user->notify(new \App\Notifications\PharmacyExpiryAlert(
                        (int) $shipmentOutletId,
                        (string) $outletName,
                        $thresholds,
                        $summaryForOutlet,
                        $rows->count()
                    ));
                }
            }
        }

        if ($this->option('json')) {
            $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->info('Ambang hari: '.implode(', ', $thresholds));
        foreach ($summary as $bucket => $count) {
            $label = $bucket === 'expired' ? 'Kedaluwarsa' : "<= {$bucket} hari";
            $this->line("  {$label}: {$count} batch");
        }
        if ($items->isEmpty()) {
            $this->info('Tidak ada batch mendekati kedaluwarsa.');
        }

        return self::SUCCESS;
    }
}
