<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Guru extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'guru';

    protected $primaryKey = 'id_guru';

    protected $fillable = ['nama', 'email', 'rayon', 'password_hash', 'foto_profile'];

    protected $hidden = ['password_hash', 'remember_token'];

    protected function casts(): array
    {
        return ['password_hash' => 'hashed'];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class, 'id_guru', 'id_guru');
    }

    public function materi(): HasMany
    {
        return $this->hasMany(Materi::class, 'id_guru', 'id_guru');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'id_guru', 'id_guru');
    }

    /** Ringkasan untuk dashboard panel guru. */
    public function ringkasan(): array
    {
        return [
            'rombel_aktif' => \App\Models\Rombel::whereHas('tahunAjaran', fn ($q) => $q->where('aktif', true))->count(),
            'siswa_total' => \App\Models\Siswa::where('status', 'aktif')->count(),
            'siswa_menunggu' => \App\Models\Siswa::where('status', 'menunggu')->count(),
            'ujian_aktif' => Ujian::where('aktif', true)->count(),
            'ujian_hari_ini' => Ujian::whereDate('jadwal', today())->count(),
            'soal_total' => Soal::count(),
            'materi_total' => \App\Models\Materi::count(),
        ];
    }
}