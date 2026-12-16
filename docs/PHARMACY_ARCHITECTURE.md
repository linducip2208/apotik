# ARCHITECTURE — Pharma POS v1.0 Extension

Dokumen ini melengkapi `docs/ARCHITECTURE.md` (arsitektur retail historis). Implementasi farmasi dibangun sebagai **extensible domain** di atas aplikasi Laravel 13 / Tillora UI yang ada, tanpa mengganti modul retail yang sudah berjalan.

## Layer

```
HTTP Web (/app/pharmacy/*)          HTTP API (/api/v1/pharmacy/*, /api/v1/orders, /api/v1/returns)
        |                                       |
App\Http\Controllers\PharmacyWebController   App\Http\Controllers\Api\V1\Pharmacy* | Prescription* | Compounding* | PurchaseReceipt*
        |                                       |
        +------------------+--------------------+
                           v
        App\Services\Pharmacy\* (domain service, transaksi DB)
          - Decimal (bcmath)
          - PharmacyUnitConverter
          - BatchInventoryService (FEFO, ledger, restore)
          - PrescriptionService
          - CompoundingService
          - PurchaseReceivingService
          - PharmacyFinanceService
                           v
        Eloquent Models (ProductBatch, InventoryLedger, Prescription*, Compounding*, PurchaseReceipt*, OrderItemBatch, ReturnItemBatch)
                           v
        MySQL (production) / SQLite :memory: (test suite)
```

Integrasi ke alur retail:
- `CheckoutService` memanggil alokasi batch FEFO + validasi resep hanya untuk produk `batch_tracked`/memiliki batch atau `requires_prescription`; produk retail non-batch tetap memakai jalur lama.
- `Retur::applyReturn()` memulihkan batch asal untuk produk batch-managed; produk non-batch tetap jalur lama.
- `Order::reverseOrderCancel()` memulihkan batch asal; `CheckoutService::splitBill()` memindahkan alokasi batch + COGS ke order anak.
- `JournalService` memakai `OrderItem::effectiveCogs()` (snapshot `cogs_total` batch) dengan fallback harga pokok produk untuk data non-batch.
- `OrderItemBatch` menyimpan jejak batch per baris pesanan; `ReturnItemBatch` menyimpan batch yang dikembalikan.

## Isolasi & keamanan

- Isolasi tenant/outlet memakai mekanisme existing: `HasOutletScope`, `user_outlet`, `User::getAccessibleOutletIds()`, `ShopApi::denyGroup()`.
- Semua controller farmasi memeriksa outlet secara eksplisit selain global scope; route model binding yang ter-scope mengembalikan 404 untuk data outlet asing, endpoint collection/aksi mengembalikan 403.
- Permission baru group `farmasi`: `view-farmasi`, `create-farmasi`, `edit-farmasi`, `delete-farmasi`, `verify-prescription`, `dispense-prescription`, `verify-compounding`, `dispense-compounding`; role sistem `apoteker` ditambahkan di seeder.
- Validasi resep/racikan dilakukan oleh user dengan permission verifikasi (bukan sekadar login kasir).

## UI, export, notifikasi, dan kepatuhan
- UI: dashboard 17 modul, POS Farmasi (`/app/pharmacy/pos`), inventory, purchases/GRN, returns, reports, branches, settings; resep + upload dokumen privat; export PDF/Excel (`/app/pharmacy/export/{report}/{format}`).
- Notifikasi expiry: command `pharmacy:expiry-alerts --notify` → `PharmacyExpiryAlert` (database notification) ke owner/apoteker outlet.
- Laporan obat terkontrol (`PharmacyRegulatoryService`) untuk narkotika/psikotropika/prekursor; alat operasional, bukan pelaporan resmi regulator.
- Portabilitas basis data: kode checkout memakai lock baris yang portable; raw SQL dashboard telah diberi branch PostgreSQL; migrasi nullable shift memiliki branch PostgreSQL. Full suite MySQL 8.4 **445/445 PASS** (2264 assertions) dan PostgreSQL 18 **445/445 PASS** (2264 assertions), termasuk seluruh test farmasi & retail. Runtime produksi tetap MySQL; dukungan PostgreSQL bersifat portabilitas tambahan.

## Batasan yang didokumentasikan

- Kuantitas batch `decimal(15,3)`, tetapi `products.current_stock` tetap integer untuk kompatibilitas retail; mutasi stok satuan dasar wajib bilangan bulat (divalidasi). Untuk stok fraksional murni diperlukan migrasi tipe `current_stock` terpisah.
- Multi-outlet (bukan database-per-tenant SaaS control plane). Isolasi data antar outlet ditegakkan; isolasi database per tenant belum ada di codebase ini.
- PostgreSQL belum dikonfigurasi (runtime MySQL, test SQLite); kode memakai query portable dan `lockForUpdate()`.
