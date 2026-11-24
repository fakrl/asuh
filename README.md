# Sistem Informasi Anak Asuh (SIAA)

Sistem Informasi Manajemen Program Pembinaan dan Pembiayaan Anak Asuh berbasis Laravel 11 dan Filament Admin Panel.

---

## 1. Persyaratan Sistem

- **PHP:** >= 8.2 (Direkomendasikan PHP 8.3) dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`, `zip`.
- **Database:** MySQL >= 8.0 atau MariaDB >= 10.5 (Wajib mendukung SQL Mode default / Strict Mode).
- **Composer:** >= 2.x
- **Web Server:** Nginx, Apache, atau LiteSpeed.

---

## 2. Instalasi & Setup Lokal

1. **Clone repositori dan install dependensi:**
   ```bash
   git clone <repo-url> asuh
   cd asuh
   composer install
   ```

2. **Setup file konfigurasi environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Konfigurasi Database di `.env`:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=asuh
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Jalankan Migration & Seeder Dasar:**
   ```bash
   php artisan migrate --seed
   ```
   *Seeder dasar membuat akun default: `admin@asuh.test` / `password` dan referensi opsi dasar.*

5. **(Opsional) Generate Data Demo (HANYA Environment Local):**
   ```bash
   php artisan db:seed --class=DemoSeeder
   ```
   *Membuat 30 anak asuh di 3 area (Barat, Timur, Selatan), multi-tahun ajaran, riwayat kegiatan, dokumen, serta akun demo PIC dan Viewer.*

6. **Jalankan server pengembangan:**
   ```bash
   php artisan serve
   ```
   Akses panel admin di `http://127.0.0.1:8000/admin`.

---

## 3. Matriks Peran & Hak Akses (Role-Based Access Control)

| Modul / Fitur | Admin | PIC (Penanggung Jawab Area) | Viewer (Donatur / Pimpinan) |
|---|---|---|---|
| **User & Akun** | CRUD Penuh | Akses Ditolak (403) | Akses Ditolak (403) |
| **Pilihan Referensi** | CRUD Penuh | Akses Ditolak (403) | Akses Ditolak (403) |
| **Audit Log** | Read-Only | Akses Ditolak (403) | Akses Ditolak (403) |
| **Master Anak** | CRUD Semua Area | CRUD Khusus Area Sendiri | Read-Only (Semua Area) |
| **Tampilan No. KK** | Penuh (16 digit) | Penuh (Area Sendiri Saja) | Di-mask (`************1234`) |
| **Riwayat Pendidikan** | CRUD Semua Area | CRUD Khusus Area Sendiri | Read-Only (Semua Area) |
| **Riwayat Kegiatan** | CRUD Semua Area | CRUD Khusus Area Sendiri | Read-Only (Semua Area) |
| **Dokumen Anak** | CRUD Semua Area | CRUD Khusus Area Sendiri | Read-Only (Buka link Drive) |
| **Hapus Data (Soft Delete)** | Ya (Delete/Restore/Force) | Ditolak (403) | Ditolak (403) |
| **Kenaikan Kelas Wizard** | Ya (Semua Area) | Ya (Khusus Area Sendiri) | Akses Ditolak (403) |
| **Export Data (Excel/CSV)**| Ya | Ya (Terscope Area Sendiri) | Tersembunyi / Tidak Tersedia |

---

## 4. Akun Demo Bawaan

| Role | Email | Password | Keterangan |
|---|---|---|---|
| **Admin** | `admin@asuh.test` | `password` | Hak akses penuh seluruh sistem |
| **PIC Barat** | `pic.barat@asuh.test` | `password` | PIC Area Barat |
| **PIC Timur** | `pic.timur@asuh.test` | `password` | PIC Area Timur |
| **PIC Selatan** | `pic.selatan@asuh.test` | `password` | PIC Area Selatan |
| **Viewer** | `viewer@asuh.test` | `password` | Akses baca read-only, No. KK disensor |

---

## 5. Panduan Deployment (VPS Linux / Shared Hosting)

### 5.1 Persiapan Server & Permissions
1. Pastikan `document root` web server diarahkan ke direktori `public/`.
2. Berikan hak akses tulis ke folder cache dan log:
   ```bash
   chmod -R 775 storage bootstrap/cache
   chown -R www-data:www-data storage bootstrap/cache
   ```
3. Buat symlink storage jika ada berkas lokal:
   ```bash
   php artisan storage:link
   ```

### 5.2 Optimasi Produksi
Di server produksi, aktifkan optimasi cache Laravel:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 5.3 Keamanan Produksi
- Pastikan `APP_ENV=production` dan `APP_DEBUG=false` pada `.env`.
- Sistem secara otomatis memaksakan skema **HTTPS** saat `APP_ENV=production`.
- Rate limiting login diaktifkan untuk menangkal serangan brute force (maksimal 5 percobaan per menit per email/IP).

---

## 6. Backup Database Otomatis (Cron Job)

Untuk menjaga integritas dan keamanan data anak asuh, lakukan backup terjadwal MySQL menggunakan cron job:

```bash
crontab -e
```

Tambahkan baris berikut untuk backup database harian pada pukul 02:00 dini hari (disimpan terkompresi `.sql.gz` dengan rotasi retensi 30 hari):

```bash
0 2 * * * mysqldump -u root -p'PASSWORD_DB' asuh | gzip > /var/backups/asuh/backup_asuh_$(date +\%Y\%m\%d_\%H\%M\%S).sql.gz
0 3 * * * find /var/backups/asuh -type f -name "*.sql.gz" -mtime +30 -delete
```

---

## 7. Pengujian (Automated Testing)

Aplikasi dilengkapi dengan test suite lengkap berbasis Pest:

```bash
# Jalankan seluruh test suite
php artisan test

# Jalankan per tiket spesifikasi
php artisan test --filter=Task10DashboardTest
php artisan test --filter=Task11KenaikanKelasTest
php artisan test --filter=Task12ExportTest
```
