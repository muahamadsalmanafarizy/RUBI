@extends('layouts.app')

@section('judul', 'Soal Ujian')
@section('halaman', 'Kelola Soal')
@section('subjudul', $ujian->nama . ' · Kelas ' . ($ujian->kelas ?? $ujian->rombel?->kelas))
@section('aksi-halaman')
    <a href="{{ route('guru.ujian.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
@endsection

@section('konten')
    @php $total = (float) $totalBobot; @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-krem-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center gap-2 text-sm text-ink-700">
            <span class="font-semibold text-ink-900">Total Nilai Bobot: {{ $total }}</span>
            @if ($total == 100)
                <span class="badge-green">Sesuai Skala 100</span>
            @elseif ($soal->isEmpty())
                <span class="badge-grey">Belum Ada Soal</span>
            @else
                <span class="badge-yellow">Target 100 Poin</span>
            @endif
        </div>
        <div class="text-sm text-ink-600">
            Durasi {{ $ujian->durasi_menit }} menit · KKM {{ (float) $ujian->kkm }}
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1fr_420px]">
        <!-- List Soal -->
        <x-card judul="Daftar Soal Ujian" :jumlah="$soal->count()">
            @if ($soal->isEmpty())
                <p class="py-10 text-center text-sm text-ink-500">Belum ada soal. Buat soal secara manual lewat panel di samping.</p>
            @else
                <div class="space-y-4">
                    @foreach ($soal as $s)
                        <div class="rounded-xl border border-krem-200 p-4 bg-white shadow-sm space-y-2">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="badge-yellow uppercase text-[10px] font-bold">
                                            {{ str_replace('_', ' ', $s->tipe ?? 'pg') }}
                                        </span>
                                        <span class="badge-grey text-[10px] font-semibold">{{ (float) $s->bobot }} poin</span>
                                    </div>
                                    <p class="text-sm font-semibold text-ink-900">
                                        <span class="text-rubi-600 font-bold">{{ $loop->iteration }}.</span> {{ $s->pertanyaan }}
                                    </p>

                                    <!-- Render Tipe Soal -->
                                    @if (($s->tipe ?? 'pg') === 'pg')
                                        <div class="mt-2 grid gap-1 text-xs sm:grid-cols-2">
                                            @foreach ($s->opsi as $k => $teks)
                                                <div class="flex gap-1.5 {{ (string)$k === (string)$s->kunci_jawaban ? 'font-bold text-emerald-700' : 'text-ink-700' }}">
                                                    <span>{{ $k }}.</span>
                                                    <span class="truncate">{{ $teks }}</span>
                                                    @if ((string)$k === (string)$s->kunci_jawaban)<span>✓</span>@endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @elseif ($s->tipe === 'menjodohkan')
                                        <div class="mt-2 space-y-1 text-xs text-ink-700 bg-krem-50 p-2.5 rounded-lg border border-krem-200">
                                            <p class="font-bold text-ink-900">Pasangan Jawaban Benar:</p>
                                            @if (is_array($s->kunci_jawaban))
                                                @foreach ($s->kunci_jawaban as $kiri => $kanan)
                                                    <div class="flex justify-between border-b border-krem-200/50 py-0.5">
                                                        <span>📌 {{ $kiri }}</span>
                                                        <span class="font-semibold text-emerald-700">➡️ {{ $kanan }}</span>
                                                    </div>
                                                @endforeach
                                            @endif
                                        </div>
                                    @elseif ($s->tipe === 'benar_salah')
                                        <div class="mt-2 space-y-1 text-xs text-ink-700 bg-krem-50 p-2.5 rounded-lg border border-krem-200">
                                            <p class="font-bold text-ink-900">Pernyataan & Kunci:</p>
                                            @if (is_array($s->kunci_jawaban))
                                                @foreach ($s->kunci_jawaban as $pText => $status)
                                                    <div class="flex justify-between border-b border-krem-200/50 py-0.5">
                                                        <span>• {{ $pText }}</span>
                                                        <span class="font-bold {{ $status === 'Benar' ? 'text-emerald-700' : 'text-rubi-700' }}">{{ $status }}</span>
                                                    </div>
                                                @endforeach
                                            @endif
                                        </div>
                                    @elseif ($s->tipe === 'esai')
                                        <div class="mt-2 text-xs text-ink-700 bg-krem-50 p-2.5 rounded-lg border border-krem-200">
                                            <p class="font-bold text-ink-900">Kunci Jawaban / Kata Kunci:</p>
                                            <p class="italic text-emerald-800">{{ is_string($s->kunci_jawaban) ? $s->kunci_jawaban : json_encode($s->kunci_jawaban) }}</p>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <form method="POST" action="{{ route('guru.soal.hapus', $s) }}"
                                          onsubmit="return confirm('Hapus soal ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        <!-- Form Tambah Soal Manual -->
        <x-card judul="Buat Soal Manual" keterangan="Pilih jenis soal & tentukan bobot serta jawaban benar">
            <form method="POST" action="{{ route('guru.soal.simpan', $ujian) }}" class="space-y-4" id="form-soal">
                @csrf

                <div>
                    <label class="label" for="tipe_soal">Jenis Soal <span class="text-rubi-600">*</span></label>
                    <select class="input" name="tipe" id="tipe_soal" onchange="switchTipeSoal(this.value)">
                        <option value="pg">Pilihan Ganda (PG)</option>
                        <option value="esai">Esai / Isian Singkat</option>
                    </select>
                </div>

                <div>
                    <label class="label" for="pertanyaan">Teks Pertanyaan / Soal <span class="text-rubi-600">*</span></label>
                    <textarea class="input" name="pertanyaan" id="pertanyaan" rows="3"
                              placeholder="Tuliskan isi soal di sini..." required>{{ old('pertanyaan') }}</textarea>
                </div>

                <div>
                    <label class="label" for="bobot">Bobot Nilai Soal (Poin) <span class="text-rubi-600">*</span></label>
                    <input class="input" type="number" step="0.5" min="0.5" name="bobot" id="bobot" value="{{ old('bobot', 10) }}" required>
                </div>

                <!-- Fields Pilihan Ganda -->
                <div id="section-pg" class="space-y-3 border-t border-krem-200 pt-3">
                    <p class="text-xs font-bold text-ink-900">Opsi Pilihan Ganda:</p>
                    <x-input name="a" label="Opsi A" placeholder="Pilihan A" />
                    <x-input name="b" label="Opsi B" placeholder="Pilihan B" />
                    <x-input name="c" label="Opsi C" placeholder="Pilihan C" />
                    <x-input name="d" label="Opsi D" placeholder="Pilihan D" />

                    <div>
                        <label class="label" for="kunci">Kunci Jawaban Benar</label>
                        <select class="input" name="kunci" id="kunci">
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                        </select>
                    </div>
                </div>

                <!-- Fields Esai -->
                <div id="section-esai" class="hidden space-y-3 border-t border-krem-200 pt-3">
                    <div>
                        <label class="label" for="kunci_esai">Kunci Jawaban / Kata Kunci Penilaian</label>
                        <textarea class="input" name="kunci_esai" id="kunci_esai" rows="2" placeholder="Tuliskan kunci jawaban ideal atau kata kunci jawaban benar..."></textarea>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-full py-3">Simpan Soal</button>
            </form>
        </x-card>
    </div>
@endsection

@push('script')
    <script>
    function switchTipeSoal(tipe) {
        ['pg', 'esai'].forEach((t) => {
            const el = document.getElementById('section-' + t);
            if (el) {
                if (t === tipe) {
                    el.classList.remove('hidden');
                } else {
                    el.classList.add('hidden');
                }
            }
        });
    }
    </script>
@endpush