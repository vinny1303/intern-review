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
        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('criteria')->restrictOnDelete();
            // 1 bis 4, geprüft von der Anwendung. Leer bei n.b.
            $table->unsignedTinyInteger('grade')->nullable();
            $table->boolean('not_observed')->default(false);
            $table->timestamps();

            // eine Note je Kriterium und Bewertung. Ein offenes Kriterium hat keine Zeile,
            // eine Zeile zum Prüfblick heißt: von Hand überschrieben
            $table->unique(['evaluation_id', 'criterion_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scores');
    }
};
