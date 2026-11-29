# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan
[Semantic Versioning](https://semver.org/lang/id/).

## [1.0.0] - 2026-11-29

Rilis pertama yang dikemas untuk distribusi komersial (source code / whitelabel),
self-hosted per domain dengan License v3.

### Fitur

- POS kasir web: katalog, barcode, keranjang, tahan transaksi, pembayaran,
  kembalian, struk, dan mode offline (service worker + antrean sync).
- Multi-outlet dengan scope data per outlet.
- Inventori: stok, mutasi, stock opname, transfer antar outlet, alert stok minimum.
- Pembelian: purchase order, penerimaan, hutang supplier, auto-PO terjadwal.
- Akuntansi: jurnal, laba rugi, neraca, tutup hari, buku besar.
- CRM & loyalitas: pelanggan, grup, poin, tier, reward, deposit.
- Laporan penjualan, stok, keuangan, komisi, pembatalan, piutang.
- Panel admin Filament + dashboard retail `/app`.
- API v1 untuk aplikasi kasir Flutter (auth, produk, order, shift, laporan).
- PWA: manifest, service worker, prompt install, banner offline, toast update.
- 17 command artisan dan 14 job terjadwal (backup, reminder, expiry, SEO).

### Keamanan

- License v3: payload RSA-signed, lock AES-256-GCM per domain, heartbeat 24 jam,
  grace 7 hari.
- Gate lisensi untuk web **dan** API; webhook pembayaran tetap diizinkan agar
  status pembayaran tidak menggantung.
- CSRF aktif untuk checkout POS; endpoint AJAX POS wajib login + throttle.
- Demo account otomatis nonaktif di produksi (`pos:disable-demo-accounts`).

### Perbaikan

- Donut chart tidak lagi lonjong: canvas dikunci rasio 1:1 (dashboard & laporan).
- Grafik "Top 10 Produk" tidak lagi memakai wadah donut.
- Tes kedaluwarsa diperbaiki; suite menjadi 191 test / 636 assertion, semua lulus.
- PWA dapat dipasang dari dashboard `/app` (manifest + meta iOS + theme-color).
- Nginx: `no-cache` untuk `/sw.js` dan `/manifest.json`, immutable untuk `/build/`.
- CSS dashboard memakai `?v=<mtime>` sehingga perubahan tampilan langsung terlihat.

### Operasional

- `php artisan license:status` untuk cek domain, masa aktif, heartbeat, sisa grace.
- `DEPLOYMENT.md` bagian 13: prosedur update, rollback, dan khusus PWA.
- `VERSION` + `CHANGELOG.md` sebagai acuan rilis.
