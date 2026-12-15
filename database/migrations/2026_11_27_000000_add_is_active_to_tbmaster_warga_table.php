<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan status aktif warga untuk membedakan warga aktif tanpa
     * menghapus warga yang masih dirujuk arsip surat.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('tbmaster_warga', 'is_active')) {
            Schema::table('tbmaster_warga', function (Blueprint $table): void {
                // Data lama dianggap aktif karena tidak memiliki riwayat status.
                $table->boolean('is_active')->default(true)->after('nama_lengkap');
            });
        }

        if (! $this->hasIndex('tbmaster_warga', 'idx_warga_desa_active')) {
            Schema::table('tbmaster_warga', function (Blueprint $table): void {
                $table->index(['desa_id', 'is_active'], 'idx_warga_desa_active');
            });
        }
    }

    /**
     * Menghapus status dan index jika migration dibatalkan.
     */
    public function down(): void
    {
        if ($this->hasIndex('tbmaster_warga', 'idx_warga_desa_active')) {
            Schema::table('tbmaster_warga', function (Blueprint $table): void {
                $table->dropIndex('idx_warga_desa_active');
            });
        }

        if (Schema::hasColumn('tbmaster_warga', 'is_active')) {
            Schema::table('tbmaster_warga', function (Blueprint $table): void {
                $table->dropColumn('is_active');
            });
        }
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $database = DB::getDatabaseName();

        $result = DB::selectOne(
            'SELECT COUNT(1) AS total
             FROM information_schema.statistics
             WHERE table_schema = ?
               AND table_name = ?
               AND index_name = ?',
            [$database, $table, $indexName]
        );

        return ((int) ($result->total ?? 0)) > 0;
    }
};