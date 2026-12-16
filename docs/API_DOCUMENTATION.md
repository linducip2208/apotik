# API DOCUMENTATION — Pharma POS v1.0

Base URL: `{APP_URL}/api/v1`
Auth: existing Sanctum `POST /login` → Bearer token; semua endpoint di bawah berada di group `auth:api` + `throttle:120,1` + gate lisensi existing.
Format list: `{ "data": [...], "meta": {current_page,last_page,per_page,total} }`; sukses tunggal `{ "data": {...} }`; error validasi `422 {message, errors}`; tanpa akses `403`; data outlet asing pada route binding dapat `404` (scope) atau `403` (aksi/collection).

## Permission (group `farmasi`)
`view-farmasi`, `create-farmasi`, `edit-farmasi`, `delete-farmasi`, `verify-prescription`, `dispense-prescription`, `verify-compounding`, `dispense-compounding`. Owner/superadmin `*` melewati semua. Role `apoteker` disediakan di `RolePermissionSeeder`.

## Catalog & Batch

| Method | Path | Permission | Keterangan |
|---|---|---|---|
| GET | `/pharmacy/medicines` | view-farmasi | filter `search` (nama/generik/kandungan/sku/barcode), `prescription_class`, `requires_prescription`, `batch_tracked`, `outlet_id`, `per_page` |
| POST | `/pharmacy/medicines` | create-farmasi | buat obat; `outlet_id` harus accessible; kelas keras+ → `requires_prescription=true`; default `batch_tracked=true` |
| GET | `/pharmacy/medicines/{product}` | view-farmasi | detail + batch sellable; produk outlet asing 403/404 |
| PATCH/PUT/POST | `/pharmacy/medicines/{product}` | edit-farmasi | update field farmasi |
| GET | `/pharmacy/batches` | view-farmasi | filter `outlet_id`, `product_id`, `status`, `expiring_days`, `search`; hanya outlet accessible |
| POST | `/pharmacy/batches` | create-farmasi | terima batch manual: `outlet_id, product_id, batch_number, expiry_date, quantity, unit_cost`, opsional `selling_price, supplier_id, idempotency_key, notes` |
| GET | `/pharmacy/batches/{batch}` | view-farmasi | detail + 50 ledger terakhir |
| POST | `/pharmacy/batches/{batch}/adjust` | edit-farmasi | `quantity` (+/- bulat), `type`, `reason`, `idempotency_key`; menolak stok negatif |
| POST | `/pharmacy/batches/{batch}/status` | edit-farmasi | `status`: active/quarantined/recalled/expired/damaged, `reason` |
| GET | `/pharmacy/expiration` | view-farmasi | bucket ambang `system_settings.pharmacy_expiry_thresholds` (default 180/90/60/30/7) |

## Prescriptions

| Method | Path | Permission | Keterangan |
|---|---|---|---|
| GET | `/pharmacy/prescriptions` | view-farmasi | filter `status`, `outlet_id`, `search` |
| POST | `/pharmacy/prescriptions` | create-farmasi | `outlet_id, patient_name, practitioner_name, prescribed_date?, idempotency_key?, items[].{product_id, quantity_prescribed, dosage?, frequency?, duration?, ...}` → draft |
| GET | `/pharmacy/prescriptions/{prescription}` | view-farmasi + outlet | detail item, dispensing, verifier |
| POST | `/pharmacy/prescriptions/{prescription}/document` | create/edit-farmasi + outlet | multipart `document` PDF/JPG/JPEG/PNG max 5 MB, disimpan di disk privat `local`; mengganti file lama |
| GET | `/pharmacy/prescriptions/{prescription}/document` | view-farmasi + outlet | download attachment dokumen resep; 404 bila belum ada; file tidak pernah dipublikasikan |
| POST | `/pharmacy/prescriptions/{prescription}/verify` | verify-prescription | draft → verified |
| — | (refill) | — | `prescription_items.refill_allowed=true` + `refill_count=N` memberi total kuantitas sah `quantity_prescribed × (1 + refill_count)`; penyerahan berulang tercatat di `quantity_dispensed` & `refill_used`; item tanpa refill hanya `quantity_prescribed`. |
| POST | `/pharmacy/prescriptions/{prescription}/reject` | verify-prescription | `reason` wajib; draft → rejected |
| POST | `/pharmacy/prescriptions/{prescription}/cancel` | edit-farmasi / verify-prescription | batalkan sebelum diserahkan |

## Compounding

| Method | Path | Permission | Keterangan |
|---|---|---|---|
| GET | `/pharmacy/compounding` | view-farmasi | filter `outlet_id`, `status` |
| POST | `/pharmacy/compounding` | create-farmasi | `outlet_id, prescription_id, name, preparation_type, quantity?, packaging_cost?, service_fee?, idempotency_key?, ingredients[].{product_id, unit_id?, quantity}` → draft; estimasi biaya FEFO |
| GET | `/pharmacy/compounding/{preparation}` | view-farmasi + outlet | detail bahan, konsumsi batch, resep |
| POST | `/pharmacy/compounding/{preparation}/verify` | verify-compounding | draft → verified |
| POST | `/pharmacy/compounding/{preparation}/dispense` | dispense-compounding | konsumsi bahan FEFO sekali; idempoten; response `{data, label}` |

## Procurement

| Method | Path | Permission | Keterangan |
|---|---|---|---|
| GET | `/pharmacy/purchase-receipts` | view-pembelian | filter `purchase_order_id` |
| GET | `/pharmacy/purchase-receipts/{receipt}` | view-pembelian + outlet | detail receipt + batch |
| POST | `/pharmacy/purchase-orders/{purchaseOrder}/receipts` | edit-pembelian + outlet | `idempotency_key?, received_date?, items[].{purchase_order_item_id, quantity, batch_number, expiry_date, unit_cost?, selling_price?}`; partial/penuh; atomik; idempoten |

## Supplier Returns (batch-aware)

| Method | Path | Permission | Keterangan |
|---|---|---|---|
| GET | `/pharmacy/supplier-returns` | view-pembelian | filter `outlet_id`, `status`; hanya outlet accessible |
| POST | `/pharmacy/supplier-returns` | create-pembelian | `supplier_id, outlet_id, reason, items[].{product_id, quantity, unit_price, batch_id?}`; batch harus milik outlet & produk |
| POST | `/pharmacy/supplier-returns/{supplierReturn}/receive` | edit-pembelian + outlet | stok batch dikurangi atomik; bila `batch_id` kosong memakai jalur legacy stok produk; stok kurang → 422 & status tetap draft |

## Orders & Returns (existing, extended)

`POST /orders` — tambahan opsional:
- `prescription_id`: integer; `items[].prescription_item_id`: integer; `items[].unit_id`: integer (konversi satuan jual ke satuan dasar).
- Validasi: obat wajib resep harus punya item resep verified; qty ≤ sisa resep.
- Alokasi FEFO + snapshot `order_items.cogs_total`; `client_uuid` existing mencegah duplikasi.

`POST /stock-transfers` — tambahan opsional `items[].batch_id`: bila diisi, saat `POST /stock-transfers/{id}/receive` batch dipindahkan antar outlet (expiry/status aktif divalidasi; stok batch kurang → 422; total stok produk tidak berubah) dan ledger `transfer_out/transfer_in` tercatat.

`POST /returns` — tambahan opsional pada item:
- `items[].disposition`: `sellable|quarantine|damaged|destroyed`
- `items[].batches[].{batch_id, quantity, disposition}` atau `items[].batch_id`; total qty batch = qty retur; batch harus milik outlet & produk transaksi.
- `POST /returns/{id}/approve` memulihkan batch / karantina sesuai disposition.

## Reports

Semua endpoint `GET /pharmacy/reports/*` butuh `view-farmasi` dan param opsional `outlet_id` (harus accessible; selain itu 403), `start_date`, `end_date` (maks 366 hari), `target_profit` (break-even).

- `/reports/dashboard` — ringkasan + batch counts + near expiry + best sellers
- `/reports/finance` — summary P&L/COGS/valuation/BEP per outlet
- `/reports/inventory` — valuasi, expired loss, slow-moving 30d, dead stock 90d
- `/reports/expiry` — bucket mendekati kedaluwarsa
- `/reports/best-sellers` — 20 produk terlaris
- `/reports/break-even` — BEP + actual vs target
- `/reports/branches` — perbandingan outlet accessible
- `/reports/profitability` — profit per obat & kategori (basis baris order completed: qty, omzet, HPP batch, laba, margin)
- `/reports/controlled` — laporan obat terkontrol (narkotika/psikotropika/prekursor): penerimaan batch, penyerahan resep + batch, stok tersedia/karantina. Filter opsional `classes=narkotika,psikotropika`.

Spesifikasi mesin-baca untuk Flutter/mobile: `docs/openapi-pharmacy.yaml` (OpenAPI 3.0.3).

## Web print

`GET /app/pharmacy/compounding/{preparation}/label` — label racikan siap cetak (butuh `view-farmasi` + akses outlet). Tombol **Label** tersedia di daftar racikan setelah diverifikasi/diserahkan.

## Web exports

`GET /app/pharmacy/export/{report}/{format}` untuk `report` = `finance|expiry|inventory|controlled|branches`, `format` = `pdf|xlsx`. Parameter `outlet_id`, `start_date`, `end_date`, `target_profit` (khusus finance). Butuh `view-farmasi` dan outlet accessible.

## Contoh

```bash
TOKEN=$(curl -s -X POST "$APP_URL/api/v1/login" -H 'Content-Type: application/json' \
  -d '{"email":"apoteker@example.com","password":"secret"}' | jq -r .token)

curl -X POST "$APP_URL/api/v1/pharmacy/batches" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"outlet_id":1,"product_id":10,"batch_number":"LOT-001","expiry_date":"2027-06-30","quantity":100,"unit_cost":12000}'

curl -X POST "$APP_URL/api/v1/orders" \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"outlet_id":1,"client_uuid":"pos-001","prescription_id":5,
       "items":[{"product_id":10,"quantity":10,"prescription_item_id":8}],
       "payments":[{"payment_method_id":1,"amount":150000}]}'
```
