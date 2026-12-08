@extends('layouts.app')

@section('judul', $ujian ? 'Edit Ujian' : 'Buat Ujian')
@section('halaman', $ujian ? 'Edit Ujian' : 'Buat Ujian Baru')
@section('subjudul', $ujian ? $ujian->nama : 'Tentukan kelas (10, 11, 12), durasi, dan KKM')
@section('aksi-halaman')
    <a href="{{ route('guru.ujian.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
@endsection

@section('konten')
    <x-card class="max-w-3xl">
        <form method="POST"
              action="{{ $ujian ? route('guru.ujian.update', $ujian) : route('guru.ujian.simpan') }}"
              class="grid gap-4 sm:grid-cols-2">
            @csrf

            <div class="sm:col-span-2">
                <x-input name="nama" label="Nama Ujian" placeholder="ujian harian" :value="$ujian?->nama" />
            </div>

            <x-input name="mapel" label="Mata Pelajaran" placeholder="pendidikan pancasia" :value="$ujian?->mapel" />

            <div class="{{ $errors->has('kelas') ? 'input-error' : '' }}">
                <label class="label" for="kelas">Target Kelas <span class="text-rubi-600">*</span></label>
                <select class="input" name="kelas" id="kelas" required>
                    <option value="">— Pilih Kelas —</option>
                    @foreach (['10' => 'Kelas 10', '11' => 'Kelas 11', '12' => 'Kelas 12'] as $val => $txt)
                        <option value="{{ $val }}" @selected(old('kelas', $ujian?->kelas ?? $ujian?->rombel?->kelas) == $val)>
                            {{ $txt }}
                        </option>
                    @endforeach
                </select>
                @error('kelas')<p class="mt-1.5 text-xs font-medium text-rubi-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-2 gap-4 sm:col-span-2">
                <x-input name="durasi_menit" type="number" label="Durasi (menit)" min="1" max="600"
                         :value="$ujian?->durasi_menit ?? 60" />
                <x-input name="kkm" type="number" step="0.01" label="KKM" min="0" max="100"
                         :value="$ujian?->kkm ?? 75" />
            </div>

            <div class="sm:col-span-2 rounded-xl border border-krem-200 bg-krem-50/70 p-4 space-y-3">
                <div>
                    <h3 class="text-sm font-bold text-ink-900">Google Form (Opsional)</h3>
                    <p class="text-xs text-ink-600">
                        Jika ujian ini dikerjakan via Google Form, siswa akan diarahkan ke link ini saat memilih "Kerjakan via Google Form" di dashboard.
                    </p>
                </div>

                <x-input name="link_gform" type="url" label="Link Google Form"
                         placeholder="https://docs.google.com/forms/d/e/.../viewform"
                         :value="$ujian?->link_gform" />

                <x-input name="gform_sheet_url" type="url" label="Link Google Spreadsheet Hasil (Opsional)"
                         placeholder="https://docs.google.com/spreadsheets/d/.../edit"
                         :value="$ujian?->gform_sheet_url" />
                <p class="text-[11px] text-ink-500">
                    Nilai dari Google Form dapat langsung masuk ke Rekap Nilai lewat sinkronisasi Spreadsheet, upload CSV/Excel, atau Apps Script Webhook di menu <strong>Link GForm</strong>.
                </p>
            </div>

            <label class="flex items-center gap-2 text-sm font-medium text-ink-800">
                <input type="checkbox" name="aktif" value="1"
                       class="h-4 w-4 rounded border-krem-300 text-rubi-600 focus:ring-rubi-300"
                       @checked(old('aktif', $ujian?->aktif ?? true))>
                Aktifkan ujian (terlihat oleh siswa)
            </label>

            <div class="flex gap-3 sm:col-span-2">
                <button type="submit" class="btn btn-primary">Simpan Ujian</button>
                <a href="{{ route('guru.ujian.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </x-card>
@endsection