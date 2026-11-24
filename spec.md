# SPEC.md — Sistem Informasi Anak Asuh (v1 / MVP)

> **Instruksi untuk AI coding agent:** Kerjakan Task secara berurutan (Task 1 s/d Task 14). Jangan lanjut ke Task berikutnya sebelum seluruh kriteria verifikasi Task saat ini lolos (`php artisan test` hijau). Jangan menambah fitur di luar spesifikasi ini. Fitur "Phase 2" **DILARANG** dibangun.

---

## 1. RINGKASAN & ARSITEKTUR

### 1.1 Tujuan
Pencatatan identitas, riwayat pendidikan, riwayat kegiatan (home visit, kunjungan sekolah, observasi), dan tautan dokumen anak asuh sejak terdaftar hingga lulus/keluar program. Menyediakan profil per anak dan dashboard laporan.

### 1.2 Tech Stack (WAJIB)
- PHP 8.2+, Laravel 11
- Filament 3 (panel admin, tabel, form, widget, infolist)
- MySQL 8 (`utf8mb4`)
- Package tambahan:
  - `spatie/laravel-activitylog` (audit log)
  - `pxlrbt/filament-excel` (export)
- Testing: Pest (atau PHPUnit) + `RefreshDatabase`
- Locale `id`, timezone `Asia/Jakarta`
- Tidak ada Node build kustom selain bawaan Filament.
- Tidak ada API publik dan tidak ada halaman publik.

### 1.3 Prinsip Arsitektur
1. **Satu sumber kebenaran:** Status terkini anak **DIHITUNG** dari riwayat pendidikan terakhir, **TIDAK** disimpan di tabel `master_anak`.
2. **Normalisasi identitas:** Identitas anak hanya ada di `master_anak`; tabel lain mereferensi melalui `anak_id`.
3. **Perlindungan data anak di bawah umur:** Semua akses wajib terautentikasi, di-scope berdasarkan role/area, dan setiap perubahan tercatat di audit log.
4. **Tidak ada hard delete data anak:** Hanya soft delete, dan hanya dapat dilakukan oleh Admin.

### 1.4 Struktur Folder Utama
```text
app/
  Enums/
    Role.php, JenisKelamin.php, Tingkat.php, StatusProgram.php,
    PeristiwaPendidikan.php, StatusDokumen.php, Semester.php
  Models/
    User.php, MasterAnak.php, RiwayatPendidikan.php, RiwayatKegiatan.php,
    DokumenAnak.php, RefOption.php
  Policies/
    MasterAnakPolicy.php, RiwayatPendidikanPolicy.php, RiwayatKegiatanPolicy.php,
    DokumenAnakPolicy.php, UserPolicy.php, RefOptionPolicy.php
  Support/
    TahunAjaran.php, AreaScope.php (trait), MaskKk.php,
    KenaikanKelasService.php, DriveLink.php
  Filament/
    Resources/
      MasterAnakResource.php, RiwayatPendidikanResource.php,
      RiwayatKegiatanResource.php, DokumenAnakResource.php,
      UserResource.php, RefOptionResource.php, ActivityLogResource.php
    Pages/
      ProfilAnak.php, KenaikanTahunAjaran.php, Dashboard.php
    Widgets/
      StatsOverview.php, PendidikanChart.php, StatusProgramChart.php,
      KegiatanTerbaru.php, PencarianAnak.php
database/
  migrations/
  seeders/
    AdminSeeder.php, RefOptionSeeder.php, DemoSeeder.php (hanya env local)
tests/
  Feature/          (per fitur, sesuai Task)
config/
  anak_asuh.php     (konfigurasi: bulan awal TA = 7, kelas akhir per tingkat)
```

---

## 2. DATA MODEL / SCHEMA

Semua tabel menggunakan: `id` (`bigint unsigned` PK auto-increment), `created_at`, `updated_at`. Setiap kolom Foreign Key (FK) diberi index. Charset `utf8mb4`.

### 2.1 `users`
| Kolom | Tipe | Aturan |
|---|---|---|
| `name` | string | Wajib |
| `email` | string | Unique |
| `password` | string | Hash, minimal 10 karakter |
| `role` | enum(`admin`,`pic`,`viewer`) | Wajib |
| `area_aa` | string nullable | Wajib jika `role=pic`; nilai harus ada di `ref_options` kategori `area_aa` |
| `is_active` | boolean default `true` | User nonaktif tidak bisa login |

*Catatan:* Tidak ada registrasi publik. User hanya dibuat oleh Admin.

### 2.2 `ref_options` (Dropdown yang bisa diedit Admin)
| Kolom | Tipe | Aturan |
|---|---|---|
| `kategori` | enum(`area_aa`,`bentuk_kegiatan`,`jenis_dokumen`) | Wajib |
| `nilai` | string | Wajib; unique per (`kategori`, `nilai`) |
| `urutan` | unsigned smallint default `0` | Urutan tampil |
| `is_active` | boolean default `true` | Nilai nonaktif tidak muncul di dropdown input baru, data lama tetap valid |

Seed awal:
- `bentuk_kegiatan`: `Home Visit`, `Kunjungan Sekolah`, `Observasi Kelas`, `Lainnya`
- `jenis_dokumen`: `Rapor`, `Pas Foto`, `Kartu Keluarga`, `Akta Kelahiran`, `Surat Donatur`, `Lainnya`
- `area_aa`: kosong (Admin mengisi lewat UI)

### 2.3 `master_anak` (`MASTER_ANAK`)
| Kolom | Tipe | Aturan |
|---|---|---|
| `id_anak` | string(10) unique, nullable saat insert | Format `AA-00001`, di-generate otomatis dari `id` (`'AA-' . str_pad($id, 5, '0', STR_PAD_LEFT)`), permanen, read-only, tidak pernah dipakai ulang |
| `tanggal_terdaftar` | date | Wajib, tidak boleh di masa depan |
| `nama_anak` | string(150) | Wajib |
| `jenis_kelamin` | enum(`Laki-laki`,`Perempuan`) | Wajib |
| `tempat_lahir` | string(100) | Wajib |
| `tanggal_lahir` | date | Wajib, harus `< tanggal_terdaftar` |
| `no_kk` | string(16) nullable, **index (non-unique)** | Jika diisi: tepat 16 digit angka |
| `nama_ayah`, `pekerjaan_ayah` | string nullable | |
| `nama_ibu`, `pekerjaan_ibu` | string nullable | |
| `anak_ke` | unsigned tinyint nullable | Minimal `1` |
| `jumlah_saudara` | unsigned tinyint nullable | Minimal `0` |
| `area_aa` | string | Wajib; nilai dari `ref_options` kategori `area_aa` |
| `desa_kelurahan`, `kecamatan`, `kabupaten_kota`, `provinsi` | string nullable | Teks bebas |
| `id_folder_dokumen` | string nullable | Simpan ID folder Google Drive saja. Jika input berupa URL Drive, ekstrak ID-nya via `DriveLink::extractFolderId` |
| `catatan` | text nullable | |
| `deleted_at` | timestamp nullable | `SoftDeletes` |

Index tambahan: `area_aa`, `nama_anak`, `tanggal_terdaftar`.

### 2.4 `riwayat_pendidikan` (`RIWAYAT_PENDIDIKAN`)
| Kolom | Tipe | Aturan |
|---|---|---|
| `anak_id` | FK -> `master_anak.id`, `restrictOnDelete` | Wajib |
| `tahun_ajaran` | string(9) | Format `YYYY/YYYY`, tahun kedua = tahun pertama + 1 |
| `tanggal_penetapan` | date | Wajib |
| `tingkat` | enum(`SD`,`SMP`,`SMA`,`SMK`,`Lainnya`) | Wajib |
| `kelas` | string(10) | Wajib (angka 1-13 untuk tingkat baku) |
| `nama_sekolah` | string(150) | Wajib |
| `alamat_sekolah` | string nullable | |
| `wilayah_sekolah` | string nullable | |
| `status_program` | enum(`Aktif`,`Lulus`,`Keluar`,`Cuti`) default `Aktif` | Wajib |
| `peristiwa_pendidikan` | enum(`Naik Kelas`,`Tinggal Kelas`,`Pindah Sekolah`,`Lulus`,`Putus Sekolah`) nullable | **Hasil akhir tahun ajaran**; `NULL` selama tahun berjalan |
| `alasan_berhenti` | text nullable | Wajib jika `status_program=Keluar` atau `peristiwa_pendidikan=Putus Sekolah` |
| `catatan` | text nullable | |
| `pic_input` | FK -> `users.id` | Otomatis = user yang login |
| `(tanggal_update)` | = `updated_at` | |

Constraint: **UNIQUE (`anak_id`, `tahun_ajaran`)**. Satu baris per anak per tahun ajaran. Pindah sekolah di tengah tahun dilakukan dengan mengedit baris tersebut dan menjelaskannya di `catatan`.

*Catatan:* `Status_Pendidikan` tidak digunakan (tumpang tindih dengan `status_program`). `Masuk Baru` bukan peristiwa; metrik "Anak Baru" dihitung dari `tanggal_terdaftar`.

### 2.5 `riwayat_kegiatan` (`RIWAYAT_KEGIATAN`)
| Kolom | Tipe | Aturan |
|---|---|---|
| `anak_id` | FK -> `master_anak.id` | Wajib |
| `tanggal_kegiatan` | date | Wajib |
| `tahun_ajaran_laporan` | string(9) | Default otomatis dari `tanggal_kegiatan` via `TahunAjaran::fromDate`; boleh di-override |
| `agenda` | string nullable | Teks bebas |
| `bentuk_kegiatan` | string | Wajib; dari `ref_options` kategori `bentuk_kegiatan` |
| `nama_kegiatan` | string | Wajib |
| `event` | string nullable | |
| `wilayah` | string nullable | |
| `nominal` | decimal(15,2) nullable | Minimal `0` |
| `pic` | string nullable | Nama penanggung jawab kegiatan, teks bebas |
| `periode` | string nullable | |
| `bulan_spp` | unsigned tinyint nullable | Rentang `1` s/d `12` |
| `tahun_ajaran_spp` | string(9) nullable | Format `YYYY/YYYY` |
| `kondisi_terbaru_anak` | text nullable | |
| `hasil_observasi` | text nullable | |
| `cerita_home_visit` | text nullable | |
| `cerita_anak` | text nullable | |
| `cerita_orang_tua` | text nullable | |
| `riwayat_pendidikan_id` | FK nullable -> `riwayat_pendidikan.id`, `nullOnDelete` | Harus milik anak yang sama |
| `pic_input` | FK -> `users.id` | Otomatis = user yang login |
| `(tanggal_input)` | = `created_at` | |

### 2.6 `dokumen_anak` (`DOKUMEN_ANAK`)
| Kolom | Tipe | Aturan |
|---|---|---|
| `anak_id` | FK -> `master_anak.id` | Wajib |
| `jenis_dokumen` | string | Wajib; dari `ref_options` kategori `jenis_dokumen` |
| `tahun_ajaran` | string(9) nullable | Format `YYYY/YYYY` |
| `semester` | enum(`Ganjil`,`Genap`) nullable | |
| `tanggal_dokumen` | date nullable | |
| `nama_file` | string nullable | |
| `link_dokumen` | string(500) nullable | Wajib URL valid jika `status_dokumen=Tersedia`; host wajib `drive.google.com` atau `docs.google.com` |
| `status_dokumen` | enum(`Tersedia`,`Belum tersedia`,`Perlu diperbarui`) | Wajib |
| `pic` | string nullable | Default nama user yang login |
| `(tanggal_update)` | = `updated_at` | |

### 2.7 Audit Log
Menggunakan tabel `activity_log` bawaan `spatie/laravel-activitylog`. Semua model (`User`, `MasterAnak`, `RiwayatPendidikan`, `RiwayatKegiatan`, `DokumenAnak`, `RefOption`) memakai `LogsActivity` dengan `logAll()`, `logOnlyDirty()`, dan **nilai `no_kk` DILARANG dicatat aslinya** (ganti nilai old/new dengan `'[diubah]'`).

### 2.8 Helper `TahunAjaran` (`app/Support/TahunAjaran.php`)
- `fromDate(Carbon $d): string` -> jika bulan >= `bulan_awal_ta` (default 7) maka `Y/(Y+1)`, selain itu `(Y-1)/Y`. Contoh: `2026-11-24` => `2026/2027`; `2027-03-10` => `2026/2027`.
- `range(string $ta): array` -> `[Carbon $mulai, Carbon $selesai]` yaitu 1 Juli `Y` s/d 30 Juni `Y+1`.
- `next(string $ta): string`, `isValid(string $ta): bool`, `current(): string`.
- Bulan awal TA dibaca dari `config('anak_asuh.bulan_awal_ta')` (default `7`).

---

## 3. SPESIFIKASI FITUR & ALUR

### 3.1 Role & Hak Akses
| Kemampuan | Admin | PIC | Viewer |
|---|---|---|---|
| Kelola User, RefOption, lihat Audit Log | Ya | Tidak | Tidak |
| CRUD semua anak & riwayat | Ya | Hanya anak di `area_aa` miliknya | Tidak (read-only) |
| Lihat data anak | Semua | Hanya area sendiri | Semua |
| Hapus (soft delete) / restore | Ya | Tidak | Tidak |
| Lihat `no_kk` | Penuh | Penuh (area sendiri) | **Mask**: `************1234` (4 digit terakhir) |
| Wizard Kenaikan Tahun Ajaran | Ya | Ya (terfilter area sendiri) | Tidak |
| Export | Ya | Ya (terscope area sendiri) | Tidak |
| Dashboard & Profil Anak | Ya | Ya (terscope area sendiri) | Ya |

Aturan implementasi keamanan:
- Scoping area diterapkan di level query lewat trait `AreaScope` (`scopeVisibleTo(User $user)`), wajib dipakai di `getEloquentQuery()` semua Resource, widget, page, dan wizard. Untuk tabel anak: `where area_aa = user.area_aa`. Untuk tabel turunan: `whereHas('anak', ...)` (sekaligus otomatis mengabaikan anak yang soft-deleted).
- Policy wajib menolak (`403`) akses langsung via URL/ID ke record di luar area PIC.
- Saat PIC membuat anak baru: `area_aa` dikunci ke area miliknya (field disabled + dehydrated), dan validasi server-side menolak nilai selain area miliknya.
- Masking `no_kk` diterapkan lewat accessor `MasterAnak::no_kk_display` dan dipakai di semua tabel, infolist, dan export. Viewer tidak boleh melihat field input `no_kk` di form manapun.
- User dengan `is_active = false` ditolak login.
- Rate limit login: 5 percobaan per menit. Password minimal 10 karakter.

### 3.2 MASTER_ANAK (Resource)
- Kolom tabel: `id_anak`, `nama_anak`, `jenis_kelamin`, `tanggal_lahir` (+ usia), `area_aa`, `tanggal_terdaftar`, **status terkini** (computed dari riwayat pendidikan terakhir: `status_program` + `tingkat`/`kelas`).
- Filter: `area_aa`, `jenis_kelamin`, status terkini, tahun terdaftar, trashed (khusus Admin).
- Search global: `nama_anak`, `id_anak`.
- Form dikelompokkan dalam section: Identitas, Keluarga, Domisili, Administrasi.
- **Warning duplikat KK (non-blocking):** Saat simpan, jika `no_kk` sama dengan anak lain, tampilkan notifikasi warning berisi nama + `id_anak` anak lain tersebut (kemungkinan saudara kandung). Simpan tetap berhasil.
- **Warning duplikat identitas (non-blocking):** Jika `nama_anak` + `tanggal_lahir` sama persis dengan record lain, tampilkan notifikasi warning tanpa memblokir simpan.
- `id_anak`: read-only, tampil setelah record tersimpan.
- Hapus: soft delete hanya Admin; tetap diperbolehkan meski anak sudah memiliki riwayat (riwayat ikut tersembunyi karena semua query turunan wajib mengabaikan anak yang soft-deleted).

### 3.3 RIWAYAT_PENDIDIKAN
- Dikelola dari Relation Manager di halaman anak **DAN** Resource mandiri (list lintas anak untuk Admin/PIC).
- Validasi server-side:
  - `tahun_ajaran` format valid dan unique per anak (pesan error ramah bila duplikat).
  - `tanggal_penetapan` wajib diisi.
  - `alasan_berhenti` wajib diisi jika `status_program = Keluar` atau `peristiwa_pendidikan = Putus Sekolah`.
  - Jika `peristiwa_pendidikan = Lulus` => `status_program` otomatis menjadi `Lulus`.
  - Jika `peristiwa_pendidikan = Putus Sekolah` => `status_program` otomatis menjadi `Keluar`.
  - Jika `status_program` adalah `Lulus` atau `Keluar` => tidak boleh ada baris dengan `tahun_ajaran` lebih baru untuk anak yang sama (tolak, kecuali Admin mengubah status kembali).
  - Tidak boleh membuat baris baru jika baris terakhir anak berstatus `Lulus` atau `Keluar`, kecuali oleh Admin (kasus kembali masuk program; Admin wajib mengisi `catatan`).
- Status terkini anak = baris dengan `tahun_ajaran` terbesar. Sediakan scope `MasterAnak::withStatusTerkini()` dan accessor `statusTerkini`.

### 3.4 RIWAYAT_KEGIATAN
- Relation Manager di halaman anak + Resource mandiri (filter: tanggal, `bentuk_kegiatan`, `tahun_ajaran_laporan`, `wilayah`, `pic`).
- `tahun_ajaran_laporan` terisi default otomatis dari `tanggal_kegiatan`.
- `riwayat_pendidikan_id` opsional; dropdown hanya menampilkan riwayat milik anak yang sama, dan validasi server-side menolak jika bukan milik anak tersebut.
- Field SPP (`nominal`, `bulan_spp`, `tahun_ajaran_spp`) dikelompokkan dalam section "Pelaporan SPP (opsional)" yang dilipat secara default (`collapsed`).
- Field cerita (`text`) ditampilkan di infolist/profil sebagai teks multi-baris utuh.
- Jika `tanggal_kegiatan < tanggal_terdaftar` anak => tampilkan warning non-blocking.

### 3.5 DOKUMEN_ANAK
- Sistem hanya menyimpan tautan; **TIDAK** ada fitur upload file.
- Validasi `link_dokumen` sesuai §2.6. Jika `status_dokumen = Tersedia` tanpa link => error validasi.
- Dokumen "terkini" per jenis = baris dengan `tahun_ajaran`/`tanggal_dokumen` terbaru lalu `updated_at` terbaru (digunakan pada Profil Anak).
- Tombol "Buka" membuka tautan di tab baru (`target="_blank" rel="noopener noreferrer"`).

### 3.6 Halaman PROFIL ANAK
Custom Filament Page, path `/admin/profil-anak/{id_anak?}`.
- Bagian atas: select searchable (cari berdasarkan `id_anak` atau `nama_anak`), terbatas pada anak yang boleh dilihat user.
- Section berurutan:
  1. **Identitas:** nama, `id_anak`, jenis kelamin, tanggal lahir (+ usia), tanggal terdaftar, area. `no_kk` mengikuti aturan mask role.
  2. **Pendidikan Terkini:** tahun ajaran, tingkat/kelas, sekolah, status program (dari baris riwayat terakhir). Jika belum ada riwayat: tampilkan `"Belum ada riwayat pendidikan"`.
  3. **Riwayat Pendidikan:** daftar urut `tahun_ajaran` ASC (`TA | tingkat kelas | sekolah | peristiwa`).
  4. **Riwayat Kegiatan:** urut `tanggal_kegiatan` DESC (`tanggal | bentuk_kegiatan | nama_kegiatan`); klik baris membuka modal detail berisi seluruh field cerita.
  5. **Dokumen:** tombol `Buka Folder` (URL `https://drive.google.com/drive/folders/{id_folder_dokumen}`; disabled jika kosong) + tombol per jenis dokumen yang berstatus `Tersedia` (tautan terkini).
- Tombol "Edit anak" hanya tampil untuk Admin atau PIC yang berhak.
- Akses langsung ke anak di luar scope => `403`.

### 3.7 Halaman DASHBOARD
Filament Dashboard kustom dengan filter global **Tahun Ajaran** (default `TahunAjaran::current()`, pilihan = semua TA yang tersedia di `riwayat_pendidikan`). Semua angka terscope role/area dan mengabaikan anak yang soft-deleted.

Definisi metrik (WAJIB persis):
- **Total Anak:** jumlah anak dengan `tanggal_terdaftar <= akhir TA terpilih`.
- **Aktif:** jumlah baris `riwayat_pendidikan` pada TA terpilih dengan `status_program = 'Aktif'`.
- **Anak Baru:** jumlah anak dengan `tanggal_terdaftar` berada di dalam range TA terpilih (1 Juli s/d 30 Juni).
- **Lulus SMA:** jumlah baris pada TA terpilih dengan `peristiwa_pendidikan = 'Lulus'` dan `tingkat IN ('SMA', 'SMK')`.
- **Grafik Perkembangan Pendidikan:** bar chart jumlah anak per `tingkat` pada TA terpilih.
- **Status Program:** distribusi jumlah baris per `status_program` (`Aktif`, `Lulus`, `Keluar`, `Cuti`) pada TA terpilih.
- **Kegiatan Terbaru:** 10 kegiatan terakhir (`tanggal_kegiatan` DESC) dalam scope; tampilkan tanggal, nama anak, bentuk kegiatan; klik mengarah ke Profil Anak.
- **Pencarian Anak Asuh:** input ID/nama (minimal 2 karakter, maksimal 20 hasil) => link ke Profil Anak.

### 3.8 Wizard KENAIKAN TAHUN AJARAN
Custom Page, khusus Admin & PIC. Service: `app/Support/KenaikanKelasService.php`. Tujuan: membuat riwayat TA baru secara massal.

- **Step 1 — Parameter:** pilih `TA asal`; `TA tujuan` otomatis = `TahunAjaran::next(TA asal)` (read-only); filter opsional area (PIC terkunci ke area sendiri).
- **Step 2 — Proposal (tabel editable per anak):**
  - Kandidat = anak yang memiliki baris pada `TA asal` dengan `status_program = 'Aktif'` **DAN** belum memiliki baris pada `TA tujuan`.
  - Anak berstatus `Cuti` tidak masuk proposal (tampilkan info: `"dilewati: N cuti"`).
  - Aturan default per baris:
    | Kondisi baris TA asal | Hasil default | Baris TA tujuan |
    |---|---|---|
    | Kelas bukan kelas akhir | `Naik Kelas` | Tingkat sama, `kelas + 1`, sekolah sama |
    | SD kelas 6 | `Naik Kelas` | SMP kelas 7, **sekolah wajib diisi** |
    | SMP kelas 9 | `Naik Kelas` | SMA/SMK kelas 10 (pilih), **sekolah wajib diisi** |
    | SMA/SMK kelas 12 (kelas akhir dari config) | `Lulus` | Tidak dibuat |
    | Tingkat `Lainnya` | Tidak ada default; user wajib memilih hasil | Manual |
  - Opsi hasil yang bisa dipilih user per baris: `Naik Kelas`, `Tinggal Kelas` (kelas & sekolah sama), `Pindah Sekolah` (sekolah baru wajib diisi), `Lulus`, `Putus Sekolah` (`alasan_berhenti` wajib diisi).
  - Tersedia aksi massal "Set hasil terpilih" dan checkbox pilih-semua.
- **Step 3 — Konfirmasi:** Ringkasan jumlah anak per hasil. Tombol Konfirmasi menjalankan **satu DB transaction**:
  1. Update baris `TA asal`: set `peristiwa_pendidikan = hasil`; jika `Lulus` => set `status_program = 'Lulus'`; jika `Putus Sekolah` => set `status_program = 'Keluar'` + simpan `alasan_berhenti`.
  2. Untuk hasil `Naik Kelas`, `Tinggal Kelas`, atau `Pindah Sekolah`: insert baris `TA tujuan` (`status_program = 'Aktif'`, `peristiwa_pendidikan = NULL`, `tanggal_penetapan = hari ini`, `pic_input = user login`).
  3. Jika ada satu baris gagal => rollback seluruh transaksi dan tampilkan error spesifik per anak.
- **Idempotent:** Menjalankan ulang wizard tidak membuat duplikat (skip anak yang sudah memiliki baris pada `TA tujuan`). Semua perubahan tercatat di audit log.

### 3.9 Export
Aksi export (XLSX/CSV) pada tabel `MASTER_ANAK`, `RIWAYAT_PENDIDIKAN`, `RIWAYAT_KEGIATAN`, dan `DOKUMEN_ANAK`.
- Hanya tersedia untuk Admin dan PIC.
- Data terscope berdasarkan role/area dan mengikuti filter tabel yang sedang aktif.
- Kolom `no_kk`: Admin penuh, PIC penuh (khusus area sendiri). Viewer tidak memiliki aksi export.

### 3.10 Penanganan Error & Edge Cases (WAJIB DIUJI)
1. Duplikat (`anak_id`, `tahun_ajaran`) => error validasi ramah, bukan HTTP 500.
2. PIC mengakses `/admin/master-anaks/{id}` anak area lain => `403`. Manipulasi payload Livewire/Relation Manager => tetap ditolak Policy.
3. PIC tanpa `area_aa` => ditolak validasi di `UserResource`.
4. Anak yang soft-deleted tidak muncul di dashboard, pencarian, wizard, export, maupun dropdown.
5. Anak tanpa riwayat pendidikan => status terkini tampil `"Belum ada riwayat"`, UI tidak error, dan anak tidak dihitung pada metrik "Aktif".
6. `tanggal_lahir >= tanggal_terdaftar` => error validasi.
7. `id_folder_dokumen` berupa URL Google Drive => diekstrak dan disimpan ID-nya saja; URL non-Drive => error validasi.
8. Nilai `ref_options` yang dinonaktifkan => record lama tetap tampil normal, tidak bisa dipilih untuk input baru.
9. Wizard: baris `TA tujuan` sudah ada => di-skip; double-click konfirmasi => aman berkat unique constraint + DB transaction.
10. Batas pergantian tahun ajaran 1 Juli dihitung akurat (`TahunAjaran::fromDate('2026-06-30') === '2025/2026'`, `TahunAjaran::fromDate('2026-07-01') === '2026/2027'`).
11. Input teks panjang (cerita) tidak terpotong (mendukung hingga 65.535 karakter).
12. Query agregat dashboard efisien (hindari N+1); halaman dengan 1.000+ anak harus render < 2 detik di local.

### 3.11 Non-Fungsional
- Semua halaman wajib login; tidak ada route publik selain halaman login Filament.
- `APP_DEBUG=false` di production. Paksa HTTPS di production (`URL::forceScheme('https')`).
- Backup: sediakan dokumentasi instruksi `mysqldump` cron di `README.md` (tanpa menambah package tambahan).
- UI: Bahasa Indonesia penuh dengan label human-readable.

### 3.12 Out of Scope (PHASE 2 — DILARANG DIBANGUN)
Login donatur, upload file dokumen, tabel KELUARGA terpisah, import CSV data lama, notifikasi email/WA, API eksternal, integrasi Google Drive API, multi-area per PIC, laporan PDF.

---

## 4. IMPLEMENTATION PLAN (STEP-BY-STEP)

Aturan umum: setiap task diakhiri dengan `php artisan test` hijau dan git commit terpisah. Tulis test bersamaan atau sebelum implementasi.

### Task 1 — Scaffold & Konfigurasi
- Buat project Laravel 11, install Filament 3, `spatie/laravel-activitylog`, `pxlrbt/filament-excel`, dan Pest. Panel Filament path `/admin` (login only, tanpa registrasi).
- Edit `.env.example`, `config/app.php` (timezone `Asia/Jakarta`, locale `id`), dan buat `config/anak_asuh.php` (`bulan_awal_ta => 7`, `kelas_akhir => ['SD' => 6, 'SMP' => 9, 'SMA' => 12, 'SMK' => 12]`).
- **Verifikasi:** `php artisan migrate` sukses; `/admin/login` tampil; `php artisan test` berjalan hijau.

### Task 2 — Enums, User & Role
- Buat `app/Enums/*`, migration kolom `role`, `area_aa`, `is_active` pada tabel `users`, `AdminSeeder` (kredensial admin dari env), `UserResource` (Admin only), dan `UserPolicy`.
- Edit `User::canAccessPanel()` agar menolak `is_active = false`.
- *Catatan urutan:* Validasi `area_aa` wajib diisi untuk PIC diterapkan di sini; validasi keberadaan nilai `area_aa` terhadap tabel `ref_options` diperketat pada Task 3 setelah tabel `ref_options` dibuat.
- **Verifikasi (test):** Admin bisa CRUD user; PIC tanpa area ditolak validasi; user nonaktif tidak bisa login; PIC/Viewer mendapat `403` saat membuka `UserResource`.

### Task 3 — RefOption & Infrastruktur Scoping
- Buat migration `ref_options`, model `RefOption`, `RefOptionSeeder`, `RefOptionResource` (Admin only), trait `AreaScope`, `MaskKk`, helper `TahunAjaran`, dan helper `DriveLink`.
- Perketat validasi `area_aa` di `UserResource` agar mengacu ke `ref_options` aktif kategori `area_aa`.
- **Verifikasi (test):** Unit test `TahunAjaran` (termasuk kasus batas 30 Jun / 1 Jul); `DriveLink::extractFolderId` untuk URL & ID polos serta penolakan non-Drive; `MaskKk` menghasilkan 12 bintang + 4 digit terakhir; `RefOption` unique (`kategori`, `nilai`).

### Task 4 — MASTER_ANAK
- Buat migration `master_anak`, model (`SoftDeletes`, generator `id_anak`, accessor `no_kk_display`, scope `withStatusTerkini`), `MasterAnakPolicy`, dan `MasterAnakResource` (form, tabel, filter, warning non-blocking duplikat KK & identitas).
- **Verifikasi (test):** `id_anak` format `AA-00001` urut & tidak dipakai ulang setelah soft delete; validasi §2.3 lolos; PIC hanya melihat/membuat area sendiri; PIC akses anak area lain => `403`; Viewer melihat `no_kk` ter-mask dan tidak ada aksi edit/hapus; warning duplikat KK muncul tanpa memblokir simpan.

### Task 5 — RIWAYAT_PENDIDIKAN
- Buat migration (unique `anak_id` + `tahun_ajaran`), model, policy, Resource mandiri, Relation Manager di `MasterAnakResource`, dan scope `statusTerkini`.
- **Verifikasi (test):** Duplikat TA => error validasi; seluruh aturan §3.3 (`alasan_berhenti`, auto status dari peristiwa, larangan baris baru setelah `Lulus`/`Keluar` untuk non-Admin); status terkini mengambil TA terbesar; scoping area.

### Task 6 — RIWAYAT_KEGIATAN
- Buat migration, model, policy, Resource mandiri, dan Relation Manager.
- **Verifikasi (test):** `tahun_ajaran_laporan` default benar dari tanggal; `riwayat_pendidikan_id` milik anak lain ditolak; `bulan_spp` di luar 1-12 ditolak; scoping area; field cerita tersimpan utuh.

### Task 7 — DOKUMEN_ANAK
- Buat migration, model, policy, Resource mandiri, dan Relation Manager.
- **Verifikasi (test):** Status `Tersedia` tanpa link => error; host non-Google => error; scoping area; helper "dokumen terkini per jenis" bekerja akurat.

### Task 8 — Audit Log
- Edit semua model untuk memakai `LogsActivity` sesuai §2.7. Buat `ActivityLogResource` (Admin only, read-only).
- **Verifikasi (test):** Ubah nama anak => tercatat di log (user, old/new); ubah `no_kk` => tercatat tanpa nilai asli (diganti `'[diubah]'`); PIC/Viewer mendapat `403` di `ActivityLogResource`.

### Task 9 — Halaman PROFIL ANAK
- Buat `app/Filament/Pages/ProfilAnak.php` + Blade view sesuai §3.6.
- **Verifikasi (test):** Render lengkap untuk anak dengan data penuh; anak tanpa riwayat tidak error; tombol `Buka Folder` disabled jika `id_folder_dokumen` kosong; PIC akses anak area lain => `403`; Viewer melihat `no_kk` ter-mask.

### Task 10 — DASHBOARD
- Buat `Pages/Dashboard.php`, widgets (`StatsOverview`, `PendidikanChart`, `StatusProgramChart`, `KegiatanTerbaru`, `PencarianAnak`), dan filter global Tahun Ajaran.
- **Verifikasi (test):** Dataset terkontrol (mis. 10 anak, campuran status/TA) => setiap kartu persis mengikuti definisi §3.7 termasuk batas 30 Jun / 1 Jul; PIC hanya menghitung areanya; anak soft-deleted tidak terhitung; tidak ada N+1 query.

### Task 11 — Wizard Kenaikan Tahun Ajaran
- Buat `app/Support/KenaikanKelasService.php` dan `app/Filament/Pages/KenaikanTahunAjaran.php`.
- **Verifikasi (test):** Proposal default §3.8 untuk tiap kondisi (kelas biasa, SD6, SMP9, SMA12, Lainnya, Cuti dilewati); DB transaction rollback bila satu baris gagal; dijalankan 2x => idempotent (tidak duplikat); PIC hanya memproses areanya; Viewer => `403`; hasil `Lulus` mengubah `status_program = 'Lulus'` dan terhitung di kartu "Lulus SMA".

### Task 12 — Export
- Tambahkan `ExportAction` pada 4 Resource (`MasterAnak`, `RiwayatPendidikan`, `RiwayatKegiatan`, `DokumenAnak`), mengikuti scope + filter aktif + aturan `no_kk`.
- **Verifikasi (test):** Export PIC hanya berisi area sendiri; Viewer tidak melihat aksi export; kolom `no_kk` sesuai aturan role.

### Task 13 — Seeder Demo & Hardening
- Buat `DemoSeeder` (hanya berjalan jika `APP_ENV=local`): 3 area, 30 anak, riwayat 2-3 TA, kegiatan, dokumen, serta user admin/pic/viewer.
- Tulis `README.md`: instalasi, konfigurasi `.env`, deploy shared hosting/VPS (PHP 8.2+, `storage:link`, `config:cache`), panduan backup `mysqldump` cron, dan daftar role.
- Edit `AppServiceProvider` (force HTTPS di production) dan konfigurasi rate limit login 5x/menit.
- **Verifikasi:** `php artisan migrate:fresh --seed` di local sukses; cek hak akses 3 role sesuai §3.1; saat `APP_ENV=production`, `DemoSeeder` tidak berjalan.

### Task 14 — QA Akhir
- Jalankan seluruh test suite dan verifikasi checklist §3.10 satu per satu; perbaiki jika ada yang gagal.
- **Verifikasi:** `php artisan test` 100% hijau; tidak ada route publik selain login (`php artisan route:list`); tidak ada fitur Phase 2 yang terbangun; nilai asli `no_kk` tidak pernah muncul di tabel `activity_log`.