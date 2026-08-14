<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('stations', function (Blueprint $table) {
   if (!Schema::hasColumn('stations','code')) $table->string('code',40)->nullable()->unique();
   if (!Schema::hasColumn('stations','name')) $table->string('name')->nullable();
   if (!Schema::hasColumn('stations','address')) $table->string('address',500)->nullable();
   if (!Schema::hasColumn('stations','contact_number')) $table->string('contact_number',40)->nullable();
   if (!Schema::hasColumn('stations','latitude')) $table->decimal('latitude',10,7)->nullable();
   if (!Schema::hasColumn('stations','longitude')) $table->decimal('longitude',10,7)->nullable();
   if (!Schema::hasColumn('stations','coverage_area')) $table->text('coverage_area')->nullable();
   if (!Schema::hasColumn('stations','operating_status')) $table->string('operating_status',30)->default('operational');
   if (!Schema::hasColumn('stations','is_active')) $table->boolean('is_active')->default(true);
  });
 }
 public function down(): void {}
};
