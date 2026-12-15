<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Memastikan database lokal yang schema-nya sudah terlanjur berjalan tetap
     * menerima aktivitas EXPORT tanpa bergantung pada urutan migration lama.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tblog_activity_logs') || ! Schema::hasColumn('tblog_activity_logs', 'activity')) {
            return;
        }

        if (DB::getDriverName() === 'sqlite') {
            Schema::table('tblog_activity_logs', function (Blueprint $table): void {
                $table->string('activity_export_temp')->nullable();
            });

            DB::statement('UPDATE tblog_activity_logs SET activity_export_temp = activity');
            Schema::table('tblog_activity_logs', function (Blueprint $table): void {
                $table->dropColumn('activity');
            });
            Schema::table('tblog_activity_logs', function (Blueprint $table): void {
                $table->enum('activity', [
                    'CREATE', 'UPDATE', 'DELETE', 'LOGIN', 'LOGOUT', 'CANCEL', 'EXPORT',
                ])->default('CREATE');
            });
            DB::statement('UPDATE tblog_activity_logs SET activity = activity_export_temp');
            Schema::table('tblog_activity_logs', function (Blueprint $table): void {
                $table->dropColumn('activity_export_temp');
            });

            return;
        }

        DB::statement("ALTER TABLE tblog_activity_logs MODIFY activity ENUM('CREATE','UPDATE','DELETE','LOGIN','LOGOUT','CANCEL','EXPORT') NOT NULL");
    }

    /**
     * Mengembalikan enum ke daftar aktivitas sebelum dukungan EXPORT.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite' || ! Schema::hasTable('tblog_activity_logs')) {
            return;
        }

        DB::statement("ALTER TABLE tblog_activity_logs MODIFY activity ENUM('CREATE','UPDATE','DELETE','LOGIN','LOGOUT','CANCEL') NOT NULL");
    }
};