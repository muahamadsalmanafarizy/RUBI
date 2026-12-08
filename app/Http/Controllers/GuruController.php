<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Materi;
use App\Models\NilaiSiswa;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Ujian;
use App\Services\UjianService;
use App\Services\UserSyncService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GuruController extends Controller
{
    private ?string $lastSheetFetchError = null;

    public function __construct(protected UjianService $service) {}

    /** Story #5: Panel guru & administrasi. */
    public function dashboard(Request $request)
    {
        $guru = $request->user();

        $rombelList = Rombel::with('tahunAjaran')->orderBy('nama')->get();
        $selectedRombelId = $request->input('id_rombel', $rombelList->first()?->id_rombel);

        $selectedRombel = $selectedRombelId ? $rombelList->firstWhere('id_rombel', $selectedRombelId) : null;
        $rankingRombel = collect();

        if ($selectedRombel) {
            $siswaList = Siswa::where('id_rombel', $selectedRombel->id_rombel)
                ->where('status', 'aktif')
                ->with(['hasilUjian' => fn ($q) => $q->whereNotNull('nilai')])
                ->get();

            $rata = [];
            foreach ($siswaList as $s) {
                $rata[] = [
                    'id_siswa' => $s->id_siswa,
                    'nama' => $s->nama_lengkap,
                    'nis' => $s->nis,
                    'rata' => $s->rataRata(),
                    'sudah' => $s->hasilUjian->count(),
                ];
            }

            usort($rata, fn ($a, $b) => $b['rata'] <=> $a['rata']);

            $rank = 0;
            $prev = null;
            $i = 0;
            $peringkat = [];
            foreach ($rata as $row) {
                $i++;
                if ($prev === null || $row['rata'] != $prev) {
                    $rank = $i;
                    $prev = $row['rata'];
                }
                $peringkat[] = array_merge($row, ['rank' => $rank]);
            }

            $rankingRombel = collect($peringkat);

            $page = LengthAwarePaginator::resolveCurrentPage('page');
            $perPage = 10;
            $rankingRombel = new LengthAwarePaginator(
                $rankingRombel->forPage($page, $perPage)->values(),
                $rankingRombel->count(),
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                    'pageName' => 'page',
                ]
            );
        }

        return view('guru.dashboard', [
            'guru' => $guru,
            'ringkasan' => $guru->ringkasan(),
            'menunggu' => Siswa::where('status', 'menunggu')->with('rombel')->latest()->get(),
            'ujianMendatang' => Ujian::where('aktif', true)->where('jadwal', '>=', now())->with('rombel')->orderBy('jadwal')->limit(5)->get(),
            'terbaru' => Ujian::with('rombel')->latest()->limit(5)->get(),
            'rombelList' => $rombelList,
            'selectedRombel' => $selectedRombel,
            'rankingRombel' => $rankingRombel,
        ]);
    }

    public function setujui(Request $request, Siswa $siswa)
    {
        $siswa->update(['status' => 'aktif']);

        return back()->with('sukses', "Akun {$siswa->nama_lengkap} disetujui.");
    }

    public function tolak(Request $request, Siswa $siswa)
    {
        abort_if($request->string('konfirmasi')->value() !== 'hapus', 422, 'Konfirmasi tidak sesuai.');

        $nama = $siswa->nama_lengkap;
        $siswa->delete();

        return back()->with('sukses', "Pendaftaran {$nama} ditolak dan dihapus.");
    }

    /** Story #6: Manajemen ujian & buat soal. */
    public function ujianIndex(Request $request)
    {
        return view('guru.ujian.index', [
            'ujian' => Ujian::with(['rombel', 'guru'])->withCount('soal')->latest('jadwal')->get(),
        ]);
    }

    public function ujianTambah()
    {
        return $this->ujianForm();
    }

    public function ujianEdit(Ujian $ujian)
    {
        return $this->ujianForm($ujian);
    }

    public function ujianForm(?Ujian $ujian = null)
    {
        return view('guru.ujian.form', [
            'ujian' => $ujian,
            'rombel' => Rombel::with('tahunAjaran')->get(),
            'kelasList' => ['10' => 'Kelas 10', '11' => 'Kelas 11', '12' => 'Kelas 12'],
        ]);
    }

    public function ujianSimpan(Request $request, ?Ujian $ujian = null)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'mapel' => ['nullable', 'string', 'max:100'],
            'kelas' => ['required', 'in:10,11,12'],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:600'],
            'kkm' => ['required', 'numeric', 'min:0', 'max:100'],
            'aktif' => ['nullable', 'boolean'],
            'link_gform' => ['nullable', 'url', 'max:500'],
            'gform_sheet_url' => ['nullable', 'url', 'max:500'],
        ]);

        $data['aktif'] = $request->boolean('aktif');
        $data['id_guru'] = $request->user()->id_guru;
        $data['jadwal'] = $ujian?->jadwal ?? now();

        // Cari rombel yang cocok untuk kolom id_rombel jika masih dibutuhkan oleh foreign key
        $rombelKelas = Rombel::where('kelas', $data['kelas'])->first();
        $data['id_rombel'] = $rombelKelas?->id_rombel ?? Rombel::value('id_rombel') ?? 1;

        if ((! empty($data['link_gform']) || ! empty($data['gform_sheet_url'])) && empty($ujian?->gform_token)) {
            $data['gform_token'] = Str::random(32);
        }

        $ujian?->update($data) ?? Ujian::create($data);

        return redirect()->route('guru.ujian.index')->with('sukses', 'Ujian tersimpan.');
    }

    /** Halaman pengaturan Link Google Form & Sinkronisasi Nilai untuk sebuah ujian. */
    public function ujianGformForm(Ujian $ujian)
    {
        $siswaQuery = Siswa::with('rombel')->where('status', 'aktif');
        if ($ujian->id_rombel) {
            $siswaQuery->where('id_rombel', $ujian->id_rombel);
        } elseif ($ujian->kelas) {
            $siswaQuery->whereHas('rombel', fn ($q) => $q->where('kelas', $ujian->kelas));
        }

        $siswaList = $siswaQuery->orderBy('nama_lengkap')->get();
        $nilaiTerisi = $ujian->hasilUjian()->get()->keyBy('id_siswa');

        return view('guru.ujian.gform', [
            'ujian' => $ujian,
            'targetKelas' => $ujian->kelas ?? $ujian->rombel?->kelas,
            'siswaList' => $siswaList,
            'nilaiTerisi' => $nilaiTerisi,
        ]);
    }

    public function ujianGformSimpan(Request $request, Ujian $ujian)
    {
        $data = $request->validate([
            'link_gform' => ['nullable', 'url', 'max:500'],
            'gform_sheet_url' => ['nullable', 'url', 'max:500'],
        ]);

        $update = [
            'link_gform' => $data['link_gform'] ?? null,
            'gform_sheet_url' => $data['gform_sheet_url'] ?? null,
        ];

        if (empty($ujian->gform_token)) {
            $update['gform_token'] = Str::random(32);
        }

        $ujian->update($update);

        return back()->with('sukses', 'Pengaturan Google Form berhasil disimpan.');
    }

    /** Upload file CSV/Excel hasil export Google Form / Spreadsheet ke nilai ujian. */
    public function ujianGformUpload(Request $request, Ujian $ujian)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
            'kolom_nilai' => ['nullable', 'string', 'max:100'],
        ]);

        $rows = $this->bacaSpreadsheetAtauCsv($request->file('file'));
        $result = $this->service->importScoresFromRows(
            $rows,
            $ujian,
            null,
            $data['kolom_nilai'] ?? null
        );

        if ($result['imported'] === 0) {
            return back()->withErrors([
                'file' => 'Tidak ada nilai yang berhasil diimpor. Pastikan file memiliki kolom NIS/Nama/Email dan kolom Score/Nilai.',
            ]);
        }

        $pesan = "{$result['imported']} nilai siswa berhasil diimpor ke Rekap Nilai.";
        if ($result['skipped'] > 0) {
            $pesan .= " ({$result['skipped']} baris dilewati karena skor kosong atau siswa tidak ditemukan.)";
        }

        return back()->with('sukses', $pesan);
    }

    /** Input atau update nilai satu siswa secara manual dari halaman Google Form ujian. */
    public function ujianGformNilaiManual(Request $request, Ujian $ujian)
    {
        $data = $request->validate([
            'id_siswa' => ['required', 'exists:siswa,id_siswa'],
            'nilai' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $siswa = Siswa::findOrFail($data['id_siswa']);
        $nilai = round((float) $data['nilai'], 2);

        $this->service->recordGformScore($ujian, $siswa, $nilai, 'manual');

        return back()->with('sukses', "Nilai {$siswa->nama_lengkap} berhasil diperbarui menjadi {$nilai}.");
    }

    /** Tarik nilai langsung dari link Google Spreadsheet (CSV export). */
    public function ujianGformSync(Request $request, Ujian $ujian)
    {
        $data = $request->validate([
            'gform_sheet_url' => ['nullable', 'url', 'max:500'],
        ]);

        $sheetUrl = $data['gform_sheet_url'] ?? $ujian->gform_sheet_url;
        if (blank($sheetUrl)) {
            return back()->withErrors(['gform_sheet_url' => 'Masukkan link Google Spreadsheet terlebih dahulu.']);
        }

        if (! empty($data['gform_sheet_url']) && $data['gform_sheet_url'] !== $ujian->gform_sheet_url) {
            $ujian->update(['gform_sheet_url' => $data['gform_sheet_url']]);
        }

        $rows = $this->fetchRowsFromGoogleSheetUrl($sheetUrl);
        if ($rows === null) {
            $detail = $this->lastSheetFetchError ? " ({$this->lastSheetFetchError})" : '';

            return back()->withErrors([
                'gform_sheet_url' => "Gagal mengambil data dari Google Spreadsheet{$detail}. Pastikan link disetel ke \"Anyone with the link (Viewer)\" atau \"Publish to web (CSV)\".",
            ]);
        }

        $result = $this->service->importScoresFromRows($rows, $ujian);
        if ($result['imported'] === 0) {
            $headerInfo = ! empty($result['headers']) ? ' Header terbaca: ' . implode(', ', array_slice($result['headers'], 0, 6)) . '.' : '';
            $notFoundInfo = ! empty($result['not_found']) ? ' Siswa tidak cocok: ' . implode(', ', array_slice($result['not_found'], 0, 3)) . '.' : '';

            return back()->withErrors([
                'gform_sheet_url' => "Spreadsheet terbaca, tetapi tidak ada nilai siswa yang cocok. Pastikan ada kolom NIS/Nama/Email dan kolom Score/Nilai.{$headerInfo}{$notFoundInfo}",
            ]);
        }

        $pesan = "Sinkronisasi berhasil: {$result['imported']} nilai siswa masuk ke Rekap Nilai.";
        if ($result['skipped'] > 0) {
            $pesan .= " ({$result['skipped']} baris dilewati.)";
        }

        return back()->with('sukses', $pesan);
    }


    public function ujianHapus(Ujian $ujian)
    {
        $ujian->delete();

        return back()->with('sukses', 'Ujian dipindahkan ke arsip/riwayat. Riwayat pengerjaan siswa tetap aman.');
    }

    public function ujianToggleStatus(Ujian $ujian)
    {
        $ujian->update([
            'aktif' => ! $ujian->aktif,
        ]);

        $statusTeks = $ujian->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('sukses', "Ujian berhasil {$statusTeks}.");
    }

    /** Manage soal dalam satu ujian. */
    public function soalIndex(Ujian $ujian)
    {
        return view('guru.soal.index', [
            'ujian' => $ujian,
            'soal' => $ujian->soal()->orderBy('id_soal')->get(),
            'totalBobot' => $ujian->totalBobot(),
        ]);
    }

    public function soalSimpan(Request $request, Ujian $ujian)
    {
        $tipe = $request->input('tipe', 'pg');

        if ($tipe === 'pg') {
            $data = $request->validate([
                'pertanyaan' => ['required', 'string'],
                'a' => ['required', 'string'],
                'b' => ['required', 'string'],
                'c' => ['nullable', 'string'],
                'd' => ['nullable', 'string'],
                'kunci' => ['required', 'in:A,B,C,D'],
                'bobot' => ['required', 'numeric', 'gt:0'],
            ]);

            $opsi = array_filter([
                'A' => $data['a'],
                'B' => $data['b'],
                'C' => $data['c'] ?? null,
                'D' => $data['d'] ?? null,
            ], fn ($v) => $v !== null && $v !== '');

            if (count($opsi) < 2) {
                return back()->withErrors(['a' => 'Minimal 2 opsi jawaban harus terisi.'])->withInput();
            }

            Soal::create([
                'tipe' => 'pg',
                'pertanyaan' => $data['pertanyaan'],
                'opsi' => $opsi,
                'kunci_jawaban' => $data['kunci'],
                'bobot' => $data['bobot'],
                'id_guru' => $request->user()->id_guru,
                'id_ujian' => $ujian->id_ujian,
                'kelas' => $ujian->kelas ?? $ujian->rombel?->kelas ?? '10',
            ]);
        } elseif ($tipe === 'menjodohkan') {
            $data = $request->validate([
                'pertanyaan' => ['required', 'string'],
                'kiri' => ['required', 'array', 'min:2'],
                'kiri.*' => ['required', 'string'],
                'kanan' => ['required', 'array', 'min:2'],
                'kanan.*' => ['required', 'string'],
                'bobot' => ['required', 'numeric', 'gt:0'],
            ]);

            $kunci = [];
            foreach ($data['kiri'] as $idx => $kiriText) {
                $kananText = $data['kanan'][$idx] ?? '';
                if ($kiriText !== '' && $kananText !== '') {
                    $kunci[$kiriText] = $kananText;
                }
            }

            Soal::create([
                'tipe' => 'menjodohkan',
                'pertanyaan' => $data['pertanyaan'],
                'opsi' => [
                    'kiri' => array_values($data['kiri']),
                    'kanan' => array_values($data['kanan']),
                ],
                'kunci_jawaban' => $kunci,
                'bobot' => $data['bobot'],
                'id_guru' => $request->user()->id_guru,
                'id_ujian' => $ujian->id_ujian,
                'kelas' => $ujian->kelas ?? $ujian->rombel?->kelas ?? '10',
            ]);
        } elseif ($tipe === 'benar_salah') {
            $data = $request->validate([
                'pertanyaan' => ['required', 'string'],
                'pernyataan' => ['required', 'array', 'min:1'],
                'pernyataan.*' => ['required', 'string'],
                'kunci_bs' => ['required', 'array'],
                'kunci_bs.*' => ['required', 'in:Benar,Salah'],
                'bobot' => ['required', 'numeric', 'gt:0'],
            ]);

            $kunci = [];
            foreach ($data['pernyataan'] as $idx => $pText) {
                if ($pText !== '') {
                    $kunci[$pText] = $data['kunci_bs'][$idx] ?? 'Benar';
                }
            }

            Soal::create([
                'tipe' => 'benar_salah',
                'pertanyaan' => $data['pertanyaan'],
                'opsi' => array_values($data['pernyataan']),
                'kunci_jawaban' => json_encode($kunci),
                'bobot' => $data['bobot'],
                'id_guru' => $request->user()->id_guru,
                'id_ujian' => $ujian->id_ujian,
                'kelas' => $ujian->kelas ?? $ujian->rombel?->kelas ?? '10',
            ]);
        } elseif ($tipe === 'esai') {
            $data = $request->validate([
                'pertanyaan' => ['required', 'string'],
                'kunci_esai' => ['required', 'string'],
                'bobot' => ['required', 'numeric', 'gt:0'],
            ]);

            Soal::create([
                'tipe' => 'esai',
                'pertanyaan' => $data['pertanyaan'],
                'opsi' => [],
                'kunci_jawaban' => $data['kunci_esai'],
                'bobot' => $data['bobot'],
                'id_guru' => $request->user()->id_guru,
                'id_ujian' => $ujian->id_ujian,
                'kelas' => $ujian->kelas ?? $ujian->rombel?->kelas ?? '10',
            ]);
        }

        return back()->with('sukses', 'Soal berhasil ditambahkan.');
    }

    public function soalHapus(Soal $soal)
    {
        $soal->delete();

        return back()->with('sukses', 'Soal dihapus.');
    }

    /** Story #7: Absensi siswa. */
    public function absensiForm(Request $request)
    {
        // Tanpa rombel terpilih, halaman ini hanya menampilkan form pemilihan.
        if (! $request->filled('id_rombel')) {
            return view('guru.absensi', [
                'rombel' => null,
                'siswa' => collect(),
                'terisi' => collect(),
                'tanggal' => $request->input('tanggal', now()->format('Y-m-d')),
                'rombelList' => Rombel::with('tahunAjaran')->get(),
            ]);
        }

        $data = $request->validate([
            'id_rombel' => ['required', 'exists:rombel,id_rombel'],
            'tanggal' => ['required', 'date'],
        ]);

        $rombel = Rombel::with('tahunAjaran')->findOrFail($data['id_rombel']);

        $terisi = Absensi::whereDate('tanggal', $data['tanggal'])
            ->whereIn('id_siswa', fn ($q) => $q->select('id_siswa')->from('siswa')->where('id_rombel', $rombel->id_rombel))
            ->get()
            ->keyBy('id_siswa');

        return view('guru.absensi', [
            'rombel' => $rombel,
            'siswa' => $rombel->siswa()->where('status', 'aktif')->orderBy('nama_lengkap')->get(),
            'terisi' => $terisi,
            'tanggal' => $data['tanggal'],
            'rombelList' => Rombel::with('tahunAjaran')->get(),
        ]);
    }

    public function absensiSimpan(Request $request)
    {
        $data = $request->validate([
            'id_rombel' => ['required', 'exists:rombel,id_rombel'],
            'tanggal' => ['required', 'date'],
            // Pesan validasi ditulis manual: aturan wildcard `status.*` tidak punya
            // nama field yang bisa ditampilkan, sehingga pesan mentah
            // "validation.required" akan bocor ke layar.
            'status' => ['required', 'array'],
            'status.*' => ['required', 'in:hadir,izin,sakit,alpa'],
            'keterangan' => 'nullable',
            'keterangan.*' => ['nullable', 'string', 'max:255'],
        ], [
            'status.required' => 'Pilih rombel dan isi kehadiran setiap siswa.',
            'status.*.required' => 'Setiap siswa wajib memiliki status kehadiran (Hadir/Izin/Sakit/Alpa).',
            'status.*.in' => 'Status kehadiran tidak valid.',
            'keterangan.*.max' => 'Keterangan maksimal 255 karakter.',
        ]);

        $siswaIds = Siswa::where('id_rombel', $data['id_rombel'])->pluck('id_siswa');
        $status = $data['status'];

        $belum = $siswaIds->reject(fn ($id) => isset($status[$id]))->all();

        if ($belum) {
            return back()->withErrors([
                'status' => 'Ada '.count($belum).' siswa yang belum memiliki status kehadiran.',
            ])->withInput();
        }

        foreach ($siswaIds as $id) {
            $st = $status[$id];
            $ket = $data['keterangan'][$id] ?? null;

            if ($st === 'izin' && blank($ket)) {
                return back()->withErrors([
                    'keterangan' => 'Keterangan wajib diisi untuk siswa berstatus izin.',
                ])->withInput();
            }

            // whereDate dipakai, bukan updateOrCreate: kolom tanggal di-cast sebagai date
            // sehingga pencarian updateOrCreate bisa gagal mencocokkan format.
            $sudahAda = Absensi::where('id_siswa', $id)->whereDate('tanggal', $data['tanggal'])->first();

            if ($sudahAda) {
                $sudahAda->update(['status' => $st, 'keterangan' => $ket]);
            } else {
                Absensi::create([
                    'id_siswa' => $id,
                    'tanggal' => $data['tanggal'],
                    'status' => $st,
                    'keterangan' => $ket,
                ]);
            }
        }

        return back()->with('sukses', 'Absensi tersimpan.');
    }

    /** Story #8: Rekapitulasi nilai + export Excel. */
    public function rekap(Request $request)
    {
        // Tanpa rombel terpilih, hanya tampilkan form filter.
        if (! $request->filled('id_rombel')) {
            return view('guru.rekap', [
                'rombel' => null,
                'baris' => collect(),
                'ujianList' => collect(),
                'jenisNilaiList' => collect(),
                'rombelList' => Rombel::with('tahunAjaran')->get(),
                'q' => $request->q,
            ]);
        }

        $request->validate([
            'id_rombel' => ['required', 'exists:rombel,id_rombel'],
        ]);

        $rombel = Rombel::with('tahunAjaran')->findOrFail($request->id_rombel);
        $rekapData = $this->service->rekap($rombel->id_rombel);

        $semuaBaris = $rekapData['baris'];
        if ($request->filled('q')) {
            $q = mb_strtolower($request->q);
            $semuaBaris = $semuaBaris->filter(fn ($b) => str_contains(mb_strtolower($b->nama_lengkap), $q) || str_contains($b->nis, $q) || str_contains(mb_strtolower($b->rayon ?? ''), $q));
        }

        $page = LengthAwarePaginator::resolveCurrentPage('page');
        $perPage = 36;
        $baris = new LengthAwarePaginator(
            $semuaBaris->forPage($page, $perPage)->values(),
            $semuaBaris->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'page',
            ]
        );

        return view('guru.rekap', [
            'rombel' => $rombel,
            'baris' => $baris,
            'semuaSiswa' => $rekapData['baris'],
            'totalSiswa' => $semuaBaris->count(),
            'rataRataKelas' => $semuaBaris->avg(fn ($b) => $b->rata_rata ?? 0),
            'ujianList' => $rekapData['ujianList'],
            'jenisNilaiList' => $rekapData['jenisNilaiList'],
            'rombelList' => Rombel::with('tahunAjaran')->get(),
            'q' => $request->q,
        ]);
    }

    public function rekapTambahNilai(Request $request)
    {
        $data = $request->validate([
            'id_rombel' => ['required', 'exists:rombel,id_rombel'],
            'jenis_nilai' => ['required', 'string', 'max:100'],
            'nilai' => ['required', 'array'],
            'nilai.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        foreach ($data['nilai'] as $idSiswa => $val) {
            if ($val !== null && $val !== '') {
                \App\Models\NilaiSiswa::updateOrCreate(
                    ['id_siswa' => $idSiswa, 'jenis_nilai' => $data['jenis_nilai']],
                    ['nilai' => (float) $val]
                );
            }
        }

        return back()->with('sukses', "Kolom nilai '{$data['jenis_nilai']}' berhasil disimpan.");
    }

    public function rekapUpdateNilai(Request $request)
    {
        $data = $request->validate([
            'id_rombel' => ['required', 'exists:rombel,id_rombel'],
            'id_siswa' => ['required', 'exists:siswa,id_siswa'],
            'jenis_nilai' => ['required', 'string', 'max:100'],
            'nilai' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $siswa = Siswa::findOrFail($data['id_siswa']);
        
        // Validasi siswa termasuk dalam rombel yg dituju
        if ($siswa->id_rombel != $data['id_rombel']) {
            return back()->withErrors(['id_siswa' => 'Siswa tidak terdapat dalam rombel ini.']);
        }

        NilaiSiswa::updateOrCreate(
            ['id_siswa' => $data['id_siswa'], 'jenis_nilai' => $data['jenis_nilai']],
            ['nilai' => (float) $data['nilai']]
        );

        return back()->with('sukses', "Nilai {$siswa->nama_lengkap} pada kategori '{$data['jenis_nilai']}' berhasil diperbarui menjadi {$data['nilai']}.");
    }

    public function rekapHapusNilai(Request $request)
    {
        $data = $request->validate([
            'id_rombel' => ['required', 'exists:rombel,id_rombel'],
            'jenis_nilai' => ['required', 'string', 'max:100'],
        ]);

        $siswaIds = Siswa::where('id_rombel', $data['id_rombel'])->pluck('id_siswa');

        $deleted = \App\Models\NilaiSiswa::whereIn('id_siswa', $siswaIds)
            ->where('jenis_nilai', $data['jenis_nilai'])
            ->delete();

        if ($deleted === 0) {
            return back()->withErrors([
                'jenis_nilai' => "Kategori nilai '{$data['jenis_nilai']}' tidak ditemukan pada rombel ini.",
            ]);
        }

        return back()->with('sukses', "Kategori nilai '{$data['jenis_nilai']}' berhasil dihapus.");
    }

    /** Impor nilai dari file CSV/Excel atau Link Google Spreadsheet (GForm) langsung di halaman Rekap Nilai. */
    public function rekapImportGform(Request $request)
    {
        $data = $request->validate([
            'id_rombel' => ['required', 'exists:rombel,id_rombel'],
            'target_type' => ['required', 'in:ujian,custom'],
            'id_ujian' => ['nullable', 'required_if:target_type,ujian', 'exists:ujian,id_ujian'],
            'jenis_nilai' => ['nullable', 'required_if:target_type,custom', 'string', 'max:100'],
            'file' => ['nullable', 'file', 'mimes:csv,txt,xlsx,xls'],
            'sheet_url' => ['nullable', 'url', 'max:500'],
        ]);

        if (! $request->hasFile('file') && blank($data['sheet_url'] ?? null)) {
            return back()->withErrors([
                'file' => 'Upload file CSV/Excel atau masukkan Link Google Spreadsheet.',
            ]);
        }

        if ($request->hasFile('file')) {
            $rows = $this->bacaSpreadsheetAtauCsv($request->file('file'));
        } else {
            $rows = $this->fetchRowsFromGoogleSheetUrl($data['sheet_url']);
            if ($rows === null) {
                $detail = $this->lastSheetFetchError ? " ({$this->lastSheetFetchError})" : '';

                return back()->withErrors([
                    'sheet_url' => "Gagal mengambil data dari Google Spreadsheet{$detail}. Pastikan link bersifat publik (\"Anyone with the link can view\" / \"Publish to web\").",
                ]);
            }
        }

        $targetUjian = $data['target_type'] === 'ujian'
            ? Ujian::withTrashed()->findOrFail($data['id_ujian'])
            : null;
        $targetJenisNilai = $data['target_type'] === 'custom'
            ? trim((string) $data['jenis_nilai'])
            : null;

        $result = $this->service->importScoresFromRows($rows, $targetUjian, $targetJenisNilai);

        if ($result['imported'] === 0) {
            $headerInfo = ! empty($result['headers']) ? ' Header terbaca: ' . implode(', ', array_slice($result['headers'], 0, 6)) . '.' : '';
            $notFoundInfo = ! empty($result['not_found']) ? ' Siswa tidak cocok: ' . implode(', ', array_slice($result['not_found'], 0, 3)) . '.' : '';

            return back()->withErrors([
                'file' => "Tidak ada nilai yang berhasil diimpor. Pastikan file/spreadsheet memiliki kolom NIS/Nama/Email dan kolom Score/Nilai.{$headerInfo}{$notFoundInfo}",
            ]);
        }

        $labelTarget = $targetUjian ? "ujian '{$targetUjian->nama}'" : "kolom nilai '{$targetJenisNilai}'";
        $pesan = "Berhasil mengimpor {$result['imported']} nilai ke {$labelTarget}.";
        if ($result['skipped'] > 0) {
            $pesan .= " ({$result['skipped']} baris dilewati.)";
        }

        return back()->with('sukses', $pesan);
    }

    public function rekapExport(Request $request)
    {
        $data = $request->validate([
            'id_rombel' => ['required', 'exists:rombel,id_rombel'],
        ]);

        $rombel = Rombel::with('tahunAjaran')->findOrFail($data['id_rombel']);
        $rekapData = $this->service->rekap($rombel->id_rombel);
        $baris = $rekapData['baris'];
        if ($request->filled('q')) {
            $q = mb_strtolower($request->q);
            $baris = $baris->filter(fn ($b) => str_contains(mb_strtolower($b->nama_lengkap), $q) || str_contains($b->nis, $q) || str_contains(mb_strtolower($b->rayon ?? ''), $q))->values();
        }
        $ujianList = $rekapData['ujianList'];
        $jenisNilaiList = $rekapData['jenisNilaiList'];

        if ($baris->isEmpty()) {
            return back()->with('sukses', 'Tidak ada data untuk diekspor.');
        }

        $sheet = (new Spreadsheet)->getActiveSheet();
        $sheet->setTitle('Rekap Nilai');

        $headers = ['No', 'Nama Lengkap', 'NIS', 'Rayon'];
        foreach ($ujianList as $u) {
            $headers[] = ($u->isGform() ? 'GForm: ' : 'Ujian: ') . $u->nama;
        }
        foreach ($jenisNilaiList as $j) {
            $headers[] = $j;
        }
        array_push($headers, 'Rata-rata', 'Hadir', 'Izin', 'Sakit', 'Alpa');

        $sheet->fromArray([$headers], null, 'A1');

        $rowNum = 2;
        foreach ($baris as $i => $b) {
            $row = [
                $i + 1,
                $b->nama_lengkap,
                $b->nis,
                $b->rayon ?? '-',
            ];

            foreach ($ujianList as $u) {
                $score = $b->ujian_scores[$u->id_ujian]->nilai ?? null;
                $row[] = $score !== null ? (float) $score : '-';
            }

            foreach ($jenisNilaiList as $j) {
                $score = $b->nilai_tambahan[$j]->nilai ?? null;
                $row[] = $score !== null ? (float) $score : '-';
            }

            $row[] = $b->rata_rata !== null ? (float) $b->rata_rata : '-';
            $row[] = $b->hadir;
            $row[] = $b->izin;
            $row[] = $b->sakit;
            $row[] = $b->alpa;

            $sheet->fromArray([$row], null, 'A' . $rowNum);
            $rowNum++;
        }

        $colCount = count($headers);
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);
        $lastRow = $rowNum - 1;

        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '9F1239'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        if ($lastRow >= 1) {
            $sheet->getStyle("A1:{$lastCol}{$lastRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => 'E5E7EB'],
                    ],
                ],
            ]);
        }

        for ($colIdx = 1; $colIdx <= $colCount; $colIdx++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $namaFile = 'rekap-'.str($rombel->kelas.'-'.$rombel->nama)->slug().'.xlsx';

        return response()->streamDownload(function () use ($sheet) {
            (new Xlsx($sheet->getParent()))->save('php://output');
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Import data siswa & rombel massal dari Excel. */
    public function importForm()
    {
        return view('guru.import', [
            'rombel' => Rombel::with('tahunAjaran')->get(),
        ]);
    }

    public function importProses(Request $request)
    {
        $data = $request->validate([
            'id_rombel' => ['required', 'exists:rombel,id_rombel'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv'],
        ]);

        $defaultRombel = Rombel::findOrFail($data['id_rombel']);
        $path = $request->file('file')->getRealPath();
        $ext = strtolower($request->file('file')->getClientOriginalExtension());

        $rawRows = $ext === 'csv'
            ? $this->bacaCsv($path)
            : \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet()->toArray();

        // Bersihkan baris yang seluruh kolomnya kosong
        $rows = array_values(array_filter($rawRows, function ($row) {
            if (!is_array($row)) return false;
            foreach ($row as $cell) {
                if ($cell !== null && trim((string)$cell) !== '') return true;
            }
            return false;
        }));

        if (empty($rows)) {
            return back()->withErrors(['file' => 'File Excel kosong atau tidak memiliki data yang valid.']);
        }

        // 1. Deteksi apakah baris pertama adalah Header
        $firstRow = array_map(fn($v) => strtolower(trim((string)$v)), $rows[0]);
        $hasHeader = false;
        $colMap = [
            'no' => null,
            'nis' => null,
            'nama' => null,
            'rayon' => null,
            'jk' => null,
            'rombel' => null,
            'absensi' => null,
            'nilai' => null,
        ];

        foreach ($firstRow as $idx => $headerText) {
            $h = preg_replace('/[^a-z0-9]/', '', $headerText);
            if (in_array($h, ['no', 'nomor', 'num', 'number'])) {
                $colMap['no'] = $idx;
                $hasHeader = true;
            } elseif (in_array($h, ['nis', 'nisn', 'noinduk', 'nomorinduk', 'id'])) {
                $colMap['nis'] = $idx;
                $hasHeader = true;
            } elseif (in_array($h, ['nama', 'namalengkap', 'namasiswa', 'student', 'name'])) {
                $colMap['nama'] = $idx;
                $hasHeader = true;
            } elseif (in_array($h, ['rayon', 'ray'])) {
                $colMap['rayon'] = $idx;
                $hasHeader = true;
            } elseif (in_array($h, ['jk', 'jeniskelamin', 'gender', 'lp', 'sex'])) {
                $colMap['jk'] = $idx;
                $hasHeader = true;
            } elseif (in_array($h, ['rombel', 'rombonganbelajar', 'kelas', 'class'])) {
                $colMap['rombel'] = $idx;
                $hasHeader = true;
            } elseif (in_array($h, ['absensi', 'status', 'kehadiran'])) {
                $colMap['absensi'] = $idx;
                $hasHeader = true;
            } elseif (in_array($h, ['nilai', 'score'])) {
                $colMap['nilai'] = $idx;
                $hasHeader = true;
            }
        }

        // Tentukan baris data (lewati header jika ada)
        $dataRows = $hasHeader ? array_slice($rows, 1) : $rows;

        $jumlahSiswa = 0;
        $jumlahAbsensi = 0;
        $jumlahNilai = 0;

        foreach ($dataRows as $r) {
            $r = array_values($r);
            if (empty(array_filter($r, fn($v) => $v !== null && trim((string)$v) !== ''))) {
                continue;
            }

            if ($hasHeader && $colMap['nama'] !== null && $colMap['nis'] !== null) {
                $nis = trim((string)($r[$colMap['nis']] ?? ''));
                $nama = trim((string)($r[$colMap['nama']] ?? ''));
                $rayon = $colMap['rayon'] !== null ? trim((string)($r[$colMap['rayon']] ?? '')) : '';
                $jk = $colMap['jk'] !== null ? trim((string)($r[$colMap['jk']] ?? '')) : '';
                $rombelStr = $colMap['rombel'] !== null ? trim((string)($r[$colMap['rombel']] ?? '')) : '';
                $absensiStatus = $colMap['absensi'] !== null ? strtolower(trim((string)($r[$colMap['absensi']] ?? ''))) : '';
                $nilaiVal = ($colMap['nilai'] !== null && isset($r[$colMap['nilai']]) && is_numeric($r[$colMap['nilai']])) ? (float)$r[$colMap['nilai']] : null;
            } else {
                // Positional detection:
                // Format utama sesuai request user:
                // Kolom: No (0), NIS (1), Nama (2), Rayon (3), JK (4), Rombel (5)
                $firstVal = trim((string)($r[0] ?? ''));
                $secondVal = trim((string)($r[1] ?? ''));

                // Format baku: No(0) | NIS(1) | Nama(2) | Rayon(3) | JK(4) | Rombel(5)
                // Deteksi kolom No: angka pendek (1–4 digit) di posisi pertama.
                if (is_numeric($firstVal) && strlen($firstVal) <= 4 && !empty($secondVal)) {
                    // Ada kolom No di depan: No | NIS | Nama | Rayon | JK | Rombel
                    $nis      = $secondVal;
                    $nama     = trim((string)($r[2] ?? ''));
                    $rayon    = trim((string)($r[3] ?? ''));
                    $jk       = trim((string)($r[4] ?? ''));
                    $rombelStr = trim((string)($r[5] ?? ''));
                    $absensiStatus = strtolower(trim((string)($r[6] ?? '')));
                    $nilaiVal = (isset($r[7]) && is_numeric($r[7])) ? (float)$r[7] : null;
                } elseif (!is_numeric($firstVal) && is_numeric($secondVal)) {
                    // Kolom pertama berisi teks (Nama), kedua angka (NIS)
                    // Format: Nama | NIS | Rayon | JK | Rombel
                    $nama     = $firstVal;
                    $nis      = $secondVal;
                    $rayon    = trim((string)($r[2] ?? ''));
                    $jk       = trim((string)($r[3] ?? ''));
                    $rombelStr = trim((string)($r[4] ?? ''));
                    $absensiStatus = strtolower(trim((string)($r[5] ?? '')));
                    $nilaiVal = (isset($r[6]) && is_numeric($r[6])) ? (float)$r[6] : null;
                } else {
                    // Kolom pertama adalah NIS (angka panjang tanpa No di depan)
                    // Format: NIS | Nama | Rayon | JK | Rombel
                    $nis      = $firstVal;
                    $nama     = $secondVal;
                    $rayon    = trim((string)($r[2] ?? ''));
                    $jk       = trim((string)($r[3] ?? ''));
                    $rombelStr = trim((string)($r[4] ?? ''));
                    $absensiStatus = strtolower(trim((string)($r[5] ?? '')));
                    $nilaiVal = (isset($r[6]) && is_numeric($r[6])) ? (float)$r[6] : null;
                }
            }

            // Validasi baris: NIS dan Nama wajib ada
            if ($nama === '' || $nis === '' || strtolower($nama) === 'nama' || strtolower($nis) === 'nis') {
                continue;
            }

            // Normalisasi jenis kelamin (L / P)
            $jkClean = strtoupper(trim((string)$jk));
            if ($jkClean === 'PEREMPUAN') $jkClean = 'P';
            if ($jkClean === 'LAKI-LAKI' || $jkClean === 'LAKI') $jkClean = 'L';
            if (!in_array($jkClean, ['L', 'P'])) {
                $jkClean = $jkClean ? substr($jkClean, 0, 1) : null;
            }

            // Tentukan target rombel siswa
            $targetRombelId = $defaultRombel->id_rombel;
            if (!empty($rombelStr)) {
                $targetRombel = Rombel::where('nama', $rombelStr)
                    ->orWhere('nama', 'like', "%{$rombelStr}%")
                    ->first();
                if ($targetRombel) {
                    $targetRombelId = $targetRombel->id_rombel;
                }
            }

            $siswa = Siswa::where('nis', $nis)->first();

            if ($siswa) {
                $siswa->update([
                    'nama_lengkap' => $nama,
                    'id_rombel' => $targetRombelId,
                    'rayon' => $rayon ?: $siswa->rayon,
                    'jk' => $jkClean ?: $siswa->jk,
                ]);
            } else {
                $siswa = Siswa::create([
                    'nama_lengkap' => $nama,
                    'nis' => $nis,
                    'id_rombel' => $targetRombelId,
                    'rayon' => $rayon ?: null,
                    'jk' => $jkClean ?: null,
                    'status' => 'aktif',
                    // Akun otomatis: password = NIS siswa, langsung aktif tanpa konfirmasi guru
                    'password_hash' => $nis,
                ]);
                $jumlahSiswa++;
            }

            // Sync ke tabel `users` — untuk siswa baru, kirim NIS sebagai rawPassword
            $rawPw = ($siswa->wasRecentlyCreated) ? $nis : null;
            UserSyncService::syncSiswa($siswa, $rawPw);

            // Sync Absensi bila status valid diisi
            if (in_array($absensiStatus, ['hadir', 'izin', 'sakit', 'alpa'])) {
                Absensi::updateOrCreate(
                    ['id_siswa' => $siswa->id_siswa, 'tanggal' => today()->format('Y-m-d')],
                    ['status' => $absensiStatus, 'keterangan' => 'Imported via Excel']
                );
                $jumlahAbsensi++;
            }

            // Sync Nilai di Rekap bila ada di Excel
            if ($nilaiVal !== null) {
                \App\Models\NilaiSiswa::updateOrCreate(
                    ['id_siswa' => $siswa->id_siswa, 'jenis_nilai' => 'Nilai Impor Excel'],
                    ['nilai' => $nilaiVal]
                );
                $jumlahNilai++;
            }
        }

        return back()->with('sukses', "Import berhasil: {$jumlahSiswa} siswa baru ditambahkan (login: NIS, password: NIS). {$jumlahAbsensi} absensi dicatat, {$jumlahNilai} nilai diimpor ke rekap.");
    }

    private function bacaCsv(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'r');

        while (($line = fgetcsv($handle)) !== false) {
            $rows[] = $line;
        }
        fclose($handle);

        return $rows;
    }

    private function bacaSpreadsheetAtauCsv(\Illuminate\Http\UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $ext = strtolower($file->getClientOriginalExtension());

        if (in_array($ext, ['csv', 'txt'], true)) {
            return $this->bacaCsv($path);
        }

        return \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet()->toArray(null, true, false);
    }

    private function fetchRowsFromGoogleSheetUrl(string $url): ?array
    {
        $this->lastSheetFetchError = null;
        $candidateUrls = $this->service->getGoogleSheetCandidateUrls($url);
        $headers = [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
            'Accept' => 'text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/plain,*/*;q=0.8',
        ];

        $errors = [];

        foreach ($candidateUrls as $candidateUrl) {
            $response = null;
            try {
                $response = Http::timeout(20)->withHeaders($headers)->get($candidateUrl);
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                try {
                    $response = Http::withoutVerifying()->timeout(20)->withHeaders($headers)->get($candidateUrl);
                } catch (\Throwable $inner) {
                    $errors[] = 'Koneksi gagal: ' . $inner->getMessage();
                    continue;
                }
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
                continue;
            }

            if (! $response->successful()) {
                $errors[] = 'HTTP ' . $response->status();
                continue;
            }

            $body = $response->body();
            if (trim($body) === '') {
                $errors[] = 'Respons kosong';
                continue;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));

            // Handle XLSX response (misal file .xlsx di Google Drive atau fallback export=xlsx)
            if (str_starts_with($body, 'PK') || str_contains($contentType, 'spreadsheetml')) {
                $tmpPath = tempnam(sys_get_temp_dir(), 'gsheet_') . '.xlsx';
                file_put_contents($tmpPath, $body);
                try {
                    $rows = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpPath)->getActiveSheet()->toArray(null, true, false);
                    @unlink($tmpPath);
                    if (! empty($rows)) {
                        return $rows;
                    }
                } catch (\Throwable $e) {
                    @unlink($tmpPath);
                    $errors[] = 'Gagal membaca XLSX: ' . $e->getMessage();
                    continue;
                }
            }

            $lowerBody = strtolower($body);
            if (str_contains($lowerBody, '<!doctype html') || str_contains($lowerBody, '<html')) {
                if (str_contains($lowerBody, 'accounts.google.com') || str_contains($lowerBody, 'servicelogin')) {
                    $errors[] = 'Google meminta login (link belum publik atau dibatasi domain)';
                } else {
                    $errors[] = 'Respons berupa HTML, bukan CSV';
                }
                continue;
            }

            $body = preg_replace('/^\xEF\xBB\xBF/', '', $body);
            $firstLine = strtok($body, "\r\n") ?: '';
            $delimiter = ',';
            if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
                $delimiter = ';';
            } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) {
                $delimiter = "\t";
            }

            $rows = [];
            $stream = fopen('php://temp', 'r+');
            fwrite($stream, $body);
            rewind($stream);
            while (($line = fgetcsv($stream, 0, $delimiter)) !== false) {
                $rows[] = $line;
            }
            fclose($stream);

            if (! empty($rows)) {
                return $rows;
            }
        }

        $this->lastSheetFetchError = ! empty($errors) ? implode('; ', array_unique($errors)) : null;

        return null;
    }

    /** Materi management. */
    public function materiIndex(Request $request)
    {
        $materi = Materi::with('guru')
            ->when($request->filled('kelas'), fn ($q) => $q->where('kelas', $request->kelas))
            ->latest()
            ->get();

        return view('guru.materi', ['materi' => $materi, 'kelas' => $request->kelas]);
    }

    public function materiSimpan(Request $request)
    {
        $data = $request->validate([
            'kelas' => ['required', 'string', 'max:10'],
            'judul' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'in:pdf,ppt,video,dokumen'],
            'mapel' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'max:10240'],
        ]);

        $path = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $originalName = basename($file->getClientOriginalName());
            $safeName = preg_replace('/[\/\\\\:*?"<>|]/', '_', $originalName);
            if ($safeName === '' || $safeName === '.' || $safeName === '..') {
                $safeName = 'materi.' . $file->getClientOriginalExtension();
            }

            $folder = 'materi';
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($folder . '/' . $safeName)) {
                $folder = 'materi/' . now()->format('YmdHis') . '_' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(4));
            }

            $path = $file->storeAs($folder, $safeName, 'public');
        }

        Materi::create([
            'kelas' => $data['kelas'],
            'judul' => $data['judul'],
            'jenis' => $data['jenis'],
            'mapel' => $data['mapel'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
            'file_path' => $path,
            'id_guru' => $request->user()->id_guru,
        ]);

        return back()->with('sukses', 'Materi ditambahkan.');
    }

    public function materiHapus(Materi $materi)
    {
        if ($materi->file_path && ! filter_var($materi->file_path, FILTER_VALIDATE_URL)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($materi->file_path);
        }

        $materi->delete();

        return back()->with('sukses', 'Materi dihapus.');
    }

    /** Manajemen rombel & siswa. */
    public function rombelIndex()
    {
        return view('guru.rombel', [
            'rombel' => Rombel::with('tahunAjaran')->withCount('siswa')->get(),
            'tahunAjaran' => \App\Models\TahunAjaran::all(),
        ]);
    }

    public function rombelSimpan(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'kelas' => ['required', 'string', 'max:10'],
            'id_tahun_ajaran' => ['required', 'exists:tahun_ajaran,id_tahun_ajaran'],
        ]);

        Rombel::create($data);

        return back()->with('sukses', 'Rombel ditambahkan.');
    }

    public function rombelHapus(Rombel $rombel)
    {
        $rombel->delete();

        return back()->with('sukses', 'Rombel dihapus.');
    }

    public function siswaHapus(Siswa $siswa)
    {
        $nama = $siswa->nama_lengkap;
        $siswa->delete();

        return back()->with('sukses', "Siswa {$nama} dihapus.");
    }

    public function profilForm(Request $request)
    {
        $guru = $request->user();
        $tahunAjaran = \App\Models\TahunAjaran::where('aktif', true)->first();
        $mapel = $guru->materi()->whereNotNull('mapel')->pluck('mapel')->unique()->filter()->implode(', ');
        if (! $mapel) {
            $mapel = 'Pendidikan Pancasila';
        }

        return view('guru.profil', [
            'user' => $guru,
            'guru' => $guru,
            'role' => 'guru',
            'tahunAjaranAktif' => $tahunAjaran,
            'mapelAmpuan' => $mapel,
        ]);
    }

    public function profilUpdate(Request $request)
    {
        $guru = $request->user();
        $oldEmail = $guru->email;

        $data = $request->validate([
            'nama' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:100', 'unique:guru,email,' . $guru->id_guru . ',id_guru'],
            'foto_profile' => ['nullable', 'image', 'max:2048'],
            'password_saat_ini' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if (! empty($data['password_saat_ini'])) {
            if (! \Illuminate\Support\Facades\Hash::check($data['password_saat_ini'], $guru->password_hash)) {
                return back()->withErrors(['password_saat_ini' => 'Password saat ini tidak sesuai.'])->withInput();
            }
        }

        if ($request->hasFile('foto_profile')) {
            $path = $request->file('foto_profile')->store('profil', 'public');
            $data['foto_profile'] = $path;
        }

        if (! empty($data['password'])) {
            $data['password_hash'] = $data['password'];
        }
        unset($data['password'], $data['password_saat_ini']);

        $updateData = array_filter($data, fn ($val) => $val !== null);
        if (! empty($updateData)) {
            $guru->update($updateData);
        }

        // Sinkronisasi perubahan email ke tabel users jika berubah
        if (! empty($data['email']) && $data['email'] !== $oldEmail) {
            \App\Models\User::where('email', $oldEmail)->update(['email' => $data['email']]);
        }

        UserSyncService::syncGuru($guru, $request->input('password'));

        return back()->with('sukses', 'Profil berhasil diperbarui.');
    }
}