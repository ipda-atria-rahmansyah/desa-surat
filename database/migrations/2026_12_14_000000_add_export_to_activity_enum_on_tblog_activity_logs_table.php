<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan tipe aktivitas EXPORT agar setiap download dapat diaudit.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('tblog_activity_logs', function (Blueprint $table): void {
                $table->string('activity_temp')->nullable();
            });

            DB::statement('UPDATE tblog_activity_logs SET activity_temp = activity');
            Schema::table('tblog_activity_logs', function (Blueprint $table): void {
                $table->dropColumn('activity');
            });
            Schema::table('tblog_activity_logs', function (Blueprint $table): void {
                $table->enum('activity', [
                    'CREATE', 'UPDATE', 'DELETE', 'LOGIN', 'LOGOUT', 'CANCEL', 'EXPORT',
                ])->default('CREATE');
            });
            DB::statement('UPDATE tblog_activity_logs SET activity = activity_temp');
            Schema::table('tblog_activity_logs', function (Blueprint $table): void {
                $table->dropColumn('activity_temp');
            });

            return;
        }

        DB::statement("ALTER TABLE tblog_activity_logs MODIFY activity ENUM('CREATE','UPDATE','DELETE','LOGIN','LOGOUT','CANCEL','EXPORT') NOT NULL");
    }

    /**
     * Mengembalikan enum ke daftar sebelum dukungan export.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE tblog_activity_logs MODIFY activity ENUM('CREATE','UPDATE','DELETE','LOGIN','LOGOUT','CANCEL') NOT NULL");
    }
};
