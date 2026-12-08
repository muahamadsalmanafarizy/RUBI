<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Soal extends Model
{
    protected $table = 'soal';

    protected $primaryKey = 'id_soal';

    protected $fillable = ['tipe', 'kelas', 'pertanyaan', 'opsi', 'kunci_jawaban', 'bobot', 'id_guru', 'id_materi', 'id_ujian'];

    protected function casts(): array
    {
        return [
            'opsi' => 'array',
            // kunci_jawaban sengaja TIDAK di-cast karena tipenya bervariasi:
            // - pg          → string  ("A", "B", "C", "D")
            // - menjodohkan → array   ({"kiri": "kanan", ...})
            // - benar_salah → array   ({"pernyataan": "Benar/Salah", ...})
            // - esai        → string  (teks kunci jawaban)
            // Parsing dilakukan oleh UjianService::nilai() per tipe soal.
            'bobot' => 'decimal:2',
        ];
    }

    /**
     * Kembalikan kunci_jawaban dalam tipe aslinya:
     * - string untuk pg dan esai
     * - array  untuk menjodohkan dan benar_salah
     */
    public function getKunciJawabanAttribute(mixed $value): mixed
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            // Bila berhasil decode sebagai array/object, kembalikan array
            if (is_array($decoded)) {
                return $decoded;
            }
            // String biasa (pg / esai)
            return $value;
        }

        return $value;
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'id_ujian', 'id_ujian');
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class, 'id_materi', 'id_materi');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
    }
}