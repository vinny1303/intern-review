<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * abgeleitete Werte (Durchschnitt, Schwelle, Empfehlung) werden berechnet, nicht hinterlegt
     * alles außer dem Praktikanten ist nullable, weil die Evaluation Stück für Stück ausgefüllt wird
     */
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            // Unique: ein Praktikant hat maximal eine Evaluation (1:1)
            $table->foreignId('intern_id')->unique()->constrained()->cascadeOnDelete();

            // Belegkarte (am letzten Tag gezählt)
            $table->unsignedTinyInteger('observation_days')->nullable();
            $table->unsignedTinyInteger('asked_unprompted_count')->nullable();          // NF
            $table->unsignedTinyInteger('self_tested_count')->nullable();               // TE
            $table->unsignedTinyInteger('needed_push_count')->nullable();               // AN
            $table->unsignedTinyInteger('talked_to_colleagues_count')->nullable();      // KO
            $table->unsignedTinyInteger('found_own_errors_count')->nullable();          // SF
            $table->unsignedTinyInteger('extra_initiative_count')->nullable();          // EI

            // Eichteil: wurde der eingebaute Fehler gefunden?
            $table->boolean('found_error_obvious')->nullable();
            $table->boolean('found_error_edge_case')->nullable();
            $table->boolean('found_error_illogical')->nullable();

            // Entscheidung
            $table->enum('recommendation', ['weiterverfolgen', 'offen', 'nicht_weiterverfolgen'])->nullable();
            $table->text('justification')->nullable();
            $table->date('final_review_date')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};
