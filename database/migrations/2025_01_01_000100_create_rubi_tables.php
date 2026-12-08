<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id('id_tahun_ajaran');
            $table->string('tahun', 20);
            $table->string('semester', 10);
            $table->boolean('aktif')->default(false);
            $table->timestamps();
        });

        Schema::create('rombel', function (Blueprint $table) {
            $table->id('id_rombel');
            $table->string('nama', 50);
            $table->string('kelas', 10);
            $table->foreignId('id_tahun_ajaran')->constrained('tahun_ajaran', 'id_tahun_ajaran')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('guru', function (Blueprint $table) {
            $table->id('id_guru');
            $table->string('nama', 100);
            $table->string('email', 100)->unique();
            $table->string('password_hash', 255);
            $table->timestamps();
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->id('id_siswa');
            $table->string('nama_lengkap', 100);
            $table->string('nis', 20)->unique();
            $table->foreignId('id_rombel')->constrained('rombel', 'id_rombel')->cascadeOnDelete();
            $table->string('status', 20)->default('aktif');
            $table->timestamps();
        });

        Schema::create('ujian', function (Blueprint $table) {
            $table->id('id_ujian');
            $table->string('nama', 150);
            $table->string('mapel', 100)->nullable();
            $table->foreignId('id_rombel')->constrained('rombel', 'id_rombel')->cascadeOnDelete();
            $table->foreignId('id_guru')->constrained('guru', 'id_guru')->cascadeOnDelete();
            $table->dateTime('jadwal');
            $table->unsignedInteger('durasi_menit')->default(60);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['id_rombel', 'jadwal']);
        });

        Schema::create('materi', function (Blueprint $table) {
            $table->id('id_materi');
            $table->string('kelas', 10);
            $table->string('judul', 150);
            $table->string('jenis', 20);
            $table->string('mapel', 100)->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('id_guru')->constrained('guru', 'id_guru')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['kelas', 'jenis']);
        });

        Schema::create('soal', function (Blueprint $table) {
            $table->id('id_soal');
            $table->string('kelas', 10)->nullable();
            $table->text('pertanyaan');
            $table->json('opsi');
            $table->string('kunci_jawaban', 255);
            $table->decimal('bobot', 6, 2)->default(10);
            $table->foreignId('id_guru')->constrained('guru', 'id_guru')->cascadeOnDelete();
            $table->foreignId('id_materi')->nullable()->constrained('materi', 'id_materi')->nullOnDelete();
            $table->foreignId('id_ujian')->constrained('ujian', 'id_ujian')->cascadeOnDelete();
            $table->timestamps();

            $table->index('id_ujian');
        });

        Schema::create('hasil_ujian', function (Blueprint $table) {
            $table->id('id_hasil_ujian');
            $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa')->cascadeOnDelete();
            $table->foreignId('id_ujian')->constrained('ujian', 'id_ujian')->cascadeOnDelete();
            $table->json('jawaban')->nullable();
            $table->decimal('nilai', 5, 2)->nullable();
            $table->string('status_kkm', 20)->nullable();
            $table->boolean('ragu')->default(false);
            $table->dateTime('mulai')->nullable();
            $table->dateTime('selesai')->nullable();
            $table->timestamps();

            $table->unique(['id_siswa', 'id_ujian']);
        });

        Schema::create('absensi', function (Blueprint $table) {
            $table->id('id_absensi');
            $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('status', 10);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->unique(['id_siswa', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['absensi', 'hasil_ujian', 'soal', 'materi', 'ujian', 'siswa', 'rombel', 'guru', 'tahun_ajaran'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::enableForeignKeyConstraints();
    }
};