# COMPOUNDING / RACIKAN WORKFLOW — Pharma POS v1.0

Implementasi: `App\Services\Pharmacy\CompoundingService`, model `CompoundingPreparation/Ingredient/Consumption`, API `/api/v1/pharmacy/compounding*`, Web `/app/pharmacy/compounding`.

## Jenis sediaan
`puyer`, `kapsul`, `salep`, `krim`, `sirup`, `lainnya` (validasi whitelist; dapat diperluas di `CompoundingService::TYPES`).

## Alur

1. **Create (draft)** — `CompoundingService::create()`:
   - Wajib terhubung `prescription_id` pada outlet yang sama; resep rejected/cancelled ditolak.
   - Minimal 1 bahan; produk bahan harus tersedia di outlet; kuantitas dikonversi ke satuan dasar via `PharmacyUnitConverter` (mendukung mis. 0.5 botol = 50 mL) dan harus bulat satuan dasar.
   - Biaya dihitung dari estimasi FEFO batch (tanpa mengurangi stok): `ingredient_cost`, `packaging_cost`, `service_fee`, `total_cost`, `price`.
   - Idempoten via `idempotency_key` unik (retry mengembalikan racikan yang sama, tidak membuat duplikat).
2. **Verify** — permission `verify-compounding` (apoteker/owner); draft → verified; `verified_by`, `verified_at` dicatat.
3. **Dispense (serahkan)** — permission `dispense-compounding`:
   - Wajib status `verified`; resep harus berstatus `verified`/`partially_dispensed` (tidak bisa membypass resep draft).
   - Transaksi DB mengunci preparation. Jika sudah `dispensed`, retry mengembalikan data yang sama **tanpa konsumsi ulang**.
   - Tiap bahan dialokasikan FEFO (`allocateFefo`) dengan ledger idempotency `compound:{prepId}:batch:{batchId}`; `compounding_consumptions` unik per `(preparation, batch)`; stok produk dikurangi sekali; `stock_movements` type `out` reference `compounding`.
   - `ingredient_cost`, `total_cost`, `price` difinalkan dari batch aktual; status → `dispensed`, `dispensed_at`, `dispensed_by`.
4. **Label** — `labelData()` mengembalikan nomor racikan, nama, jenis, qty, pasien, dokter, daftar bahan, waktu serah, outlet (untuk cetak label oleh klien/UI).
5. **Authorisasi** — kasir tanpa permission verifikasi/serahkan mendapat 403.

## Integritas stok
- Retry create dengan key sama → tidak dobel.
- Retry dispense → tidak konsumsi dua kali (status check + transaksi + unique consumption + ledger idempotency).
- Jika stok bahan kurang/expired/quarantined, dispense gagal total (rollback), tidak ada bahan yang terlanjur terpotong.
