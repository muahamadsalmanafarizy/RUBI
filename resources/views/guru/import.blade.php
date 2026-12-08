@extends('layouts.app')

@section('judul', 'Import Excel')
@section('halaman', 'Import Data Siswa')
@section('subjudul', 'Unggah data siswa massal dari Excel')
@section('aksi-halaman')
    <a href="{{ route('guru.rombel') }}" class="btn btn-secondary btn-sm">Kembali</a>
@endsection

@section('konten')
    <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
        <x-card judul="Upload File" keterangan="Format .xlsx, .xls, atau .csv">
            <form method="POST" action="{{ route('guru.import.proses') }}"
                  enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div class="{{ $errors->has('id_rombel') ? 'input-error' : '' }}">
                    <label class="label" for="id_rombel">Terapkan ke Rombel</label>
                    <select class="input" name="id_rombel" id="id_rombel" required>
                        <option value="">— Pilih rombel —</option>
                        @foreach ($rombel as $r)
                            <option value="{{ $r->id_rombel }}" @selected(old('id_rombel') == $r->id_rombel)>
                                {{ $r->nama }} · Kelas {{ $r->kelas }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_rombel')<p class="mt-1.5 text-xs font-medium text-rubi-600">{{ $message }}</p>@enderror
                </div>

                <div class="{{ $errors->has('file') ? 'input-error' : '' }}">
                    <label class="label" for="file">File Excel</label>
                    <input class="input" type="file" name="file" id="file" accept=".xlsx,.xls,.csv" required>
                    @error('file')<p class="mt-1.5 text-xs font-medium text-rubi-600">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="btn btn-primary w-full">Proses Import</button>
            </form>
        </x-card>

        <div class="space-y-6">
            <x-card judul="Format File Excel" keterangan="Format standar data siswa: No, NIS, Nama, Rayon, JK, Rombel">
                <div class="overflow-x-auto">
                    <table class="table text-xs">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Rayon</th>
                            <th>JK</th>
                            <th>Rombel</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td>18</td>
                            <td>12511134</td>
                            <td>muhamad salman alfarizy</td>
                            <td>cia 5</td>
                            <td>l</td>
                            <td>PPLG XI-2</td>
                        </tr>
                        <tr>
                            <td>2</td>
                            <td>221011230001</td>
                            <td>Ahmad Fauzi</td>
                            <td>Ciawi 1</td>
                            <td>L</td>
                            <td>PPLG X-1</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <ul class="mt-4 space-y-1.5 text-xs text-ink-700">
                    <li>• Header kolom (baris 1) akan otomatis dideteksi dan disesuaikan.</li>
                    <li>• Kolom <strong>Nama</strong>, <strong>NIS</strong>, <strong>Rayon</strong>, <strong>JK</strong> (L/P), dan <strong>Rombel</strong> tersinkronisasi tepat ke profil siswa.</li>
                    <li>• Bila nama Rombel cocok dengan database, siswa langsung ditempatkan di rombel tersebut.</li>
                    <li>• Mendukung format dengan atau tanpa kolom No.</li>
                    <li class="rounded-lg bg-amber-50 px-3 py-2 text-amber-800 font-medium">
                        🔑 Akun siswa dibuat <strong>otomatis</strong> saat import.<br>
                        Login: <strong>NIS</strong> · Password default: <strong>NIS</strong>
                    </li>
                </ul>
            </x-card>
        </div>
    </div>
@endsection