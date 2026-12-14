<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbmaster_surat_template', function (Blueprint $table) {
            $table->enum('tipe_penandatangan', [
                'kepala_desa',
                'pejabat_lain',
            ])->default('pejabat_lain')->after('format');
        });
    }

    public function down(): void
    {
        Schema::table('tbmaster_surat_template', function (Blueprint $table) {
            $table->dropColumn('tipe_penandatangan');
        });
    }
};
