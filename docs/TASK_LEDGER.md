# TASK LEDGER — Pharma POS v1.0

> Status values: PENDING · IN_PROGRESS · BLOCKED · COMPLETED · VERIFIED
> Evidence = command/test/file reference. Do not claim completion without evidence.

Baseline (2026-12-15): Laravel 13.8, PHP 8.3.30, runtime MySQL 8.4 (dev), test SQLite `:memory:`; suite awal **414 PASS / 1835 assertions**; HEAD `cb7c791`; **tidak ada commit/push** (kebijakan tugas).

## Phase 1 — Audit & architecture

| ID | Task | Status | Evidence |
|---|---|---|---|
| A1 | Repository audit | VERIFIED | `docs/MASTER_AUDIT.md`; baseline 414 test |
| A2 | Implementation plan | VERIFIED | `docs/IMPLEMENTATION_PLAN.md` |
| A3 | Architecture documentation | VERIFIED | `docs/PHARMACY_ARCHITECTURE.md`, pointer di `docs/ARCHITECTURE.md` |
| A4 | Database schema documentation | VERIFIED | `docs/DATABASE_SCHEMA.md` |
| A5 | Task ledger | VERIFIED | file ini |

## Phase 2 — Core pharmacy domain

| ID | Task | Status | Evidence |
|---|---|---|---|
| D1 | Pharmacy core migration + extensions | VERIFIED | `2026_12_15_000001_*`, `2026_12_15_000002_*`; fresh SQLite/MySQL/PostgreSQL PASS |
| D2 | Eloquent models + relations | VERIFIED | 13 model baru + update Product/Order/OrderItem/StockMovement/Retur/ReturnItem/PurchaseOrder/SystemSetting/SupplierReturn* |
| D3 | Pharmacy permissions + RBAC | VERIFIED | permission group `farmasi`; role `apoteker`; 403 kasir untuk verifikasi diuji |
| D4 | Decimal arithmetic (bcmath) | VERIFIED | `Decimal.php`; dipakai stok/HPP/racikan |
| D5 | Unit conversion (rantai/reverse/global/produk) | VERIFIED | `PharmacyUnitConverter.php`; test Box→Strip→Tablet & Botol→mL |
| D6 | Batch/FEFO inventory service | VERIFIED | `BatchInventoryService.php`; FEFO, expired, quarantine, adjust, writeoff, idempotensi |
| D7 | Expiry thresholds + alerts + notifikasi database | VERIFIED | `pharmacy:expiry-alerts` (`--notify`), scheduler; `PharmacyExpiryAlert`; test PASS |
| D8 | Purchase receiving partial + batch + idempotensi | VERIFIED | `PurchaseReceivingService.php`; web/API; test PASS |
| D9 | Prescription create/verify/reject/partial dispensing + validity | VERIFIED | `PrescriptionService.php`; test PASS |
| D10 | Checkout FEFO/gate resep/COGS/konversi (split bill dihapus saat cleanup retail 2026-12-16) | VERIFIED | `CheckoutService.php`; test farmasi PASS; split bill dihapus |
| D11 | Sales return batch + disposition quarantine | VERIFIED | `Retur::applyReturn()`; web/API; test PASS |
| D12 | Order cancel restore batch | VERIFIED | `Order::reverseOrderCancel()`; test PASS |
| D13 | Compounding create/verify/dispense sekali + label | VERIFIED | `CompoundingService.php`; test PASS |
| D14 | Financial intelligence (COGS batch, P&L, valuation, BEP, BI) | VERIFIED | `PharmacyFinanceService.php`; test PASS |
| D15 | Journal COGS batch | VERIFIED | `JournalService.php` + `OrderItem::effectiveCogs()`; regresi PASS |
| D16 | Supplier return batch-aware | VERIFIED | `SupplierReturn` + API `/pharmacy/supplier-returns` + web batch selector; test PASS |
| D17 | Prescription document upload/download privat | VERIFIED | `PrescriptionService::storeDocument/documentPayload`; web+API; `PharmacyExtensionsTest` |
| D18 | Regulatory controlled report | VERIFIED | `PharmacyRegulatoryService`; API `/reports/controlled`; test PASS |
| D19 | Export PDF/Excel farmasi | VERIFIED | `PharmacyExportController` + `pdf.pharmacy-report`; 5 jenis × 2 format diuji 200 |
| D20 | PostgreSQL portability fix | VERIFIED | `FOR UPDATE` agregat checkout, migrasi nullable shift, provider `is_active`, dashboard hourly/day-of-week; migrasi fresh PG + 29 test farmasi PG PASS |
| D21 | Transfer stok batch antar outlet/warehouse | VERIFIED | migration `2026_12_15_000003_*`; `PharmacyBatchTransferService`; API + web transfer batch selector; test PASS |
| D22 | Profitabilitas per obat & kategori | VERIFIED | `PharmacyFinanceService::profitability`; API `/reports/profitability`; UI laporan + export finance; test PASS |
| D23 | Label racikan siap cetak | VERIFIED | route `/app/pharmacy/compounding/{preparation}/label` + view print; test PASS |
| D24 | OpenAPI farmasi untuk mobile | VERIFIED | `docs/openapi-pharmacy.yaml` |

## Phase 3 — API v1

| ID | Task | Status | Evidence |
|---|---|---|---|
| API1 | Medicines catalog | VERIFIED | `PharmacyMedicineController` |
| API2 | Batches/expiry/adjust/status | VERIFIED | `PharmacyBatchController` |
| API3 | Prescriptions + dokumen | VERIFIED | `PrescriptionController` |
| API4 | Compounding | VERIFIED | `CompoundingController` |
| API5 | Purchase receipts | VERIFIED | `PurchaseReceiptController` |
| API6 | Reports (dashboard/finance/inventory/expiry/best-sellers/break-even/branches/controlled) | VERIFIED | `PharmacyReportController`; 8 endpoint |
| API7 | Batch-aware sales returns | VERIFIED | `ReturController` extended; test PASS |
| API8 | Supplier returns batch-aware | VERIFIED | `SupplierReturnController`; test PASS |
| API9 | Outlet isolation/authorization every endpoint | VERIFIED | explicit checks + global scope; 403/404 tests |

## Phase 4 — Web UI

| ID | Task | Status | Evidence |
|---|---|---|---|
| UI1 | Dashboard + grid 17 modul | VERIFIED | `/app/pharmacy`; grid Overview/POS/Obat/Inventory/Batch/Expiration/Purchases/Suppliers/Prescriptions/Compounding/Pelanggan/Returns/Finance/Reports/Branches/Users/Settings (setelah cleanup retail) |
| UI2 | Katalog obat + edit | VERIFIED | `/app/pharmacy/medicines`; workflow test |
| UI3 | Batch & lot | VERIFIED | `/app/pharmacy/batches`; test |
| UI4 | Expiration | VERIFIED | `/app/pharmacy/expiration`; test |
| UI5 | Prescriptions + upload/download dokumen | VERIFIED | `/app/pharmacy/prescriptions`; test |
| UI6 | Compounding | VERIFIED | `/app/pharmacy/compounding`; test |
| UI7 | Finance | VERIFIED | `/app/pharmacy/finance`; render/export test |
| UI8 | POS Farmasi (resep + FEFO + bayar) | VERIFIED | `/app/pharmacy/pos`; web checkout test |
| UI9 | Inventory | VERIFIED | `/app/pharmacy/inventory`; render test |
| UI10 | Purchases/GRN batch | VERIFIED | `/app/pharmacy/purchases`; web receive test |
| UI11 | Returns batch + disposition | VERIFIED | `/app/pharmacy/returns`, `/returns/baru`; web flow test |
| UI12 | Reports & exports | VERIFIED | `/app/pharmacy/reports`; PDF+XLSX test |
| UI13 | Branches | VERIFIED | `/app/pharmacy/branches`; render/export |
| UI14 | Settings farmasi | VERIFIED | `/app/pharmacy/settings`; validation/persist test |
| UI15 | Navigation desktop/mobile | VERIFIED | nav + mobile nav updated |
| UI16 | Visual/a11y browser automation | VERIFIED | `tests/Browser/pharmacy-qa.js` (Chrome headless): desktop+mobile 15 halaman = **30/30 PASS**, cek HTTP/console/error/a11y dasar/overflow + screenshot; lihat `TEST_REPORT.md` |

## Phase 5 — Tests

| ID | Task | Status | Evidence |
|---|---|---|---|
| T1 | Unit conversion + decimal | VERIFIED | `PharmacyInventoryTest` |
| T2 | FEFO/expired/quarantine/recall | VERIFIED | test FEFO |
| T3 | Concurrent last batch | **VERIFIED (MySQL nyata)** | DB temp MySQL 8.4; 2 proses checkout paralel: 1 sukses, 1 ditolak 422, 1 order, batch/produk 0, tidak negatif |
| T4 | Batch expires during transaction | VERIFIED | time-travel test |
| T5 | Prescription gate + partial | VERIFIED | prescription test |
| T6 | Compounding duplicate idempotent | VERIFIED | compounding test |
| T7 | Purchase receiving once/partial | VERIFIED | inventory/API/web tests |
| T8 | Batch-aware sales return | VERIFIED | return + API test |
| T9 | COGS after price change + reconciliation | VERIFIED | COGS + finance tests |
| T10 | Cross-outlet/branch isolation | VERIFIED | API tests 403/404 |
| T11 | Cashier cannot verify Rx/compounding | VERIFIED | service/API/web tests |
| T12 | Expiry threshold + notification | VERIFIED | command + notification test |
| T13 | Web UI smoke/workflow | VERIFIED | `PharmacyWebTest` + extensions |
| T14 | Checkout API batch idempotency | VERIFIED | test |
| T15 | Split bill batch-aware | DIHAPUS (cleanup retail 2026-12-16) | fitur & test dihapus dari `CheckoutService` |
| T16 | Prescription document private upload/download | VERIFIED | extension test |
| T17 | Controlled report & exports | VERIFIED | extension test |
| T18 | POS web checkout with Rx | VERIFIED | extension test |
| T19 | Web purchase/return/settings flow | VERIFIED | extension test |
| T20 | Supplier return batch API + web | VERIFIED | extension test |
| T21 | Full regression SQLite | VERIFIED (pasca-cleanup) | **169/169 PASS, 971 assertions** setelah modul retail dihapus; angka 445/2264 adalah baseline historis pra-cleanup |
| T22 | Full suite MySQL 8.4 (runtime utama) | VERIFIED (pasca-cleanup) | **169/169 PASS, 971 assertions** pada DB sementara MySQL 8.4 via config PHPUnit sementara (DB dihapus setelah tes); angka 445/2264 historis pra-cleanup |
| T23 | Full suite PostgreSQL 18 | HISTORIS (pra-cleanup) | **445/445 PASS, 2264 assertions** sebelum cleanup retail; belum dijalankan ulang pasca-cleanup |
| T24 | Browser visual/a11y | VERIFIED | Chrome headless `tests/Browser/pharmacy-qa.js`: 30/30 desktop+mobile; screenshot + a11y dasar PASS (WCAG/axe penuh PENDING) |
| T25 | Benchmark data sintetis | VERIFIED (SQLite + MySQL) | `scripts/pharmacy-benchmark.php`: 500 produk/1000 batch/2000 order/6000 item; hasil SQLite & MySQL di `TEST_REPORT.md`; skala jutaan baris masih PENDING |
| T26 | Refill workflow (refill_count/refill_used) | VERIFIED | `PrescriptionItem::totalAuthorizedQuantity`, `refill_used`, test `test_prescription_refill_count...` PASS |

## Phase 6 — Security, performance, docs, release

| ID | Task | Status | Evidence |
|---|---|---|---|
| S1 | Security audit kode + upload/IDOR/authz | VERIFIED (lokal) | `docs/SECURITY_AUDIT.md`; upload privat diuji |
| S2 | Performance review/index | COMPLETED | index FEFO/expiry/ledger/ref; query agregat laporan; **belum benchmark** |
| DOC1–DOC6 | Audit/architecture/schema/workflow/API/security/test/deploy/manual/changelog | VERIFIED | lihat daftar docs |
| R1 | Final acceptance review | VERIFIED (dengan blocker eksternal) | skor & blocker di bawah |

## Phase 7 — Cleanup Retail (2026-12-16)

| ID | Task | Status | Evidence |
|---|---|---|---|
| C1 | Hapus modul retail tidak terpakai (CMS/blog/website, promo/loyalty, marketplace/delivery, bahan baku/perakitan/konsinyasi/bin/serial, POS retail, shift/absensi, dsb.) | VERIFIED | 62 file modul dihapus; route/controller/view/model disisakan hanya yang dipakai apotek |
| C2 | Rewrite route web/API/console fokus apotek | VERIFIED | `routes/web.php`, `routes/api.php`, `routes/console.php`; `php artisan route:list --except-vendor` = 240 route; lint PHP 255 file OK |
| C3 | Decouple checkout/order/retur dari fitur retail | VERIFIED | `CheckoutService`, `Order`, `Retur`; FEFO, gate resep, COGS batch, retur/restore batch tetap; split bill dihapus + test dihapus |
| C4 | Bersihkan data master retail di DB runtime `apotik` | VERIFIED | 5 users, 3 outlets, 9 unit, 6 payment method, 6 role, 59 permission, 24 akun, 25 setting dipertahankan; produk/transaksi/customer/supplier/group/tier/reward/promo dikosongkan; DB lama `pos_retail` tidak diubah; tabel lama belum di-drop |
| C5 | Menu/navigasi/dashboard/layout fokus apotek | VERIFIED | `nav.blade.php`, `mobile-nav.blade.php`, `layout.blade.php`, `footer.blade.php`, dashboard farmasi; link retail mati diperbaiki |
| C6 | Test pasca-cleanup | VERIFIED | `php artisan test --compact` (SQLite) dan suite yang sama pada MySQL 8.4 DB sementara via config PHPUnit sementara: **169/169 PASS, 971 assertions**; 38 test retail usang dihapus; PostgreSQL full suite belum dijalankan ulang setelah cleanup |
| C7 | Bersihkan dead code controller/utility yang menunjuk model/route terhapus | VERIFIED | `SupplyController`, `OpsController`, `RetailStoreController`, `UtilityData`, `CatalogExtraController`, `InventoryReadController`, `User`; lint OK |
| C8 | Dokumentasi jujur pasca-cleanup | VERIFIED | `TEST_REPORT.md`, `MASTER_AUDIT.md`, `CHANGELOG.md`, `docs/CHANGELOG.md`, `DEPLOYMENT.md`, `docs/DEPLOYMENT.md`, `README.md`, `USER_MANUAL.md` |
| C9 | Bersihkan `DemoDataSeeder` dari data retail | VERIFIED | Seeder kini hanya membuat 5 user demo, 3 outlet apotek, 5 kategori, 9 satuan, 2 provider, 6 metode bayar, pengaturan farmasi, COA; tanpa produk/order/loyalty/CMS retail; `migrate:fresh --seed --force` SQLite & MySQL 8.4 PASS |

## Phase 8 — Landing Page Publik & CMS Apotek (2026-12-16)

| ID | Task | Status | Evidence |
|---|---|---|---|
| L1 | Landing page publik apotek di `/` | VERIFIED | `PublicCmsController@index`, `resources/views/landing/*`; hero, alur kerja, fitur, testimoni, artikel, FAQ, CTA, footer; responsif + reduced motion |
| L2 | Halaman publik artikel & halaman statis | VERIFIED | `/artikel`, `/artikel/{slug}`, `/halaman/{slug}`; draft 404, publish + tanggal terbit, SEO, sanitasi HTML, soft delete |
| L3 | CMS `/app/cms` | VERIFIED | `CmsAdminController` + `resources/views/app/cms/*`: dashboard, landing settings, fitur, testimoni, FAQ, kategori, artikel, halaman |
| L4 | Database CMS | VERIFIED | migrasi `2026_12_16_000001_create_pharmacy_cms_tables` (`cms_settings`, `cms_features`, `cms_testimonials`, `cms_faqs`) + default konten & artikel/halaman contoh; sudah dimigrasi ke MySQL lokal `apotik` |
| L5 | Otorisasi & navigasi CMS | VERIFIED | permission `view-website`/`create-website`/`edit-website`/`delete-website`; menu Website/CMS di nav desktop & mobile |
| L6 | Build & test CMS | VERIFIED | `npm run build` PASS; `CmsLandingTest` 6 test; full suite SQLite & MySQL 8.4 DB sementara **175/175 PASS, 1073 assertions**; lint 303 file; 274 route; view cache OK |

## Phase 9 — Platform CMS & POS Apotek Lengkap (2026-12-16)

| ID | Task | Status | Evidence |
|---|---|---|---|
| P1 | CMS produksi: media library, menu builder, banner terjadwal, campaign + leads, revisi/preview/restore, upload cover/OG, sitemap/feed/JSON-LD | VERIFIED | `CmsAdminController`, `PublicCmsController`, `CmsContentService`, migrasi `2026_12_16_000002_*`, view `app.cms.*` & `landing.*`; test `PlatformCompleteTest` |
| P2 | POS Apotek full-screen `/pos` | VERIFIED | `PosWebController`, view `pos/index.blade.php`: barcode/search AJAX, diskon item, resep terverifikasi, split payment, hold cart, shift + selisih kas, void/restore stok, customer display, antrean offline localStorage + replay, SW cache `pos-apotek-v8` |
| P3 | Inventori & keuangan lengkap | VERIFIED | `PharmacyOpsController`, view stock-opname batch/expenses/accounts/journals/payables; approve opname via `BatchInventoryService::adjustBatch`; pembayaran hutang supplier |
| P4 | CRM pasien, campaign & SEO lokal outlet | VERIFIED | field pasien `patient_code/gender/allergies/notes` + riwayat resep; halaman `/apotek/{slug}` + JSON-LD; campaign `/campaign/{slug}` + lead form |
| P5 | API mobile/headless & offline | VERIFIED | `Api\V1\CmsController` (`/api/v1/cms/*`), `Api\V1\PosController` (`/api/v1/pos/*`), offline queue POS + service worker v8 |
| P6 | Verifikasi platform | VERIFIED | full suite SQLite & MySQL 8.4 DB sementara **179/179 PASS, 1205 assertions**; `npm run build`; lint PHP; 342 route; view cache; sw.js check; migrasi `2026_12_16_000002` di MySQL lokal `apotik` |
## Phase 10 — Production CMS Workflow, Analytics & Deposit Pasien (2026-12-16)

| ID | Task | Status | Evidence |
|---|---|---|---|
| Q1 | Workflow review artikel & halaman | VERIFIED | `draft/review/published/archived`, route submit/approve/reject, metadata `submitted_at/reviewed_by/reviewed_at/review_note`, revisi tercatat; test `PlatformAdvancedTest` |
| Q2 | Optimasi media WebP + thumbnail | VERIFIED | `CmsAdminController::optimizeMedia` (GD), kolom `webp_path/thumb_path`, pembersihan file varian; test upload gambar |
| Q3 | Analytics kunjungan publik + dashboard CMS | VERIFIED | `cms_page_views`, tracking di `PublicCmsController`, dashboard `/app/cms/analytics` tren 14 hari + top konten; test |
| Q4 | Deposit pasien | VERIFIED | `patient_deposits`, `PatientDepositController`, halaman `/app/pharmacy/patient-deposits`, validasi saldo; test topup/use/insufficient |
| Q5 | MySQL utama + verifikasi | VERIFIED | migrasi `2026_12_16_000003` DONE di MySQL lokal `apotik`; full suite SQLite & MySQL 8.4 DB sementara **183/183 PASS, 1279 assertions**; lint 341 file; 351 route; view cache & sw.js OK |
## Phase 11 — Approval Role, Backup/Restore CMS & A/B Testing (2026-12-16)

| ID | Task | Status | Evidence |
|---|---|---|---|
| R1 | Approval permission khusus | VERIFIED | permission `approve-website` + migration attach role manager; approve/reject artikel/halaman wajib permission (editor 403); test `PlatformEnterpriseTest` |
| R2 | Export/Import backup CMS | VERIFIED | route `/app/cms/export` (JSON) & `/app/cms/import` (validasi format + updateOrCreate transaksi); tombol di dashboard CMS; test backup/hapus/restore + file invalid |
| R3 | A/B testing landing | VERIFIED | `cms_experiments`, CRUD `/app/cms/experiments`, assignment cookie `ab_<key>`, override hero_title, impressions/clicks/CTR, route `/ab/click/{experiment}/{variant}` anti open-redirect; test |
| R4 | MySQL sebagai default test & runtime | VERIFIED | `phpunit.xml` → `DB_CONNECTION=mysql`, `DB_DATABASE=apotik_test`; migrasi `2026_12_16_000004` DONE di `apotik`; `php artisan test` **186/186 PASS, 1321 assertions** di MySQL; `apotik` tetap 5 user |
## Blocker yang masih terbuka (jujur)

1. **BLOCKED (external)** — Payment gateway QRIS/transfer nyata: tidak ada kredensial/callback provider; tidak ada simulasi sukses palsu.
2. **BLOCKED (arsitektur)** — SaaS database-per-tenant + central control plane belum ada; codebase single-installation multi-outlet. Isolasi outlet terverifikasi.
3. **BLOCKED (assets)** — Client Flutter Android/iOS tidak ada di workspace; API siap.
4. **PENDING** - Fitur pelaporan regulator resmi (SATUSEHAT/BPOM), stok fraksional murni (`current_stock` masih integer; batch decimal), benchmark skala jutaan baris di server produksi, pentest eksternal, dan uji aksesibilitas WCAG penuh/axe (browser QA dasar desktop+mobile 30/30 PASS). Refill, profitabilitas kategori/obat, label racikan, OpenAPI, dan benchmark sintetis SQLite+MySQL sudah selesai.
5. **Tidak diklaim 100/100** — modul farmasi + landing/CMS fungsional & suite SQLite + MySQL 8.4 terbaru hijau (**186/186 PASS, 1321 assertions** di MySQL `apotik_test`); full suite PostgreSQL belum dijalankan ulang setelah cleanup/CMS (angka 445/2264 adalah historis pra-cleanup). Kriteria komersial penuh masih bergantung pada blocker eksternal di atas (gateway nyata, Flutter, SaaS DB-per-tenant, pentest, pelaporan regulator). Jangan klaim rilis produksi penuh tanpa menutup blocker.
