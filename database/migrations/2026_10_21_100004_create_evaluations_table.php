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
     * Belegkarte startet bei 0, 0 heißt "nichts gezählt"
     * Eichteil und Entscheidung sind nullable, weil leer dort "noch offen" bedeutet
     * und die Evaluation Stück für Stück ausgefüllt wird
     */
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            // Unique: ein Praktikant hat maximal eine Evaluation (1:1)
            $table->foreignId('intern_id')->unique()->constrained()->cascadeOnDelete();

            // Belegkarte (am letzten Tag gezählt)
            $table->unsignedTinyInteger('observation_days')->default(0);
            $table->unsignedTinyInteger('asked_unprompted_count')->default(0);          // NF
            $table->unsignedTinyInteger('self_tested_count')->default(0);               // TE
            $table->unsignedTinyInteger('needed_push_count')->default(0);               // AN
            $table->unsignedTinyInteger('talked_to_colleagues_count')->default(0);      // KO
            $table->unsignedTinyInteger('found_own_errors_count')->default(0);          // SF
            $table->unsignedTinyInteger('extra_initiative_count')->default(0);          // EI

            // Eichteil: wurde der eingebaute Fehler gefunden?
            $table->boolean('found_error_obvious')->nullable();
            $table->boolean('found_error_edge_case')->nullable();
            $table->boolean('found_error_illogical')->nullable();

            // Entscheidung
            $table->enum('recommendation', ['pursue', 'open', 'do_not_pursue'])->nullable();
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
