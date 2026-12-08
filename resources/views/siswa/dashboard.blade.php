@extends('layouts.app')

@section('judul', 'Dashboard')
@section('halaman', 'Halo, ' . str(auth('siswa')->user()->nama_lengkap))
@section('subjudul', auth('siswa')->user()->rombel->nama . ' · Kelas ' . auth('siswa')->user()->rombel->kelas)
@section('aksi-halaman')
    <a href="{{ route('siswa.ujian') }}" class="btn btn-primary btn-sm">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
        </svg>
        Kerjakan Ujian
    </a>
@endsection

@section('konten')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Rata-rata Nilai" :value="$rataRata"
                :hint="$riwayat->count().' ujian dikerjakan'"
                icon='<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.6a1 1 0 01.7.3l5.4 5.4a1 1 0 01.3.7V19a2 2 0 01-2 2z"/></svg>' />

        <x-stat label="Peringkat Kelas" :value="$ranking['posisi'] ? '#'.$ranking['posisi'] : '—'"
                :hint="'dari '.$ranking['total_siswa'].' siswa'"
                icon='<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16v2m-1-1h2m-7 18h7M8 7h8a2 2 0 012 2v10a2 2 0 01-2 2H8a2 2 0 01-2-2V9a2 2 0 012-2z"/></svg>' />

        <x-stat label="Ujian Mendatang" :value="$ujianMendatang->count()"
                hint="{{ $ujianMendatang->first()?->jadwal?->translatedFormat('d M, H:i') ?? 'Belum ada jadwal' }}"
                icon='<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>' />

        <x-stat label="Kehadiran" :value="$absensiTerbaru->where('status','hadir')->count() . ' / ' . $absensiTerbaru->count()"
                hint="7 hari terakhir"
                icon='<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>' />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-card judul="Ujian Tersedia" keterangan="Ujian untuk rombel {{ $siswa->rombel->nama }}">
                @if ($ujianMendatang->isEmpty())
                    <p class="py-6 text-center text-sm text-ink-500">Belum ada ujian terjadwal.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($ujianMendatang as $u)
                            @php
                                $sudah = auth('siswa')->user()->hasilUjian()
                                    ->where('id_ujian', $u->id_ujian)
                                    ->whereNotNull('nilai')
                                    ->exists();
                            @endphp
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-krem-200 p-4">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 truncate">
                                        <span class="rounded bg-rubi-50 px-1.5 py-0.5 text-[11px] font-bold text-rubi-700 border border-rubi-200">
                                            Kelas {{ $u->kelas ?? $u->rombel?->kelas }}
                                        </span>
                                        @if ($u->isGform())
                                            <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700 border border-emerald-200">
                                                GForm
                                            </span>
                                        @endif
                                        <p class="truncate text-sm font-semibold text-ink-900">{{ $u->nama }}</p>
                                    </div>
                                    <p class="mt-0.5 text-xs text-ink-600">
                                        {{ $u->mapel ?: 'Umum' }} · {{ $u->durasi_menit }} menit
                                        · {{ $u->isGform() ? 'Google Form' : $u->soal()->count() . ' soal' }} · KKM {{ (float) $u->kkm }} · 1x Percobaan
                                    </p>
                                </div>
                                @if ($sudah)
                                    <a href="{{ route('siswa.hasil', $u) }}" class="btn btn-secondary btn-sm">Lihat Hasil</a>
                                @elseif ($u->isGform())
                                    <a href="{{ route('siswa.ujian.gform', $u) }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Kerjakan via GForm</a>
                                @else
                                    <a href="{{ route('siswa.ujian.kerjakan', $u) }}" class="btn btn-primary btn-sm">Mulai Ujian</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                <a href="{{ route('siswa.ujian') }}" class="mt-4 inline-block text-sm font-semibold text-rubi-600 hover:text-rubi-700">
                    Lihat semua ujian →
                </a>
            </x-card>

            <x-card judul="Riwayat Nilai" keterangan="Nilai & status kelulusan KKM">
                @if ($riwayat->isEmpty())
                    <p class="py-6 text-center text-sm text-ink-500">Belum ada nilai.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="table">
                            <thead>
                            <tr>
                                <th>Ujian</th>
                                <th>Tanggal</th>
                                <th class="text-right">Nilai</th>
                                <th class="text-center">Status KKM</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($riwayat as $h)
                                <tr>
                                    <td class="font-medium">
                                        {{ $h->ujian?->nama ?? 'Ujian' }}
                                        @if ($h->ujian?->isGform())
                                            <span class="ml-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 border border-emerald-200">GForm</span>
                                        @endif
                                    </td>
                                    <td class="text-ink-600">{{ $h->ujian?->jadwal?->translatedFormat('d M Y') ?? $h->selesai?->translatedFormat('d M Y') ?? '—' }}</td>
                                    <td class="text-right font-bold">{{ number_format($h->nilai, 2) }}</td>
                                    <td class="text-center">
                                        <span class="{{ $h->status_kkm === 'tuntas' ? 'badge-green' : 'badge-red' }}">
                                            {{ $h->status_kkm === 'tuntas' ? 'Tuntas' : 'Belum Tuntas' }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        @if ($h->ujian)
                                            <a href="{{ route('siswa.hasil', $h->ujian) }}" class="text-xs font-semibold text-rubi-600 hover:text-rubi-700">Detail</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>

            <x-card judul="Absensi Terakhir" keterangan="Riwayat kehadiran terbaru (maks 5 per halaman)">
                @if ($absensiPaginated->isEmpty())
                    <p class="py-4 text-center text-sm text-ink-500">Belum ada data absensi.</p>
                @else
                    <ul class="space-y-2">
                        @foreach ($absensiPaginated as $a)
                            @php
                                $badgeAbsensi = match ($a->status) {
                                    'hadir' => 'badge-green',
                                    'izin', 'sakit' => 'badge-yellow',
                                    default => 'badge-red',
                                };
                            @endphp
                            <li class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 border border-krem-100">
                                <span class="text-sm text-ink-800">{{ $a->tanggal->translatedFormat('D, d M Y') }}</span>
                                <div class="flex items-center gap-2">
                                    @if ($a->keterangan)
                                        <span class="text-xs text-ink-500">{{ $a->keterangan }}</span>
                                    @endif
                                    <span class="{{ $badgeAbsensi }}">{{ ucfirst($a->status) }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    @if ($absensiPaginated->hasPages())
                        <div class="mt-3">
                            {{ $absensiPaginated->links() }}
                        </div>
                    @endif
                @endif
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card judul="Klasemen" keterangan="Top 10 rombel {{ $siswa->rombel->kelas }}">
                @if ($rankingPaginated->isEmpty())
                    <p class="py-4 text-center text-sm text-ink-500">Belum ada data ranking.</p>
                @else
                    <ol class="space-y-1.5">
                        @foreach ($rankingPaginated as $r)
                            @php $saya = $r['id_siswa'] === $siswa->id_siswa; @endphp
                            <li class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 {{ $saya ? 'bg-rubi-50 ring-1 ring-rubi-100' : '' }}">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold
                                        {{ $r['rank'] <= 3 ? 'bg-kunyit-400 text-white' : 'bg-krem-200 text-ink-700' }}">
                                        {{ $r['rank'] }}
                                    </span>
                                    <span class="truncate text-sm {{ $saya ? 'font-bold text-rubi-700' : 'text-ink-800' }}">
                                        {{ $r['nama'] }}
                                    </span>
                                </div>
                                <span class="shrink-0 text-sm font-semibold text-ink-900">{{ number_format($r['rata'], 2) }}</span>
                            </li>
                        @endforeach
                    </ol>

                    @if ($rankingPaginated->hasPages())
                        <div class="mt-3">
                            {{ $rankingPaginated->links() }}
                        </div>
                    @endif
                @endif
            </x-card>
        </div>
    </div>
@endsection