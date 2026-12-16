# TEST REPORT — Pharma POS v1.0

Tanggal eksekusi: 2026-12-15
Environment: Windows, PHP 8.3.30, Laravel 13.8, PHPUnit 12.5, SQLite `:memory:` (suite), license bypass testing aktif.

> **Status terbaru (2026-12-16):** seluruh test suite kini berjalan di **MySQL** (database test terpisah `apotik_test`) melalui `php artisan test --compact`: **186/186 PASS, 1321 assertions**. Runtime utama tetap MySQL `apotik`. SQLite/PostgreSQL dan angka 445 lama hanya catatan historis pra-cleanup.

## Ringkasan

| Suite | Tests | Passed | Failed | Assertions | Status |
|---|---|---|---|---|---|
| **Enterprise CMS + Approval + A/B - MySQL `apotik_test` (2026-12-16)** | **186** | **186** | **0** | **1321** | **PASS** |
| **Production CMS workflow & analytics - SQLite (2026-12-16)** | **183** | **183** | **0** | **1279** | **PASS** |
| Production CMS workflow & analytics - MySQL 8.4 (DB sementara) | **183** | **183** | **0** | **1279** | **PASS** |
| **Platform CMS & POS lengkap - SQLite (2026-12-16)** | **179** | **179** | **0** | **1205** | **PASS** |
| Platform CMS & POS lengkap - MySQL 8.4 (DB sementara) | **179** | **179** | **0** | **1205** | **PASS** |
| **Landing + CMS apotek - SQLite (2026-12-16)** | **175** | **175** | **0** | **1073** | **PASS** |
| Landing + CMS apotek - MySQL 8.4 (DB sementara) | **175** | **175** | **0** | **1073** | **PASS** |
| **Pasca-cleanup retail — SQLite (2026-12-16)** | **169** | **169** | **0** | **971** | **PASS** |
| Pasca-cleanup retail - MySQL 8.4 (DB sementara) | **169** | **169** | **0** | **971** | **PASS** |
| Pasca-cleanup retail - PostgreSQL 18 | - | - | - | - | BELUM DIJALANKAN ULANG |

| Suite | Tests | Passed | Failed | Assertions | Status |
|---|---|---|---|---|---|
| Baseline sebelum perubahan | 414 | 414 | 0 | 1835 | PASS |
| Pharmacy baru + regresi penuh SQLite (akhir) | **445** | **445** | **0** | **2264** | **PASS** |
| Full suite di MySQL 8.4 (DB sementara) | **445** | **445** | **0** | **2264** | **PASS** |
| Full suite di PostgreSQL 18 | **445** | **445** | **0** | **2264** | **PASS** |
| Suite farmasi baru | 31 | 31 | 0 | — | PASS |
| Migrasi fresh SQLite / MySQL 8.4 / PostgreSQL 18 | — | — | — | — | PASS |
| Konkurensi MySQL nyata (2 proses checkout batch terakhir) | 1 skenario | 1 sukses + 1 ditolak | 0 | — | PASS |

Perintah SQLite: `php artisan test --compact` → `{"result":"passed","tests":445,"passed":445,"assertions":2264}`.
Perintah MySQL 8.4 (DB sementara): `DB_CONNECTION=mysql DB_DATABASE=pharma_mysql_test php artisan test --compact` → **445/445 PASS, 2264 assertions**.
Perintah PostgreSQL 18 (DB sementara): `DB_CONNECTION=pgsql DB_DATABASE=pharma_pg_test php artisan test --compact` → **445/445 PASS, 2264 assertions**.

Test farmasi baru (31 test):
- `tests/Feature/PharmacyInventoryTest.php` — 10 test
- `tests/Feature/PharmacyPrescriptionCompoundingTest.php` — 3 test
- `tests/Feature/PharmacyApiTest.php` — 5 test
- `tests/Feature/PharmacyWebTest.php` — 2 test
- `tests/Feature/PharmacyExtensionsTest.php` — 11 test
- Helper: `tests/Concerns/PharmacyTestHelpers.php`

## Browser QA nyata (Chromium headless)

Script: `tests/Browser/pharmacy-qa.js` (puppeteer-core, Chrome headless).
Menjalankan server terhadap SQLite sementara ter-migrasi + seed owner/obat/batch/resep/racikan, lalu audit 15 halaman farmasi pada viewport desktop (1366×900) dan mobile (390×844):

```
summary: pages 15, viewports desktop+mobile, total 30, passed 30, failed 0
QA_EXIT=0
```
Pemeriksaan: HTTP 200, tidak redirect ke login, tidak ada console/page error/request gagal, judul & `html lang`, meta viewport, tombol/link punya nama aksesibel, `img` punya `alt`, kontrol form punya `name`/`aria-label`/`id`, tidak ada overflow horizontal >2px, screenshot tersimpan. Tidak ada kegagalan.

## Benchmark data sintetis

Script: `scripts/pharmacy-benchmark.php` (dataset 500 produk, 1000 batch, 2000 order, 6000 item; dijalankan di SQLite lokal & MySQL 8.4 sementara):

| Operasi | SQLite | MySQL 8.4 | Query |
|---|---:|---:|---:|
| Finance summary 30 hari | 48.42 ms | 81.71 ms | 13 |
| Near expiry (1000 batch) | 504.05 ms | 496.11 ms | 2 |
| Best sellers | 20.51 ms | 22.37 ms | 1 |
| Slow moving 30d | 18.38 ms | 44.97 ms | 2 |
| Dead stock 90d | 16.71 ms | 44.07 ms | 2 |
| Checkout FEFO single | 191.81 ms | 237.72 ms | 54 |
| Alokasi FEFO langsung | 8.37 ms | 9.42 ms | 3 |

Catatan: benchmark MySQL dijalankan pada DB sementara bersih (bukan `apotik`); near-expiry memuat 1000 batch sesuai dataset (bukan N+1; 2 query). Benchmark skala jutaan baris di server produksi tetap belum dilakukan.

## Bukti konkurensi MySQL nyata

DB sementara `pharma_concurrency_test` (MySQL 8.4), migrasi penuh, lalu dua proses PHP checkout paralel dengan target mulai sama, batch qty 1:
```
{"status":"success","order_id":1,...}
{"status":"rejected","errors":{"items.0.quantity":["Stok ... kurang (sisa 0)."]},...}
orders: 1
batch_available: 0
product_stock: 0
ledger_sale_rows: 1
```
Tidak ada oversell/stok negatif. Script berada di temp eksternal (tidak masuk repo); DB temp sudah dihapus. Implementasi memakai transaksi + `lockForUpdate`.

## PostgreSQL

- Fresh migrate PostgreSQL 18: semua migrasi termasuk farmasi **DONE** (setelah memperbaiki `FOR UPDATE` + agregat pada checkout, migrasi nullable shift, provider `is_active`).
- **Full suite di PostgreSQL 18: 445/445 PASS, 2264 assertions** (0 gagal, 0 error; termasuk seluruh test farmasi & retail).
- **Full suite di MySQL 8.4: 445/445 PASS, 2264 assertions** (runtime utama proyek).
- Perbaikan portabilitas yang dilakukan: `FOR UPDATE` tanpa agregat di checkout, migrasi nullable shift PG, provider `is_active`, dashboard `HOUR/EXTRACT`, heatmap `DAYOFWEEK/EXTRACT`, `HAVING` alias di PeopleData, fixture test PR `requested_by`.
- Semua DB sementara (MySQL/PostgreSQL/SQLite benchmark) sudah dihapus setelah pengujian.

## Cakupan skenario kritis

| # | Skenario | Test / Bukti | Status |
|---|---|---|---|
| 1 | Dua kasir menjual sisa batch terakhir | `test_final_batch_oversell_is_prevented...` + uji 2 proses paralel MySQL nyata | PASS (1 sukses, 1 ditolak, stok 0) |
| 2 | Obat expired masuk keranjang | `test_expired_batch_and_batch_expiring_before_checkout_are_rejected`, `test_fefo_allocates...` | PASS |
| 3 | FEFO memilih batch benar, exclude expired/quarantine/recall | `test_fefo_allocates_earliest_expiry_and_excludes_expired_quarantined_recalled` | PASS |
| 4 | Konversi satuan akurat (Box→Strip→Tablet, Botol→mL) | `test_unit_conversion_chain_and_checkout_conversion_are_accurate`, `test_compounding_consumes_ingredients_once...` | PASS |
| 5 | Retur memulihkan batch benar; damaged → karantina | `test_sales_return_restores_exact_batch_and_damaged_return_is_quarantined` | PASS |
| 6 | Partial prescription fulfillment | `test_prescription_requires_pharmacist_verification_and_supports_partial_fulfillment` | PASS |
| 7 | Duplicate payment callback / idempotensi checkout | `test_checkout_api_idempotency_does_not_deduct_batch_twice` + existing `Save/Webhook` tests | PASS untuk checkout idempotency; gateway nyata **BLOCKED** |
| 8 | Duplicate compounding request | `test_compounding_consumes_ingredients_once_and_calculates_cost` (create & dispense retry) | PASS |
| 9 | Cross-tenant/outlet access | `test_medicine_and_batch_api_validation_idempotency_and_adjustment`, `test_prescription_compounding_api_and_authorization`, `test_purchase_receipt_api_checkout_return_and_reports` | PASS |
| 10 | Branch-restricted user akses outlet lain | test API yang sama (outlet B → 403/404) | PASS |
| 11 | Batch expires during transaction | `test_expired_batch_and_batch_expiring_before_checkout_are_rejected` (Carbon time travel) | PASS |
| 12 | Purchase receiving update inventory exactly once | `test_purchase_receiving_partial_is_atomic_and_idempotent`, API receipt test | PASS |
| 13 | COGS akurat setelah harga beli berubah | `test_cogs_uses_batch_cost_after_purchase_price_change` | PASS |
| 14 | Rekonsiliasi keuangan setelah refund/retur | `test_sales_return_restores_exact_batch_and_damaged_return_is_quarantined`, `test_purchase_receipt_api_checkout_return_and_reports` (net revenue/cogs/profit) | PASS |
| 15 | Split bill batch-aware | — | DIHAPUS saat cleanup retail 2026-12-16 |
| 16 | Expiry alert threshold konfigurasi | `test_expiry_alerts_command_respects_configured_thresholds_and_marks_expired` | PASS |
| 17 | Web UI farmasi render + workflow | `PharmacyWebTest` 2 test | PASS |
| 18 | Regresi retail (414 test lama) | — | DIHAPUS saat cleanup retail; suite aktif 169 test (SQLite) |
| 19 | Upload dokumen resep privat + otorisasi | `test_prescription_document_upload...` | PASS |
| 20 | Laporan obat terkontrol + export PDF/Excel | `test_controlled_report...` | PASS (10 file export) |
| 21 | POS Farmasi web + resep | `test_pharmacy_pos_web_checkout...` | PASS |
| 22 | Pembelian web, retur batch web, settings | `test_web_purchase_receiving...` | PASS |
| 23 | Supplier return batch-aware API/web | `test_supplier_return...` | PASS |
| 24 | Masa berlaku resep | `test_prescription_validity_days...` | PASS |
| 25 | Konkurensi MySQL nyata | 2 proses paralel | PASS |
| 26 | Full suite MySQL & PostgreSQL 18 | MySQL pasca-cleanup 169 test / 971 assertions; angka 445/2264 historis pra-cleanup | MySQL 8.4 sudah dijalankan ulang (PASS); PostgreSQL belum dijalankan ulang pasca-cleanup |
| 27 | Transfer batch antar outlet | `test_batch_stock_transfer...` | PASS |
| 28 | Refill resep (`refill_count`/`refill_used`) | `test_prescription_refill_count...` | PASS |
| 29 | Browser QA Chrome headless desktop+mobile | `tests/Browser/pharmacy-qa.js` | PASS 30/30 |
| 30 | Benchmark data sintetis | `scripts/pharmacy-benchmark.php` | SELESAI (SQLite + MySQL) |
| 31 | Profitabilitas kategori/obat + label racikan cetak | `test_profitability_by_category...` | PASS |
| 32 | OpenAPI farmasi | `docs/openapi-pharmacy.yaml` | TERSEDIA |

## Verifikasi pasca-cleanup retail (2026-12-16)
- `php artisan test --compact`: `{"result":"passed","tests":169,"passed":169,"assertions":971}` (SQLite `:memory:`).
- Cakupan yang dipertahankan: farmasi/FEFO/resep/racikan/retur batch/pembelian/transfer/writeoff/export, API pharmacy + keamanan API/shared, master data shared, webhook/portal produk dihapus, license pairing & password reset.
- Test retail yang dihapus: 38 file (termasuk modul retail, split bill, held cart, shift/attendance, marketplace, webhook marketplace, CMS/blog, loyalty/promo, dsb.).
- MySQL 8.4 pasca-cleanup: suite penuh dijalankan dengan config PHPUnit sementara ke DB `apotik_cleanup_test` (lalu DB dihapus) -> **169/169 PASS, 971 assertions**.
- `migrate:fresh --seed --force` pada DB kosong (SQLite & MySQL 8.4 sementara): **PASS** setelah `DemoDataSeeder` dibersihkan dari data retail (hanya akun/outlet/satuan/metode/settings apotek).
- Catatan kejujuran: PostgreSQL 18 **belum dijalankan ulang** setelah cleanup; hasil 445/445 di atas hanya berlaku untuk snapshot sebelum cleanup.


## Verifikasi Landing Page & CMS (2026-12-16)
- `php artisan test --compact`: `{"result":"passed","tests":175,"passed":175,"assertions":1073}` (SQLite).
- Suite yang sama di MySQL 8.4 DB sementara `apotik_cms_test` (lalu dihapus): **175/175 PASS, 1073 assertions**.
- `CmsLandingTest` 6 test / 102 assertions: landing default, halaman publik artikel/halaman, auth + permission (kasir 403, admin view-only 403 buat), update landing, CRUD fitur/testimoni/FAQ/kategori, publish flow artikel/halaman, sanitasi HTML `<script>`, soft delete.
- `npm run build`: PASS (Vite + Tailwind `portal.css`/`portal.js`).
- Lint PHP 303 file OK; `php artisan route:list --except-vendor` 274 route; `php artisan view:cache` OK.
- Migrasi `2026_12_16_000001_create_pharmacy_cms_tables` dijalankan di MySQL lokal `apotik`: DONE; 32 setting, 6 fitur, 3 testimoni, 5 FAQ, 2 artikel, 2 halaman, 2 kategori default.
- Catatan: PostgreSQL 18 belum dijalankan ulang setelah cleanup/CMS.


## Verifikasi Platform CMS & POS Lengkap (2026-12-16)
- `PlatformCompleteTest` 4 test / 132 assertions: CMS media/menu/banner/campaign/lead/sitemap/feed/revisi, POS full split payment/hold/shift/void/offline SW, stock opname/expense/COA/jurnal/hutang supplier/pasien, branch local SEO + headless CMS/POS API.
- Full suite SQLite: **179/179 PASS, 1205 assertions**; MySQL 8.4 DB sementara `apotik_platform_test` (dihapus setelah tes): **179/179 PASS, 1205 assertions**.
- `npm run build`: PASS; lint PHP OK; `route:list --except-vendor`: 342 route; `view:cache`: OK; `node --check public/sw.js`: OK.
- Migrasi `2026_12_16_000002_create_pharmacy_platform_extensions` di MySQL lokal `apotik`: DONE; outlet slug backfill 0 kosong, 2 menu default (7 item), kolom outlet/pasien tersedia.
- Catatan: PostgreSQL 18 belum dijalankan ulang; fitur opsional berat (loyalty/deposit, approval multi-level, media resize WebP, A/B analytics) belum dicakup.


## Verifikasi Production CMS Workflow & Deposit (2026-12-16)
- `PlatformAdvancedTest` 4 test / 74 assertions: workflow review artikel & halaman + preview/publish/tolak, media WebP + thumbnail, analytics tracking + dashboard, deposit pasien top-up/use/saldo tidak cukup.
- Full suite SQLite: **183/183 PASS, 1279 assertions**; MySQL 8.4 DB sementara `apotik_platform_test` (dihapus setelah tes): **183/183 PASS, 1279 assertions**.
- Lint PHP 341 file OK; `route:list --except-vendor` 351 route; `view:cache` OK; `node --check public/sw.js` OK.
- Migrasi `2026_12_16_000003_create_cms_workflow_analytics_deposits` DONE di MySQL lokal `apotik`; tabel `cms_page_views` & `patient_deposits`, kolom review + media WebP tersedia.
- Catatan: PostgreSQL 18 belum dijalankan ulang; fitur opsional berikut belum: approval multi-level terpisah per role, A/B testing, multi-bahasa, export/import penuh CMS.


## Verifikasi Enterprise CMS + MySQL Default (2026-12-16)
- `phpunit.xml` sekarang `DB_CONNECTION=mysql`, `DB_DATABASE=apotik_test` (database test terpisah dari runtime `apotik`).
- `php artisan test --compact`: **186/186 PASS, 1321 assertions** di MySQL.
- `PlatformEnterpriseTest` 3 test / 42 assertions: permission `approve-website` (editor 403, owner approve), export/hapus/import backup CMS + file invalid, A/B varian A/B, cookie assignment, impressions, clicks, open-redirect ditolak.
- Lint PHP 344 file OK; `route:list --except-vendor` 358 route; `view:cache` OK; `node --check public/sw.js` OK.
- Migrasi `2026_12_16_000004_create_cms_experiments_and_approval_permission` DONE di MySQL `apotik`; database utama `apotik` tetap 5 user setelah test.

## Pemeriksaan tambahan
- `php artisan migrate --force` pada SQLite sementara kosong: semua migrasi termasuk farmasi **DONE**.
- `php artisan view:cache`: **PASS**.
- `node --check public/sw.js`: **PASS**.
- `php artisan pharmacy:expiry-alerts --json` pada SQLite sementara ter-migrasi: **PASS** (exit 0, output JSON threshold & summary). Catatan: pada MySQL lokal `pos_retail` belum dimigrasi, command gagal karena tabel `product_batches` belum ada — migrasi produksi belum dijalankan (sesuai kebijakan tidak menjalankan migrasi DB lokal/produksi tanpa izin).

## Belum diuji / blocker (tidak diklaim)
- Integrasi payment gateway nyata (QRIS/transfer callback) — tidak ada kredensial; tidak ada simulasi sukses palsu.
- Flutter client Android/iOS — sumber Flutter tidak ada di workspace; API siap dikonsumsi.
- Benchmark skala jutaan baris di server produksi (benchmark sintetis SQLite + MySQL 500 produk/1000 batch/2000 order sudah dijalankan).
- Uji a11y otomatis tingkat lanjut (axe/WCAG penuh); browser QA dasar desktop+mobile 30/30 sudah dijalankan.
- Pentest independen & pelaporan regulasi resmi (BPOM/Kemenkes/SATUSEHAT).
- SaaS database-per-tenant control plane.
- Stok fraksional murni (`products.current_stock` masih integer; batch decimal, mutasi wajib bulat satuan dasar).
