<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dashboard default = /app (full POS Retail, standalone Blade).
 * Redirect HTTP biasa (bukan Livewire navigate) supaya <script> vendor
 * (Bootstrap dropdown, Chart.js) selalu dieksekusi browser.
 *
 * Pengecualian: /admin?panel=1 lolos ke panel Filament (untuk admin yang
 * memang butuh sidebar Filament, mis. menu Website & Brand).
 */
class RedirectAdminHomeToApp
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin') && $request->query('panel') != '1') {
            return redirect('/app');
        }

        return $next($request);
    }
}
