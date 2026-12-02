# Panduan Pengguna — Sistem Informasi Anak Asuh (SIAA)

Panduan ini disusun untuk seluruh pengguna **SIAA** (**Admin**, **PIC**, dan **Viewer**) agar dapat memahami akses login, hak akses, alur kerja harian, dan seluruh fitur aplikasi dengan mudah.

---

## 0. Link Akses & Akun Demo (3 Role)

- **URL Login:** `https://asuhan.freedev.app/admin/login`
- **Password semua akun demo:** `password` *(segera ganti setelah masuk di lingkungan produksi)*

| Role | Email Login | Area Tugas | Ringkasan Wewenang |
|---|---|---|---|
| **Admin** | `admin@asuh.test` | Semua Area | Full CRUD, Pengguna, Opsi Referensi, Log Aktivitas, Soft Delete/Restore, Export, Wizard, `no_kk` penuh |
| **PIC Barat** | `pic.barat@asuh.test` | `Area Barat` | CRUD, Export, & Wizard khusus `Area Barat`; `no_kk` penuh area sendiri |
| **PIC Timur** | `pic.timur@asuh.test` | `Area Timur` | Sama seperti PIC Barat, khusus `Area Timur` |
| **PIC Selatan** | `pic.selatan@asuh.test` | `Area Selatan` | Sama seperti PIC Barat, khusus `Area Selatan` |
| **Viewer** | `viewer@asuh.test` | Semua Area | Read-only seluruh area, `no_kk` disensor (`************1234`) |

---

## 1. Mengenal 3 Role Pengguna & Hak Aksesnya

| Fitur / Aktivitas | Admin | PIC (Penanggung Jawab Area) | Viewer (Pemantau) |
|---|---|---|---|
| **Dashboard Ringkasan** | Semua area | Hanya area miliknya | Semua area |
| **Pencarian & Roster Kartu Profil Anak** | Semua area | Hanya area miliknya | Semua area (read-only) |
| **Tambah / Edit Data Anak Asuh** | Semua area | Hanya area miliknya | Tidak bisa |
| **Hapus (Soft Delete) & Pulihkan Anak** | Ya | Tidak | Tidak |
| **Lihat Nomor Kartu Keluarga (KK)** | Penuh (16 digit) | Penuh (hanya area sendiri) | **Disensor** (`************1234`) |
| **Kelola Riwayat Pendidikan, Kegiatan, Dokumen** | Semua area | Hanya area miliknya | Hanya lihat (read-only) |
| **Wizard Kenaikan Tahun Ajaran** | Semua area | Hanya area miliknya | Tidak bisa |
| **Export Data (Excel / CSV)** | Semua area | Hanya area miliknya | Tidak bisa |
| **Kelola Pengguna, Opsi Referensi, & Log Aktivitas** | Ya | Tidak | Tidak |

---

## 2. Login & Tampilan Panel

1. Buka alamat panel admin (`/admin/login`).
2. Masukkan **Email** dan **Password** yang diberikan oleh Admin.
   - Gunakan ikon mata di kanan kolom password untuk memeriksa salah ketik.
   - Jika gagal login, email tetap tersimpan dan kursor otomatis kembali ke kolom password.
3. Setelah masuk, panel menyapa dengan nama Anda (`Halo, [Nama]`).
4. **Mode Gelap / Terang:** Klik ikon profil di pojok kanan atas untuk mengganti tema sesuai kenyamanan mata.

---

## 3. Panduan Fitur Utama

### A. Dashboard Ringkasan
Menu pertama saat login.
- **Filter Tahun Ajaran:** Pilih tahun ajaran di bagian atas (pilihan Anda tersimpan otomatis selama sesi berlangsung).
- **4 Kartu Statistik:**
  - *Total Anak Terdaftar:* Jumlah anak yang terdaftar hingga akhir tahun ajaran terpilih.
  - *Anak Aktif:* Anak dengan status program `Aktif` di tahun ajaran terpilih.
  - *Anak Baru Masuk:* Anak yang baru mendaftar di rentang tahun ajaran terpilih (1 Juli – 30 Juni).
  - *Lulus SMA / SMK:* Anak yang lulus jenjang SMA/SMK pada tahun ajaran terpilih.
- **Grafik:** Distribusi jenjang pendidikan (batang) dan status program (donat).
- **Pencarian Cepat & 10 Kegiatan Terbaru:** Ketik minimal 2 huruf (nama atau ID `AA-00001`) atau klik nama anak pada daftar kegiatan untuk langsung membuka halaman profilnya.

---

### B. Profil Anak Asuh (Direktori Kartu & Detail)
Menu **Data Anak → Profil Anak Asuh**.
- **Tampilan Direktori Kartu:** Menampilkan 6 kartu per halaman lengkap dengan **foto** (jika ada dokumen `Pas Foto` berstatus `Tersedia`), ID (`AA-XXXXX`), badge status, area, nama PIC, jenjang terakhir, dan bio singkat.
- **Cari & Filter:** Gunakan kotak pencarian nama/ID, filter area, atau dropdown *Lompat Cepat*.
- **Tombol `+ Tambah Anak`:** Jalan pintas untuk langsung mendaftarkan anak baru (Admin & PIC).
- **Halaman Detail Anak:** Berisi Hero Card + 5 bagian lengkap:
  1. **Identitas Anak** (No. KK otomatis disensor bagi Viewer)
  2. **Pendidikan Terkini**
  3. **Riwayat Pendidikan** (urut per tahun ajaran)
  4. **Riwayat Kegiatan** (klik baris untuk membuka modal cerita lengkap *Home Visit*, *Observasi*, *Cerita Anak*, dan *Cerita Orang Tua*)
  5. **Dokumen** (tombol *Buka Folder Drive Anak* dan tautan dokumen per jenis yang berstatus `Tersedia`)
- Untuk Admin & PIC, tersedia tombol **Kelola Riwayat & Dokumen** dan **Edit Data Anak** langsung di bagian atas profil.

---

### C. Anak Asuh (Master Data)
Menu **Data Anak → Anak Asuh**.
- **ID Anak (`AA-00001`):** Dibuat otomatis dan permanen oleh sistem setelah data disimpan.
- **Area AA & PIC:** Setiap anak wajib masuk ke salah satu `Area AA`. Dropdown area menampilkan nama PIC yang bertanggung jawab pada area tersebut. *(Bagi PIC, area otomatis terkunci ke areanya sendiri).*
- **Peringatan Duplikat (Non-Blocking):** Jika `No. KK` atau kombinasi `Nama + Tanggal Lahir` mirip dengan anak lain, sistem memberi notifikasi peringatan (misal saudara kandung), namun data tetap tersimpan.
- **Folder Google Drive:** Bisa memasukkan URL lengkap folder Google Drive atau ID foldernya saja; sistem otomatis mengambil ID foldernya.
- **Export:** Admin & PIC dapat mengekspor data ke Excel/CSV (mengikuti filter tabel yang sedang aktif dan aturan sensor `No. KK`).

---

### D. Riwayat Pendidikan
Menu **Data Anak → Riwayat Pendidikan** (atau tab di dalam halaman detail Anak Asuh).
- **Aturan 1 Baris per Tahun Ajaran:** Satu anak hanya memiliki satu catatan pendidikan per tahun ajaran (misal `2025/2026`).
- **Status Otomatis:**
  - Memilih peristiwa `Lulus` otomatis mengubah status program menjadi `Lulus`.
  - Memilih peristiwa `Putus Sekolah` otomatis mengubah status program menjadi `Keluar` dan mewajibkan pengisian **Alasan Berhenti**.
- Jika anak sudah berstatus `Lulus` atau `Keluar`, hanya **Admin** yang dapat menambahkan riwayat baru (misal anak kembali masuk program, wajib mengisi catatan).

---

### E. Riwayat Kegiatan
Menu **Data Anak → Riwayat Kegiatan**.
- Mencatat aktivitas seperti *Home Visit*, *Kunjungan Sekolah*, *Observasi Kelas*, atau *Pembinaan Rutin*.
- **Tahun Ajaran Laporan:** Terisi otomatis dari tanggal kegiatan (perbatasan tahun ajaran adalah **1 Juli**), dan dapat disesuaikan jika perlu.
- **Pelaporan SPP (Opsional):** Bagian nominal, bulan SPP (1–12), dan tahun ajaran SPP dilipat secara default agar form tetap ringkas.
- **Cerita & Observasi:** Mendukung teks panjang hingga 65.535 karakter.

---

### F. Dokumen Anak
Menu **Data Anak → Dokumen Anak**.
- Sistem **hanya menyimpan tautan Google Drive** (`drive.google.com` atau `docs.google.com`), tidak meng-upload file langsung ke server.
- Jika status dipilih `Tersedia`, tautan Google Drive wajib diisi.

---

### G. Wizard Kenaikan Tahun Ajaran (Khusus Admin & PIC)
Menu **Manajemen Pendidikan → Kenaikan Tahun Ajaran**.
Digunakan saat pergantian tahun ajaran untuk memproses banyak anak sekaligus dalam satu transaksi aman:
1. **Langkah 1 — Parameter:** Pilih **TA Asal** (TA Tujuan otomatis terisi tahun berikutnya) dan filter area (PIC terkunci ke areanya).
2. **Langkah 2 — Proposal:**
   - Sistem otomatis mengusulkan hasil (*Naik Kelas* untuk kelas non-akhir, *Lulus* untuk kelas 12 SMA/SMK, dan melewati anak berstatus `Cuti`).
   - Untuk SD kelas 6 → SMP kelas 7, atau SMP kelas 9 → SMA/SMK kelas 10, wajib mengisi nama sekolah tujuan.
   - Tersedia checkbox pilih semua & **Aksi Massal** untuk mengubah banyak anak sekaligus.
3. **Langkah 3 — Konfirmasi:** Menampilkan ringkasan jumlah anak per hasil. Klik **Konfirmasi & Eksekusi Sekarang** (dilindungi jeda 1 menit antar eksekusi agar tidak terjadi duplikasi).

---

### H. Menu Khusus Admin (Pengaturan)
1. **Pengguna (`Pengaturan → Pengguna`):**
   - Tambah/edit user Admin, PIC (wajib pilih Area AA), dan Viewer.
   - Password minimal 10 karakter (wajib kombinasi huruf besar, huruf kecil, dan angka).
   - Nonaktifkan toggle **Aktif** untuk langsung memblokir akses user tanpa menghapus riwayat inputnya.
2. **Opsi Referensi (`Pengaturan → Opsi Referensi`):**
   - Kelola pilihan dropdown `Area AA`, `Bentuk Kegiatan`, dan `Jenis Dokumen`.
   - *Tips:* Lebih aman menonaktifkan opsi lama daripada menghapusnya agar data historis anak tetap utuh.
3. **Log Aktivitas (`Pengaturan → Log Aktivitas`):**
   - Mencatat seluruh riwayat perubahan data (siapa mengubah apa dan kapan). Nomor KK tidak pernah tercatat mentah di log (`[diubah]`).
