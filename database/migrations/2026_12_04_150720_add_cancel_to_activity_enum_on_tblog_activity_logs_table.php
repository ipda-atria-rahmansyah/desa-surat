<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite tidak mendukung MODIFY ENUM; pada test database kolomnya
        // memakai CHECK dari enum, sehingga tabel perlu dibuat ulang agar
        // nilai CANCEL dapat disimpan selama feature test.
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
                    'CREATE', 'UPDATE', 'DELETE', 'LOGIN', 'LOGOUT', 'CANCEL',
                ])->default('CREATE');
            });
            DB::statement('UPDATE tblog_activity_logs SET activity = activity_temp');
            Schema::table('tblog_activity_logs', function (Blueprint $table): void {
                $table->dropColumn('activity_temp');
            });

            return;
        }

        DB::statement("
            ALTER TABLE tblog_activity_logs
            MODIFY activity ENUM(
                'CREATE',
                'UPDATE',
                'DELETE',
                'LOGIN',
                'LOGOUT',
                'CANCEL'
            ) NOT NULL
        ");
    }

    public function down(): void
    {
        // Tidak ada perubahan yang perlu dibalik pada SQLite test database.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("
            ALTER TABLE tblog_activity_logs
            MODIFY activity ENUM(
                'CREATE',
                'UPDATE',
                'DELETE',
                'LOGIN',
                'LOGOUT'
            ) NOT NULL
        ");
    }
};
