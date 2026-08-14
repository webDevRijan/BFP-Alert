<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY role ENUM('citizen','bfp_personnel','bfp_administrator','municipal_bfp_administrator','provincial_operations_admin','provincial_bfp_administrator','system_administrator') NOT NULL DEFAULT 'citizen'");
            DB::table('users')->where('role', 'bfp_administrator')->update([
                'role' => 'municipal_bfp_administrator',
            ]);
            DB::statement("ALTER TABLE users MODIFY role ENUM('citizen','bfp_personnel','municipal_bfp_administrator','provincial_operations_admin','provincial_bfp_administrator','system_administrator') NOT NULL DEFAULT 'citizen'");
        } else {
            DB::table('users')->where('role', 'bfp_administrator')->update([
                'role' => 'municipal_bfp_administrator',
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'rank')) {
                $table->string('rank', 80)->nullable()->after('position');
            }
            if (!Schema::hasColumn('users', 'availability_status')) {
                $table->string('availability_status', 30)->default('available')->index();
            }
            if (!Schema::hasColumn('users', 'province')) {
                $table->string('province', 120)->nullable()->index();
            }
        });

        Schema::table('stations', function (Blueprint $table) {
            if (!Schema::hasColumn('stations', 'province')) {
                $table->string('province', 120)->nullable()->index();
            }
            if (!Schema::hasColumn('stations', 'municipality_city')) {
                $table->string('municipality_city', 160)->nullable()->index();
            }
            if (!Schema::hasColumn('stations', 'municipal_admin_id')) {
                $table->unsignedBigInteger('municipal_admin_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::table('users')->whereIn('role', [
                'municipal_bfp_administrator',
                'provincial_operations_admin',
                'provincial_bfp_administrator',
            ])->update(['role' => 'bfp_administrator']);
            DB::statement("ALTER TABLE users MODIFY role ENUM('citizen','bfp_personnel','bfp_administrator','system_administrator') NOT NULL DEFAULT 'citizen'");
        } else {
            DB::table('users')->whereIn('role', [
                'municipal_bfp_administrator','provincial_operations_admin','provincial_bfp_administrator',
            ])->update(['role'=>'bfp_administrator']);
        }

        Schema::table('stations', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['province', 'municipality_city', 'municipal_admin_id'],
                fn (string $column) => Schema::hasColumn('stations', $column),
            ));
            if ($columns !== []) $table->dropColumn($columns);
        });

        Schema::table('users', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['rank', 'availability_status', 'province'],
                fn (string $column) => Schema::hasColumn('users', $column),
            ));
            if ($columns !== []) $table->dropColumn($columns);
        });
    }
};
