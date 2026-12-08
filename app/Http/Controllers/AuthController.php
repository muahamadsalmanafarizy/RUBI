<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Services\UserSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Login sesuai stories #1: nama lengkap (siswa) atau email (guru) + password.
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string'],
            'password' => ['required', 'string'],
            'role' => ['nullable', 'in:siswa,guru'],
        ]);

        $role = $data['role'] ?? 'siswa';
        $namaInput = trim($data['nama']);
        $passwordInput = trim($data['password']);

        if ($role === 'guru') {
            $guru = Guru::where('email', $namaInput)
                ->orWhere('nama', $namaInput)
                ->first();

            if ($guru && Hash::check($passwordInput, $guru->password_hash)) {
                Auth::guard('siswa')->logout();
                Auth::guard('guru')->login($guru);
                $request->session()->regenerate();
                return redirect()->intended(route('guru.dashboard'));
            }

            throw ValidationException::withMessages(['nama' => 'Email atau Password guru salah.']);
        }

        // Role siswa: hanya boleh login dengan akun siswa (NIS atau nama lengkap)
        $siswa = Siswa::where('nis', $namaInput)
            ->orWhere('nama_lengkap', $namaInput)
            ->first();

        if ($siswa && $siswa->password_hash && Hash::check($passwordInput, $siswa->password_hash)) {
            if (! $siswa->isAktif()) {
                throw ValidationException::withMessages([
                    'nama' => 'Akun masih menunggu persetujuan guru.',
                ]);
            }
            Auth::guard('guru')->logout();
            Auth::guard('siswa')->login($siswa);
            $request->session()->regenerate();
            return redirect()->intended(route('siswa.dashboard'));
        }

        throw ValidationException::withMessages(['nama' => 'Nama/NIS atau Password siswa salah.']);
    }

    public function showRegister()
    {
        return view('auth.register', [
            'rombelList' => Rombel::orderBy('nama')->get(),
        ]);
    }

    /**
     * Registrasi mandiri sesuai flow chart: nama + NIS dicocokkan dengan data
     * rombel. Data yang sudah ada di impor rombel -> langsung AKTIF.
     * NIS tidak terdaftar -> akun dibuat berstatus MENUNGGU persetujuan guru.
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'nis' => ['required', 'string', 'max:20'],
            'id_rombel' => ['required', 'exists:rombel,id_rombel'],
            'rayon' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        // Baris hasil import rombel yang belum punya akun.
        $sudahImport = Siswa::where('nis', $data['nis'])->whereNull('password_hash')->first();

        if ($sudahImport) {
            $sudahImport->update([
                'nama_lengkap' => $data['nama_lengkap'],
                'id_rombel' => $data['id_rombel'],
                'rayon' => $data['rayon'],
                'password_hash' => $data['password'],
                'status' => 'aktif', // data cocok dengan rombel -> langsung aktif
            ]);

            UserSyncService::syncSiswa($sudahImport, $data['password']);

            return redirect()->route('login')->with('sukses', 'Data Anda terdaftar di rombel. Akun sudah aktif, silakan masuk.');
        }

        // Sudah punya akun aktif/ditolak sebelumnya.
        if (Siswa::where('nis', $data['nis'])->whereNotNull('password_hash')->exists()) {
            throw ValidationException::withMessages([
                'nis' => 'NIS sudah terdaftar. Silakan masuk atau hubungi guru.',
            ]);
        }

        $siswa = Siswa::create([
            'nama_lengkap' => $data['nama_lengkap'],
            'nis' => $data['nis'],
            'id_rombel' => $data['id_rombel'],
            'rayon' => $data['rayon'],
            'status' => 'menunggu',
            'password_hash' => $data['password'],
        ]);

        UserSyncService::syncSiswa($siswa, $data['password']);

        return redirect()->route('login')->with('sukses', 'Registrasi terkirim. Akun menunggu persetujuan guru.');
    }

    public function logout(Request $request)
    {
        Auth::guard('siswa')->logout();
        Auth::guard('guru')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}