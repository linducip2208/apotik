# AGENTS.md — Konvensi kerja repo POS Retail

Panduan untuk agen AI/kontributor yang bekerja di repo ini.

## Git — WAJIB sebelum commit & push

Branch kerja: `main`. Repo ini dipakai dari beberapa mesin/sesi, jadi riwayat
sering bertabrakan kalau tidak sinkron dulu.

Urutan yang benar setiap kali mulai kerja / mau commit:

```bash
git fetch origin
git status -sb                 # pastikan tidak tertinggal / ada konflik
git pull --rebase --autostash  # ambil commit baru, tempel commit lokal di atasnya
```

Saat mau push:

```bash
git fetch origin
git status -sb                 # kalau "behind", ulangi pull --rebase dulu
git push origin main
```

Aturan:

- **Jangan pernah** `git push --force` ke `main`.
- **Jangan** pakai `git stash → merge → pop` sebagai default; pakai
  `pull --rebase --autostash`. Merge hanya kalau memang perlu merge commit.
- Konflik di `public/build/*`: ambil versi remote, lalu `npm run build`,
  baru commit hasil build. Jangan gabungkan file build manual.
- Sebelum commit: `git status --porcelain` harus hanya berisi file yang
  memang bagian dari perubahan.
- Pesan commit: satu baris ringkas (imperatif) + body poin-poin bila perlu.

## Stack & perintah

- Laravel 13 + Filament 5 + Tailwind 4 + Alpine, aset Vite.
- `npm run build` wajib setelah mengubah `resources/css/**` atau
  `resources/js/**` (hasil build di `public/build/` ikut di-commit).
- CSS dashboard retail di `public/app-assets/css/app.css` dipakai langsung
  (bukan lewat Vite).
- Cek cepat: `php artisan view:cache`, `node --check public/sw.js`.

## Deploy

- Server: `/var/www/pos-retail`, Nginx + PHP 8.3 FPM + Supervisor.
- Panduan update: `DEPLOYMENT.md` bagian 13.
- Setiap mengubah `public/sw.js`, naikkan `CACHE_NAME`.

## PWA

- Manifest: `public/manifest.json`; service worker: `public/sw.js`.
- `/sw.js` dan `/manifest.json` harus `Cache-Control: no-cache` di Nginx.
