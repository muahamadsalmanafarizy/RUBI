<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\HasilUjian;
use App\Models\Materi;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\TahunAjaran;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Feature test end-to-end untuk seluruh cerita pada laporan produk rubi.id.
 */
class RubiFlowTest extends TestCase
{
    use RefreshDatabase;

    private TahunAjaran $ta;

    private Rombel $rombel;

    private Guru $guru;

    private Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ta = TahunAjaran::create(['tahun' => '2025/2026', 'semester' => 'Ganjil', 'aktif' => true]);
        $this->rombel = Rombel::create(['nama' => 'Rombel 10-A', 'kelas' => '10', 'id_tahun_ajaran' => $this->ta->id_tahun_ajaran]);
        $this->rombelLain = Rombel::create(['nama' => 'Rombel 11-A', 'kelas' => '11', 'id_tahun_ajaran' => $this->ta->id_tahun_ajaran]);

        $this->guru = Guru::create(['nama' => 'Budi Santoso', 'email' => 'guru@rubi.id', 'password_hash' => 'password123']);

        $this->siswa = $this->buatSiswa('Ahmad Fauzi', '221011230001');
        $this->buatSiswa('Bunga Lestari', '221011230002');
        $this->buatSiswa('Citra Dewi', '221011230003');
    }

    private Rombel $rombelLain;

    private function buatSiswa(string $nama, string $nis, string $status = 'aktif', ?string $rombel = null): Siswa
    {
        return Siswa::create([
            'nama_lengkap' => $nama,
            'nis' => $nis,
            'id_rombel' => $rombel ? Rombel::where('nama', $rombel)->value('id_rombel') : $this->rombel->id_rombel,
            'status' => $status,
            'password_hash' => 'password123',
        ]);
    }

    private function buatUjian(array $atribut = []): Ujian
    {
        return Ujian::create(array_merge([
            'nama' => 'UH Matematika 1',
            'mapel' => 'Matematika',
            'id_rombel' => $this->rombel->id_rombel,
            'id_guru' => $this->guru->id_guru,
            'jadwal' => now()->subMinutes(5),
            'durasi_menit' => 60,
            'kkm' => 75,
            'aktif' => true,
        ], $atribut));
    }

    private function buatSoal(Ujian $ujian, string $kunci = 'A', float $bobot = 20): Soal
    {
        return Soal::create([
            'kelas' => '10',
            'pertanyaan' => 'Pertanyaan '.uniqid(),
            'opsi' => ['A' => 'Jawaban benar', 'B' => 'Jawaban salah'],
            'kunci_jawaban' => $kunci,
            'bobot' => $bobot,
            'id_guru' => $this->guru->id_guru,
            'id_ujian' => $ujian->id_ujian,
        ]);
    }

    // ============ 1. Registrasi & Login ============

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('Ruang Belajar');
        $this->get('/siswa')->assertRedirect(route('login'));
        $this->get('/guru')->assertRedirect(route('login'));
    }

    public function test_siswa_bisa_login_dengan_nis(): void
    {
        $this->post('/login', ['nama' => '221011230001', 'password' => 'password123', 'role' => 'siswa'])
            ->assertRedirect(route('siswa.dashboard'));

        $this->assertAuthenticated('siswa');
    }

    public function test_siswa_bisa_login_dengan_nama_lengkap(): void
    {
        $this->post('/login', ['nama' => 'Ahmad Fauzi', 'password' => 'password123', 'role' => 'siswa'])
            ->assertRedirect(route('siswa.dashboard'));
    }

    public function test_guru_bisa_login_dengan_email(): void
    {
        $this->post('/login', ['nama' => 'guru@rubi.id', 'password' => 'password123', 'role' => 'guru'])
            ->assertRedirect(route('guru.dashboard'));

        $this->assertAuthenticated('guru');
    }

    public function test_login_gagal_menampilkan_pesan(): void
    {
        $this->post('/login', ['nama' => '221011230001', 'password' => 'salah', 'role' => 'siswa'])
            ->assertSessionHasErrors('nama');

        $this->assertGuest('siswa');
    }

    public function test_login_gagal_kalau_kolom_kosong(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['nama', 'password']);
    }

    public function test_akun_menunggu_tidak_bisa_login(): void
    {
        $s = $this->buatSiswa('Hendra Wijaya', '221011230008', 'menunggu');

        $this->post('/login', ['nama' => $s->nis, 'password' => 'password123', 'role' => 'siswa'])
            ->assertSessionHasErrors('nama');

        $this->assertGuest('siswa');
    }

    public function test_registrasi_nis_terimport_langsung_aktif(): void
    {
        // Baris hasil import rombel: ada NIS, belum punya password.
        $s = Siswa::create(['nama_lengkap' => 'Dari Rombel', 'nis' => '221011230099', 'id_rombel' => $this->rombel->id_rombel, 'status' => 'aktif']);

        $this->post('/register', [
            'nama_lengkap' => 'Dari Rombel',
            'nis' => '221011230099',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('login'));

        $this->assertSame('aktif', $s->fresh()->status);
        $this->assertNotNull($s->fresh()->password_hash);
        $this->assertTrue(Hash::check('rahasia123', $s->fresh()->password_hash));
    }

    public function test_registrasi_nis_baru_menunggu_persetujuan(): void
    {
        $this->post('/register', [
            'nama_lengkap' => 'Zainal Abidin',
            'nis' => '999999999001',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('login'));

        $s = Siswa::where('nis', '999999999001')->firstOrFail();
        $this->assertSame('menunggu', $s->status);
        $this->assertFalse($s->isAktif());
    }

    public function test_registrasi_ditolak_kalau_nis_duplikat(): void
    {
        $this->post('/register', [
            'nama_lengkap' => 'Duplikat',
            'nis' => '221011230001',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('nis');
    }

    public function test_registrasi_wajib_lengkap(): void
    {
        $this->post('/register', ['nis' => '123'])->assertSessionHasErrors(['nama_lengkap', 'password']);
        $this->post('/register', [
            'nama_lengkap' => 'X', 'nis' => '123', 'password' => '123', 'password_confirmation' => '456',
        ])->assertSessionHasErrors('password');
    }

    public function test_siswa_tidak_bisa_akses_panel_guru(): void
    {
        $this->actingAs($this->siswa, 'siswa')->get('/guru')->assertRedirect(route('login'));
    }

    public function test_guru_tidak_bisa_akses_panel_siswa(): void
    {
        $this->actingAs($this->guru, 'guru')->get('/siswa')->assertRedirect(route('login'));
    }

    /** Login sebagai guru harus mengeluarkan sesi siswa di browser yang sama. */
    public function test_login_guru_menggantikan_sesi_siswa(): void
    {
        $this->post('/login', ['nama' => '221011230001', 'password' => 'password123', 'role' => 'siswa']);
        $this->assertAuthenticated('siswa');

        $this->post('/login', ['nama' => 'guru@rubi.id', 'password' => 'password123', 'role' => 'guru']);

        $this->assertGuest('siswa');
        $this->assertAuthenticated('guru');
    }

    /** Sesi guru harus bertahan lintas request (regresi middleware). */
    public function test_sesi_guru_bertahan_di_halaman_berikutnya(): void
    {
        $this->post('/login', ['nama' => 'guru@rubi.id', 'password' => 'password123', 'role' => 'guru']);

        // Guard tidak boleh logout sendiri pada request berikutnya.
        $this->get('/guru')->assertOk();
        $this->get('/guru/rekap')->assertOk();
        $this->assertAuthenticated('guru');
    }

    public function test_sesi_siswa_bertahan_di_halaman_berikutnya(): void
    {
        $this->post('/login', ['nama' => '221011230001', 'password' => 'password123', 'role' => 'siswa']);

        $this->get('/siswa')->assertOk();
        $this->get('/siswa/ujian')->assertOk();
        $this->assertAuthenticated('siswa');
    }

    // ============ 2. Dashboard siswa ============

    public function test_dashboard_siswa_menampilkan_ringkasan(): void
    {
        $response = $this->actingAs($this->siswa, 'siswa')->get('/siswa');

        $response->assertOk()
            ->assertSee('Rata-rata Nilai')
            ->assertSee('Peringkat Kelas')
            ->assertSee('Klasemen')
            ->assertSee('Ahmad Fauzi');
    }

    public function test_dashboard_siswa_menampilkan_ranking_rombel(): void
    {
        $ujian = $this->buatUjian();
        $soal = $this->buatSoal($ujian);

        // Ahmad 100, Bunga 50
        HasilUjian::create(['id_siswa' => $this->siswa->id_siswa, 'id_ujian' => $ujian->id_ujian, 'nilai' => 100, 'status_kkm' => 'tuntas']);
        $bunga = Siswa::where('nis', '221011230002')->firstOrFail();
        HasilUjian::create(['id_siswa' => $bunga->id_siswa, 'id_ujian' => $ujian->id_ujian, 'nilai' => 50, 'status_kkm' => 'belum_tuntas']);

        $this->actingAs($this->siswa, 'siswa')->get('/siswa')
            ->assertOk()
            ->assertSee('Klasemen')
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Bunga Lestari');
    }

    // ============ 3. Ujian harian & penilaian ============

    public function test_siswa_melihat_daftar_ujian(): void
    {
        $ujian = $this->buatUjian();
        $this->buatSoal($ujian);

        $this->actingAs($this->siswa, 'siswa')->get('/siswa/ujian')
            ->assertOk()
            ->assertSee('UH Matematika 1')
            ->assertSee('KKM 75');
    }

    public function test_siswa_tidak_bisa_mengerjakan_ujian_rombel_lain(): void
    {
        $ujianLain = $this->buatUjian(['id_rombel' => $this->rombelLain->id_rombel]);
        $this->buatSoal($ujianLain);

        $this->actingAs($this->siswa, 'siswa')
            ->get("/siswa/ujian/{$ujianLain->id_ujian}/kerjakan")
            ->assertForbidden();
    }

    public function test_siswa_dikerjakan_otomatis_dan_menentukan_kkm(): void
    {
        $ujian = $this->buatUjian(['kkm' => 75]);
        $s1 = $this->buatSoal($ujian, 'A', 50);
        $s2 = $this->buatSoal($ujian, 'B', 50);

        $this->actingAs($this->siswa, 'siswa')->post("/siswa/ujian/{$ujian->id_ujian}/kumpulkan", [
            'jawaban' => [$s1->id_soal => 'A', $s2->id_soal => 'A'],  // s1 benar, s2 salah
        ])->assertRedirect(route('siswa.hasil', $ujian));

        $hasil = HasilUjian::where('id_siswa', $this->siswa->id_siswa)->where('id_ujian', $ujian->id_ujian)->firstOrFail();

        $this->assertSame('50.00', $hasil->nilai);
        $this->assertSame('belum_tuntas', $hasil->status_kkm);
    }

    public function test_nilai_sempurna_membuat_tuntas(): void
    {
        $ujian = $this->buatUjian(['kkm' => 75]);
        $s1 = $this->buatSoal($ujian, 'A', 50);
        $s2 = $this->buatSoal($ujian, 'A', 50);

        $this->actingAs($this->siswa, 'siswa')->post("/siswa/ujian/{$ujian->id_ujian}/kumpulkan", [
            'jawaban' => [$s1->id_soal => 'A', $s2->id_soal => 'A'],
        ]);

        $hasil = HasilUjian::firstOrFail();
        $this->assertSame('100.00', $hasil->nilai);
        $this->assertSame('tuntas', $hasil->status_kkm);
    }

    public function test_soal_yang_tidak_dijawab_tidak_dihitung(): void
    {
        $ujian = $this->buatUjian();
        $s1 = $this->buatSoal($ujian, 'A', 100);
        $s2 = $this->buatSoal($ujian, 'A', 100);

        $this->actingAs($this->siswa, 'siswa')->post("/siswa/ujian/{$ujian->id_ujian}/kumpulkan", [
            'jawaban' => [$s1->id_soal => 'A'],
            // s2 sengaja dikosongkan
        ]);

        $this->assertSame('50.00', HasilUjian::firstOrFail()->nilai);
    }

    public function test_auto_submit_menggunakan_jawaban_tersimpan(): void
    {
        $ujian = $this->buatUjian();
        $s1 = $this->buatSoal($ujian, 'A', 100);

        // Simpan draft dulu
        $this->actingAs($this->siswa, 'siswa')->post("/siswa/ujian/{$ujian->id_ujian}/draft", [
            'jawaban' => [$s1->id_soal => 'A'],
        ])->assertOk();

        // Auto submit tanpa mengirim jawaban
        $this->actingAs($this->siswa, 'siswa')->post("/siswa/ujian/{$ujian->id_ujian}/kumpulkan", [
            'auto_submit' => '1',
        ])->assertRedirect(route('siswa.hasil', $ujian));

        $this->assertSame('100.00', HasilUjian::firstOrFail()->nilai);
    }

    public function test_hasil_ujian_menampilkan_pembahasan(): void
    {
        $ujian = $this->buatUjian();
        $soal = $this->buatSoal($ujian, 'A', 100);

        $this->actingAs($this->siswa, 'siswa')->post("/siswa/ujian/{$ujian->id_ujian}/kumpulkan", [
            'jawaban' => [$soal->id_soal => 'A'],
        ]);

        $this->actingAs($this->siswa, 'siswa')->get("/siswa/ujian/{$ujian->id_ujian}/hasil")
            ->assertOk()
            ->assertSee('Pembahasan')
            ->assertSee('TUNTAS')
            ->assertSee('Benar');
    }

    public function test_ujian_yang_sudah_selesai_menolak_akses_baru(): void
    {
        $ujian = $this->buatUjian(['jadwal' => now()->subHours(3), 'durasi_menit' => 30]);

        $this->actingAs($this->siswa, 'siswa')
            ->get("/siswa/ujian/{$ujian->id_ujian}/kerjakan")
            ->assertForbidden();
    }

    // ============ 4. Materi ============

    public function test_siswa_melihat_materi_sesuai_kelas(): void
    {
        Materi::create(['kelas' => '10', 'judul' => 'Limit Fungsi', 'jenis' => 'pdf', 'id_guru' => $this->guru->id_guru]);
        Materi::create(['kelas' => '12', 'judul' => 'Integral', 'jenis' => 'pdf', 'id_guru' => $this->guru->id_guru]);

        $this->actingAs($this->siswa, 'siswa')->get('/siswa/materi')
            ->assertOk()
            ->assertSee('Limit Fungsi')
            ->assertDontSee('Integral');  // kelas 12 tidak tampil untuk siswa kelas 10
    }

    public function test_pencarian_materi(): void
    {
        Materi::create(['kelas' => '10', 'judul' => 'Limit Fungsi', 'jenis' => 'pdf', 'id_guru' => $this->guru->id_guru]);
        Materi::create(['kelas' => '10', 'judul' => 'Persamaan Kuadrat', 'jenis' => 'video', 'id_guru' => $this->guru->id_guru]);

        $this->actingAs($this->siswa, 'siswa')->get('/siswa/materi?q=Kuadrat')
            ->assertOk()
            ->assertSee('Persamaan Kuadrat')
            ->assertDontSee('Limit Fungsi');
    }

    // ============ 5. Panel guru & persetujuan akun ============

    public function test_dashboard_guru_menampilkan_ringkasan(): void
    {
        $this->buatSiswa('Menunggu', '221011230050', 'menunggu');

        $this->actingAs($this->guru, 'guru')->get('/guru')
            ->assertOk()
            ->assertSee('Verifikasi Akun')
            ->assertSee('Menunggu');
    }

    public function test_guru_bisa_menyetujui_akun(): void
    {
        $s = $this->buatSiswa('Menunggu', '221011230050', 'menunggu');

        $this->actingAs($this->guru, 'guru')
            ->post("/guru/siswa/{$s->id_siswa}/setujui")
            ->assertRedirect();

        $this->assertSame('aktif', $s->fresh()->status);
    }

    public function test_guru_menolak_akun_hanya_dengan_konfirmasi(): void
    {
        $s = $this->buatSiswa('Menunggu', '221011230050', 'menunggu');

        // Tanpa konfirmasi -> ditolak
        $this->actingAs($this->guru, 'guru')
            ->post("/guru/siswa/{$s->id_siswa}/tolak")
            ->assertStatus(422);
        $this->assertDatabaseHas('siswa', ['id_siswa' => $s->id_siswa]);

        // Dengan konfirmasi -> dihapus
        $this->actingAs($this->guru, 'guru')
            ->post("/guru/siswa/{$s->id_siswa}/tolak", ['konfirmasi' => 'hapus'])
            ->assertRedirect();
        $this->assertDatabaseMissing('siswa', ['id_siswa' => $s->id_siswa]);
    }

    // ============ 6. Manajemen ujian & soal ============

    public function test_guru_bisa_membuat_ujian(): void
    {
        $this->actingAs($this->guru, 'guru')->post('/guru/ujian/simpan', [
            'nama' => 'UH Fisika',
            'mapel' => 'Fisika',
            'id_rombel' => $this->rombel->id_rombel,
            'jadwal' => now()->addDay()->format('Y-m-d H:i:s'),
            'durasi_menit' => 90,
            'kkm' => 70,
            'aktif' => '1',
        ])->assertRedirect(route('guru.ujian.index'));

        $this->assertDatabaseHas('ujian', ['nama' => 'UH Fisika', 'kkm' => 70]);
    }

    public function test_ujian_wajib_lengkap(): void
    {
        $this->actingAs($this->guru, 'guru')->post('/guru/ujian/simpan', [])
            ->assertSessionHasErrors(['nama', 'id_rombel', 'jadwal', 'durasi_menit', 'kkm']);
    }

    public function test_guru_bisa_menambah_soal(): void
    {
        $ujian = $this->buatUjian();

        $this->actingAs($this->guru, 'guru')->post("/guru/ujian/{$ujian->id_ujian}/soal", [
            'pertanyaan' => 'Apa hasil 1+1?',
            'a' => '2',
            'b' => '3',
            'c' => '4',
            'd' => '5',
            'kunci' => 'A',
            'bobot' => 25,
        ])->assertRedirect();

        $this->assertDatabaseHas('soal', ['pertanyaan' => 'Apa hasil 1+1?', 'kunci_jawaban' => 'A']);
    }

    public function test_soal_wajib_punya_kunci(): void
    {
        $ujian = $this->buatUjian();

        $this->actingAs($this->guru, 'guru')->post("/guru/ujian/{$ujian->id_ujian}/soal", [
            'pertanyaan' => 'Tanpa kunci',
            'a' => 'A1',
            'b' => 'B1',
            'bobot' => 10,
        ])->assertSessionHasErrors('kunci');
    }

    public function test_soal_wajib_minimal_dua_opsi(): void
    {
        $ujian = $this->buatUjian();

        $this->actingAs($this->guru, 'guru')->post("/guru/ujian/{$ujian->id_ujian}/soal", [
            'pertanyaan' => 'Cuma satu opsi',
            'a' => 'A1',
            'kunci' => 'A',
            'bobot' => 10,
        ])->assertSessionHasErrors('b');
    }

    public function test_soal_bobot_harus_nol_ke_atas(): void
    {
        $ujian = $this->buatUjian();

        $this->actingAs($this->guru, 'guru')->post("/guru/ujian/{$ujian->id_ujian}/soal", [
            'pertanyaan' => 'Bobot nol',
            'a' => 'A1',
            'b' => 'B1',
            'kunci' => 'A',
            'bobot' => 0,
        ])->assertSessionHasErrors('bobot');
    }

    public function test_pertanyaan_soal_wajib_diisi(): void
    {
        $ujian = $this->buatUjian();

        $this->actingAs($this->guru, 'guru')->post("/guru/ujian/{$ujian->id_ujian}/soal", [
            'a' => 'A1',
            'b' => 'B1',
            'kunci' => 'A',
            'bobot' => 10,
        ])->assertSessionHasErrors('pertanyaan');
    }

    // ============ 7. Absensi ============

    public function test_guru_mencatat_absensi(): void
    {
        $ids = Siswa::where('id_rombel', $this->rombel->id_rombel)->pluck('id_siswa')->all();

        $status = [];
        foreach ($ids as $id) {
            $status[$id] = 'hadir';
        }

        $this->actingAs($this->guru, 'guru')->post('/guru/absensi', [
            'id_rombel' => $this->rombel->id_rombel,
            'tanggal' => '2025-10-08',
            'status' => $status,
        ])->assertRedirect();

        $this->assertDatabaseCount('absensi', 3);
    }

    public function test_absensi_gagal_kalau_siswa_belum_diisi(): void
    {
        $ids = Siswa::where('id_rombel', $this->rombel->id_rombel)->pluck('id_siswa')->all();

        $this->actingAs($this->guru, 'guru')->post('/guru/absensi', [
            'id_rombel' => $this->rombel->id_rombel,
            'tanggal' => '2025-10-08',
            'status' => [$ids[0] => 'hadir'],
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseCount('absensi', 0);
    }

    /** Pesan validasi harus terbaca bahasa manusia, bukan "validation.required". */
    public function test_pesan_validasi_bukan_kunci_mentah(): void
    {
        $ids = Siswa::where('id_rombel', $this->rombel->id_rombel)->pluck('id_siswa')->all();

        $jumlahKurang = count($ids) - 1;

        $this->actingAs($this->guru, 'guru')->from('/guru/absensi')->post('/guru/absensi', [
            'id_rombel' => $this->rombel->id_rombel,
            'tanggal' => '2025-10-08',
            'status' => [$ids[0] => 'hadir'],
        ])->assertSessionHasErrors([
            'status' => "Ada {$jumlahKurang} siswa yang belum memiliki status kehadiran.",
        ]);
    }

    /** Izin tanpa keterangan harus ditolak dengan pesan yang jelas. */
    public function test_pesan_izin_tanpa_keterangan_terbaca_jelas(): void
    {
        $ids = Siswa::where('id_rombel', $this->rombel->id_rombel)->pluck('id_siswa')->all();

        $status = [];
        foreach ($ids as $i => $id) {
            $status[$id] = $i === 0 ? 'izin' : 'hadir';
        }

        $this->actingAs($this->guru, 'guru')->from('/guru/absensi')->post('/guru/absensi', [
            'id_rombel' => $this->rombel->id_rombel,
            'tanggal' => '2025-10-08',
            'status' => $status,
        ])->assertSessionHasErrors([
            'keterangan' => 'Keterangan wajib diisi untuk siswa berstatus izin.',
        ]);
    }

    public function test_absensi_izin_wajib_punya_keterangan(): void
    {
        $ids = Siswa::where('id_rombel', $this->rombel->id_rombel)->pluck('id_siswa')->all();

        $status = [];
        foreach ($ids as $i => $id) {
            $status[$id] = $i === 0 ? 'izin' : 'hadir';
        }

        // Tanpa keterangan -> gagal
        $this->actingAs($this->guru, 'guru')->post('/guru/absensi', [
            'id_rombel' => $this->rombel->id_rombel,
            'tanggal' => '2025-10-08',
            'status' => $status,
        ])->assertSessionHasErrors('keterangan');

        // Dengan keterangan -> berhasil
        $this->actingAs($this->guru, 'guru')->post('/guru/absensi', [
            'id_rombel' => $this->rombel->id_rombel,
            'tanggal' => '2025-10-08',
            'status' => $status,
            'keterangan' => [$ids[0] => 'Izin acara keluarga'],
        ])->assertRedirect();

        $this->assertDatabaseHas('absensi', ['id_siswa' => $ids[0], 'status' => 'izin']);
    }

    public function test_absensi_bisa_diperbarui(): void
    {
        $ids = Siswa::where('id_rombel', $this->rombel->id_rombel)->pluck('id_siswa')->all();
        $s = $this->siswa;

        Absensi::create(['id_siswa' => $s->id_siswa, 'tanggal' => '2025-10-08', 'status' => 'alpa']);

        $status = [];
        foreach ($ids as $id) {
            $status[$id] = 'hadir';
        }

        $this->actingAs($this->guru, 'guru')->post('/guru/absensi', [
            'id_rombel' => $this->rombel->id_rombel,
            'tanggal' => '2025-10-08',
            'status' => $status,
        ])->assertRedirect();

        $this->assertSame('hadir', Absensi::where('id_siswa', $s->id_siswa)->whereDate('tanggal', '2025-10-08')->value('status'));
    }

    // ============ 8. Rekap & export ============

    public function test_rekap_nilai_tampil(): void
    {
        $ujian = $this->buatUjian();
        HasilUjian::create(['id_siswa' => $this->siswa->id_siswa, 'id_ujian' => $ujian->id_ujian, 'nilai' => 88.5, 'status_kkm' => 'tuntas']);

        // Yang relevan untuk story #8: rekap per ujian yang dipilih.
        $this->actingAs($this->guru, 'guru')->get("/guru/rekap?id_rombel={$this->rombel->id_rombel}&id_ujian={$ujian->id_ujian}")
            ->assertOk()
            ->assertSee('Rekap Nilai')
            ->assertSee('Ahmad Fauzi')
            ->assertSee('88.50')
            ->assertSee('Tuntas');
    }

    public function test_rekap_filter_wajib_pilih_rombel(): void
    {
        $this->actingAs($this->guru, 'guru')->get('/guru/rekap')
            ->assertOk()
            ->assertSee('Tampilkan Rekap');
    }

    public function test_export_rekap_excel(): void
    {
        $response = $this->actingAs($this->guru, 'guru')
            ->get("/guru/rekap/export?id_rombel={$this->rombel->id_rombel}");

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $content = $response->streamedContent();
        $this->assertStringStartsWith('PK', $content);  // signature zip/xlsx
        $this->assertGreaterThan(5000, strlen($content));
    }

    // ============ 9. Import Excel ============

    public function test_import_data_siswa_dari_excel(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'rubi') . '.csv';
        file_put_contents($csv, "Nama Lengkap,NIS\nSiswa Satu,111\nSiswa Dua,222\nSiswa Tiga,111\n");

        $this->actingAs($this->guru, 'guru')->post('/guru/import', [
            'id_rombel' => $this->rombel->id_rombel,
            'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('data.csv', file_get_contents($csv)),
        ])->assertRedirect();

        // 2 unik masuk, 1 duplikat dilewati
        $this->assertDatabaseHas('siswa', ['nis' => '111']);
        $this->assertDatabaseHas('siswa', ['nis' => '222']);
        $this->assertSame(2, Siswa::whereIn('nis', ['111', '222'])->count());

        unlink($csv);
    }

    // ============ 10. Rombel ============

    public function test_guru_bisa_manage_rombel(): void
    {
        $this->actingAs($this->guru, 'guru')->post('/guru/rombel', [
            'nama' => 'Rombel 12-B',
            'kelas' => '12',
            'id_tahun_ajaran' => $this->ta->id_tahun_ajaran,
        ])->assertRedirect();

        $this->assertDatabaseHas('rombel', ['nama' => 'Rombel 12-B']);
    }

    public function test_rombel_dengan_siswa_tidak_bisa_dihapus(): void
    {
        $this->actingAs($this->guru, 'guru')
            ->delete("/guru/rombel/{$this->rombel->id_rombel}")
            ->assertStatus(422);

        $this->assertDatabaseHas('rombel', ['id_rombel' => $this->rombel->id_rombel]);
    }

    // ============ 11. Materi guru ============

    public function test_guru_bisa_tambah_materi(): void
    {
        \Illuminate\Http\UploadedFile::fake()->create('materi.pdf', 100, 'application/pdf');

        $this->actingAs($this->guru, 'guru')->post('/guru/materi', [
            'kelas' => '10',
            'judul' => 'Materi Baru',
            'jenis' => 'pdf',
            'mapel' => 'Matematika',
            'deskripsi' => 'Deskripsi materi',
        ])->assertRedirect();

        $this->assertDatabaseHas('materi', ['judul' => 'Materi Baru']);
    }

    public function test_siswa_hanya_lihat_materi_kelasnya(): void
    {
        $this->buatSiswa('Siswa 12', '221011230077', 'aktif', 'Rombel 11-A');

        Materi::create(['kelas' => '11', 'judul' => 'Materi Kelas 11', 'jenis' => 'pdf', 'id_guru' => $this->guru->id_guru]);
        Materi::create(['kelas' => '10', 'judul' => 'Materi Kelas 10', 'jenis' => 'pdf', 'id_guru' => $this->guru->id_guru]);

        $siswa11 = Siswa::where('nis', '221011230077')->firstOrFail();

        $this->actingAs($siswa11, 'siswa')->get('/siswa/materi')
            ->assertOk()
            ->assertSee('Materi Kelas 11')
            ->assertDontSee('Materi Kelas 10');
    }
}