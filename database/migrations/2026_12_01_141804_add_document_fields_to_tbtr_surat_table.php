<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbtr_surat', function (Blueprint $table) {
            $table->string('file_hasil')->nullable();
            $table->char('file_hash', 64)->nullable();
            $table->timestamp('generated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tbtr_surat', function (Blueprint $table) {
            $table->dropColumn([
                'file_hasil',
                'file_hash',
                'generated_at',
            ]);
        });
    }
};
