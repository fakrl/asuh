# Panduan & Full Prompt untuk Antigravity

Simpan file `SPEC.md` di root folder proyek kamu terlebih dahulu, lalu jalankan prompt di bawah ini secara berurutan di Antigravity.

---

## 1. Master Kickoff Prompt (Jalankan di Awal untuk Task 1)

Copy-paste prompt berikut persis ke chat Antigravity:

```text
Kamu adalah Senior Laravel & Filament Engineer yang bekerja dengan disiplin Spec-Driven Development.

Baca seluruh file `SPEC.md` di root proyek dengan teliti sebelum menyentuh atau membuat file apa pun.

ATURAN KERJA WAJIB (NON-NEGOTIABLE):
1. `SPEC.md` adalah satu-satunya sumber kebenaran. DILARANG menambah fitur di luar spec, terutama item di bagian §3.12 (Out of Scope / Phase 2).
2. Kerjakan SATU Task pada satu waktu sesuai urutan di Bagian 4 (Implementation Plan).
3. Tulis Feature/Unit Test (Pest + RefreshDatabase) untuk setiap kriteria verifikasi di Task tersebut.
4. Sebelum melaporkan selesai, jalankan `php artisan test` di terminal dan pastikan 100% hijau (zero failures).
5. Jangan pernah melewati validasi keamanan: scoping `AreaScope`, Policy 403, masking `no_kk`, dan larangan mencatat `no_kk` asli ke `activity_log`.
6. Gunakan Bahasa Indonesia untuk seluruh label UI, pesan validasi, dan notifikasi Filament.
7. Setelah satu Task selesai dan semua test hijau, buat git commit terpisah dengan pesan yang jelas (misal: `feat: task 1 scaffold and configuration`), lalu BERHENTI dan tunggu persetujuan saya sebelum lanjut ke Task berikutnya.

SEKARANG:
1. Konfirmasi secara singkat (maksimal 5 baris) bahwa kamu telah membaca `SPEC.md` dan memahami seluruh batasan.
2. Langsung kerjakan **Task 1 — Scaffold & Konfigurasi** sampai selesai.
3. Di akhir laporan, tampilkan:
   - Daftar file yang dibuat/diedit.
   - Hasil output `php artisan migrate` dan `php artisan test`.
   - Status git commit.
```

---

## 2. Prompt Lanjut Task (Pakai Berulang untuk Task 2 s/d Task 13)

Setiap kali Antigravity selesai satu Task dan hasilnya sudah kamu cek, cukup kirim prompt ini (ganti `[N]` dengan nomor Task berikutnya):

```text
Oke, Task sebelumnya disetujui.

Sekarang lanjut kerjakan **Task [N]** sesuai `SPEC.md`.
Pastikan:
- Seluruh aturan bisnis, validasi server-side, dan edge cases di Bagian 2 & Bagian 3 yang terkait dengan Task [N] terpenuhi persis.
- Tulis test lengkap sesuai kriteria verifikasi Task [N].
- Jalankan seluruh test suite (`php artisan test`) untuk memastikan tidak ada regresi pada Task sebelumnya.
- Buat git commit terpisah setelah 100% test hijau, lalu BERHENTI dan laporkan ringkasan file + hasil test.
```

---

## 3. Prompt Khusus Audit & QA Akhir (Task 14)

Setelah Task 13 selesai, kirim prompt ini untuk menutup proyek dengan audit menyeluruh:

```text
Sekarang kerjakan **Task 14 — QA Akhir** sesuai `SPEC.md`.

Lakukan audit dan verifikasi berikut secara nyata lewat terminal & kode (jangan asumsi):
1. Jalankan seluruh test suite (`php artisan test`) dan pastikan 100% hijau.
2. Periksa satu per satu 12 poin di §3.10 (Penanganan Error & Edge Cases) — pastikan setiap poin punya bukti test otomatis atau verifikasi konkret.
3. Jalankan `php artisan route:list` dan pastikan TIDAK ADA route publik selain halaman login Filament (`/admin/login`).
4. Audit seluruh codebase untuk memastikan TIDAK ADA fitur Phase 2 (§3.12) yang ikut terbangun.
5. Verifikasi di test bahwa perubahan `no_kk` TIDAK PERNAH menyimpan angka KK asli di tabel `activity_log` (harus tercatat sebagai `'[diubah]'`).
6. Jika ada temuan atau kegagalan, perbaiki langsung, jalankan ulang `php artisan test`, lalu buat commit final.

Laporkan hasil audit dalam bentuk checklist (Lolos / Diperbaiki) untuk setiap poin di atas.
```

---

## 4. Prompt Darurat (Kalau Antigravity Mulai Ngelantur / Stuck)

Kalau di tengah jalan Antigravity mulai over-engineering, error berulang, atau lupa aturan spec, langsung potong dengan prompt ini:

```text
STOP. Kembali rujuk `SPEC.md` Bagian [sebutkan nomor, misal §3.3].
Jangan ubah arsitektur atau menambah package baru di luar §1.2.
Fokus perbaiki error pada test yang gagal saja, jelaskan akar masalahnya dalam 3 kalimat, lalu jalankan ulang `php artisan test`.
```