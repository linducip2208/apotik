# CHANGELOG — Pharma POS v1.0 Extension

## Approval Role, Backup/Restore CMS & A/B Testing (2026-12-16)
- Permission `approve-website` (dipasang ke role manager via migration); approve/reject artikel & halaman wajib permission ini.
- Export/Import backup CMS JSON (`/app/cms/export`, `/app/cms/import`) untuk settings, fitur, testimoni, FAQ, kategori, artikel, halaman, campaign, banner.
- A/B testing judul hero (`/app/cms/experiments`): varian A/B, cookie 30 hari, impressions/clicks/CTR, tracking klik aman tanpa open redirect.
- Migrasi `2026_12_16_000004_create_cms_experiments_and_approval_permission`; `phpunit.xml` kini default **MySQL `apotik_test`** (bukan SQLite/PostgreSQL).
- Verifikasi MySQL: **186/186 PASS, 1321 assertions**; lint 344 file; 358 route; view cache & sw.js OK.

## Production CMS Workflow, Analytics & Deposit Pasien (2026-12-16)
- Workflow review artikel/halaman (`draft/review/published/archived`, submit/approve/reject + catatan review); status & metadata review tersimpan + revisi.
- Media upload otomatis menghasilkan varian WebP 1600px + thumbnail 480px; file varian dibersihkan saat hapus media.
- Analytics kunjungan publik (`cms_page_views`) + dashboard `/app/cms/analytics` (total, 30 hari, hari ini, tren 14 hari, top path & artikel).
- Deposit pasien (`patient_deposits`) top-up/use per outlet + halaman `/app/pharmacy/patient-deposits`.
- Migrasi `2026_12_16_000003_create_cms_workflow_analytics_deposits`; test `PlatformAdvancedTest` 4 test.
- Verifikasi: full suite **183/183 PASS, 1279 assertions** SQLite & MySQL 8.4 DB sementara; lint 341 file; 351 route; view cache & sw.js OK. PostgreSQL belum dijalankan ulang.

## Platform CMS & POS Apotek Lengkap (2026-12-16)
- CMS produksi: Media Library, Menu Builder, Banner terjadwal, Campaign + Leads, revisi/preview/restore, upload cover/OG, sitemap.xml, feed.xml, JSON-LD/OG, form kontak publik.
- SEO lokal per outlet `/apotek/{slug}` + field profil outlet (`slug`, deskripsi, jam buka, peta, gambar) dan form admin.
- POS full-screen `/pos`: barcode/search AJAX, diskon item, resep terverifikasi, split payment, hold/resume cart, shift kas & selisih, void/restore stok, customer display, antrean offline + replay otomatis, refresh service worker `pos-apotek-v8`.
- Operasional & keuangan: stock opname batch + approve ledger, pengeluaran + jurnal otomatis, COA, jurnal umum, hutang supplier + pembayaran, profil pasien + riwayat resep.
- API: headless CMS `/api/v1/cms/*` dan API POS `/api/v1/pos/*`.
- Verifikasi: `PlatformCompleteTest` 4 test; full suite **179/179 PASS, 1205 assertions** SQLite & MySQL 8.4 DB sementara; `npm run build` PASS; lint OK; 342 route; view cache OK; sw.js OK. PostgreSQL belum dijalankan ulang.


## Landing Page & CMS Apotek (2026-12-16)
- Landing page publik di `/` (hero, alur kerja, fitur, testimoni, artikel, FAQ, CTA, footer) + halaman publik `/artikel`, `/artikel/{slug}`, `/halaman/{slug}`.
- CMS `/app/cms`: pengaturan konten landing & SEO, CRUD fitur, testimoni, FAQ, kategori, artikel, dan halaman statis; sanitasi HTML, publish/draft, soft delete.
- Migrasi `2026_12_16_000001_create_pharmacy_cms_tables` membuat `cms_settings`, `cms_features`, `cms_testimonials`, `cms_faqs` dan mengisi konten awal apotek. Artikel/halaman/kategori memakai tabel CMS existing.
- Permission CMS memakai `view-website`/`create-website`/`edit-website`/`delete-website`; link Website/CMS ditambahkan ke navigasi desktop dan mobile.
- Test `CmsLandingTest` 6 test; full suite **175/175 PASS, 1073 assertions** di SQLite dan MySQL 8.4 (DB sementara); `npm run build` PASS; lint 303 file OK; 274 route; view cache OK. PostgreSQL belum dijalankan ulang.
Catatan rilis utama aplikasi ada di [`../CHANGELOG.md`](../CHANGELOG.md). Ringkasan perubahan sesi Pharma POS v1.0 (2026-12-15/16, belum di-commit):

## Cleanup Retail (2026-12-16)
- **Removed**: modul retail yang tidak dipakai operasional apotek — CMS/blog/website/public portal, promo/voucher/loyalty/membership/gift-card/deposit, marketplace/delivery/fulfillment, bahan baku/resep produksi/assembly/consignment/bin-location/serial-number/supplier-contract/rating, POS retail, shift/cash-drawer/attendance/roster/held-cart, laporan/export retail, split bill, beserta controller/model/view/route/test terkait.
- **Removed data**: data master/transaksi retail di DB runtime `apotik` (produk, order/transaksi, customer/supplier/group/tier/reward/promo, dll.) dikosongkan; user/outlet/unit/payment method/role/permission/akun/setting dipertahankan; DB lama `pos_retail` tidak disentuh. Tabel lama belum di-drop dari skema (opsional cleanup berikutnya).
- **Changed**: `CheckoutService`, `Order`, `Retur` didecouple dari promo/loyalty/delivery/split-bill; tetap FEFO, gate resep, COGS batch, pembatalan/retur batch. Route web/API/console dipangkas ke apotek + shared master; menu desktop/mobile/dashboard/layout/footer fokus apotek; link retail mati diperbaiki.
- **Changed code**: controller/utility dead code dibersihkan (`SupplyController`, `OpsController`, `RetailStoreController`, `UtilityData`, `CatalogExtraController`, `InventoryReadController`, `User`), password reset & pairing route dipertahankan.
- **Verified**: `php artisan test --compact` → **169/169 PASS, 971 assertions** (SQLite); `php artisan route:list --except-vendor` 240 route; lint 255 file PHP OK; `php artisan view:cache` OK; `node --check public/sw.js` OK. **Full suite MySQL 8.4 sudah dijalankan ulang setelah cleanup: 169/169 PASS, 971 assertions** (DB sementara, dihapus setelah tes); PostgreSQL belum dijalankan ulang (angka 445/2264 di bawah adalah historis pra-cleanup).

## Added
- Migrasi farmasi: kolom klasifikasi obat pada `products`, `product_batches`, `prescriptions/items/dispensings`, `compounding_preparations/ingredients/consumptions`, `order_item_batches`, `inventory_ledgers`, `purchase_receipts/items`, `return_item_batches`, `supplier_return_items.batch_id/disposition`, `stock_transfer_items.batch_id`, dokumen resep privat, `prescription_items.refill_used`.
- Service domain: `Decimal` (bcmath), `PharmacyUnitConverter`, `BatchInventoryService` (FEFO/ledger/retur/karantina), `PrescriptionService` (verifikasi/parsial/refill/dokumen), `CompoundingService` (idempoten), `PurchaseReceivingService`, `PharmacyFinanceService`, `PharmacyRegulatoryService`, `PharmacyBatchTransferService`.
- Integrasi checkout/retur/batal/split-bill/jurnal dengan alokasi batch, COGS batch, disposisi karantina, dan idempotensi.
- API v1 `/api/v1/pharmacy/*` (medicines, batches, expiration, prescriptions + dokumen, compounding, supplier-returns, purchase-receipts, 8 laporan) + ekstensi `/orders`, `/returns`, `/stock-transfers`.
- UI `/app/pharmacy/*`: dashboard 17 modul, POS Farmasi, katalog obat, inventory, batch, expiration, purchases/GRN, prescriptions + dokumen, compounding, returns, finance, reports, branches, settings; export PDF/XLSX.
- Command `pharmacy:expiry-alerts` + notifikasi database `PharmacyExpiryAlert`, ambang konfigurasi; pengaturan masa berlaku resep; refill workflow.
- Role `apoteker`, permission group `farmasi`, navigasi desktop/mobile.
- Profitabilitas per kategori/obat (API + laporan + export), label racikan siap cetak, refill resep, transfer batch, supplier return batch-aware.
- OpenAPI `docs/openapi-pharmacy.yaml`.
- Browser QA Chrome headless `tests/Browser/pharmacy-qa.js`; benchmark `scripts/pharmacy-benchmark.php`.
- Perbaikan portabilitas PostgreSQL (checkout lock, migrasi nullable shift, provider `is_active`, dashboard `EXTRACT`, `HAVING` PeopleData, fixture PR).

## Verified
- **Pasca-cleanup retail (2026-12-16), SQLite dan MySQL 8.4 (DB sementara): 169 test lulus / 971 assertions (0 gagal)**; PostgreSQL belum dijalankan ulang pasca-cleanup.
- Pra-cleanup (historis, sebelum modul retail dihapus): SQLite/MySQL 8.4/PostgreSQL 18 masing-masing **445 test lulus / 2264 assertions** (fresh migrate + full suite), plus uji konkurensi 2 proses checkout batch terakhir lulus (1 sukses, 1 ditolak, stok 0, tidak negatif).
- Browser QA desktop+mobile 15 halaman farmasi: **30/30 PASS**.
- Benchmark sintetis SQLite + MySQL (`scripts/pharmacy-benchmark.php`) selesai; profitabilitas kategori/obat + label racikan cetak + OpenAPI tersedia.
- `php artisan view:cache`, `node --check public/sw.js`, lint PHP lulus.

## Blocked / not verified
- Payment gateway nyata (kredensial/callback), client Flutter, SaaS database-per-tenant/control plane, benchmark MySQL/PostgreSQL skala jutaan baris, a11y WCAG/axe penuh, pentest eksternal, pelaporan regulator resmi SATUSEHAT/BPOM, stok fraksional murni (`current_stock` masih integer). Lihat `docs/TASK_LEDGER.md`.
