# DATABASE SCHEMA — Pharma POS v1.0

Migrasi: `database/migrations/2026_12_15_000001_create_pharmacy_core_tables.php`
(dijalankan bersih pada SQLite fresh; MySQL memakai tipe yang sama).

## Kolom baru pada tabel existing

### products
| Kolom | Tipe | Keterangan |
|---|---|---|
| generic_name | string nullable | nama generik |
| active_ingredients | text nullable | kandungan aktif |
| strength | string(100) nullable | kekuatan (mis. 500 mg) |
| dosage_form | string(100) nullable | bentuk sediaan |
| manufacturer | string nullable | pabrikan |
| registration_number | string(100) nullable | nomor izin edar/registrasi |
| storage_instructions | text nullable | instruksi penyimpanan |
| prescription_class | string(40) default `bebas` | bebas, bebas_terbatas, keras, narkotika, psikotropika, prekursor, vitamin, suplemen, alat_kesehatan, lainnya |
| requires_prescription | boolean default false | otomatis true untuk kelas keras/narkotika/psikotropika/prekursor (service) |
| batch_tracked | boolean default false | produk wajib batch/FEFO (di API/UI farmasi default true) |
| purchase_unit_id / selling_unit_id | FK units nullable | satuan beli/jual |
| taxable | boolean default true | konfigurasi pajak |
| tax_rate | decimal(5,2) nullable | tarif pajak produk |

### orders
- `prescription_id` FK `prescriptions.id` nullable (nullOnDelete).

### order_items
- `prescription_item_id` FK `prescription_items.id` nullable.
- `cogs_total` decimal(15,2) default 0 — snapshot HPP batch per baris.

### stock_movements
- `batch_id` FK `product_batches.id` nullable.
- `unit_cost` decimal(15,2) nullable.

### return_items
- `disposition` string(30) default `sellable` (sellable/quarantine/damaged/destroyed).
- `disposition_notes` text nullable.

### stock_transfer_items
- `batch_id` FK `product_batches.id` nullable (migrasi `2026_12_15_000003_*`). Jika diisi, transfer memindahkan batch antar outlet + ledger `transfer_out/transfer_in`, total `products.current_stock` tetap.

### supplier_return_items
- `batch_id` FK `product_batches.id` nullable; `disposition` default `return_to_supplier`.

### permissions
- 8 permission group `farmasi` di-insert idempotent oleh migrasi (jika tabel ada).

## Tabel baru

### product_batches
`id, outlet_id FK, product_id FK, batch_number, expiry_date, received_date, supplier_id FK nullable, purchase_order_item_id FK nullable, unit_cost decimal(15,2), selling_price decimal(15,2) nullable, quantity_received decimal(15,3), quantity_available decimal(15,3), quantity_quarantined decimal(15,3), status (active|quarantined|recalled|expired|damaged|depleted), status_reason, created_by FK nullable, timestamps, softDeletes`
Index: unique `(outlet_id, product_id, batch_number, expiry_date)`; `(outlet_id, product_id, status, expiry_date)` FEFO; `(outlet_id, expiry_date)` expiry.

### prescriptions
`id, prescription_number unique, outlet_id FK, customer_id FK nullable, patient_name, patient_age, patient_gender, patient_phone, practitioner_name, practitioner_license_number, prescribed_date, status (draft|verified|partially_dispensed|dispensed|rejected|cancelled), verified_by FK nullable, verified_at, created_by FK, document_path nullable, notes, idempotency_key unique nullable, timestamps, softDeletes`
Index: `(outlet_id, status)`.

### prescription_items
`id, prescription_id FK cascade, product_id FK, medicine_name, strength, dosage, frequency, duration, quantity_prescribed decimal(15,3), quantity_dispensed decimal(15,3) default 0, refill_allowed bool, refill_count, instructions, timestamps`.

### prescription_dispensings
`id, prescription_id FK, prescription_item_id FK, order_id FK nullable, order_item_id FK nullable, dispensed_by FK users, quantity decimal(15,3), dispensed_at, notes, timestamps`.

### compounding_preparations
`id, preparation_number unique, outlet_id FK, prescription_id FK restrict, customer_id FK nullable, preparation_type, name, quantity decimal(15,3), unit_label, packaging_cost, service_fee, ingredient_cost, total_cost, price, status (draft|verified|dispensed|cancelled), requested_by FK, verified_by FK nullable, verified_at, dispensed_at, dispensed_by FK nullable, idempotency_key unique nullable, notes, timestamps, softDeletes`.

### compounding_ingredients
`id, compounding_preparation_id FK cascade, product_id FK, unit_id FK nullable, quantity decimal(15,3), base_quantity decimal(15,3), unit_cost decimal(15,2), subtotal decimal(15,2), timestamps`.

### compounding_consumptions
`id, compounding_preparation_id FK cascade, product_id FK, batch_id FK, quantity decimal(15,3), unit_cost decimal(15,2), total_cost decimal(15,2), timestamps`
Unique: `(compounding_preparation_id, batch_id)` — mencegah konsumsi batch ganda.

### order_item_batches
`id, order_item_id FK cascade, batch_id FK restrict, quantity decimal(15,3), unit_cost decimal(15,2), total_cost decimal(15,2), timestamps`.

### inventory_ledgers
`id, outlet_id FK, product_id FK, batch_id FK nullable, type, quantity_in decimal(15,3), quantity_out decimal(15,3), balance_after decimal(15,3), unit_cost decimal(15,2), reference_type, reference_id, idempotency_key unique nullable, user_id FK nullable, notes, timestamps`
Index: `(outlet_id, product_id, batch_id)`, `(reference_type, reference_id)`.

### purchase_receipts
`id, receipt_number unique, purchase_order_id FK cascade, outlet_id FK, user_id FK, received_date, idempotency_key unique nullable, notes, timestamps`.

### purchase_receipt_items
`id, purchase_receipt_id FK cascade, purchase_order_item_id FK restrict, product_id FK restrict, batch_id FK restrict, quantity decimal(15,3), unit_price decimal(15,2), timestamps`.

### return_item_batches
`id, return_item_id FK cascade, batch_id FK restrict, quantity decimal(15,3), unit_cost decimal(15,2), disposition, timestamps`.

## Relasi utama
- Product 1—N ProductBatch; ProductBatch 1—N InventoryLedger/OrderItemBatch/CompoundingConsumption.
- Prescription 1—N PrescriptionItem, PrescriptionDispensing; Order N—1 Prescription (opsional).
- OrderItem 1—N OrderItemBatch; Order 1—N Order (split via parent_order_id).
- ReturnItem 1—N ReturnItemBatch.
- PurchaseOrder 1—N PurchaseReceipt 1—N PurchaseReceiptItem 1—1 ProductBatch.

## Catatan migrasi produksi
- Jalankan `php artisan migrate --force` setelah backup; migrasi hanya menambah kolom/tabel (tidak menghapus data existing).
- Rollback tersedia di `down()` tetapi menghapus tabel farmasi — jangan rollback di produksi tanpa backup.
