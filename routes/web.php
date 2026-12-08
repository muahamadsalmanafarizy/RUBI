<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\SiswaController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', fn () => redirect()->route('login'));

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ---------------- Siswa ----------------
Route::middleware(['auth:siswa', 'role:siswa'])->prefix('siswa')->name('siswa.')->group(function () {
    Route::get('/', [SiswaController::class, 'dashboard'])->name('dashboard');
    Route::get('/ujian', [SiswaController::class, 'daftarUjian'])->name('ujian');
    Route::get('/ujian/{ujian}/kerjakan', [SiswaController::class, 'kerjakan'])->name('ujian.kerjakan');
    Route::get('/ujian/{ujian}/gform', [SiswaController::class, 'bukaGform'])->name('ujian.gform');
    Route::post('/ujian/{ujian}/draft', [SiswaController::class, 'simpanDraft'])->name('ujian.draft');
    Route::post('/ujian/{ujian}/kumpulkan', [SiswaController::class, 'kumpulkan'])->name('ujian.kumpulkan');
    Route::get('/ujian/{ujian}/hasil', [SiswaController::class, 'hasil'])->name('hasil');
    Route::get('/materi', [SiswaController::class, 'materi'])->name('materi');
    Route::get('/profil', [SiswaController::class, 'profilForm'])->name('profil');
    Route::post('/profil', [SiswaController::class, 'profilUpdate'])->name('profil.update');
});

// ---------------- Guru ----------------
Route::middleware(['auth:guru', 'role:guru'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/', [GuruController::class, 'dashboard'])->name('dashboard');

    // Profil guru
    Route::get('/profil', [GuruController::class, 'profilForm'])->name('profil');
    Route::post('/profil', [GuruController::class, 'profilUpdate'])->name('profil.update');

    // Verifikasi akun siswa
    Route::post('/siswa/{siswa}/setujui', [GuruController::class, 'setujui'])->name('siswa.setujui');
    Route::post('/siswa/{siswa}/tolak', [GuruController::class, 'tolak'])->name('siswa.tolak');
    Route::delete('/siswa/{siswa}', [GuruController::class, 'siswaHapus'])->name('siswa.hapus');

    // Ujian & soal
    Route::get('/ujian', [GuruController::class, 'ujianIndex'])->name('ujian.index');
    Route::get('/ujian/tambah', [GuruController::class, 'ujianTambah'])->name('ujian.tambah');
    Route::get('/ujian/{ujian}/edit', [GuruController::class, 'ujianEdit'])->name('ujian.edit');
    Route::post('/ujian/simpan', [GuruController::class, 'ujianSimpan'])->name('ujian.simpan');
    Route::post('/ujian/{ujian}/update', [GuruController::class, 'ujianSimpan'])->name('ujian.update');
    Route::delete('/ujian/{ujian}', [GuruController::class, 'ujianHapus'])->name('ujian.hapus');
    Route::patch('/ujian/{ujian}/toggle', [GuruController::class, 'ujianToggleStatus'])->name('ujian.toggle');
    Route::get('/ujian/{ujian}/soal', [GuruController::class, 'soalIndex'])->name('soal.index');
    Route::post('/ujian/{ujian}/soal', [GuruController::class, 'soalSimpan'])->name('soal.simpan');
    Route::delete('/soal/{soal}', [GuruController::class, 'soalHapus'])->name('soal.hapus');
    Route::get('/ujian/{ujian}/gform', [GuruController::class, 'ujianGformForm'])->name('ujian.gform');
    Route::post('/ujian/{ujian}/gform', [GuruController::class, 'ujianGformSimpan'])->name('ujian.gform.simpan');
    Route::post('/ujian/{ujian}/gform/upload', [GuruController::class, 'ujianGformUpload'])->name('ujian.gform.upload');
    Route::post('/ujian/{ujian}/gform/sync', [GuruController::class, 'ujianGformSync'])->name('ujian.gform.sync');
    Route::post('/ujian/{ujian}/gform/nilai-manual', [GuruController::class, 'ujianGformNilaiManual'])->name('ujian.gform.nilai-manual');

    // Absensi
    Route::get('/absensi', [GuruController::class, 'absensiForm'])->name('absensi');
    Route::post('/absensi', [GuruController::class, 'absensiSimpan'])->name('absensi.simpan');

    // Rekap nilai
    Route::get('/rekap', [GuruController::class, 'rekap'])->name('rekap');
    Route::post('/rekap/tambah-nilai', [GuruController::class, 'rekapTambahNilai'])->name('rekap.tambah-nilai');
    Route::post('/rekap/update-nilai', [GuruController::class, 'rekapUpdateNilai'])->name('rekap.update-nilai');
    Route::delete('/rekap/hapus-nilai', [GuruController::class, 'rekapHapusNilai'])->name('rekap.hapus-nilai');
    Route::post('/rekap/import-gform', [GuruController::class, 'rekapImportGform'])->name('rekap.import-gform');
    Route::get('/rekap/export', [GuruController::class, 'rekapExport'])->name('rekap.export');

    // Import & materi & rombel
    Route::get('/import', [GuruController::class, 'importForm'])->name('import');
    Route::post('/import', [GuruController::class, 'importProses'])->name('import.proses');
    Route::get('/materi', [GuruController::class, 'materiIndex'])->name('materi');
    Route::post('/materi', [GuruController::class, 'materiSimpan'])->name('materi.simpan');
    Route::delete('/materi/{materi}', [GuruController::class, 'materiHapus'])->name('materi.hapus');
    Route::get('/rombel', [GuruController::class, 'rombelIndex'])->name('rombel');
    Route::post('/rombel', [GuruController::class, 'rombelSimpan'])->name('rombel.simpan');
    Route::delete('/rombel/{rombel}', [GuruController::class, 'rombelHapus'])->name('rombel.hapus');
});