<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Ujian extends Model
{
    use SoftDeletes;
    protected $table = 'ujian';

    protected $primaryKey = 'id_ujian';

    protected $fillable = [
        'nama',
        'mapel',
        'kelas',
        'id_rombel',
        'id_guru',
        'jadwal',
        'durasi_menit',
        'kkm',
        'aktif',
        'link_gform',
        'gform_sheet_url',
        'gform_token',
    ];

    protected static function booted(): void
    {
        static::saving(function (Ujian $ujian) {
            if ((! empty($ujian->link_gform) || ! empty($ujian->gform_sheet_url)) && empty($ujian->gform_token)) {
                $ujian->gform_token = Str::random(32);
            }
        });
    }

    public function isGform(): bool
    {
        return ! empty($this->link_gform);
    }

    protected function casts(): array
    {
        return [
            'jadwal' => 'datetime',
            'aktif' => 'boolean',
            'kkm' => 'decimal:2',
        ];
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class, 'id_rombel', 'id_rombel');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'id_ujian', 'id_ujian');
    }

    public function hasilUjian(): HasMany
    {
        return $this->hasMany(HasilUjian::class, 'id_ujian', 'id_ujian')->withTrashed();
    }

    public function totalBobot(): float
    {
        return (float) $this->soal()->sum('bobot');
    }

    /** Ujian sudah melewati waktu jadwal (sudah dimulai). */
    public function sudahDimulai(): bool
    {
        return now()->gte($this->jadwal);
    }

    /** Ujian sudah melewati waktu jadwal + durasi (sudah selesai). */
    public function sudahSelesai(): bool
    {
        return now()->gt($this->jadwal->copy()->addMinutes($this->durasi_menit));
    }
}