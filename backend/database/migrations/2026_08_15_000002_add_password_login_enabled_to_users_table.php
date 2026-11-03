<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('password_login_enabled')->default(true)->after('password');
        });

        if (Schema::hasTable('social_accounts')) {
            DB::table('users')
                ->whereIn('id', DB::table('social_accounts')->select('user_id'))
                ->update(['password_login_enabled' => false]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('password_login_enabled');
        });
    }
};
