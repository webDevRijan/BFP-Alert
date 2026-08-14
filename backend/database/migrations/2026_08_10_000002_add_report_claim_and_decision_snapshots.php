<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $columns = [
                'review_claimed_at' => fn () => $table->timestamp('review_claimed_at')->nullable(),
                'review_claim_expires_at' => fn () => $table->timestamp('review_claim_expires_at')->nullable()->index(),
                'review_name_snapshot' => fn () => $table->string('review_name_snapshot')->nullable(),
                'review_role_snapshot' => fn () => $table->string('review_role_snapshot', 80)->nullable(),
                'review_position_snapshot' => fn () => $table->string('review_position_snapshot', 120)->nullable(),
                'review_station_id_snapshot' => fn () => $table->unsignedBigInteger('review_station_id_snapshot')->nullable(),
                'decision_by' => fn () => $table->unsignedBigInteger('decision_by')->nullable()->index(),
                'decision_action' => fn () => $table->string('decision_action', 40)->nullable(),
                'decision_name_snapshot' => fn () => $table->string('decision_name_snapshot')->nullable(),
                'decision_role_snapshot' => fn () => $table->string('decision_role_snapshot', 80)->nullable(),
                'decision_position_snapshot' => fn () => $table->string('decision_position_snapshot', 120)->nullable(),
                'decision_station_id_snapshot' => fn () => $table->unsignedBigInteger('decision_station_id_snapshot')->nullable(),
                'decision_at' => fn () => $table->timestamp('decision_at')->nullable()->index(),
            ];
            foreach ($columns as $name => $add) {
                if (!Schema::hasColumn('reports', $name)) $add();
            }
        });

        Schema::table('incidents', function (Blueprint $table) {
            $columns = [
                'verifier_name_snapshot' => fn () => $table->string('verifier_name_snapshot')->nullable(),
                'verifier_role_snapshot' => fn () => $table->string('verifier_role_snapshot', 80)->nullable(),
                'verifier_position_snapshot' => fn () => $table->string('verifier_position_snapshot', 120)->nullable(),
                'verifier_station_id_snapshot' => fn () => $table->unsignedBigInteger('verifier_station_id_snapshot')->nullable(),
                'dispatch_claimed_by' => fn () => $table->unsignedBigInteger('dispatch_claimed_by')->nullable()->index(),
                'dispatch_claimed_at' => fn () => $table->timestamp('dispatch_claimed_at')->nullable(),
                'dispatch_claim_expires_at' => fn () => $table->timestamp('dispatch_claim_expires_at')->nullable()->index(),
            ];
            foreach ($columns as $name => $add) {
                if (!Schema::hasColumn('incidents', $name)) $add();
            }
        });
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropColumn(['verifier_name_snapshot', 'verifier_role_snapshot', 'verifier_position_snapshot',
                'verifier_station_id_snapshot', 'dispatch_claimed_by',
                'dispatch_claimed_at', 'dispatch_claim_expires_at']);
        });
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['review_claimed_at', 'review_claim_expires_at',
                'review_name_snapshot', 'review_role_snapshot', 'review_position_snapshot',
                'review_station_id_snapshot', 'decision_by', 'decision_action',
                'decision_name_snapshot', 'decision_role_snapshot', 'decision_position_snapshot',
                'decision_station_id_snapshot', 'decision_at']);
        });
    }
};
