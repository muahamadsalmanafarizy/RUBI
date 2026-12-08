@extends('layouts.app')

@section('judul', 'Rombel & Siswa')
@section('halaman', 'Manajemen Rombel & Siswa')
@section('subjudul', 'Kelola kelas, tahun ajaran, dan data siswa')

@section('konten')
    <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
        <x-card judul="Daftar Rombel" :jumlah="$rombel->count()">
            @if ($rombel->isEmpty())
                <p class="py-10 text-center text-sm text-ink-500">Belum ada rombel.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Tahun Ajaran</th>
                            <th class="text-center">Siswa</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($rombel as $r)
                            <tr>
                                <td class="font-medium">{{ $r->nama }}</td>
                                <td class="text-ink-600">{{ $r->kelas }}</td>
                                <td class="text-ink-600">{{ $r->tahunAjaran?->tahun }} {{ $r->tahunAjaran?->semester }}</td>
                                <td class="text-center font-semibold">{{ $r->siswa_count }}</td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('guru.rombel.hapus', $r) }}"
                                          onsubmit="return confirm('Hapus rombel {{ $r->nama }}? Semua siswa di rombel ini juga akan dihapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <div class="space-y-6">
            <x-card judul="Tambah Rombel">
                <form method="POST" action="{{ route('guru.rombel.simpan') }}" class="space-y-4">
                    @csrf
                    <x-input name="nama" label="Nama Rombel" placeholder="PPLG X-1" />
                    <x-input name="kelas" label="Kelas" placeholder="10" />

                    <div class="{{ $errors->has('id_tahun_ajaran') ? 'input-error' : '' }}">
                        <label class="label" for="id_tahun_ajaran">Tahun Ajaran</label>
                        <select class="input" name="id_tahun_ajaran" id="id_tahun_ajaran" required>
                            <option value="">— Pilih —</option>
                            @foreach ($tahunAjaran as $t)
                                <option value="{{ $t->id_tahun_ajaran }}" @selected(old('id_tahun_ajaran') == $t->id_tahun_ajaran)>
                                    {{ $t->tahun }} {{ $t->semester }}
                                </option>
                            @endforeach
                        </select>
                        @error('id_tahun_ajaran')<p class="mt-1.5 text-xs font-medium text-rubi-600">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-full">Tambah Rombel</button>
                </form>
            </x-card>

            <x-card judul="Import Massal">
                <p class="text-xs leading-relaxed text-ink-700">
                    Bulk data siswa dalam rombel ini dapat diimpor lewat Excel, jauh lebih cepat
                    daripada input satu per satu di awal tahun ajaran.
                </p>
                <a href="{{ route('guru.import') }}" class="btn btn-secondary mt-4 w-full">Buka Import Excel</a>
            </x-card>
        </div>
    </div>
@endsection