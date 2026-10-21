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
        Schema::create('criteria', function (Blueprint $table) {
            $table->id();
            $table->enum('area', ['fachlich', 'sachlich', 'persoenlich']);
            $table->string('name');
            $table->unsignedTinyInteger('sort_order');
            // true for Prüfblick: its grade is calculated from the Eichteil.
            $table->boolean('is_calculated')->default(false);
            // Criteria are deactivated, never deleted, so old evaluations stay complete.
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['area', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('criteria');
    }
};
