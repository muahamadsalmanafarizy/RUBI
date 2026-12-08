<?php

namespace App\Services;

use App\Models\Guru;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSyncService
{
    /**
     * Sync data Siswa ke tabel `users`.
     */
    public static function syncSiswa(Siswa $siswa, ?string $rawPassword = null): User
    {
        $rombelNama = $siswa->rombel ? $siswa->rombel->nama : null;
        $email = $siswa->nis . '@siswa.rubi.id';

        $userData = [
            'name' => $siswa->nama_lengkap,
            'nis' => $siswa->nis,
            'rombel' => $rombelNama,
            'rayon' => $siswa->rayon,
            'role' => 'siswa',
            'foto_profile' => $siswa->foto_profile,
        ];

        if ($rawPassword) {
            $userData['password'] = Hash::make($rawPassword);
        } elseif ($siswa->password_hash) {
            $userData['password'] = $siswa->password_hash;
        } else {
            $userData['password'] = Hash::make('password123');
        }

        return User::updateOrCreate(
            ['email' => $email],
            $userData
        );
    }

    /**
     * Sync data Guru ke tabel `users`.
     */
    public static function syncGuru(Guru $guru, ?string $rawPassword = null): User
    {
        $userData = [
            'name' => $guru->nama,
            'nis' => null,
            'rombel' => null,
            'rayon' => $guru->rayon,
            'role' => 'guru',
            'foto_profile' => $guru->foto_profile,
        ];

        if ($rawPassword) {
            $userData['password'] = Hash::make($rawPassword);
        } elseif ($guru->password_hash) {
            $userData['password'] = $guru->password_hash;
        } else {
            $userData['password'] = Hash::make('password123');
        }

        return User::updateOrCreate(
            ['email' => $guru->email],
            $userData
        );
    }
}
