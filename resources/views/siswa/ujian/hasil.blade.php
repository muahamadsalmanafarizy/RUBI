@extends('layouts.app')

@section('judul', 'Hasil Ujian')
@section('halaman', 'Hasil Ujian')
@section('subjudul', $ujian->nama)
@section('aksi-halaman')
    <a href="{{ route('siswa.dashboard') }}" class="btn btn-secondary btn-sm">Kembali</a>
@endsection

@section('konten')
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card-pad text-center">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-600">Nilai</p>
            <p class="mt-2 text-5xl font-bold text-rubi-600">{{ number_format($hasil->nilai, 2) }}</p>
        </div>
        <div class="card-pad text-center">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-600">Status KKM</p>
            <p class="mt-3">
                <span class="text-lg font-bold {{ $hasil->status_kkm === 'tuntas' ? 'text-emerald-600' : 'text-rubi-600' }}">
                    {{ $hasil->status_kkm === 'tuntas' ? 'TUNTAS' : 'BELUM TUNTAS' }}
                </span>
            </p>
            <p class="mt-1 text-xs text-ink-600">KKM {{ number_format($kkm, 0) }}</p>
        </div>
        <div class="card-pad text-center">
            <p class="text-xs font-medium uppercase tracking-wide text-ink-600">Waktu Pengerjaan</p>
            <p class="mt-3 text-lg font-bold text-ink-900">
                {{ $hasil->mulai?->diffForHumans(null, true) ?? '—' }}
            </p>
            <p class="mt-1 text-xs text-ink-600">dari {{ $ujian->durasi_menit }} menit</p>
        </div>
    </div>

    @if ($ujian->isGform() || $soal->isEmpty())
        <x-card class="mt-6" judul="Informasi Penilaian" keterangan="Hasil ujian disinkronkan dari Google Form">
            <p class="text-sm text-ink-700">
                Ujian ini dikerjakan melalui <strong>Google Form</strong> dan nilai Anda telah dicatat ke Rekap Nilai.
            </p>
            @if (! empty($hasil->jawaban['raw_score']))
                <p class="mt-2 text-xs text-ink-600">
                    Skor asli tercatat: <span class="font-mono font-semibold">{{ $hasil->jawaban['raw_score'] }}</span>
                </p>
            @endif
        </x-card>
    @else
        <x-card class="mt-6" judul="Pembahasan" keterangan="Jawaban benar otomatis dicocokkan dengan kunci">
            <div class="space-y-4">
                @foreach ($soal as $s)
                    @php
                        $data = $hasil->jawaban[$s->id_soal] ?? null;
                        $jawab = is_array($data) ? ($data['jawab'] ?? null) : $data;
                        $benar = is_array($data) ? ($data['benar'] ?? null) : null;
                        $kunci = $s->kunci_jawaban;
                        $formatVal = function ($val, $opsi) {
                            if ($val === null || $val === '' || $val === []) {
                                return '— tidak dijawab —';
                            }
                            if (is_array($val)) {
                                return collect($val)
                                    ->map(fn ($v, $k) => is_string($k) ? "{$k}: {$v}" : (string) $v)
                                    ->implode('; ');
                            }
                            $text = (string) $val;
                            if (is_array($opsi) && isset($opsi[$text]) && ! is_array($opsi[$text])) {
                                $text .= ' (' . $opsi[$text] . ')';
                            }
                            return $text;
                        };
                    @endphp
                    <div class="rounded-xl border p-4 {{ $benar === true ? 'border-emerald-200 bg-emerald-50/40' : ($benar === false ? 'border-rubi-200 bg-rubi-50/40' : 'border-krem-200') }}">
                        <div class="flex items-start gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold
                                {{ $benar === true ? 'bg-emerald-600 text-white' : ($benar === false ? 'bg-rubi-600 text-white' : 'bg-krem-200 text-ink-700') }}">
                                {{ $loop->iteration }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-ink-900">{{ $s->pertanyaan }}</p>
                                <div class="mt-2 space-y-1 text-xs">
                                    <p class="text-ink-700">
                                        Jawaban Anda: <span class="font-semibold">{{ $formatVal($jawab, $s->opsi) }}</span>
                                    </p>
                                    <p class="text-emerald-700">
                                        Kunci: <span class="font-semibold">{{ $formatVal($kunci, $s->opsi) }}</span>
                                    </p>
                                </div>
                            </div>
                            <span class="{{ $benar === true ? 'badge-green' : ($benar === false ? 'badge-red' : 'badge-grey') }} shrink-0">
                                {{ $benar === true ? 'Benar' : ($benar === false ? 'Salah' : 'Kosong') }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif
@endsection