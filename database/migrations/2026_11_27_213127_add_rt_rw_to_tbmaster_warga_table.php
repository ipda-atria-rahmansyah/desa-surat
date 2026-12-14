<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbmaster_warga', function (Blueprint $table) {
            $table->string('rt', 3)->nullable()->after('alamat');
            $table->string('rw', 3)->nullable()->after('rt');
        });
    }

    public function down(): void
    {
        Schema::table('tbmaster_warga', function (Blueprint $table) {
            $table->dropColumn(['rt', 'rw']);
        });
    }
};
