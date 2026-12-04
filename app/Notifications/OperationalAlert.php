<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi operasional database-native (pengganti Filament Notifications).
 *
 * Payload `data` memakai kunci generik `title`/`body`/`level` yang sudah
 * dipahami halaman /app/notifications (UtilityData::notifications),
 * sehingga penghapusan paket filament/* tidak mengubah tampilan.
 */
class OperationalAlert extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $body,
        public string $level = 'info', // info|success|warning|danger
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'level' => $this->level,
        ];
    }
}
