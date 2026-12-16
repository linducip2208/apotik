# MASTER AUDIT — Pharma POS v1.0 (Extension over POS Retail 2.14.0)

Date: 2026-12-15
Repository: `D:\project laravel\posapotek` (remote `https://github.com/linducip2208/apotik.git`)
Git: branch `main`, HEAD `cb7c791`, clean before pharmacy work; **no commit/push performed**.

## 1. Existing system findings

| Area | Finding |
|---|---|
| Framework / runtime | Laravel 13.8, PHP ^8.3 (CLI 8.3.30), Composer 2.8.4, Node 24.15, Vite/Tailwind 4. |
| Database | MySQL (`pos_retail`) runtime, SQLite `:memory:` for tests. No PostgreSQL driver/config in app (pdo_pgsql available in PHP). |
| Tenancy | Single installation with **multi-outlet** isolation (`HasOutletScope`, `user_outlet`, `getAccessibleOutletIds`). No database-per-tenant SaaS control plane. |
| Auth | Web session guard + Sanctum token API (`/api/v1/login`), token ability `pos-access`, roles & permissions pivot, legacy `users.role` owner fallback. |
| Existing modules | POS checkout, orders, payments, purchases/PO, suppliers, stock movements/opname/transfers, returns, raw materials/recipes, finance/journal, expenses, CMS, landing, reports/export, white-label licensing. |
| Existing tests | 414 tests / 1835 assertions passing in SQLite before changes. |
| Deployment | `DEPLOYMENT.md`, Nginx/PHP-FPM/Supervisor documented; PWA service worker present. |
| Gaps for pharmacy | No batch/lot inventory, no FEFO, no expiry enforcement at sale, no prescription workflow, no compounding workflow, no batch COGS, no pharmacy classification, no near-expiry reports, no batch-aware receiving/returns. |

## 2. Risks identified

1. Existing checkout decrements product `current_stock` without batch/expiry checks.
2. Existing sales returns restore stock without batch traceability and could restore expired medicine as sellable.
3. Existing COGS journal uses latest `products.cost_price * qty`, not batch cost.
4. Existing purchase receive only flips PO status; no stock/batch receiving transaction.
5. Existing returns `Retur::applyReturn()` is invoked on model `updated` event; must stay idempotent (`completed_at`) and preserve existing tests.
6. Existing `users.current_stock` is integer/bigint; fractional stock is handled at batch level (`decimal(15,3)`) while product stock remains integer. Base-unit integer enforcement documented.
7. No real payment gateway credentials; gateway callbacks are not simulated.
8. No Flutter workspace in repo; API compatibility only.

## 2b. Implementation result (2026-12-15)

- Implemented pharmacy extension migrasi `2026_12_15_000001_create_pharmacy_core_tables.php` (fresh SQLite migrate PASS).
- Domain services: Decimal (bcmath), PharmacyUnitConverter, BatchInventoryService, PrescriptionService, CompoundingService, PurchaseReceivingService, PharmacyFinanceService.
- Integrasi: CheckoutService (FEFO + gate resep + COGS batch + split bill), Retur (restore batch + karantina), Order cancel (restore batch), JournalService (COGS batch), SystemSetting expiry thresholds, expiry command terjadwal.
- API: `/api/v1/pharmacy/*` (medicines, batches, expiration, prescriptions, compounding, purchase receipts, 7 reports) + ekstensi `/orders` dan `/returns`.
- Web: `/app/pharmacy/*` 7 halaman (dashboard, medicines, batches, expiration, prescriptions, compounding, finance) + menu navigasi.
- Test: **31 test farmasi baru**; full suite SQLite **445/445 PASS (2264 assertions)**; full suite MySQL 8.4 **445/445 PASS (2264 assertions)**; full suite PostgreSQL 18 **445/445 PASS (2264 assertions)**; migrasi fresh SQLite/MySQL 8.4/PostgreSQL 18 PASS; uji konkurensi MySQL 2 proses (batch terakhir) PASS (1 sukses, 1 ditolak, stok 0, 1 order); Browser QA Chrome headless desktop+mobile 30/30 PASS; benchmark sintetis SQLite+MySQL tercatat; database lokal baru `apotik` sudah dibuat & dimigrasi.
- Dokumentasi: `TASK_LEDGER.md` (status & blocker), `TEST_REPORT.md`, `SECURITY_AUDIT.md`, `API_DOCUMENTATION.md`, `DATABASE_SCHEMA.md`, workflow docs, `USER_MANUAL.md`, `DEPLOYMENT.md`, `CHANGELOG.md`.
- Fitur lanjutan yang selesai: POS Farmasi web, Inventory/Purchases/Returns/Reports/Branches/Settings, upload/download dokumen resep privat, laporan obat terkontrol, export PDF/Excel, supplier return batch-aware, notifikasi expiry database.
- Belum terverifikasi: payment gateway nyata, Flutter client, multi-tenant DB-per-tenant SaaS control plane, benchmark MySQL/PostgreSQL skala jutaan baris, a11y WCAG/axe penuh, pentest independen, pelaporan regulator resmi (SATUSEHAT/BPOM), stok fraksional murni. Lihat `docs/TASK_LEDGER.md`.
- Skor kesiapan komersial: **belum 100/100**; backend/domain utama & seluruh suite SQLite+PostgreSQL terverifikasi hijau, blocker eksternal tercatat eksplisit.

## 2c. Post-cleanup retail removal (2026-12-16)

- User memilih scope **DB + modul retail (Rekomendasi)** dan **Semua user/outlet/master dipertahankan**; fokus aplikasi dipivot ke apotek.
- **Kode dihapus**: CMS/blog/website/public portal, promo/voucher/loyalty/membership/gift-card/deposit, marketplace/delivery/fulfillment, bahan baku/resep produksi/assembly/consignment/bin-location/serial-number/supplier-contract/rating, POS retail, shift/cash-drawer/attendance/roster/held-cart, laporan/export retail, split bill; 62 file modul + 38 file test usang dihapus.
- **Route/controller/view/model**: `routes/web.php`, `routes/api.php`, `routes/console.php` dipangkas ke apotek + data bersama + auth/password/pairing; `CheckoutService`, `Order`, `Retur` didecouple dari fitur retail; `SupplyController`, `OpsController`, `RetailStoreController`, `UtilityData`, `CatalogExtraController`, `InventoryReadController`, `User` dibersihkan dari dead code; menu desktop/mobile/dashboard/layout/footer fokus apotek.
- **Database `apotik`**: 5 user, 3 outlet, 9 unit, 6 payment method, 6 role, 59 permission, 24 akun, 25 setting dipertahankan; produk/transaksi/customer/supplier/group/tier/reward/promo dikosongkan; DB lama `pos_retail` tidak diubah; tabel lama belum di-drop (opsional).
- **Test pasca-cleanup**: `php artisan test --compact` → **169/169 PASS, 971 assertions** di SQLite dan MySQL 8.4 (DB sementara, dihapus setelah tes); `route:list --except-vendor` 240 route; lint 255 file PHP OK; `view:cache` dan `node --check public/sw.js` OK.
- **Kejujuran status**: hasil **445/445 PASS (2264 assertions)** untuk SQLite/MySQL 8.4/PostgreSQL 18 dan 31 test farmasi di atas adalah **historis pra-cleanup**; full suite MySQL 8.4 sudah dijalankan ulang pasca-cleanup (169/169 PASS, 971 assertions di DB sementara, lalu DB dihapus); PostgreSQL belum dijalankan ulang pasca-cleanup. Blocker eksternal (gateway nyata, Flutter, SaaS DB-per-tenant, pentest, regulator resmi, a11y WCAG penuh, stok fraksional murni) tetap terbuka.

## 2d. Landing page publik & CMS apotek (2026-12-16)

- Landing publik di `/` dibuat ulang khusus apotek (hero, alur kerja, fitur, testimoni, artikel, FAQ, CTA, footer) dengan data dari CMS.
- CMS `/app/cms` mengelola pengaturan landing & SEO, fitur, testimoni, FAQ, kategori, artikel, dan halaman statis; artikel/halaman memakai tabel CMS existing dengan publish flow, sanitasi HTML, dan soft delete.
- Tabel baru: `cms_settings`, `cms_features`, `cms_testimonials`, `cms_faqs` via migrasi `2026_12_16_000001_create_pharmacy_cms_tables`; default konten apotek + contoh artikel/halaman di-seed di migrasi.
- Otorisasi `view-website`/`create-website`/`edit-website`/`delete-website`; menu Website/CMS ditambahkan di navigasi desktop/mobile.
- Verifikasi: `CmsLandingTest` 6 test; full suite **175/175 PASS, 1073 assertions** di SQLite dan MySQL 8.4 DB sementara; `npm run build` PASS; lint 303 file; 274 route; `view:cache` OK. PostgreSQL belum dijalankan ulang.
## 2e. Platform CMS & POS Apotek lengkap (2026-12-16)

- CMS produksi: Media Library, Menu Builder, Banner terjadwal, Campaign + Leads, revisi/preview/restore, upload cover/OG, sitemap.xml, feed.xml, JSON-LD/OG, form kontak publik.
- POS full-screen `/pos`: barcode/search, diskon item, resep terverifikasi, split payment, hold/resume, shift kas + selisih, void/restore stok, customer display, antrean offline + replay, service worker v8.
- Inventori & keuangan: stock opname batch (approve via ledger), pengeluaran + jurnal, COA, jurnal umum, hutang supplier + pembayaran, profil pasien + riwayat resep.
- SEO lokal outlet `/apotek/{slug}` + JSON-LD; campaign `/campaign/{slug}`; API headless CMS `/api/v1/cms/*` dan API POS `/api/v1/pos/*`.
- Verifikasi: `PlatformCompleteTest` 4 test; full suite **179/179 PASS, 1205 assertions** di SQLite dan MySQL 8.4 DB sementara; `npm run build`, lint, 342 route, view cache, sw.js check OK. PostgreSQL belum dijalankan ulang.
## 3. Strategy

Extend incrementally without breaking retail behavior:
- New tables prefixed/domain-specific (`product_batches`, `prescriptions`, `compounding_*`, `inventory_ledgers`, `purchase_receipts`, `order_item_batches`, `return_item_batches`).
- Existing checkout only changes when product is `batch_tracked` or requires prescription; non-pharmacy products keep exact legacy behavior.
- Existing returns/cancel keep legacy path for non-batch products and use batch restoration for batch-tracked allocations.
- New API under `/api/v1/pharmacy/*` and `/api/v1/prescriptions`, `/api/v1/compounding`, etc., guarded by auth + outlet scope + permission.
- New web pages under `/app/pharmacy/*` using existing layout.
- All new behavior backed by automated tests; real MySQL concurrency/gateway/Flutter blocked and documented.
