@extends('layouts.app')

@section('judul', 'Absensi Siswa')
@section('halaman', 'Absensi')
@section('subjudul', 'Catat kehadiran per rombel per tanggal')

@section('konten')
    <x-card>
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="{{ $errors->has('id_rombel') ? 'input-error' : '' }} min-w-56 flex-1">
                <label class="label" for="id_rombel">Rombel</label>
                <select class="input" name="id_rombel" id="id_rombel" required onchange="this.form.submit()">
                    <option value="">— Pilih rombel —</option>
                    @foreach ($rombelList as $r)
                        <option value="{{ $r->id_rombel }}" @selected(request('id_rombel') == $r->id_rombel)>
                            {{ $r->nama }} · Kelas {{ $r->kelas }}
                        </option>
                    @endforeach
                </select>
                @error('id_rombel')<p class="mt-1.5 text-xs font-medium text-rubi-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="label" for="tanggal">Tanggal</label>
                <input class="input" type="date" name="tanggal" id="tanggal"
                       value="{{ request('tanggal', now()->format('Y-m-d')) }}">
            </div>

            <button type="submit" class="btn btn-primary">Tampilkan</button>
        </form>
    </x-card>

    @if ($rombel && $siswa->isNotEmpty())
        <form method="POST" action="{{ route('guru.absensi.simpan') }}" class="mt-6"
              onsubmit="return konfirmasiAbsensi(this)">
            @csrf
            <input type="hidden" name="id_rombel" value="{{ $rombel->id_rombel }}">
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">

            <x-card judul="Absensi {{ $rombel->nama }}"
                    :keterangan="$rombel->kelas . ' · ' . \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('d F Y') . ' · ' . $siswa->count() . ' siswa'">
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <button type="button"
                            onclick="isiSemua('hadir')"
                            class="btn btn-success btn-sm">
                        Semua Hadir
                    </button>
                    <div class="relative" id="isi-semua-wrapper">
                        <button type="button"
                                onclick="document.getElementById('dropdown-isi-semua').classList.toggle('hidden')"
                                class="btn btn-primary btn-sm">
                            Isi Semua ▾
                        </button>
                        <div id="dropdown-isi-semua"
                             class="hidden absolute left-0 top-full mt-1 z-20 w-44 rounded-xl border border-krem-200 bg-white py-1 shadow-lg">
                            @foreach (['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'] as $k => $v)
                                <button type="button"
                                        onclick="isiSemua('{{ $k }}'); document.getElementById('dropdown-isi-semua').classList.add('hidden')"
                                        class="block w-full px-4 py-2 text-left text-sm font-medium text-ink-800 hover:bg-krem-100 transition">
                                    Semua {{ $v }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                @if ($errors->has('status'))
                    <x-flash type="warning">{{ $errors->first('status') }}</x-flash>
                @endif

                @if ($errors->has('keterangan'))
                    <x-flash type="warning">{{ $errors->first('keterangan') }}</x-flash>
                @endif

                <div class="overflow-x-auto max-h-[520px] overflow-y-auto border border-krem-200 rounded-xl">
                    <table class="table">
                        <thead class="sticky top-0 z-10 shadow-sm">
                        <tr>
                            <th class="w-10 text-center">No</th>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Rayon</th>
                            <th class="text-center w-14">JK</th>
                            <th>Rombel</th>
                            <th class="w-48">Status</th>
                            <th class="w-60">Keterangan</th>
                        </tr>
                        </thead>
                        <tbody id="tabel-absensi-body">
                        @foreach ($siswa as $i => $s)
                            @php
                                $a = $terisi[$s->id_siswa] ?? null;
                                $jkVal = strtoupper(trim((string)($s->jk ?? '')));
                                if ($jkVal === 'PEREMPUAN') $jkVal = 'P';
                                if ($jkVal === 'LAKI-LAKI' || $jkVal === 'LAKI') $jkVal = 'L';
                            @endphp
                            <tr class="baris-absensi">
                                <td class="text-center font-medium text-ink-500">{{ $loop->iteration }}</td>
                                <td class="font-mono text-xs font-semibold text-ink-800">{{ $s->nis }}</td>
                                <td class="font-medium text-ink-900">{{ $s->nama_lengkap }}</td>
                                <td class="text-ink-600 font-medium">{{ $s->rayon ?? '-' }}</td>
                                <td class="text-center font-bold text-xs {{ $jkVal === 'P' ? 'text-pink-600' : ($jkVal === 'L' ? 'text-blue-600' : 'text-ink-400') }}">
                                    {{ $jkVal ?: '-' }}
                                </td>
                                <td class="text-ink-700 font-semibold text-xs">{{ $s->rombel?->nama ?? $rombel->nama }}</td>
                                <td>
                                    <select class="input status-pilih text-xs py-2" name="status[{{ $s->id_siswa }}]"
                                            data-siswa="{{ $s->nama_lengkap }}">
                                        <option value="">— pilih —</option>
                                        @foreach (['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'] as $k => $v)
                                            <option value="{{ $k }}" @selected($a?->status === $k)>{{ $v }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input class="input ket-input text-xs py-2" type="text" name="keterangan[{{ $s->id_siswa }}]"
                                           value="{{ old('keterangan.'.$s->id_siswa, $a?->keterangan) }}"
                                           placeholder="Wajib jika status Izin">
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div id="nav-paginasi-absensi" class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-krem-200 pt-3 text-xs text-ink-600">
                    <span id="info-paginasi-absensi"></span>
                    <div class="flex items-center gap-1.5" id="tombol-paginasi-absensi"></div>
                </div>

                <div class="mt-5">
                    <button type="submit" class="btn btn-primary">Simpan Absensi</button>
                </div>
            </x-card>
        </form>
    @elseif ($rombel)
        <x-card class="mt-6">
            <p class="py-10 text-center text-sm text-ink-500">Rombel ini belum memiliki siswa aktif.</p>
        </x-card>
    @endif
@endsection

@push('script')
    <script>
    const barisList = document.querySelectorAll('.baris-absensi');
    const perHal = 36;
    let halSekarang = 1;
    const totalHal = Math.ceil(barisList.length / perHal);

    function renderAbsensiPage(hal) {
        if (totalHal <= 1) {
            const nav = document.getElementById('nav-paginasi-absensi');
            if (nav) nav.classList.add('hidden');
            return;
        }

        halSekarang = Math.max(1, Math.min(hal, totalHal));
        const mulai = (halSekarang - 1) * perHal;
        const akhir = mulai + perHal;

        barisList.forEach((el, idx) => {
            el.style.display = (idx >= mulai && idx < akhir) ? '' : 'none';
        });

        const info = document.getElementById('info-paginasi-absensi');
        if (info) {
            info.innerHTML = `Menampilkan <span class="font-semibold text-ink-900">${mulai + 1}</span> sampai <span class="font-semibold text-ink-900">${Math.min(akhir, barisList.length)}</span> dari <span class="font-semibold text-ink-900">${barisList.length}</span> siswa`;
        }

        const btnContainer = document.getElementById('tombol-paginasi-absensi');
        if (btnContainer) {
            let html = '';
            html += `<button type="button" onclick="renderAbsensiPage(${halSekarang - 1})" class="btn btn-secondary btn-sm py-1 px-2.5 ${halSekarang === 1 ? 'opacity-40 cursor-not-allowed' : ''}" ${halSekarang === 1 ? 'disabled' : ''}>‹</button>`;
            for (let i = 1; i <= totalHal; i++) {
                if (i === halSekarang) {
                    html += `<button type="button" class="btn btn-primary btn-sm py-1 px-2.5">${i}</button>`;
                } else {
                    html += `<button type="button" onclick="renderAbsensiPage(${i})" class="btn btn-secondary btn-sm py-1 px-2.5">${i}</button>`;
                }
            }
            html += `<button type="button" onclick="renderAbsensiPage(${halSekarang + 1})" class="btn btn-secondary btn-sm py-1 px-2.5 ${halSekarang === totalHal ? 'opacity-40 cursor-not-allowed' : ''}" ${halSekarang === totalHal ? 'disabled' : ''}>›</button>`;
            btnContainer.innerHTML = html;
        }
    }

    if (barisList.length > 0) {
        renderAbsensiPage(1);
    }

    function isiSemua(status) {
        document.querySelectorAll('.status-pilih').forEach((s) => { s.value = status; });
    }

    document.addEventListener('click', function (e) {
        const wrapper = document.getElementById('isi-semua-wrapper');
        const dropdown = document.getElementById('dropdown-isi-semua');
        if (wrapper && dropdown && !wrapper.contains(e.target)) {
            dropdown.classList.add('hidden');
        }
    });

    function konfirmasiAbsensi(form) {
        const selects = [...form.querySelectorAll('.status-pilih')];
        const kosong = selects.filter((s) => !s.value);
        if (kosong.length) {
            return confirm(`${kosong.length} siswa belum diisi statusnya. Tetap simpan?`);
        }
        return true;
    }
    </script>
@endpush