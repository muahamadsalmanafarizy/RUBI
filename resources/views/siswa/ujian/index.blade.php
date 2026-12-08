@extends('layouts.app')

@section('judul', 'Ujian Harian')
@section('halaman', 'Ujian Harian')
@section('subjudul', 'Kelas ' . (auth('siswa')->user()->rombel->kelas ?? '10') . ' · ' . auth('siswa')->user()->rombel->nama)

@section('konten')
    <x-card judul="Daftar Ujian" keterangan="Ujian yang tersedia untuk kelas Anda">
        @if ($ujian->isEmpty())
            <p class="py-10 text-center text-sm text-ink-500">Belum ada ujian untuk kelas Anda.</p>
        @else
            <div class="space-y-3">
                @foreach ($ujian as $u)
                    @php
                        $done = $sudahDikerjakan->has($u->id_ujian);
                        $mulai = $u->sudahDimulai();
                        $selesai = $u->sudahSelesai();
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-krem-200 p-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-rubi-50 px-2 py-0.5 text-xs font-bold text-rubi-700 border border-rubi-200">
                                    Kelas {{ $u->kelas ?? $u->rombel?->kelas }}
                                </span>
                                @if ($u->isGform())
                                    <span class="rounded bg-emerald-50 px-2 py-0.5 text-xs font-bold text-emerald-700 border border-emerald-200">
                                        Google Form
                                    </span>
                                @endif
                                <p class="text-sm font-semibold text-ink-900">{{ $u->nama }}</p>
                                @if (! $u->aktif)
                                    <span class="badge-grey">Nonaktif</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-ink-600">
                                {{ $u->mapel }} · Durasi {{ $u->durasi_menit }} menit · {{ $u->isGform() ? 'Google Form' : $u->soal_count . ' soal' }} · KKM {{ (float) $u->kkm }} · 1x Percobaan
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            @if ($done)
                                <span class="badge-green">Sudah dinilai (1x)</span>
                                <a href="{{ route('siswa.hasil', $u) }}" class="btn btn-secondary btn-sm">Lihat Hasil</a>
                            @elseif (! $u->aktif)
                                <span class="badge-grey">Tidak Aktif</span>
                            @elseif ($u->isGform())
                                <a href="{{ route('siswa.ujian.gform', $u) }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Kerjakan via Google Form</a>
                            @else
                                <a href="{{ route('siswa.ujian.kerjakan', $u) }}" class="btn btn-primary btn-sm">Kerjakan Ujian</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>
@endsection