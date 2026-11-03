<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->string('province', 100)->nullable()->after('longitude');
            $table->string('municipality_city', 150)->nullable()->after('province');
            $table->string('municipality_psgc_code', 10)->nullable()->after('municipality_city');
            $table->string('barangay_psgc_code', 10)->nullable()->after('barangay');
            $table->string('location_source', 30)->nullable()->after('landmark');
            $table->string('location_accuracy', 30)->nullable()->after('location_source');
            $table->string('geocoding_status', 30)->nullable()->after('location_accuracy');
            $table->string('geocoding_provider', 50)->nullable()->after('geocoding_status');
            $table->string('geocoding_query', 700)->nullable()->after('geocoding_provider');
            $table->timestamp('geocoded_at')->nullable()->after('geocoding_query');

            $table->index('municipality_psgc_code');
            $table->index('barangay_psgc_code');
            $table->index('geocoding_status');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['municipality_psgc_code']);
            $table->dropIndex(['barangay_psgc_code']);
            $table->dropIndex(['geocoding_status']);
            $table->dropColumn([
                'province',
                'municipality_city',
                'municipality_psgc_code',
                'barangay_psgc_code',
                'location_source',
                'location_accuracy',
                'geocoding_status',
                'geocoding_provider',
                'geocoding_query',
                'geocoded_at',
            ]);
        });
    }
};
