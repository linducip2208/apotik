# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan
[Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased — Approval Role, Backup/Restore CMS & A/B Testing] - 2026-12-16

### Added
- Permission `approve-website` (group website) untuk menyetujui/menolak konten; migration memasang permission ke role manager (owner tetap superadmin). Approve/reject artikel & halaman kini wajib `approve-website`, edit/submit tetap `edit-website`.
- **Export/Import Backup CMS** (`/app/cms/export`, `/app/cms/import`): JSON berisi settings, fitur, testimoni, FAQ, kategori, artikel, halaman, campaign, banner; import memakai updateOrCreate aman dalam transaksi.
- **A/B Testing Landing** (`/app/cms/experiments`): eksperimen judul hero varian A/B dengan jadwal tayang, cookie assignment 30 hari, counter impresi & klik, CTR di dashboard admin, redirect klik aman (`/ab/click/{experiment}/{variant}`) dengan proteksi open redirect.
- Migrasi `2026_12_16_000004_create_cms_experiments_and_approval_permission` (dijalankan di MySQL lokal `apotik`).
- `phpunit.xml` diarahkan ke **MySQL** (database test `apotik_test`) — bukan SQLite/PostgreSQL; runtime utama tetap `apotik`.
- Test `PlatformEnterpriseTest` (3 test) untuk permission approval, export/import backup, dan A/B assignment/impression/click/open-redirect.

### Verified (MySQL)
- `php artisan test --compact` (default MySQL `apotik_test`): **186/186 PASS, 1321 assertions**.
- Lint PHP 344 file OK; `route:list --except-vendor` 358 route; `view:cache` OK; `node --check public/sw.js` OK.
- Migrasi `2026_12_16_000004` DONE di MySQL `apotik`; `apotik_test` terpisah untuk test; database utama `apotik` tidak tersentuh test (tetap 5 user).

## [Unreleased — Production CMS Workflow, Analytics & Deposit Pasien] - 2026-12-16

### Added
- **Workflow review konten**: status artikel/halaman `draft → review → published / archived`, aksi Ajukan Review, Setujui & Terbitkan, Tolak dengan catatan; metadata `submitted_at`, `reviewed_by`, `reviewed_at`, `review_note`; semua perubahan tercatat sebagai revisi.
- **Optimasi media otomatis**: upload gambar membuat varian WebP (maks 1600px) + thumbnail WebP (480px) memakai GD; path disimpan dan file varian ikut dihapus saat media dihapus.
- **Analytics CMS**: pencatatan kunjungan halaman publik (`cms_page_views`) untuk landing, artikel, halaman, campaign, cabang, dan daftar artikel; dashboard `/app/cms/analytics` menampilkan total, 30 hari, hari ini, tren 14 hari, halaman & artikel terpopuler.
- **Deposit pasien**: top-up dan pemakaian saldo deposit (`patient_deposits`) per outlet dengan validasi saldo, nomor deposit unik, halaman `/app/pharmacy/patient-deposits`, dan saldo di profil pasien.
- Migrasi `2026_12_16_000003_create_cms_workflow_analytics_deposits` (juga dijalankan di MySQL lokal `apotik`).
- Test `PlatformAdvancedTest` (4 test) untuk workflow review/approval, media WebP/thumbnail, analytics tracking + dashboard, dan deposit pasien.

### Verified
- Full suite SQLite: **183/183 PASS, 1279 assertions**.
- Full suite MySQL 8.4 DB sementara: **183/183 PASS, 1279 assertions** (DB sementara dihapus).
- Lint PHP 341 file OK; `route:list --except-vendor` 351 route; `view:cache` OK; `node --check public/sw.js` OK.
- Migrasi `2026_12_16_000003` DONE di MySQL lokal `apotik`; tabel/kolom baru terverifikasi. PostgreSQL belum dijalankan ulang.

## [Unreleased — Platform CMS & POS Apotek Lengkap] - 2026-12-16

### Added
- **CMS produksi**: Media Library upload gambar (maks 5 MB, folder, alt), Menu Builder header/footer, Banner/Announcement terjadwal, Campaign layanan kesehatan + halaman publik `/campaign/{slug}`, form kontak/lead (`cms_leads`) + halaman admin Leads, revisi/preview/restore artikel & halaman, upload cover/OG image, `sitemap.xml`, `feed.xml` RSS, JSON-LD/Open Graph.
- **SEO lokal outlet**: halaman publik `/apotek/{slug}` dengan alamat, telepon, jam buka, peta, deskripsi, campaign & artikel; field outlet `slug/description/opening_hours/map_url/image` dan form admin outlet diperluas.
- **POS Apotek full-screen `/pos`**: pencarian/barcode AJAX, keranjang dengan diskon per item, resep terverifikasi, split payment, pelanggan/catatan, hold/resume cart (`pos_held_carts`), buka/tutup shift kas & selisih kas (`pos_shifts`), void transaksi dengan pemulihan stok, customer display `/pos/display`, antrean offline localStorage + replay otomatis, API POS (`/api/v1/pos/*`), service worker cache `pos-apotek-v8`.
- **Inventori & keuangan**: stock opname berbatch (`pharmacy_stock_opnames` + items, update fisik, approve menyesuaikan batch & ledger), halaman Pengeluaran dengan jurnal otomatis, Chart of Accounts, Jurnal Umum, Hutang Supplier + pembayaran.
- **Pasien/CRM ringan**: field `patient_code`, `gender`, `allergies`, `notes`, profil pasien + riwayat resep di detail pelanggan.
- **Headless CMS API**: `/api/v1/cms/landing`, `/articles`, `/articles/{slug}`, `/pages/{slug}`, `/campaigns/{slug}`, `/branches/{slug}`, `/menus`.
- Migrasi `2026_12_16_000002_create_pharmacy_platform_extensions` + backfill slug outlet; default menu header/footer.
- Test `PlatformCompleteTest` (4 test) mencakup CMS produksi, POS full, inventori/keuangan, branch/SEO lokal, headless API, API POS, dan service worker.

### Verified
- `php artisan test --compact`: **179/179 PASS, 1205 assertions** (SQLite); suite yang sama di MySQL 8.4 DB sementara juga **179/179 PASS, 1205 assertions**.
- `npm run build` PASS; lint PHP OK; `route:list --except-vendor` 342 route; `view:cache` OK; `node --check public/sw.js` OK.
- Migrasi `2026_12_16_000002` sudah dijalankan di MySQL lokal `apotik`; outlet slug/menu default terisi. PostgreSQL belum dijalankan ulang.

## [Unreleased — Landing Page Publik & CMS Apotek] - 2026-12-16

### Added
- Landing page publik apotek di `/` dengan hero, alur kerja, fitur, testimoni, artikel terbaru, FAQ, CTA, footer kontak, dan tautan halaman statis; responsif dan mendukung `prefers-reduced-motion`.
- Halaman publik `/artikel`, `/artikel/{slug}`, dan `/halaman/{slug}` dengan status draft/terbit, SEO title/description, sanitasi HTML, serta soft delete.
- CMS `/app/cms`: dashboard statistik, edit konten landing (hero, judul bagian, CTA, kontak, footer, SEO), CRUD fitur, testimoni, FAQ, kategori artikel, artikel, dan halaman statis.
- Tabel `cms_settings`, `cms_features`, `cms_testimonials`, `cms_faqs` + migrasi `2026_12_16_000001_create_pharmacy_cms_tables`; default konten apotek, 2 artikel dan 2 halaman contoh. Artikel/halaman/kategori memakai tabel CMS yang sudah ada.
- Menu Website/CMS di navigasi desktop dan mobile; otorisasi memakai permission `view-website`, `create-website`, `edit-website`, `delete-website`.
- Test `CmsLandingTest` (6 test) mencakup render landing/CMS, hak akses, update landing, CRUD fitur/testimoni/FAQ/kategori, publish flow artikel/halaman, sanitasi HTML, dan soft delete.

### Verified
- `php artisan test --compact`: **175/175 PASS, 1073 assertions** (SQLite); suite yang sama di MySQL 8.4 DB sementara juga **175/175 PASS, 1073 assertions**.
- `npm run build` (Vite + Tailwind portal.css/portal.js) PASS; lint PHP 303 file OK; `route:list --except-vendor` 274 route; `view:cache` OK.
- PostgreSQL 18 belum dijalankan ulang setelah perubahan ini.

## [Unreleased — Cleanup Retail / Fokus Apotek] - 2026-12-16

### Removed
- Modul retail tidak terpakai: CMS/blog/website/public portal, promo/voucher/loyalty/membership/gift-card/deposit,
  marketplace/delivery/fulfillment, bahan baku/resep produksi/assembly/consignment/bin-location/serial-number/
  supplier-contract/rating, POS retail, shift/cash-drawer/attendance/roster/held-cart, laporan/export retail,
  split bill — beserta route, controller, view, model, dan test terkait (38 file test usang dihapus).
- Data master/transaksi retail di DB runtime `apotik` dikosongkan (produk, order/transaksi, customer/supplier,
  group/tier/reward/promo); user, outlet, unit, payment method, role/permission, akun, dan setting dipertahankan.
  DB lama `pos_retail` tidak disentuh; tabel lama belum di-drop.

### Changed
- `CheckoutService`, `Order`, `Retur` didecouple dari fitur retail; alur farmasi (FEFO, gate resep, COGS batch,
  retur/restore batch, pembatalan) dipertahankan.
- Route web/API/console, menu desktop/mobile, dashboard, layout, dan footer difokuskan ke apotek + data bersama.
- Password reset, pairing `__pair`/`/admin/login`, dan halaman data bersama (pelanggan, supplier, PO, gudang,
  transfer stok, konversi satuan, toko) tetap berfungsi.
- `DemoDataSeeder` dibersihkan: tidak lagi membuat 1000 produk/500 order/data retail; sekarang hanya seed akun demo, 3 outlet apotek, kategori/satuan/metode bayar, pengaturan farmasi, dan COA.
- Verifikasi pasca-cleanup: `php artisan test --compact` **169/169 PASS, 971 assertions** (SQLite);
  `route:list` 240 route; lint PHP 255 file OK; `view:cache` dan `node --check public/sw.js` OK.
  Full suite MySQL 8.4 juga sudah dijalankan ulang **169/169 PASS, 971 assertions** (DB sementara, dihapus setelah tes); PostgreSQL belum dijalankan ulang; angka 445/2264 adalah historis pra-cleanup.

## [Unreleased — Pharma POS v1.0 Extension] - 2026-12-15

### Added (belum di-commit / belum rilis produksi)
- Domain farmasi: klasifikasi obat, batch/lot inventory, FEFO, expiry protection, unit conversion (bcmath),
  prescription workflow (verifikasi apoteker + penyerahan parsial), compounding/racikan (konsumsi bahan sekali),
  purchase receiving parsial dengan batch, retur batch-aware + karantina, split bill batch-aware, HPP batch di jurnal.
- Laporan keuangan farmasi: omzet neto, HPP batch, laba kotor/bersih, valuasi persediaan, kerugian expired,
  slow-moving/dead stock, break-even + simulasi target, perbandingan cabang.
- API v1 `/api/v1/pharmacy/*`; UI `/app/pharmacy/*` (dashboard, katalog obat, batch, kedaluwarsa, resep, racikan, keuangan).
- Command `pharmacy:expiry-alerts` (terjadwal harian) dengan ambang konfigurasi `pharmacy_expiry_thresholds`;
  opsi `--notify` mengirim notifikasi database ke owner/apoteker (`PharmacyExpiryAlert`).
- Permission group `farmasi` + role `apoteker` di `RolePermissionSeeder`.
- POS Farmasi web (`/app/pharmacy/pos`) dengan panel resep terverifikasi, FEFO, pembayaran, struk.
- Halaman Inventaris, Pembelian/GRN batch, Retur batch, Laporan & Ekspor, Cabang, Pengaturan Farmasi + grid 17 modul pada dashboard.
- Upload/download dokumen resep privat (PDF/JPG/PNG max 5 MB, disk `local`, otorisasi outlet).
- Laporan obat terkontrol (narkotika/psikotropika/prekursor) + API `/reports/controlled`.
- Export PDF/Excel farmasi: keuangan, expiry, inventory, controlled, branches.
- Supplier return batch-aware: web form batch selector + API `/pharmacy/supplier-returns` + pengurangan stok batch atomik.
- Transfer stok batch antar outlet/warehouse: `batch_id` opsional pada stock transfer, batch dipindah + ledger `transfer_out/transfer_in`, API/web batch selector, validasi stok/expiry.
- Notifikasi expiry database; pengaturan masa berlaku resep; workflow refill (`refill_count`/`refill_used`);
  Browser QA Chrome headless desktop+mobile (30/30) dan script benchmark data sintetis.
- Perbaikan portabilitas PostgreSQL (`FOR UPDATE` agregat checkout, migrasi nullable shift, provider `is_active`,
  dashboard `EXTRACT`, `HAVING` alias, fixture test PR) dan `sales-supplier-return/supply-transfer` form batch selector.
- Dokumentasi lengkap di `docs/PHARMACY_*.md`, `DATABASE_SCHEMA.md`, `API_DOCUMENTATION.md`, `SECURITY_AUDIT.md`,
  `TEST_REPORT.md`, `TASK_LEDGER.md`, `MASTER_AUDIT.md`, `IMPLEMENTATION_PLAN.md`, `USER_MANUAL.md`, `DEPLOYMENT.md`.

### Verified
- **445 test Laravel lulus (termasuk 31 test farmasi baru)** — lihat `docs/TEST_REPORT.md`.
- Migrasi fresh SQLite, MySQL 8.4, dan PostgreSQL 18 lulus.
- Full suite MySQL 8.4: 445/445 PASS (2264 assertions) dan PostgreSQL 18: 445/445 PASS (2264 assertions), sama dengan SQLite.
- Browser QA Chrome headless desktop+mobile 15 halaman farmasi: 30/30 PASS; benchmark sintetis tersedia untuk SQLite & MySQL (`scripts/pharmacy-benchmark.php`).
- Profitabilitas per kategori/obat, label racikan cetak, OpenAPI (`docs/openapi-pharmacy.yaml`), database lokal baru `apotik`.
- Uji konkurensi nyata MySQL 2 proses checkout batch terakhir: 1 sukses, 1 ditolak, stok tidak negatif.

### Blocked / not verified
- Gateway pembayaran nyata (kredensial/callback provider), Flutter client, database-per-tenant SaaS control plane,
  browser visual/a11y otomatis, benchmark data besar, pentest eksternal, dan integrasi pelaporan regulator resmi
  (SATUSEHAT/BPOM) — lihat `docs/TASK_LEDGER.md`.

## [2.14.0] - 2026-12-04

### Finalisasi (audit otonom penuh)
- API aditif (kompatibel mundur): `POST purchase-orders/{id}/order|cancel`,
  `GET stock-transfers|opnames|returns/{id}`, `POST returns/{id}/reject`,
  `DELETE suppliers/{id}` (guard dipakai). Guard status: receive wajib
  `ordered`, retur complete/reject wajib `pending`, opname approve wajib
  `pending`, transfer receive wajib `sent` (API + web selaras).
- Keamanan: `authorizeOutlet` fail-closed + flag opsional; export wajib
  `view-laporan`; filter jurnal `order_split/return/payment*`; split-bill
  lock + guard status + cek outlet service-level; daily report owner/star;
  level notifikasi di-whitelist; skema URL sosial dibatasi; logo
  tulis-dulu-baru-hapus; outlet aktif saja untuk non-owner.
- Sanitizer SVG: tanpa `LIBXML_NOENT`, tolak DOCTYPE/ENTITY, hapus
  animate*/set/use, cek URL semua atribut, pertahankan `url(#grad)` internal.
- Hapus: aset `public/css+js/filament` (4.3 MB), `outletIdOrNull`,
  `sales-create.blade.php`, `detail-picker` + service, duplikat nav +
  redirect key; komentar Filament basi; banner HISTORIS di 9 dokumen.
- UX: konfirmasi broadcast-wa, hint format logo/favicon.
- Dokumen: API + parity + DEPLOYMENT + TESTING + README + CHANGELOG
  diselaraskan; laporan final `docs/FINALIZATION_REPORT.md`.
- Tes: `ApiWriteActionsTest` (7), `SecurityRegressionTest`,
  `ExportOutletIsolationTest`; suite 414 hijau, 0 risky; QA 3 viewport 9/9.

## [2.13.1] - 2026-12-04

### Perbaikan upload logo & favicon
- Penyebab: aturan `image` menolak file `.ico` (kontradiksi dengan
  `mimes:...ico`), SVG ditolak pasca-hardening, logo >2 MB ditolak,
  dan favicon layout hardcoded sehingga file yang terunggah tak tampil.
- Logo/sekunder: `file|mimes:png,jpg,jpeg,svg,webp` maks 5 MB; SVG
  disanitasi server-side (`App\Support\SvgSanitizer`: buang script,
  handler `on*`, URL javascript:/eksternal, foreignObject).
- Favicon: `file|mimes:png,jpg,jpeg,svg,webp,ico` maks 1 MB;
  layout `/app` memakai `BrandService::faviconUrl()`.
- Form brand menampilkan format & batas ukuran yang diterima.
- Tes `BrandUploadTest` (6): PNG tampil di `/app`, SVG jahat disanitasi,
  favicon SVG tampil di layout, ICO asli diterima, file lama dihapus.

## [2.13.0] - 2026-12-04

### Filament Dihapus Penuh
- Paket composer `filament/*` dihapus (`composer remove` setara +
  hook `filament:upgrade` dibuang): tidak ada lagi kode vendor Filament
  di instalasi. Nol referensi `Filament\` di `app/` dan `tests/`.
- Notifikasi console beralih ke `App\Notifications\OperationalAlert`
  (database-native, payload `title`/`body`/`level`) — tampilan
  `/app/notifications` tidak berubah (membaca kunci generik).
- `TablerFilamentIcons` + helper `heroiconMap`/`filamentSvg` dihapus.
- Fresh install + seed penuh terverifikasi di SQLite terpisah
  (migrate:fresh + db:seed hijau); seeder memakai
  `Schema::disable/enableForeignKeyConstraints` agar lintas driver.
- Berkas staging mati `updatephp/app/Filament/.../ProvidersTable.php`
  (tak direferensikan) dihapus.
- 5 tes risky `SchedulerTest` diperbaiki (`Artisan::call` + asersi nyata,
  0 risky) — upaya sebelumnya via PendingCommand di-revert karena fatal.

## [2.12.0] - 2026-12-04

### Notifikasi & Dead Code
- Penerima notifikasi operasional kini memakai `User::notifyTargets()`
  (owner string + pemegang permission pivot, hanya user aktif) — user
  dengan hak via pivot tidak lagi terlewat; user tanpa hak tidak lagi
  menerima notif modul lain. Berlaku untuk pending payment, stok menular,
  expiry, birthday, reminder, auto-PO, daily report.
- Hapus kode mati: `TablerFilamentIcons` (boot + file) pasca penghapusan
  panel; helper `heroiconMap`/`filamentSvg` di `TablerIcons`; komentar
  "Filament" basi di middleware/controllers/support.
- Tes `NotificationRecipientsTest` (2): pivot vs string vs nonaktif.

### QA
- Skrip browser QA mendukung `QA_VIEWPORT=tablet` (768×1024) + prefix
  screenshot `t-`; sentuhan (`hasTouch`) aktif untuk mobile/tablet.

## [2.11.0] - 2026-12-04

### Keamanan
- Upload SVG ditolak (media library + logo/brand): cegah stored XSS dari
  `/storage`. File SVG lama tetap tampil; hanya upload baru yang diblokir.
- License fail-closed: default `LICENSE_DEV_BYPASS=false`; suite pengujian
  mengaktifkan bypass eksplisit via `phpunit.xml`. Template `.env.example`
  menandai `APP_ENV=production` + `LICENSE_DEV_BYPASS=false` wajib produksi.
- Throttle login: `POST /login` (web) dan `POST /portal/login|register`
  dibatasi 10/menit (sejajar API).
- Reset password anti-enumerasi: email tak terdaftar mendapat respons
  generik yang sama (tanpa `withErrors`) + tes regresi.
- CORS default fail-closed (kosong = tolak lintas-origin); `.env.example`
  mewajibkan origin eksplisit + `SESSION_SECURE_COOKIE` untuk produksi.

### Isolasi Outlet
- API: `reports/stock`, `inventory/forecast`, `supplier-payables` (+bayar),
  `marketplace-orders` kini di-scope ke outlet user; `orders/today|history`
  403 eksplisit untuk `outlet_id` asing (tidak disenyapkan);
  `POST /orders/{id}/split` wajib ability `pos-access`;
  `held-carts/{id}` hapus cek outlet; `byBarcode` (web+API) grup OR
  diperbaiki + produk nonaktif disembunyikan; `categories/update` dan
  `raw-materials/show` tolak lintas outlet.
- Web `/app/*`: helper `authorizeOutlet()` di semua store/update yang
  menerima `outlet_id` (Finance, Supply, Sales, Promo, Ops, Retail stocktake);
  `defaultOutletId()` menggantikan outlet hardcoded (PO cepat, held cart).
- Model tanpa scope kini terproteksi: `HasOutletScope` ditambahkan ke
  Budget, CompanyAsset, BankStatement, Delivery, Roster, SalesTarget,
  TaxInvoice, WriteOff.
- Laporan/export: `AdvancedReportService` menerima `int|array|null`
  (termasuk array kosong = fail-closed); controller export memakai
  `effectiveOutletIds()` (user terbatas tanpa pilihan = outletnya saja);
  filter jurnal laba-rugi/neraca mendukung array; `dailySummary`
  men-scope hutang jatuh tempo; produk pusat tetap terlihat lintas outlet.
- Dashboard/utilitas: `marketplaceOrders` + `installments` (Tillora),
  `salesPayments` + `cashManagement` + `registersList` (SalesData) di-scope;
  grup OR pencarian diperbaiki agar tak lolos dari filter.

### Keuangan
- Split-bill diperbaiki: induk dikurangi (item + total pro-rata diskon
  header/pajak), anak tertaut `parent_order_id` (migrasi baru), jurnal
  penyeimbang `order_split` menjaga ledger netral, tolak item order lain,
  dukung split penuh. Tes `SplitBillTest` (4) + `ApiOutletIsolationTest` (9).

### API (kompatibel mundur)
- `meta.per_page` ditambahkan ke products/customers; `per_page`
  customers di-cap 100 + validasi.
- Aditif: `GET /v1/raw-materials/{id}`, `GET /v1/users/me`.
- N+1: `returns` eager `returnItems.product`; `installments` eager
  `order.outlet,customer`.
- Dokumen: `docs/API.md` § Konvensi diperbarui + catatan v2.11.0 di
  `API_CONTRACT_MOBILE_PARITY.md`.

### UI/Tillora
- Hapus duplikasi Users: `/app/users-roles` → redirect `/app/team/users`,
  view + method + nav diperbarui; hapus `users-roles.blade.php`.
- Dead UI: tombol + modal "Schedule report" (stub) dihapus; link Support
  footer → `/contact`; "Lihat" blog-posts → `/blog/{slug}` publik;
  teks Filament yang salah diperbaiki (role-permissions, blog-posts).
- Brand: footer PDF + layout portal + CTA blog + teks install PWA +
  halaman privacy memakai `BrandService`; chart dashboard mengikuti
  `--app-primary`; copy "Laravel + Filament" diperbarui ke Tillora UI
  (PSEO, marketing, purchase-cta, seeder).

## [2.10.0] - 2026-12-04

### Fitur

- Alur lupa password mandiri (email token, halaman brand, throttle,
  password min 8) + tes; link "Lupa password?" kini fungsional.
- Rating supplier diisolasi per outlet di Tillora (paritas gate Filament).
- Hapus total kode mati Filament: `app/Providers/Filament`,
  `resources/views/vendor/filament-*`, `resources/css/filament`
  (input vite dibuang + rebuild); provider tidak diregistrasi.
- White-label global: nama/warna/logo brand di seluruh chrome Tillora,
  halaman publik, blog, PDF, error pages, login, manifest PWA.
- Audit UI sistematis (`TilloraPageAuditTest`): 3 form `@json` inline
  500 + kolom ambigu sales-overview diperbaiki.

## [2.9.0] - 2026-12-04

### Fitur

- Alur lupa password mandiri (token DB, email identitas brand, throttle,
  password min 8) + halaman login/daftar diperbaiki (tanpa dead link).
- Rating supplier diisolasi per outlet di Tillora (paritas gate Filament).
- Hapus total sumber `app/Filament/*` + views `filament/*`; provider
  dinonaktifkan permanen; tes otorisasi dimigrasi ke gate HTTP Tillora.
- White-label: nama brand di title/header/sidebar/footer/struk/PDF/
  error pages/blog/publik/login + theme-color + logo dinamis + fallback.

## [2.8.0] - 2026-12-04

### Fitur

- White-label global: nama/warna/logo brand di seluruh chrome Tillora,
  halaman publik, blog, PDF, error pages, login, manifest PWA.
- Audit UI sistematis (`TilloraPageAuditTest`): semua rute GET `/app`
  merender, tanpa sisa Filament, tanpa dead link.
- Perbaiki: 3 form `@json` inline error 500, kolom ambigu di sales-overview.

## [2.7.0] - 2026-12-04

### Fitur

- Menu Website disusun ikut alur bisnis (Langkah 1 Fondasi → 2 Homepage →
  3 Konten rutin, bernomor 1–8) di desktop & mobile.
- Empty state CMS memandu (guna modul + 3 langkah pertama + CTA).

## [2.6.0] - 2026-12-04

### Fitur

- Browser QA otomatis (`npm run qa:browser`, `tests/Browser/tillora-qa.js`):
  Chrome headless asli — login, dashboard website, CRUD halaman + RTE,
  pratinjau draf, upload media, brand/site, hapus-bersih, semua menu 200,
  logout; gagal bila ada 1 JS error / request gagal / HTTP ≥400.
- Upload foto produk di Tillora (buat + ubah, file lama dihapus);
  repro test dimigrasi dari Filament ke rute Tillora.
- Normalisasi domain lisensi (www ≡ apex, buang port); staging = domain berbeda.
- Manifest PWA diregenerasi dari brand setiap simpan; subjek email laporan pakai brand.
- Dokumen: `docs/TESTING.md`, `docs/DEPLOYMENT.md`, `docs/FINALIZATION_PROGRESS.md`;
  README menunjuk `/app` + `/login`.

## [2.5.0] - 2026-12-04

### Fitur (finalisasi CMS + white-label, single UI Tillora)

- Panel Filament dinonaktifkan (provider di-unregister; `route:list
  --path=admin` hanya menyisakan 3 redirect kompat).
- Upload foto produk di Tillora (buat + ubah, file lama dihapus);
  repro test dimigrasi ke rute Tillora.

### Fitur (finalisasi CMS + white-label, single UI Tillora)

- Panel Filament dinonaktifkan (provider di-unregister; `route:list
  --path=admin` hanya menyisakan 3 redirect kompat). GET `/admin/*`
  tetap dialihkan ke `/app/*`.
- Dashboard Website (`/app/website`): KPI halaman/artikel/banner/media,
  jalan pintas, checklist brand belum lengkap, status lisensi, pratinjau.
- Homepage builder: gambar hero (upload), CTA primer/sekunder (label+URL),
  dirender di landing; fallback bila kosong.
- Pratinjau draf halaman/artikel (gate view-website, header noindex);
  publik tetap 404 untuk draf; tombol pratinjau gantikan "Lihat".
- Media: multi-upload (≤10), filter tipe, kolom dimensi, ubah alt inline.
- Banner: thumbnail di daftar, datalist picker + pratinjau live di form,
  teks tombol CTA (`cta_text`, migrasi baru).
- RTE lokal tanpa dependensi (bold/italic/judul/daftar/kutipan/link/gambar/
  tabel/source) di form halaman, artikel, blog; sanitasi server tetap.
- Menu CMS dirender dinamis di publik (komponen `x-cms-menu` + fallback
  statis): nav + footer landing, nav + footer halaman/artikel/blog;
  artikel terkait (3, kategori sama).
- Lisensi: normalisasi domain (www ≡ apex, buang port); staging/dev =
  domain berbeda; test ekuivalensi www.
- Brand: manifest PWA diregenerasi dari brand setiap simpan
  (`app:refresh-pwa-manifest`); subjek email laporan pakai brand.

## [2.4.0] - 2026-12-04

### Fitur

- Impor mutasi bank (CSV) di Tillora: deteksi header, validasi baris,
  duplikat dilewati otomatis, ringkasan hasil impor.

## [2.3.0] - 2026-12-04

### Fitur

- Retur penjualan di Tillora: buat (validasi kumulatif anti-refund
  ganda), selesaikan (stok kembali + mutasi + jurnal), hapus pending —
  paritas penuh API.
- Retur supplier di Tillora + halaman daftar baru (`/app/supplier-returns`):
  buat, terima (stok berkurang + hutang terkoreksi), hapus draft.
- Peta redirect `/admin/*` +2 slug (returs, supplier-returns).

## [2.2.0] - 2026-12-04

### Fitur

- Write-off di Tillora (`/app/supply/writeoffs/baru`): paritas Filament —
  kurangi stok, mutasi adjustment, akun + jurnal beban otomatis terposting.
- Peta redirect `/admin/*` +1 slug (write-offs).

## [2.1.0] - 2026-12-04

### Fitur

- Alur PO di Tillora: ubah draft, pesan (draft→ordered), terima
  (ordered→received + jurnal otomatis via event model), batalkan,
  hapus draft — langsung dari daftar PO.
- Transfer stok di Tillora (`/app/supply/transfers/*`): draft → kirim →
  terima (mutasi keluar/masuk per outlet) / batalkan / hapus draft.
- Notifikasi: tandai satu/semuanya dibaca dari halaman.
- Daftar harga: tombol Ubah per baris menuju product-edit.

## [2.0.0] - 2026-12-04

### Fitur

- CRUD Finance penuh di Tillora (`/app/finance/*`): akun (guard
  anak/jurnal/terkunci), jurnal berimbang (draft→posting→void),
  biaya (auto-post jurnal), anggaran (unik per outlet+tahun+bulan),
  kurs (unik per mata uang+tanggal), aset (kode otomatis + depresiasi),
  deposit (saldo pelanggan terkoreksi), cicilan (header + jadwal).
- CRUD Supply di Tillora (`/app/supply/*`): PR (draft→diajukan),
  kontrak, rating (rata-rata otomatis), konsinyasi, bahan baku,
  assembly (header + bahan), bin (guard produk), serial/IMEI,
  konversi satuan.
- CRUD Promo/Loyalitas di Tillora (`/app/promo/*`): template diskon
  (termasuk BOGO & happy hour), harga grosir, kupon (guard terpakai),
  bundling (header + isi + estimasi hemat), varian (SKU otomatis),
  tier (guard pelanggan), reward.
- CRUD Operasional di Tillora (`/app/ops/*`): absensi, provider
  (kunci terenkripsi), outlet (nonaktif bila terpakai, bukan hapus),
  grup pelanggan (guard pelanggan); karyawan → Teams.
- Peta redirect `/admin/*` dilengkapi 25 slug baru; badge status aset
  & tipe kupon di daftar diperbaiki mengikuti enum DB.

## [1.9.0] - 2026-12-04

### Fitur

- Konsolidasi routing satu UI Tillora: semua halaman GET `/admin/*`
  dialihkan ke padanan `/app/*` (produk, penjualan, pelanggan, supplier,
  PO, master data, tim, CMS, lisensi); `/admin/login` → `/login`;
  login/logout default ke `/app`; tambah `POST /logout` Tillora.
- URL lama tetap hidup sebagai redirect kompatibel: struk
  `/admin/orders/{id}/receipt` → `/app/orders/{id}/receipt`,
  `/admin/image-progress` → `/app/image-progress`.
- Seluruh tombol "Tambah/Buat" di halaman `/app` kini menunjuk target
  Tillora (tidak ada lagi link `/admin/*/create` di UI); topbar,
  nav desktop/mobile, dan halaman marketing/pos/pseo memakai `/login`.

### Hapus

- Pengecualian `?panel=1` dihapus — tidak ada lagi jalan membuka panel
  Filament. Aksi non-GET (logout, unduh) tetap lolos agar tidak rusak.

## [1.8.0] - 2026-12-04

### Fitur

- Pelanggan & supplier kelola penuh di Tillora: ubah + hapus (dengan
  proteksi relasi), tambah supplier, tombol Ubah di halaman detail.
- Navigasi desktop & mobile disaring per role; link Filament dilabeli
  "Master Data (lengkap)" agar tidak dikira UI baru.

## [1.7.0] - 2026-12-04

### Fitur

- Edit produk di Tillora (`/app/product-edit`, tombol Ubah di detail produk):
  nama, SKU, barcode, kategori, brand, satuan, harga, min/max stok, status.
  Stok sengaja tidak bisa diubah langsung (lewat penyesuaian stok agar
  tercatat di mutasi). Gate `edit-inventori`.

## [1.6.0] - 2026-12-04

### Fitur

- Master data di Tillora (`/app/master/*`): kategori, brand, satuan,
  metode pembayaran — buat/ubah/hapus dengan validasi, slug otomatis,
  dan proteksi hapus bila masih dipakai produk/transaksi.
- Menu "Master data" di navigasi Katalog (desktop & mobile).

## [1.5.0] - 2026-12-04

### Fitur

- Satu UI Tillora dibedakan per role: gate halaman `/app/*` via
  `pagePermissions`, gate aksi simpan, navigasi desktop & mobile disaring
  per permission (termasuk Panel Admin & link laporan bersyarat).
- `HasRoles::hasAny/hasAllPermissions` menghormati superadmin/owner.

## [1.4.0] - 2026-12-04

### Fitur

- Kelola pengguna & hak akses role dari UI Tillora (`/app/team/users`,
  `/app/team/roles`): tambah/ubah/nonaktif/hapus pengguna, assign role +
  outlet, matriks permission per role dengan pengaman (tak bisa hapus/
  nonaktifkan diri sendiri & owner terakhir; hak `*` owner tak bisa dicabut).
- Hak manager diselaraskan: lihat/buat/edit konten (tanpa hapus/brand/lisensi).
- Link Panel Admin + Website di navigasi desktop & mobile.

## [1.3.0] - 2026-12-04

### Fitur

- Seluruh kelola Website & Brand tersedia di UI Tillora (`/app/website/*`):
  Identitas brand, Pengaturan website + Konten landing, Halaman, Artikel +
  Kategori, Banner, Menu navigasi + item, Pustaka media, Status lisensi.
  Otorisasi sama dengan panel Filament (permission website/brand/license).
- Menu topbar & mobile **Website** (+ tombol Panel Admin tetap ada).
- Samakan hak manager: lihat/buat/edit konten (tanpa hapus/brand/lisensi).

## [1.2.0] - 2026-12-04

### Fitur

- Landing page bisa diubah via CMS (tanpa page builder): badge/judul/
  sub-judul/tagline hero, saklar tampil section (statistik, testimoni,
  liputan media, FAQ, harga), dan 4 angka statistik. Judul mendukung
  `<br>`/`<span>` yang disanitasi (`HtmlSanitizer::cleanInline`).
- 5 test landing baru; total suite 227 test.

## [1.1.0] - 2026-12-04

Modul CMS White Label terintegrasi: 1 lisensi = 1 domain = 1 instalasi =
1 brand = banyak outlet. Bukan SaaS, bukan multi-tenant.

### Fitur

- Identitas brand global (nama, badan hukum, logo, favicon, 3 warna,
  kontak, WA, alamat, medsos) via **Website & Brand → Identitas Brand**,
  plus checklist kelengkapan buyer.
- CMS website opsional (bisa dimatikan tanpa mengganggu POS): halaman,
  kategori artikel, artikel, banner, menu navigasi, pustaka media —
  publik di `/halaman/{slug}` dan `/artikel/{slug}` + `sitemap-cms.xml`.
- Pustaka media: validasi tipe/ukuran, pratinjau, folder, hapus aman
  (ditolak bila dirujuk konten published/brand), downscale otomatis.
- API publik `GET /api/v1/brand` untuk branding aplikasi Flutter
  (cache lokal, offline-first, tanpa secret).
- Halaman admin Status Lisensi (payload, heartbeat, nonaktifkan +
  audit log); aktivasi tercatat di audit log.
- Nomor WhatsApp & email kontak terpusat (satu sumber untuk semua halaman).
- Permission baru `website` / `brand-manage` / `license-manage`
  (seeder non-destruktif `CmsPermissionSeeder`).
- 24 test baru (brand, CMS, API brand, aturan lisensi); total 221 test.

### Keamanan

- Gate lisensi paripurna: `RequirePair` kini global + prioritas di atas
  auth — instalasi belum pairing diarahkan ke `/__pair` walau belum login,
  termasuk seluruh rute panel admin (sebelumnya `/admin/*` lolos).
- API tanpa lisensi tetap JSON 403 `LICENSE_REQUIRED`; webhook dikecualikan.
- `LicenseClient::verify()` fail-closed: lock yang dihapus heartbeat /
  revokasi langsung berlaku pada request yang sama.
- Otorisasi CMS & brand via permission (kasir/gudang tidak punya akses).

### Dokumen

- `docs/CMS_WHITE_LABEL_AUDIT.md`, `CMS_WHITE_LABEL_ARCHITECTURE.md`,
  `CMS_WHITE_LABEL_USER_GUIDE.md`, `LICENSE_BUSINESS_RULES.md`,
  `FLUTTER_BRANDING.md`; `docs/API.md` + `DEPLOYMENT.md` (§13.5, §14) diperbarui.

## [1.0.0] - 2026-11-29

Rilis pertama yang dikemas untuk distribusi komersial (source code / whitelabel),
self-hosted per domain dengan License v3.

### Fitur

- POS kasir web: katalog, barcode, keranjang, tahan transaksi, pembayaran,
  kembalian, struk, dan mode offline (service worker + antrean sync).
- Multi-outlet dengan scope data per outlet.
- Inventori: stok, mutasi, stock opname, transfer antar outlet, alert stok minimum.
- Pembelian: purchase order, penerimaan, hutang supplier, auto-PO terjadwal.
- Akuntansi: jurnal, laba rugi, neraca, tutup hari, buku besar.
- CRM & loyalitas: pelanggan, grup, poin, tier, reward, deposit.
- Laporan penjualan, stok, keuangan, komisi, pembatalan, piutang.
- Panel admin Filament + dashboard retail `/app`.
- API v1 untuk aplikasi kasir Flutter (auth, produk, order, shift, laporan).
- PWA: manifest, service worker, prompt install, banner offline, toast update.
- 17 command artisan dan 14 job terjadwal (backup, reminder, expiry, SEO).

### Keamanan

- License v3: payload RSA-signed, lock AES-256-GCM per domain, heartbeat 24 jam,
  grace 7 hari.
- Gate lisensi untuk web **dan** API; webhook pembayaran tetap diizinkan agar
  status pembayaran tidak menggantung.
- CSRF aktif untuk checkout POS; endpoint AJAX POS wajib login + throttle.
- Demo account otomatis nonaktif di produksi (`pos:disable-demo-accounts`).

### Perbaikan

- Donut chart tidak lagi lonjong: canvas dikunci rasio 1:1 (dashboard & laporan).
- Grafik "Top 10 Produk" tidak lagi memakai wadah donut.
- Tes kedaluwarsa diperbaiki; suite menjadi 191 test / 636 assertion, semua lulus.
- PWA dapat dipasang dari dashboard `/app` (manifest + meta iOS + theme-color).
- Nginx: `no-cache` untuk `/sw.js` dan `/manifest.json`, immutable untuk `/build/`.
- CSS dashboard memakai `?v=<mtime>` sehingga perubahan tampilan langsung terlihat.

### Operasional

- `php artisan license:status` untuk cek domain, masa aktif, heartbeat, sisa grace.
- `DEPLOYMENT.md` bagian 13: prosedur update, rollback, dan khusus PWA.
- `VERSION` + `CHANGELOG.md` sebagai acuan rilis.
