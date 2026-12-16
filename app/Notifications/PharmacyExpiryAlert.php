<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PharmacyExpiryAlert extends Notification
{
    use Queueable;

    public function __construct(
        public int $outletId,
        public string $outletName,
        public array $thresholds,
        public array $summary,
        public int $itemCount,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $labels = [];
        foreach ($this->summary as $bucket => $count) {
            $labels[] = ($bucket === 'expired' ? 'kedaluwarsa' : "≤ {$bucket} hari").': '.$count;
        }

        return [
            'type' => 'pharmacy_expiry_alert',
            'outlet_id' => $this->outletId,
            'outlet_name' => $this->outletName,
            'thresholds' => $this->thresholds,
            'summary' => $this->summary,
            'item_count' => $this->itemCount,
            'message' => 'Peringatan kedaluwarsa '.$this->outletName.': '.$this->itemCount.' batch ('.implode(', ', $labels).')',
            'url' => '/app/pharmacy/expiration?outlet_id='.$this->outletId,
        ];
    }
}
