<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Siswa extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'siswa';

    protected $primaryKey = 'id_siswa';

    protected $fillable = ['nama_lengkap', 'nis', 'id_rombel', 'rayon', 'jk', 'status', 'password_hash', 'foto_profile', 'remember_token'];

    protected $hidden = ['password_hash', 'remember_token'];

    protected function casts(): array
    {
        return ['password_hash' => 'hashed'];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class, 'id_rombel', 'id_rombel');
    }

    public function hasilUjian(): HasMany
    {
        return $this->hasMany(HasilUjian::class, 'id_siswa', 'id_siswa');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'id_siswa', 'id_siswa');
    }

    public function nilaiSiswa(): HasMany
    {
        return $this->hasMany(NilaiSiswa::class, 'id_siswa', 'id_siswa');
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }

    /** Rata-rata seluruh nilai ujian yang sudah dinilai. */
    public function rataRata(): float
    {
        return round((float) $this->hasilUjian()->avg('nilai'), 2);
    }
}