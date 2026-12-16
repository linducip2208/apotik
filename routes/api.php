<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentGatewayController;
use App\Http\Controllers\Api\V1\PaymentMethodController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::get('/brand', [\App\Http\Controllers\Api\V1\BrandController::class, 'show'])->middleware('throttle:120,1');

    // Headless CMS publik
    Route::get('/cms/landing', [\App\Http\Controllers\Api\V1\CmsController::class, 'landing'])->middleware('throttle:60,1');
    Route::get('/cms/articles', [\App\Http\Controllers\Api\V1\CmsController::class, 'articles'])->middleware('throttle:60,1');
    Route::get('/cms/articles/{slug}', [\App\Http\Controllers\Api\V1\CmsController::class, 'article'])->middleware('throttle:60,1');
    Route::get('/cms/pages/{slug}', [\App\Http\Controllers\Api\V1\CmsController::class, 'page'])->middleware('throttle:60,1');
    Route::get('/cms/campaigns/{slug}', [\App\Http\Controllers\Api\V1\CmsController::class, 'campaign'])->middleware('throttle:60,1');
    Route::get('/cms/branches/{slug}', [\App\Http\Controllers\Api\V1\CmsController::class, 'branch'])->middleware('throttle:60,1');
    Route::get('/cms/menus', [\App\Http\Controllers\Api\V1\CmsController::class, 'menus'])->middleware('throttle:60,1');

    Route::middleware(['auth:api', 'throttle:120,1'])->group(function () {
        Route::get('/user', [AuthController::class, 'user']);
        Route::get('/outlets', [AuthController::class, 'outlets']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/tokens', [AuthController::class, 'tokens']);
        Route::delete('/tokens', [AuthController::class, 'revokeTokens']);

        Route::get('/categories', [CategoryController::class, 'index']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::get('/categories/{category}', [CategoryController::class, 'show']);
        Route::match(['put', 'patch'], '/categories/{category}', [CategoryController::class, 'update']);
        Route::post('/categories/{category}', [CategoryController::class, 'update']);

        Route::get('/payment-methods', [PaymentMethodController::class, 'index']);

        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::get('/products/{product}', [ProductController::class, 'show']);
        Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update']);
        Route::post('/products/barcode', [ProductController::class, 'byBarcode']);
        Route::post('/products/{product}', [ProductController::class, 'update']);

        Route::get('/customers', [CustomerController::class, 'index']);
        Route::get('/customers/{customer}', [CustomerController::class, 'show']);
        Route::post('/customers', [CustomerController::class, 'store']);
        Route::match(['put', 'patch'], '/customers/{customer}', [CustomerController::class, 'update']);
        Route::post('/customers/{customer}', [CustomerController::class, 'update']);

        Route::get('/orders/today', [OrderController::class, 'today']);
        Route::get('/orders/history', [OrderController::class, 'history']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::post('/orders/sync-batch', [OrderController::class, 'syncBatch']);

        Route::get('/inventory/forecast', [\App\Http\Controllers\Api\V1\InventoryController::class, 'forecast']);

        Route::get('/purchase-orders', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'index']);
        Route::post('/purchase-orders', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'store']);
        Route::get('/purchase-orders/{purchaseOrder}', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'show']);
        Route::post('/purchase-orders/{purchaseOrder}/receive', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'receive']);
        Route::post('/purchase-orders/{purchaseOrder}/order', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'order']);
        Route::post('/purchase-orders/{purchaseOrder}/cancel', [\App\Http\Controllers\Api\V1\PurchaseOrderController::class, 'cancel']);
        Route::get('/suppliers', [\App\Http\Controllers\Api\V1\SupplierController::class, 'index']);
        Route::post('/suppliers', [\App\Http\Controllers\Api\V1\SupplierController::class, 'store']);
        Route::get('/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'show']);
        Route::match(['put', 'patch'], '/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'update']);
        Route::post('/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'update']);
        Route::delete('/suppliers/{supplier}', [\App\Http\Controllers\Api\V1\SupplierController::class, 'destroy']);

        Route::get('/stock-opnames', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'index']);
        Route::post('/stock-opnames', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'store']);
        Route::get('/stock-opnames/{stockOpname}', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'show']);
        Route::post('/stock-opnames/{stockOpname}/approve', [\App\Http\Controllers\Api\V1\StockOpnameController::class, 'approve']);
        Route::get('/stock-transfers', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'index']);
        Route::post('/stock-transfers', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'store']);
        Route::get('/stock-transfers/{stockTransfer}', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'show']);
        Route::post('/stock-transfers/{stockTransfer}/send', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'send']);
        Route::post('/stock-transfers/{stockTransfer}/receive', [\App\Http\Controllers\Api\V1\StockTransferController::class, 'receive']);
        Route::get('/stock-movements', [\App\Http\Controllers\Api\V1\InventoryReadController::class, 'movements']);

        Route::get('/returns', [\App\Http\Controllers\Api\V1\ReturController::class, 'index']);
        Route::post('/returns', [\App\Http\Controllers\Api\V1\ReturController::class, 'store']);
        Route::get('/returns/{retur}', [\App\Http\Controllers\Api\V1\ReturController::class, 'show']);
        Route::post('/returns/{retur}/approve', [\App\Http\Controllers\Api\V1\ReturController::class, 'approve']);
        Route::post('/returns/{retur}/reject', [\App\Http\Controllers\Api\V1\ReturController::class, 'reject']);

        Route::get('/users/me', [\App\Http\Controllers\Api\V1\AuthController::class, 'user']);
        Route::get('/users', [\App\Http\Controllers\Api\V1\TeamController::class, 'users']);
        Route::get('/roles', [\App\Http\Controllers\Api\V1\TeamController::class, 'roles']);

        Route::get('/reports/sales', [\App\Http\Controllers\Api\V1\ReportController::class, 'sales']);
        Route::get('/reports/stock', [\App\Http\Controllers\Api\V1\ReportController::class, 'stock']);
        Route::get('/reports/finance', [\App\Http\Controllers\Api\V1\ReportController::class, 'finance']);

        Route::get('/brands', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'brands']);
        Route::post('/brands', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'storeBrand']);
        Route::get('/brands/{brand}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'showBrand']);
        Route::match(['put', 'patch'], '/brands/{brand}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateBrand']);
        Route::post('/brands/{brand}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateBrand']);
        Route::get('/units', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'units']);
        Route::post('/units', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'storeUnit']);
        Route::get('/units/{unit}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'showUnit']);
        Route::match(['put', 'patch'], '/units/{unit}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateUnit']);
        Route::post('/units/{unit}', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'updateUnit']);
        Route::get('/supplier-payables', [\App\Http\Controllers\Api\V1\PayableController::class, 'index']);
        Route::post('/supplier-payables/{supplierPayable}/pay', [\App\Http\Controllers\Api\V1\PayableController::class, 'pay']);
        Route::get('/expenses', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'expenses']);
        Route::post('/expenses', [\App\Http\Controllers\Api\V1\CatalogExtraController::class, 'storeExpense']);

        Route::prefix('pharmacy')->group(function () {
            Route::get('/medicines', [\App\Http\Controllers\Api\V1\PharmacyMedicineController::class, 'index']);
            Route::post('/medicines', [\App\Http\Controllers\Api\V1\PharmacyMedicineController::class, 'store']);
            Route::get('/medicines/{product}', [\App\Http\Controllers\Api\V1\PharmacyMedicineController::class, 'show']);
            Route::match(['put', 'patch'], '/medicines/{product}', [\App\Http\Controllers\Api\V1\PharmacyMedicineController::class, 'update']);
            Route::post('/medicines/{product}', [\App\Http\Controllers\Api\V1\PharmacyMedicineController::class, 'update']);

            Route::get('/batches', [\App\Http\Controllers\Api\V1\PharmacyBatchController::class, 'index']);
            Route::post('/batches', [\App\Http\Controllers\Api\V1\PharmacyBatchController::class, 'store']);
            Route::get('/batches/{batch}', [\App\Http\Controllers\Api\V1\PharmacyBatchController::class, 'show']);
            Route::post('/batches/{batch}/adjust', [\App\Http\Controllers\Api\V1\PharmacyBatchController::class, 'adjust']);
            Route::post('/batches/{batch}/status', [\App\Http\Controllers\Api\V1\PharmacyBatchController::class, 'status']);
            Route::get('/expiration', [\App\Http\Controllers\Api\V1\PharmacyBatchController::class, 'expiry']);

            Route::get('/prescriptions', [\App\Http\Controllers\Api\V1\PrescriptionController::class, 'index']);
            Route::post('/prescriptions', [\App\Http\Controllers\Api\V1\PrescriptionController::class, 'store']);
            Route::get('/prescriptions/{prescription}', [\App\Http\Controllers\Api\V1\PrescriptionController::class, 'show']);
            Route::post('/prescriptions/{prescription}/document', [\App\Http\Controllers\Api\V1\PrescriptionController::class, 'uploadDocument']);
            Route::get('/prescriptions/{prescription}/document', [\App\Http\Controllers\Api\V1\PrescriptionController::class, 'downloadDocument']);
            Route::post('/prescriptions/{prescription}/verify', [\App\Http\Controllers\Api\V1\PrescriptionController::class, 'verify']);
            Route::post('/prescriptions/{prescription}/reject', [\App\Http\Controllers\Api\V1\PrescriptionController::class, 'reject']);
            Route::post('/prescriptions/{prescription}/cancel', [\App\Http\Controllers\Api\V1\PrescriptionController::class, 'cancel']);

            Route::get('/compounding', [\App\Http\Controllers\Api\V1\CompoundingController::class, 'index']);
            Route::post('/compounding', [\App\Http\Controllers\Api\V1\CompoundingController::class, 'store']);
            Route::get('/compounding/{preparation}', [\App\Http\Controllers\Api\V1\CompoundingController::class, 'show']);
            Route::post('/compounding/{preparation}/verify', [\App\Http\Controllers\Api\V1\CompoundingController::class, 'verify']);
            Route::post('/compounding/{preparation}/dispense', [\App\Http\Controllers\Api\V1\CompoundingController::class, 'dispense']);

            Route::get('/supplier-returns', [\App\Http\Controllers\Api\V1\SupplierReturnController::class, 'index']);
            Route::post('/supplier-returns', [\App\Http\Controllers\Api\V1\SupplierReturnController::class, 'store']);
            Route::post('/supplier-returns/{supplierReturn}/receive', [\App\Http\Controllers\Api\V1\SupplierReturnController::class, 'receive']);

            Route::get('/purchase-receipts', [\App\Http\Controllers\Api\V1\PurchaseReceiptController::class, 'index']);
            Route::get('/purchase-receipts/{receipt}', [\App\Http\Controllers\Api\V1\PurchaseReceiptController::class, 'show']);
            Route::post('/purchase-orders/{purchaseOrder}/receipts', [\App\Http\Controllers\Api\V1\PurchaseReceiptController::class, 'store']);

            Route::get('/reports/dashboard', [\App\Http\Controllers\Api\V1\PharmacyReportController::class, 'dashboard']);
            Route::get('/reports/finance', [\App\Http\Controllers\Api\V1\PharmacyReportController::class, 'finance']);
            Route::get('/reports/inventory', [\App\Http\Controllers\Api\V1\PharmacyReportController::class, 'inventory']);
            Route::get('/reports/expiry', [\App\Http\Controllers\Api\V1\PharmacyReportController::class, 'expiry']);
            Route::get('/reports/best-sellers', [\App\Http\Controllers\Api\V1\PharmacyReportController::class, 'bestSellers']);
            Route::get('/reports/controlled', [\App\Http\Controllers\Api\V1\PharmacyReportController::class, 'controlled']);
            Route::get('/reports/profitability', [\App\Http\Controllers\Api\V1\PharmacyReportController::class, 'profitability']);
            Route::get('/reports/break-even', [\App\Http\Controllers\Api\V1\PharmacyReportController::class, 'breakEven']);
            Route::get('/reports/branches', [\App\Http\Controllers\Api\V1\PharmacyReportController::class, 'branches']);
        });

        // POS mobile/full parity
        Route::prefix('pos')->group(function () {
            Route::get('/catalog', [\App\Http\Controllers\Api\V1\PosController::class, 'catalog']);
            Route::get('/barcode/{code}', [\App\Http\Controllers\Api\V1\PosController::class, 'barcode']);
            Route::get('/holds', [\App\Http\Controllers\Api\V1\PosController::class, 'holds']);
            Route::post('/holds', [\App\Http\Controllers\Api\V1\PosController::class, 'holdStore']);
            Route::delete('/holds/{hold}', [\App\Http\Controllers\Api\V1\PosController::class, 'holdDestroy']);
            Route::get('/shifts/current', [\App\Http\Controllers\Api\V1\PosController::class, 'currentShift']);
            Route::post('/shifts/open', [\App\Http\Controllers\Api\V1\PosController::class, 'shiftOpen']);
            Route::post('/shifts/{shift}/close', [\App\Http\Controllers\Api\V1\PosController::class, 'shiftClose']);
        });

        Route::post('/payment/create', [PaymentGatewayController::class, 'createTransaction']);
        Route::post('/payment/status', [PaymentGatewayController::class, 'checkStatus']);
        Route::get('/payment/presets', [PaymentGatewayController::class, 'presets']);
    });
});

Route::prefix('v1/webhooks')->group(function () {
    Route::post('/{providerCode}', [PaymentGatewayController::class, 'webhook'])->middleware('throttle:30,1');
});
