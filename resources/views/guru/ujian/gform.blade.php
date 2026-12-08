@extends('layouts.app')

@section('judul', 'Google Form Ujian')
@section('halaman', 'Link Google Form & Sinkronisasi Nilai')
@section('subjudul', $ujian->nama . ' · Kelas ' . ($targetKelas ?? 'Semua'))
@section('aksi-halaman')
    <div class="flex items-center gap-2">
        @if ($ujian->link_gform)
            <a href="{{ $ujian->link_gform }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                Buka Google Form
            </a>
        @endif
        <a href="{{ route('guru.ujian.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
    </div>
@endsection

@section('konten')
    <div class="max-w-2xl">
        <!-- 1. Pengaturan Link Google Form & Spreadsheet -->
        <x-card judul="1. Link Google Form & Spreadsheet" keterangan="Siswa mengerjakan via link GForm, lalu nilai ditarik ke Rekap Nilai RUBI">
            <form method="POST" action="{{ route('guru.ujian.gform.simpan', $ujian) }}" class="space-y-4">
                @csrf
                <x-input name="link_gform" type="url" label="Link Google Form (untuk Siswa)"
                         placeholder="https://docs.google.com/forms/d/e/.../viewform"
                         :value="$ujian->link_gform" />

                <x-input name="gform_sheet_url" type="url" label="Link Google Spreadsheet Respon (Opsional)"
                         placeholder="https://docs.google.com/spreadsheets/d/.../edit"
                         :value="$ujian->gform_sheet_url" />

                <p class="text-[11px] text-ink-500">
                    Pastikan akses Spreadsheet disetel ke <strong>Anyone with the link (Viewer)</strong> atau <strong>Publish to web (CSV)</strong> jika ingin tarik nilai langsung dari link.
                </p>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Pengaturan</button>
                    @if ($ujian->link_gform)
                        <a href="{{ $ujian->link_gform }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                            Test Buka Form
                        </a>
                    @endif
                </div>
            </form>

            @if ($ujian->gform_sheet_url)
                <form method="POST" action="{{ route('guru.ujian.gform.sync', $ujian) }}" class="mt-4 border-t border-krem-200 pt-4">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm w-full">
                        Tarik / Sinkronkan Nilai dari Link Spreadsheet Sekarang
                    </button>
                </form>
            @endif
        </x-card>
    </div>
@endsection
