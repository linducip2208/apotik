# DEPLOYMENT — Pharma POS v1.0 Extension

Runbook server existing tetap: [`DEPLOYMENT.md`](../DEPLOYMENT.md) dan `AGENTS.md` (server `/var/www/pos-retail`, Nginx + PHP 8.3 FPM + Supervisor).

## Langkah rilis (staging → produksi)

1. Backup database & file storage.
2. Pull kode (tanpa force push). Pastikan `php artisan license:status` aman; **jangan** generate ulang `APP_KEY` setelah pairing.
3. Jalankan migrasi aditif:
   ```bash
   php artisan migrate --force
   ```
   Migrasi `2026_12_15_000001_create_pharmacy_core_tables` hanya menambah kolom/tabel dan permission farmasi; tidak menghapus data existing.
   Migrasi `2026_12_16_000001_create_pharmacy_cms_tables` menambah tabel CMS (`cms_settings`, `cms_features`, `cms_testimonials`, `cms_faqs`) dan mengisi konten landing awal apotek; artikel/halaman/kategori memakai tabel CMS existing. Setelah migrasi, buka `/` untuk landing page publik dan `/app/cms` untuk mengelola kontennya.
4. Perbarui role/permission (opsional bila instalasi belum punya permission farmasi; migrasi sudah insert permission, seeder menyediakan role `apoteker`):
   ```bash
   php artisan db:seed --class=RolePermissionSeeder --force   # HATI-HATI: seeder truncate pivot role/permission existing; backup dulu / sesuaikan di produksi
   ```
   Untuk produksi yang sudah berjalan, lebih aman assign permission farmasi lewat menu role existing (`/app/team/roles`) daripada menjalankan ulang seeder.
5. Konfigurasi ambang kedaluwarsa (opsional, via Settings/DB `system_settings`):
   - key `pharmacy_expiry_thresholds`, value mis. `180,90,60,30,7`
   - key `pharmacy_prescription_validity_days`, default `0` (nonaktif)
6. Scheduler: pastikan cron `* * * * * php artisan schedule:run` aktif; job baru `pharmacy:expiry-alerts --notify` terjadwal 06:05 harian di `routes/console.php` (notifikasi database ke owner/apoteker dengan `view-farmasi`).
   - Uji manual: `php artisan pharmacy:expiry-alerts --outlet=1 --notify --json`.
   - Dokumen resep disimpan di disk privat `local` (`storage/app/private/pharmacy/prescriptions/...` pada Laravel 13); pastikan direktori storage writable dan backup mencakup disk tersebut. **Jangan** memindahkan dokumen ke `public/storage`.
7. Rebuild aset hanya bila mengubah CSS/JS Vite (`npm run build`); perubahan farmasi ini tidak mengubah Vite.
8. Cache:
   ```bash
   php artisan optimize:clear
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   sudo systemctl reload php8.3-fpm nginx
   ```
9. Verifikasi pasca-deploy:
   - `php artisan pharmacy:expiry-alerts --json` berjalan tanpa error.
   - Buka `/app/pharmacy` sebagai owner/apoteker.
   - Cek endpoint `/api/v1/pharmacy/reports/dashboard` dengan token.
   - Uji 1 transaksi batch + 1 resep di outlet uji (jangan data produksi).

## Catatan database
- Runtime aplikasi: MySQL (existing). Test suite: SQLite in-memory.
- PostgreSQL belum dikonfigurasi; bila pindah, perlu verifikasi tipe/foreign key & konfigurasi driver.
- Untuk rollback darurat migrasi farmasi: restore backup; `migrate:rollback` akan menghapus tabel farmasi dan kehilangan data farmasi — jangan dilakukan tanpa backup.

## Status verifikasi
- Migrasi fresh SQLite: **PASS**.
- Migrasi fresh MySQL 8.4 (DB sementara): **PASS**.
- Migrasi fresh PostgreSQL 18 (DB sementara): **PASS** (setelah perbaikan portabilitas migrasi `nullable_shift_on_cash_drawer`).
- Uji konkurensi nyata MySQL (2 proses checkout paralel, batch terakhir): **PASS** — satu sukses, satu ditolak 422, 1 order, stok batch/produk 0, tidak negatif.
- Enterprise CMS + A/B (2026-12-16): `php artisan test --compact` kini default **MySQL `apotik_test`**: **186/186 PASS, 1321 assertions**; `route:list --except-vendor` 358 route; lint 344 file; `view:cache` + `node --check public/sw.js` OK. Migrasi `2026_12_16_000004_create_cms_experiments_and_approval_permission` sudah dijalankan di MySQL utama `apotik`. Jalankan juga migrasi `2026_12_16_000002_create_pharmacy_platform_extensions` untuk media/menu/banner/campaign/leads/shift/hold/opname serta kolom baru outlet/pasien.
- Pra-cleanup (historis): full suite MySQL 8.4 **445/445 PASS, 2264 assertions** dan PostgreSQL 18 **445/445 PASS, 2264 assertions**; setelah cleanup retail, MySQL 8.4 sudah dijalankan ulang (169/169 PASS), PostgreSQL **belum dijalankan ulang** (lihat `docs/TEST_REPORT.md`).
- Database lokal baru: `apotik` (MySQL) sudah dimigrasi + di-seed; `.env` lokal diarahkan ke `apotik`; database lama `pos_retail` tidak diubah. Setelah cleanup retail, data master/transaksi retail di `apotik` dikosongkan; user/outlet/unit/payment method/role/permission/akun/setting dipertahankan; tabel lama belum di-drop.
- Gateway pembayaran nyata, Flutter, SaaS DB-per-tenant, pentest eksternal: **BELUM (BLOCKED)**.
- Tidak ada commit/push yang dilakukan dalam sesi ini.
