<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CURRENT_ROLES = [
        'citizen',
        'bfp_personnel',
        'municipal_bfp_administrator',
        'provincial_operations_admin',
        'provincial_bfp_administrator',
        'system_administrator',
    ];

    private const LEGACY_ROLES = [
        'citizen',
        'bfp_personnel',
        'bfp_administrator',
        'system_administrator',
    ];

    public function up(): void
    {
        // The earlier role migration updates MySQL's ENUM directly. SQLite,
        // including Laravel's in-memory test database, represents enum values
        // with a CHECK constraint and therefore needs an explicit column
        // change to rebuild that constraint.
        $this->setAllowedRoles(self::CURRENT_ROLES);
    }

    public function down(): void
    {
        $transitionRoles = array_values(array_unique([
            ...self::CURRENT_ROLES,
            'bfp_administrator',
        ]));

        // Temporarily permit both generations of role values before mapping
        // provincial roles back to the legacy administrator value.
        $this->setAllowedRoles($transitionRoles);

        DB::table('users')
            ->whereIn('role', [
                'municipal_bfp_administrator',
                'provincial_operations_admin',
                'provincial_bfp_administrator',
            ])
            ->update(['role' => 'bfp_administrator']);

        $this->setAllowedRoles(self::LEGACY_ROLES);
    }

    private function setAllowedRoles(array $roles): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $values = collect($roles)
                ->map(fn (string $role) => "'".str_replace("'", "''", $role)."'")
                ->implode(',');

            DB::statement(
                "ALTER TABLE users MODIFY role ENUM({$values}) NOT NULL DEFAULT 'citizen'"
            );

            return;
        }

        Schema::table('users', function (Blueprint $table) use ($roles) {
            $table->enum('role', $roles)
                ->default('citizen')
                ->change();
        });
    }
};
