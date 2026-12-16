<?php

namespace App\Http\Controllers;

use App\Services\Retail\PeopleData;
use App\Services\Tillora\UtilityData;
use Illuminate\Http\Request;

/**
 * Halaman data bersama yang masih dipakai operasional apotek:
 * pelanggan, supplier, purchase order/requisition, transfer stok, konversi satuan, toko.
 */
class RetailPageController extends Controller
{
    public function show(Request $request, string $page)
    {
        $map = self::map();
        if (! isset($map[$page])) {
            abort(404);
        }

        $required = self::pagePermissions()[$page] ?? null;
        if ($required !== null) {
            $allowed = is_array($required)
                ? auth()->user()?->hasAnyPermission($required)
                : auth()->user()?->hasPermission($required);
            abort_unless($allowed, 403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $view = 'app.pages.'.$page;
        if (! view()->exists($view)) {
            abort(404);
        }

        [$service, $method] = $map[$page];

        try {
            $data = $service::$method($request);
        } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException|\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            $fallback = [
                'customer-details' => 'customers-list',
                'customer-edit' => 'customers-list',
                'supplier-details' => 'suppliers-list',
                'purchase-order-details' => 'purchase-orders',
            ][$page] ?? null;
            if ($fallback) {
                return redirect('/app/'.$fallback)->with('error', 'Data tidak ditemukan atau belum dipilih.');
            }
            throw $e;
        }

        return view($view, $data);
    }

    /** @return array<string,string|string[]|null> */
    public static function pagePermissions(): array
    {
        $md = 'view-master-data';
        $beli = 'view-pembelian';
        $inv = 'view-inventori';

        return [
            'customers-list' => $md, 'customer-details' => $md,
            'customer-create' => 'create-master-data', 'customer-edit' => 'edit-master-data',
            'supplier-form' => 'edit-master-data',
            'suppliers-list' => [$md, $beli], 'supplier-details' => [$md, $beli],
            'stores-list' => $md,
            'purchase-orders' => $beli, 'purchase-order-details' => $beli, 'purchase-create' => $beli,
            'purchase-requisitions' => $beli,
            'stock-transfers' => $inv, 'unit-conversions' => $inv,
        ];
    }

    /** @return array<string, array{0: class-string, 1: string}> */
    public static function map(): array
    {
        return [
            'customers-list' => [PeopleData::class, 'customersList'],
            'customer-details' => [PeopleData::class, 'customerDetails'],
            'customer-create' => [PeopleData::class, 'customerCreateForm'],
            'customer-edit' => [PeopleData::class, 'customerEditForm'],
            'supplier-form' => [PeopleData::class, 'supplierForm'],
            'suppliers-list' => [PeopleData::class, 'suppliersList'],
            'supplier-details' => [PeopleData::class, 'supplierDetails'],
            'stores-list' => [PeopleData::class, 'storesList'],
            'purchase-orders' => [PeopleData::class, 'purchaseOrders'],
            'purchase-order-details' => [PeopleData::class, 'purchaseOrderDetails'],
            'purchase-create' => [PeopleData::class, 'purchaseCreateForm'],
            'purchase-requisitions' => [UtilityData::class, 'purchaseRequisitions'],
            'stock-transfers' => [UtilityData::class, 'stockTransfers'],
            'unit-conversions' => [UtilityData::class, 'unitConversions'],
        ];
    }

    /** @return string[] */
    public static function whitelist(): array
    {
        return array_keys(self::map());
    }
}
