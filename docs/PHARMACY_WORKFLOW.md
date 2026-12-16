# PHARMACY WORKFLOW — Pharma POS v1.0

## Master data obat
- API: `POST/PUT /api/v1/pharmacy/medicines`; Web: `/app/pharmacy/medicines`.
- Field farmasi: nama generik, kandungan aktif, kekuatan, bentuk sediaan, pabrikan, nomor registrasi, instruksi penyimpanan, klasifikasi (`bebas`, `bebas_terbatas`, `keras`, `narkotika`, `psikotropika`, `prekursor`, `vitamin`, `suplemen`, `alat_kesehatan`, `lainnya`), satuan beli/jual, pajak.
- Kelas `keras`, `narkotika`, `psikotropika`, `prekursor` otomatis `requires_prescription = true`; `batch_tracked` default true di API/UI farmasi.
- Produk dengan kelas wajib resep **tidak bisa dijual** lewat checkout tanpa resep terverifikasi.

## Pengadaan & penerimaan barang
1. Buat PO (existing `purchase_orders`, status `draft` → `ordered`).
2. Terima barang: `POST /api/v1/pharmacy/purchase-orders/{po}/receipts` dengan `items[]` berisi `purchase_order_item_id`, `quantity`, `batch_number`, `expiry_date`, `unit_cost` opsional. Atau terima batch langsung via `/api/v1/pharmacy/batches` / UI Batch.
3. Service `PurchaseReceivingService::receive()`:
   - Mengunci PO; menolak PO cancelled/draft; menolak over-receive terhadap sisa PO; menolak batch expired.
   - Membuat `purchase_receipts` + `purchase_receipt_items`, memanggil `BatchInventoryService::receiveBatch()` (stok, movement, ledger, harga pokok produk terbaru) secara atomik.
   - Status PO menjadi `partially_received` atau `received` bila seluruh item terpenuhi; event model existing memposting jurnal PO saat `received`.
   - Idempoten via `idempotency_key` (retry mengembalikan receipt yang sama, stok tidak berubah).
4. Retur supplier existing (`SupplierReturn`) tetap tersedia; untuk farmasi, retur memakai alur existing dan sebaiknya kombinasikan dengan write-off/penyesuaian batch melalui API batch.

## Penjualan (POS/checkout)
- Endpoint existing `POST /api/v1/orders` (token Sanctum) atau `CheckoutService` (web POS).
- Field baru opsional: `prescription_id`, `items.*.prescription_item_id`, `items.*.unit_id`.
- Alur `CheckoutService`:
  1. Validasi produk, harga server, stok produk, konversi satuan.
  2. Bila produk wajib resep: `PrescriptionService::resolveForCheckout()` mengunci resep & item, memeriksa outlet, status `verified`/`partially_dispensed`, masa berlaku (setting `pharmacy_prescription_validity_days`, default 0 = nonaktif), sisa qty.
  3. Promo/diskon/pajak existing dihitung.
  4. Order + item dibuat; untuk produk batch-managed, `BatchInventoryService::allocateFefo()` mengalokasikan batch, menulis `order_item_batches`, `inventory_ledgers`, `stock_movements`, dan `order_items.cogs_total` (HPP batch aktual).
  5. Untuk resep: menulis `prescription_dispensings`, menambah `quantity_dispensed`, mengubah status resep `partially_dispensed`/`dispensed`.
  6. Idempotensi checkout `client_uuid` existing tetap mencegah order/stok ganda.
- Pembayaran: tunai/transfer/QRIS/split payment memakai modul payment existing. Gateway eksternal tidak disimulasikan; kredensial nyata tetap diperlukan untuk verifikasi callback.

## Retur penjualan
- Existing `POST /api/v1/returns` + `POST /api/v1/returns/{id}/approve` (atau web `/app/sales/returns`).
- API menerima `items.*.disposition` dan `items.*.batches[]`/`batch_id`; validasi batch harus milik outlet & produk transaksi; total qty batch = qty retur.
- Saat approve (`status=completed`), `Retur::applyReturn()` memulihkan batch asal; sellable hanya jika batch active & belum expired; damaged/quarantine masuk `quantity_quarantined`. Jurnal retur memakai HPP batch (`return_item_batches`).

## Retur supplier (batch-aware)
- API `GET/POST /api/v1/pharmacy/supplier-returns` + `POST /api/v1/pharmacy/supplier-returns/{id}/receive`; Web `/app/sales/supplier-returns/baru` kini menampilkan pilihan batch per baris.
- Item retur dapat menyertakan `batch_id`; saat diterima, `SupplierReturn::markReceived()` mengurangi stok batch via `BatchInventoryService::adjustBatch()` (ledger type `supplier_return`, stock movement) dan menolak jika stok batch tidak cukup. Item tanpa `batch_id` tetap memakai jalur legacy.
- UI batch select terisi dari batch active/non-expired outlet terkait; backend tetap memvalidasi outlet + produk + kuantitas.

## POS Farmasi (web)
- `/app/pharmacy/pos`: katalog obat tersedia (stok batch FEFO), panel resep terverifikasi (item sisa bisa dimasukkan ke keranjang dengan `prescription_item_id`), keranjang, pembayaran, dan riwayat transaksi hari ini.
- Submit ke `POST /app/pharmacy/pos/checkout` → `CheckoutService` (gate resep, FEFO, COGS batch, idempotensi `client_uuid`) → struk `/app/orders/{id}/receipt`.
- Obat wajib resep hanya bisa ditambahkan lewat panel resep; tanpa resep server menolak.

## Dokumen resep
- Unggah dari halaman resep (form multipart) atau API; file disimpan privat di `pharmacy/prescriptions/{outlet}/{random}.{ext}`, metadata `document_original_name`, `document_uploaded_at`.
- Unduh hanya oleh user `view-farmasi` dengan akses outlet yang sama; file lama dihapus saat upload pengganti.

## Pelaporan & ekspor
- `/app/pharmacy/reports` menampilkan keuangan, obat terlaris, slow/dead stock, expiry, dan rekap obat terkontrol.
- Export PDF/Excel: `/app/pharmacy/export/{finance|expiry|inventory|controlled|branches}/{pdf|xlsx}`.
- Laporan obat terkontrol (`PharmacyRegulatoryService`) menggabungkan penerimaan batch, penyerahan resep + batch, stok tersedia/karantina; ini alat operasional, bukan pelaporan resmi SATUSEHAT/BPOM.

## Pelaporan & keuangan
- API `/api/v1/pharmacy/reports/*`: dashboard, finance, inventory, expiry, best-sellers, break-even, branches.
- Web `/app/pharmacy/finance`.
- Perhitungan HPP memakai snapshot batch (`order_items.cogs_total` / `order_item_batches`), bukan harga beli terbaru.
- Lihat `docs/FINANCIAL_LOGIC.md`.
