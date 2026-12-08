# rubi.id — Ruang Belajar & Ujian

Platform pembelajaran SMA yang menyatukan materi, ujian harian, absensi, dan
penilaian dalam satu sistem, sesuai laporan produk (ERD, stories, dan form
validation).

## Teknologi

| Bagian | Teknologi |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3) |
| Database | MySQL 8 (port 3307, database `rubi`) |
| Frontend | Tailwind CSS 4 + Vite 8 |
| Excel | PhpSpreadsheet 5.10 (import & export) |

## Menjalankan

```bash
# 1. Pastikan MySQL jalan (Laragon: port 3307)
# 2. Siapkan database + data demo
php artisan migrate:fresh --seed

# 3. Build aset frontend
npm install && npm run build

# 4. Jalankan server
php artisan serve
```

Buka http://127.0.0.1:8000

### Kredensial demo

| Peran | Login | Password |
| --- | --- | --- |
| Guru | `guru@rubi.id` | `password123` |
| Siswa | `221011230001` (atau nama lengkap) | `password123` |
| Siswa menunggu | `221011230008` | `password123` |

## Skema database

Mengikuti ERD pada laporan produk. Kolom tambahan ditandai dengan `(+)` --
semuanya dibutuhkan agar cerita pada laporan benar-benar dapat dijalankan.

```
tahun_ajaran ──< rombel ──< siswa ──< hasil_ujian >── ujian >── guru
                             │                         │
                             └──< absensi              └──< soal >── materi
```

| Tabel | Isi |
| --- | --- |
| `tahun_ajaran` | tahun, semester, aktif |
| `rombel` | nama, kelas, tahun ajaran |
| `guru` | nama, email, password_hash |
| `siswa` | nama_lengkap, nis, rombel, status, **(+) password_hash** |
| `ujian` | nama, mapel, rombel, guru, jadwal, durasi_menit, **(+) kkm**, aktif |
| `materi` | kelas, judul, jenis, mapel, **(+) deskripsi, file_path** |
| `soal` | pertanyaan, **(+) opsi (json)**, kunci_jawaban, **(+) bobot** |
| `hasil_ujian` | siswa, ujian, nilai, status_kkm, **(+) jawaban, ragu, mulai, selesai** |
| `absensi` | siswa, tanggal, status, keterangan |

Tambahan kunci: `absensi` unik per `(id_siswa, tanggal)`,
`hasil_ujian` unik per `(id_siswa, id_ujian)` -- mencegah jawaban ganda.

## Fitur

**Siswa**

1. Registrasi mandiri -- NIS yang sudah terdaftar di data rombel langsung aktif,
   selain itu menunggu persetujuan guru.
2. Dashboard: rata-rata nilai, peringkat kelas, ujian mendatang, absensi 7 hari.
3. Ujian harian dengan timer, tandai ragu, auto-save draft, dan auto-submit
   saat waktu habis. Nilai dihitung otomatis dari bobot jawaban benar.
4. Klasemen otomatis per rombel.
5. Materi pembelajaran sesuai kelas, dengan pencarian dan filter jenis.

**Guru**

6. Panel administrasi: ringkasan sistem, setujui/tolak pendaftaran siswa.
7. Manajemen ujian & soal: buat ujian, atur KKM, tambah butir soal.
8. Absensi per rombel per tanggal (Hadir/Izin/Sakit/Alpa + keterangan).
9. Rekap nilai + export ke Excel.
10. Import data siswa massal dari Excel/CSV.
11. Manajemen rombel, tahun ajaran, dan materi.

## Pengujian

```bash
php artisan test
```

52 feature test menutup seluruh cerita pada laporan produk: alur registrasi dan
persetujuan, penilaian otomatis, KKM, ranking, validasi absensi, import/export
Excel, serta pemisahan hak akses siswa vs guru.

## Catatan implementasi

Beberapa detail yang mudah salah dan sudah diperbaiki — berguna kalau nanti
kode ini dilanjutkan:

- **Nilai** = `(bobot jawaban benar / total bobot) × 100`. Status KKM diambil
  dari `ujian.kkm` (default 75).
- **Ranking** diurutkan dengan `uasort` + perbandingan numerik. `arsort` bawaan
  PHP membandingkan nilai sebagai string pada array asosiatif, sehingga
  "60.00" ikut terbalik oleh "100.00".
- **Absensi** memakai `whereDate` untuk pencocokan tanggal, bukan
  `updateOrCreate` dengan tanggal mentah, karena kolom di-cast sebagai `date`.
- **Sesi ganda** dicegah saat login (guru masuk → sesi siswa keluar), bukan di
  middleware per-request — middleware yang logout tiap request akan
  menghilangkan sesinya sendiri pada request berikutnya.
- **Ekspresi `match` multi-baris** di dalam `{{ }}` merusak parser Blade; pakai
  `@php` terlebih dulu lalu print vari hasilnya.
- **Validasi wildcard** (`status.*`) tanpa pesan kustom membocorkan string mentah
  `validation.required` ke layar.
- **Route controller** harus memakai `[Controller::class, 'method']`, bukan
  `fn () => Controller::method()` yang dipanggil statis.