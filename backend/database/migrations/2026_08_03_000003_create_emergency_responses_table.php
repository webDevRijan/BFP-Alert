<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_responses', function (Blueprint $table) {
            $table->id();
            $table->string('intent', 80);
            $table->string('language', 5);
            $table->json('trigger_phrases');
            $table->text('response');
            $table->json('actions')->nullable();
            $table->unsignedTinyInteger('priority')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['intent', 'language']);
            $table->index(['language', 'is_active', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_responses');
    }
};
