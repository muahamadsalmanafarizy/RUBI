<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('auth:reset-passwords {password=password123}', function ($password = 'password123') {
    $guru1 = \App\Models\Guru::find(1);
    if ($guru1) {
        $guru1->update([
            'nama' => 'Budi Santoso, S.Pd.',
            'email' => 'guru@rubi.id',
            'rayon' => 'Ciawi 1',
            'password_hash' => $password,
        ]);
        \App\Services\UserSyncService::syncGuru($guru1, $password);
    }

    \App\Models\Guru::updateOrCreate(
        ['email' => 'muhamadsalmanalfarizy2010@gmail.com'],
        [
            'nama' => 'Salman',
            'rayon' => 'Ciawi 5',
            'password_hash' => $password,
        ]
    );

    foreach (\App\Models\Guru::all() as $guru) {
        $guru->password_hash = $password;
        $guru->save();
        \App\Services\UserSyncService::syncGuru($guru, $password);
    }

    foreach (\App\Models\Siswa::all() as $siswa) {
        $siswa->password_hash = $password;
        $siswa->save();
        \App\Services\UserSyncService::syncSiswa($siswa, $password);
    }

    foreach (\App\Models\User::all() as $user) {
        $user->password = $password;
        $user->save();
    }

    $this->info("Semua akun guru & siswa berhasil direset ke password default: {$password}");
    $this->line("Akun Guru Footer: guru@rubi.id | Password: {$password}");
});

