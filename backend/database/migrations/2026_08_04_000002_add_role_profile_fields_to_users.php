<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addDepartment = !Schema::hasColumn('users', 'department');
        $addPosition = !Schema::hasColumn('users', 'position');
        $addLastLogin = !Schema::hasColumn('users', 'last_login_at');

        Schema::table('users', function (Blueprint $table) use (
            $addDepartment,
            $addPosition,
            $addLastLogin,
        ) {
            if ($addDepartment) {
                $table->string('department')->nullable()->after('address');
            }

            if ($addPosition) {
                $table->string('position')->nullable()->after('department');
            }

            if ($addLastLogin) {
                $table->timestamp('last_login_at')->nullable()->after('is_active');
            }
        });
    }

    public function down(): void
    {
        $columns = collect(['department', 'position', 'last_login_at'])
            ->filter(fn (string $column) => Schema::hasColumn('users', $column))
            ->all();

        if ($columns === []) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
