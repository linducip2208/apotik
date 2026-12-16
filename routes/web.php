<?php

use App\Http\Controllers\CmsAdminController;
use App\Http\Controllers\PharmacyExportController;
use App\Http\Controllers\PharmacyWebController;
use App\Http\Controllers\PublicCmsController;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Landing page publik (konten dikelola via CMS /app/cms)
Route::get('/', [PublicCmsController::class, 'index'])->name('home');
Route::get('/artikel', [PublicCmsController::class, 'articles'])->name('articles.index');
Route::get('/artikel/{article}', [PublicCmsController::class, 'article'])->name('articles.show');
Route::get('/halaman/{page}', [PublicCmsController::class, 'page'])->name('pages.show');

Route::get('/login', function () {
    return auth()->check() ? redirect('/app/pharmacy') : view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);
    $credentials['active'] = true;
    if (! Auth::attempt($credentials, $request->boolean('remember'))) {
        return back()->withErrors(['email' => 'Kredensial tidak valid.'])->withInput($request->only('email'));
    }
    $request->session()->regenerate();

    return redirect()->intended('/app/pharmacy');
})->middleware('throttle:10,1');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/login');
})->name('logout')->middleware('auth');

// Entry aplikasi diarahkan ke dashboard farmasi.
Route::get('/app', fn () => redirect('/app/pharmacy'))->name('tillora.dashboard')->middleware('auth');

Route::get('/app/orders/{id}/receipt', [PharmacyWebController::class, 'receipt'])->name('orders.receipt')->middleware('auth');

// ---------------------------------------------------------------------
// Pharmacy UI (POS Apotik)
// ---------------------------------------------------------------------
Route::prefix('/app/pharmacy')->middleware('auth')->name('pharmacy.')->group(function () {
    Route::get('/', [PharmacyWebController::class, 'dashboard'])->name('dashboard');
    Route::get('/medicines', [PharmacyWebController::class, 'medicines'])->name('medicines');
    Route::post('/medicines', [PharmacyWebController::class, 'medicineStore'])->name('medicines.store');
    Route::put('/medicines/{product}', [PharmacyWebController::class, 'medicineUpdate'])->name('medicines.update');
    Route::get('/batches', [PharmacyWebController::class, 'batches'])->name('batches');
    Route::post('/batches', [PharmacyWebController::class, 'batchStore'])->name('batches.store');
    Route::post('/batches/{batch}/adjust', [PharmacyWebController::class, 'batchAdjust'])->name('batches.adjust');
    Route::get('/expiration', [PharmacyWebController::class, 'expiration'])->name('expiration');
    Route::get('/prescriptions', [PharmacyWebController::class, 'prescriptions'])->name('prescriptions');
    Route::post('/prescriptions', [PharmacyWebController::class, 'prescriptionStore'])->name('prescriptions.store');
    Route::post('/prescriptions/{prescription}/verify', [PharmacyWebController::class, 'prescriptionVerify'])->name('prescriptions.verify');
    Route::post('/prescriptions/{prescription}/reject', [PharmacyWebController::class, 'prescriptionReject'])->name('prescriptions.reject');
    Route::post('/prescriptions/{prescription}/document', [PharmacyWebController::class, 'prescriptionDocumentStore'])->name('prescriptions.document.store');
    Route::get('/prescriptions/{prescription}/document', [PharmacyWebController::class, 'prescriptionDocumentDownload'])->name('prescriptions.document.download');
    Route::get('/compounding', [PharmacyWebController::class, 'compounding'])->name('compounding');
    Route::post('/compounding', [PharmacyWebController::class, 'compoundingStore'])->name('compounding.store');
    Route::post('/compounding/{preparation}/verify', [PharmacyWebController::class, 'compoundingVerify'])->name('compounding.verify');
    Route::post('/compounding/{preparation}/dispense', [PharmacyWebController::class, 'compoundingDispense'])->name('compounding.dispense');
    Route::get('/compounding/{preparation}/label', [PharmacyWebController::class, 'compoundingLabel'])->name('compounding.label');
    Route::get('/finance', [PharmacyWebController::class, 'finance'])->name('finance');
    Route::get('/pos', [PharmacyWebController::class, 'pos'])->name('pos');
    Route::post('/pos/checkout', [PharmacyWebController::class, 'posCheckout'])->name('pos.checkout');
    Route::get('/inventory', [PharmacyWebController::class, 'inventory'])->name('inventory');
    Route::get('/purchases', [PharmacyWebController::class, 'purchases'])->name('purchases');
    Route::post('/purchases/receive', [PharmacyWebController::class, 'purchaseReceive'])->name('purchases.receive');
    Route::get('/returns', [PharmacyWebController::class, 'returns'])->name('returns');
    Route::get('/returns/baru', [PharmacyWebController::class, 'returnCreate'])->name('returns.create');
    Route::post('/returns', [PharmacyWebController::class, 'returnStore'])->name('returns.store');
    Route::post('/returns/{retur}/selesai', [PharmacyWebController::class, 'returnComplete'])->name('returns.complete');
    Route::get('/reports', [PharmacyWebController::class, 'reports'])->name('reports');
    Route::get('/branches', [PharmacyWebController::class, 'branches'])->name('branches');
    Route::get('/settings', [PharmacyWebController::class, 'settings'])->name('settings');
    Route::put('/settings', [PharmacyWebController::class, 'settingsUpdate'])->name('settings.update');
    Route::get('/export/{report}/{format}', [PharmacyExportController::class, 'export'])
        ->whereIn('report', ['finance', 'expiry', 'inventory', 'controlled', 'branches'])
        ->whereIn('format', ['pdf', 'xlsx'])
        ->name('export');
});

// ---------------------------------------------------------------------
// CMS konten publik (landing page, artikel, halaman, fitur, testimoni, FAQ)
// ---------------------------------------------------------------------
Route::prefix('/app/cms')->middleware('auth')->name('cms.')->group(function () {
    Route::get('/', [CmsAdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/landing', [CmsAdminController::class, 'landing'])->name('landing');
    Route::put('/landing', [CmsAdminController::class, 'landingUpdate'])->name('landing.update');

    Route::get('/features', [CmsAdminController::class, 'features'])->name('features');
    Route::post('/features', [CmsAdminController::class, 'featureStore'])->name('features.store');
    Route::put('/features/{feature}', [CmsAdminController::class, 'featureUpdate'])->name('features.update');
    Route::delete('/features/{feature}', [CmsAdminController::class, 'featureDestroy'])->name('features.destroy');

    Route::get('/testimonials', [CmsAdminController::class, 'testimonials'])->name('testimonials');
    Route::post('/testimonials', [CmsAdminController::class, 'testimonialStore'])->name('testimonials.store');
    Route::put('/testimonials/{testimonial}', [CmsAdminController::class, 'testimonialUpdate'])->name('testimonials.update');
    Route::delete('/testimonials/{testimonial}', [CmsAdminController::class, 'testimonialDestroy'])->name('testimonials.destroy');

    Route::get('/faqs', [CmsAdminController::class, 'faqs'])->name('faqs');
    Route::post('/faqs', [CmsAdminController::class, 'faqStore'])->name('faqs.store');
    Route::put('/faqs/{faq}', [CmsAdminController::class, 'faqUpdate'])->name('faqs.update');
    Route::delete('/faqs/{faq}', [CmsAdminController::class, 'faqDestroy'])->name('faqs.destroy');

    Route::get('/categories', [CmsAdminController::class, 'categories'])->name('categories');
    Route::post('/categories', [CmsAdminController::class, 'categoryStore'])->name('categories.store');
    Route::put('/categories/{category}', [CmsAdminController::class, 'categoryUpdate'])->name('categories.update');
    Route::delete('/categories/{category}', [CmsAdminController::class, 'categoryDestroy'])->name('categories.destroy');

    Route::get('/articles', [CmsAdminController::class, 'articles'])->name('articles');
    Route::get('/articles/create', [CmsAdminController::class, 'articleCreate'])->name('articles.create');
    Route::post('/articles', [CmsAdminController::class, 'articleStore'])->name('articles.store');
    Route::get('/articles/{article}/edit', [CmsAdminController::class, 'articleEdit'])->name('articles.edit');
    Route::put('/articles/{article}', [CmsAdminController::class, 'articleUpdate'])->name('articles.update');
    Route::delete('/articles/{article}', [CmsAdminController::class, 'articleDestroy'])->name('articles.destroy');

    Route::get('/pages', [CmsAdminController::class, 'pages'])->name('pages');
    Route::get('/pages/create', [CmsAdminController::class, 'pageCreate'])->name('pages.create');
    Route::post('/pages', [CmsAdminController::class, 'pageStore'])->name('pages.store');
    Route::get('/pages/{page}/edit', [CmsAdminController::class, 'pageEdit'])->name('pages.edit');
    Route::put('/pages/{page}', [CmsAdminController::class, 'pageUpdate'])->name('pages.update');
    Route::delete('/pages/{page}', [CmsAdminController::class, 'pageDestroy'])->name('pages.destroy');
});

// ---------------------------------------------------------------------
// Master data produk & pembayaran
// ---------------------------------------------------------------------
Route::prefix('/app/master')->middleware('auth')->name('master.')->group(function () {
    Route::get('/categories', [\App\Http\Controllers\MasterDataController::class, 'categories'])->name('categories');
    Route::post('/categories', [\App\Http\Controllers\MasterDataController::class, 'categoryStore'])->name('categories.store');
    Route::put('/categories/{category}', [\App\Http\Controllers\MasterDataController::class, 'categoryUpdate'])->name('categories.update');
    Route::delete('/categories/{category}', [\App\Http\Controllers\MasterDataController::class, 'categoryDestroy'])->name('categories.destroy');

    Route::get('/brands', [\App\Http\Controllers\MasterDataController::class, 'brands'])->name('brands');
    Route::post('/brands', [\App\Http\Controllers\MasterDataController::class, 'brandStore'])->name('brands.store');
    Route::put('/brands/{brand}', [\App\Http\Controllers\MasterDataController::class, 'brandUpdate'])->name('brands.update');
    Route::delete('/brands/{brand}', [\App\Http\Controllers\MasterDataController::class, 'brandDestroy'])->name('brands.destroy');

    Route::get('/units', [\App\Http\Controllers\MasterDataController::class, 'units'])->name('units');
    Route::post('/units', [\App\Http\Controllers\MasterDataController::class, 'unitStore'])->name('units.store');
    Route::put('/units/{unit}', [\App\Http\Controllers\MasterDataController::class, 'unitUpdate'])->name('units.update');
    Route::delete('/units/{unit}', [\App\Http\Controllers\MasterDataController::class, 'unitDestroy'])->name('units.destroy');

    Route::get('/payment-methods', [\App\Http\Controllers\MasterDataController::class, 'paymentMethods'])->name('payment-methods');
    Route::post('/payment-methods', [\App\Http\Controllers\MasterDataController::class, 'paymentMethodStore'])->name('payment-methods.store');
    Route::put('/payment-methods/{method}', [\App\Http\Controllers\MasterDataController::class, 'paymentMethodUpdate'])->name('payment-methods.update');
    Route::delete('/payment-methods/{method}', [\App\Http\Controllers\MasterDataController::class, 'paymentMethodDestroy'])->name('payment-methods.destroy');
});

// ---------------------------------------------------------------------
// Tim, role, outlet, provider, notifikasi
// ---------------------------------------------------------------------
Route::prefix('/app/team')->middleware('auth')->name('team.')->group(function () {
    Route::get('/users', [\App\Http\Controllers\TeamController::class, 'users'])->name('users');
    Route::post('/users', [\App\Http\Controllers\TeamController::class, 'userStore'])->name('users.store');
    Route::get('/users/{user}/ubah', [\App\Http\Controllers\TeamController::class, 'userEdit'])->name('users.edit');
    Route::put('/users/{user}', [\App\Http\Controllers\TeamController::class, 'userUpdate'])->name('users.update');
    Route::post('/users/{user}/toggle', [\App\Http\Controllers\TeamController::class, 'userToggleActive'])->name('users.toggle');
    Route::delete('/users/{user}', [\App\Http\Controllers\TeamController::class, 'userDestroy'])->name('users.destroy');
    Route::get('/roles', [\App\Http\Controllers\TeamController::class, 'rolePermissions'])->name('roles');
    Route::put('/roles/{role}', [\App\Http\Controllers\TeamController::class, 'rolePermissionsUpdate'])->name('roles.update');
});

Route::prefix('/app/ops')->middleware('auth')->name('ops.')->group(function () {
    Route::get('/providers/baru', [\App\Http\Controllers\OpsController::class, 'providerCreate'])->name('providers.create');
    Route::post('/providers', [\App\Http\Controllers\OpsController::class, 'providerStore'])->name('providers.store');
    Route::get('/providers/{provider}/ubah', [\App\Http\Controllers\OpsController::class, 'providerEdit'])->name('providers.edit');
    Route::put('/providers/{provider}', [\App\Http\Controllers\OpsController::class, 'providerUpdate'])->name('providers.update');
    Route::delete('/providers/{provider}', [\App\Http\Controllers\OpsController::class, 'providerDestroy'])->name('providers.destroy');

    Route::get('/outlets/baru', [\App\Http\Controllers\OpsController::class, 'outletCreate'])->name('outlets.create');
    Route::post('/outlets', [\App\Http\Controllers\OpsController::class, 'outletStore'])->name('outlets.store');
    Route::get('/outlets/{outlet}/ubah', [\App\Http\Controllers\OpsController::class, 'outletEdit'])->name('outlets.edit');
    Route::put('/outlets/{outlet}', [\App\Http\Controllers\OpsController::class, 'outletUpdate'])->name('outlets.update');
    Route::delete('/outlets/{outlet}', [\App\Http\Controllers\OpsController::class, 'outletDestroy'])->name('outlets.destroy');

    Route::post('/notifications/{id}/baca', [\App\Http\Controllers\OpsController::class, 'notificationRead'])->name('notifications.read');
    Route::post('/notifications/baca-semua', [\App\Http\Controllers\OpsController::class, 'notificationReadAll'])->name('notifications.read-all');
});

// Retur supplier (batch-aware) untuk pengadaan farmasi
Route::prefix('/app/sales')->middleware('auth')->name('sales.')->group(function () {
    Route::get('/supplier-returns/baru', [\App\Http\Controllers\SalesController::class, 'supplierReturnCreate'])->name('supplier-returns.create');
    Route::post('/supplier-returns', [\App\Http\Controllers\SalesController::class, 'supplierReturnStore'])->name('supplier-returns.store');
    Route::post('/supplier-returns/{retur}/terima', [\App\Http\Controllers\SalesController::class, 'supplierReturnReceive'])->name('supplier-returns.receive');
    Route::delete('/supplier-returns/{retur}', [\App\Http\Controllers\SalesController::class, 'supplierReturnDestroy'])->name('supplier-returns.destroy');
});

// Supply/Pengadaan: PR, konversi satuan, PO, transfer batch, write-off
Route::prefix('/app/supply')->middleware('auth')->name('supply.')->group(function () {
    Route::get('/pr/baru', [\App\Http\Controllers\SupplyController::class, 'prCreate'])->name('pr.create');
    Route::post('/pr', [\App\Http\Controllers\SupplyController::class, 'prStore'])->name('pr.store');
    Route::post('/pr/{requisition}/ajukan', [\App\Http\Controllers\SupplyController::class, 'prSubmit'])->name('pr.submit');
    Route::delete('/pr/{requisition}', [\App\Http\Controllers\SupplyController::class, 'prDestroy'])->name('pr.destroy');

    Route::get('/conversions/baru', [\App\Http\Controllers\SupplyController::class, 'conversionCreate'])->name('conversions.create');
    Route::post('/conversions', [\App\Http\Controllers\SupplyController::class, 'conversionStore'])->name('conversions.store');
    Route::get('/conversions/{conversion}/ubah', [\App\Http\Controllers\SupplyController::class, 'conversionEdit'])->name('conversions.edit');
    Route::put('/conversions/{conversion}', [\App\Http\Controllers\SupplyController::class, 'conversionUpdate'])->name('conversions.update');
    Route::delete('/conversions/{conversion}', [\App\Http\Controllers\SupplyController::class, 'conversionDestroy'])->name('conversions.destroy');

    Route::get('/po/{order}/ubah', [\App\Http\Controllers\SupplyController::class, 'poEdit'])->name('po.edit');
    Route::put('/po/{order}', [\App\Http\Controllers\SupplyController::class, 'poUpdate'])->name('po.update');
    Route::delete('/po/{order}', [\App\Http\Controllers\SupplyController::class, 'poDestroy'])->name('po.destroy');
    Route::post('/po/{order}/order', [\App\Http\Controllers\SupplyController::class, 'poOrder'])->name('po.order');
    Route::post('/po/{order}/receive', [\App\Http\Controllers\SupplyController::class, 'poReceive'])->name('po.receive');
    Route::post('/po/{order}/cancel', [\App\Http\Controllers\SupplyController::class, 'poCancel'])->name('po.cancel');

    Route::get('/transfers/baru', [\App\Http\Controllers\SupplyController::class, 'transferCreate'])->name('transfers.create');
    Route::post('/transfers', [\App\Http\Controllers\SupplyController::class, 'transferStore'])->name('transfers.store');
    Route::post('/transfers/{transfer}/send', [\App\Http\Controllers\SupplyController::class, 'transferSend'])->name('transfers.send');
    Route::post('/transfers/{transfer}/receive', [\App\Http\Controllers\SupplyController::class, 'transferReceive'])->name('transfers.receive');
    Route::post('/transfers/{transfer}/cancel', [\App\Http\Controllers\SupplyController::class, 'transferCancel'])->name('transfers.cancel');
    Route::delete('/transfers/{transfer}', [\App\Http\Controllers\SupplyController::class, 'transferDestroy'])->name('transfers.destroy');

    Route::get('/writeoffs/baru', [\App\Http\Controllers\SupplyController::class, 'writeoffCreate'])->name('writeoffs.create');
    Route::post('/writeoffs', [\App\Http\Controllers\SupplyController::class, 'writeoffStore'])->name('writeoffs.store');
});

// Form simpan halaman data bersama (pelanggan, supplier, PO)
Route::middleware('auth')->group(function () {
    Route::post('/app/store/customer', [\App\Http\Controllers\RetailStoreController::class, 'storeCustomer'])->name('tillora.store.customer');
    Route::put('/app/store/customer/{customer}', [\App\Http\Controllers\RetailStoreController::class, 'customerUpdate'])->name('tillora.store.customer.update');
    Route::delete('/app/store/customer/{customer}', [\App\Http\Controllers\RetailStoreController::class, 'customerDestroy'])->name('tillora.store.customer.destroy');
    Route::post('/app/store/supplier', [\App\Http\Controllers\RetailStoreController::class, 'supplierStore'])->name('tillora.store.supplier');
    Route::put('/app/store/supplier/{supplier}', [\App\Http\Controllers\RetailStoreController::class, 'supplierUpdate'])->name('tillora.store.supplier.update');
    Route::delete('/app/store/supplier/{supplier}', [\App\Http\Controllers\RetailStoreController::class, 'supplierDestroy'])->name('tillora.store.supplier.destroy');
    Route::post('/app/store/purchase-order', [\App\Http\Controllers\RetailStoreController::class, 'storePurchaseOrder'])->name('tillora.store.po');
});

Route::redirect('/register', '/login')->name('register');

Route::get('/forgot-password', function () {
    return auth()->check() ? redirect('/app') : view('auth.forgot-password');
})->middleware('guest')->name('password.request');

Route::post('/forgot-password', function (Request $request) {
    $request->validate(['email' => ['required', 'email']]);
    \Illuminate\Support\Facades\Password::sendResetLink($request->only('email'));

    return back()->with('status', 'Tautan reset dikirim bila email terdaftar di sistem kami.');
})->middleware(['guest', 'throttle:20,1'])->name('password.email');

Route::get('/reset-password/{token}', function (string $token) {
    return auth()->check() ? redirect('/app') : view('auth.reset-password', ['token' => $token]);
})->middleware('guest')->name('password.reset');

Route::post('/reset-password', function (Request $request) {
    $request->validate([
        'token' => 'required|string',
        'email' => ['required', 'email'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $status = \Illuminate\Support\Facades\Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, $password) {
            $user->forceFill(['password' => \Illuminate\Support\Facades\Hash::make($password)])->save();
        }
    );

    return $status === \Illuminate\Support\Facades\Password::PASSWORD_RESET
        ? redirect('/login')->with('status', 'Password berhasil diubah. Silakan masuk.')
        : back()->withErrors(['email' => 'Tautan tidak valid atau kedaluwarsa. Minta tautan baru.']);
})->middleware(['guest', 'throttle:20,1'])->name('password.update');

Route::redirect('/admin/login', '/login', 302);

require base_path('routes/pair-routes.php');

// Halaman data bersama (pelanggan, supplier, PO, toko)
Route::get('/app/{page}', [\App\Http\Controllers\RetailPageController::class, 'show'])->name('tillora.page')->middleware('auth');
