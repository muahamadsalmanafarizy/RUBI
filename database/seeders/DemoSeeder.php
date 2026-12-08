<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\HasilUjian;
use App\Models\Materi;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\TahunAjaran;
use App\Models\Ujian;
use App\Models\User;
use App\Services\UserSyncService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            DB::table('nilai_siswa')->delete();
            DB::table('hasil_ujian')->delete();
            DB::table('absensi')->delete();
            DB::table('soal')->delete();
            DB::table('materi')->delete();
            DB::table('ujian')->delete();
            DB::table('siswa')->delete();
            DB::table('rombel')->delete();
            DB::table('guru')->delete();
            DB::table('tahun_ajaran')->delete();
            DB::table('users')->delete();

            // 1. Tahun ajaran
            $ta = TahunAjaran::create(['tahun' => '2025/2026', 'semester' => 'Ganjil', 'aktif' => true]);

            // 2. Guru
            $guru = Guru::create([
                'nama' => 'Budi Santoso, S.Pd.',
                'email' => 'guru@rubi.id',
                'rayon' => 'Ciawi 1',
                'password_hash' => 'password123',
            ]);
            UserSyncService::syncGuru($guru, 'password123');

            $guru2 = Guru::create([
                'nama' => 'Siti Aminah, S.Pd.',
                'email' => 'siti@rubi.id',
                'rayon' => 'Cisarua 2',
                'password_hash' => 'password123',
            ]);
            UserSyncService::syncGuru($guru2, 'password123');

            // 3. Rombel sesuai request user:
            // PPLG X-1, PPLG X-2, PPLG X-3, PPLG X-4, TJKT X-1, TJKT X-2, HTL X-1, HTL X-2
            $rombelList = [
                'PPLG X-1' => Rombel::create(['nama' => 'PPLG X-1', 'kelas' => '10', 'id_tahun_ajaran' => $ta->id_tahun_ajaran]),
                'PPLG X-2' => Rombel::create(['nama' => 'PPLG X-2', 'kelas' => '10', 'id_tahun_ajaran' => $ta->id_tahun_ajaran]),
                'PPLG X-3' => Rombel::create(['nama' => 'PPLG X-3', 'kelas' => '10', 'id_tahun_ajaran' => $ta->id_tahun_ajaran]),
                'PPLG X-4' => Rombel::create(['nama' => 'PPLG X-4', 'kelas' => '10', 'id_tahun_ajaran' => $ta->id_tahun_ajaran]),
                'TJKT X-1' => Rombel::create(['nama' => 'TJKT X-1', 'kelas' => '10', 'id_tahun_ajaran' => $ta->id_tahun_ajaran]),
                'TJKT X-2' => Rombel::create(['nama' => 'TJKT X-2', 'kelas' => '10', 'id_tahun_ajaran' => $ta->id_tahun_ajaran]),
                'HTL X-1'  => Rombel::create(['nama' => 'HTL X-1', 'kelas' => '10', 'id_tahun_ajaran' => $ta->id_tahun_ajaran]),
                'HTL X-2'  => Rombel::create(['nama' => 'HTL X-2', 'kelas' => '10', 'id_tahun_ajaran' => $ta->id_tahun_ajaran]),
            ];

            $r10a = $rombelList['PPLG X-1'];
            $r10b = $rombelList['PPLG X-2'];

            // 4. Siswa
            $daftar = [
                ['Ahmad Fauzi', '221011230001', $r10a->id_rombel, 'Ciawi 1', 'aktif', 'password123'],
                ['Bunga Lestari', '221011230002', $r10a->id_rombel, 'Ciawi 2', 'aktif', 'password123'],
                ['Citra Dewi', '221011230003', $r10a->id_rombel, 'Cisarua 1', 'aktif', 'password123'],
                ['Dimas Anggara', '221011230004', $r10a->id_rombel, 'Cicurug 3', 'aktif', 'password123'],
                ['Eka Putri', '221011230005', $r10a->id_rombel, 'Tajur 2', 'aktif', 'password123'],
                ['Fajar Hidayat', '221011230006', $r10b->id_rombel, 'Wikrama 1', 'aktif', 'password123'],
                ['Gita Rahma', '221011230007', $r10b->id_rombel, 'Wikrama 2', 'aktif', 'password123'],
                ['Hendra Wijaya', '221011230008', $r10b->id_rombel, 'Ciawi 3', 'menunggu', 'password123'],
                ['Indah Lestari', '221011230009', $rombelList['TJKT X-1']->id_rombel, 'Cisarua 2', 'aktif', 'password123'],
                ['Joko Susilo', '221011230010', $rombelList['TJKT X-2']->id_rombel, 'Tajur 1', 'aktif', 'password123'],
                ['Kirana Dewi', '221011230011', $rombelList['HTL X-1']->id_rombel, 'Cicurug 1', 'aktif', 'password123'],
                ['Lukman Hakim', '221011230012', $rombelList['HTL X-2']->id_rombel, 'Ciawi 1', 'aktif', 'password123'],
            ];

            foreach ($daftar as [$nama, $nis, $rombelId, $rayon, $status, $pw]) {
                $siswa = Siswa::create([
                    'nama_lengkap' => $nama,
                    'nis' => $nis,
                    'id_rombel' => $rombelId,
                    'rayon' => $rayon,
                    'status' => $status,
                    'password_hash' => $pw,
                ]);
                UserSyncService::syncSiswa($siswa, $pw);
            }

            // 5. Materi untuk Kelas 10, 11, 12
            $materiList = [
                ['10', 'Limit Fungsi Trigonometri', 'pdf', 'Matematika', 'Menentukan limit fungsi trigonometri menggunakan teorema sandwich.', $guru],
                ['10', 'Persamaan Kuadrat', 'video', 'Matematika', 'Video pembelajaran akar-akar persamaan kuadrat.', $guru],
                ['10', 'Teks Eksplanasi', 'pdf', 'Bahasa Indonesia', 'Memahami struktur teks eksplanasi.', $guru2],
                ['11', 'Barisan dan Deret', 'pdf', 'Matematika', 'Rumus umum dan jumlah suku pada barisan.', $guru],
                ['11', 'Kimia Organik', 'dokumen', 'Kimia', 'Struktur dan sifat senyawa organik.', $guru2],
                ['12', 'Integral', 'pdf', 'Matematika', 'Integral tak tentu dan integral tetap', $guru],
                ['12', 'Ekonomi Mikro', 'dokumen', 'Ekonomi', 'Sumber daya dan kegagalan pasar.', $guru],
            ];

            foreach ($materiList as [$kelas, $judul, $jenis, $mapel, $deskripsi, $pengajar]) {
                Materi::create([
                    'kelas' => $kelas,
                    'judul' => $judul,
                    'jenis' => $jenis,
                    'mapel' => $mapel,
                    'deskripsi' => $deskripsi,
                    'file_path' => null,
                    'id_guru' => $pengajar->id_guru,
                ]);
            }

            // 6. Ujian
            $ujianSelesai = Ujian::create([
                'nama' => 'UH Matematika 1 - Limit',
                'mapel' => 'Matematika',
                'id_rombel' => $r10a->id_rombel,
                'id_guru' => $guru->id_guru,
                'jadwal' => now()->subDays(5)->setTime(8, 0),
                'durasi_menit' => 45,
                'kkm' => 75,
                'aktif' => true,
            ]);

            $ujianHariIni = Ujian::create([
                'nama' => 'UH Matematika 2 - Persamaan Kuadrat',
                'mapel' => 'Matematika',
                'id_rombel' => $r10a->id_rombel,
                'id_guru' => $guru->id_guru,
                'jadwal' => now()->subMinutes(10),
                'durasi_menit' => 60,
                'kkm' => 75,
                'aktif' => true,
            ]);

            // 7. Soal (Pilihan Ganda & Variasi)
            $soalLimit = [
                ['pg', 'Nilai dari limit x → 0 (sin x / x) adalah...', ['A' => '0', 'B' => '1', 'C' => 'tidak ada', 'D' => 'tak hingga'], 'B', 20],
                ['pg', 'lim (x² − 4) / (x − 2) untuk x → 2 bernilai...', ['A' => '0', 'B' => '2', 'C' => '4', 'D' => 'tak hingga'], 'C', 20],
                ['benar_salah', 'Periksa kebenaran pernyataan limit berikut:', [
                    'Pernyataan 1: lim x→0 cos(x) = 1',
                    'Pernyataan 2: lim x→∞ 1/x = ∞'
                ], ['Pernyataan 1: lim x→0 cos(x) = 1' => 'Benar', 'Pernyataan 2: lim x→∞ 1/x = ∞' => 'Salah'], 20],
                ['menjodohkan', 'Jodohkan istilah limit berikut dengan artinya yang tepat:', [
                    'Limit Kiri' => 'Pendekatan x dari nilai yang lebih kecil',
                    'Limit Kanan' => 'Pendekatan x dari nilai yang lebih besar',
                ], [
                    'Limit Kiri' => 'Pendekatan x dari nilai yang lebih kecil',
                    'Limit Kanan' => 'Pendekatan x dari nilai yang lebih besar',
                ], 20],
                ['esai', 'Jelaskan secara singkat apa yang dimaksud dengan kontinuitas fungsi!', [], 'Fungsi kontinu bila limit kiri sama dengan limit kanan dan sama dengan nilai fungsi', 20],
            ];

            foreach ($soalLimit as [$tipe, $pertanyaan, $opsi, $kunci, $bobot]) {
                Soal::create([
                    'tipe' => $tipe,
                    'kelas' => $ujianSelesai->rombel->kelas,
                    'pertanyaan' => $pertanyaan,
                    'opsi' => $opsi,
                    // kunci_jawaban tidak di-cast, jadi array harus di-encode manual
                    'kunci_jawaban' => is_array($kunci) ? json_encode($kunci) : $kunci,
                    'bobot' => $bobot,
                    'id_guru' => $ujianSelesai->id_guru,
                    'id_ujian' => $ujianSelesai->id_ujian,
                ]);
            }

            // 8. Hasil Ujian
            $siswa10a = $r10a->siswa()->where('status', 'aktif')->orderBy('nama_lengkap')->get();
            foreach ($siswa10a as $idx => $s) {
                $nilai = 80.0;
                HasilUjian::create([
                    'id_siswa' => $s->id_siswa,
                    'id_ujian' => $ujianSelesai->id_ujian,
                    'jawaban' => [],
                    'nilai' => $nilai,
                    'status_kkm' => 'tuntas',
                    'mulai' => $ujianSelesai->jadwal,
                    'selesai' => $ujianSelesai->jadwal->copy()->addMinutes(20),
                ]);
            }

            // 9. Absensi
            foreach ($r10a->siswa()->where('status', 'aktif')->get() as $i => $s) {
                Absensi::create([
                    'id_siswa' => $s->id_siswa,
                    'tanggal' => today(),
                    'status' => 'hadir',
                    'keterangan' => null,
                ]);
            }
        });

        $this->command->info('Data demo rubi.id siap dengan Rombel & Profil terbaru.');
    }
}