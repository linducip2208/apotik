<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Single UI Tillora: semua halaman GET /admin/* diarahkan ke padanan
 * Tillora di /app/*. Panel Filament tidak lagi menjadi navigasi pengguna.
 *
 * - Hanya GET/HEAD yang dialihkan (halaman). Aksi POST/PUT/DELETE
 *   (logout, unduhan, Livewire) tetap lolos agar tidak merusak aksi
 *   yang sudah berjalan.
 * - Akun nonaktif tetap ditolak 403 (paritas dengan gate panel sebelumnya).
 * - Query string tidak diteruskan; target Tillora memuat ulang datanya
 *   sendiri dari database.
 */
class RedirectAdminToTillora
{
    /** @return array<string,string> segmen admin -> target /app */
    public static function map(): array
    {
        return [
            '' => '/app',
            'login' => '/login',
            // Katalog & inventori
            'products' => '/app/products-list',
            'products/create' => '/app/product-create',
            // Penjualan
            'orders' => '/app/sales-list',
            // People
            'customers' => '/app/customers-list',
            'customers/create' => '/app/customer-create',
            'suppliers' => '/app/suppliers-list',
            // Pembelian
            'purchase-orders' => '/app/purchase-orders',
            'purchase-orders/create' => '/app/purchase-create',
            // Master data (fungsional penuh di Tillora)
            'categories' => '/app/master/categories',
            'brands' => '/app/master/brands',
            'units' => '/app/master/units',
            'payment-methods' => '/app/master/payment-methods',
            // Tim & hak akses
            'users' => '/app/team/users',
            'roles' => '/app/team/roles',
            'permissions' => '/app/team/roles',
            // Website & brand (CMS penuh di Tillora)
            'blog-posts' => '/app/blog-posts',
            'blog-categories' => '/app/blog-posts',
            'cms-pages' => '/app/website/pages',
            'cms-articles' => '/app/website/articles',
            'cms-categories' => '/app/website/articles',
            'cms-banners' => '/app/website/banners',
            'cms-menus' => '/app/website/menus',
            'cms-media' => '/app/website/media',
            'brand-identity' => '/app/website/brand',
            'website-settings' => '/app/website/site',
            'license-status' => '/app/website/license',
            // Toko & utilitas
            'outlets' => '/app/stores-list',
            'image-progress' => '/app/image-progress',
        ];
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('admin*')) {
            return $next($request);
        }

        if (! $request->isMethodCacheable()) {
            return $next($request);
        }

        if (auth()->check() && auth()->user()?->active === false) {
            abort(403, 'Akun nonaktif.');
        }

        $path = trim($request->path(), '/');
        $rest = $path === 'admin' ? '' : substr($path, strlen('admin/'));
        $segments = $rest === '' ? [] : explode('/', $rest);
        $key = $segments[0] ?? '';
        if (($segments[1] ?? null) === 'create') {
            $key .= '/create';
        }

        // Kompatibilitas: struk lama /admin/orders/{id}/receipt (+ query
        // ?size=..&reprint=..) -> kanonis /app/... dengan query utuh.
        if ($key === 'orders' && ($segments[2] ?? null) === 'receipt' && isset($segments[1])) {
            $qs = $request->getQueryString();

            return redirect()->to('/app/orders/'.$segments[1].'/receipt'.($qs ? '?'.$qs : ''));
        }

        $target = self::map()[$key] ?? self::map()[$rest] ?? '/app';

        return redirect($target);
    }
}
