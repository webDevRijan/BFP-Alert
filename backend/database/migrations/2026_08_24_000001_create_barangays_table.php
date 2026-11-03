<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('psgc_code', 10)->unique();
            $table->string('name', 160);
            $table->string('municipality_city', 160);
            $table->string('municipality_psgc_code', 10)->nullable()->index();
            $table->string('province', 100)->index();
            $table->foreignId('primary_station_id')
                ->nullable()
                ->constrained('stations')
                ->nullOnDelete();
            $table->decimal('centroid_latitude', 10, 7)->nullable();
            $table->decimal('centroid_longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(
                ['province', 'municipality_city', 'name'],
                'barangays_location_name_unique'
            );
            $table->index(
                ['province', 'municipality_city', 'is_active'],
                'barangays_scope_status_index'
            );
            $table->index(
                ['primary_station_id', 'is_active'],
                'barangays_station_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barangays');
    }
};
