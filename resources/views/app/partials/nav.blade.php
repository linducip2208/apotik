<nav class="topbar-nav" aria-label="Main navigation">
    <div class="app-container">
        <ul class="nav-menu">
            @auth
            @if(auth()->user()->hasPermission('view-farmasi') || auth()->user()->hasPermission('pos-access'))
            <li class="nav-item"><a class="nav-link" href="/app/pharmacy"><i class="bi bi-grid-1x2"></i><span>Dashboard</span></a></li>
            <li class="nav-item"><a class="nav-link" href="/pos"><i class="bi bi-upc-scan"></i><span>POS</span></a></li>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false"><i class="bi bi-capsule"></i><span>Farmasi</span></a>
                <ul class="dropdown-menu nav-dropdown">
                    <li><a class="dropdown-item" href="/app/pharmacy/medicines"><i class="bi bi-capsule-pill"></i> Katalog Obat</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/inventory"><i class="bi bi-clipboard-data"></i> Inventaris</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/batches"><i class="bi bi-boxes"></i> Batch & Lot</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/expiration"><i class="bi bi-calendar-x"></i> Kedaluwarsa</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/prescriptions"><i class="bi bi-file-medical"></i> Resep</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/compounding"><i class="bi bi-eyedropper"></i> Racikan</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/returns"><i class="bi bi-arrow-counterclockwise"></i> Retur</a></li>
                </ul>
            </li>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false"><i class="bi bi-graph-up-arrow"></i><span>Laporan</span></a>
                <ul class="dropdown-menu nav-dropdown">
                    <li><a class="dropdown-item" href="/app/pharmacy/finance"><i class="bi bi-cash-coin"></i> Keuangan Farmasi</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/expenses"><i class="bi bi-wallet2"></i> Pengeluaran</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/payables"><i class="bi bi-receipt"></i> Hutang Supplier</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/patient-deposits"><i class="bi bi-piggy-bank"></i> Deposit Pasien</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/journals"><i class="bi bi-journal-text"></i> Jurnal Umum</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/accounts"><i class="bi bi-list-ul"></i> Akun Perkiraan</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/reports"><i class="bi bi-file-earmark-bar-graph"></i> Laporan & Ekspor</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/branches"><i class="bi bi-buildings"></i> Perbandingan Cabang</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/settings"><i class="bi bi-sliders"></i> Pengaturan Farmasi</a></li>
                </ul>
            </li>
            @endif
            @if(auth()->user()->hasPermission('view-pembelian') || auth()->user()->hasPermission('view-master-data'))
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false"><i class="bi bi-truck"></i><span>Pengadaan</span></a>
                <ul class="dropdown-menu nav-dropdown">
                    <li><a class="dropdown-item" href="/app/pharmacy/purchases"><i class="bi bi-box-arrow-in-down"></i> Penerimaan Barang</a></li>
                    <li><a class="dropdown-item" href="/app/purchase-create"><i class="bi bi-clipboard-plus"></i> Buat PO</a></li>
                    <li><a class="dropdown-item" href="/app/purchase-orders"><i class="bi bi-list-ul"></i> Daftar PO</a></li>
                    <li><a class="dropdown-item" href="/app/purchase-requisitions"><i class="bi bi-clipboard-check"></i> Permintaan Pembelian</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="/app/suppliers-list"><i class="bi bi-truck"></i> Supplier</a></li>
                    <li><a class="dropdown-item" href="/app/stock-transfers"><i class="bi bi-arrow-left-right"></i> Transfer Stok</a></li>
                    <li><a class="dropdown-item" href="/app/pharmacy/stock-opnames"><i class="bi bi-clipboard-check"></i> Stock Opname</a></li>
                    <li><a class="dropdown-item" href="/app/unit-conversions"><i class="bi bi-rulers"></i> Konversi Satuan</a></li>
                </ul>
            </li>
            @endif
            @if(auth()->user()->hasPermission('view-master-data') || auth()->user()->hasPermission('view-sistem'))
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false"><i class="bi bi-gear"></i><span>Admin</span></a>
                <ul class="dropdown-menu nav-dropdown">
                    <li><a class="dropdown-item" href="/app/customers-list"><i class="bi bi-people"></i> Pelanggan</a></li>
                    <li><a class="dropdown-item" href="/app/stores-list"><i class="bi bi-shop"></i> Toko / Outlet</a></li>
                    <li><a class="dropdown-item" href="/app/team/users"><i class="bi bi-person-gear"></i> Pengguna</a></li>
                    <li><a class="dropdown-item" href="/app/team/roles"><i class="bi bi-key"></i> Hak Akses Role</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="/app/master/categories"><i class="bi bi-tags"></i> Kategori</a></li>
                    <li><a class="dropdown-item" href="/app/master/brands"><i class="bi bi-award"></i> Brand</a></li>
                    <li><a class="dropdown-item" href="/app/master/units"><i class="bi bi-rulers"></i> Satuan</a></li>
                    <li><a class="dropdown-item" href="/app/master/payment-methods"><i class="bi bi-credit-card"></i> Metode Pembayaran</a></li>
                    @if(auth()->user()->hasPermission('view-website'))
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="/app/cms"><i class="bi bi-globe2"></i> Website / CMS</a></li>
                    @endif
                </ul>
            </li>
            @endif
            @endauth
        </ul>
    </div>
</nav>
