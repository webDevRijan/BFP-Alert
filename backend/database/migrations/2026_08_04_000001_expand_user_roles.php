<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE users MODIFY role ENUM('citizen','bfp_personnel','bfp_administrator','system_administrator') NOT NULL DEFAULT 'citizen'"
            );
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::table('users')
                ->whereIn('role', ['bfp_administrator', 'system_administrator'])
                ->update(['role' => 'bfp_personnel']);

            DB::statement(
                "ALTER TABLE users MODIFY role ENUM('citizen','bfp_personnel') NOT NULL DEFAULT 'citizen'"
            );
        }
    }
};
