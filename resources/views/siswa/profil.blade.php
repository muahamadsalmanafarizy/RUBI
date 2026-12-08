@extends('layouts.app')

@section('judul', 'Informasi Akun & Akademik')
@section('halaman', 'Profil Siswa')
@section('subjudul', 'Informasi akun, akademik, dan kehadiran')

@section('konten')
    <div class="space-y-6">
        <!-- Header Banner Sesuai Foto 2 -->
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white p-6 border border-krem-200 shadow-sm">
            <div>
                <p class="text-xs font-bold tracking-wider text-rubi-700 uppercase">
                    Profil Siswa
                </p>
                <h1 class="mt-1 font-serif text-2xl sm:text-3xl font-bold tracking-tight text-rubi-800">
                    Informasi Akun &amp; Akademik
                </h1>
            </div>
            <div class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-700 border border-emerald-200">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                <span>Siswa {{ ucfirst($siswa->status) }}</span>
            </div>
        </div>

        <form id="form-profil-siswa" method="POST" action="{{ route('siswa.profil.update') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-[290px_1fr]">
            @csrf

            <!-- Kolom Kiri: Identitas Siswa & Status Akun -->
            <div class="space-y-6">
                <!-- Card Identitas -->
                <div class="rounded-2xl border border-krem-200 bg-white p-6 shadow-sm flex flex-col items-center">
                    <div class="relative group">
                        @if ($siswa->foto_profile)
                            <img id="preview-foto" src="{{ asset('storage/' . $siswa->foto_profile) }}" alt="Foto Siswa" class="h-24 w-24 sm:h-28 sm:w-28 rounded-full object-cover border-2 border-krem-200 shadow-sm">
                        @else
                            <div id="preview-placeholder" class="flex h-24 w-24 sm:h-28 sm:w-28 items-center justify-center rounded-full bg-rubi-50 font-serif text-3xl font-bold text-rubi-700 border-2 border-krem-200 shadow-sm">
                                {{ mb_substr($siswa->nama_lengkap, 0, 1) }}
                            </div>
                        @endif
                    </div>

                    <h2 class="mt-4 font-serif text-lg font-bold text-ink-900 text-center leading-snug">
                        {{ $siswa->nama_lengkap }}
                    </h2>
                    <p class="mt-0.5 text-xs text-ink-600 font-mono">
                        NIS: {{ $siswa->nis }}
                    </p>

                    <label for="foto_profile" class="mt-3 cursor-pointer inline-flex items-center gap-1.5 text-xs font-semibold text-rubi-700 hover:text-rubi-800 py-1.5 px-3 rounded-lg hover:bg-rubi-50 transition">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                        </svg>
                        Ubah Foto Profil
                    </label>
                    <input type="file" name="foto_profile" id="foto_profile" accept="image/*" class="hidden" onchange="previewImage(this)">

                    <div class="mt-4 w-full border-t border-krem-200 pt-4 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-ink-600">Rombel</span>
                            <span class="font-serif font-bold text-rubi-700">{{ $siswa->rombel?->nama ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-ink-600">Tahun Ajaran</span>
                            <span class="font-medium text-ink-900">{{ $siswa->rombel?->tahunAjaran?->tahun ?? '2024/2025' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-ink-600">Status</span>
                            <span class="font-semibold text-emerald-600 capitalize">{{ $siswa->status }}</span>
                        </div>
                    </div>
                </div>

                <!-- Card Status Akun -->
                <div class="rounded-2xl border border-krem-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center gap-1.5 text-xs font-bold text-ink-800 uppercase tracking-wide">
                        <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                        <span>Status Akun</span>
                    </div>
                    <div class="mt-3 rounded-xl border border-krem-200 bg-krem-100/60 p-3.5">
                        <p class="text-[10px] font-bold text-ink-500 uppercase tracking-wider">Email Login</p>
                        <p class="mt-1 font-mono text-xs font-semibold text-ink-900 truncate">
                            {{ $siswa->nis }}@siswa.rubi.id
                        </p>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Data Ringkas, Statistik, & Ubah Sandi -->
            <div class="space-y-6">
                <!-- Data Ringkas Siswa -->
                <div class="rounded-2xl border border-krem-200 bg-white p-6 shadow-sm">
                    <h3 class="font-serif text-lg font-bold text-ink-900 mb-4">Data Ringkas Siswa</h3>

                    <div class="space-y-3.5">
                        <div class="rounded-xl border border-krem-200 bg-krem-100/60 p-4">
                            <p class="text-[10px] font-bold tracking-wider text-ink-500 uppercase">Nama Lengkap</p>
                            <p class="mt-1 font-serif text-sm sm:text-base font-bold text-ink-900">
                                {{ $siswa->nama_lengkap }}
                            </p>
                        </div>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div class="rounded-xl border border-krem-200 bg-krem-100/60 p-4">
                                <p class="text-[10px] font-bold tracking-wider text-ink-500 uppercase">Nomor Induk Siswa (NIS)</p>
                                <p class="mt-1 font-mono text-sm sm:text-base font-bold text-ink-900">
                                    {{ $siswa->nis }}
                                </p>
                            </div>

                            <div class="rounded-xl border border-krem-200 bg-krem-100/60 p-4">
                                <p class="text-[10px] font-bold tracking-wider text-ink-500 uppercase">Rombongan Belajar</p>
                                <p class="mt-1 font-serif text-sm sm:text-base font-bold text-rubi-700">
                                    {{ $siswa->rombel?->nama ?? '-' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Nilai Rata-rata & Data Kehadiran -->
                <div class="grid gap-6 sm:grid-cols-2">
                    <!-- Nilai Rata-rata -->
                    <div class="rounded-2xl border border-krem-200 bg-white p-6 shadow-sm flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <h4 class="font-serif text-sm font-bold text-ink-900">Nilai Rata-rata</h4>
                            <span class="text-ink-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                </svg>
                            </span>
                        </div>
                        <div class="my-4 text-center">
                            <p class="font-serif text-4xl sm:text-5xl font-extrabold text-rubi-700">
                                {{ number_format((float) $rataRata, 1) }}
                            </p>
                            <p class="mt-2 text-[10px] font-bold tracking-wider text-ink-500 uppercase">
                                Nilai Rata-Rata
                            </p>
                        </div>
                        <div class="text-[11px] text-ink-500 text-center border-t border-krem-200 pt-2">
                            Dari seluruh hasil ujian harian
                        </div>
                    </div>

                    <!-- Data Kehadiran -->
                    <div class="rounded-2xl border border-krem-200 bg-white p-6 shadow-sm flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <h4 class="font-serif text-sm font-bold text-ink-900">Data Kehadiran</h4>
                            <span class="text-ink-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                </svg>
                            </span>
                        </div>

                        <div class="my-3 grid grid-cols-2 gap-2.5">
                            <div class="rounded-xl border border-krem-200 bg-krem-100/60 p-2.5 text-center">
                                <p class="font-serif text-2xl font-bold text-amber-700">{{ $absensi['hadir'] }}</p>
                                <p class="text-[11px] font-medium text-ink-600">Hadir</p>
                            </div>
                            <div class="rounded-xl border border-krem-200 bg-krem-100/60 p-2.5 text-center">
                                <p class="font-serif text-2xl font-bold text-ink-800">{{ $absensi['izin'] }}</p>
                                <p class="text-[11px] font-medium text-ink-600">Izin</p>
                            </div>
                            <div class="rounded-xl border border-krem-200 bg-krem-100/60 p-2.5 text-center">
                                <p class="font-serif text-2xl font-bold text-ink-800">{{ $absensi['sakit'] }}</p>
                                <p class="text-[11px] font-medium text-ink-600">Sakit</p>
                            </div>
                            <div class="rounded-xl border border-krem-200 bg-krem-100/60 p-2.5 text-center">
                                <p class="font-serif text-2xl font-bold text-ink-800">{{ $absensi['alpa'] }}</p>
                                <p class="text-[11px] font-medium text-ink-600">Alpa</p>
                            </div>
                        </div>

                        <div class="text-[11px] text-ink-500 text-center border-t border-krem-200 pt-2">
                            Rekap absensi semester ini
                        </div>
                    </div>
                </div>

                <!-- Card Ubah Kata Sandi -->
                <div class="rounded-2xl border border-krem-200 bg-white p-6 shadow-sm">
                    <h3 class="font-serif text-lg font-bold text-ink-900 mb-4">Ubah Kata Sandi</h3>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label text-xs font-medium text-ink-700" for="password">Password Baru</label>
                            <input class="input text-xs py-2.5 bg-krem-50 @error('password') input-error @enderror"
                                   type="password" name="password" id="password"
                                   placeholder="Minimal 8 karakter">
                            @error('password')
                                <p class="mt-1 text-[11px] text-rubi-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="label text-xs font-medium text-ink-700" for="password_confirmation">Konfirmasi Password Baru</label>
                            <input class="input text-xs py-2.5 bg-krem-50"
                                   type="password" name="password_confirmation" id="password_confirmation"
                                   placeholder="Ulangi password">
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end border-t border-krem-200 pt-4">
                        <button type="submit" class="btn btn-primary bg-rubi-700 hover:bg-rubi-800 text-white px-5 py-2.5 rounded-xl font-semibold text-xs shadow-sm flex items-center gap-2">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.75V16.5m0 0L12 12m4.5 4.5l4.5-4.5M3 18.75h18" />
                            </svg>
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('script')
    <script>
    function previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById('preview-foto');
                const placeholder = document.getElementById('preview-placeholder');
                if (img) {
                    img.src = e.target.result;
                } else if (placeholder) {
                    const newImg = document.createElement('img');
                    newImg.id = 'preview-foto';
                    newImg.src = e.target.result;
                    newImg.className = 'h-24 w-24 sm:h-28 sm:w-28 rounded-full object-cover border-2 border-krem-200 shadow-sm';
                    placeholder.parentNode.replaceChild(newImg, placeholder);
                }
            };
            reader.readAsDataURL(input.files[0]);
        }
    }
    </script>
@endpush
