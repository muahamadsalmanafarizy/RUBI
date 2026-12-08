<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->string('link_gform', 500)->nullable()->after('aktif');
            $table->string('gform_sheet_url', 500)->nullable()->after('link_gform');
            $table->string('gform_token', 64)->nullable()->unique()->after('gform_sheet_url');
        });
    }

    public function down(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->dropUnique(['gform_token']);
            $table->dropColumn(['link_gform', 'gform_sheet_url', 'gform_token']);
        });
    }
};
