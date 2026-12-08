@extends('layouts.app')

@section('judul', 'Profil Guru')
@section('halaman', 'Profil Saya')
@section('subjudul', 'Kelola data, email, dan kata sandi akun')

@section('konten')
    <form id="form-profil-guru" method="POST" action="{{ route('guru.profil.update') }}" enctype="multipart/form-data"
          class="grid gap-6 lg:grid-cols-[260px_1fr]">
        @csrf

        {{-- Kolom Kiri: Foto & Nama --}}
        <div class="card-pad flex flex-col items-center text-center">
            <div class="relative group">
                @if ($guru->foto_profile)
                    <img id="preview-foto" src="{{ asset('storage/' . $guru->foto_profile) }}"
                         alt="Foto Profil"
                         class="h-24 w-24 rounded-full object-cover border-2 border-krem-200 shadow-sm">
                @else
                    <div id="preview-placeholder"
                         class="flex h-24 w-24 items-center justify-center rounded-full bg-rubi-50
                                font-serif text-3xl font-bold text-rubi-700 border-2 border-krem-200 shadow-sm">
                        {{ mb_substr($guru->nama, 0, 1) }}
                    </div>
                @endif
            </div>

            <h2 class="mt-4 text-base font-bold text-ink-900 leading-snug">{{ $guru->nama }}</h2>
            <p class="mt-1 text-xs text-ink-500">{{ $guru->email }}</p>

            <div class="mt-5 w-full border-t border-krem-200 pt-4">
                <label for="foto_profile"
                       class="cursor-pointer inline-flex items-center gap-1.5 text-xs font-semibold
                              text-rubi-700 hover:text-rubi-800 py-1.5 px-3 rounded-lg hover:bg-rubi-50 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                    </svg>
                    Ubah Foto
                </label>
                <input type="file" name="foto_profile" id="foto_profile" accept="image/*"
                       class="hidden" onchange="previewImage(this)">
                <p class="mt-1 text-[11px] text-ink-500">Maks. 2MB · JPG/PNG</p>
            </div>
        </div>

        {{-- Kolom Kanan: Data & Kata Sandi --}}
        <div class="space-y-5">

            {{-- Data Akun --}}
            <div class="card-pad space-y-4">
                <h3 class="text-sm font-bold text-ink-900">Data Akun</h3>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="nama">Nama Lengkap</label>
                        <input class="input @error('nama') input-error @enderror"
                               type="text" name="nama" id="nama"
                               value="{{ old('nama', $guru->nama) }}"
                               placeholder="Nama Lengkap & Gelar" required>
                        @error('nama')<p class="mt-1 text-xs text-rubi-600 font-medium">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="label" for="email">Email Login</label>
                        <input class="input @error('email') input-error @enderror"
                               type="email" name="email" id="email"
                               value="{{ old('email', $guru->email) }}"
                               placeholder="email@domain.com" required>
                        @error('email')<p class="mt-1 text-xs text-rubi-600 font-medium">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- Ubah Kata Sandi --}}
            <div class="card-pad space-y-4">
                <h3 class="text-sm font-bold text-ink-900">Ubah Kata Sandi</h3>
                <p class="text-xs text-ink-500">Kosongkan jika tidak ingin mengganti kata sandi.</p>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="label" for="password_saat_ini">Password Saat Ini</label>
                        <input class="input @error('password_saat_ini') input-error @enderror"
                               type="password" name="password_saat_ini" id="password_saat_ini"
                               placeholder="••••••••">
                        @error('password_saat_ini')<p class="mt-1 text-xs text-rubi-600 font-medium">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="label" for="password">Password Baru</label>
                        <input class="input @error('password') input-error @enderror"
                               type="password" name="password" id="password"
                               placeholder="Minimal 6 karakter">
                        @error('password')<p class="mt-1 text-xs text-rubi-600 font-medium">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="label" for="password_confirmation">Konfirmasi</label>
                        <input class="input" type="password" name="password_confirmation"
                               id="password_confirmation" placeholder="Ulangi password">
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </div>

        </div>
    </form>
@endsection

@push('script')
<script>
function previewImage(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        const img = document.getElementById('preview-foto');
        const ph  = document.getElementById('preview-placeholder');
        if (img) {
            img.src = e.target.result;
        } else if (ph) {
            const newImg = document.createElement('img');
            newImg.id = 'preview-foto';
            newImg.src = e.target.result;
            newImg.className = 'h-24 w-24 rounded-full object-cover border-2 border-krem-200 shadow-sm';
            ph.parentNode.replaceChild(newImg, ph);
        }
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
@endpush
