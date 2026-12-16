# SECURITY AUDIT — Pharma POS v1.0

Tanggal: 2026-12-15. Lingkup: perubahan farmasi + jalur terkait (checkout, retur, batal order, split bill, jurnal, API/Web farmasi). Audit ini adalah review kode & test lokal, bukan pentest eksternal.

## Temuan & mitigasi

| Area | Temuan | Status / Bukti |
|---|---|---|
| Isolasi outlet/tenant | Endpoint farmasi baru harus menolak outlet asing di collection, store, aksi, route binding | Diverifikasi `PharmacyApiTest`: 403 untuk `outlet_id` asing pada medicines/batches/prescriptions/compounding/reports; 403/404 untuk resource outlet asing; list hanya outlet accessible |
| IDOR | Akses resep/racikan/batch/receipt via ID outlet lain | Global scope `HasOutletScope` + cek eksplisit di controller; diuji untuk prescriptions, compounding, batches, purchase receipts |
| Otorisasi peran | Kasir tidak boleh verifikasi resep/racikan | `PrescriptionService::verify/reject` dan `CompoundingService::verify/dispense` cek permission `verify-*`/`dispense-*`; diuji API & service (403/AuthorizationException) |
| Mass assignment | Model baru memakai `$fillable` eksplisit; controller memvalidasi field | Review model & `validate()`; field sensitif (status, verified_by, quantity_dispensed, cogs_total) tidak diambil dari input user (di-set service) |
| Stok negatif/oversell | Penjualan bersamaan batch terakhir | Transaksi DB + `lockForUpdate`, cek ulang di dalam kunci; diuji oversell berurutan; **uji paralel MySQL nyata BELUM dijalankan (BLOCKED environment)** |
| Batch expired/quarantine | Batch non-sellable tidak boleh terjual | Query FEFO filter `status=active`, `expiry_date >= today`; cek ulang dalam kunci; diuji (expired, kuarantina, recall, expiry saat transaksi) |
| Retur obat expired | Retur tidak boleh otomatis sellable | `restoreReturnQuantity` cek disposition + status + expiry → `quantity_quarantined`; diuji |
| idempotensi | Retry checkout/penerimaan/racikan/prescription/penyesuaian | `client_uuid` existing; `idempotency_key` unik di receipts/prescriptions/compounding/ledger; diuji |
| SQL injection | Semua query memakai Eloquent/parameter binding; filter search pakai binding `%?%` | Review kode; tidak ada raw SQL dengan input user (selectRaw statis) |
| XSS | Blade escape default; input tidak di-`{!! !!}` pada view farmasi | Review view `resources/views/app/pharmacy/*` |
| CSRF | Form web `/app/pharmacy/*` memakai `@csrf` dan middleware web existing | Review view + route web |
| File upload dokumen resep | Dokumen resep diunggah ke **disk privat `local`** (bukan public), nama file diacak, whitelist PDF/JPG/JPEG/PNG, max 5 MB, `Content-Disposition: attachment` + `X-Content-Type-Options: nosniff` saat unduh; akses unduh wajib login + permission farmasi + outlet yang sama | Diverifikasi `PharmacyExtensionsTest`: file tidak ada di disk public, ekstensi berbahaya 422, outlet lain 403/404, upload API/web & download API/web |
| Supplier return batch | Batch retur supplier divalidasi milik outlet & produk yang sama; pengurangan stok atomik; stok batch kurang → 422, status tetap draft | Diverifikasi `PharmacyExtensionsTest` |
| Secret management | Tidak ada credential/secret baru di source; memakai config existing | Review diff |
| API token | Memakai Sanctum existing + ability existing; tidak membuat bypass | Route di dalam group `auth:api` existing |
| Sensitive data | Data pasien diminimalkan (nama, umur, JK, telepon opsional; tanpa NIK/rekam medis) | Review migrasi & validasi; dokumen resep belum diimplementasikan upload-nya |
| Rate limiting | Throttle `120,1` group auth existing; login `10,1` existing | `routes/api.php` |

## Catatan / rekomendasi
- Upload dokumen resep (bila diaktifkan) harus memakai validasi MIME/ukuran, penyimpanan privat, dan otorisasi unduhan — belum dibuat.
- Kontrol akses berbasis branch/outlet sudah diuji; database-per-tenant SaaS tidak ada di codebase (BLOCKED keputusan arsitektur).
- Perlu pentest independen & uji konkurensi MySQL sebelum klaim produksi komersial.
- Tidak ada kredensial gateway pembayaran nyata di repo; callback tidak disimulasikan.
