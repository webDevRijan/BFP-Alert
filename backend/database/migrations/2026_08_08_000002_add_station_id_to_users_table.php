<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (!Schema::hasColumn('users','station_id')) {
   Schema::table('users', function (Blueprint $table) {
    $table->unsignedBigInteger('station_id')->nullable()->index();
   });
  }
 }
 public function down(): void {
  if (Schema::hasColumn('users','station_id')) Schema::table('users', fn (Blueprint $table) => $table->dropColumn('station_id'));
 }
};
