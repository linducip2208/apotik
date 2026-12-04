# Audit Migrasi Tillora 100% — peta cakupan /app vs Filament

Tanggal: 2026-12-04. Target: satu UI (Tillora `/app`); Filament dinonaktifkan
setelah seluruh CRUD punya pengganti fungsional.

Legenda status:
- DONE(/app) — kelola penuh di Tillora (list + create + edit + delete + guard).
- READ(/app) — halaman baca di Tillora, aksi tulis masih Filament.
- FILAMENT — hanya ada di Filament.

## Sudah DONE di Tillora

| Modul | Rute /app | Catatan |
|---|---|---|
| Identitas brand | /app/website/brand | + checklist buyer |
| Pengaturan website + landing | /app/website/site | termasuk 5 section + 4 angka |
| Halaman CMS | /app/website/pages | CRUD + slug otomatis |
| Artikel CMS + kategori | /app/website/articles | CRUD + kategori |
| Banner | /app/website/banners | CRUD + jadwal tayang |
| Menu + item | /app/website/menus | CRUD + bertingkat |
| Pustaka media | /app/website/media | upload + hapus aman |
| Status lisensi | /app/website/license | + nonaktifkan + audit |
| Blog + kategori blog | /app/blog-posts, /app/website/blog/* | CRUD + upload gambar |
| Master data | /app/master/* | kategori, brand, satuan, pembayaran |
| Produk | /app/product-edit (+ create ada) | tanpa hapus (via Filament) |
| Pelanggan | /app/customer-edit (+ create ada) | + hapus berproteksi |
| Supplier | /app/supplier-form (baru+ubah) | + hapus berproteksi |
| Users & tim | /app/team/users, /app/team/roles | CRUD user, matriks permission |
| Nav per role + gate halaman/aksi | — | pagePermissions + need() |
| Redirect /admin→/app + logout | middleware + rute | peta eksplisit + fallback /app |
| Finance CRUD | /app/finance/* | akun, jurnal, biaya, anggaran, kurs, aset, deposit, cicilan |
| Supply CRUD | /app/supply/* | PR, kontrak, rating, konsinyasi, bahan, assembly, bin, serial, konversi |
| Promo CRUD | /app/promo/* | diskon, grosir, kupon, bundling, varian, tier, reward |
| Ops CRUD | /app/ops/* | absensi, provider, outlet, grup; karyawan via Teams |

## Redirect /admin → /app (single UI, v1.9.0)

Semua GET `/admin/*` dialihkan (`RedirectAdminToTillora`, global, setelah
`RequirePair`): resource populer punya peta eksplisit (products→products-list,
orders→sales-list, users→team/users, cms-pages→website/pages, ...), sisanya
→ `/app`. `/admin/login`→`/login`, `?panel=1`→`/app` (tanpa pengecualian).
Hanya GET/HEAD yang dialihkan; POST (logout, unduhan) tetap lolos.
URL lama receipt & image-progress hidup sebagai redirect kompatibel.

## Masih READ-only di /app (tulis via Filament)

Sudah DONE (v2.0.0) dan keluar dari daftar ini: accounts, journals,
expenses, budgets, kurs, assets, deposits, installments, PR, contracts,
ratings, consignments, raw-materials, assembly, bins, serials, conversions,
discounts, volumes, coupons, bundles, variants, tiers, rewards, attendances,
providers, stores, customer-groups (+ master data, produk, pelanggan,
supplier, users/tim, CMS, blog — batch sebelumnya).

Sisa READ-only: products-list (hapus; stok via opname), product-details
(kecuali Ubah), product-pricing (daftar harga jual), product-categories
(lihat; CRUD di master), suppliers-list/details (lihat; ubah via form),
customers-list/details (lihat), purchase-orders/details (terima/retur),
returns, held-carts, marketplace-orders (sinkron webhook), bank-statements
(impor + rekonsiliasi otomatis), notifications (tandai baca), audit-logs,
shifts, cash, registers, reports-*, business/store/sales-overview.

## Aturan main tiap batch migrasi

1. Satu controller-metode + validasi + `need('...')` (lihat/matikan: view-*, buat: create-*, ubah: edit-*, hapus: delete-*).
2. Guard relasi: tolak hapus bila dipakai (dengan pesan jumlah).
3. Form Tillora: `extends('app.layout')`, page-header + breadcrumb, alert-strip, card/table standar.
4. Test: guest→login, tanpa hak→403, CRUD happy path, guard relasi, slug otomatis bila ada.
5. Nav: tambah link di grup yang sudah ada (jangan bikin grup baru kecuali modul baru).
6. CHANGELOG + user guide ikut diperbarui per batch.
