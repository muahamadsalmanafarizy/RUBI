<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Materi extends Model
{
    protected $table = 'materi';

    protected $primaryKey = 'id_materi';

    protected $fillable = ['kelas', 'judul', 'jenis', 'mapel', 'deskripsi', 'file_path', 'id_guru'];

    protected function casts(): array
    {
        return [];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'id_materi', 'id_materi');
    }
}