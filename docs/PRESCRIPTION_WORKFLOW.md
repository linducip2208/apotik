# PRESCRIPTION WORKFLOW — Pharma POS v1.0

Implementasi: `App\Models\Prescription`, `PrescriptionItem`, `PrescriptionDispensing`; `App\Services\Pharmacy\PrescriptionService`; API `/api/v1/pharmacy/prescriptions*`; Web `/app/pharmacy/prescriptions`.

## Alur status

```
draft ──verify (permission verify-prescription)──> verified
  │                                                   │
  ├─reject──> rejected                                ├─checkout qty parsial──> partially_dispensed
  └─cancel──> cancelled                               └─checkout qty penuh────> dispensed
```

## Pembuatan
- Field minimum: outlet, nama pasien, umur/JK opsional, telepon opsional, dokter penulis, SIP/STR opsional, tanggal resep (tidak boleh masa depan), item obat (`product_id`, qty wajib bulat > 0, dosis/frekuensi/durasi/instruksi opsional, refill opsional).
- Data pasien diminimalkan (tidak menyimpan NIK/rekam medis lengkap); dokumen resep `document_path` opsional.
- Idempoten via `idempotency_key` unik (retry mengembalikan resep yang sama; key lintas outlet ditolak).

## Verifikasi & otorisasi
- Hanya user dengan permission `verify-prescription` (atau owner) yang dapat verify/reject — kasir biasa mendapat 403 (`AuthorizationException`).
- `verified_by` dan `verified_at` dicatat; hanya resep `draft` yang dapat diverifikasi/ditolak.
- Resep `rejected`/`cancelled` tidak dapat dipakai checkout.

## Penyerahan (dispensing)
- Dilakukan atomik di `CheckoutService` saat order berisi obat wajib resep:
  - `prescription_id` + `items.*.prescription_item_id` (atau inferensi bila 1 item resep cocok produk).
  - Wajib status `verified`/`partially_dispensed`; outlet resep = outlet order.
  - Qty tidak boleh melebihi `quantity_prescribed - quantity_dispensed`.
  - Masa berlaku opsional via setting `pharmacy_prescription_validity_days` (0 = nonaktif).
  - Setiap penyerahan membuat baris `prescription_dispensings` dengan `order_id`, `order_item_id`, `dispensed_by`, qty, waktu.
  - Mendukung **partial fulfillment**: sisa qty dapat diserahkan pada transaksi berikutnya hingga lunas; status berubah otomatis.
  - Pengurangan stok mengikuti FEFO batch dan batch traceability tercatat di `order_item_batches`.

## Refill
- `refill_allowed` + `refill_count` (jumlah pengulangan yang diizinkan dokter) menentukan total kuantitas sah: `quantity_prescribed × (1 + refill_count)`; jika `refill_allowed=false`, `refill_count` diabaikan.
- Penyerahan berulang memakai checkout resep yang sama selama sisa kuantitas sah > 0; `prescription_items.refill_used` mencatat siklus refill yang sudah dimasuki (penuh pertama = 0, ulang berikutnya = 1..refill_count), dan status resep `partially_dispensed` sampai seluruh refill habis lalu `dispensed`.
- Verifikasi apoteker tetap wajib; refill tidak membuka bypass resep. Kebijakan retensi/regulasi setempat tetap tanggung jawab apotek.

## Asumsi regulasi
- Sistem menerapkan aturan teknis (wajib resep untuk obat keras/narkotika/psikotropika/prekursor, pemisahan verifikasi apoteker dari kasir, dokumentasi penyerahan). Sistem **bukan** sertifikasi regulasi; kepatuhan akhir (mis. pelaporan narkotika/psikotropika ke otoritas, resep elektronik SATUSEHAT) memerlukan integrasi & verifikasi regulator/legal.
