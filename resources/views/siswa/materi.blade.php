@extends('layouts.app')

@section('judul', 'Materi Pembelajaran')
@section('halaman', 'Materi Pembelajaran')
@section('subjudul', $selectedKelas ? 'Materi untuk Kelas ' . $selectedKelas : 'Pilih tingkat kelas untuk melihat materi')

@section('konten')
    <!-- 3 Pilihan Kelas -->
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        @foreach (['10' => 'Materi Kelas 10', '11' => 'Materi Kelas 11', '12' => 'Materi Kelas 12'] as $k => $label)
            @php $isAktif = (string)$selectedKelas === (string)$k; @endphp
            <a href="{{ route('siswa.materi', ['kelas' => $k]) }}"
               class="group relative flex flex-col items-center justify-center rounded-2xl border-2 p-6 text-center transition-all shadow-sm hover:shadow-md {{ $isAktif ? 'border-rubi-600 bg-rubi-50/80 text-rubi-900 ring-2 ring-rubi-500/20' : 'border-krem-200 bg-white text-ink-800 hover:border-rubi-300 hover:bg-rubi-50/30' }}">
                <span class="flex h-12 w-12 items-center justify-center rounded-xl mb-3 transition-transform group-hover:scale-110 {{ $isAktif ? 'bg-rubi-600 text-white' : 'bg-krem-100 text-ink-700' }}">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </span>
                <span class="text-base font-bold">{{ $label }}</span>
                <span class="mt-1 text-xs text-ink-500 font-medium">Klik untuk akses modul & video</span>
            </a>
        @endforeach
    </div>

    @if ($selectedKelas)
        <x-card>
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="kelas" value="{{ $selectedKelas }}">
                <div class="min-w-56 flex-1">
                    <label class="label" for="q">Cari materi</label>
                    <input class="input" type="search" name="q" id="q" value="{{ $q }}"
                           placeholder="Kata kunci judul atau mata pelajaran">
                </div>
                <div class="w-44">
                    <label class="label" for="jenis">Jenis</label>
                    <select class="input" name="jenis" id="jenis">
                        <option value="">Semua jenis</option>
                        @foreach (['pdf' => 'PDF', 'ppt' => 'PPT', 'video' => 'Video', 'dokumen' => 'Dokumen'] as $k => $v)
                            <option value="{{ $k }}" @selected($jenis === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Cari</button>
                @if ($q || $jenis)
                    <a href="{{ route('siswa.materi', ['kelas' => $selectedKelas]) }}" class="btn btn-secondary">Reset Filter</a>
                @endif
            </form>
        </x-card>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($materi as $m)
                @php
                    $isExternalUrl = (bool) filter_var($m->file_path, FILTER_VALIDATE_URL);
                    $targetUrl = $isExternalUrl ? $m->file_path : ($m->file_path ? Storage::url($m->file_path) : null);
                    $hasFileOrLink = (bool) $targetUrl;
                    $namaFileAsli = ($m->file_path && ! $isExternalUrl) ? basename($m->file_path) : null;

                    $ikon = [
                        'pdf' => 'M7 21h10a2 2 0 002-2V9.4L14 5H7a2 2 0 00-2 2v12a2 2 0 002 2z',
                        'ppt' => 'M7 21h10a2 2 0 002-2V9.4L14 5H7a2 2 0 00-2 2v12a2 2 0 002 2z',
                        'video' => 'M15 10l4.55-2.28A1 1 0 0121 8.62v6.76a1 1 0 01-1.45.9L15 14M5 6h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z',
                        'dokumen' => 'M9 12h6m-6 4h6M9 8h6M7 21h10a2 2 0 002-2V7l-4-4H7a2 2 0 00-2 2v14a2 2 0 002 2z',
                    ][$m->jenis] ?? 'M12 6.253v13';

                    $label = [
                        'pdf' => 'PDF',
                        'ppt' => 'PPT',
                        'video' => 'Video',
                        'dokumen' => 'Dokumen',
                    ][$m->jenis] ?? strtoupper($m->jenis);

                    $tombolLabel = match($m->jenis) {
                        'ppt' => 'Lihat / Unduh',
                        default => ($isExternalUrl ? 'Buka Materi' : 'Lihat / Unduh File')
                    };
                @endphp
                <div class="card-pad flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rubi-50 text-rubi-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon }}" />
                                </svg>
                            </span>
                            <span class="badge-grey">{{ $label }}</span>
                        </div>

                        <h3 class="mt-3 text-sm font-bold text-ink-900">{{ $m->judul }}</h3>
                        <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-ink-600">{{ $m->deskripsi }}</p>

                        @if ($namaFileAsli)
                            <p class="mt-2 truncate font-mono text-[11px] text-ink-500" title="{{ $namaFileAsli }}">
                                File: {{ $namaFileAsli }}
                            </p>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] text-ink-500">
                            <span class="badge-yellow">Kelas {{ $m->kelas }}</span>
                            @if ($m->mapel)<span>{{ $m->mapel }}</span>@endif
                            <span>· {{ $m->guru->nama }}</span>
                        </div>
                    </div>

                    <div class="mt-4 pt-2 border-t border-krem-100">
                        @if ($hasFileOrLink)
                            <a href="{{ $targetUrl }}" target="_blank" rel="noopener"
                               @if ($namaFileAsli) download="{{ $namaFileAsli }}" @endif
                               class="btn btn-primary btn-sm w-full">{{ $tombolLabel }}</a>
                        @else
                            <button type="button" class="btn btn-secondary btn-sm w-full" disabled>File Tidak Tersedia</button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full card-pad py-12 text-center">
                    <p class="text-sm font-medium text-ink-800">Belum ada materi untuk Kelas {{ $selectedKelas }}</p>
                    <p class="mt-1 text-xs text-ink-600">Silakan pilih kelas lain atau hubungi guru Anda.</p>
                </div>
            @endforelse
        </div>
    @else
        <div class="card-pad py-16 text-center">
            <svg class="mx-auto h-12 w-12 text-rubi-400 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            <h3 class="text-base font-bold text-ink-900">Silakan Pilih Kelas Terlebih Dahulu</h3>
            <p class="mt-1 text-xs text-ink-500">Pilih salah satu tombol di atas (Materi Kelas 10, 11, atau 12) untuk melihat daftar materi.</p>
        </div>
    @endif
@endsection