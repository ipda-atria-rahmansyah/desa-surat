<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbmaster_surat_template', function (Blueprint $table) {
            $table->json('field_schema')->nullable()->after('format');
        });
    }

    public function down(): void
    {
        Schema::table('tbmaster_surat_template', function (Blueprint $table) {
            $table->dropColumn('field_schema');
        });
    }
};
