<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbmaster_kategori_surat', function (Blueprint $table) {
            $table->dropUnique(['kode_nomor']);
        });
    }

    public function down(): void
    {
        Schema::table('tbmaster_kategori_surat', function (Blueprint $table) {
            $table->unique('kode_nomor');
        });
    }
};
