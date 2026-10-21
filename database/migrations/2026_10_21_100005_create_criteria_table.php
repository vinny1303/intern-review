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
            // true für Prüfblick: die Note wird aus Eichteil errechnet
            $table->boolean('is_calculated')->default(false);
            
            // Kriterien werden deaktiviert, nicht gelösch, alte Evaluationen bleiben vollständig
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
