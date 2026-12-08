<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->string('rayon', 100)->nullable()->after('id_rombel');
            $table->string('foto_profile', 255)->nullable()->after('password_hash');
        });

        Schema::table('guru', function (Blueprint $table) {
            $table->string('rayon', 100)->nullable()->after('email');
            $table->string('foto_profile', 255)->nullable()->after('password_hash');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nis', 50)->nullable()->after('email');
            $table->string('rombel', 50)->nullable()->after('nis');
            $table->string('rayon', 100)->nullable()->after('rombel');
            $table->string('role', 20)->default('siswa')->after('rayon');
            $table->string('foto_profile', 255)->nullable()->after('role');
        });

        Schema::table('soal', function (Blueprint $table) {
            $table->string('tipe', 30)->default('pg')->after('id_soal'); // pg, menjodohkan, benar_salah, esai
        });

        Schema::create('nilai_siswa', function (Blueprint $table) {
            $table->id('id_nilai');
            $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa')->cascadeOnDelete();
            $table->string('jenis_nilai', 100);
            $table->decimal('nilai', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['id_siswa', 'jenis_nilai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_siswa');

        Schema::table('soal', function (Blueprint $table) {
            $table->dropColumn('tipe');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nis', 'rombel', 'rayon', 'role', 'foto_profile']);
        });

        Schema::table('guru', function (Blueprint $table) {
            $table->dropColumn(['rayon', 'foto_profile']);
        });

        Schema::table('siswa', function (Blueprint $table) {
            $table->dropColumn(['rayon', 'foto_profile']);
        });
    }
};
