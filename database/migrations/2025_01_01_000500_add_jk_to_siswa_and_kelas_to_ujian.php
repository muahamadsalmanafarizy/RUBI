<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            if (! Schema::hasColumn('siswa', 'jk')) {
                $table->string('jk', 10)->nullable()->after('rayon');
            }
        });

        Schema::table('ujian', function (Blueprint $table) {
            // Kolom kelas memungkinkan ujian ditarget ke seluruh kelas
            // (bukan hanya rombel spesifik), tanpa harus memilih id_rombel.
            if (! Schema::hasColumn('ujian', 'kelas')) {
                $table->string('kelas', 10)->nullable()->after('mapel');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            if (Schema::hasColumn('ujian', 'kelas')) {
                $table->dropColumn('kelas');
            }
        });

        Schema::table('siswa', function (Blueprint $table) {
            if (Schema::hasColumn('siswa', 'jk')) {
                $table->dropColumn('jk');
            }
        });
    }
};
