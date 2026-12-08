<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Autentikasi siswa butuh kredensial; kolom ini melengkapi ERD agar
        // siswa dapat login (password selalu di-hash, tidak pernah plaintext).
        Schema::table('siswa', function (Blueprint $table) {
            $table->string('password_hash', 255)->nullable()->after('status');
            $table->rememberToken();
        });
    }

    public function down(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->dropColumn(['password_hash', 'remember_token']);
        });
    }
};