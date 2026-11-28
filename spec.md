# SPEC.md — Sistem Informasi Anak Asuh (v2 / Post-Critique)

> **Instruksi untuk AI coding agent:** Kerjakan Task secara berurutan (Task 1 s/d Task 19). Jangan lanjut ke Task berikutnya sebelum seluruh kriteria verifikasi Task saat ini lolos (`php artisan test` hijau). Jangan menambah fitur di luar spesifikasi ini. Fitur "Phase 2" **DILARANG** dibangun.
>
> **Catatan v2:** Task 1–14 sudah selesai di v1. Task 15–19 adalah tambahan baru untuk memperbaiki shortcoming dari hasil critique dan menerapkan `design.md`. Task 1–14 yang spesifikasinya berubah diberi tanda `[DIPERBARUI]`.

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
5. **[BARU] Desain visual konsisten:** Panel Filament wajib menggunakan custom theme sesuai `design.md` — tidak boleh pakai default Filament out-of-the-box.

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
    Components/
      StatusBadge.php           ← [BARU v2] Blade component status berwarna
database/
  migrations/
  seeders/
    AdminSeeder.php, RefOptionSeeder.php, DemoSeeder.php (hanya env local)
resources/
  css/filament/admin/theme.css  ← [BARU v2] Filament custom theme
  views/filament/              ← [BARU v2] Override Blade views Filament
tests/
  Feature/          (per fitur, sesuai Task)
  Unit/
    Policies/       ← [BARU v2] Policy unit tests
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
| `password` | string | Hash, **minimal 10 karakter, wajib mengandung huruf dan angka** [DIPERBARUI] |
| `role` | enum(`admin`,`pic`,`viewer`) | Wajib |
| `area_aa` | string nullable | Wajib jika `role=pic`; nilai harus ada di `ref_options` kategori `area_aa` |
| `is_active` | boolean default `true` | User nonaktif tidak bisa login |

*Catatan:* Tidak ada registrasi publik. User hanya dibuat oleh Admin.

**[DIPERBARUI] Validasi password** menggunakan Laravel `Password::min(10)->mixedCase()->numbers()` atau setara — hanya `minLength` tidak cukup.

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

Constraint: **UNIQUE (`anak_id`, `tahun_ajaran`)**. Satu baris per anak per tahun ajaran.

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

### 2.7 Audit Log [DIPERBARUI]
Menggunakan tabel `activity_log` bawaan `spatie/laravel-activitylog`. Semua model (`User`, `MasterAnak`, `RiwayatPendidikan`, `RiwayatKegiatan`, `DokumenAnak`, `RefOption`) memakai `LogsActivity` dengan `logAll()`, `logOnlyDirty()`.

**Perlindungan `no_kk` di audit log (WAJIB):**
- Override method `tapActivity(Activity $activity, string $eventName)` di model `MasterAnak`.
- Di dalam `tapActivity`, jika `properties->old` atau `properties->new` mengandung key `no_kk`, ganti nilainya dengan string `'[diubah]'`.
- **DILARANG** menyimpan nilai asli `no_kk` di tabel `activity_log` dalam kondisi apapun.
- Test wajib memverifikasi bahwa setelah update `no_kk`, nilai di `activity_log.properties` adalah `'[diubah]'` — bukan nilai aslinya.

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
- Rate limit login: 5 percobaan per menit. **[DIPERBARUI]** Rate limit juga diterapkan pada aksi bulk export (maks. 3 request/menit per user) dan Wizard Kenaikan Tahun Ajaran (maks. 1 request/menit per user) untuk mencegah memory spike.
- **[DIPERBARUI]** Password: minimal 10 karakter, wajib mengandung minimal 1 huruf besar + 1 huruf kecil + 1 angka. Gunakan `Password::min(10)->mixedCase()->numbers()`.

### 3.2 MASTER_ANAK (Resource) [DIPERBARUI]
- Kolom tabel: `id_anak`, `nama_anak`, `jenis_kelamin`, `tanggal_lahir` (+ usia), `area_aa`, `tanggal_terdaftar`, **status terkini** (computed dari riwayat pendidikan terakhir: `status_program` + `tingkat`/`kelas`).
- **[DIPERBARUI] Kolom default visible:** `id_anak`, `nama_anak`, `area_aa`, `status_terkini`. Kolom lain (jenis kelamin, tanggal lahir, tanggal terdaftar) hanya tampil jika user toggle via "Columns" button Filament. Ini mencegah tabel terlalu lebar di layar kecil.
- **[DIPERBARUI] Eager loading:** Resource wajib menggunakan `->with(['riwayatPendidikan' => fn($q) => $q->latest('tahun_ajaran')->limit(1)])` agar kolom status terkini tidak trigger N+1.
- **[DIPERBARUI] Row color:** Baris dengan status terkini `Keluar`/`Putus Sekolah` mendapat tint merah via Filament `->color('danger')` pada row; status `Lulus` mendapat `->color('success')`.
- Filter: `area_aa`, `jenis_kelamin`, status terkini, tahun terdaftar, trashed (khusus Admin).
- Search global: `nama_anak`, `id_anak`. **[DIPERBARUI] Placeholder:** `"Cari nama anak atau ID (AA-XXXXX)..."`.
- Form dikelompokkan dalam section: Identitas, Keluarga, Domisili, Administrasi.
- **Warning duplikat KK (non-blocking):** Saat simpan, jika `no_kk` sama dengan anak lain, tampilkan notifikasi warning berisi nama + `id_anak` anak lain tersebut (kemungkinan saudara kandung). Simpan tetap berhasil.
- **Warning duplikat identitas (non-blocking):** Jika `nama_anak` + `tanggal_lahir` sama persis dengan record lain, tampilkan notifikasi warning tanpa memblokir simpan.
- `id_anak`: read-only, tampil setelah record tersimpan.
- **[DIPERBARUI] Field `no_kk`:** Tambahkan helper text: `"16 digit angka. Akan ditampilkan sebagian untuk Viewer."`.
- Hapus: soft delete hanya Admin; tetap diperbolehkan meski anak sudah memiliki riwayat.
- **[DIPERBARUI] Konfirmasi bulk export:** Sebelum mengeksekusi bulk export, tampilkan konfirmasi berisi jumlah row yang akan diekspor: `"Anda akan mengekspor N data. Lanjutkan?"`.

### 3.3 RIWAYAT_PENDIDIKAN [DIPERBARUI]
- Dikelola dari Relation Manager di halaman anak **DAN** Resource mandiri (list lintas anak untuk Admin/PIC).
- Validasi server-side:
  - `tahun_ajaran` format valid dan unique per anak (pesan error ramah bila duplikat).
  - `tanggal_penetapan` wajib diisi.
  - `alasan_berhenti` wajib diisi jika `status_program = Keluar` atau `peristiwa_pendidikan = Putus Sekolah`.
  - Jika `peristiwa_pendidikan = Lulus` => `status_program` otomatis menjadi `Lulus`.
  - Jika `peristiwa_pendidikan = Putus Sekolah` => `status_program` otomatis menjadi `Keluar`.
  - Jika `status_program` adalah `Lulus` atau `Keluar` => tidak boleh ada baris dengan `tahun_ajaran` lebih baru untuk anak yang sama (tolak, kecuali Admin mengubah status kembali).
  - Tidak boleh membuat baris baru jika baris terakhir anak berstatus `Lulus` atau `Keluar`, kecuali oleh Admin (kasus kembali masuk program; Admin wajib mengisi `catatan`).
- **[DIPERBARUI] Field `alasan_berhenti` wajib conditionally hidden di form:** Gunakan `->hidden(fn(Get $get) => !in_array($get('peristiwa_pendidikan'), ['Putus Sekolah']) && $get('status_program') !== 'Keluar')`. Field hanya tampil jika relevan, mengurangi clutter form.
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

### 3.6 Halaman PROFIL ANAK [DIPERBARUI]
Custom Filament Page, path `/admin/profil-anak/{id_anak?}`.

**[DIPERBARUI] Layout hero card di bagian atas:**
```
┌─────────────────────────────────────────────────────────┐
│  [Avatar Inisial]  AA-00001                             │
│  Nama Lengkap Anak                [Badge: AKTIF / ...] │
│  Area: X  ·  SD Kelas 4  ·  TA 2025/2026               │
│  [Tombol Edit]  [Tombol Profil lain...]                │
└─────────────────────────────────────────────────────────┘
```
- Avatar: inisial 2 huruf pertama nama anak, background `var(--accent)`, putaran; gunakan komponen `StatusBadge` untuk badge status program.
- Status badge menggunakan warna semantik (lihat §4.3 design token): Aktif=teal, Lulus=hijau, Keluar/Berhenti=merah, Cuti=amber.

**Section tetap berurutan:**
1. **Identitas:** nama, `id_anak`, jenis kelamin, tanggal lahir (+ usia), tanggal terdaftar, area. `no_kk` mengikuti aturan mask role.
2. **Pendidikan Terkini:** tahun ajaran, tingkat/kelas, sekolah, status program (dari baris riwayat terakhir). Jika belum ada riwayat: tampilkan `"Belum ada riwayat pendidikan"`.
3. **Riwayat Pendidikan:** daftar urut `tahun_ajaran` ASC (`TA | tingkat kelas | sekolah | peristiwa`).
4. **Riwayat Kegiatan:** urut `tanggal_kegiatan` DESC (`tanggal | bentuk_kegiatan | nama_kegiatan`); klik baris membuka modal detail berisi seluruh field cerita.
5. **Dokumen:** tombol `Buka Folder` (URL `https://drive.google.com/drive/folders/{id_folder_dokumen}`; disabled jika kosong) + tombol per jenis dokumen yang berstatus `Tersedia` (tautan terkini).

- Tombol "Edit anak" hanya tampil untuk Admin atau PIC yang berhak.
- Akses langsung ke anak di luar scope => `403`.

### 3.7 Halaman DASHBOARD [DIPERBARUI]
Filament Dashboard kustom dengan filter global **Tahun Ajaran** (default `TahunAjaran::current()`, pilihan = semua TA yang tersedia di `riwayat_pendidikan`).

**[DIPERBARUI] Filter persistent:** Filter `tahun_ajaran` dan `area` (jika Admin) di-persist ke `session()` agar tidak reset setelah refresh halaman. Key: `'dashboard_filter_ta'` dan `'dashboard_filter_area'`.

Semua angka terscope role/area dan mengabaikan anak yang soft-deleted.

**[DIPERBARUI] Eager loading wajib di semua widget** — tidak ada N+1:
- `StatsOverview`: query agregat single-pass dengan `selectRaw` + subquery, bukan loop.
- `KegiatanTerbaru`: pakai `->with(['anak'])` dan `->cacheFor(now()->addMinutes(5))` untuk throttle re-render.
- `PencarianAnak`: search hanya trigger setelah 2 karakter, maksimal 20 hasil.

Definisi metrik (WAJIB persis):
- **Total Anak:** jumlah anak dengan `tanggal_terdaftar <= akhir TA terpilih`.
- **Aktif:** jumlah baris `riwayat_pendidikan` pada TA terpilih dengan `status_program = 'Aktif'`.
- **Anak Baru:** jumlah anak dengan `tanggal_terdaftar` berada di dalam range TA terpilih (1 Juli s/d 30 Juni).
- **Lulus SMA:** jumlah baris pada TA terpilih dengan `peristiwa_pendidikan = 'Lulus'` dan `tingkat IN ('SMA', 'SMK')`.
- **Grafik Perkembangan Pendidikan:** bar chart jumlah anak per `tingkat` pada TA terpilih. **[DIPERBARUI] Bar chart menggunakan warna berbeda per tingkat** (konsisten dengan status color tokens).
- **Status Program:** distribusi jumlah baris per `status_program` (`Aktif`, `Lulus`, `Keluar`, `Cuti`) pada TA terpilih. **[DIPERBARUI] Warna slice chart mengikuti status semantics dari design.md** (Aktif=teal, Lulus=hijau, Keluar=merah, Cuti=amber).
- **Kegiatan Terbaru:** 10 kegiatan terakhir (`tanggal_kegiatan` DESC) dalam scope; tampilkan tanggal, nama anak, bentuk kegiatan; klik mengarah ke Profil Anak. **[DIPERBARUI] Setiap item tampilkan avatar inisial** (2 huruf, background accent teal).
- **Pencarian Anak Asuh:** input ID/nama (minimal 2 karakter, maksimal 20 hasil) => link ke Profil Anak. **[DIPERBARUI] Placeholder:** `"Cari nama atau ID AA-XXXXX..."`.
- **[DIPERBARUI] Empty state:** Semua widget wajib punya empty state yang deskriptif (bukan teks default Filament `"No records"`): misalnya `"Belum ada kegiatan tercatat untuk tahun ajaran ini."`.

### 3.8 Wizard KENAIKAN TAHUN AJARAN [DIPERBARUI]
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
- **[DIPERBARUI] Step 3 — Konfirmasi:** Ringkasan **diff-preview** per hasil: `"12 anak → Naik Kelas"`, `"2 anak → Pindah Sekolah"`, `"1 anak → Lulus"`. Tombol Konfirmasi **dinonaktifkan selama 3 detik** setelah diklik (debounce) untuk mencegah double-submit. Jalankan **satu DB transaction**:
  1. Update baris `TA asal`: set `peristiwa_pendidikan = hasil`; jika `Lulus` => set `status_program = 'Lulus'`; jika `Putus Sekolah` => set `status_program = 'Keluar'` + simpan `alasan_berhenti`.
  2. Untuk hasil `Naik Kelas`, `Tinggal Kelas`, atau `Pindah Sekolah`: insert baris `TA tujuan` (`status_program = 'Aktif'`, `peristiwa_pendidikan = NULL`, `tanggal_penetapan = hari ini`, `pic_input = user login`).
  3. Jika ada satu baris gagal => rollback seluruh transaksi dan tampilkan error spesifik per anak.
- **Idempotent:** Menjalankan ulang wizard tidak membuat duplikat (skip anak yang sudah memiliki baris pada `TA tujuan`). Semua perubahan tercatat di audit log.

### 3.9 Export [DIPERBARUI]
Aksi export (XLSX/CSV) pada tabel `MASTER_ANAK`, `RIWAYAT_PENDIDIKAN`, `RIWAYAT_KEGIATAN`, dan `DOKUMEN_ANAK`.
- Hanya tersedia untuk Admin dan PIC.
- Data terscope berdasarkan role/area dan mengikuti filter tabel yang sedang aktif.
- Kolom `no_kk`: Admin penuh, PIC penuh (khusus area sendiri). Viewer tidak memiliki aksi export.
- **[DIPERBARUI] Kolom `no_kk` di file Excel harus di-mask sesuai role yang melakukan export** — bukan hanya di UI. Test wajib memverifikasi nilai cell Excel, bukan hanya HTTP status.
- **[DIPERBARUI] Konfirmasi jumlah sebelum export:** Modal konfirmasi berisi jumlah baris yang akan diekspor.

### 3.10 Penanganan Error & Edge Cases (WAJIB DIUJI)
1. Duplikat (`anak_id`, `tahun_ajaran`) => error validasi ramah, bukan HTTP 500.
2. PIC mengakses `/admin/master-anaks/{id}` anak area lain => `403`. Manipulasi payload Livewire/Relation Manager => tetap ditolak Policy.
3. PIC tanpa `area_aa` => ditolak validasi di `UserResource`.
4. Anak yang soft-deleted tidak muncul di dashboard, pencarian, wizard, export, maupun dropdown.
5. Anak tanpa riwayat pendidikan => status terkini tampil `"Belum ada riwayat"`, UI tidak error, dan anak tidak dihitung pada metrik "Aktif".
6. `tanggal_lahir >= tanggal_terdaftar` => error validasi.
7. `id_folder_dokumen` berupa URL Google Drive => diekstrak dan disimpan ID-nya saja; URL non-Drive => error validasi.
8. Nilai `ref_options` yang dinonaktifkan => record lama tetap tampil normal, tidak bisa dipilih untuk input baru.
9. Wizard: baris `TA tujuan` sudah ada => di-skip; double-click konfirmasi => aman berkat unique constraint + DB transaction + debounce 3 detik.
10. Batas pergantian tahun ajaran 1 Juli dihitung akurat (`TahunAjaran::fromDate('2026-06-30') === '2025/2026'`, `TahunAjaran::fromDate('2026-07-01') === '2026/2027'`).
11. Input teks panjang (cerita) tidak terpotong (mendukung hingga 65.535 karakter).
12. Query agregat dashboard efisien (hindari N+1); halaman dengan 1.000+ anak harus render < 2 detik di local.
13. **[BARU]** `no_kk = null` => `MasterAnak::no_kk_display` mengembalikan `null` tanpa error (bukan exception dari `substr(null,...)`).
14. **[BARU]** Password `"passwordhuruf"` (tanpa angka) => ditolak validasi. Password `"P4ssword123"` => lolos.
15. **[BARU]** Audit log setelah update `no_kk` => field `no_kk` di `properties->old` dan `properties->new` adalah `'[diubah]'`, bukan nilai asli.

### 3.11 Non-Fungsional [DIPERBARUI]
- Semua halaman wajib login; tidak ada route publik selain halaman login Filament.
- `APP_DEBUG=false` di production. Paksa HTTPS di production (`URL::forceScheme('https')`).
- **[BARU] HSTS header:** Di production, tambahkan response header `Strict-Transport-Security: max-age=31536000; includeSubDomains` via middleware.
- **[BARU] Custom error pages:** Buat Filament custom 403 page (teks: `"Anda tidak memiliki akses ke halaman ini."`) dan 404 page (teks: `"Halaman tidak ditemukan."`) — bukan halaman default Filament.
- Backup: sediakan dokumentasi instruksi `mysqldump` cron di `README.md` (tanpa menambah package tambahan).
- UI: Bahasa Indonesia penuh dengan label human-readable.
- **[BARU] Aksesibilitas:** Chart widget wajib punya `aria-label` deskriptif. Tabel wajib punya `<caption>` semantik atau `aria-label`. Warna status badge selalu disertai teks (tidak boleh warna saja).

### 3.12 Out of Scope (PHASE 2 — DILARANG DIBANGUN)
Login donatur, upload file dokumen, tabel KELUARGA terpisah, import CSV data lama, notifikasi email/WA, API eksternal, integrasi Google Drive API, multi-area per PIC, laporan PDF.

---

## 4. DESIGN SYSTEM (dari `design.md`)

> Implementasi penuh ada di `design.md`. Section ini adalah ringkasan wajib yang harus dipenuhi oleh Task 15–17.

### 4.1 Referensi Visual
Design mengikuti pola dari:
- **Portfolio** (`fakrul.dev`): monokromatik, glassmorphism subtle, Material 3 motion, Plus Jakarta Sans.
- **Re-Daily** (`re-daily.my.id`): warm neutral palette, accent 1 warna, floating navbar pill, card border + hover shadow-shift, Fraunces untuk heading, dark/light mode via `data-theme`.

### 4.2 Font
- **UI body:** `Plus Jakarta Sans` (Google Fonts, weight 400/500/600/700/800)
- **Heading editorial:** `Fraunces` (Google Fonts, weight 600/800, optical size 9..144)
- Daftarkan via `->font('Plus Jakarta Sans', provider: GoogleFontProvider::class)` di `AdminPanelProvider`.

### 4.3 Color Tokens
```css
/* LIGHT */
--bg: #f5f5f0; --surface: #ffffff; --ink: #1a1a18;
--sec: #5a5a52; --mut: #9a9a90; --line: rgba(26,26,24,.12);
--accent: #2d7a6e; --accent-soft: rgba(45,122,110,.12);
--status-aktif: #2d7a6e; --status-lulus: #4a7c3f;
--status-berhenti: #c0392b; --status-cuti: #b8860b;
--shadow: 0 10px 34px rgba(26,26,24,.10);
--pill: rgba(255,255,255,.78); --tbtn: rgba(26,26,24,.07);

/* DARK  (selector: html[data-theme=dark] atau .dark) */
--bg: #111210; --surface: #1c1c1a; --ink: #f0f0ea;
--sec: #a8a89e; --mut: #6a6a62; --line: rgba(240,240,234,.12);
--accent: #4db8a8; --accent-soft: rgba(77,184,168,.14);
--status-aktif: #4db8a8; --status-lulus: #6cb55a;
--status-berhenti: #e05a4b; --status-cuti: #d4a52e;
```

### 4.4 Filament Panel Colors
```php
->colors([
    'primary' => Color::hex('#2d7a6e'),
    'danger'  => Color::hex('#c0392b'),
    'success' => Color::hex('#4a7c3f'),
    'warning' => Color::hex('#b8860b'),
])
```

### 4.5 Komponen Wajib
| Komponen | Deskripsi |
|---|---|
| `StatusBadge` | Blade component: pill berwarna + teks, mengikuti §4.3 semantics |
| Stat card | Background `var(--surface)`, border 1.5px `var(--ink)`, radius 22px. Hover: `translate(-3px,-3px)` + shadow shift `6px 6px 0 var(--accent)` |
| Row highlight | Tabel: baris status Keluar/Berhenti → tint merah; Lulus → tint hijau |
| ProfilAnak hero | Avatar inisial + hero card dengan grid layout (lihat §3.6) |
| Dashboard filter | Filter TA + area; wajib persistent via `session()` |
| Empty state | Setiap widget/tabel punya pesan empty state custom Bahasa Indonesia |

### 4.6 Motion
```css
--m3-standard:   cubic-bezier(0.2, 0, 0, 1);
--m3-decelerate: cubic-bezier(0, 0, 0, 1);
--m3-short: 150ms; --m3-medium: 250ms; --m3-long: 400ms;
```
Button active: `transform: scale(0.97)`. Hover card: `translateY(-2px)`. Page load: fade-in `0.4s var(--m3-decelerate)`.

---

## 5. IMPLEMENTATION PLAN (STEP-BY-STEP)

Aturan umum: setiap task diakhiri dengan `php artisan test` hijau dan git commit terpisah. Tulis test bersamaan atau sebelum implementasi.

### Task 1–14 ✅ SELESAI (v1)
Lihat commit history. Task 1–14 sudah diimplementasikan dan diuji.

---

### Task 15 — Custom Filament Theme & Branding [BARU]

**Tujuan:** Menghilangkan tampilan default Filament dan menerapkan design system dari `design.md`.

**Langkah:**
1. Jalankan `php artisan make:filament-theme` → generate `resources/css/filament/admin/theme.css`.
2. Daftarkan Google Fonts: Plus Jakarta Sans + Fraunces di `theme.css` via `@import`.
3. Paste semua CSS token dari §4.3 ke `theme.css`. Override Filament defaults:
   - Sidebar background, border, nav item active/hover
   - Topbar background dan border
   - Card/widget border radius dan padding
   - Button border radius (pill → `999px`)
   - Form input focus ring warna accent
4. Set di `AdminPanelProvider`:
   ```php
   ->viteTheme('resources/css/filament/admin/theme.css')
   ->colors([...])  // §4.4
   ->font('Plus Jakarta Sans', provider: GoogleFontProvider::class)
   ->darkMode(true)
   ->brandName('SIAA')
   ->favicon(asset('images/favicon.svg'))
   ```
5. Buat favicon SVG sederhana (inisial "S" dengan background accent teal) di `public/images/favicon.svg`.
6. Tambahkan dark mode toggle di panel: `->darkMode(true)` sudah cukup untuk Filament menampilkan tombol toggle.

**Verifikasi:**
- Panel tidak lagi menggunakan warna amber/orange default Filament.
- Primary color adalah sage teal (`#2d7a6e`).
- Font panel adalah Plus Jakarta Sans.
- Favicon custom tampil di browser tab.
- Dark mode toggle berfungsi; warna dark mode konsisten dengan token §4.3.
- `php artisan test` tetap hijau (tidak ada perubahan logika, hanya CSS/config).

---

### Task 16 — StatusBadge, Row Highlight & Tabel UX [BARU]

**Tujuan:** Menerapkan komponen visual status berwarna, row highlight, kolom default tersembunyi, dan UX improvement tabel.

**Langkah:**

1. **Buat `StatusBadge` Blade component** (`app/View/Components/StatusBadge.php` + `resources/views/components/status-badge.blade.php`):
   - Props: `string $status`, `?string $label = null`
   - Mapping status → warna CSS variable + teks label Indonesia
   - Output: `<span class="badge-status badge-{aktif|lulus|berhenti|cuti}">...</span>`
   - CSS class `.badge-status` di `theme.css`: pill, font 0.75rem, uppercase, border 1px currentColor, background tint 10%.

2. **MasterAnakResource — kolom default visible:**
   - Set `->toggleable(isToggledHiddenByDefault: true)` untuk kolom `jenis_kelamin`, `tanggal_lahir`, `tanggal_terdaftar`.
   - Kolom wajib visible: `id_anak`, `nama_anak`, `area_aa`, kolom status terkini.
   - Search placeholder: `"Cari nama anak atau ID (AA-XXXXX)..."`.

3. **Row color berdasarkan status terkini:**
   Gunakan Filament `->color()` callback di tabel atau override row class. Status `Keluar` → `danger`, status `Lulus` → `success`, status `Cuti` → `warning`, status `Aktif` → default.

4. **Eager loading di MasterAnakResource:**
   ```php
   public static function getEloquentQuery(): Builder
   {
       return parent::getEloquentQuery()
           ->with(['riwayatPendidikanTerkini'])
           ->withoutGlobalScopes([SoftDeletingScope::class]);
   }
   ```
   Tambahkan relasi `riwayatPendidikanTerkini` di model: `hasOne(RiwayatPendidikan::class, 'anak_id')->latestOfMany('tahun_ajaran')`.

5. **Konfirmasi bulk export:**
   Gunakan Filament `ExportBulkAction` dengan custom `->requiresConfirmation()` dan `->modalDescription(fn($records) => "Anda akan mengekspor {$records->count()} data. Lanjutkan?")`.

6. **Field hint `no_kk`:**
   Tambahkan `->helperText('16 digit angka. Akan ditampilkan sebagian untuk Viewer.')` di form field `no_kk`.

7. **Empty state custom:**
   Setiap resource tambahkan `->emptyStateHeading('Belum ada data')` dan `->emptyStateDescription(...)` yang deskriptif per konteks.

**Verifikasi:**
- Baris status Keluar/Berhenti tampil dengan tint merah di tabel.
- Baris status Lulus tampil dengan tint hijau.
- Kolom `jenis_kelamin`, `tanggal_lahir`, `tanggal_terdaftar` tersembunyi by default, bisa di-toggle.
- Eager load: query tabel MasterAnak tidak trigger N+1 untuk status terkini (gunakan `DB::getQueryLog()` di test untuk verifikasi jumlah query).
- `php artisan test` hijau.

---

### Task 17 — ProfilAnak Hero Card & Dashboard Polish [BARU]

**Tujuan:** Redesign layout ProfilAnak dan polish dashboard (filter persistent, empty state, stat card, widget avatar).

**Langkah:**

1. **ProfilAnak Hero Card:**
   - Tambahkan `Section` baru di bagian paling atas halaman ProfilAnak berisi:
     - Avatar inisial (dua huruf pertama `nama_anak`) dengan background `var(--accent)`.
     - `id_anak` dan `nama_anak` dalam font besar (Fraunces jika memungkinkan via `font-family` CSS).
     - `StatusBadge` component untuk status program terkini.
     - Info ringkas: area, tingkat + kelas, tahun ajaran terkini.
   - Gunakan CSS custom dari `theme.css` untuk style `.profil-hero`, `.profil-avatar`.

2. **Dashboard — filter persistent:**
   - Di `Dashboard.php`, override `getFilters()` atau Livewire `mount()` untuk load initial value dari `session('dashboard_filter_ta')` dan `session('dashboard_filter_area')`.
   - Saat filter berubah, simpan ke session.

3. **Dashboard — stat card styling:**
   - Override widget view atau tambahkan CSS di `theme.css` untuk `.fi-wi-stats-overview-stat`:
     - Border `1.5px solid var(--ink)`, radius `22px`.
     - Angka stat pakai font `Fraunces` (via CSS `font-family` override).
     - Hover: `transform: translate(-3px,-3px); box-shadow: 6px 6px 0 var(--accent)`.

4. **Dashboard — chart colors:**
   - `StatusProgramChart`: map `Aktif` → `#2d7a6e`, `Lulus` → `#4a7c3f`, `Keluar` → `#c0392b`, `Cuti` → `#b8860b` di `getDatasets()` color array.
   - `PendidikanChart`: pakai palet warna berbeda per bar (SD, SMP, SMA, SMK, Lainnya).

5. **Dashboard — KegiatanTerbaru avatar inisial:**
   - Di view/template widget, tampilkan avatar inisial 2 huruf per item, style konsisten dengan ProfilAnak avatar.
   - Tambahkan `->cacheFor(now()->addMinutes(5))` di `getTableQuery()` atau override `getCachedTableQuery()`.

6. **Dashboard — empty state custom:**
   - Setiap widget dan tabel di dashboard: `->emptyStateHeading(...)` dan `->emptyStateDescription(...)` Bahasa Indonesia.

7. **Custom error pages 403 & 404:**
   - Buat `resources/views/errors/403.blade.php` dan `404.blade.php` yang sesuai dengan styling panel (minimal: judul, pesan, tombol kembali ke dashboard).
   - Daftarkan di `AppServiceProvider::boot()` via `Response::error()` atau via Filament `->renderHook()` jika diperlukan.

8. **HSTS Header:**
   - Buat `app/Http/Middleware/HstsMiddleware.php`:
     ```php
     public function handle($request, Closure $next) {
         $response = $next($request);
         if (app()->isProduction()) {
             $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
         }
         return $response;
     }
     ```
   - Daftarkan di `bootstrap/app.php` di grup `web`.

**Verifikasi:**
- ProfilAnak halaman: hero card muncul di atas, avatar tampil dengan inisial yang benar.
- Status badge berwarna sesuai semantics (teal=aktif, hijau=lulus, merah=berhenti).
- Dashboard filter: set ke TA 2024/2025, refresh halaman, filter masih 2024/2025.
- Stat card: angka statistik pakai Fraunces (periksa via browser DevTools computed style).
- Chart StatusProgram: warna slice `Aktif` adalah `#2d7a6e` atau variannya.
- Widget KegiatanTerbaru: avatar inisial tampil di setiap item.
- Empty state: tampilkan pesan custom saat data kosong di widget.
- Error 403 dan 404 menggunakan halaman custom (bukan Filament default).
- `php artisan test` hijau.

---

### Task 18 — Security & Code Quality Hardening [BARU]

**Tujuan:** Menutup semua lubang security dan code quality dari critique §6, §7, dan §8.

**Langkah:**

1. **Audit log masking `no_kk` (fix definitif):**
   - Di `MasterAnak`, tambahkan atau perbaiki `tapActivity`:
     ```php
     public function tapActivity(Activity $activity, string $eventName): void
     {
         $props = $activity->properties;
         foreach (['old', 'new'] as $key) {
             if ($props->has("attributes.{$key}.no_kk") || $props->has("{$key}.no_kk")) {
                 $activity->properties = $props->map(function ($val, $k) {
                     if (is_array($val) && array_key_exists('no_kk', $val)) {
                         $val['no_kk'] = '[diubah]';
                     }
                     return $val;
                 });
             }
         }
     }
     ```
   - Verifikasi dengan test: update `no_kk` lalu ambil `Activity::latest()->first()->properties` dan assert tidak ada nilai asli `no_kk`.

2. **Password complexity:**
   - Di `UserResource` form field password: `->rule(Password::min(10)->mixedCase()->numbers())`.
   - Di `AuthServiceProvider` atau via Filament auth config: set password rule default.

3. **`MaskKk::maskForUser()` null-safe:**
   - Pastikan jika `$anak->no_kk` adalah `null`, method mengembalikan `null` tanpa error.
   - Tambahkan: `if (is_null($this->no_kk)) return null;` di awal method atau di accessor.

4. **Rate limit bulk export dan wizard:**
   - Tambahkan rate limiter di `AppServiceProvider::boot()`:
     ```php
     RateLimiter::for('export', fn($request) => Limit::perMinute(3)->by($request->user()?->id));
     RateLimiter::for('wizard', fn($request) => Limit::perMinute(1)->by($request->user()?->id));
     ```
   - Apply di action atau page masing-masing.

5. **N+1 KegiatanTerbaru widget:**
   - `getTableQuery()` harus `->with(['anak:id,nama_anak'])`.
   - Tambahkan `cacheFor(now()->addMinutes(5))` jika Filament versi mendukung, atau implementasi manual dengan `Cache::remember()`.

6. **N+1 MasterAnak status terkini:**
   - Pastikan relasi `riwayatPendidikanTerkini` sudah di-eager load di `getEloquentQuery()` Resource (dari Task 16). Jika belum, perbaiki di sini.
   - Test: gunakan `DB::enableQueryLog()` sebelum render tabel 20 baris, verifikasi jumlah query tidak bertumbuh linear.

**Verifikasi (test wajib):**
- `AuditLogNoKkTest`: update `no_kk` → cek `activity_log.properties` tidak ada nilai asli no_kk.
- `PasswordValidationTest`: `"passwordhuruf"` ditolak, `"P4ssword123"` diterima.
- `MaskKkTest`: `no_kk = null` → `no_kk_display` = `null` tanpa exception.
- `RateLimitTest`: 4 request export dalam 1 menit oleh user yang sama → request ke-4 ditolak (429).
- N+1 test: render tabel 20 baris MasterAnak → query count ≤ N+3 (bukan N+20).
- `php artisan test` hijau.

---

### Task 19 — Policy Unit Tests, Export Mask Test & QA Final [BARU]

**Tujuan:** Menutup gap testing dari critique §8, verifikasi semua fix Task 15–18, dan QA final menyeluruh.

**Langkah:**

1. **Policy unit tests** (`tests/Unit/Policies/`):
   - `MasterAnakPolicyTest`: test setiap method (`viewAny`, `view`, `create`, `update`, `delete`, `restore`, `forceDelete`) untuk ketiga role (Admin, PIC area sendiri, PIC area lain, Viewer).
   - `RiwayatPendidikanPolicyTest`: test update/delete oleh PIC di luar area → ditolak.
   - `UserPolicyTest`: PIC/Viewer tidak bisa `create` atau `update` user.
   - Minimal 15 test cases di file Policy test.

2. **Export mask test:**
   - `ExportNoKkTest`: Jalankan export sebagai Viewer → ambil file Excel hasil → parse cell `no_kk` menggunakan `PhpSpreadsheet` atau cek raw output → assert nilai tidak mengandung angka lengkap 16 digit asli.
   - Export sebagai PIC untuk area sendiri → `no_kk` tampil penuh di file.
   - Export sebagai PIC untuk area lain → tidak ada data (scope memfilter).

3. **Concurrent wizard test:**
   - `KenaikanKelasWizardConcurrentTest`: Simulasikan 2 instance wizard yang memproses anak yang sama secara bersamaan (gunakan dua transaksi terpisah dalam test) → verifikasi unique constraint mencegah duplikat dan hanya satu yang berhasil.

4. **Checklist §3.10 final** — verifikasi satu per satu:
   - [ ] Item 1-15 dari §3.10 semua lolos test.
   - [ ] `no_kk = null` aman (item 13).
   - [ ] Password complexity (item 14).
   - [ ] Audit log masking (item 15).

5. **Route audit:**
   ```bash
   php artisan route:list --except-vendor
   ```
   Pastikan tidak ada route publik selain `GET /admin/login`.

6. **Checklist aksesibilitas:**
   - Chart widget ada `aria-label`.
   - Status badge selalu ada teks, bukan warna saja.

**Verifikasi:**
- `php artisan test` 100% hijau termasuk semua test baru Task 15–19.
- Minimal total test: **80+ tests** (dari 54 sebelumnya + test baru).
- Tidak ada fitur Phase 2 yang terbangun.
- Nilai asli `no_kk` tidak muncul di `activity_log`.
- Panel menggunakan custom theme — tidak ada warna amber default Filament.

---

## 6. RINGKASAN PERUBAHAN v1 → v2

| # | Critique Issue | Fix di Task |
|---|---|---|
| UI default Filament | Custom theme, font, favicon, color | 15 |
| Tidak ada dark mode | `->darkMode(true)` + CSS tokens | 15 |
| ProfilAnak layout datar | Hero card + avatar + status badge | 17 |
| Status badge tidak berwarna | `StatusBadge` component + semantic colors | 16 |
| Dashboard filter tidak persistent | Simpan ke `session()` | 17 |
| Widget empty state jelek | Custom empty state text Bahasa Indonesia | 16, 17 |
| Tabel kolom terlalu banyak | `toggleable(isToggledHiddenByDefault)` | 16 |
| Tidak ada row highlight status | Filament `->color()` callback | 16 |
| Bulk export tanpa konfirmasi | `->requiresConfirmation()` + count | 16 |
| `alasan_berhenti` tidak conditional | `->hidden(fn(...))` di form | 3.3 (diperbarui) |
| Wizard step 3 tidak ada diff | Ringkasan per hasil + debounce button | 3.8 (diperbarui) |
| Audit log expose `no_kk` raw | `tapActivity` masking | 18 |
| Password hanya panjang | `Password::min(10)->mixedCase()->numbers()` | 18 |
| `no_kk = null` potential crash | Null-safe accessor | 18 |
| N+1 status terkini | Eager load `riwayatPendidikanTerkini` | 16, 18 |
| N+1 widget kegiatan | `->with(['anak'])` + cache | 18 |
| Rate limit hanya login | Rate limit export + wizard | 18 |
| Tidak ada Policy unit test | `tests/Unit/Policies/` | 19 |
| Export tidak test cell nilai | `ExportNoKkTest` parse Excel | 19 |
| Concurrent wizard tidak ditest | `KenaikanKelasWizardConcurrentTest` | 19 |
| HSTS header belum ada | `HstsMiddleware` di production | 17 |
| Custom 403/404 missing | Blade error views | 17 |
| `no_kk` hint teks tidak ada | `->helperText(...)` di form | 16 |
| Chart warna tidak semantik | Warna per status/tingkat di dataset | 17 |
| Avatar KegiatanTerbaru | Inisial per item | 17 |
| Aksesibilitas: chart aria-label | `aria-label` di chart widget | 19 |

---

### Task 20 — What-If Hardening, Session Revocation & Detail UX Polish [BARU]

**Tujuan:** Menjamin keamanan sesi berjalan, konsistensi penuh `design.md` hingga komponen kecil (pagination, modal, dropdown, tabs), dan kelancaran workflow pengguna di semua role.

**Skenario What-If & Solusi:**
1. **What-If User dinonaktifkan saat masih login:** `Authenticate` middleware Filament mengecek `User::canAccessPanel()` (`is_active`) pada setiap request; jika `false`, langsung ditolak (`403`).
2. **What-If Direktori ProfilAnak terlalu panjang:** Terapkan `WithPagination` (`paginate(6)`) dengan reset page otomatis saat `$search` atau `$areaFilter` berubah, kontrol `.siaa-control`, dan shortcut `"+ Tambah Anak"` + `"Kelola Riwayat & Dokumen"`.
3. **What-If Detail ProfilAnak masih pakai warna/card default lama:** Selaraskan 5 section detail (`Identitas`, `Pendidikan Terkini`, `Riwayat Pendidikan`, `Riwayat Kegiatan`, `Dokumen`) memakai `.fi-section`, heading `.siaa-serif`, dan tombol sage-teal pill (`bg-primary-600 rounded-full`).
4. **What-If Komponen sekunder merusak tema (Pagination, Modal, Dropdown, Tabs):** Tambahkan styling pill pagination, modal `26px` + shift-shadow, dropdown `18px`, dan badge pill di `theme.css`.
5. **What-If Wizard diklik berulang cepat / API Livewire ditembak langsung:** Enforce `RateLimiter::tooManyAttempts('wizard:' . Auth::id(), 1)` di `KenaikanTahunAjaran::execute()`.
6. **What-If Tabel melebar di layar laptop:** Font tabel `0.8rem`, header `0.72rem`, padding compact `0.55rem 0.75rem`.

**Verifikasi:** `tests/Feature/Task20WhatIfAndFlowTest.php` + seluruh suite (`php artisan test`) 100% hijau.
