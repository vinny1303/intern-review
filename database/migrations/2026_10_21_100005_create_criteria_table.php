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
            $table->enum('area', ['technical', 'work_habits', 'personal']);
            $table->string('name');
            $table->unsignedTinyInteger('sort_order');
            // true beim Prüfblick: die Note wird aus dem Eichteil berechnet, eine gespeicherte Einzelnote überschreibt sie
            $table->boolean('is_calculated')->default(false);
            // true, wenn die Note aus der Belegkarte kommt (09, S. 2). Ist die Auszählung nicht belastbar, zählt sie als n.b. (O20)
            $table->boolean('based_on_observations')->default(false);
            // Kürzel der Belegkarte, das zur Note gehört, als Spalte der Tages- und Wochenkarte (z. B. extra_initiative_count für EI).
            // Steht auf der Seite Einzelnoten neben dem Kriterium, wie die Spalte „Quelle“ in der Maske (08). Sonst leer
            $table->string('observation_field')->nullable();

            // Kriterien werden deaktiviert, nicht gelöscht, damit alte Bewertungen vollständig bleiben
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
