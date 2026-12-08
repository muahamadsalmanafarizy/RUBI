@extends('layouts.app')

@section('judul', 'Dashboard Guru')
@section('halaman', 'Panel Guru')
@section('subjudul', $guru->nama)
@section('aksi-halaman')
    <a href="{{ route('guru.ujian.tambah') }}" class="btn btn-primary btn-sm">+ Buat Ujian</a>
@endsection

@section('konten')
    <div class="grid gap-4 sm:grid-cols-2">
        <x-stat label="Menunggu Persetujuan" :value="$ringkasan['siswa_menunggu']"
                :hint="$ringkasan['siswa_menunggu'] > 0 ? 'Perlu ditinjau' : 'Semua tersetujui'"
                icon='<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>' />

        <x-stat label="Ujian Aktif" :value="$ringkasan['ujian_aktif']"
                hint="{{ $ringkasan['ujian_hari_ini'] }} hari ini"
                icon='<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>' />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-card judul="Verifikasi Akun Siswa" :jumlah="$menunggu->count()"
                    keterangan="Data NIS yang tidak terdaftar di rombel menunggu persetujuan">
                @if ($menunggu->isEmpty())
                    <p class="py-6 text-center text-sm text-ink-500">Tidak ada pendaftaran yang menunggu.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($menunggu as $s)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-krem-200 p-4">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink-900">{{ $s->nama_lengkap }}</p>
                                    <p class="mt-0.5 text-xs text-ink-600">
                                        NIS {{ $s->nis }} · {{ $s->rombel->nama }} · daftar {{ $s->created_at->translatedFormat('d M Y') }}
                                    </p>
                                </div>
                                <div class="flex gap-2">
                                    <form method="POST" action="{{ route('guru.siswa.setujui', $s) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm">Setujui</button>
                                    </form>
                                    <form method="POST" action="{{ route('guru.siswa.tolak', $s) }}"
                                          onsubmit="return confirm('Tolak dan HAPUS pendaftaran {{ $s->nama_lengkap }}?')">
                                        @csrf
                                        <input type="hidden" name="konfirmasi" value="hapus">
                                        <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card judul="Ujian Mendatang" keterangan="Jadwal ujian aktif">
                @if ($ujianMendatang->isEmpty())
                    <p class="py-6 text-center text-sm text-ink-500">Belum ada ujian terjadwal.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($ujianMendatang as $u)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-krem-200 p-4">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink-900">{{ $u->nama }}</p>
                                    <p class="mt-0.5 text-xs text-ink-600">
                                        {{ $u->rombel->nama }} · {{ $u->jadwal->translatedFormat('d M Y · H:i') }}
                                        · {{ $u->soal()->count() }} soal
                                    </p>
                                </div>
                                <a href="{{ route('guru.soal.index', $u) }}" class="btn btn-secondary btn-sm">Kelola Soal</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card judul="Ujian Terakhir">
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>Nama Ujian</th>
                            <th>Rombel</th>
                            <th>Jadwal</th>
                            <th class="text-center">Soal</th>
                            <th class="text-center">Status</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($terbaru as $u)
                            <tr>
                                <td class="font-medium">{{ $u->nama }}</td>
                                <td class="text-ink-600">{{ $u->rombel->nama }}</td>
                                <td class="text-ink-600">{{ $u->jadwal->translatedFormat('d M Y · H:i') }}</td>
                                <td class="text-center">{{ $u->soal()->count() }}</td>
                                <td class="text-center">
                                    <span class="{{ $u->aktif ? 'badge-green' : 'badge-grey' }}">{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('guru.soal.index', $u) }}" class="text-xs font-semibold text-rubi-600 hover:text-rubi-700">Soal</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-sm text-ink-500">Belum ada ujian.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <div>
            <x-card judul="Klasemen" :keterangan="'Top 10 rombel ' . ($selectedRombel->kelas ?? '')">
                <form method="GET" action="{{ route('guru.dashboard') }}" class="mb-4">
                    <label class="label text-xs" for="filter_rombel">Pilih Rombel / Kelas</label>
                    <select class="input text-xs py-2" name="id_rombel" id="filter_rombel" onchange="this.form.submit()">
                        @forelse ($rombelList as $r)
                            <option value="{{ $r->id_rombel }}" @selected($selectedRombel && $selectedRombel->id_rombel === $r->id_rombel)>
                                {{ $r->nama }} (Kelas {{ $r->kelas }})
                            </option>
                        @empty
                            <option value="">Belum ada rombel</option>
                        @endforelse
                    </select>
                </form>

                @if ($rankingRombel->isEmpty())
                    <p class="py-4 text-center text-sm text-ink-500">Belum ada data ranking.</p>
                @else
                    <ol class="space-y-1.5">
                        @foreach ($rankingRombel as $r)
                            <li class="flex items-center justify-between gap-2 rounded-lg px-3 py-2">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold
                                        {{ $r['rank'] <= 3 ? 'bg-kunyit-400 text-white' : 'bg-krem-200 text-ink-700' }}">
                                        {{ $r['rank'] }}
                                    </span>
                                    <span class="truncate text-sm text-ink-800">
                                        {{ $r['nama'] }}
                                    </span>
                                </div>
                                <span class="shrink-0 text-sm font-semibold text-ink-900">{{ number_format($r['rata'], 2) }}</span>
                            </li>
                        @endforeach
                    </ol>

                    @if ($rankingRombel->hasPages())
                        <div class="mt-3">
                            {{ $rankingRombel->links() }}
                        </div>
                    @endif
                @endif
            </x-card>
        </div>
    </div>
@endsection