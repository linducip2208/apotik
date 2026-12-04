<?php

return [
    App\Providers\AppServiceProvider::class,
    // Panel Filament DINONAKTIFKAN permanen (single UI Tillora):
    // - provider dihapus dari daftar ini (dulu: AdminPanelProvider),
    // - sumber daya app/Filament/* + views filament/* dihapus total,
    // - GET /admin/* dialihkan ke /app/* oleh RedirectAdminToTillora.
    // Paket composer filament/* tetap terinstal karena dipakai sebagai
    // library (mis. Filament\Notifications di console commands).
];
