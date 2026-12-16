# USER MANUAL — Pharma POS v1.0 (Modul Farmasi)

## Akses menu
Login sebagai owner/apoteker (butuh permission `view-farmasi`). Menu **Farmasi** tersedia di navigasi atas dan menu mobile:
Dashboard Farmasi, POS, Katalog Obat, Inventaris, Batch & Lot, Kedaluwarsa, Pembelian/GRN, Resep, Racikan, Retur, Keuangan Farmasi, Laporan & Ekspor, Cabang, Pengaturan Farmasi, serta menu data bersama (Pelanggan, Supplier, PO, Transfer Stok, Konversi Satuan, Toko, Pengguna/Role).

## Katalog Obat
1. Buka **Farmasi → Katalog Obat**.
2. Isi form "Tambah obat": nama, nama generik, kandungan aktif, kekuatan, bentuk sediaan, klasifikasi, satuan dasar, harga pokok/jual, pabrikan, nomor izin edar, min/maks stok.
3. Centang **Batch/lot tracked (FEFO)** untuk obat yang dikelola per batch. Obat kelas keras/narkotika/psikotropika/prekursor otomatis wajib resep.
4. Klik **Simpan obat**. Gunakan tombol **Edit** pada baris untuk mengubah data.

## Batch & Lot
1. **Terima batch baru**: pilih outlet, obat, nomor batch, tanggal kedaluwarsa, jumlah (satuan dasar, bilangan bulat), harga pokok.
2. Tabel menampilkan stok tersedia, karantina, HPP, status.
3. **Kelola**:
   - *Sesuaikan stok*: isi `+/- jumlah` (mis. `-2` untuk barang rusak/penyesuaian) + alasan.
   - *Ubah status*: `quarantined`, `recalled`, `expired`, `damaged` membuat batch tidak bisa dijual; `active` mengaktifkan kembali (tidak untuk batch kedaluwarsa).
4. Penjualan selalu mengambil batch dengan kedaluwarsa terdekat (FEFO) yang aktif dan belum expired.

## Kedaluwarsa
- Halaman **Kedaluwarsa** menampilkan batch dalam ambang 180/90/60/30/7 hari (dapat diubah lewat setting `pharmacy_expiry_thresholds`).
- Batch yang sudah lewat tanggal ditandai `expired` otomatis oleh command harian `pharmacy:expiry-alerts`.

## POS Farmasi
1. Buka **Farmasi → POS Farmasi**.
2. Pilih obat dari katalog (stok batch FEFO ditampilkan) atau pilih resep terverifikasi di panel kanan lalu tambahkan item resep.
3. Atur qty di keranjang, pilih metode pembayaran, isi uang diterima, lalu **Proses pembayaran**.
4. Sistem memvalidasi stok/batch/resep di server; struk terbuka otomatis. Obat wajib resep tidak bisa ditambahkan tanpa resep terverifikasi.

## Inventaris & Pembelian
- **Inventaris** (`/app/pharmacy/inventory`): ringkasan stok batch tersedia, karantina, expired, valuasi, min/maks per produk.
- **Pembelian** (`/app/pharmacy/purchases`): pilih PO → isi qty diterima, nomor batch, expiry, harga pokok → simpan. Bisa parsial; sisa PO tetap tampil. Riwayat GRN menampilkan batch yang diterima.

## Retur Farmasi
1. Buka **Farmasi → Retur Batch → Buat retur**.
2. Pilih order sumber; sistem menampilkan produk + batch asal penjualan.
3. Isi qty dan disposisi (`Sellable`, `Karantina`, `Rusak`, `Dimusnahkan`). Barang rusak/expired tidak kembali ke stok jual.
4. Simpan (pending), lalu **Selesaikan** untuk memperbarui batch/karantina.

## Laporan, Ekspor & Pengaturan
- **Laporan & Ekspor**: filter outlet/periode, lihat laba/HPP/expiry/slow/dead stock, rekap obat terkontrol; tombol PDF/Excel untuk keuangan, kedaluwarsa, persediaan, obat terkontrol, cabang.
- **Cabang**: perbandingan omzet, HPP, laba, biaya, laba bersih, valuasi stok antar outlet yang dapat diakses.
- **Pengaturan Farmasi**: ubah ambang expiry (contoh `180,90,60,30,7`) dan masa berlaku resep (0 = tanpa batas); hanya user dengan izin edit farmasi.
- **Dokumen resep**: pada daftar resep, buka **Dokumen → Unggah** (PDF/JPG/PNG max 5 MB). File disimpan privat; unduh lewat tombol **Unduh** oleh user farmasi outlet tersebut.
- Notifikasi expiry dikirim ke database owner/apoteker setiap hari oleh scheduler (`pharmacy:expiry-alerts --notify`).

## Resep
1. **Buat resep**: isi outlet, pasien, dokter, tanggal resep, dan minimal satu item obat (jumlah dalam satuan dasar).
2. Resep berstatus **draft**. Apoteker/owner klik **Verifikasi** (atau **Tolak** dengan alasan).
3. Kasir tidak dapat memverifikasi resep.
4. Penyerahan obat dilakukan saat checkout/POS/API dengan `prescription_id` + item resep. Penyerahan boleh parsial; sisa resep tampil di daftar resep. Setelah lunas status menjadi `dispensed`.
5. Jika resep mengizinkan pengulangan (refill), total yang dapat diserahkan = jumlah resep × (1 + jumlah refill); daftar resep menampilkan lencana `refill terpakai/total`. Refill tetap memerlukan resep terverifikasi apoteker.

## Racikan
1. Pilih **Resep terverifikasi**, jenis sediaan (puyer/kapsul/salep/krim/sirup), nama, jumlah, biaya kemasan, jasa racik, dan bahan (produk + satuan + jumlah).
2. Klik **Simpan racikan (draft)**; biaya bahan diestimasi dari batch FEFO.
3. Apoteker klik **Verifikasi**, lalu **Serahkan**. Stok bahan dikonsumsi FEFO tepat satu kali; klik ganda/retry tidak mengurangi stok dua kali.
4. Label racikan tersedia melalui response API `label` pada endpoint dispense.

## Keuangan Farmasi
- Pilih outlet, rentang tanggal, dan target laba (opsional).
- Menampilkan omzet bersih, HPP batch, laba kotor/margin, laba bersih, valuasi persediaan, kerugian kedaluwarsa, break-even, obat terlaris, slow-moving, dan dead stock.

## Retur & pembatalan
- Retur penjualan memakai menu retur farmasi. API retur mendukung pemilihan batch dan disposition (`sellable`/`quarantine`/`damaged`/`destroyed`). Obat rusak/expired yang diretur masuk karantina dan tidak bisa dijual lagi.
- Pembatalan order mempertahankan jejak batch & HPP; fitur split bill retail sudah dihapus.


## CMS Website & Landing Page
1. Buka menu **Admin → Website / CMS** (`/app/cms`) sebagai owner/manager yang memiliki izin website.
2. **Landing Page**: ubah nama situs, SEO, badge/judul/subjudul hero, label & URL tombol, judul tiap bagian, CTA, kontak, sosial, dan footer. Klik **Simpan Konten Landing**.
3. **Fitur / Testimoni / FAQ / Kategori**: tambah atau ubah lewat panel kanan; urutan menentukan posisi tampil dan centang Aktif untuk menampilkan di landing.
4. **Artikel**: klik **Tulis Artikel**, isi judul, kategori, ringkasan, isi HTML, cover URL, SEO, lalu pilih status Draft atau Terbit. Artikel terbit tampil di `/artikel` dan `/artikel/{slug}`.
5. **Halaman**: buat halaman statis seperti Tentang Kami atau Kebijakan Privasi; halaman terbit otomatis tertaut di footer landing (`/halaman/{slug}`).
6. Tombol **Lihat Landing** membuka halaman publik `/` di tab baru. Konten draft tidak tampil ke publik.

## POS Apotek Full-Screen (`/pos`)
1. Buka menu **POS** di navigasi. Pilih outlet, lalu buka shift dengan mengisi kas awal.
2. Cari obat dengan kolom pencarian atau scan barcode. Obat wajib resep ditambahkan dari panel **Resep terverifikasi**.
3. Atur qty dan diskon per item, pilih pelanggan, lalu isi satu atau beberapa metode pembayaran (split payment).
4. Klik **Proses Pembayaran** untuk mencetak struk, atau **Hold Cart** untuk menahan keranjang dan melanjutkan nanti.
5. **Display Pelanggan** membuka layar terpisah untuk menampilkan transaksi terakhir.
6. Tutup shift untuk melihat kas yang diharapkan dan selisih kas. Transaksi dapat di-void dari daftar transaksi hari ini (stok dipulihkan).
7. Jika koneksi putus, transaksi masuk antrean offline browser dan dikirim otomatis saat online.

## Operasional & Keuangan
- **Stock Opname** (`/app/pharmacy/stock-opnames`): buat draft dari batch aktif outlet, isi jumlah fisik, simpan, lalu setujui untuk menyesuaikan stok batch + ledger.
- **Pengeluaran** (`/app/pharmacy/expenses`): catat biaya operasional, jurnal dibuat otomatis.
- **Hutang Supplier** (`/app/pharmacy/payables`): catat pembayaran hutang PO, status berubah partial/lunas.
- **Akun Perkiraan** & **Jurnal Umum** (`/app/pharmacy/accounts`, `/app/pharmacy/journals`) untuk melihat COA dan jurnal otomatis.
- **Profil Pasien** pada detail pelanggan menampilkan kode pasien, alergi, catatan, dan riwayat resep.

## CMS Lengkap: Media, Menu, Banner, Campaign, Leads & SEO
- **Media Library** (`/app/cms/media`): upload gambar (maks 5 MB), folder, alt text, salin URL.
- **Menu Builder** (`/app/cms/menus`): atur tautan header/footer landing.
- **Banner & Announcement** (`/app/cms/banners`): banner atas, banner landing, atau popup dengan jadwal tayang.
- **Campaign** (`/app/cms/campaigns`): halaman program kesehatan `/campaign/{slug}` dengan form pendaftaran.
- **Leads** (`/app/cms/leads`): pesan kontak/campaign, ubah status dan catatan internal.
- **Revisi & Preview**: artikel/halaman punya tombol Preview dan riwayat revisi untuk dipulihkan.
- **SEO**: `/sitemap.xml`, `/feed.xml`, JSON-LD, halaman cabang `/apotek/{slug}` (atur profil cabang lewat Ubah Toko: slug, deskripsi, jam buka, peta, gambar).

## Workflow Review Konten
- Artikel/halaman memiliki status Draft, Menunggu Review, Terbit, dan Arsip.
- Editor mengisi konten lalu klik **Ajukan Review**. Reviewer (owner/manager) membuka artikel, klik **Setujui & Terbitkan** atau **Tolak ke Draft** dengan catatan.
- Semua langkah tercatat di Riwayat Revisi; tombol **Preview** membuka pratinjau walaupun belum terbit.

## Analytics CMS & Media
- **Media Library**: upload gambar otomatis membuat varian WebP + thumbnail; file varian ikut terhapus saat media dihapus.
- **CMS → Analytics**: melihat total kunjungan, 30 hari terakhir, hari ini, tren 14 hari, halaman dan artikel terpopuler.

## Deposit Pasien
- Buka **Laporan → Deposit Pasien** (`/app/pharmacy/patient-deposits`), pilih pasien, pilih Top-up atau Pemakaian, isi nominal; saldo pasien otomatis bertambah/berkurang dan riwayat tersimpan.

## A/B Testing & Backup CMS
- **A/B Test** (`/app/cms/experiments`): buat eksperimen judul hero dengan varian A dan B, aktifkan, atur jadwal. Pengunjung mendapat cookie varian 30 hari; dashboard menampilkan impresi, klik, dan CTR.
- **Export Backup** di dashboard CMS mengunduh JSON settings, fitur, testimoni, FAQ, kategori, artikel, halaman, campaign, dan banner.
- **Import** menerima file JSON backup dan memperbarui data dengan kunci yang sama di dalam transaksi.

## Approval Konten
- Role manager/owner dengan permission `approve-website` dapat menyetujui atau menolak artikel/halaman berstatus review. Editor tanpa izin approve mendapat 403 saat approve/reject.
## Catatan
- Modul retail (website/CMS/blog, promo/loyalty, marketplace/delivery, bahan baku/perakitan/konsinyasi, POS retail, shift/absensi, split bill) sudah dihapus; navigasi dan dashboard kini fokus apotek serta data bersama (pelanggan, supplier, PO, transfer stok, konversi satuan, toko, pengguna/role).
- Kuantitas stok memakai bilangan bulat satuan dasar (gunakan konversi satuan, mis. 1 box = 5 strip = 50 tablet).
- Untuk fitur yang belum tersedia (gateway pembayaran nyata, laporan regulator resmi, control plane SaaS multi-database) lihat `docs/TASK_LEDGER.md` bagian blocker.
