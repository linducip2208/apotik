<div class="offcanvas offcanvas-start mobile-nav" tabindex="-1" id="mobileNav" aria-labelledby="mobileNavLabel">
    <div class="offcanvas-header">
        <a class="topbar-brand" href="/app/pharmacy" id="mobileNavLabel">
            <span class="brand-mark"><img src="{{ \App\Services\BrandService::logoUrl() ?: '/app-assets/images/logo-mark.svg' }}" alt="" width="32" height="32"></span>
            <span class="brand-text"><span class="brand-name">{{ \App\Services\BrandService::name() }}</span><span class="brand-sub">Apotek OS</span></span>
        </a>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div class="p-3 border-bottom">
            <a class="mobile-user" href="/app/pharmacy/settings">
                <span class="profile-avatar"><img src="/app-assets/images/avatars/avatar-11.svg" alt=""><span class="presence"></span></span>
                <span class="flex-grow-1"><strong>{{ auth()->user()?->name ?? 'Kasir' }}</strong><small>{{ ucfirst(auth()->user()?->role ?? 'staff') }}</small></span>
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>
        <div class="p-3">
            @auth
            <div class="mega-title">Farmasi</div>
            <a class="mobile-nav-link" href="/app/pharmacy"><i class="bi bi-speedometer2"></i>Dashboard Farmasi</a>
            <a class="mobile-nav-link" href="/pos"><i class="bi bi-upc-scan"></i>POS Apotek Full</a>
            <a class="mobile-nav-link" href="/app/pharmacy/medicines"><i class="bi bi-capsule-pill"></i>Katalog Obat</a>
            <a class="mobile-nav-link" href="/app/pharmacy/inventory"><i class="bi bi-clipboard-data"></i>Inventaris</a>
            <a class="mobile-nav-link" href="/app/pharmacy/batches"><i class="bi bi-boxes"></i>Batch & Lot</a>
            <a class="mobile-nav-link" href="/app/pharmacy/expiration"><i class="bi bi-calendar-x"></i>Kedaluwarsa</a>
            <a class="mobile-nav-link" href="/app/pharmacy/purchases"><i class="bi bi-box-arrow-in-down"></i>Pembelian</a>
            <a class="mobile-nav-link" href="/app/pharmacy/prescriptions"><i class="bi bi-file-medical"></i>Resep</a>
            <a class="mobile-nav-link" href="/app/pharmacy/compounding"><i class="bi bi-eyedropper"></i>Racikan</a>
            <a class="mobile-nav-link" href="/app/pharmacy/returns"><i class="bi bi-arrow-counterclockwise"></i>Retur</a>
            <div class="mega-title mt-3">Laporan</div>
            <a class="mobile-nav-link" href="/app/pharmacy/finance"><i class="bi bi-graph-up-arrow"></i>Keuangan Farmasi</a>
            <a class="mobile-nav-link" href="/app/pharmacy/expenses"><i class="bi bi-wallet2"></i>Pengeluaran</a>
            <a class="mobile-nav-link" href="/app/pharmacy/payables"><i class="bi bi-receipt"></i>Hutang Supplier</a>
            <a class="mobile-nav-link" href="/app/pharmacy/patient-deposits"><i class="bi bi-piggy-bank"></i>Deposit Pasien</a>
            <a class="mobile-nav-link" href="/app/pharmacy/journals"><i class="bi bi-journal-text"></i>Jurnal Umum</a>
            <a class="mobile-nav-link" href="/app/pharmacy/accounts"><i class="bi bi-list-ul"></i>Akun Perkiraan</a>
            <a class="mobile-nav-link" href="/app/pharmacy/stock-opnames"><i class="bi bi-clipboard-check"></i>Stock Opname</a>
            <a class="mobile-nav-link" href="/app/pharmacy/reports"><i class="bi bi-file-earmark-bar-graph"></i>Laporan &amp; Ekspor</a>
            <a class="mobile-nav-link" href="/app/pharmacy/branches"><i class="bi bi-buildings"></i>Cabang</a>
            <a class="mobile-nav-link" href="/app/pharmacy/settings"><i class="bi bi-sliders"></i>Pengaturan Farmasi</a>
            <div class="mega-title mt-3">Data &amp; Admin</div>
            <a class="mobile-nav-link" href="/app/customers-list"><i class="bi bi-people"></i>Pelanggan</a>
            <a class="mobile-nav-link" href="/app/suppliers-list"><i class="bi bi-truck"></i>Supplier</a>
            <a class="mobile-nav-link" href="/app/purchase-orders"><i class="bi bi-list-ul"></i>Purchase Order</a>
            <a class="mobile-nav-link" href="/app/stock-transfers"><i class="bi bi-arrow-left-right"></i>Transfer Stok</a>
            <a class="mobile-nav-link" href="/app/unit-conversions"><i class="bi bi-rulers"></i>Konversi Satuan</a>
            <a class="mobile-nav-link" href="/app/team/users"><i class="bi bi-person-gear"></i>Pengguna</a>
            <a class="mobile-nav-link" href="/app/team/roles"><i class="bi bi-key"></i>Hak Akses Role</a>
            <a class="mobile-nav-link" href="/app/master/categories"><i class="bi bi-tags"></i>Kategori</a>
            <a class="mobile-nav-link" href="/app/master/brands"><i class="bi bi-award"></i>Brand</a>
            <a class="mobile-nav-link" href="/app/master/units"><i class="bi bi-rulers"></i>Satuan</a>
            <a class="mobile-nav-link" href="/app/master/payment-methods"><i class="bi bi-credit-card"></i>Metode Pembayaran</a>
            @if(auth()->user()->hasPermission('view-website'))
            <div class="mega-title mt-3">Website</div>
            <a class="mobile-nav-link" href="/app/cms"><i class="bi bi-globe2"></i>CMS Landing &amp; Konten</a>
            @endif
            @endauth
        </div>
    </div>
</div>
