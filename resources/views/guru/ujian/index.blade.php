@extends('layouts.app')

@section('judul', 'Manajemen Ujian')
@section('halaman', 'Manajemen Ujian')
@section('subjudul', 'Buat soal & jadwalkan ujian harian')
@section('aksi-halaman')
    <a href="{{ route('guru.ujian.tambah') }}" class="btn btn-primary btn-sm">+ Ujian Baru</a>
@endsection

@section('konten')
    <x-card>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                <tr>
                    <th>Nama Ujian</th>
                    <th>Mapel</th>
                    <th>Target Kelas</th>
                    <th>Jadwal</th>
                    <th>Durasi</th>
                    <th>KKM</th>
                    <th class="text-center">Soal</th>
                    <th class="text-center">Bobot</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($ujian as $u)
                    @php $bobot = $u->totalBobot(); @endphp
                    <tr>
                        <td class="font-medium">
                            <div class="flex items-center gap-2">
                                <span>{{ $u->nama }}</span>
                                @if ($u->isGform())
                                    <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 border border-emerald-200">
                                        GForm
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="text-ink-600">{{ $u->mapel ?: '—' }}</td>
                        <td class="text-ink-600">
                            <span class="rounded bg-rubi-50 px-2 py-0.5 text-xs font-semibold text-rubi-700 border border-rubi-200">
                                Kelas {{ $u->kelas ?? $u->rombel?->kelas ?? '—' }}
                            </span>
                        </td>
                        <td class="text-ink-600 text-xs">{{ $u->jadwal?->translatedFormat('d M Y · H:i') ?? '—' }}</td>
                        <td class="text-ink-600 text-xs">{{ $u->durasi_menit }} mnt</td>
                        <td class="text-ink-700 font-medium">{{ (float) $u->kkm }}</td>
                        <td class="text-center font-semibold">
                            {{ $u->isGform() ? 'GForm' : $u->soal_count }}
                        </td>
                        <td class="text-center">
                            @if ($u->isGform())
                                <span class="badge-grey">—</span>
                            @else
                                <span class="{{ $bobot == 100 ? 'badge-green' : 'badge-yellow' }}">{{ (float) $bobot }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <form method="POST" action="{{ route('guru.ujian.toggle', $u) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="{{ $u->aktif ? 'badge-green' : 'badge-grey' }} cursor-pointer hover:opacity-80">
                                    {{ $u->aktif ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-right">
                            <div class="flex flex-wrap items-center justify-end gap-1.5">
                                <a href="{{ route('guru.ujian.gform', $u) }}"
                                   class="btn btn-sm {{ $u->isGform() ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'btn-secondary' }}">
                                    Link GForm
                                </a>
                                @if (! $u->isGform())
                                    <a href="{{ route('guru.soal.index', $u) }}" class="btn btn-secondary btn-sm">Soal</a>
                                @endif
                                <a href="{{ route('guru.ujian.edit', $u) }}" class="btn btn-secondary btn-sm">Edit</a>
                                <form method="POST" action="{{ route('guru.ujian.hapus', $u) }}"
                                      onsubmit="return confirm('Hapus ujian ini? Riwayat dan nilai siswa yang sudah mengerjakan tetap akan tersimpan aman.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="py-10 text-center text-sm text-ink-500">Belum ada ujian.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
@endsection