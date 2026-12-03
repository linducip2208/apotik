<?php

namespace App\Filament\Pages\Website;

use App\Models\AuditLog;
use App\Services\LicenseClient;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class LicenseStatus extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'tabler-key';

    protected static string|UnitEnum|null $navigationGroup = 'Website & Brand';

    protected static ?int $navigationSort = 12;

    protected static ?string $title = 'Status Lisensi';

    protected static ?string $navigationLabel = 'Status Lisensi';

    protected string $view = 'filament.pages.website.license-status';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('license-manage');
    }

    public function getStateProperty(): array
    {
        $client = app(LicenseClient::class);
        $domain = strtolower(request()->getHost());

        return [
            'domain' => $domain,
            'payload' => $client->payload($domain),
            'heartbeat' => $client->heartbeatState(),
        ];
    }

    public function deactivate(): void
    {
        $client = app(LicenseClient::class);
        $domain = strtolower(request()->getHost());
        $payload = $client->payload($domain);

        $client->clearLock();

        try {
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'license.deactivate',
                'model_type' => 'license',
                'model_id' => 0,
                'old_values' => ['domain' => $domain, 'installation_id' => $payload['data']['installation_id'] ?? null],
                'new_values' => ['status' => 'deactivated'],
                'ip_address' => request()->ip(),
                'user_agent' => (string) request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Audit log must never block deactivation.
        }

        Notification::make()->title('Lisensi dinonaktifkan. Instalasi akan meminta pairing ulang.')->warning()->send();

        $this->redirect('/__pair');
    }
}
