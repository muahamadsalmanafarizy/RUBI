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
use App\Services\UjianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class BugFixesAndFeaturesTest extends TestCase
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
        $this->rombel = Rombel::create(['nama' => '10 PPLG 1', 'kelas' => '10', 'id_tahun_ajaran' => $this->ta->id_tahun_ajaran]);
        $this->guru = Guru::create(['nama' => 'Guru Test', 'email' => 'guru@rubi.id', 'password_hash' => 'rahasia123']);
        $this->siswa = Siswa::create([
            'nama_lengkap' => 'Siswa Test',
            'nis' => '12345678',
            'id_rombel' => $this->rombel->id_rombel,
            'status' => 'aktif',
            'password_hash' => 'rahasia123',
        ]);
    }

    public function test_email_guru_tidak_bisa_login_di_tab_siswa_dan_sebaliknya(): void
    {
        // Guru email on siswa tab -> rejected
        $this->post('/login', [
            'nama' => 'guru@rubi.id',
            'password' => 'rahasia123',
            'role' => 'siswa',
        ])->assertSessionHasErrors('nama');

        $this->assertGuest('siswa');
        $this->assertGuest('guru');

        // Siswa NIS on guru tab -> rejected
        $this->post('/login', [
            'nama' => '12345678',
            'password' => 'rahasia123',
            'role' => 'guru',
        ])->assertSessionHasErrors('nama');

        $this->assertGuest('siswa');
        $this->assertGuest('guru');

        // Matching role succeeds
        $this->post('/login', [
            'nama' => 'guru@rubi.id',
            'password' => 'rahasia123',
            'role' => 'guru',
        ])->assertRedirect(route('guru.dashboard'));

        $this->assertAuthenticated('guru');
    }

    public function test_edit_ujian_menampilkan_value_nama_dan_mapel_yang_tersimpan(): void
    {
        $ujian = Ujian::create([
            'nama' => 'UH Pemrograman Web',
            'mapel' => 'Produktif RPL',
            'kelas' => '10',
            'id_rombel' => $this->rombel->id_rombel,
            'id_guru' => $this->guru->id_guru,
            'jadwal' => now(),
            'durasi_menit' => 60,
            'kkm' => 75,
            'aktif' => true,
        ]);

        $this->actingAs($this->guru, 'guru')
            ->get(route('guru.ujian.edit', $ujian))
            ->assertOk()
            ->assertSee('value="UH Pemrograman Web"', false)
            ->assertSee('value="Produktif RPL"', false);
    }

    public function test_ujian_gform_webhook_upload_manual_dan_rekap_excel(): void
    {
        // 1. Buat ujian GForm
        $this->actingAs($this->guru, 'guru')->post(route('guru.ujian.simpan'), [
            'nama' => 'UH Matematika GForm',
            'mapel' => 'Matematika',
            'kelas' => '10',
            'durasi_menit' => 45,
            'kkm' => 75,
            'aktif' => '1',
            'link_gform' => 'https://docs.google.com/forms/d/e/test-form/viewform',
        ])->assertRedirect(route('guru.ujian.index'));

        $ujian = Ujian::where('nama', 'UH Matematika GForm')->firstOrFail();
        $this->assertTrue($ujian->isGform());
        $this->assertNotEmpty($ujian->gform_token);

        // 2. Siswa melihat tombol GForm & bisa membuka link GForm
        $this->actingAs($this->siswa, 'siswa')
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Kerjakan via GForm');

        $this->actingAs($this->siswa, 'siswa')
            ->get(route('siswa.ujian.gform', $ujian))
            ->assertRedirect('https://docs.google.com/forms/d/e/test-form/viewform');

        // 3. Upload CSV response ke Rekap Nilai
        $csvContent = "Timestamp,NIS,Nama Lengkap,Score\n2026-12-03 10:00,12345678,Siswa Test,85\n";
        $this->actingAs($this->guru, 'guru')
            ->post(route('guru.ujian.gform.upload', $ujian), [
                'file' => UploadedFile::fake()->createWithContent('responses.csv', $csvContent),
            ])->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('hasil_ujian', [
            'id_ujian' => $ujian->id_ujian,
            'id_siswa' => $this->siswa->id_siswa,
            'nilai' => 85.00,
            'status_kkm' => 'tuntas',
        ]);

        // Siswa tidak bisa kerjakan ulang setelah nilai masuk, diarahkan ke hasil
        $this->actingAs($this->siswa, 'siswa')
            ->get(route('siswa.ujian.gform', $ujian))
            ->assertRedirect(route('siswa.hasil', $ujian));

        $this->actingAs($this->siswa, 'siswa')
            ->get(route('siswa.hasil', $ujian))
            ->assertOk()
            ->assertSee('85.00')
            ->assertSee('Google Form');

        // 4. Upload CSV response update skor siswa
        $csvContent = "Timestamp,NIS,Nama Lengkap,Score\n2026-12-03 10:00,12345678,Siswa Test,92.5\n";
        $this->actingAs($this->guru, 'guru')
            ->post(route('guru.ujian.gform.upload', $ujian), [
                'file' => UploadedFile::fake()->createWithContent('responses.csv', $csvContent),
            ])->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertSame('92.50', (string) HasilUjian::where('id_ujian', $ujian->id_ujian)->first()->nilai);

        // 5. Tampil di Rekap Nilai & Export Excel
        $this->actingAs($this->guru, 'guru')
            ->get(route('guru.rekap', ['id_rombel' => $this->rombel->id_rombel]))
            ->assertOk()
            ->assertSee('UH Matematika GForm')
            ->assertSee('Export Excel (.xlsx)')
            ->assertSee('92.5');

        $exportResp = $this->actingAs($this->guru, 'guru')
            ->get(route('guru.rekap.export', ['id_rombel' => $this->rombel->id_rombel]));
        $exportResp->assertOk();

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'rekap_') . '.xlsx';
        file_put_contents($tmpXlsx, $exportResp->streamedContent());
        $sheetData = IOFactory::load($tmpXlsx)->getActiveSheet()->toArray(null, true, false);
        @unlink($tmpXlsx);

        $this->assertContains('GForm: UH Matematika GForm', $sheetData[0]);
        $this->assertContains(92.5, $sheetData[1]);
    }

    public function test_export_rekap_excel_aman_lebih_dari_26_kolom(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            Ujian::create([
                'nama' => "Ujian {$i}",
                'kelas' => '10',
                'id_rombel' => $this->rombel->id_rombel,
                'id_guru' => $this->guru->id_guru,
                'jadwal' => now(),
                'durasi_menit' => 30,
                'kkm' => 75,
                'aktif' => true,
            ]);
        }

        $resp = $this->actingAs($this->guru, 'guru')
            ->get(route('guru.rekap.export', ['id_rombel' => $this->rombel->id_rombel]));

        $resp->assertOk();
        $this->assertStringStartsWith('PK', $resp->streamedContent());
    }

    public function test_materi_menyimpan_nama_file_asli_dan_menghapus_jenis_teks_serta_tautan(): void
    {
        Storage::fake('public');

        // Reject teks and link
        $this->actingAs($this->guru, 'guru')->post(route('guru.materi.simpan'), [
            'kelas' => '10',
            'judul' => 'Materi Teks',
            'jenis' => 'teks',
        ])->assertSessionHasErrors('jenis');

        $this->actingAs($this->guru, 'guru')->post(route('guru.materi.simpan'), [
            'kelas' => '10',
            'judul' => 'Materi Link',
            'jenis' => 'link',
        ])->assertSessionHasErrors('jenis');

        // Views do not offer Teks or Tautan
        $this->actingAs($this->guru, 'guru')->get(route('guru.materi'))
            ->assertOk()
            ->assertDontSee('value="teks"', false)
            ->assertDontSee('value="link"', false);

        $this->actingAs($this->siswa, 'siswa')->get(route('siswa.materi', ['kelas' => '10']))
            ->assertOk()
            ->assertDontSee('value="link"', false);

        // Preserve exact uploaded filename (.docx)
        $file = UploadedFile::fake()->create('Modul Pertemuan 1.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $this->actingAs($this->guru, 'guru')->post(route('guru.materi.simpan'), [
            'kelas' => '10',
            'judul' => 'Modul Pertemuan 1',
            'jenis' => 'dokumen',
            'mapel' => 'Bahasa Indonesia',
            'file' => $file,
        ])->assertRedirect();

        $materi = Materi::where('judul', 'Modul Pertemuan 1')->firstOrFail();
        $this->assertSame('materi/Modul Pertemuan 1.docx', $materi->file_path);
        Storage::disk('public')->assertExists('materi/Modul Pertemuan 1.docx');

        $this->actingAs($this->siswa, 'siswa')
            ->get(route('siswa.materi', ['kelas' => '10']))
            ->assertOk()
            ->assertSee('Modul Pertemuan 1.docx');

        // Deleting materi removes physical file
        $this->actingAs($this->guru, 'guru')
            ->delete(route('guru.materi.hapus', $materi))
            ->assertRedirect();

        Storage::disk('public')->assertMissing('materi/Modul Pertemuan 1.docx');
    }

    public function test_absensi_terakhir_di_bawah_riwayat_nilai_dan_paginasi_maks_5_per_halaman(): void
    {
        for ($d = 1; $d <= 7; $d++) {
            Absensi::create([
                'id_siswa' => $this->siswa->id_siswa,
                'tanggal' => sprintf('2026-11-%02d', $d),
                'status' => 'hadir',
                'keterangan' => "Catatan Hari {$d}",
            ]);
        }

        $resp1 = $this->actingAs($this->siswa, 'siswa')->get(route('siswa.dashboard'));
        $resp1->assertOk();
        $html1 = $resp1->getContent();

        $posRiwayat = strpos($html1, 'Riwayat Nilai');
        $posAbsensi = strpos($html1, 'Absensi Terakhir');
        $this->assertNotFalse($posRiwayat);
        $this->assertNotFalse($posAbsensi);
        $this->assertGreaterThan($posRiwayat, $posAbsensi, 'Absensi Terakhir harus berada di bawah Riwayat Nilai.');

        // Page 1 shows newest 5 (days 7..3), not days 2 & 1
        $resp1->assertSee('Catatan Hari 7')
            ->assertSee('Catatan Hari 3')
            ->assertDontSee('Catatan Hari 2')
            ->assertDontSee('Catatan Hari 1')
            ->assertSee('absensi_page=2');

        // Page 2 shows remaining 2 (days 2..1)
        $resp2 = $this->actingAs($this->siswa, 'siswa')->get(route('siswa.dashboard', ['absensi_page' => 2]));
        $resp2->assertOk()
            ->assertSee('Catatan Hari 2')
            ->assertSee('Catatan Hari 1')
            ->assertDontSee('Catatan Hari 7');
    }

    public function test_hasil_ujian_menjodohkan_dan_benar_salah_tidak_error_dan_profil_tidak_hardcode(): void
    {
        $ujian = Ujian::create([
            'nama' => 'UH Campuran',
            'kelas' => '10',
            'id_rombel' => $this->rombel->id_rombel,
            'id_guru' => $this->guru->id_guru,
            'jadwal' => now()->subMinutes(10),
            'durasi_menit' => 60,
            'kkm' => 75,
            'aktif' => true,
        ]);

        $sMatch = Soal::create([
            'tipe' => 'menjodohkan',
            'kelas' => '10',
            'pertanyaan' => 'Cocokkan ibu kota',
            'opsi' => ['kiri' => ['Indonesia'], 'kanan' => ['Jakarta']],
            'kunci_jawaban' => json_encode(['Indonesia' => 'Jakarta']),
            'bobot' => 50,
            'id_guru' => $this->guru->id_guru,
            'id_ujian' => $ujian->id_ujian,
        ]);

        $sBs = Soal::create([
            'tipe' => 'benar_salah',
            'kelas' => '10',
            'pertanyaan' => 'Pilih benar/salah',
            'opsi' => ['Air mendidih 100C'],
            'kunci_jawaban' => json_encode(['Air mendidih 100C' => 'Benar']),
            'bobot' => 50,
            'id_guru' => $this->guru->id_guru,
            'id_ujian' => $ujian->id_ujian,
        ]);

        // Profil before scoring should NOT show hardcoded 89.4
        $this->actingAs($this->siswa, 'siswa')
            ->get(route('siswa.profil'))
            ->assertOk()
            ->assertDontSee('89.4')
            ->assertSee('0.0');

        // Submit menjodohkan & benar_salah
        $this->actingAs($this->siswa, 'siswa')
            ->post(route('siswa.ujian.kumpulkan', $ujian), [
                'jawaban' => [
                    $sMatch->id_soal => ['Indonesia' => 'Jakarta'],
                    $sBs->id_soal => ['Air mendidih 100C' => 'Benar'],
                ],
            ])->assertRedirect(route('siswa.hasil', $ujian));

        $this->actingAs($this->siswa, 'siswa')
            ->get(route('siswa.hasil', $ujian))
            ->assertOk()
            ->assertSee('Indonesia: Jakarta')
            ->assertSee('Air mendidih 100C: Benar');
    }

    public function test_parse_score_value_mendukung_berbagai_format(): void
    {
        $service = app(UjianService::class);
        $this->assertSame(80.0, $service->parseScoreValue('80 / 100'));
        $this->assertSame(80.0, $service->parseScoreValue('16/20'));
        $this->assertSame(85.5, $service->parseScoreValue('85,5'));
        $this->assertSame(100.0, $service->parseScoreValue('120'));
        $this->assertNull($service->parseScoreValue('abc'));
    }

    public function test_manajemen_ujian_tampilkan_aksi_link_gform_dan_sync_spreadsheet(): void
    {
        $ujian = Ujian::create([
            'nama' => 'UH Bahasa Inggris GForm',
            'mapel' => 'Bahasa Inggris',
            'kelas' => '10',
            'id_rombel' => $this->rombel->id_rombel,
            'id_guru' => $this->guru->id_guru,
            'jadwal' => now(),
            'durasi_menit' => 60,
            'kkm' => 75,
            'aktif' => true,
            'link_gform' => 'https://docs.google.com/forms/d/e/test-inggris/viewform',
        ]);

        $this->actingAs($this->guru, 'guru')
            ->get(route('guru.ujian.index'))
            ->assertOk()
            ->assertSee('UH Bahasa Inggris GForm')
            ->assertSee('Bahasa Inggris')
            ->assertSee('Link GForm')
            ->assertSee(route('guru.ujian.gform', $ujian), false);

        Http::fake([
            'docs.google.com/spreadsheets/d/abc123/export?format=csv*' => Http::response(
                "Timestamp,NIS,Nama Lengkap,Score\n2026-12-07 09:00,12345678,Siswa Test,18 / 20\n",
                200
            ),
        ]);

        $this->actingAs($this->guru, 'guru')
            ->post(route('guru.ujian.gform.sync', $ujian), [
                'gform_sheet_url' => 'https://docs.google.com/spreadsheets/d/abc123/edit?usp=sharing',
            ])->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('hasil_ujian', [
            'id_ujian' => $ujian->id_ujian,
            'id_siswa' => $this->siswa->id_siswa,
            'nilai' => 90.00,
            'status_kkm' => 'tuntas',
        ]);
    }

    public function test_rekap_impor_nilai_dari_spreadsheet_gform_ke_rubi(): void
    {
        $ujian = Ujian::create([
            'nama' => 'Kuis Pancasila GForm',
            'mapel' => 'PPKn',
            'kelas' => '10',
            'id_rombel' => $this->rombel->id_rombel,
            'id_guru' => $this->guru->id_guru,
            'jadwal' => now(),
            'durasi_menit' => 45,
            'kkm' => 75,
            'aktif' => true,
            'link_gform' => 'https://docs.google.com/forms/d/e/ppkn/viewform',
        ]);

        // Impor via upload CSV dari halaman Rekap Nilai ke kolom Ujian
        $csv = "Timestamp,Email Address,Nama Lengkap,Score\n2026-12-07 10:00,12345678@siswa.rubi.id,Siswa Test,88\n";
        $this->actingAs($this->guru, 'guru')
            ->post(route('guru.rekap.import-gform'), [
                'id_rombel' => $this->rombel->id_rombel,
                'target_type' => 'ujian',
                'id_ujian' => $ujian->id_ujian,
                'file' => UploadedFile::fake()->createWithContent('gform-export.csv', $csv),
            ])->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('hasil_ujian', [
            'id_ujian' => $ujian->id_ujian,
            'id_siswa' => $this->siswa->id_siswa,
            'nilai' => 88.00,
        ]);

        // Impor via Google Sheet URL ke kolom Nilai Custom
        Http::fake([
            'docs.google.com/spreadsheets/d/sheet999/export?format=csv*' => Http::response(
                "NIS,Nilai\n12345678,95\n",
                200
            ),
        ]);

        $this->actingAs($this->guru, 'guru')
            ->post(route('guru.rekap.import-gform'), [
                'id_rombel' => $this->rombel->id_rombel,
                'target_type' => 'custom',
                'jenis_nilai' => 'Tugas GForm 1',
                'sheet_url' => 'https://docs.google.com/spreadsheets/d/sheet999/edit#gid=0',
            ])->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('nilai_siswa', [
            'id_siswa' => $this->siswa->id_siswa,
            'jenis_nilai' => 'Tugas GForm 1',
            'nilai' => 95.00,
        ]);

        $this->actingAs($this->guru, 'guru')
            ->get(route('guru.rekap', ['id_rombel' => $this->rombel->id_rombel]))
            ->assertOk()
            ->assertSee('Impor Nilai Spreadsheet / GForm')
            ->assertSee('Kuis Pancasila GForm')
            ->assertSee('Tugas GForm 1')
            ->assertSee('88')
            ->assertSee('95');
    }

    public function test_halaman_absensi_menampilkan_opsi_semua_hadir(): void
    {
        $response = $this->actingAs($this->guru, 'guru')
            ->get(route('guru.absensi', [
                'id_rombel' => $this->rombel->id_rombel,
                'tanggal' => now()->format('Y-m-d'),
            ]));

        $response->assertOk()
            ->assertSee('Semua Hadir')
            ->assertSee('Isi Semua')
            ->assertSee("isiSemua('hadir')", false)
            ->assertSee('Semua Izin')
            ->assertSee('Semua Sakit')
            ->assertSee('Semua Alpa');
    }

    public function test_hapus_kategori_nilai_di_rekap_dan_update_nilai_manual_gform(): void
    {
        // Pastikan halaman rekap tanpa pilih rombel tidak error
        $this->actingAs($this->guru, 'guru')
            ->get(route('guru.rekap'))
            ->assertOk();

        // Buat kategori nilai custom 'money' & 'form' untuk siswa
        $this->actingAs($this->guru, 'guru')
            ->post(route('guru.rekap.tambah-nilai'), [
                'id_rombel' => $this->rombel->id_rombel,
                'jenis_nilai' => 'money',
                'nilai' => [$this->siswa->id_siswa => 50],
            ])->assertRedirect();

        $this->actingAs($this->guru, 'guru')
            ->post(route('guru.rekap.tambah-nilai'), [
                'id_rombel' => $this->rombel->id_rombel,
                'jenis_nilai' => 'form',
                'nilai' => [$this->siswa->id_siswa => 80],
            ])->assertRedirect();

        $this->actingAs($this->guru, 'guru')
            ->get(route('guru.rekap', ['id_rombel' => $this->rombel->id_rombel]))
            ->assertOk()
            ->assertSee('money')
            ->assertSee('form')
            ->assertSee('Hapus kategori nilai money')
            ->assertSee('Kolom Nilai Custom yang Sudah Ada (form, money)', false);

        // Update nilai individu siswa pada kategori 'money' dari 50 menjadi 70
        $this->actingAs($this->guru, 'guru')
            ->post(route('guru.rekap.update-nilai'), [
                'id_rombel' => $this->rombel->id_rombel,
                'id_siswa' => $this->siswa->id_siswa,
                'jenis_nilai' => 'money',
                'nilai' => 70,
            ])->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('nilai_siswa', [
            'id_siswa' => $this->siswa->id_siswa,
            'jenis_nilai' => 'money',
            'nilai' => 70.00,
        ]);

        // Hapus kategori nilai 'money'
        $this->actingAs($this->guru, 'guru')
            ->delete(route('guru.rekap.hapus-nilai'), [
                'id_rombel' => $this->rombel->id_rombel,
                'jenis_nilai' => 'money',
            ])->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('nilai_siswa', [
            'id_siswa' => $this->siswa->id_siswa,
            'jenis_nilai' => 'money',
        ]);

        // Test halaman Link GForm tidak menampilkan section 2 Impor File Spreadsheet / CSV
        $ujian = Ujian::create([
            'nama' => 'Ujian GForm Sync Only',
            'mapel' => 'Informatika',
            'kelas' => '10',
            'id_rombel' => $this->rombel->id_rombel,
            'id_guru' => $this->guru->id_guru,
            'jadwal' => now(),
            'durasi_menit' => 60,
            'kkm' => 75,
            'aktif' => true,
            'link_gform' => 'https://docs.google.com/forms/d/e/test-update/viewform',
        ]);

        $this->actingAs($this->guru, 'guru')
            ->get(route('guru.ujian.gform', $ujian))
            ->assertOk()
            ->assertSee('1. Link Google Form & Spreadsheet')
            ->assertDontSee('2. Impor File Spreadsheet / CSV');

        // Sync via Publish to Web (/d/e/2PACX-.../pubhtml) & fallback gviz/tq
        Http::fake([
            'docs.google.com/spreadsheets/d/e/2PACX-1vTestPub/pub?output=csv*' => Http::response(
                "NIS;Nilai\n12345678;88\n",
                200
            ),
            'docs.google.com/spreadsheets/d/fallback123/export?format=csv*' => Http::response(
                '<!doctype html><html><body>Login</body></html>',
                200
            ),
            'docs.google.com/spreadsheets/d/fallback123/gviz/tq?tqx=out:csv*' => Http::response(
                "\xEF\xBB\xBFNIS,Nama Lengkap,Score\n12345678,Siswa Test,94\n",
                200
            ),
        ]);

        $this->actingAs($this->guru, 'guru')
            ->post(route('guru.ujian.gform.sync', $ujian), [
                'gform_sheet_url' => 'https://docs.google.com/spreadsheets/d/e/2PACX-1vTestPub/pubhtml?gid=0&single=true',
            ])->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('hasil_ujian', [
            'id_ujian' => $ujian->id_ujian,
            'id_siswa' => $this->siswa->id_siswa,
            'nilai' => 88.00,
        ]);

        $this->actingAs($this->guru, 'guru')
            ->post(route('guru.ujian.gform.sync', $ujian), [
                'gform_sheet_url' => 'https://docs.google.com/spreadsheets/u/0/d/fallback123/edit?usp=sharing',
            ])->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('hasil_ujian', [
            'id_ujian' => $ujian->id_ujian,
            'id_siswa' => $this->siswa->id_siswa,
            'nilai' => 94.00,
        ]);
    }
}
