# Panduan Deploy InfinityFree — SIAA (`asuh`)

Mengikuti pola `layout=fallback` (`htdocs/` + `htdocs/app-core/`) via GitHub Actions FTP.

## 1. Persiapan di Panel InfinityFree
1. Buat database MySQL baru di menu **MySQL Databases** (misal suffix `asuh` → `if0_XXXXXXXX_asuh`).
2. Catat dari panel **MySQL Databases** & **FTP Details**:
   - `FTP_HOST` (`ftpupload.net`)
   - `FTP_USERNAME` (`if0_XXXXXXXX`)
   - `FTP_PASSWORD`
   - `DB_HOST` (`sqlXXX.infinityfree.com`), `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`

## 2. Import Database via phpMyAdmin
1. Buka **phpMyAdmin** di panel InfinityFree untuk database baru tersebut.
2. Import file `asuh-infinityfree-dump.sql` (yang sudah di-generate di `Downloads`).
   - Pastikan seluruh tabel (`users`, `master_anak`, `riwayat_pendidikan`, `riwayat_kegiatan`, `dokumen_anak`, `ref_options`, `activity_log`, dll.) masuk tanpa error.

## 3. Set GitHub Secrets & Merge ke `main`
1. Merge PR `feat/task-1-scaffold` → `main` di GitHub (`https://github.com/fakrl/asuh`).
2. Di repo GitHub → **Settings → Secrets and variables → Actions**, tambahkan:
   - `FTP_HOST`
   - `FTP_USERNAME`
   - `FTP_PASSWORD`

## 4. Jalankan Workflow Deploy
1. Buka tab **Actions** → pilih **Deploy InfinityFree (SIAA)** → **Run workflow** (`layout: fallback`).
2. Tunggu upload FTP pertama selesai (bisa makan waktu 30–120 menit karena ratusan folder kecil di `vendor/`). **Jangan di-cancel** agar `.ftp-deploy-sync-state.json` tersimpan untuk deploy berikutnya.

## 5. Buat `.env` di Server (File Manager)
1. Buka **File Manager** InfinityFree → masuk ke folder `htdocs/app-core/`.
2. Buat file baru bernama `.env`, lalu salin isi dari `deploy/env.infinityfree.template`.
3. Generate `APP_KEY` baru di laptop:
   ```bash
   php artisan key:generate --show
   ```
   Tempel ke `APP_KEY=` dan isi kredensial DB + `APP_URL=https://domain-lu`.
4. **Penting:** Pastikan tidak ada file `.env` di `htdocs/` (hanya di `htdocs/app-core/.env`), dan **jangan** taruh `bootstrap/cache/config.php` dari lokal ke server.

## 6. Verifikasi & Keamanan Pasca-Deploy
- Buka `https://domain-lu/admin/login`, login dengan `admin@asuh.test` / `password`, lalu **segera ganti password admin**.
- Cek akses `https://domain-lu/app-core/.env` dan `https://domain-lu/.ftp-deploy-sync-state.json` — keduanya wajib mengembalikan `403 Forbidden`.
