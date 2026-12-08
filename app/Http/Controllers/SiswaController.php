<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Materi;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Services\UjianService;
use App\Services\UserSyncService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class SiswaController extends Controller
{
    public function __construct(protected UjianService $service) {}

    /** Story #2: Dashboard siswa. */
    public function dashboard(Request $request)
    {
        $siswa = $request->user();

        $riwayat = $siswa->hasilUjian()
            ->with('ujian')
            ->whereNotNull('nilai')
            ->orderByDesc('selesai')
            ->get();

        $ranking = $this->service->rankingRombel($siswa);

        $semuaRanking = collect($ranking['semua'] ?? $ranking['daftar'] ?? []);
        $rankPage = LengthAwarePaginator::resolveCurrentPage('klasemen_page');
        $rankPerPage = 10;
        $rankingPaginated = new LengthAwarePaginator(
            $semuaRanking->forPage($rankPage, $rankPerPage)->values(),
            $semuaRanking->count(),
            $rankPerPage,
            $rankPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'klasemen_page',
            ]
        );

        $siswaKelas = $siswa->rombel?->kelas;
        $ujianMendatang = Ujian::where('aktif', true)
            ->where(function ($q) use ($siswa, $siswaKelas) {
                if ($siswaKelas) {
                    $q->where('kelas', $siswaKelas)
                      ->orWhere('id_rombel', $siswa->id_rombel);
                } else {
                    $q->where('id_rombel', $siswa->id_rombel);
                }
            })
            ->latest('id_ujian')
            ->limit(5)
            ->get();

        $absensiTerbaru = Absensi::where('id_siswa', $siswa->id_siswa)
            ->orderByDesc('tanggal')
            ->limit(7)
            ->get();

        $absensiPaginated = Absensi::where('id_siswa', $siswa->id_siswa)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_absensi')
            ->paginate(5, ['*'], 'absensi_page')
            ->withQueryString();

        return view('siswa.dashboard', [
            'siswa' => $siswa,
            'rataRata' => $siswa->rataRata(),
            'riwayat' => $riwayat,
            'ranking' => $ranking,
            'rankingPaginated' => $rankingPaginated,
            'ujianMendatang' => $ujianMendatang,
            'absensiTerbaru' => $absensiTerbaru,
            'absensiPaginated' => $absensiPaginated,
        ]);
    }

    public function daftarUjian(Request $request)
    {
        $siswa = $request->user();
        $siswaKelas = $siswa->rombel?->kelas;

        $ujian = Ujian::where('aktif', true)
            ->where(function ($q) use ($siswa, $siswaKelas) {
                if ($siswaKelas) {
                    $q->where('kelas', $siswaKelas)
                      ->orWhere('id_rombel', $siswa->id_rombel);
                } else {
                    $q->where('id_rombel', $siswa->id_rombel);
                }
            })
            ->withCount('soal')
            ->latest('id_ujian')
            ->get();

        $sudahDikerjakan = $siswa->hasilUjian()->whereNotNull('nilai')->pluck('id_ujian')->flip();

        return view('siswa.ujian.index', compact('ujian', 'sudahDikerjakan', 'siswa'));
    }

    /** Story #3: Kerjakan ujian (hanya 1 kali percobaan). */
    public function kerjakan(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($request, $ujian);

        $siswa = $request->user();
        $hasil = $siswa->hasilUjian()->where('id_ujian', $ujian->id_ujian)->first();

        // 1 kali percobaan: jika sudah memiliki nilai, arahkan langsung ke hasil
        if ($hasil && $hasil->nilai !== null) {
            return redirect()->route('siswa.hasil', $ujian)->with('sukses', 'Anda sudah menyelesaikan ujian ini (1 kali percobaan).');
        }

        if ($ujian->isGform()) {
            return redirect()->route('siswa.ujian.gform', $ujian);
        }

        // Catat waktu mulai pengerjaan siswa
        if (! $hasil) {
            $hasil = $siswa->hasilUjian()->create([
                'id_ujian' => $ujian->id_ujian,
                'mulai' => now(),
                'jawaban' => [],
            ]);
        } elseif (! $hasil->mulai) {
            $hasil->update(['mulai' => now()]);
        }

        $waktuMulai = $hasil->mulai ?? now();
        $deadline = $waktuMulai->copy()->addMinutes($ujian->durasi_menit);
        $sisaDetik = max(0, now()->diffInSeconds($deadline, false));

        return view('siswa.ujian.kerjakan', [
            'ujian' => $ujian,
            'soal' => $ujian->soal()->orderBy('id_soal')->get(),
            'sisaDetik' => $sisaDetik,
            'hasil' => $hasil,
        ]);
    }

    /** Arahkan siswa ke link Google Form ujian. */
    public function bukaGform(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($request, $ujian);

        if (! $ujian->isGform()) {
            return redirect()->route('siswa.ujian.kerjakan', $ujian);
        }

        $siswa = $request->user();
        $hasil = $siswa->hasilUjian()->where('id_ujian', $ujian->id_ujian)->first();

        if ($hasil && $hasil->nilai !== null) {
            return redirect()->route('siswa.hasil', $ujian)->with('sukses', 'Anda sudah menyelesaikan ujian ini (1 kali percobaan).');
        }

        if (! $hasil) {
            $siswa->hasilUjian()->create([
                'id_ujian' => $ujian->id_ujian,
                'mulai' => now(),
                'jawaban' => ['source' => 'gform'],
            ]);
        } elseif (! $hasil->mulai) {
            $hasil->update(['mulai' => now()]);
        }

        return redirect()->away($ujian->link_gform);
    }

    /** Simpan jawaban sementara (auto-save saat pindah soal). */
    public function simpanDraft(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($request, $ujian);

        $data = $request->validate([
            'jawaban' => ['nullable', 'array'],
            'ragu' => ['nullable', 'array'],
        ]);

        $request->user()->hasilUjian()->updateOrCreate(
            ['id_ujian' => $ujian->id_ujian],
            [
                'jawaban' => collect($data['jawaban'] ?? [])->map(fn ($v) => ['jawab' => $v, 'benar' => null, 'bobot' => null])->all(),
                'ragu' => ! empty($data['ragu']),
                'mulai' => $request->user()->hasilUjian()->where('id_ujian', $ujian->id_ujian)->value('mulai') ?? now(),
            ]
        );

        return response()->json(['ok' => true, 'waktu' => now()->toIso8601String()]);
    }

    /** Kumpulkan jawaban -> penilaian otomatis. */
    public function kumpulkan(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($request, $ujian);

        $jawaban = $request->input('jawaban', []);

        if ($request->boolean('auto_submit')) {
            $tersimpan = $request->user()->hasilUjian()->where('id_ujian', $ujian->id_ujian)->value('jawaban');
            $jawaban = collect($tersimpan ?? [])->map(fn ($v) => is_array($v) ? ($v['jawab'] ?? null) : $v)->all();
        }

        $hasil = $this->service->nilai($request->user(), $ujian, $jawaban);

        return redirect()->route('siswa.hasil', $ujian)->with('sukses', 'Ujian telah dikumpulkan dan dinilai otomatis.');
    }

    public function hasil(Request $request, Ujian $ujian)
    {
        $this->authorizeUjian($request, $ujian);

        $hasil = $request->user()->hasilUjian()->where('id_ujian', $ujian->id_ujian)->firstOrFail();

        return view('siswa.ujian.hasil', [
            'ujian' => $ujian,
            'hasil' => $hasil,
            'soal' => $ujian->soal()->orderBy('id_soal')->get(),
            'kkm' => $this->service->kkm($ujian),
        ]);
    }

    /** Story #4: Materi. */
    public function materi(Request $request)
    {
        $selectedKelas = $request->input('kelas');

        $materi = collect();
        if ($selectedKelas) {
            $materi = Materi::where('kelas', $selectedKelas)
                ->with('guru')
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                    ->where('judul', 'like', '%'.$request->q.'%')
                    ->orWhere('mapel', 'like', '%'.$request->q.'%')))
                ->when($request->filled('jenis'), fn ($q) => $q->where('jenis', $request->jenis))
                ->latest()
                ->get();
        }

        return view('siswa.materi', [
            'materi' => $materi,
            'q' => $request->q,
            'jenis' => $request->jenis,
            'selectedKelas' => $selectedKelas,
        ]);
    }

    private function authorizeUjian(Request $request, Ujian $ujian): void
    {
        $siswa = $request->user();
        $siswaKelas = $siswa->rombel?->kelas;

        $kelasCocok = ($ujian->kelas && $siswaKelas && $ujian->kelas == $siswaKelas)
            || ($ujian->id_rombel && $ujian->id_rombel === $siswa->id_rombel);

        abort_unless($kelasCocok, 403, 'Ujian ini bukan untuk kelas Anda.');
        if (! $request->routeIs('siswa.hasil')) {
            abort_unless($ujian->aktif, 403, 'Ujian tidak aktif.');
        }

        // Hanya 1 kali percobaan: jika siswa sudah mengumpulkan dan mendapatkan nilai
        if ($request->routeIs('siswa.ujian.kerjakan') || $request->routeIs('siswa.ujian.draft') || $request->routeIs('siswa.ujian.kumpulkan')) {
            $hasil = $siswa->hasilUjian()->where('id_ujian', $ujian->id_ujian)->first();
            if ($hasil && $hasil->nilai !== null) {
                abort(403, 'Anda sudah menyelesaikan ujian ini. Ujian hanya dapat diikuti 1 kali percobaan.');
            }
        }
    }

    public function profilForm(Request $request)
    {
        $siswa = $request->user();
        $siswa->load('rombel.tahunAjaran');

        $rataRata = $siswa->rataRata();
        $absensi = [
            'hadir' => $siswa->absensi()->where('status', 'hadir')->count(),
            'izin' => $siswa->absensi()->where('status', 'izin')->count(),
            'sakit' => $siswa->absensi()->where('status', 'sakit')->count(),
            'alpa' => $siswa->absensi()->where('status', 'alpa')->count(),
        ];

        return view('siswa.profil', [
            'user' => $siswa,
            'siswa' => $siswa,
            'role' => 'siswa',
            'rataRata' => $rataRata,
            'absensi' => $absensi,
        ]);
    }

    public function profilUpdate(Request $request)
    {
        $siswa = $request->user();

        $data = $request->validate([
            'foto_profile' => ['nullable', 'image', 'max:2048'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if ($request->hasFile('foto_profile')) {
            $path = $request->file('foto_profile')->store('profil', 'public');
            $data['foto_profile'] = $path;
        }

        if (! empty($data['password'])) {
            $data['password_hash'] = $data['password'];
        }
        unset($data['password']);

        $updateData = array_filter($data, fn ($val) => $val !== null);
        if (! empty($updateData)) {
            $siswa->update($updateData);
        }
        UserSyncService::syncSiswa($siswa, $request->input('password'));

        return back()->with('sukses', 'Profil berhasil diperbarui.');
    }
}