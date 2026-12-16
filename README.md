# Pharma POS - POS Apotik

**Aplikasi apotek (Pharma POS)** — POS Farmasi + admin Tillora terintegrasi untuk batch/lot FEFO, resep, racikan, pembelian, retur, dan laporan keuangan apotek. Modul retail tidak terpakai sudah dihapus (2026-12-16); yang tersisa adalah modul farmasi + data bersama (pelanggan, supplier, PO, transfer stok, konversi satuan, toko, pengguna/role).

![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?logo=laravel)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql)
![TailwindCSS](https://img.shields.io/badge/TailwindCSS-4.x-06B6D4?logo=tailwindcss)
![Flutter](https://img.shields.io/badge/Flutter-Android-02569B?logo=flutter)
![License](https://img.shields.io/badge/License-Proprietary-red)

---

## Overview

Aplikasi apotek berbasis Laravel + Tillora untuk operasional apotek multi-outlet:

- **Admin Panel (Web)** — dashboard farmasi, katalog obat, batch/lot, resep, racikan, inventaris, pembelian/GRN, retur batch, keuangan, laporan & ekspor
- **POS Farmasi** — checkout FEFO, validasi resep terverifikasi apoteker, pembayaran, struk
- **Multi-Outlet** — kelola cabang, transfer stok batch, perbandingan performa cabang
- **Pengadaan** — supplier, purchase order, permintaan pembelian, penerimaan barang berbatch, write-off
- **Data Bersama** — pelanggan, supplier, toko/outlet, satuan & konversi, metode pembayaran, pengguna & role
- **API v1** — `/api/v1/pharmacy/*` + endpoint bersama untuk integrasi mobile
- **Landing Page & CMS** — halaman publik apotek di `/` (fitur, testimoni, FAQ, artikel, halaman statis) yang dikelola lewat `/app/cms`

### Modul Farmasi (Pharma POS v1.0)

Batch/lot + FEFO, expiry guard, resep (verifikasi apoteker, penyerahan parsial, dokumen privat), racikan,
penerimaan PO berbatch, retur batch-aware, supplier return batch-aware, HPP batch, laporan keuangan/BEP,
laporan obat terkontrol, export PDF/Excel, POS Farmasi, notifikasi expiry, dan role `apoteker`.

- UI: `/app/pharmacy` (dashboard 17 modul, POS, obat, batch, inventory, purchases, resep, racikan, retur, keuangan, laporan, cabang, settings).
- API: `/api/v1/pharmacy/*`; lihat [`docs/API_DOCUMENTATION.md`](docs/API_DOCUMENTATION.md) dan kontrak OpenAPI [`docs/openapi-pharmacy.yaml`](docs/openapi-pharmacy.yaml).
- Arsitektur/workflow: [`docs/PHARMACY_ARCHITECTURE.md`](docs/PHARMACY_ARCHITECTURE.md), [`docs/INVENTORY_FEFO.md`](docs/INVENTORY_FEFO.md), [`docs/PRESCRIPTION_WORKFLOW.md`](docs/PRESCRIPTION_WORKFLOW.md), [`docs/COMPOUNDING_WORKFLOW.md`](docs/COMPOUNDING_WORKFLOW.md), [`docs/FINANCIAL_LOGIC.md`](docs/FINANCIAL_LOGIC.md).
- Status/bloker jujur: [`docs/TASK_LEDGER.md`](docs/TASK_LEDGER.md) & [`docs/TEST_REPORT.md`](docs/TEST_REPORT.md).

---
## Tech Stack

| Layer | Teknologi |
|-------|-----------|
| Backend | Laravel 13, PHP 8.3+ |
| Admin Panel | Tillora (Blade + Bootstrap, satu UI) |
| Frontend | TailwindCSS 4, Vite 8 |
| Database | MySQL 8 / MariaDB 10.11+ |
| Cache & Queue | Redis (opsional) |
| Kasir App | Flutter (Android) |
| Fonts | Inter, Instrument Sans, JetBrains Mono |

---

## Quick Start

```bash
# 1. Clone repository
git clone <repo-url> posapotek
cd pos-retail

# 2. Install dependencies
composer install
npm install
npm run build

# 3. Setup environment
cp .env.example .env
php artisan key:generate

# 4. Edit .env — set database credentials
# DB_CONNECTION=mysql
# DB_DATABASE=apotik
# DB_USERNAME=root
# DB_PASSWORD=

# 5. Migrate & seed (fresh DB: seluruh rantai migrasi terurut,
# tanpa snapshot — `php artisan migrate` harus hijau dari nol)
php artisan migrate --force
php artisan db:seed --force

> Catatan DB lama/drift: bila `migrate` gagal karena tabel yang sudah
> ada di luar migrasi (mis. `Table 'x' already exists`), migrasi
> `Schema::create` di project ini sudah idempoten (guard `hasTable`).
> Periksa `php artisan migrate:status`, lalu jalankan ulang `migrate`.
> Jangan `migrate:fresh` di database berisi data tanpa backup.

# 6. Create storage symlink
php artisan storage:link

# 7. Start dev server
php artisan serve --host=127.0.0.1 --port=8765
```

Akses aplikasi di **http://127.0.0.1:8765/app** (login → dashboard Tillora).
Seluruh `GET /admin/*` yang dikenal dialihkan otomatis ke padanan `/app/*` (kompatibilitas: login, struk, image-progress, + peta puluhan path lama; unknown path → `/app`) — panel admin lama dihapus penuh (provider, view, CSS, + paket composer Filament dibuang;
notifikasi memakai `App\Notifications\OperationalAlert`).

---

## Features Utama

### Farmasi & POS
- POS Farmasi (`/app/pharmacy/pos`): keranjang, validasi resep terverifikasi, alokasi batch FEFO, pembayaran, struk.
- Katalog obat dengan klasifikasi (bebas/keras/narkotika/psikotropika/prekursor), bentuk sediaan, satuan dasar, min/maks stok.
- Batch/lot: stok tersedia, karantina/recall/expired/damaged, penyesuaian stok, expiry alert terjadwal, notifikasi database.
- Resep: verifikasi/tolak apoteker, penyerahan parsial, refill, dokumen privat (PDF/JPG/PNG).
- Racikan/compounding: verifikasi, dispense idempoten, konsumsi bahan FEFO, label cetak.
- Retur penjualan batch-aware + karantina; retur supplier batch-aware; pembatalan order memulihkan batch.
- Pembelian & penerimaan barang berbatch (parsial/idempoten), permintaan pembelian, transfer stok batch antar outlet, write-off.
- Keuangan farmasi: omzet neto, HPP batch, laba kotor/bersih, valuasi stok, kerugian expired, break-even, profitabilitas, cabang.
- Laporan obat terkontrol + ekspor PDF/Excel.
- Data bersama: pelanggan, supplier, toko/outlet, satuan & konversi, metode pembayaran, pengguna, role & permission.
- Multi-outlet dengan isolasi akses per outlet; role `apoteker` dan permission group `farmasi`.
- Workflow review konten (`draft/review/published/archived`) dengan permission `approve-website`, optimasi media WebP + thumbnail, analytics kunjungan publik + dashboard CMS, deposit pasien per outlet.
- Backup/restore CMS JSON (`/app/cms/export`, `/app/cms/import`) dan A/B testing hero landing (`/app/cms/experiments`) dengan tracking impresi/klik/CTR.
- White-label branding + license pairing (`/__pair`, `license:status`).
- Landing page publik `/[fitur, artikel, halaman, FAQ, campaign, cabang]` + CMS `/app/cms` lengkap: media library, menu builder, banner terjadwal, campaign & leads, revisi/preview/restore, sitemap/RSS/JSON-LD, artikel & halaman statis.
- POS Apotek full-screen `/pos`: barcode/search, keranjang + diskon, resep terverifikasi, split payment, hold/resume, shift kasir, void/restore stok, customer display, antrean offline + service worker.
- Operasional lengkap: stock opname batch, pengeluaran + jurnal otomatis, COA, jurnal umum, hutang supplier, profil pasien + riwayat resep, halaman cabang SEO lokal `/apotek/{slug}`, API headless CMS `/api/v1/cms/*` & API POS `/api/v1/pos/*`.

> Catatan cleanup 2026-12-16: modul retail (website/CMS/blog, promo/loyalty, marketplace/delivery,
> bahan baku/perakitan/konsinyasi, POS retail, shift/absensi, split bill) sudah dihapus dari kode,
> route, view, model, test, dan data master/transaksi retail di DB runtime `apotik`.
> Suite aktif: **186 test / 1321 assertions PASS di MySQL** (`apotik_test`, default `phpunit.xml`); runtime utama MySQL `apotik`
> ulang setelah cleanup. Lihat `docs/TASK_LEDGER.md` dan `docs/TEST_REPORT.md`.

---
## Documentation

| Dokumen | Path |
|----------|------|
| Product Requirements | [docs/PRD.md](docs/PRD.md) |
| Entity Relationship Diagram | [docs/ERD.md](docs/ERD.md) |
| Architecture Guide | [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) |
| Deployment Guide | [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) |
| API Documentation | [`docs/API_DOCUMENTATION.md`](docs/API_DOCUMENTATION.md) + [`docs/openapi-pharmacy.yaml`](docs/openapi-pharmacy.yaml) |

---

## Demo Accounts

| Role | Email | Password | Scope |
|------|-------|----------|-------|
| Owner | owner@pos-retail.test | password | Full access, semua outlet |
| Manager | manager@pos-retail.test | password | Stok, harga, supplier, laporan |
| Admin | admin@pos-retail.test | password | Master data, customer |
| Kasir | kasir@pos-retail.test | password | POS transaksi (outlet 1) |
| Gudang | gudang@pos-retail.test | password | Inventori, stok, transfer |

> **Login:** [http://127.0.0.1:8765/login](http://127.0.0.1:8765/login)

---

## Deployment

Lihat panduan deployment lengkap di [DEPLOYMENT.md](DEPLOYMENT.md) untuk:
- Server requirements & setup
- Nginx configuration
- Supervisor for queue workers & scheduler
- MySQL backup cron
- SSL via Certbot
- Post-deploy checklist

---

## Scheduler / Automation

Didefinisikan di `routes/console.php` (cron `* * * * * php artisan schedule:run` atau Supervisor `schedule:work`):

| Command | Schedule | Deskripsi |
|---------|----------|-----------|
| `pharmacy:expiry-alerts --notify` | Harian 06:05 | Tandai batch expired, kirim notifikasi database ke owner/apoteker |
| `sanctum:prune-expired --hours=24` | Harian 01:30 | Hapus token API kedaluwarsa |

---
## License

Proprietary. Source code dilindungi License v3 (whitelabel.co.id).

Dilarang mendistribusikan ulang, memodifikasi, atau menggunakan source code ini tanpa izin tertulis.
