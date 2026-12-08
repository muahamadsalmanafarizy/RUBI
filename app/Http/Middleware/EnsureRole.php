<?php

namespace App\Http\Middleware;

use App\Models\Siswa;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Menjamin pengguna terautentikasi pada guard yang sesuai dan role-nya cocok.
     * Nilai parameter: siswa | guru
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $guard = $role === 'guru' ? 'guru' : 'siswa';

        if (! Auth::guard($guard)->check()) {
            return redirect()->route('login')->withErrors([
                'nama' => $role === 'guru' ? 'Silakan masuk sebagai guru.' : 'Silakan masuk terlebih dahulu.',
            ]);
        }

        $user = Auth::guard($guard)->user();

        if ($user instanceof Siswa && ! $user->isAktif()) {
            Auth::guard('siswa')->logout();

            return redirect()->route('login')->withErrors([
                'nama' => 'Akun masih menunggu persetujuan guru.',
            ]);
        }

        return $next($request);
    }
}