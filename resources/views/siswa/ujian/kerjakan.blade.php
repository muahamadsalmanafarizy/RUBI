@extends('layouts.app')

@section('judul', $ujian->nama)
@section('halaman', $ujian->nama)
@section('subjudul', $ujian->soal->count() . ' soal · ' . $ujian->durasi_menit . ' menit · KKM ' . (float) $ujian->kkm)

@section('konten')
    <form id="form-ujian" method="POST" action="{{ route('siswa.ujian.kumpulkan', $ujian) }}" data-draft-url="{{ route('siswa.ujian.draft', $ujian) }}">
        @csrf
        <input type="hidden" name="auto_submit" id="auto_submit" value="0">
        <input type="hidden" name="_ragu" id="field-ragu" value="{{ ! empty($hasil?->ragu) ? '1' : '0' }}">

        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-rubi-600 p-4 text-white shadow-sm">
            <div>
                <p class="text-xs font-medium text-rubi-100">Waktu tersisa</p>
                <p id="timer" class="font-mono text-3xl font-bold tabular-nums">{{ gmdate('H:i:s', $sisaDetik) }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs font-medium text-rubi-100">Total Soal</p>
                <p id="terjawab" class="text-3xl font-bold tabular-nums">{{ $soal->count() }} Soal</p>
            </div>
            <button type="submit" id="tombol-kumpulkan"
                    class="btn bg-white px-6 py-2.5 text-rubi-700 hover:bg-rubi-50 font-bold">
                Selesaikan &amp; Kumpulkan
            </button>
        </div>

        <div class="grid gap-5 lg:grid-cols-[1fr_240px]">
            <div class="space-y-4">
                @foreach ($soal as $s)
                    @php
                        $tersimpan = $hasil?->jawaban[$s->id_soal] ?? null;
                        $jawabSaya = is_array($tersimpan) ? ($tersimpan['jawab'] ?? null) : $tersimpan;
                        $tipe = $s->tipe ?? 'pg';
                    @endphp
                    <div class="card-pad" data-soal="{{ $s->id_soal }}">
                        <div class="flex items-start gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rubi-50 text-sm font-bold text-rubi-700">
                                {{ $loop->iteration }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="badge-yellow uppercase text-[10px] font-bold">
                                        {{ str_replace('_', ' ', $tipe) }}
                                    </span>
                                    <span class="text-xs text-ink-500 font-medium">Bobot {{ (float) $s->bobot }} poin</span>
                                </div>

                                <p class="text-sm font-semibold text-ink-900">{{ $s->pertanyaan }}</p>

                                @if ($tipe === 'pg')
                                    <div class="mt-4 space-y-2">
                                        @foreach ($s->opsi as $key => $teks)
                                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-krem-200 p-3 transition hover:border-rubi-200 hover:bg-rubi-50/40 has-checked:border-rubi-400 has-checked:bg-rubi-50">
                                                <input type="radio" name="jawaban[{{ $s->id_soal }}]" value="{{ $key }}"
                                                       class="mt-0.5 h-4 w-4 shrink-0 border-krem-300 text-rubi-600 focus:ring-rubi-300"
                                                       data-soal="{{ $s->id_soal }}"
                                                       @checked((string) $jawabSaya === (string) $key)>
                                                <span class="text-sm text-ink-900">
                                                    <span class="font-bold text-rubi-700">{{ $key }}.</span> {{ $teks }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                @elseif ($tipe === 'menjodohkan')
                                    @php
                                        $kiriItems = $s->opsi['kiri'] ?? [];
                                        $kananItems = $s->opsi['kanan'] ?? [];
                                    @endphp
                                    <div class="mt-4 space-y-3 bg-krem-50 p-4 rounded-xl border border-krem-200">
                                        <p class="text-xs font-bold text-ink-800">Cocokkan item di sebelah kiri dengan pilihan sebelah kanan:</p>
                                        @foreach ($kiriItems as $kiriVal)
                                            @php $valSaved = is_array($jawabSaya) ? ($jawabSaya[$kiriVal] ?? '') : ''; @endphp
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-krem-200/60 pb-2">
                                                <span class="text-sm font-semibold text-ink-900">📌 {{ $kiriVal }}</span>
                                                <select name="jawaban[{{ $s->id_soal }}][{{ $kiriVal }}]" class="input sm:w-64 text-xs">
                                                    <option value="">— Pilih Pasangan —</option>
                                                    @foreach ($kananItems as $kananVal)
                                                        <option value="{{ $kananVal }}" @selected((string)$valSaved === (string)$kananVal)>{{ $kananVal }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif ($tipe === 'benar_salah')
                                    @php $pernyataans = is_array($s->opsi) ? $s->opsi : []; @endphp
                                    <div class="mt-4 space-y-3 bg-krem-50 p-4 rounded-xl border border-krem-200">
                                        <p class="text-xs font-bold text-ink-800">Tentukan apakah setiap pernyataan di bawah ini Benar atau Salah:</p>
                                        @foreach ($pernyataans as $pIdx => $pText)
                                            @php $valSaved = is_array($jawabSaya) ? ($jawabSaya[$pText] ?? '') : ''; @endphp
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-krem-200/60 pb-2">
                                                <span class="text-sm text-ink-900 font-medium">• {{ $pText }}</span>
                                                <div class="flex items-center gap-4 shrink-0">
                                                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer">
                                                        <input type="radio" name="jawaban[{{ $s->id_soal }}][{{ $pText }}]" value="Benar" @checked($valSaved === 'Benar') class="text-emerald-600 focus:ring-emerald-400"> Benar
                                                    </label>
                                                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer">
                                                        <input type="radio" name="jawaban[{{ $s->id_soal }}][{{ $pText }}]" value="Salah" @checked($valSaved === 'Salah') class="text-rubi-600 focus:ring-rubi-400"> Salah
                                                    </label>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif ($tipe === 'esai')
                                    <div class="mt-4">
                                        <textarea name="jawaban[{{ $s->id_soal }}]" rows="3" class="input text-sm" placeholder="Tuliskan jawaban singkat Anda di sini...">{{ is_string($jawabSaya) ? $jawabSaya : '' }}</textarea>
                                    </div>
                                @endif

                                <label class="mt-3 inline-flex items-center gap-2 text-xs font-medium text-ink-600">
                                    <input type="checkbox" class="rounded border-krem-300 text-amber-500 focus:ring-amber-300" data-ragu>
                                    Tandai ragu
                                </label>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="space-y-4">
                <x-card judul="Navigasi Soal" keterangan="Klik nomor untuk pindah ke soal tersebut">
                    <div class="grid grid-cols-4 gap-2">
                        @foreach ($soal as $s)
                            @php $terjawab = isset($hasil?->jawaban[$s->id_soal]); @endphp
                            <button type="button" onclick="fokusSoal({{ $s->id_soal }})"
                                    class="flex h-10 items-center justify-center rounded-lg border border-krem-200 text-sm font-semibold
                                    {{ $terjawab ? 'bg-rubi-600 text-white' : 'bg-white text-ink-800 hover:bg-krem-100' }}">
                                {{ $loop->iteration }}
                            </button>
                        @endforeach
                    </div>
                </x-card>

                <x-card judul="Petunjuk Pengerjaan">
                    <ul class="space-y-2 text-xs text-ink-700">
                        <li class="flex gap-2"><span class="font-bold text-rubi-600">•</span> Jawab setiap soal sesuai petunjuk per tipe soal.</li>
                        <li class="flex gap-2"><span class="font-bold text-rubi-600">•</span> Jawaban tersimpan otomatis saat Anda mengisi.</li>
                        <li class="flex gap-2"><span class="font-bold text-rubi-600">•</span> Waktu berjalan otomatis dari server.</li>
                    </ul>
                </x-card>
            </div>
        </div>
    </form>
@endsection

@push('script')
    <script>
    (function () {
        const form = document.getElementById('form-ujian');
        let sisa = parseInt(@json($sisaDetik), 10);
        const timer = document.getElementById('timer');

        const hitung = () => {
            const j = Math.floor(sisa / 3600);
            const m = Math.floor((sisa % 3600) / 60);
            const d = sisa % 60;
            const pad = (n) => String(n).padStart(2, '0');
            timer.textContent = `${pad(j)}:${pad(m)}:${pad(d)}`;
        };

        setInterval(() => {
            sisa -= 1;
            if (sisa <= 0) {
                sisa = 0;
                document.getElementById('auto_submit').value = '1';
                hitung();
                form.submit();
                return;
            }
            hitung();
        }, 1000);

        const simpanDraft = () => {
            const body = new FormData(form);
            body.delete('_token');
            body.delete('auto_submit');
            body.delete('_method');
            body.delete('_ragu');
            body.set('ragu[]', document.querySelectorAll('[data-ragu]:checked').length > 0 ? '1' : '0');
            fetch(form.dataset.draftUrl, {
                method: 'POST',
                body: body,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]')?.value || ''
                },
            }).catch(() => {});
        };

        form.addEventListener('change', () => {
            simpanDraft();
        });

        // Simpan juga saat mengetik esai (debounced)
        let debounceTimer;
        form.addEventListener('input', (e) => {
            if (e.target.tagName === 'TEXTAREA' || (e.target.tagName === 'INPUT' && e.target.type === 'text')) {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(simpanDraft, 800);
            }
        });

        window.fokusSoal = (id) => {
            const el = form.querySelector(`[data-soal="${id}"]`);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        };
    })();
    </script>
@endpush