# INVENTORY & FEFO — Pharma POS v1.0

Implementasi: `app/Services/Pharmacy/BatchInventoryService.php`, `app/Services/Pharmacy/Decimal.php`, `app/Services/Pharmacy/PharmacyUnitConverter.php`.

## Prinsip

1. **Sumber stok terjual adalah batch**, bukan sekadar `products.current_stock`.
2. **FEFO (First Expired First Out)**: batch eligible diurutkan `expiry_date ASC, id ASC`.
3. Batch **tidak eligible** (tidak pernah dialokasikan): `status != active`, `expiry_date < today`, `quantity_available <= 0`. Batch `quarantined`, `recalled`, `damaged`, `expired` otomatis dikecualikan.
4. Alokasi berjalan di dalam transaksi checkout/compounding dengan `lockForUpdate()` pada baris batch dan produk; jumlah tersedia dicek ulang setelah kunci diperoleh.
5. Oversell dicegah: jika total batch eligible < qty, transaksi throw `ValidationException` dan seluruh perubahan di-rollback (order, stok, ledger).
6. Setiap pergerakan menulis `inventory_ledgers` (dengan `idempotency_key` unik untuk operasi idempoten) dan `stock_movements` agar kompatibel dengan laporan retail.
7. Batch expired yang masih `active` ditandai `expired` oleh command `pharmacy:expiry-alerts`; penjualan tetap menolak berdasarkan tanggal & status.

## Operasi

| Operasi | Method | Efek |
|---|---|---|
| Terima batch | `receiveBatch()` | Buat batch, tambah `current_stock`, movement `in`, ledger `receipt`, update harga pokok produk ke harga terima terakhir. Menolak expiry < hari ini, qty non-positif/non-bulat. |
| Alokasi FEFO | `allocateFefo()` | Kurangi `quantity_available` per batch; ledger `sale`/`compounding`; mengembalikan alokasi `batch_id, batch_number, quantity, unit_cost, total_cost, expiry_date`. Tidak mengubah `current_stock` (dilakukan pemanggil sekali). |
| Sesuaikan stok | `adjustBatch()` | Delta +/- (wajib bulat), tidak boleh negatif; ledger + movement; idempoten via `idempotency_key`. |
| Ubah status | `setStatus()` | active/quarantined/recalled/expired/damaged; ledger `status_change` (qty 0); batch non-active tidak bisa dialokasikan. |
| Pulihkan retur/batal | `restoreReturnQuantity()` | Tambah `quantity_available` jika disposition `sellable` DAN batch active DAN belum expired; selain itu masuk `quantity_quarantined` (tidak sellable). Idempoten via ledger key. |

## Kuantitas & konversi satuan

- `Decimal` memakai `bcmath` (skala kuantitas 3, uang 2, internal 6) — bukan float untuk perhitungan stok/HPP.
- `PharmacyUnitConverter::toBase()` mendukung konversi spesifik produk & global, arah terbalik, dan rantai (mis. Box→Strip→Tablet) dengan BFS; rate <= 0 diabaikan.
- Checkout menerima `items.*.unit_id`: kuantitas dikonversi ke satuan dasar produk; hasil harus bulat satuan dasar.
- Batasan: `products.current_stock` tetap integer (bigint) untuk kompatibilitas POS retail; kuantitas batch decimal(15,3), namun mutasi yang menyentuh `current_stock` wajib bilangan bulat satuan dasar.

## Retur penjualan

- `Retur::applyReturn()` (idempoten via `completed_at`) memulihkan batch asal memakai `order_item_batches` bila ada; kuantitas kumulatif retur dibatasi validasi existing `Retur::assertCumulativeQty()`.
- Jika `disposition` bukan `sellable` (quarantine/damaged/destroyed) atau batch sudah expired, kuantitas masuk `quantity_quarantined` — tidak pernah otomatis sellable.
- `return_item_batches` menyimpan jejak batch, qty, HPP, dan disposition; API menerima `items.*.batches[]` atau `items.*.batch_id` + `disposition`; total qty batch harus sama dengan qty retur.
- Pembatalan order (`Order::reverseOrderCancel`) juga memulihkan batch lewat `order_item_batches`.

## Split bill

- `CheckoutService::splitBill()` memindahkan alokasi batch + `cogs_total` secara proporsional/exact ke item order anak; sisa alokasi tetap di induk; total COGS kedua order tidak berubah.

## Transfer batch antar outlet/warehouse

- `stock_transfer_items.batch_id` opsional; `PharmacyBatchTransferService::moveItem()` dipanggil saat transfer diterima (API & web).
- Batch asal harus active, belum expired, stok cukup; quantity dipindah ke batch dengan nomor/expiry yang sama di outlet tujuan (dibuat bila belum ada); ledger `transfer_out` dan `transfer_in` ditulis dengan idempotency key.
- `products.current_stock` tidak berubah karena hanya perpindahan fisik antar outlet; UI transfer menampilkan pilihan batch per produk.

## Peringatan kedaluwarsa

- Ambang default `180,90,60,30,7` hari, dapat dikonfigurasi lewat `system_settings` key `pharmacy_expiry_thresholds` (CSV/JSON; bisa per outlet).
- Command: `php artisan pharmacy:expiry-alerts [--outlet=ID] [--json]` (terjadwal harian 06:05 di `routes/console.php`).
- `PharmacyFinanceService::nearExpiry()` menyajikan bucket per ambang; `expiredLoss()` menghitung nilai batch expired.
