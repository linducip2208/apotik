<?php

return [
    App\Providers\AppServiceProvider::class,
    // Panel Filament DINONAKTIFKAN (single UI Tillora): seluruh admin/CRUD
    // sudah tersedia di /app; GET /admin/* dialihkan oleh
    // RedirectAdminToTillora. Package filament tetap terinstal karena
    // komponennya dipakai sebagai library (tidak sebagai panel).
    // App\Providers\Filament\AdminPanelProvider::class,
];
