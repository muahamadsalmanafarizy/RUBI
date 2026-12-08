<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\HasilUjian;
use App\Models\NilaiSiswa;
use App\Models\Siswa;
use App\Models\Ujian;

class UjianService
{
    /**
     * Menghitung nilai ujian otomatis dari jawaban siswa.
     * Skala 0-100: (bobot jawaban benar / total bobot) * 100.
     */
    public function nilai(Siswa $siswa, Ujian $ujian, array $jawaban): HasilUjian
    {
        $soal = $ujian->soal()->get();
        $totalBobot = (float) $soal->sum('bobot');

        $bobotBenar = 0.0;
        $detail = [];

        foreach ($soal as $s) {
            $jawab = $jawaban[$s->id_soal] ?? null;
            $tipe = $s->tipe ?? 'pg';
            $poinSoal = 0.0;
            $isBenar = false;

            // kunci_jawaban dikembalikan oleh accessor Soal::getKunciJawabanAttribute()
            // sebagai string (pg/esai) atau array (menjodohkan/benar_salah).
            $kunciRaw = $s->kunci_jawaban;
            $kunciArray = is_array($kunciRaw) ? $kunciRaw : [];

            if ($tipe === 'pg') {
                $kunciStr = is_array($kunciRaw) ? ($kunciRaw[0] ?? '') : (string) $kunciRaw;
                $isBenar = $jawab !== null && (string) $jawab === $kunciStr;
                if ($isBenar) {
                    $poinSoal = (float) $s->bobot;
                }
            } elseif ($tipe === 'menjodohkan') {
                $kunci = $kunciArray;
                $totalPasangan = count($kunci);
                $benarCount = 0;

                if (is_array($jawab) && $totalPasangan > 0) {
                    foreach ($kunci as $kiri => $kananBenar) {
                        if (isset($jawab[$kiri]) && trim((string)$jawab[$kiri]) === trim((string)$kananBenar)) {
                            $benarCount++;
                        }
                    }
                    $poinSoal = (float) $s->bobot * ($benarCount / $totalPasangan);
                    $isBenar = $benarCount === $totalPasangan;
                }
            } elseif ($tipe === 'benar_salah') {
                $kunci = $kunciArray;
                $totalPernyataans = count($kunci);
                $benarCount = 0;

                if (is_array($jawab) && $totalPernyataans > 0) {
                    foreach ($kunci as $pText => $statusBenar) {
                        if (isset($jawab[$pText]) && trim((string)$jawab[$pText]) === trim((string)$statusBenar)) {
                            $benarCount++;
                        }
                    }
                    $poinSoal = (float) $s->bobot * ($benarCount / $totalPernyataans);
                    $isBenar = $benarCount === $totalPernyataans;
                }
            } elseif ($tipe === 'esai') {
                $kunciTeks = is_string($kunciRaw) ? $kunciRaw : json_encode($kunciRaw);
                if (is_string($jawab) && trim($jawab) !== '') {
                    $jClean = mb_strtolower(trim($jawab));
                    $kClean = mb_strtolower(trim($kunciTeks));

                    if ($jClean === $kClean || str_contains($jClean, $kClean) || str_contains($kClean, $jClean)) {
                        $isBenar = true;
                        $poinSoal = (float) $s->bobot;
                    } else {
                        // Partial credit for non-empty attempt
                        $poinSoal = (float) $s->bobot * 0.5;
                    }
                }
            }

            $bobotBenar += $poinSoal;
            $detail[$s->id_soal] = [
                'jawab' => $jawab,
                'benar' => $isBenar,
                'poin' => round($poinSoal, 2),
                'bobot' => (float) $s->bobot,
            ];
        }

        $nilai = $totalBobot > 0 ? round(($bobotBenar / $totalBobot) * 100, 2) : 0.0;
        $kkm = $this->kkm($ujian);
        $statusKkm = $nilai >= $kkm ? 'tuntas' : 'belum_tuntas';

        $ada = HasilUjian::where('id_siswa', $siswa->id_siswa)
            ->where('id_ujian', $ujian->id_ujian)
            ->exists();

        $hasil = HasilUjian::updateOrCreate(
            ['id_siswa' => $siswa->id_siswa, 'id_ujian' => $ujian->id_ujian],
            [
                'jawaban' => $detail,
                'nilai' => $nilai,
                'status_kkm' => $statusKkm,
                'ragu' => false,
                'mulai' => $ada ? HasilUjian::where('id_siswa', $siswa->id_siswa)->where('id_ujian', $ujian->id_ujian)->value('mulai') : now(),
                'selesai' => now(),
            ]
        );

        return $hasil;
    }

    /** KKM per ujian; default 75 bila belum diatur guru. */
    public function kkm(Ujian $ujian): float
    {
        return $ujian->kkm !== null ? (float) $ujian->kkm : 75.0;
    }

    /**
     * Ranking kelas berdasarkan rata-rata nilai ujian di rombel yang sama.
     * Dense ranking: nilai sama mendapat peringkat sama.
     */
    public function rankingRombel(Siswa $siswa): array
    {
        $rata = [];

        Siswa::where('id_rombel', $siswa->id_rombel)
            ->where('status', 'aktif')
            ->with(['hasilUjian' => fn ($q) => $q->whereNotNull('nilai')])
            ->chunk(50, function ($chunk) use (&$rata) {
                foreach ($chunk as $s) {
                    $rata[$s->id_siswa] = [
                        'nama' => $s->nama_lengkap,
                        'nis' => $s->nis,
                        'rata' => $s->rataRata(),
                        'sudah' => $s->hasilUjian->count(),
                    ];
                }
            });

        // rata-rata semua siswa aktif di rombel (termasuk yang belum ada nilainya)
        $totalSiswa = Siswa::where('id_rombel', $siswa->id_rombel)->where('status', 'aktif')->count();

        // Urut dari nilai tertinggi. Perbandingan harus numeric: pada array asosiatif
        // arsort() bawaan membandingkan nilai sebagai string, sehingga "60.00"
        // ikut terbalik oleh "100.00".
        uasort($rata, fn ($a, $b) => $b['rata'] <=> $a['rata']);

        $rank = 0;
        $peringkat = [];
        $prev = null;
        $i = 0;
        foreach ($rata as $id => $row) {
            $i++;
            if ($prev === null || $row['rata'] != $prev) {
                $rank = $i;
                $prev = $row['rata'];
            }
            $peringkat[] = ['id_siswa' => $id] + $row + ['rank' => $rank];
        }

        $posisi = collect($peringkat)->firstWhere('id_siswa', $siswa->id_siswa);

        return [
            'daftar' => array_slice($peringkat, 0, 10),
            'semua' => $peringkat,
            'posisi' => $posisi['rank'] ?? null,
            'total_siswa' => $totalSiswa,
            'total_terilai' => count($rata),
            'jumlah_rombel' => $totalSiswa,
        ];
    }

    /** Rekap nilai satu rombel (semua jenis nilai & ujian), untuk halaman rekap guru. */
    public function rekap(int $rombelId)
    {
        $rombel = \App\Models\Rombel::find($rombelId);
        $kelasRombel = $rombel?->kelas;

        $siswa = Siswa::where('id_rombel', $rombelId)
            ->where('status', 'aktif')
            ->with(['nilaiSiswa', 'hasilUjian'])
            ->orderBy('nama_lengkap')
            ->get();

        // Tampilkan semua ujian (CBT maupun Google Form) terkait rombel/kelas ini
        $ujianList = Ujian::withTrashed()
            ->where(function ($q) use ($rombelId, $kelasRombel) {
                $q->where('id_rombel', $rombelId);
                if ($kelasRombel) {
                    $q->orWhere('kelas', $kelasRombel);
                }
            })
            ->orderBy('id_ujian')
            ->get();

        $jenisNilaiList = \App\Models\NilaiSiswa::whereIn('id_siswa', $siswa->pluck('id_siswa'))
            ->distinct()
            ->pluck('jenis_nilai');

        $baris = $siswa->map(function ($s) use ($ujianList, $jenisNilaiList) {
            $ujianMap = $s->hasilUjian->keyBy('id_ujian');
            $nilaiMap = $s->nilaiSiswa->keyBy('jenis_nilai');

            $semuaNilai = [];

            foreach ($ujianList as $u) {
                if (isset($ujianMap[$u->id_ujian]) && $ujianMap[$u->id_ujian]->nilai !== null) {
                    $semuaNilai[] = (float) $ujianMap[$u->id_ujian]->nilai;
                }
            }

            foreach ($jenisNilaiList as $j) {
                if (isset($nilaiMap[$j]) && $nilaiMap[$j]->nilai !== null) {
                    $semuaNilai[] = (float) $nilaiMap[$j]->nilai;
                }
            }

            $rata = count($semuaNilai) > 0 ? round(array_sum($semuaNilai) / count($semuaNilai), 2) : null;

            return (object) [
                'id_siswa' => $s->id_siswa,
                'nama_lengkap' => $s->nama_lengkap,
                'nis' => $s->nis,
                'rayon' => $s->rayon,
                'ujian_scores' => $ujianMap,
                'nilai_tambahan' => $nilaiMap,
                'rata_rata' => $rata,
                'hadir' => Absensi::where('id_siswa', $s->id_siswa)->where('status', 'hadir')->count(),
                'izin' => Absensi::where('id_siswa', $s->id_siswa)->where('status', 'izin')->count(),
                'sakit' => Absensi::where('id_siswa', $s->id_siswa)->where('status', 'sakit')->count(),
                'alpa' => Absensi::where('id_siswa', $s->id_siswa)->where('status', 'alpa')->count(),
            ];
        });

        return [
            'baris' => $baris,
            'ujianList' => $ujianList,
            'jenisNilaiList' => $jenisNilaiList,
        ];
    }

    /**
     * Parse berbagai format skor Google Form / Spreadsheet ke skala 0-100.
     * Contoh: "80 / 100" -> 80.0, "16/20" -> 80.0, "85,5" -> 85.5, "120" -> 100.0.
     */
    public function parseScoreValue(mixed $raw): ?float
    {
        if ($raw === null) {
            return null;
        }

        if (is_int($raw) || is_float($raw)) {
            return round(max(0.0, min(100.0, (float) $raw)), 2);
        }

        $str = trim((string) $raw);
        if ($str === '') {
            return null;
        }

        if (preg_match('/^([0-9]+(?:[.,][0-9]+)?)\s*\/\s*([0-9]+(?:[.,][0-9]+)?)$/', $str, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            $den = (float) str_replace(',', '.', $m[2]);
            if ($den <= 0) {
                return null;
            }

            return round(max(0.0, min(100.0, ($num / $den) * 100.0)), 2);
        }

        $normalized = str_replace(',', '.', $str);
        if (! is_numeric($normalized)) {
            return null;
        }

        return round(max(0.0, min(100.0, (float) $normalized)), 2);
    }

    /** Catat / perbarui nilai hasil ujian Google Form untuk satu siswa. */
    public function recordGformScore(Ujian $ujian, Siswa $siswa, float $nilai, ?string $rawScore = null): HasilUjian
    {
        $kkm = $this->kkm($ujian);
        $statusKkm = $nilai >= $kkm ? 'tuntas' : 'belum_tuntas';

        $existing = HasilUjian::withTrashed()
            ->where('id_siswa', $siswa->id_siswa)
            ->where('id_ujian', $ujian->id_ujian)
            ->first();

        if ($existing && $existing->trashed()) {
            $existing->restore();
        }

        return HasilUjian::updateOrCreate(
            ['id_siswa' => $siswa->id_siswa, 'id_ujian' => $ujian->id_ujian],
            [
                'jawaban' => [
                    'source' => 'gform',
                    'raw_score' => $rawScore ?? (string) $nilai,
                ],
                'nilai' => $nilai,
                'status_kkm' => $statusKkm,
                'ragu' => false,
                'mulai' => $existing?->mulai ?? now(),
                'selesai' => now(),
            ]
        );
    }

    /** Konversi URL Google Spreadsheet menjadi URL ekspor CSV utama. */
    public function convertGoogleSheetToCsvUrl(string $url): string
    {
        $candidates = $this->getGoogleSheetCandidateUrls($url);

        return $candidates[0] ?? trim($url);
    }

    /** Daftar kandidat URL CSV/XLSX untuk berbagai format link Google Sheets & Google Drive. */
    public function getGoogleSheetCandidateUrls(string $url): array
    {
        $url = trim($url);
        if ($url === '') {
            return [];
        }

        $gid = null;
        if (preg_match('/[?&#]gid=([0-9]+)/', $url, $gidMatch)) {
            $gid = $gidMatch[1];
        }

        // 1. Link Publish to Web: /spreadsheets/d/e/{pubId}/pubhtml atau /pub
        if (preg_match('#https?://docs\.google\.com/spreadsheets/(?:u/\d+/)?d/e/([a-zA-Z0-9_-]+)#', $url, $m)) {
            $pubId = $m[1];
            if (str_contains($url, 'output=csv')) {
                return [$url];
            }

            $base = "https://docs.google.com/spreadsheets/d/e/{$pubId}/pub?output=csv";
            $urls = [$gid !== null ? "{$base}&gid={$gid}&single=true" : $base];
            if ($gid !== null) {
                $urls[] = "{$base}&gid={$gid}";
            }
            $urls[] = $base;

            return array_values(array_unique($urls));
        }

        // 2. Link Google Spreadsheet standar (termasuk /u/0/d/{id} atau /a/domain/d/{id})
        if (preg_match('#https?://docs\.google\.com/spreadsheets/(?:u/\d+/|a/[^/]+/)?d/([a-zA-Z0-9_-]+)#', $url, $m)) {
            $sheetId = $m[1];
            $gidQuery = $gid !== null ? "&gid={$gid}" : '';

            $urls = [];
            if (str_contains($url, 'output=csv') || str_contains($url, 'format=csv') || str_contains($url, 'tqx=out:csv')) {
                $urls[] = $url;
            }

            $urls[] = "https://docs.google.com/spreadsheets/d/{$sheetId}/export?format=csv{$gidQuery}";
            $urls[] = "https://docs.google.com/spreadsheets/d/{$sheetId}/gviz/tq?tqx=out:csv{$gidQuery}";
            $urls[] = "https://docs.google.com/spreadsheets/d/{$sheetId}/export?format=xlsx{$gidQuery}";
            $urls[] = "https://drive.google.com/uc?export=download&id={$sheetId}";

            return array_values(array_unique($urls));
        }

        // 3. Link Google Drive file (/file/d/{id} atau /open?id={id})
        if (preg_match('#https?://drive\.google\.com/(?:file/d/|open\?id=)([a-zA-Z0-9_-]+)#', $url, $m)) {
            $fileId = $m[1];

            return [
                "https://docs.google.com/spreadsheets/d/{$fileId}/export?format=csv",
                "https://docs.google.com/spreadsheets/d/{$fileId}/gviz/tq?tqx=out:csv",
                "https://docs.google.com/spreadsheets/d/{$fileId}/export?format=xlsx",
                "https://drive.google.com/uc?export=download&id={$fileId}",
            ];
        }

        return [$url];
    }

    /** Temukan siswa berdasarkan NIS, email (@siswa.rubi.id), atau nama lengkap. */
    public function findSiswaFromIdentity(?string $nis = null, ?string $email = null, ?string $nama = null): ?Siswa
    {
        $nisClean = trim((string) $nis);
        if ($nisClean !== '') {
            $siswa = Siswa::where('nis', $nisClean)->first();
            if ($siswa) {
                return $siswa;
            }
        }

        $emailClean = trim((string) $email);
        if ($emailClean !== '' && str_contains($emailClean, '@')) {
            $localPart = trim(explode('@', $emailClean)[0]);
            if ($localPart !== '') {
                $siswa = Siswa::where('nis', $localPart)->first();
                if ($siswa) {
                    return $siswa;
                }
            }
        }

        $namaClean = preg_replace('/\s+/', ' ', trim((string) $nama));
        if ($namaClean !== '') {
            $siswa = Siswa::whereRaw('LOWER(nama_lengkap) = ?', [mb_strtolower($namaClean)])->first();
            if ($siswa) {
                return $siswa;
            }
        }

        return null;
    }

    /**
     * Impor nilai dari array baris Spreadsheet/CSV (hasil export Google Form atau sheet nilai)
     * ke dalam HasilUjian (jika $ujian diisi) atau NilaiSiswa (jika $jenisNilai diisi).
     */
    public function importScoresFromRows(array $rows, ?Ujian $ujian = null, ?string $jenisNilai = null, ?string $customScoreColumn = null): array
    {
        $cleanRows = array_values(array_filter($rows, function ($row) {
            if (! is_array($row)) {
                return false;
            }
            foreach ($row as $cell) {
                if ($cell !== null && trim((string) $cell) !== '') {
                    return true;
                }
            }

            return false;
        }));

        if (empty($cleanRows)) {
            return ['imported' => 0, 'skipped' => 0, 'not_found' => [], 'headers' => []];
        }

        $rawHeaders = array_values(array_filter(array_map(
            fn ($v) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $v)),
            $cleanRows[0]
        ), fn ($v) => $v !== ''));

        $firstRow = array_map(
            fn ($v) => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $v))),
            $cleanRows[0]
        );
        $colMap = [
            'nis' => null,
            'email' => null,
            'nama' => null,
            'score' => null,
        ];
        $hasHeader = false;

        $customScoreNormalized = $customScoreColumn !== null
            ? preg_replace('/[^a-z0-9]/', '', strtolower(trim($customScoreColumn)))
            : '';

        if ($customScoreNormalized !== '') {
            foreach ($firstRow as $idx => $headerText) {
                $h = preg_replace('/[^a-z0-9]/', '', $headerText);
                if ($h === $customScoreNormalized || str_contains($h, $customScoreNormalized)) {
                    $colMap['score'] = $idx;
                    $hasHeader = true;
                    break;
                }
            }
        }

        foreach ($firstRow as $idx => $headerText) {
            $h = preg_replace('/[^a-z0-9]/', '', $headerText);
            if ($colMap['nis'] === null && in_array($h, ['nis', 'nisn', 'nomorinduk', 'noinduk', 'idsiswa', 'id'])) {
                $colMap['nis'] = $idx;
                $hasHeader = true;
            } elseif ($colMap['email'] === null && in_array($h, ['email', 'emailaddress', 'alamatemail'])) {
                $colMap['email'] = $idx;
                $hasHeader = true;
            } elseif ($colMap['nama'] === null && in_array($h, ['nama', 'namalengkap', 'namasiswa', 'fullname', 'name', 'student'])) {
                $colMap['nama'] = $idx;
                $hasHeader = true;
            } elseif ($colMap['score'] === null && in_array($h, ['score', 'skor', 'nilai', 'totalscore', 'points', 'poin', 'hasil'])) {
                $colMap['score'] = $idx;
                $hasHeader = true;
            }
        }

        // Jika tidak ada kecocokan tepat, coba pencocokan parsial (mis. "Score (100)", "NIS Siswa")
        if (! $hasHeader || $colMap['score'] === null) {
            foreach ($firstRow as $idx => $headerText) {
                $h = preg_replace('/[^a-z0-9]/', '', $headerText);
                if ($colMap['nis'] === null && str_contains($h, 'nis')) {
                    $colMap['nis'] = $idx;
                    $hasHeader = true;
                } elseif ($colMap['email'] === null && str_contains($h, 'email')) {
                    $colMap['email'] = $idx;
                    $hasHeader = true;
                } elseif ($colMap['nama'] === null && (str_contains($h, 'nama') || str_contains($h, 'name'))) {
                    $colMap['nama'] = $idx;
                    $hasHeader = true;
                } elseif ($colMap['score'] === null && (str_contains($h, 'score') || str_contains($h, 'skor') || str_contains($h, 'nilai'))) {
                    $colMap['score'] = $idx;
                    $hasHeader = true;
                }
            }
        }

        $dataRows = $hasHeader ? array_slice($cleanRows, 1) : $cleanRows;
        $imported = 0;
        $skipped = 0;
        $notFound = [];

        foreach ($dataRows as $r) {
            $r = array_values($r);

            if ($hasHeader && $colMap['score'] !== null) {
                $nis = $colMap['nis'] !== null ? trim((string) ($r[$colMap['nis']] ?? '')) : '';
                $email = $colMap['email'] !== null ? trim((string) ($r[$colMap['email']] ?? '')) : '';
                $nama = $colMap['nama'] !== null ? trim((string) ($r[$colMap['nama']] ?? '')) : '';
                $rawScore = $r[$colMap['score']] ?? null;
            } else {
                // Fallback posisional: NIS | Nama | Nilai  atau  Timestamp | NIS | Nama | Score
                $nis = trim((string) ($r[0] ?? ''));
                $email = '';
                $nama = trim((string) ($r[1] ?? ''));
                $rawScore = $r[2] ?? ($r[3] ?? null);
                if (count($r) >= 4 && ($this->parseScoreValue($r[2] ?? null) === null) && ($this->parseScoreValue($r[3] ?? null) !== null)) {
                    $nis = trim((string) ($r[1] ?? ''));
                    $nama = trim((string) ($r[2] ?? ''));
                    $rawScore = $r[3];
                }
            }

            $nilai = $this->parseScoreValue($rawScore);
            if ($nilai === null) {
                $skipped++;
                continue;
            }

            $siswa = $this->findSiswaFromIdentity($nis, $email, $nama);
            if (! $siswa) {
                $skipped++;
                $notFound[] = $nis ?: ($nama ?: $email ?: 'Tanpa Identitas');
                continue;
            }

            if ($ujian) {
                $this->recordGformScore($ujian, $siswa, $nilai, is_scalar($rawScore) ? (string) $rawScore : null);
                $imported++;
            } elseif ($jenisNilai) {
                NilaiSiswa::updateOrCreate(
                    ['id_siswa' => $siswa->id_siswa, 'jenis_nilai' => $jenisNilai],
                    ['nilai' => $nilai]
                );
                $imported++;
            }
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'not_found' => array_slice(array_unique($notFound), 0, 10),
            'headers' => $rawHeaders,
        ];
    }
}