<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('target_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            // false for Schülerpraktikum and Orientierung: threshold and "Belastbar?" do not apply.
            $table->boolean('threshold_applies')->default(true);
            // More "n.b." than this in one area means the evaluation is not reliable.
            $table->unsignedTinyInteger('max_not_observed_per_area')->default(2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('target_groups');
    }
};
