<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HasilUjian extends Model
{
    use SoftDeletes;
    protected $table = 'hasil_ujian';

    protected $primaryKey = 'id_hasil_ujian';

    protected $fillable = ['id_siswa', 'id_ujian', 'jawaban', 'nilai', 'status_kkm', 'ragu', 'mulai', 'selesai'];

    protected function casts(): array
    {
        return [
            'jawaban' => 'array',
            'ragu' => 'boolean',
            'mulai' => 'datetime',
            'selesai' => 'datetime',
            'nilai' => 'decimal:2',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'id_ujian', 'id_ujian')->withTrashed();
    }
}