<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Rombel extends Model
{
    use HasFactory;

    protected $table = 'rombel';

    protected $primaryKey = 'id_rombel';

    protected $fillable = ['nama', 'kelas', 'id_tahun_ajaran'];

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'id_tahun_ajaran', 'id_tahun_ajaran');
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'id_rombel', 'id_rombel');
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class, 'id_rombel', 'id_rombel');
    }
}