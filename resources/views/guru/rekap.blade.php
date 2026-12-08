@extends('layouts.app')

@section('judul', 'Rekap Nilai')
@section('halaman', 'Rekapitulasi Nilai')
@section('subjudul', 'Rekapitulasi nilai, jenis nilai custom, dan kehadiran per rombel')
@section('aksi-halaman')
    <a href="{{ route('guru.rekap.export', request()->query()) }}" id="btn-export"
       class="btn {{ empty($baris) || $baris->isEmpty() ? 'btn-secondary opacity-50 pointer-events-none' : 'btn-primary' }} btn-sm">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4" />
        </svg>
        Export Rekap Excel
    </a>
@endsection

@section('konten')
    <x-card>
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="{{ $errors->has('id_rombel') ? 'input-error' : '' }} min-w-56 flex-1">
                <label class="label" for="id_rombel">Rombel <span class="text-rubi-600">*</span></label>
                <select class="input" name="id_rombel" id="id_rombel" required onchange="this.form.submit()">
                    <option value="">— Pilih rombel —</option>
                    @foreach ($rombelList as $r)
                        <option value="{{ $r->id_rombel }}" @selected($rombel?->id_rombel == $r->id_rombel)>
                            {{ $r->nama }} · Kelas {{ $r->kelas }}
                        </option>
                    @endforeach
                </select>
                @error('id_rombel')<p class="mt-1.5 text-xs font-medium text-rubi-600">{{ $message }}</p>@enderror
            </div>

            <div class="w-64">
                <label class="label" for="q">Cari Nama / NIS / Rayon</label>
                <input class="input" type="search" name="q" id="q" value="{{ $q }}" placeholder="Opsional">
            </div>

            <button type="submit" class="btn btn-primary">Tampilkan Rekap</button>
        </form>
    </x-card>

    @if ($rombel)
        <x-card class="mt-6" judul="Rekap Nilai {{ $rombel->nama }}"
                :keterangan="($totalSiswa ?? $baris->total()) . ' siswa · Rata-rata kelas ' . number_format($rataRataKelas ?? 0, 2)">
            
            <div class="mb-4 flex flex-wrap justify-between items-center gap-3">
                <p class="text-xs text-ink-600">
                    Format tabel mirip Excel: Menampilkan NIS, Nama, Rayon, Nilai Ujian (termasuk Google Form), dan Nilai Tambahan.
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="document.getElementById('modal-import-gform').classList.remove('hidden')" class="btn btn-secondary btn-sm">
                        Impor Nilai Spreadsheet / GForm
                    </button>
                    <button type="button" onclick="document.getElementById('modal-tambah-nilai').classList.remove('hidden')" class="btn btn-secondary btn-sm">
                        + Tambah / Input Jenis Nilai
                    </button>
                    @if (! $baris->isEmpty())
                        <a href="{{ route('guru.rekap.export', request()->query()) }}" class="btn btn-primary btn-sm">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4" />
                            </svg>
                            Export Excel (.xlsx)
                        </a>
                    @endif
                </div>
            </div>

            @if ($baris->isEmpty())
                <p class="py-10 text-center text-sm text-ink-500">
                    Tidak ada siswa aktif pada rombel ini.
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                        <tr>
                            <th class="w-10">#</th>
                            <th>Nama Lengkap</th>
                            <th>NIS</th>
                            <th>Rayon</th>
                            @foreach ($ujianList as $u)
                                <th class="text-center bg-rubi-50/50">
                                    {{ $u->nama }}
                                    @if ($u->isGform())
                                        <span class="ml-1 rounded bg-emerald-100 px-1 py-0.5 text-[10px] font-bold text-emerald-700">GForm</span>
                                    @endif
                                </th>
                            @endforeach
                            @foreach ($jenisNilaiList as $j)
                                <th class="text-center bg-amber-50/50">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <span>{{ $j }}</span>
                                        <form method="POST" action="{{ route('guru.rekap.hapus-nilai') }}" class="inline"
                                              onsubmit="return confirm('Hapus kategori nilai \'{{ addslashes($j) }}\' beserta seluruh nilainya untuk rombel ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="id_rombel" value="{{ $rombel->id_rombel }}">
                                            <input type="hidden" name="jenis_nilai" value="{{ $j }}">
                                            <button type="submit"
                                                    title="Hapus kategori nilai {{ $j }}"
                                                    aria-label="Hapus kategori nilai {{ $j }}"
                                                    class="rounded p-0.5 text-rubi-600 hover:bg-rubi-100 hover:text-rubi-800 transition cursor-pointer">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </th>
                            @endforeach
                            <th class="text-right">Rata-rata</th>
                            <th class="text-center">Hadir</th>
                            <th class="text-center">Izin</th>
                            <th class="text-center">Sakit</th>
                            <th class="text-center">Alpa</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($baris as $i => $b)
                            <tr>
                                <td class="text-ink-500">{{ $baris->firstItem() ? $baris->firstItem() + $i : $loop->iteration }}</td>
                                <td class="font-medium text-ink-900">{{ $b->nama_lengkap }}</td>
                                <td class="text-ink-600">{{ $b->nis }}</td>
                                <td class="text-ink-600 font-medium">{{ $b->rayon ?? '-' }}</td>

                                @foreach ($ujianList as $u)
                                    @php $sc = $b->ujian_scores[$u->id_ujian]->nilai ?? null; @endphp
                                    <td class="text-center bg-rubi-50/20 font-semibold">
                                        {{ $sc !== null ? ($sc == floor($sc) ? (int)$sc : number_format($sc, 1)) : '—' }}
                                    </td>
                                @endforeach

                                @foreach ($jenisNilaiList as $j)
                                    @php $sc = $b->nilai_tambahan[$j]->nilai ?? null; @endphp
                                    <td class="text-center bg-amber-50/20 font-semibold cursor-pointer hover:bg-amber-100/50 transition"
                                        title="Klik untuk update nilai {{ $b->nama_lengkap }} ({{ $j }})"
                                        data-id-siswa="{{ $b->id_siswa }}"
                                        data-nama="{{ $b->nama_lengkap }}"
                                        data-jenis="{{ $j }}"
                                        data-nilai="{{ $sc !== null ? (float) $sc : '' }}"
                                        onclick="bukaModalEditNilai(this)">
                                        {{ $sc !== null ? ($sc == floor($sc) ? (int)$sc : number_format($sc, 1)) : '—' }}
                                    </td>
                                @endforeach

                                <td class="text-right font-bold text-rubi-700">
                                    {{ $b->rata_rata !== null ? ($b->rata_rata == floor($b->rata_rata) ? (int)$b->rata_rata : number_format($b->rata_rata, 2)) : '—' }}
                                </td>
                                <td class="text-center text-emerald-700">{{ $b->hadir }}</td>
                                <td class="text-center text-amber-700">{{ $b->izin }}</td>
                                <td class="text-center text-amber-700">{{ $b->sakit }}</td>
                                <td class="text-center text-rubi-700">{{ $b->alpa }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($baris->hasPages())
                    <div class="mt-4">
                        {{ $baris->links() }}
                    </div>
                @endif
            @endif
        </x-card>

        <!-- Modal Input Jenis Nilai (Mirip Akses Excel) -->
        <div id="modal-tambah-nilai" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-krem-200 pb-3">
                    <h3 class="text-lg font-bold text-ink-900">Tambah / Input Jenis Nilai Custom</h3>
                    <button type="button" onclick="document.getElementById('modal-tambah-nilai').classList.add('hidden')" class="text-ink-500 hover:text-ink-900">✕</button>
                </div>

                <form method="POST" action="{{ route('guru.rekap.tambah-nilai') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="id_rombel" value="{{ $rombel->id_rombel }}">

                    <div>
                        <label class="label" for="jenis_nilai">Nama Jenis Nilai (Contoh: Tugas 1, UTS, UAS, Praktikum)</label>
                        <input class="input" type="text" name="jenis_nilai" id="jenis_nilai" placeholder="Ketik nama jenis nilai" required>
                        @if ($jenisNilaiList->isNotEmpty())
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] text-ink-500">Kolom sudah ada:</span>
                                @foreach ($jenisNilaiList as $j)
                                    <button type="button"
                                            onclick="document.getElementById('jenis_nilai').value = this.dataset.jenis"
                                            data-jenis="{{ $j }}"
                                            class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-medium text-amber-800 hover:bg-amber-100 transition cursor-pointer">
                                        {{ $j }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <p class="text-xs font-semibold text-ink-700">Isi Nilai Siswa (Skala 0 - 100):</p>

                    <div class="max-h-60 overflow-y-auto space-y-2 pr-2">
                        @foreach (($semuaSiswa ?? $baris) as $b)
                            <div class="flex items-center justify-between gap-4 border-b border-krem-100 py-1.5 text-xs">
                                <span class="font-medium text-ink-900 min-w-0 truncate">{{ $b->nama_lengkap }} ({{ $b->nis }})</span>
                                <input type="number" step="0.1" min="0" max="100" name="nilai[{{ $b->id_siswa }}]" class="input w-28 text-right py-1" placeholder="Nilai">
                            </div>
                        @endforeach
                    </div>

                    <div class="flex justify-end gap-2 border-t border-krem-200 pt-3">
                        <button type="button" onclick="document.getElementById('modal-tambah-nilai').classList.add('hidden')" class="btn btn-secondary btn-sm">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Nilai</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Impor Nilai dari Spreadsheet / Google Form -->
        <div id="modal-import-gform" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-krem-200 pb-3">
                    <h3 class="text-lg font-bold text-ink-900">Impor Nilai dari Spreadsheet / GForm</h3>
                    <button type="button" onclick="document.getElementById('modal-import-gform').classList.add('hidden')" class="text-ink-500 hover:text-ink-900">✕</button>
                </div>

                <form method="POST" action="{{ route('guru.rekap.import-gform') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="id_rombel" value="{{ $rombel->id_rombel }}">

                    @php
                        $defaultTargetMode = $ujianList->isNotEmpty()
                            ? 'ujian'
                            : ($jenisNilaiList->isNotEmpty() ? 'custom_existing' : 'custom_new');
                    @endphp
                    <input type="hidden" name="target_type" id="target_type" value="{{ $defaultTargetMode === 'ujian' ? 'ujian' : 'custom' }}">

                    <div>
                        <label class="label" for="target_type_ui">Simpan Nilai Ke</label>
                        <select class="input" id="target_type_ui" onchange="toggleTargetImport(this.value)">
                            @if ($ujianList->isNotEmpty())
                                <option value="ujian" @selected($defaultTargetMode === 'ujian')>Kolom Ujian (CBT / Google Form)</option>
                            @endif
                            @if ($jenisNilaiList->isNotEmpty())
                                <option value="custom_existing" @selected($defaultTargetMode === 'custom_existing')>
                                    Kolom Nilai Custom yang Sudah Ada ({{ $jenisNilaiList->implode(', ') }})
                                </option>
                            @endif
                            <option value="custom_new" @selected($defaultTargetMode === 'custom_new')>Kolom Jenis Nilai Custom Baru</option>
                        </select>
                        @if ($jenisNilaiList->isNotEmpty())
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] text-ink-500">Kolom nilai sudah ada:</span>
                                @foreach ($jenisNilaiList as $j)
                                    <button type="button"
                                            data-jenis="{{ $j }}"
                                            onclick="pilihKolomCustomImport(this.dataset.jenis)"
                                            class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-medium text-amber-800 hover:bg-amber-100 transition cursor-pointer">
                                        {{ $j }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div id="wrap-target-ujian" class="{{ $defaultTargetMode !== 'ujian' ? 'hidden' : '' }}">
                        <label class="label" for="import_id_ujian">Pilih Ujian</label>
                        <select class="input" name="id_ujian" id="import_id_ujian">
                            <option value="">— Pilih ujian —</option>
                            @foreach ($ujianList as $u)
                                <option value="{{ $u->id_ujian }}">
                                    {{ $u->nama }} {{ $u->isGform() ? '(GForm)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if ($jenisNilaiList->isNotEmpty())
                        <div id="wrap-target-custom-existing" class="{{ $defaultTargetMode !== 'custom_existing' ? 'hidden' : '' }}">
                            <label class="label" for="import_jenis_nilai_existing">Pilih Kolom Nilai yang Sudah Ada</label>
                            <select class="input" id="import_jenis_nilai_existing" onchange="sinkronJenisNilaiExisting(this.value)">
                                @foreach ($jenisNilaiList as $j)
                                    <option value="{{ $j }}">{{ $j }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div id="wrap-target-custom" class="{{ $defaultTargetMode !== 'custom_new' ? 'hidden' : '' }}">
                        <label class="label" for="import_jenis_nilai">Nama Kolom Nilai Baru</label>
                        <input class="input" type="text" name="jenis_nilai" id="import_jenis_nilai"
                               value="{{ $defaultTargetMode === 'custom_existing' ? $jenisNilaiList->first() : '' }}"
                               placeholder="Contoh: Kuis GForm Bab 1">
                    </div>

                    <div class="rounded-xl border border-krem-200 bg-krem-50/70 p-4 space-y-3">
                        <p class="text-xs font-semibold text-ink-800">Pilih Salah Satu Sumber Data:</p>

                        <div>
                            <label class="label" for="import_file">1. Upload File CSV / Excel (.csv, .xlsx, .xls)</label>
                            <input class="input" type="file" name="file" id="import_file" accept=".csv,.xlsx,.xls">
                        </div>

                        <div class="text-center text-[11px] font-semibold text-ink-500">— ATAU —</div>

                        <div>
                            <label class="label" for="import_sheet_url">2. Link Google Spreadsheet (Publik / Anyone with link)</label>
                            <input class="input" type="url" name="sheet_url" id="import_sheet_url"
                                   placeholder="https://docs.google.com/spreadsheets/d/.../edit">
                        </div>
                    </div>

                    <p class="text-[11px] text-ink-600">
                        Kolom otomatis dideteksi: <code>NIS</code> / <code>Email</code> / <code>Nama Lengkap</code> dan <code>Score</code> / <code>Nilai</code> (mendukung format <code>17 / 20</code> maupun <code>85,5</code>).
                    </p>

                    <div class="flex justify-end gap-2 border-t border-krem-200 pt-3">
                        <button type="button" onclick="document.getElementById('modal-import-gform').classList.add('hidden')" class="btn btn-secondary btn-sm">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Impor ke Rekap Nilai</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Nilai Siswa di Kategori Nilai Custom -->
        <div id="modal-edit-nilai" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-krem-200 pb-3">
                    <h3 class="text-lg font-bold text-ink-900">Edit Nilai Siswa</h3>
                    <button type="button" onclick="tutupModalEditNilai()" class="text-ink-500 hover:text-ink-900">✕</button>
                </div>

                <div class="space-y-2 text-sm">
                    <div>
                        <span class="font-medium text-ink-700">Nama Siswa:</span>
                        <p class="text-ink-900 font-semibold" id="modal-edit-nilai-nama-siswa"></p>
                    </div>
                    <div>
                        <span class="font-medium text-ink-700">Kategori Nilai:</span>
                        <p class="text-ink-900 font-semibold" id="modal-edit-nilai-jenis"></p>
                    </div>
                </div>

                <form method="POST" action="{{ route('guru.rekap.update-nilai') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="id_rombel" value="{{ $rombel->id_rombel }}">
                    <input type="hidden" name="id_siswa" id="modal-edit-nilai-id-siswa">
                    <input type="hidden" name="jenis_nilai" id="modal-edit-nilai-jenis-input">

                    <div>
                        <label class="label" for="modal-edit-nilai-input">Nilai Baru (0 - 100)</label>
                        <input class="input" type="number" step="0.01" min="0" max="100"
                               name="nilai" id="modal-edit-nilai-input" placeholder="0 - 100" required>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-krem-200 pt-3">
                        <button type="button" onclick="tutupModalEditNilai()" class="btn btn-secondary btn-sm">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Nilai</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        function toggleTargetImport(mode) {
            const targetTypeInput = document.getElementById('target_type');
            const wrapUjian = document.getElementById('wrap-target-ujian');
            const wrapExisting = document.getElementById('wrap-target-custom-existing');
            const wrapNew = document.getElementById('wrap-target-custom');
            const existingSelect = document.getElementById('import_jenis_nilai_existing');
            const jenisInput = document.getElementById('import_jenis_nilai');

            if (wrapUjian) wrapUjian.classList.toggle('hidden', mode !== 'ujian');
            if (wrapExisting) wrapExisting.classList.toggle('hidden', mode !== 'custom_existing');
            if (wrapNew) wrapNew.classList.toggle('hidden', mode !== 'custom_new');

            if (mode === 'ujian') {
                targetTypeInput.value = 'ujian';
            } else if (mode === 'custom_existing') {
                targetTypeInput.value = 'custom';
                if (existingSelect && jenisInput) {
                    jenisInput.value = existingSelect.value;
                }
            } else {
                targetTypeInput.value = 'custom';
                if (jenisInput && existingSelect && jenisInput.value === existingSelect.value) {
                    jenisInput.value = '';
                }
            }
        }

        function sinkronJenisNilaiExisting(val) {
            const jenisInput = document.getElementById('import_jenis_nilai');
            if (jenisInput) jenisInput.value = val;
        }

        function pilihKolomCustomImport(namaKolom) {
            const uiSelect = document.getElementById('target_type_ui');
            const existingSelect = document.getElementById('import_jenis_nilai_existing');
            const jenisInput = document.getElementById('import_jenis_nilai');
            if (uiSelect) {
                uiSelect.value = 'custom_existing';
            }
            if (existingSelect) {
                existingSelect.value = namaKolom;
            }
            toggleTargetImport('custom_existing');
            if (jenisInput) {
                jenisInput.value = namaKolom;
            }
        }

        function bukaModalEditNilai(el) {
            document.getElementById('modal-edit-nilai-id-siswa').value = el.dataset.idSiswa || '';
            document.getElementById('modal-edit-nilai-nama-siswa').textContent = el.dataset.nama || '';
            document.getElementById('modal-edit-nilai-jenis').textContent = el.dataset.jenis || '';
            document.getElementById('modal-edit-nilai-input').value = el.dataset.nilai ?? '';
            document.getElementById('modal-edit-nilai-jenis-input').value = el.dataset.jenis || '';
            document.getElementById('modal-edit-nilai').classList.remove('hidden');
        }

        function tutupModalEditNilai() {
            document.getElementById('modal-edit-nilai').classList.add('hidden');
        }
        </script>
    @endif
@endsection