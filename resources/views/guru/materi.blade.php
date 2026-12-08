@extends('layouts.app')

@section('judul', 'Materi')
@section('halaman', 'Manajemen Materi')
@section('subjudul', 'Unggah materi pembelajaran per kelas')
@section('aksi-halaman')
    <a href="{{ route('guru.rombel') }}" class="btn btn-secondary btn-sm">Kembali</a>
@endsection

@section('konten')
    <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
        <x-card judul="Daftar Materi" :jumlah="$materi->count()">
            <form method="GET" class="mb-4 flex items-end gap-3">
                <div class="w-44">
                    <label class="label" for="kelas">Filter Kelas</label>
                    <select class="input" name="kelas" id="kelas" onchange="this.form.submit()">
                        <option value="">Semua kelas</option>
                        @foreach (['10', '11', '12'] as $k)
                            <option value="{{ $k }}" @selected($kelas === $k)>Kelas {{ $k }}</option>
                        @endforeach
                    </select>
                </div>
                <noscript><button type="submit" class="btn btn-primary">Terapkan</button></noscript>
            </form>

            @if ($materi->isEmpty())
                <p class="py-10 text-center text-sm text-ink-500">Belum ada materi.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Kelas</th>
                            <th>Mapel</th>
                            <th class="text-center">Jenis</th>
                            <th>Guru</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($materi as $m)
                            @php
                                $namaFileAsli = $m->file_path && ! filter_var($m->file_path, FILTER_VALIDATE_URL)
                                    ? basename($m->file_path)
                                    : null;
                            @endphp
                            <tr>
                                <td class="font-medium">
                                    <div>{{ $m->judul }}</div>
                                    @if ($namaFileAsli)
                                        <div class="mt-0.5 text-[11px] font-mono text-ink-500">{{ $namaFileAsli }}</div>
                                    @endif
                                </td>
                                <td class="text-ink-600">{{ $m->kelas }}</td>
                                <td class="text-ink-600">{{ $m->mapel ?: '—' }}</td>
                                <td class="text-center">
                                    <span class="badge-grey">{{ strtoupper($m->jenis) }}</span>
                                </td>
                                <td class="text-ink-600">{{ $m->guru->nama }}</td>
                                <td class="text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($m->file_path)
                                            @php
                                                $target = filter_var($m->file_path, FILTER_VALIDATE_URL) ? $m->file_path : Storage::url($m->file_path);
                                                $btnLabel = $m->jenis === 'ppt' ? 'Lihat' : 'Buka';
                                            @endphp
                                            <a href="{{ $target }}" target="_blank" rel="noopener"
                                               @if ($namaFileAsli) download="{{ $namaFileAsli }}" @endif
                                               class="btn btn-secondary btn-sm">{{ $btnLabel }}</a>
                                        @endif
                                        <form method="POST" action="{{ route('guru.materi.hapus', $m) }}"
                                              onsubmit="return confirm('Hapus materi ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card judul="Tambah Materi">
            <form method="POST" action="{{ route('guru.materi.simpan') }}"
                  enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-input name="judul" label="Judul" placeholder="Limit Fungsi Trigonometri" />

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label" for="kelas_form">Kelas</label>
                        <select class="input" name="kelas" id="kelas_form" required>
                            @foreach (['10' => 'Kelas 10', '11' => 'Kelas 11', '12' => 'Kelas 12'] as $kVal => $kLabel)
                                <option value="{{ $kVal }}" @selected(old('kelas', $kelas ?? '10') == $kVal)>{{ $kLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="jenis">Jenis</label>
                        <select class="input" name="jenis" id="jenis" required>
                            @foreach (['pdf' => 'PDF', 'ppt' => 'PPT', 'video' => 'Video', 'dokumen' => 'Dokumen'] as $k => $v)
                                <option value="{{ $k }}" @selected(old('jenis') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <x-input name="mapel" label="Mata Pelajaran" placeholder="Pendidikan Pancasila" />

                <div>
                    <label class="label" for="deskripsi">Deskripsi</label>
                    <textarea class="input" name="deskripsi" id="deskripsi" rows="2"
                              placeholder="Ringkasan singkat materi">{{ old('deskripsi') }}</textarea>
                </div>

                <div class="{{ $errors->has('file') ? 'input-error' : '' }}">
                    <label class="label" for="file">Upload File (maks 10 MB)</label>
                    <input class="input" type="file" name="file" id="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.mp4,.png,.jpg">
                    <p class="mt-1 text-[11px] text-ink-500">Nama file asli yang diunggah (contoh: <code class="font-mono">modul.docx</code>) akan dipertahankan.</p>
                    @error('file')<p class="mt-1.5 text-xs font-medium text-rubi-600">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="btn btn-primary w-full">Tambah Materi</button>
            </form>
        </x-card>
    </div>
@endsection