<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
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
