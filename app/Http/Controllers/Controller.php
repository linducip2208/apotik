<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Pastikan user boleh menulis untuk outlet ini (anti tulis lintas outlet).
     * Dipakai semua store/update web /app/* yang menerima outlet_id.
     */
    protected function authorizeOutlet(mixed $outletId): void
    {
        $outletId = (int) $outletId;
        if ($outletId <= 0) {
            return;
        }
        $user = auth()->user();
        if ($user && ! in_array($outletId, $user->getAccessibleOutletIds(), true)) {
            abort(403, 'Anda tidak memiliki akses ke outlet ini.');
        }
    }

    /**
     * Outlet default untuk form cepat yang tidak memilih outlet:
     * outlet pertama yang boleh diakses user (bukan outlet pertama global).
     */
    protected function defaultOutletId(): int
    {
        $ids = auth()->user()?->getAccessibleOutletIds() ?? [];
        abort_if(empty($ids), 403, 'Tidak ada outlet yang dapat diakses.');

        return (int) $ids[0];
    }
}
